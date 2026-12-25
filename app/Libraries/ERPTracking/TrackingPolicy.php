<?php

declare(strict_types=1);

namespace App\Libraries\ERPTracking;

use Config\Tracking;

class TrackingPolicy
{
    protected Tracking $config;

    public function __construct(?Tracking $config = null)
    {
        $this->config = $config ?: new Tracking();
    }

    public function defaultPolicy(string $purpose): array
    {
        return array(
            'purpose' => $purpose,
            'location_interval_seconds' => $this->config->defaultLocationIntervalSeconds,
            'heartbeat_interval_seconds' => $this->config->defaultHeartbeatIntervalSeconds,
            'offline_queue_enabled' => true,
            'high_accuracy_enabled' => true,
            'unreachable_after_minutes' => $this->config->unreachableAfterMinutes,
            'low_accuracy_threshold_meters' => $this->config->lowAccuracyThresholdMeters,
            'max_reasonable_speed_kmph' => $this->config->maxReasonableSpeedKmph,
        );
    }
}
