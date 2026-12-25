<?php

declare(strict_types=1);

namespace App\Models\Tracking;

class TrackingExceptionModel extends TrackingBaseModel
{
    protected string $table = 'tracking_exceptions';

    public function insertException(array $data): int
    {
        return $this->insertRow($this->table, $data);
    }

    public function exceptionsForSession(int $sessionId): array
    {
        return $this->fetchAll(
            "SELECT * FROM {$this->table} WHERE session_id = ? ORDER BY started_at ASC, id ASC",
            array($sessionId)
        );
    }
}
