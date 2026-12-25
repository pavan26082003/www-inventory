<?php

declare(strict_types=1);

namespace App\Models\Tracking;

class TrackingLocationPointModel extends TrackingBaseModel
{
    protected string $table = 'tracking_location_points';

    public function insertPoint(array $data): int
    {
        return $this->insertRow($this->table, $data);
    }

    public function routeForSession(int $sessionId, int $limit = 1000): array
    {
        $limit = $this->safeLimit($limit, 500, 5000);
        return $this->fetchAll(
            "SELECT id, latitude, longitude, accuracy_meters, speed_mps, heading, validation_status, captured_at_device, received_at_server, battery_level, network_type, app_state
             FROM {$this->table}
             WHERE session_id = ?
             ORDER BY captured_at_device ASC, id ASC
             LIMIT {$limit}",
            array($sessionId)
        );
    }
}
