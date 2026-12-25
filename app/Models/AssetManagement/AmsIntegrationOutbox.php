<?php

namespace App\Models\AssetManagement;

/**
 * Durable, lease-claimed AMS → AssetsTag synchronization outbox.
 */
class AmsIntegrationOutbox extends AssetManagementBaseModel
{
    protected $table = 'amserp_integration_outbox';
    protected $maxAttempts = 8;
    protected $leaseSeconds = 120;

    public function enqueue($brandId, $entityType, $entityId, $operation, array $payload, $idempotencyKey = null)
    {
        $brandId = (int) $brandId;
        $entityType = trim((string) $entityType);
        $entityId = trim((string) $entityId);
        $operation = trim((string) $operation);
        if ($brandId <= 0 || $entityType === '' || $entityId === '' || $operation === '') {
            throw new \InvalidArgumentException('Outbox enqueue requires brand_id, entity_type, entity_id, and operation.');
        }
        if (!$this->tableReady()) {
            return 0;
        }

        $idempotencyKey = trim((string) ($idempotencyKey !== null
            ? $idempotencyKey
            : ($brandId . ':' . $entityType . ':' . $entityId . ':' . $operation)));
        $payload['brand_id'] = $brandId;
        $payload['idempotency_key'] = $idempotencyKey;
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table($this->table)
            ->where('idempotency_key', $idempotencyKey)
            ->get(1)->getRowArray();

        if ($existing) {
            $status = strtolower((string) ($existing['status'] ?? ''));
            if ($status === 'synced') {
                return (int) $existing['id'];
            }
            $leaseActive = $status === 'processing'
                && !empty($existing['lease_expires_at'])
                && strtotime((string) $existing['lease_expires_at']) > time();
            if ($leaseActive) {
                return (int) $existing['id'];
            }
            $this->db->table($this->table)->where('id', (int) $existing['id'])->update(array(
                'payload_json' => $this->encode($payload),
                'status' => 'pending',
                'last_error' => null,
                'lease_token' => null,
                'lease_expires_at' => null,
                'updated_at' => $now,
            ));
            return (int) $existing['id'];
        }

        try {
            $saved = $this->db->table($this->table)->insert(array(
                'brand_id' => $brandId,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'operation' => $operation,
                'payload_json' => $this->encode($payload),
                'status' => 'pending',
                'attempts' => 0,
                'last_error' => null,
                'lease_token' => null,
                'lease_expires_at' => null,
                'idempotency_key' => $idempotencyKey,
                'created_at' => $now,
                'updated_at' => $now,
                'synced_at' => null,
            ));
            if ($saved) {
                return (int) $this->db->insertID();
            }
        } catch (\Throwable $e) {
            // A concurrent enqueue may have won the unique idempotency-key race.
        }

        $winner = $this->db->table($this->table)
            ->where('idempotency_key', $idempotencyKey)
            ->get(1)->getRowArray();
        if ($winner) {
            return (int) $winner['id'];
        }
        throw new \RuntimeException('Could not queue the Asset Master synchronization item.');
    }

    public function processPending($limit = 20)
    {
        if (!$this->tableReady()) {
            return array('processed' => 0, 'synced' => 0, 'failed' => 0);
        }
        $limit = max(1, min(100, (int) $limit));
        $now = date('Y-m-d H:i:s');
        $ids = $this->db->table($this->table)
            ->select('id')
            ->groupStart()
                ->where('status', 'pending')
                ->orGroupStart()
                    ->where('status', 'failed')
                    ->where('attempts <', (int) $this->maxAttempts)
                ->groupEnd()
                ->orGroupStart()
                    ->where('status', 'processing')
                    ->where('lease_expires_at <', $now)
                ->groupEnd()
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->limit($limit * 3)
            ->get()->getResultArray();

        $processed = 0;
        $synced = 0;
        $failed = 0;
        $client = new AssetsTagClient();
        foreach ($ids as $candidate) {
            if ($processed >= $limit) {
                break;
            }
            $claim = $this->claim((int) ($candidate['id'] ?? 0));
            if (!$claim) {
                continue;
            }
            $processed++;
            $id = (int) $claim['id'];
            $token = (string) $claim['lease_token'];
            $brandId = (int) $claim['brand_id'];
            $payload = json_decode((string) ($claim['payload_json'] ?? ''), true);
            $payload = is_array($payload) ? $payload : array();
            $payload['brand_id'] = $brandId;
            $payload['idempotency_key'] = (string) ($claim['idempotency_key'] ?? '');

            try {
                if ($this->dispatch($client, (string) $claim['operation'], $payload, $brandId, $id, $token)) {
                    $this->markSynced($id, $token);
                    $synced++;
                } else {
                    $this->markFailed($id, 'Asset Master synchronization returned an unsuccessful response.', $token);
                    $failed++;
                }
            } catch (\Throwable $e) {
                $this->markFailed($id, $e->getMessage(), $token);
                $failed++;
            }
        }
        return array('processed' => $processed, 'synced' => $synced, 'failed' => $failed);
    }

    /** Process one newly-created row without competing with another worker. */
    public function processOne($id)
    {
        $claim = $this->claim((int) $id);
        if (!$claim) {
            return false;
        }
        $token = (string) $claim['lease_token'];
        $payload = json_decode((string) ($claim['payload_json'] ?? ''), true);
        $payload = is_array($payload) ? $payload : array();
        $payload['brand_id'] = (int) $claim['brand_id'];
        $payload['idempotency_key'] = (string) ($claim['idempotency_key'] ?? '');
        try {
            $ok = $this->dispatch(
                new AssetsTagClient(),
                (string) $claim['operation'],
                $payload,
                (int) $claim['brand_id'],
                (int) $claim['id'],
                $token
            );
            if ($ok) {
                $this->markSynced((int) $claim['id'], $token);
                return true;
            }
            $this->markFailed((int) $claim['id'], 'Asset Master synchronization returned an unsuccessful response.', $token);
        } catch (\Throwable $e) {
            $this->markFailed((int) $claim['id'], $e->getMessage(), $token);
        }
        return false;
    }

    public function retry($brandId, $id)
    {
        $row = $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('brand_id', (int) $brandId)
            ->get(1)->getRowArray();
        if (!$row) {
            throw new \RuntimeException('Synchronization item not found.');
        }
        if ((string) ($row['status'] ?? '') === 'processing'
            && !empty($row['lease_expires_at'])
            && strtotime((string) $row['lease_expires_at']) > time()
        ) {
            throw new \RuntimeException('This synchronization item is already being processed.');
        }
        $this->db->table($this->table)->where('id', (int) $id)->where('brand_id', (int) $brandId)->update(array(
            'status' => 'pending',
            'attempts' => 0,
            'last_error' => null,
            'lease_token' => null,
            'lease_expires_at' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return $this->processOne((int) $id);
    }

    public function listForBrand($brandId, $limit = 100)
    {
        return $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->orderBy('id', 'DESC')
            ->limit(max(1, min(200, (int) $limit)))
            ->get()->getResultArray();
    }

    protected function claim($id)
    {
        if ((int) $id <= 0) {
            return null;
        }
        $existing = $this->db->table($this->table)->where('id', (int) $id)->get(1)->getRowArray();
        if (!$existing || (int) ($existing['attempts'] ?? 0) >= $this->maxAttempts) {
            return null;
        }
        $token = bin2hex(random_bytes(16));
        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + $this->leaseSeconds);
        $builder = $this->db->table($this->table)->where('id', (int) $id)
            ->groupStart()
                ->where('status', 'pending')
                ->orWhere('status', 'failed')
                ->orGroupStart()
                    ->where('status', 'processing')
                    ->where('lease_expires_at <', $now)
                ->groupEnd()
            ->groupEnd();
        $builder->update(array(
            'status' => 'processing',
            'attempts' => ((int) ($existing['attempts'] ?? 0)) + 1,
            'lease_token' => $token,
            'lease_expires_at' => $expires,
            'last_error' => null,
            'updated_at' => $now,
        ));
        if ((int) $this->db->affectedRows() !== 1) {
            return null;
        }
        return $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('lease_token', $token)
            ->get(1)->getRowArray();
    }

    public function markSynced($id, $token = null)
    {
        $builder = $this->db->table($this->table)->where('id', (int) $id);
        if ($token !== null) {
            $builder->where('lease_token', (string) $token);
        }
        $now = date('Y-m-d H:i:s');
        $builder->update(array(
            'status' => 'synced',
            'last_error' => null,
            'lease_token' => null,
            'lease_expires_at' => null,
            'synced_at' => $now,
            'updated_at' => $now,
        ));
    }

    public function markFailed($id, $error, $token = null)
    {
        $builder = $this->db->table($this->table)->where('id', (int) $id);
        if ($token !== null) {
            $builder->where('lease_token', (string) $token);
        }
        $builder->update(array(
            'status' => 'failed',
            'last_error' => substr(trim((string) $error), 0, 1000),
            'lease_token' => null,
            'lease_expires_at' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    public function latestStatus($brandId, $entityType, $entityId)
    {
        if (!$this->tableReady()) {
            return null;
        }
        $row = $this->db->table($this->table)
            ->where('brand_id', (int) $brandId)
            ->where('entity_type', (string) $entityType)
            ->where('entity_id', (string) $entityId)
            ->orderBy('id', 'DESC')->get(1)->getRowArray();
        if (!$row) {
            return null;
        }
        return array(
            'id' => (int) $row['id'],
            'status' => (string) ($row['status'] ?? ''),
            'operation' => (string) ($row['operation'] ?? ''),
            'attempts' => (int) ($row['attempts'] ?? 0),
            'last_error' => (string) ($row['last_error'] ?? ''),
            'synced_at' => (string) ($row['synced_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    protected function dispatch(AssetsTagClient $client, $operation, array $payload, $brandId, $rowId, $token)
    {
        switch ($operation) {
            case 'asset.create':
                $identity = (string) ($payload['tag_192'] ?? $payload['node_id'] ?? $payload['asset_id'] ?? '');
                if ($identity === '') {
                    throw new \RuntimeException('Asset Master create synchronization is missing an identity.');
                }
                $existing = $client->getAsset($identity, (int) $brandId);
                if (!empty($existing['success']) && !empty($existing['data'])) {
                    return true;
                }
                return !empty($client->createAsset($payload, (int) $brandId)['success']);

            case 'asset.update':
                $identity = (string) ($payload['identity'] ?? $payload['asset_id'] ?? '');
                $body = isset($payload['body']) && is_array($payload['body']) ? $payload['body'] : $payload;
                unset($body['identity'], $body['body']);
                return !empty($client->updateAsset($identity, $body, (int) $brandId)['success']);

            case 'transfer.create_complete':
                $transferNo = (string) ($payload['remote_transfer_no'] ?? '');
                if ($transferNo === '') {
                    $createPayload = isset($payload['transfer']) && is_array($payload['transfer']) ? $payload['transfer'] : $payload;
                    $createPayload['source_reference'] = (string) ($payload['idempotency_key'] ?? '');
                    $create = $client->createTransfer($createPayload, (int) $brandId);
                    if (empty($create['success'])) {
                        return false;
                    }
                    $transferNo = (string) ($create['data']['transferNo'] ?? $create['data']['transfer_no'] ?? '');
                    if ($transferNo === '') {
                        throw new \RuntimeException('Asset Master did not return a transfer reference.');
                    }
                    $payload['remote_transfer_no'] = $transferNo;
                    $this->persistPayload($rowId, $token, $payload);
                }
                return !empty($client->completeTransfer($transferNo, (int) $brandId)['success']);

            case 'disposal.create_complete':
                $disposalNo = (string) ($payload['remote_disposal_no'] ?? '');
                if ($disposalNo === '') {
                    $createPayload = isset($payload['disposal']) && is_array($payload['disposal']) ? $payload['disposal'] : $payload;
                    $createPayload['source_reference'] = (string) ($payload['idempotency_key'] ?? '');
                    $create = $client->createDisposal($createPayload, (int) $brandId);
                    if (empty($create['success'])) {
                        return false;
                    }
                    $disposalNo = (string) ($create['data']['disposalNo'] ?? $create['data']['disposal_no'] ?? '');
                    if ($disposalNo === '') {
                        throw new \RuntimeException('Asset Master did not return a disposal reference.');
                    }
                    $payload['remote_disposal_no'] = $disposalNo;
                    $this->persistPayload($rowId, $token, $payload);
                }
                return !empty($client->completeDisposal($disposalNo, (int) $brandId)['success']);
        }
        throw new \RuntimeException('Unknown outbox operation: ' . $operation);
    }

    protected function persistPayload($id, $token, array $payload)
    {
        $ok = $this->db->table($this->table)
            ->where('id', (int) $id)
            ->where('lease_token', (string) $token)
            ->update(array('payload_json' => $this->encode($payload), 'updated_at' => date('Y-m-d H:i:s')));
        if (!$ok) {
            throw new \RuntimeException('Could not persist the remote synchronization reference.');
        }
    }

    protected function encode(array $payload)
    {
        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function tableReady()
    {
        try {
            return $this->db->tableExists($this->table);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
