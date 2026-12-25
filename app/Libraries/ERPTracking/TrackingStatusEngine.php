<?php

declare(strict_types=1);

namespace App\Libraries\ERPTracking;

use Config\Tracking;

class TrackingStatusEngine
{
    protected Tracking $config;

    public function __construct(?Tracking $config = null)
    {
        $this->config = $config ?: new Tracking();
    }

    public function liveStatus(array $session): string
    {
        $status = (string) ($session['status'] ?? '');
        if ($status === 'completed') {
            return 'completed';
        }
        if ($status === 'paused') {
            return 'paused';
        }
        if ($status !== 'active') {
            return $status !== '' ? $status : 'unknown';
        }

        $lastSeen = (string) ($session['last_seen_at'] ?? '');
        if ($lastSeen === '') {
            return 'not_reporting';
        }

        $minutes = (time() - strtotime($lastSeen)) / 60;
        if ($minutes >= $this->config->trackingInterruptedAfterMinutes) {
            return 'tracking_interrupted';
        }
        if ($minutes >= $this->config->unreachableAfterMinutes) {
            return 'unreachable';
        }
        if ($minutes >= 1) {
            return 'weak_signal';
        }

        return 'live';
    }
}
