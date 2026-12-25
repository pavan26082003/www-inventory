<?php

declare(strict_types=1);

namespace App\Models\Tracking;

class TrackingEventModel extends TrackingBaseModel
{
    protected string $table = 'tracking_events';

    public function insertEvent(array $data): int
    {
        return $this->insertRow($this->table, $data);
    }

    public function eventsForSession(int $sessionId): array
    {
        return $this->fetchAll(
            "SELECT * FROM {$this->table} WHERE session_id = ? ORDER BY event_at ASC, id ASC",
            array($sessionId)
        );
    }
}
