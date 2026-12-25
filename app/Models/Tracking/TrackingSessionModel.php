<?php

declare(strict_types=1);

namespace App\Models\Tracking;

class TrackingSessionModel extends TrackingBaseModel
{
    protected string $table = 'tracking_sessions';

    public function createSession(array $data): int
    {
        return $this->insertRow($this->table, $data);
    }

    public function findById(int $id): array
    {
        return $this->fetchOne("SELECT * FROM {$this->table} WHERE id = ? LIMIT 1", array($id));
    }

    public function updateById(int $id, array $data): bool
    {
        $data['updated_at'] = $data['updated_at'] ?? $this->now();
        return $this->updateRows($this->table, $data, array('id' => $id));
    }

    public function updateLastLocation(int $id, array $data): bool
    {
        $payload = array(
            'last_lat' => $data['latitude'] ?? null,
            'last_lng' => $data['longitude'] ?? null,
            'last_accuracy_meters' => $data['accuracy_meters'] ?? null,
            'last_seen_at' => $data['received_at_server'] ?? $this->now(),
            'updated_at' => $this->now(),
        );
        return $this->updateRows($this->table, $payload, array('id' => $id));
    }

    public function updateHeartbeat(int $id): bool
    {
        return $this->updateRows($this->table, array(
            'last_heartbeat_at' => $this->now(),
            'updated_at' => $this->now(),
        ), array('id' => $id));
    }

    public function activeSessions(array $filters = array(), int $limit = 100): array
    {
        $where = array("status IN ('active', 'paused')");
        $params = array();

        if (!empty($filters['source_module'])) {
            $where[] = 'source_module = ?';
            $params[] = (string) $filters['source_module'];
        }
        if (!empty($filters['brand_id'])) {
            $where[] = 'brand_id = ?';
            $params[] = trim((string) $filters['brand_id']);
        }
        if (!empty($filters['factor_user_id'])) {
            $where[] = 'factor_user_id = ?';
            $params[] = (int) $filters['factor_user_id'];
        }

        $limit = $this->safeLimit($limit, 100, 500);
        $sql = "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $where) . " ORDER BY last_seen_at DESC, id DESC LIMIT {$limit}";

        return $this->fetchAll($sql, $params);
    }
}
