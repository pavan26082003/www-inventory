<?php

namespace App\Services\Factor;

/**
 * Portable SELECT fetch for Factor APIs.
 * Works on PHP 7.4 MySQLi with or without mysqlnd/get_result().
 * A missing get_result() must not fatal the identity API into an HTML error.
 */
final class FactorStatementRows
{
    /**
     * @param \mysqli_stmt $stmt executed SELECT
     * @return array<int,array<string,mixed>>
     */
    public static function all(\mysqli_stmt $stmt)
    {
        if (function_exists('mysqli_stmt_get_result')) {
            $result = $stmt->get_result();
            if ($result instanceof \mysqli_result) {
                $rows = $result->fetch_all(MYSQLI_ASSOC);
                $result->free();
                return is_array($rows) ? $rows : array();
            }
        }

        if (!$stmt->store_result()) {
            return array();
        }
        $metadata = $stmt->result_metadata();
        if (!$metadata) {
            return array();
        }

        $columns = array();
        $data = array();
        $bind = array();
        while ($field = $metadata->fetch_field()) {
            $name = (string) $field->name;
            $columns[] = $name;
            $data[$name] = null;
            $bind[] = &$data[$name];
        }
        $metadata->free();
        if (empty($columns) || !call_user_func_array(array($stmt, 'bind_result'), $bind)) {
            return array();
        }

        $rows = array();
        while (true) {
            $fetched = $stmt->fetch();
            if ($fetched === null || $fetched === false) {
                break;
            }
            $copy = array();
            foreach ($columns as $column) {
                $copy[$column] = $data[$column];
            }
            $rows[] = $copy;
        }
        return $rows;
    }

    /**
     * @param \mysqli_stmt $stmt
     * @return array<string,mixed>
     */
    public static function one(\mysqli_stmt $stmt)
    {
        $rows = self::all($stmt);
        return isset($rows[0]) && is_array($rows[0]) ? $rows[0] : array();
    }
}
