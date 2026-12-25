<?php

namespace App\Services\HRMS\Authorization;

/**
 * Portable result retrieval for a successfully executed SELECT statement.
 * Works on PHP 7.4 MySQLi both with and without mysqlnd/get_result().
 * This is a read-only compatibility helper, not an authorization bypass.
 */
final class MysqliStatementRows
{
    /** @return array<int,array<string,mixed>> */
    public static function all(\mysqli_stmt $stmt): array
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
            throw new \RuntimeException('Unable to buffer MySQLi statement result.');
        }
        $metadata = $stmt->result_metadata();
        if (!$metadata) {
            throw new \RuntimeException('MySQLi SELECT result metadata is unavailable.');
        }

        $columns = array();
        $data = array();
        $bind = array();
        while ($field = $metadata->fetch_field()) {
            // Keep PHP's array keys unique like mysqli_fetch_assoc does.
            $name = (string) $field->name;
            $columns[] = $name;
            $data[$name] = null;
            $bind[] = &$data[$name];
        }
        $metadata->free();
        if (empty($columns) || !call_user_func_array(array($stmt, 'bind_result'), $bind)) {
            throw new \RuntimeException('Unable to bind MySQLi statement result columns.');
        }

        $rows = array();
        while (true) {
            $fetched = $stmt->fetch();
            if ($fetched === null) {
                break;
            }
            if ($fetched === false) {
                throw new \RuntimeException('Unable to fetch MySQLi statement result row.');
            }
            $copy = array();
            foreach ($columns as $column) {
                $copy[$column] = $data[$column];
            }
            $rows[] = $copy;
        }
        return $rows;
    }
}
