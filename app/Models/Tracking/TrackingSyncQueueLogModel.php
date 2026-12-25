<?php

declare(strict_types=1);

namespace App\Models\Tracking;

class TrackingSyncQueueLogModel extends TrackingBaseModel
{
    protected string $table = 'tracking_sync_queue_logs';

    public function insertLog(array $data): int
    {
        return $this->insertRow($this->table, $data);
    }
}
