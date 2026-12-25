<?php

namespace App\Models\ERP;

use Config\Database;
use RuntimeException;

/**
 * Shared ERP module integration queue (erp_module_integration_requests).
 * PHP 7.4.33 compatible.
 */
class ERPModuleIntegrationModel
{
    /** @var \mysqli|\CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct()
    {
        $this->db = $this->connectErp();
    }

    protected function connectErp()
    {
        foreach (array('erp_db', 'erp', 'core', 'default') as $group) {
            try {
                $db = Database::connect($group);
                if (method_exists($db, 'tableExists') && $db->tableExists('erp_module_integration_requests')) {
                    return $db;
                }
            } catch (\Throwable $e) {
                // try next
            }
        }

        $candidates = array('Config\\ERP_Database', 'Config\\Erp_Database');
        foreach ($candidates as $className) {
            if (class_exists($className) && method_exists($className, 'connect')) {
                return $className::connect();
            }
        }

        throw new RuntimeException('ERP database connection not available.');
    }

    public function queueRequest(array $data): int
    {
        $row = array(
            'request_id' => isset($data['request_id']) ? (int) $data['request_id'] : null,
            'brand_id' => (int) ($data['brand_id'] ?? 0),
            'branch_id' => isset($data['branch_id']) ? (int) $data['branch_id'] : null,
            'source_module' => (string) ($data['source_module'] ?? ''),
            'target_module' => (string) ($data['target_module'] ?? ''),
            'request_key' => (string) ($data['request_key'] ?? ''),
            'reference_type' => (string) ($data['reference_type'] ?? ''),
            'reference_id' => isset($data['reference_id']) ? (int) $data['reference_id'] : null,
            'request_status' => (string) ($data['request_status'] ?? 'pending'),
            'payload_json' => isset($data['payload']) ? json_encode($data['payload']) : (isset($data['payload_json']) ? $data['payload_json'] : null),
            'response_json' => null,
            'created_by_user_id' => isset($data['created_by_user_id']) ? (int) $data['created_by_user_id'] : null,
            'created_at' => date('Y-m-d H:i:s'),
            'processed_at' => null,
            'error_message' => null,
        );

        if ($this->isCiConnection()) {
            $this->db->table('erp_module_integration_requests')->insert($row);
            return (int) $this->db->insertID();
        }

        return $this->mysqliInsert('erp_module_integration_requests', $row);
    }

    public function findPending(string $sourceModule, string $targetModule, string $requestKey, string $referenceType, int $referenceId): array
    {
        if ($this->isCiConnection()) {
            $row = $this->db->table('erp_module_integration_requests')
                ->where('source_module', $sourceModule)
                ->where('target_module', $targetModule)
                ->where('request_key', $requestKey)
                ->where('reference_type', $referenceType)
                ->where('reference_id', $referenceId)
                ->whereIn('request_status', array('pending', 'processing'))
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();

            return is_array($row) ? $row : array();
        }

        return array();
    }

    public function ensureQueued(array $data): int
    {
        $existing = $this->findPending(
            (string) ($data['source_module'] ?? ''),
            (string) ($data['target_module'] ?? ''),
            (string) ($data['request_key'] ?? ''),
            (string) ($data['reference_type'] ?? ''),
            (int) ($data['reference_id'] ?? 0)
        );

        if (!empty($existing['id'])) {
            return (int) $existing['id'];
        }

        return $this->queueRequest($data);
    }

    public function markProcessed(int $id, array $response = array(), string $status = 'completed'): bool
    {
        $update = array(
            'request_status' => $status,
            'response_json' => json_encode($response),
            'processed_at' => date('Y-m-d H:i:s'),
            'error_message' => null,
        );

        if ($this->isCiConnection()) {
            return (bool) $this->db->table('erp_module_integration_requests')->where('id', $id)->update($update);
        }

        return false;
    }

    public function markFailed(int $id, string $message): bool
    {
        $update = array(
            'request_status' => 'failed',
            'error_message' => $message,
            'processed_at' => date('Y-m-d H:i:s'),
        );

        if ($this->isCiConnection()) {
            return (bool) $this->db->table('erp_module_integration_requests')->where('id', $id)->update($update);
        }

        return false;
    }

    public function listPending(string $targetModule, int $brandId, int $limit = 50): array
    {
        if (!$this->isCiConnection()) {
            return array();
        }

        return $this->db->table('erp_module_integration_requests')
            ->where('target_module', $targetModule)
            ->where('brand_id', $brandId)
            ->whereIn('request_status', array('pending', 'processing'))
            ->orderBy('id', 'ASC')
            ->get($limit)
            ->getResultArray();
    }

    protected function isCiConnection(): bool
    {
        return is_object($this->db) && method_exists($this->db, 'table');
    }

    protected function mysqliInsert(string $table, array $data): int
    {
        if (!($this->db instanceof \mysqli)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = implode(',', array_fill(0, count($columns), '?'));
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $columns) . '`) VALUES (' . $placeholders . ')';
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return 0;
        }

        $types = '';
        $values = array_values($data);
        foreach ($values as $v) {
            $types .= is_int($v) ? 'i' : (is_float($v) ? 'd' : 's');
        }

        $bind = array($types);
        foreach ($values as $k => $v) {
            $bind[] = &$values[$k];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
        $stmt->execute();
        $id = (int) $this->db->insert_id;
        $stmt->close();

        return $id;
    }
}
