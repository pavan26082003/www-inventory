<?php

namespace App\Models\CustomerSupport;

/**
 * Create-ticket idempotency store.
 * PHP 7.4.33 compatible.
 */
class ApiIdempotencyModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_api_idempotency';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = array();

    public function isReady()
    {
        return $this->db->tableExists($this->table);
    }

    public function findByClientKey($clientId, $moduleCode, $key)
    {
        if (!$this->isReady() || trim((string) $key) === '') {
            return null;
        }

        return $this->db->table($this->table)
            ->where('client_id', (int) $clientId)
            ->where('module_code', (string) $moduleCode)
            ->where('idempotency_key', (string) $key)
            ->get()
            ->getRowArray();
    }

    /**
     * Active (non-expired) row for the ownership tuple.
     *
     * @param int $clientId
     * @param string $moduleCode
     * @param string $key
     * @return array|null
     */
    public function findActive($clientId, $moduleCode, $key)
    {
        $row = $this->findByClientKey($clientId, $moduleCode, $key);
        if (!$row) {
            return null;
        }
        if ($this->isExpired($row)) {
            return null;
        }
        return $row;
    }

    /**
     * Atomic reservation using UNIQUE (client_id, module_code, idempotency_key).
     *
     * @return array{ok:bool,owner?:bool,row?:array,conflict?:bool,in_progress?:bool}
     */
    public function reserve($clientId, $moduleCode, $key, $requestHash, $expiresAt)
    {
        if (!$this->isReady() || trim((string) $key) === '') {
            return array('ok' => false);
        }

        $clientId = (int) $clientId;
        $moduleCode = (string) $moduleCode;
        $key = (string) $key;
        $now = date('Y-m-d H:i:s');

        $insert = array(
            'client_id' => $clientId,
            'module_code' => $moduleCode,
            'idempotency_key' => $key,
            'request_hash' => (string) $requestHash,
            'response_status' => 0,
            'response_json' => null,
            'ticket_id' => null,
            'created_at' => $now,
            'expires_at' => $expiresAt
        );
        if ($this->hasStatusColumn()) {
            $insert['status'] = 'pending';
        }

        $inserted = false;
        try {
            $inserted = (bool) $this->db->table($this->table)->insert($insert);
        } catch (\Throwable $e) {
            $inserted = false;
        }

        if ($inserted) {
            $newId = (int) $this->db->insertID();
            if ($newId > 0) {
                $insert['id'] = $newId;
                return array('ok' => true, 'owner' => true, 'row' => $insert);
            }
            $inserted = false;
        }

        $row = $this->findByClientKey($clientId, $moduleCode, $key);
        if (!$row) {
            return array('ok' => false);
        }

        if ($this->isExpired($row)) {
            $reclaimed = $this->reclaimExpired($row, $requestHash, $expiresAt);
            if ($reclaimed) {
                return array('ok' => true, 'owner' => true, 'row' => $reclaimed);
            }
            $row = $this->findByClientKey($clientId, $moduleCode, $key);
            if (!$row) {
                return array('ok' => false);
            }
        }

        if (!is_array($row)) {
            return array('ok' => false);
        }

        if (!hash_equals((string) $row['request_hash'], (string) $requestHash)) {
            return array('ok' => true, 'owner' => false, 'conflict' => true, 'row' => $row);
        }

        if ($this->hasCompletedResponse($row)) {
            return array('ok' => true, 'owner' => false, 'row' => $row);
        }

        return array('ok' => true, 'owner' => false, 'in_progress' => true, 'row' => $row);
    }

    public function complete($id, $responseStatus, $responseJson, $ticketId)
    {
        if (!$this->isReady() || (int) $id <= 0) {
            return false;
        }

        $data = array(
            'response_status' => (int) $responseStatus,
            'response_json' => $responseJson,
            'ticket_id' => $ticketId > 0 ? (int) $ticketId : null
        );
        if ($this->hasStatusColumn()) {
            $data['status'] = 'completed';
        }

        return $this->db->table($this->table)
            ->where('id', (int) $id)
            ->update($data);
    }

    public function store(array $row)
    {
        if (!$this->isReady()) {
            return 0;
        }

        $this->db->table($this->table)->insert($row);
        return (int) $this->db->insertID();
    }

    protected function reclaimExpired(array $row, $requestHash, $expiresAt)
    {
        $builder = $this->db->table($this->table)
            ->where('id', (int) $row['id']);

        if (!empty($row['expires_at'])) {
            $builder->where('expires_at <', date('Y-m-d H:i:s'));
        }

        $data = array(
            'request_hash' => (string) $requestHash,
            'response_status' => 0,
            'response_json' => null,
            'ticket_id' => null,
            'created_at' => date('Y-m-d H:i:s'),
            'expires_at' => $expiresAt
        );
        if ($this->hasStatusColumn()) {
            $data['status'] = 'pending';
        }

        $ok = $builder->update($data);
        if (!$ok || $this->db->affectedRows() < 1) {
            return null;
        }

        $fresh = $this->findByClientKey(
            (int) $row['client_id'],
            (string) $row['module_code'],
            (string) $row['idempotency_key']
        );
        return $fresh ? $fresh : $row;
    }

    protected function isExpired(array $row)
    {
        if (empty($row['expires_at'])) {
            return false;
        }
        return strtotime((string) $row['expires_at']) <= time();
    }

    protected function hasCompletedResponse(array $row)
    {
        if ($this->hasStatusColumn() && isset($row['status']) && strtolower((string) $row['status']) === 'completed') {
            return trim((string) (isset($row['response_json']) ? $row['response_json'] : '')) !== '';
        }
        return trim((string) (isset($row['response_json']) ? $row['response_json'] : '')) !== '';
    }

    protected function hasStatusColumn()
    {
        static $has = null;
        if ($has !== null) {
            return $has;
        }
        try {
            $has = $this->db->fieldExists('status', $this->table);
        } catch (\Throwable $e) {
            $has = false;
        }
        return $has;
    }
}
