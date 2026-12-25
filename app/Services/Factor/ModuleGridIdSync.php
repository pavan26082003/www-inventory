<?php

namespace App\Services\Factor;

use mysqli;

/**
 * Copies Factor users.grid_id into a module's own user table.
 * An existing different GRID is left in place. A blank local value is filled.
 * PHP 7.4.33 compatible.
 */
class ModuleGridIdSync
{
    /**
     * @param string $moduleKey
     * @param string $brandId
     * @param int $companyId
     * @return array<string,mixed>
     */
    public function ensureModule($moduleKey)
    {
        foreach ($this->targets(strtolower(trim((string) $moduleKey))) as $target) {
            $database = (string) $target['database'];
            $table = (string) $target['table'];
            if (!$this->safeName($database) || !$this->safeName($table)) {
                continue;
            }
            $db = $this->connect($database);
            if (!$db) {
                continue;
            }
            if ($this->tableExists($db, $database, $table)) {
                $this->ensureColumn($db, $database, $table);
            }
            $db->close();
        }
    }

    public function syncModule($moduleKey, $brandId, $companyId = 0)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        $brandId = strtoupper(trim((string) $brandId));
        $companyId = (int) $companyId;
        $targets = $this->targets($moduleKey);
        if (!$targets) {
            return array('success' => false, 'message' => 'This module does not store GRID IDs yet.');
        }
        $linked = 0;
        $synced = 0;
        $missing = 0;
        $conflicts = 0;
        foreach ($targets as $target) {
            $result = $this->fill(
                (string) $target['database'],
                (string) $target['table'],
                (string) $target['user_column'],
                (string) $target['brand_column'],
                $brandId,
                0,
                $companyId,
                !empty($target['company_scope'])
            );
            if (empty($result['success'])) {
                continue;
            }
            $linked += (int) ($result['linked'] ?? 0);
            $synced += (int) ($result['synced'] ?? 0);
            $missing += (int) ($result['missing'] ?? 0);
            $conflicts += (int) ($result['conflicts'] ?? 0);
        }
        return array(
            'success' => true,
            'linked' => $linked,
            'synced' => $synced,
            'missing' => $missing,
            'conflicts' => $conflicts,
            'message' => 'GRID sync finished. Linked ' . $linked . ', written ' . $synced . ', missing in Factor ' . $missing . ', left unchanged ' . $conflicts . '.',
        );
    }

    /**
     * Store the Factor GRID for one already-linked user. Used on first verify.
     *
     * @param string $moduleKey
     * @param int $userId
     * @param string $brandId
     * @return void
     */
    public function rememberLinked($moduleKey, $userId, $brandId)
    {
        $userId = (int) $userId;
        if ($userId <= 0) {
            return;
        }
        foreach ($this->targets(strtolower(trim((string) $moduleKey))) as $target) {
            $this->fill(
                (string) $target['database'],
                (string) $target['table'],
                (string) $target['user_column'],
                (string) $target['brand_column'],
                strtoupper(trim((string) $brandId)),
                $userId,
                0,
                false
            );
        }
    }

    /**
     * @param string $moduleKey
     * @return array<int,array<string,mixed>>
     */
    protected function targets($moduleKey)
    {
        $map = array(
            'sales_crm' => array(
                array('database' => 'sales_db', 'table' => 'sales_user_roles', 'user_column' => 'user_id', 'brand_column' => 'brand_id'),
                array('database' => 'sales_db', 'table' => 'module_employee_directory', 'user_column' => 'user_id', 'brand_column' => 'brand_id'),
            ),
            'finance' => array(
                array('database' => 'finance_db', 'table' => 'fin_employees', 'user_column' => 'factor_user_id', 'brand_column' => '', 'company_scope' => true),
            ),
            'documents' => array(
                array('database' => 'dms_db', 'table' => 'dms_users', 'user_column' => 'factor_user_id', 'brand_column' => 'brand_id'),
                array('database' => 'dms_db', 'table' => 'module_employee_directory', 'user_column' => 'user_id', 'brand_column' => 'brand_id'),
            ),
            'procurement' => array(
                array('database' => 'procrument_db', 'table' => 'procurement_users', 'user_column' => 'user_id', 'brand_column' => 'brand_id'),
                array('database' => 'procrument_db', 'table' => 'module_employee_directory', 'user_column' => 'user_id', 'brand_column' => 'brand_id'),
            ),
            'asset_management' => array(
                array('database' => 'amserp_db', 'table' => 'amserp_users', 'user_column' => 'user_id', 'brand_column' => 'brand_id'),
                array('database' => 'amserp_db', 'table' => 'module_employee_directory', 'user_column' => 'user_id', 'brand_column' => 'brand_id'),
            ),
        );
        return isset($map[$moduleKey]) ? $map[$moduleKey] : array();
    }

    /**
     * @param string $database
     * @param string $table
     * @param string $userColumn
     * @param string $brandColumn
     * @param string $brandId
     * @param int $userId
     * @param int $companyId
     * @param bool $companyScope
     * @return array<string,mixed>
     */
    protected function fill($database, $table, $userColumn, $brandColumn, $brandId, $userId, $companyId, $companyScope)
    {
        if (!$this->safeName($database) || !$this->safeName($table) || !$this->safeName($userColumn)) {
            return array('success' => false);
        }
        if ($brandColumn !== '' && !$this->safeName($brandColumn)) {
            return array('success' => false);
        }
        $db = $this->connect($database);
        if (!$db) {
            return array('success' => false);
        }
        if (!$this->tableExists($db, $database, $table)) {
            $db->close();
            return array('success' => false);
        }
        $this->ensureColumn($db, $database, $table);
        $factor = $this->factorDatabase();
        $quotedTable = '`' . $database . '`.`' . $table . '`';
        $quotedUser = '`' . $userColumn . '`';
        $where = array('t.' . $quotedUser . ' > 0');
        $types = '';
        $params = array();
        if ($userId > 0) {
            $where[] = 't.' . $quotedUser . ' = ?';
            $types .= 'i';
            $params[] = $userId;
        }
        if ($brandColumn !== '' && $brandId !== '') {
            $where[] = 't.`' . $brandColumn . '` = ?';
            $types .= 's';
            $params[] = $brandId;
        }
        $join = 'INNER JOIN `' . $factor . '`.`users` u ON u.id = t.' . $quotedUser . ' AND u.deleted = 0';
        if ($companyScope && $companyId > 0) {
            $where[] = 't.company_id = ?';
            $types .= 'i';
            $params[] = $companyId;
        } elseif ($companyScope && $brandId !== '') {
            $join .= ' INNER JOIN `' . $database . '`.`fin_companies` c ON c.id = t.company_id';
            $where[] = 'c.brand_id = ?';
            $types .= 's';
            $params[] = $brandId;
        }
        $scope = implode(' AND ', $where);
        $linked = $this->count($db, 'SELECT COUNT(*) AS c FROM ' . $quotedTable . ' t ' . $join . ' WHERE ' . $scope, $types, $params);
        $missing = $this->count(
            $db,
            'SELECT COUNT(*) AS c FROM ' . $quotedTable . ' t ' . $join . ' WHERE ' . $scope . ' AND CHAR_LENGTH(TRIM(IFNULL(u.grid_id, \'\'))) < 8',
            $types,
            $params
        );
        $conflicts = $this->count(
            $db,
            'SELECT COUNT(*) AS c FROM ' . $quotedTable . ' t ' . $join . ' WHERE ' . $scope
            . ' AND CHAR_LENGTH(TRIM(IFNULL(u.grid_id, \'\'))) >= 8'
            . ' AND TRIM(IFNULL(t.grid_id, \'\')) <> \'\''
            . ' AND UPPER(TRIM(t.grid_id)) <> UPPER(TRIM(u.grid_id))',
            $types,
            $params
        );
        $sql = 'UPDATE ' . $quotedTable . ' t ' . $join
            . ' SET t.grid_id = UPPER(TRIM(u.grid_id))'
            . ' WHERE ' . $scope
            . ' AND CHAR_LENGTH(TRIM(IFNULL(u.grid_id, \'\'))) >= 8'
            . ' AND (t.grid_id IS NULL OR TRIM(t.grid_id) = \'\')';
        $synced = 0;
        $stmt = $db->prepare($sql);
        if ($stmt) {
            $this->bind($stmt, $types, $params);
            $stmt->execute();
            $synced = (int) $stmt->affected_rows;
            $stmt->close();
        }
        $db->close();
        return array(
            'success' => true,
            'linked' => $linked,
            'synced' => $synced,
            'missing' => $missing,
            'conflicts' => $conflicts,
        );
    }

    /**
     * @param mysqli $db
     * @param string $database
     * @param string $table
     * @return void
     */
    protected function ensureColumn($db, $database, $table)
    {
        $stmt = $db->prepare('SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema = ? AND table_name = ? AND column_name = ?');
        if (!$stmt) {
            return;
        }
        $column = 'grid_id';
        $stmt->bind_param('sss', $database, $table, $column);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : array();
        $stmt->close();
        if ((int) ($row['c'] ?? 0) > 0) {
            return;
        }
        $db->query('ALTER TABLE `' . $database . '`.`' . $table . '` ADD COLUMN grid_id varchar(64) NOT NULL DEFAULT \'\'');
    }

    /**
     * @param mysqli $db
     * @param string $database
     * @param string $table
     * @return bool
     */
    protected function tableExists($db, $database, $table)
    {
        $stmt = $db->prepare('SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = ? AND table_name = ?');
        if (!$stmt) {
            return false;
        }
        $stmt->bind_param('ss', $database, $table);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : array();
        $stmt->close();
        return (int) ($row['c'] ?? 0) > 0;
    }

    /**
     * @param mysqli $db
     * @param string $sql
     * @param string $types
     * @param array<int,mixed> $params
     * @return int
     */
    protected function count($db, $sql, $types, array $params)
    {
        $stmt = $db->prepare($sql);
        if (!$stmt) {
            return 0;
        }
        $this->bind($stmt, $types, $params);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : array();
        $stmt->close();
        return (int) ($row['c'] ?? 0);
    }

    /**
     * @param \mysqli_stmt $stmt
     * @param string $types
     * @param array<int,mixed> $params
     * @return void
     */
    protected function bind($stmt, $types, array $params)
    {
        if ($types === '' || !$params) {
            return;
        }
        $bind = array($types);
        foreach ($params as $key => $value) {
            $bind[] = &$params[$key];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }

    /**
     * @param string $database
     * @return mysqli|null
     */
    protected function connect($database)
    {
        $config = config('Database');
        $host = 'localhost';
        $user = 'root';
        $password = '';
        $port = 3306;
        if ($config && isset($config->default) && is_array($config->default)) {
            $host = (string) ($config->default['hostname'] ?? $host);
            $user = (string) ($config->default['username'] ?? $user);
            $password = (string) ($config->default['password'] ?? $password);
            $port = (int) ($config->default['port'] ?? $port);
        }
        $db = @new mysqli($host, $user, $password, $database, $port);
        if ($db->connect_errno) {
            return null;
        }
        $db->set_charset('utf8mb4');
        return $db;
    }

    /**
     * @return string
     */
    protected function factorDatabase()
    {
        $config = config('Database');
        $name = $config && isset($config->default['database']) ? (string) $config->default['database'] : '';
        return $this->safeName($name) ? $name : 'factor_db2';
    }

    /**
     * @param string $name
     * @return bool
     */
    protected function safeName($name)
    {
        return (bool) preg_match('/^[A-Za-z0-9_]+$/', (string) $name);
    }
}
