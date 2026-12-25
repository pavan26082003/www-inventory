<?php

declare(strict_types=1);

namespace App\Libraries\ERPTracking;

use App\Models\Tracking\TrackingEventModel;
use App\Models\Tracking\TrackingExceptionModel;

class TrackingAuditLogger
{
    protected TrackingEventModel $eventModel;
    protected TrackingExceptionModel $exceptionModel;

    public function __construct()
    {
        $this->eventModel = new TrackingEventModel();
        $this->exceptionModel = new TrackingExceptionModel();
    }

    public function event(int $sessionId, string $type, string $title, string $message = '', array $payload = array()): int
    {
        return $this->eventModel->insertEvent(array(
            'session_id' => $sessionId,
            'event_type' => $type,
            'event_title' => $title,
            'event_message' => $message,
            'latitude' => $payload['latitude'] ?? null,
            'longitude' => $payload['longitude'] ?? null,
            'accuracy_meters' => $payload['accuracy_meters'] ?? null,
            'event_at' => $payload['event_at'] ?? date('Y-m-d H:i:s'),
            'payload_json' => !empty($payload) ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    public function exception(int $sessionId, string $type, string $severity, string $message, array $payload = array()): int
    {
        return $this->exceptionModel->insertException(array(
            'session_id' => $sessionId,
            'exception_type' => $type,
            'severity' => $severity,
            'started_at' => $payload['started_at'] ?? date('Y-m-d H:i:s'),
            'ended_at' => $payload['ended_at'] ?? null,
            'duration_seconds' => $payload['duration_seconds'] ?? null,
            'message' => $message,
            'payload_json' => !empty($payload) ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }
}
