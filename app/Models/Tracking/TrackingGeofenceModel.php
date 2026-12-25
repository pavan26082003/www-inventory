<?php

declare(strict_types=1);

namespace App\Models\Tracking;

class TrackingGeofenceModel extends TrackingBaseModel
{
    protected string $table = 'tracking_geofences';

    public function insertGeofence(array $data): int
    {
        return $this->insertRow($this->table, $data);
    }

    public function listGeofences(array $filters = array(), int $limit = 100): array
    {
        $where = array("status = 'active'");
        $params = array();

        if (!empty($filters['brand_id'])) {
            $where[] = 'brand_id = ?';
            $params[] = trim((string) $filters['brand_id']);
        }
        if (!empty($filters['purpose'])) {
            $where[] = 'purpose = ?';
            $params[] = (string) $filters['purpose'];
        }

        $limit = $this->safeLimit($limit, 100, 500);
        return $this->fetchAll(
            "SELECT * FROM {$this->table} WHERE " . implode(' AND ', $where) . " ORDER BY name ASC LIMIT {$limit}",
            $params
        );
    }
}
