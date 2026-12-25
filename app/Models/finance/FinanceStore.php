<?php

namespace App\Models\Finance;

use Config\Finance_Database;

/**
 * Prepared-statement helper for finance_db. Queries stay in models.
 * PHP 7.4 compatible.
 */
class FinanceStore
{
    public function db()
    {
        return Finance_Database::connect();
    }

    public function one($sql, $types, array $params)
    {
        $rows = $this->all($sql, $types, $params);
        return isset($rows[0]) ? $rows[0] : null;
    }

    public function all($sql, $types, array $params)
    {
        $stmt = $this->prepare($sql, $types, $params);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = array();
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $rows[] = $row;
            }
            $result->free();
        }
        $stmt->close();
        return $rows;
    }

    public function exec($sql, $types, array $params)
    {
        $stmt = $this->prepare($sql, $types, $params);
        $ok = $stmt->execute();
        if (!$ok) {
            $error = $stmt->error;
            $stmt->close();
            throw new \RuntimeException($error !== '' ? $error : 'Finance query failed.');
        }
        $id = (int) $stmt->insert_id;
        $affected = (int) $stmt->affected_rows;
        $stmt->close();
        return array('id' => $id, 'affected' => $affected);
    }

    public function transaction($fn)
    {
        return Finance_Database::transaction($fn);
    }

    protected function prepare($sql, $types, array $params)
    {
        $stmt = $this->db()->prepare($sql);
        if (!$stmt) {
            throw new \RuntimeException($this->db()->error !== '' ? $this->db()->error : 'Finance query could not be prepared.');
        }
        if ($types !== '') {
            $refs = array($types);
            foreach ($params as $i => $value) {
                $params[$i] = $value;
                $refs[] = &$params[$i];
            }
            call_user_func_array(array($stmt, 'bind_param'), $refs);
        }
        return $stmt;
    }

    public function now()
    {
        return date('Y-m-d H:i:s');
    }

    public function companyId(array $context)
    {
        return (int) ($context['company_id'] ?? 0);
    }
}
