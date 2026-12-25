<?php

declare(strict_types=1);

namespace App\Models\Tracking;

class TrackingHeartbeatModel extends TrackingBaseModel
{
    protected string $table = 'tracking_heartbeats';

    public function insertHeartbeat(array $data): int
    {
        return $this->insertRow($this->table, $data);
    }
}
