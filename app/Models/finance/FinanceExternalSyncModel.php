<?php

namespace App\Models\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use RuntimeException;

/**
 * FinanceExternalSyncModel
 *
 * DB helper for Finance External API Sync Engine.
 * This model stays inside app/Models/Finance as per module model structure.
 * PHP 7.4.33 compatible.
 */
class FinanceExternalSyncModel
{
    /** @var BaseConnection */
    protected $db;

    protected $requestTable = 'finance_module_posting_requests';
    protected $sourceTable = 'finance_external_api_sources';
    protected $logTable = 'finance_external_sync_logs';

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function status($companyId)
    {
        $companyId = (int)$companyId;

        $status = array(
            'success' => true,
            'tables' => array(
                $this->requestTable => $this->tableExists($this->requestTable),
                $this->sourceTable => $this->tableExists($this->sourceTable),
                $this->logTable => $this->tableExists($this->logTable),
            ),
            'request_sync_columns' => array(),
            'sources' => array(),
            'recent_logs' => array(),
            'posting_request_sync_summary' => array(
                'total_with_sync_key' => 0,
                'pending' => 0,
                'approved' => 0,
                'posted' => 0,
                'failed' => 0,
            ),
        );

        if ($this->tableExists($this->requestTable)) {
            foreach (array('api_source_url', 'sync_key', 'sync_hash', 'last_synced_at') as $column) {
                $status['request_sync_columns'][$column] = $this->columnExists($this->requestTable, $column);
            }

            if ($this->columnExists($this->requestTable, 'sync_key')) {
                $rows = $this->db->table($this->requestTable)
                    ->select('status, COUNT(*) AS total_rows')
                    ->where('company_id', $companyId)
                    ->where('sync_key IS NOT NULL', null, false)
                    ->groupBy('status')
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    $key = strtolower((string)($row['status'] ?? ''));
                    $count = (int)($row['total_rows'] ?? 0);
                    if (array_key_exists($key, $status['posting_request_sync_summary'])) {
                        $status['posting_request_sync_summary'][$key] += $count;
                    }
                    $status['posting_request_sync_summary']['total_with_sync_key'] += $count;
                }
            }
        }

        if ($this->tableExists($this->sourceTable)) {
            $status['sources'] = $this->db->table($this->sourceTable)
                ->where('company_id', $companyId)
                ->orderBy('id', 'DESC')
                ->limit(20)
                ->get()
                ->getResultArray();
        }

        if ($this->tableExists($this->logTable)) {
            $status['recent_logs'] = $this->db->table($this->logTable)
                ->where('company_id', $companyId)
                ->orderBy('id', 'DESC')
                ->limit(20)
                ->get()
                ->getResultArray();
        }

        return $status;
    }

    public function getSource($sourceId, $companyId = null)
    {
        $this->requireTable($this->sourceTable);

        $builder = $this->db->table($this->sourceTable)
            ->where('id', (int)$sourceId);

        if ($companyId !== null) {
            $builder->where('company_id', (int)$companyId);
        }

        return $builder->get()->getRowArray();
    }

    public function listSources($companyId, $moduleKey = null)
    {
        $this->requireTable($this->sourceTable);

        $builder = $this->db->table($this->sourceTable)
            ->where('company_id', (int)$companyId)
            ->orderBy('id', 'DESC');

        if ($moduleKey !== null && trim((string)$moduleKey) !== '') {
            $builder->where('module_key', strtolower(trim((string)$moduleKey)));
        }

        return $builder->get()->getResultArray();
    }

    public function createSource(array $payload)
    {
        $this->requireTable($this->sourceTable);

        $now = date('Y-m-d H:i:s');
        $insert = array(
            'company_id' => (int)($payload['company_id'] ?? 1),
            'branch_id' => $this->nullableInt($payload['branch_id'] ?? null),
            'module_key' => strtolower(trim((string)($payload['module_key'] ?? ''))),
            'api_name' => trim((string)($payload['api_name'] ?? '')),
            'api_url' => trim((string)($payload['api_url'] ?? '')),
            'method' => strtoupper(trim((string)($payload['method'] ?? 'GET'))),
            'auth_type' => $this->nullableString($payload['auth_type'] ?? null),
            'auth_token' => $this->nullableString($payload['auth_token'] ?? null),
            'headers_json' => isset($payload['headers']) ? json_encode($payload['headers']) : ($payload['headers_json'] ?? null),
            'params_json' => isset($payload['params']) ? json_encode($payload['params']) : ($payload['params_json'] ?? null),
            'status' => strtolower(trim((string)($payload['status'] ?? 'active'))),
            'last_synced_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        );

        if ($insert['module_key'] === '') {
            throw new RuntimeException('Module key is required.');
        }
        if ($insert['api_name'] === '') {
            $insert['api_name'] = ucfirst($insert['module_key']) . ' Finance Events';
        }
        if ($insert['api_url'] === '') {
            throw new RuntimeException('API URL is required.');
        }
        if (!in_array($insert['method'], array('GET', 'POST'), true)) {
            throw new RuntimeException('Only GET and POST are supported for finance API sync sources.');
        }

        $ok = $this->db->table($this->sourceTable)->insert($insert);
        $this->assertWriteOk($ok, 'external API source insert');

        return (int)$this->db->insertID();
    }

    public function findRequestBySyncKey($companyId, $sourceModule, $syncKey)
    {
        if (!$this->tableExists($this->requestTable) || !$this->columnExists($this->requestTable, 'sync_key')) {
            return null;
        }

        $syncKey = trim((string)$syncKey);
        if ($syncKey === '') {
            return null;
        }

        return $this->db->table($this->requestTable)
            ->where('company_id', (int)$companyId)
            ->where('source_module', strtolower(trim((string)$sourceModule)))
            ->where('sync_key', $syncKey)
            ->get()
            ->getRowArray();
    }

    public function updateRequestSyncFields($requestId, array $syncData)
    {
        if (!$this->tableExists($this->requestTable)) {
            return false;
        }

        $allowed = array('api_source_url', 'sync_key', 'sync_hash', 'last_synced_at', 'updated_at');
        $update = array();

        foreach ($allowed as $column) {
            if (array_key_exists($column, $syncData) && $this->columnExists($this->requestTable, $column)) {
                $update[$column] = $syncData[$column];
            }
        }

        if (empty($update)) {
            return true;
        }

        if ($this->columnExists($this->requestTable, 'updated_at') && !isset($update['updated_at'])) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }

        $ok = $this->db->table($this->requestTable)
            ->where('id', (int)$requestId)
            ->update($update);

        $this->assertWriteOk($ok, 'posting request sync field update');
        return true;
    }

    public function beginSyncLog(array $payload)
    {
        if (!$this->tableExists($this->logTable)) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $insert = array(
            'company_id' => (int)($payload['company_id'] ?? 1),
            'source_id' => $this->nullableInt($payload['source_id'] ?? null),
            'module_key' => strtolower(trim((string)($payload['module_key'] ?? ''))),
            'api_url' => $this->nullableString($payload['api_url'] ?? null),
            'run_key' => $payload['run_key'] ?? uniqid('fin_sync_', true),
            'started_at' => $now,
            'completed_at' => null,
            'success' => 0,
            'http_status' => $this->nullableInt($payload['http_status'] ?? null),
            'imported_count' => 0,
            'duplicate_count' => 0,
            'failed_count' => 0,
            'skipped_count' => 0,
            'error_message' => null,
            'request_json' => isset($payload['request']) ? json_encode($payload['request']) : null,
            'response_excerpt' => null,
            'created_at' => $now,
        );

        $ok = $this->db->table($this->logTable)->insert($insert);
        $this->assertWriteOk($ok, 'external sync log insert');
        return (int)$this->db->insertID();
    }

    public function finishSyncLog($logId, array $payload)
    {
        if ($logId === null || !$this->tableExists($this->logTable)) {
            return false;
        }

        $update = array(
            'completed_at' => date('Y-m-d H:i:s'),
            'success' => !empty($payload['success']) ? 1 : 0,
            'http_status' => $this->nullableInt($payload['http_status'] ?? null),
            'imported_count' => (int)($payload['imported_count'] ?? 0),
            'duplicate_count' => (int)($payload['duplicate_count'] ?? 0),
            'failed_count' => (int)($payload['failed_count'] ?? 0),
            'skipped_count' => (int)($payload['skipped_count'] ?? 0),
            'error_message' => $this->nullableString($payload['error_message'] ?? null),
            'response_excerpt' => $this->nullableString($payload['response_excerpt'] ?? null),
        );

        $ok = $this->db->table($this->logTable)->where('id', (int)$logId)->update($update);
        $this->assertWriteOk($ok, 'external sync log update');
        return true;
    }

    public function markSourceSynced($sourceId)
    {
        if (!$this->tableExists($this->sourceTable)) {
            return false;
        }

        $ok = $this->db->table($this->sourceTable)
            ->where('id', (int)$sourceId)
            ->update(array('last_synced_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s')));

        $this->assertWriteOk($ok, 'external API source last sync update');
        return true;
    }

    public function tableExists($table)
    {
        try {
            return $this->db->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function columnExists($table, $column)
    {
        if (!$this->tableExists($table)) {
            return false;
        }

        try {
            return in_array($column, $this->db->getFieldNames($table), true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function requireTable($table)
    {
        if (!$this->tableExists($table)) {
            throw new RuntimeException('Missing table `' . $table . '`. Run finance_external_api_sync_install.sql first.');
        }
    }

    protected function assertWriteOk($result, $context)
    {
        $error = $this->db->error();
        if ($result === false || !empty($error['code'])) {
            throw new RuntimeException($context . ' failed. MySQL #' . $error['code'] . ': ' . $error['message']);
        }
    }

    protected function nullableString($value)
    {
        $value = trim((string)$value);
        return $value === '' ? null : $value;
    }

    protected function nullableInt($value)
    {
        if ($value === null || $value === '') {
            return null;
        }
        $int = (int)$value;
        return $int > 0 ? $int : null;
    }
}
