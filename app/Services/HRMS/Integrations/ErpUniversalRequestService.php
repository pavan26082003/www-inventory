<?php

namespace App\Services\HRMS\Integrations;

use Config\ERP_Database;
use RuntimeException;

/**
 * HRMS-owned ERP request bridge.
 * Preserves the existing erp_requests contract and ERP database ownership.
 * Does not load or extend the separate ERP service implementation.
 * PHP 7.4 compatible.
 */
class ErpUniversalRequestService
{
    /** @var \mysqli */
    protected $db;

    public function __construct()
    {
        $this->db = ERP_Database::connect();
    }

    /**
     * Create or return an existing idempotent erp_requests row.
     *
     * @return array{id:int,request_no:string,request_status:string,fulfillment_status:string,duplicate:bool,correlation_id:string,idempotency_key:string}
     */
    public function createRequest(array $payload, int $actorUserId = 0): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($payload['brand_id'] ?? '');
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new RuntimeException('brand_id is required.');
        }
        $brandColumn = $this->db->query("SHOW COLUMNS FROM erp_requests LIKE 'brand_id'");
        $brandType = $brandColumn ? (string) (($brandColumn->fetch_assoc())['Type'] ?? '') : '';
        if (!preg_match('/^(?:var)?char\b/i', $brandType)) {
            throw new RuntimeException('ERP request storage does not yet support canonical Factor company IDs. No request was created.');
        }
        $rawBranch = trim((string) ($payload['branch_id'] ?? ''));
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($rawBranch);
        if ($rawBranch !== '' && $branchId === '') {
            throw new RuntimeException('A valid Factor branch ID is required. No request was created.');
        }

        $requestType = $this->safe($payload['request_type'] ?? 'hrms_appraisal_action', 80);
        if ($requestType === '') {
            $requestType = 'hrms_appraisal_action';
        }

        $sourceModule = $this->safe($payload['source_module'] ?? 'hrms_appraisals', 80);
        $targetModule = $this->safe($payload['target_module'] ?? 'erp', 80);
        $title = $this->safe($payload['request_title'] ?? ($payload['title'] ?? 'HRMS appraisal action'), 220);
        if ($title === '') {
            $title = 'HRMS appraisal action';
        }

        $idempotencyKey = $this->safe($payload['idempotency_key'] ?? '', 180);
        if ($idempotencyKey === '') {
            throw new RuntimeException('idempotency_key is required.');
        }

        $correlationId = $this->safe($payload['correlation_id'] ?? '', 120);
        if ($correlationId === '') {
            $correlationId = 'ERP-CORR-' . strtoupper(substr(md5($idempotencyKey . microtime(true)), 0, 12));
        }

        $existing = $this->findByIdempotency($idempotencyKey);
        if (!empty($existing['id'])) {
            return $this->formatCreateResult($existing, true, $correlationId, $idempotencyKey);
        }

        $requestNo = $this->safe($payload['request_no'] ?? '', 80);
        if ($requestNo === '') {
            $requestNo = $this->nextRequestNo($brandId, $requestType);
        }

        $now = date('Y-m-d H:i:s');
        $bodyPayload = isset($payload['payload']) && is_array($payload['payload']) ? $payload['payload'] : $payload;
        $row = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'department_id' => $this->intOrNull($payload['department_id'] ?? 0),
            'request_no' => $requestNo,
            'request_title' => $title,
            'request_description' => $this->nullIfEmpty($payload['request_description'] ?? ''),
            'request_type' => $requestType,
            'request_category' => $this->nullIfEmpty($payload['request_category'] ?? 'hrms_appraisal'),
            'source_module' => $sourceModule,
            'source_reference_type' => $this->nullIfEmpty($payload['source_reference_type'] ?? 'hrms_appraisal_action_request'),
            'source_reference_id' => $this->intOrNull($payload['source_reference_id'] ?? 0),
            'source_reference_no' => $this->nullIfEmpty($payload['source_reference_no'] ?? ''),
            'target_module' => $targetModule,
            'target_reference_type' => $this->nullIfEmpty($payload['target_reference_type'] ?? ''),
            'priority' => in_array(($payload['priority'] ?? 'normal'), array('low', 'normal', 'high', 'urgent'), true) ? $payload['priority'] : 'normal',
            'request_status' => 'submitted',
            'approval_status' => 'pending',
            'fulfillment_status' => 'not_started',
            'requested_by_user_id' => $actorUserId > 0 ? $actorUserId : $this->intOrNull($payload['requested_by_user_id'] ?? 0),
            'request_payload_json' => json_encode($bodyPayload),
            'meta_json' => json_encode(array(
                'created_from' => 'erp_universal_requests_api',
                'schema_version' => 'v1',
                'identity' => array(
                    'correlation_id' => $correlationId,
                    'idempotency_key' => $idempotencyKey,
                    'actor_user_id' => $actorUserId,
                ),
            )),
            'idempotency_key' => $idempotencyKey,
            'correlation_id' => $correlationId,
            'status' => 'active',
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
            'submitted_at' => $now,
        );

        $id = $this->insertFiltered('erp_requests', $row);
        if ($id <= 0) {
            // Race on unique idempotency_key — return winner.
            $existing = $this->findByIdempotency($idempotencyKey);
            if (!empty($existing['id'])) {
                return $this->formatCreateResult($existing, true, $correlationId, $idempotencyKey);
            }
            throw new RuntimeException('Unable to create ERP request.');
        }

        $created = $this->findById($id);
        return $this->formatCreateResult($created ?: array_merge($row, array('id' => $id)), false, $correlationId, $idempotencyKey);
    }

    /**
     * @return array{found:bool,id?:int,request_no?:string,request_status?:string,fulfillment_status?:string,completed?:bool}
     */
    public function getRequestStatus(array $query): array
    {
        $row = null;
        $id = (int) ($query['id'] ?? ($query['request_id'] ?? 0));
        $requestNo = $this->safe($query['request_no'] ?? '', 80);
        $idempotencyKey = $this->safe($query['idempotency_key'] ?? '', 180);
        $correlationId = $this->safe($query['correlation_id'] ?? '', 120);

        if ($id > 0) {
            $row = $this->findById($id);
        } elseif ($idempotencyKey !== '') {
            $row = $this->findByIdempotency($idempotencyKey);
        } elseif ($requestNo !== '') {
            $row = $this->fetchOne('SELECT * FROM erp_requests WHERE request_no = ? LIMIT 1', array($requestNo));
        } elseif ($correlationId !== '') {
            $row = $this->fetchOne('SELECT * FROM erp_requests WHERE correlation_id = ? ORDER BY id DESC LIMIT 1', array($correlationId));
        }

        if (empty($row['id'])) {
            return array('found' => false);
        }

        $requestStatus = strtolower(trim((string) ($row['request_status'] ?? '')));
        $fulfillment = strtolower(trim((string) ($row['fulfillment_status'] ?? '')));
        $completed = in_array($fulfillment, array('completed', 'fulfilled', 'applied', 'closed'), true)
            || in_array($requestStatus, array('completed', 'closed', 'fulfilled'), true);

        return array(
            'found' => true,
            'id' => (int) $row['id'],
            'request_no' => (string) ($row['request_no'] ?? ''),
            'request_status' => $requestStatus,
            'fulfillment_status' => $fulfillment,
            'approval_status' => (string) ($row['approval_status'] ?? ''),
            'correlation_id' => (string) ($row['correlation_id'] ?? ''),
            'idempotency_key' => (string) ($row['idempotency_key'] ?? ''),
            'completed' => $completed,
            'failed' => in_array($requestStatus, array('failed', 'rejected', 'cancelled'), true)
                || in_array($fulfillment, array('failed', 'rejected', 'cancelled'), true),
        );
    }

    private function formatCreateResult(array $row, bool $duplicate, string $correlationId, string $idempotencyKey): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'request_no' => (string) ($row['request_no'] ?? ''),
            'request_status' => (string) ($row['request_status'] ?? 'submitted'),
            'fulfillment_status' => (string) ($row['fulfillment_status'] ?? 'not_started'),
            'duplicate' => $duplicate,
            'correlation_id' => (string) ($row['correlation_id'] ?? $correlationId),
            'idempotency_key' => (string) ($row['idempotency_key'] ?? $idempotencyKey),
            // Creation/acceptance is not business completion.
            'business_completed' => false,
        );
    }

    /**
     * Mark an ERP request as business-completed after a target module applied the change.
     */
    public function markCompleted(int $id = 0, string $idempotencyKey = ''): bool
    {
        $row = $id > 0 ? $this->findById($id) : $this->findByIdempotency($idempotencyKey);
        if (empty($row['id'])) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        return $this->updateFiltered('erp_requests', array(
            'request_status' => 'completed',
            'approval_status' => 'approved',
            'fulfillment_status' => 'completed',
            'updated_at' => $now,
            'completed_at' => $now,
        ), (int) $row['id']);
    }

    /**
     * Mark an ERP request rejected/cancelled when appraisal action is rejected.
     */
    public function markRejected(int $id = 0, string $idempotencyKey = '', string $reason = ''): bool
    {
        $row = $id > 0 ? $this->findById($id) : $this->findByIdempotency($idempotencyKey);
        if (empty($row['id'])) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $data = array(
            'request_status' => 'cancelled',
            'approval_status' => 'rejected',
            'fulfillment_status' => 'cancelled',
            'updated_at' => $now,
        );
        if ($reason !== '') {
            $data['request_description'] = $reason;
        }
        return $this->updateFiltered('erp_requests', $data, (int) $row['id']);
    }

    private function findByIdempotency(string $key): ?array
    {
        if ($key === '') {
            return null;
        }
        return $this->fetchOne('SELECT * FROM erp_requests WHERE idempotency_key = ? LIMIT 1', array($key));
    }

    private function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        return $this->fetchOne('SELECT * FROM erp_requests WHERE id = ? LIMIT 1', array($id));
    }

    private function nextRequestNo($brandId, string $requestType): string
    {
        $prefix = 'APPR-' . $brandId . '-' . strtoupper(substr(preg_replace('/[^a-z0-9]+/i', '', $requestType), 0, 6));
        return $prefix . '-' . date('YmdHis') . '-' . strtoupper(substr(md5(uniqid((string) mt_rand(), true)), 0, 4));
    }

    private function insertFiltered(string $table, array $row): int
    {
        $columns = $this->tableColumns($table);
        if (empty($columns)) {
            throw new RuntimeException('erp_requests table is not available.');
        }
        $filtered = array();
        foreach ($row as $k => $v) {
            if (isset($columns[$k])) {
                $filtered[$k] = $v;
            }
        }
        if (empty($filtered)) {
            throw new RuntimeException('No compatible erp_requests columns for insert.');
        }
        $cols = array_keys($filtered);
        $placeholders = array_fill(0, count($cols), '?');
        $types = '';
        $values = array();
        foreach ($filtered as $v) {
            if (is_int($v)) {
                $types .= 'i';
            } elseif (is_float($v)) {
                $types .= 'd';
            } else {
                $types .= 's';
                if ($v === null) {
                    $v = null;
                } else {
                    $v = (string) $v;
                }
            }
            $values[] = $v;
        }
        $sql = 'INSERT INTO `' . $table . '` (`' . implode('`,`', $cols) . '`) VALUES (' . implode(',', $placeholders) . ')';
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new RuntimeException('ERP insert prepare failed: ' . $this->db->error);
        }
        $bind = array($types);
        foreach ($values as $i => $v) {
            $bind[] = &$values[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
        if (!$stmt->execute()) {
            $err = $stmt->error;
            $stmt->close();
            // Duplicate key → caller handles race.
            if (stripos($err, 'Duplicate') !== false) {
                return 0;
            }
            throw new RuntimeException('ERP insert failed: ' . $err);
        }
        $id = (int) $stmt->insert_id;
        $stmt->close();
        return $id;
    }

    private function updateFiltered(string $table, array $row, int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $columns = $this->tableColumns($table);
        if (empty($columns)) {
            return false;
        }
        $filtered = array();
        foreach ($row as $k => $v) {
            if (isset($columns[$k])) {
                $filtered[$k] = $v;
            }
        }
        if (empty($filtered)) {
            return false;
        }
        $sets = array();
        $types = '';
        $values = array();
        foreach ($filtered as $k => $v) {
            $sets[] = '`' . $k . '` = ?';
            if (is_int($v)) {
                $types .= 'i';
            } elseif (is_float($v)) {
                $types .= 'd';
            } else {
                $types .= 's';
                $v = $v === null ? null : (string) $v;
            }
            $values[] = $v;
        }
        $types .= 'i';
        $values[] = $id;
        $sql = 'UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE id = ? LIMIT 1';
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return false;
        }
        $bind = array($types);
        foreach ($values as $i => $v) {
            $bind[] = &$values[$i];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
        $ok = $stmt->execute();
        $stmt->close();
        return (bool) $ok;
    }

    private function tableColumns(string $table): array
    {
        $out = array();
        $res = @$this->db->query('SHOW COLUMNS FROM `' . $this->db->real_escape_string($table) . '`');
        if (!$res) {
            return $out;
        }
        while ($row = $res->fetch_assoc()) {
            $out[$row['Field']] = true;
        }
        $res->free();
        return $out;
    }

    private function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            return null;
        }
        if (!empty($params)) {
            $types = str_repeat('s', count($params));
            $bind = array($types);
            foreach ($params as $i => $v) {
                $params[$i] = (string) $v;
                $bind[] = &$params[$i];
            }
            call_user_func_array(array($stmt, 'bind_param'), $bind);
        }
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return is_array($row) ? $row : null;
    }

    private function safe($value, int $max): string
    {
        $s = trim((string) $value);
        if ($max > 0 && strlen($s) > $max) {
            $s = substr($s, 0, $max);
        }
        return $s;
    }

    private function nullIfEmpty($value)
    {
        $s = trim((string) $value);
        return $s === '' ? null : $s;
    }

    private function intOrNull($value)
    {
        $n = (int) $value;
        return $n > 0 ? $n : null;
    }
}
