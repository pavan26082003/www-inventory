<?php

namespace App\Models\HRMS\Employees;

use App\Models\HRMS\HRMSBaseModel;
use mysqli;

/**
 * Shared persistence helpers for Employees domain models.
 * PHP 7.4 compatible.
 */
class EmployeeBaseModel extends HRMSBaseModel
{
    /**
     * Allow an Employee Master integration contract to share one HRMS connection
     * across employee creation and seat assignment. Existing callers keep the
     * default connection behavior.
     */
    public function __construct(?mysqli $connection = null)
    {
        if ($connection instanceof mysqli) {
            $this->db = $connection;
            return;
        }
        parent::__construct();
    }

    /**
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function queryOne(string $sql, array $params = []): array
    {
        return $this->fetchOne($sql, $params);
    }

    /**
     * @param string $sql
     * @param array $params
     * @return array
     */
    public function queryAll(string $sql, array $params = []): array
    {
        return $this->fetchAll($sql, $params);
    }

    /**
     * Public write helpers for controlled Employees cutover scripts/services.
     *
     * @param string $sql
     * @param array $params
     */
    public function executeStatementPublic(string $sql, array $params = []): bool
    {
        return $this->executeStatement($sql, $params);
    }

    /**
     * @param string $table
     * @param array $data
     */
    public function insertRowPublic(string $table, array $data): int
    {
        return $this->insertRow($table, $data);
    }

    /**
     * @param string $table
     * @return bool
     */
    public function hasTable(string $table): bool
    {
        $table = preg_replace('/[^a-zA-Z0-9_]/', '', $table);
        if ($table === '') {
            return false;
        }
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS c
             FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
             LIMIT 1',
            array($table)
        );
        return ((int) ($row['c'] ?? 0)) > 0;
    }
}
