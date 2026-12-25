<?php

declare(strict_types=1);

namespace App\Libraries\ERPTracking;

use App\Models\Tracking\TrackingEventModel;
use App\Models\Tracking\TrackingExceptionModel;
use App\Models\Tracking\TrackingGeofenceModel;
use App\Models\Tracking\TrackingHeartbeatModel;
use App\Models\Tracking\TrackingLocationPointModel;
use App\Models\Tracking\TrackingProofModel;
use App\Models\Tracking\TrackingSessionModel;
use App\Models\Tracking\TrackingSyncQueueLogModel;
use Config\Tracking;

class TrackingService
{
    protected Tracking $config;
    protected TrackingSessionManager $sessionManager;
    protected TrackingSessionModel $sessionModel;
    protected TrackingLocationPointModel $locationModel;
    protected TrackingHeartbeatModel $heartbeatModel;
    protected TrackingProofModel $proofModel;
    protected TrackingGeofenceModel $geofenceModel;
    protected TrackingEventModel $eventModel;
    protected TrackingExceptionModel $exceptionModel;
    protected TrackingSyncQueueLogModel $syncLogModel;
    protected LocationValidator $validator;
    protected GeofenceService $geofence;
    protected TrackingStatusEngine $statusEngine;
    protected TrackingAuditLogger $audit;

    public function __construct(?Tracking $config = null)
    {
        $this->config = $config ?: new Tracking();
        $this->sessionManager = new TrackingSessionManager($this->config);
        $this->sessionModel = new TrackingSessionModel();
        $this->locationModel = new TrackingLocationPointModel();
        $this->heartbeatModel = new TrackingHeartbeatModel();
        $this->proofModel = new TrackingProofModel();
        $this->geofenceModel = new TrackingGeofenceModel();
        $this->eventModel = new TrackingEventModel();
        $this->exceptionModel = new TrackingExceptionModel();
        $this->syncLogModel = new TrackingSyncQueueLogModel();
        $this->validator = new LocationValidator($this->config);
        $this->geofence = new GeofenceService();
        $this->statusEngine = new TrackingStatusEngine($this->config);
        $this->audit = new TrackingAuditLogger();
    }

    public function startSession(array $actor, array $payload): array
    {
        return $this->sessionManager->start($actor, $payload);
    }

    public function stopSession(array $actor, array $payload): array
    {
        return $this->sessionManager->stop($actor, $payload);
    }

    public function pauseSession(int $sessionId): array
    {
        return $this->sessionManager->changeStatus($sessionId, 'paused');
    }

    public function resumeSession(int $sessionId): array
    {
        return $this->sessionManager->changeStatus($sessionId, 'active');
    }

    public function findSession(int $sessionId): array
    {
        $session = $this->sessionModel->findById($sessionId);
        if (!empty($session)) {
            $session['live_status'] = $this->statusEngine->liveStatus($session);
        }
        return $session;
    }

    public function recordLocation(array $actor, array $payload): array
    {
        $sessionId = (int) ($payload['session_id'] ?? 0);
        if ($sessionId <= 0) {
            return array('success' => false, 'message' => 'Missing session_id.');
        }

        $session = $this->sessionModel->findById($sessionId);
        if (empty($session)) {
            return array('success' => false, 'message' => 'Tracking session not found.');
        }
        if (!in_array((string) $session['status'], array('active', 'paused'), true)) {
            return array('success' => false, 'message' => 'Tracking session is not active.');
        }

        $now = date('Y-m-d H:i:s');
        $point = array(
            'latitude' => isset($payload['latitude']) ? (float) $payload['latitude'] : 0.0,
            'longitude' => isset($payload['longitude']) ? (float) $payload['longitude'] : 0.0,
            'accuracy_meters' => isset($payload['accuracy_meters']) ? (float) $payload['accuracy_meters'] : null,
            'captured_at_device' => $payload['captured_at_device'] ?? $now,
            'is_mock_location' => !empty($payload['is_mock_location']) ? 1 : 0,
        );

        $validation = $this->validator->validate($point);
        if (!$validation['ok']) {
            $this->audit->exception($sessionId, 'invalid_location', 'high', implode('; ', $validation['errors']), $payload);
            return array('success' => false, 'message' => 'Invalid location point.', 'validation' => $validation);
        }

        $data = array(
            'session_id' => $sessionId,
            'brand_id' => (int) ($session['brand_id'] ?? $actor['brand_id'] ?? 0),
            'branch_id' => (int) ($session['branch_id'] ?? $actor['branch_id'] ?? 0),
            'source_module' => (string) ($session['source_module'] ?? ''),
            'reference_type' => (string) ($session['reference_type'] ?? ''),
            'reference_id' => (string) ($session['reference_id'] ?? ''),
            'factor_user_id' => (int) ($session['factor_user_id'] ?? $actor['factor_user_id'] ?? 0),
            'latitude' => $point['latitude'],
            'longitude' => $point['longitude'],
            'accuracy_meters' => $point['accuracy_meters'],
            'altitude' => $payload['altitude'] ?? null,
            'speed_mps' => $payload['speed_mps'] ?? null,
            'heading' => $payload['heading'] ?? null,
            'captured_at_device' => $point['captured_at_device'],
            'received_at_server' => $now,
            'battery_level' => $payload['battery_level'] ?? null,
            'network_type' => trim((string) ($payload['network_type'] ?? '')),
            'app_state' => trim((string) ($payload['app_state'] ?? 'foreground')),
            'is_mock_location' => $point['is_mock_location'],
            'provider' => trim((string) ($payload['provider'] ?? 'browser_gps')),
            'sequence_no' => isset($payload['sequence_no']) ? (int) $payload['sequence_no'] : null,
            'validation_status' => $validation['status'],
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
        );

        $pointId = $this->locationModel->insertPoint($data);
        if ($pointId <= 0) {
            return array('success' => false, 'message' => 'Unable to save location point.');
        }

        $this->sessionModel->updateLastLocation($sessionId, $data);

        $geofenceResult = null;
        if (!empty($session['destination_lat']) && !empty($session['destination_lng']) && !empty($session['destination_radius_meters'])) {
            $geofenceResult = $this->geofence->checkCircle(
                (float) $data['latitude'],
                (float) $data['longitude'],
                (float) $session['destination_lat'],
                (float) $session['destination_lng'],
                (float) $session['destination_radius_meters']
            );

            if (!empty($geofenceResult['inside'])) {
                $this->audit->event($sessionId, 'destination_geofence_inside', 'Destination geofence matched', '', array(
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                    'accuracy_meters' => $data['accuracy_meters'],
                    'distance_meters' => $geofenceResult['distance_meters'],
                ));
            }
        }

        if ($validation['status'] !== 'valid') {
            $this->audit->exception($sessionId, $validation['status'], 'medium', implode('; ', $validation['warnings']), $payload);
        }

        return array(
            'success' => true,
            'message' => 'Location point saved.',
            'point_id' => $pointId,
            'validation' => $validation,
            'geofence' => $geofenceResult,
        );
    }

    public function recordLocationBatch(array $actor, array $payload): array
    {
        $sessionId = (int) ($payload['session_id'] ?? 0);
        $points = $payload['points'] ?? array();
        if ($sessionId <= 0 || !is_array($points)) {
            return array('success' => false, 'message' => 'Missing session_id or points.');
        }

        $points = array_slice($points, 0, $this->config->maxBatchPoints);
        $saved = 0;
        $failed = 0;
        $firstAt = null;
        $lastAt = null;

        foreach ($points as $point) {
            if (!is_array($point)) {
                $failed++;
                continue;
            }
            $point['session_id'] = $sessionId;
            $result = $this->recordLocation($actor, $point);
            if (!empty($result['success'])) {
                $saved++;
                $captured = (string) ($point['captured_at_device'] ?? date('Y-m-d H:i:s'));
                $firstAt = $firstAt === null ? $captured : min($firstAt, $captured);
                $lastAt = $lastAt === null ? $captured : max($lastAt, $captured);
            } else {
                $failed++;
            }
        }

        $this->syncLogModel->insertLog(array(
            'session_id' => $sessionId,
            'subject_id' => 0,
            'factor_user_id' => (int) ($actor['factor_user_id'] ?? 0),
            'batch_id' => trim((string) ($payload['batch_id'] ?? 'BATCH-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)))),
            'points_count' => count($points),
            'saved_count' => $saved,
            'failed_count' => $failed,
            'first_point_at' => $firstAt,
            'last_point_at' => $lastAt,
            'received_at' => date('Y-m-d H:i:s'),
            'sync_status' => $failed > 0 ? 'partial' : 'completed',
            'error_message' => $failed > 0 ? $failed . ' points failed validation or save.' : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));

        return array('success' => true, 'message' => 'Batch processed.', 'saved' => $saved, 'failed' => $failed);
    }

    public function recordHeartbeat(array $actor, array $payload): array
    {
        $sessionId = (int) ($payload['session_id'] ?? 0);
        if ($sessionId <= 0) {
            return array('success' => false, 'message' => 'Missing session_id.');
        }

        $now = date('Y-m-d H:i:s');
        $heartbeatId = $this->heartbeatModel->insertHeartbeat(array(
            'session_id' => $sessionId,
            'subject_id' => 0,
            'factor_user_id' => (int) ($payload['factor_user_id'] ?? $actor['factor_user_id'] ?? 0),
            'app_state' => trim((string) ($payload['app_state'] ?? 'foreground')),
            'network_state' => trim((string) ($payload['network_state'] ?? 'unknown')),
            'battery_level' => $payload['battery_level'] ?? null,
            'is_charging' => !empty($payload['is_charging']) ? 1 : 0,
            'gps_permission_state' => trim((string) ($payload['gps_permission_state'] ?? 'unknown')),
            'location_permission_state' => trim((string) ($payload['location_permission_state'] ?? 'unknown')),
            'last_location_id' => $payload['last_location_id'] ?? null,
            'sent_at_device' => $payload['sent_at_device'] ?? null,
            'received_at_server' => $now,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
        ));

        $this->sessionModel->updateHeartbeat($sessionId);

        return array('success' => true, 'message' => 'Heartbeat saved.', 'heartbeat_id' => $heartbeatId);
    }

    public function route(int $sessionId, int $limit = 1000): array
    {
        return array(
            'session' => $this->findSession($sessionId),
            'points' => $this->locationModel->routeForSession($sessionId, $limit),
            'proofs' => $this->proofModel->proofsForSession($sessionId),
            'events' => $this->eventModel->eventsForSession($sessionId),
            'exceptions' => $this->exceptionModel->exceptionsForSession($sessionId),
        );
    }

    public function live(array $filters = array(), int $limit = 100): array
    {
        $sessions = $this->sessionModel->activeSessions($filters, $limit);
        foreach ($sessions as &$session) {
            $session['live_status'] = $this->statusEngine->liveStatus($session);
        }
        unset($session);
        return $sessions;
    }

    public function listGeofences(array $filters = array()): array
    {
        return $this->geofenceModel->listGeofences($filters);
    }

    public function createGeofence(array $actor, array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            return array('success' => false, 'message' => 'Geofence name is required.');
        }

        $id = $this->geofenceModel->insertGeofence(array(
            'brand_id' => (int) ($payload['brand_id'] ?? $actor['brand_id'] ?? 0),
            'branch_id' => (int) ($payload['branch_id'] ?? $actor['branch_id'] ?? 0),
            'name' => $name,
            'geofence_type' => trim((string) ($payload['geofence_type'] ?? 'circle')),
            'purpose' => trim((string) ($payload['purpose'] ?? 'site')),
            'center_lat' => $payload['center_lat'] ?? null,
            'center_lng' => $payload['center_lng'] ?? null,
            'radius_meters' => $payload['radius_meters'] ?? 100,
            'polygon_json' => !empty($payload['polygon']) ? json_encode($payload['polygon'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'status' => 'active',
            'created_by_user_id' => (int) ($actor['factor_user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        return array('success' => $id > 0, 'message' => $id > 0 ? 'Geofence created.' : 'Unable to create geofence.', 'geofence_id' => $id);
    }

    public function checkGeofence(array $payload): array
    {
        foreach (array('latitude', 'longitude', 'center_lat', 'center_lng') as $field) {
            if (!isset($payload[$field])) {
                return array('success' => false, 'message' => 'Missing ' . $field . '.');
            }
        }
        $radius = isset($payload['radius_meters']) ? (float) $payload['radius_meters'] : 100.0;
        $result = $this->geofence->checkCircle((float) $payload['latitude'], (float) $payload['longitude'], (float) $payload['center_lat'], (float) $payload['center_lng'], $radius);
        return array('success' => true, 'message' => 'Geofence checked.', 'geofence' => $result);
    }

    public function events(int $sessionId): array
    {
        return $this->eventModel->eventsForSession($sessionId);
    }

    public function exceptions(int $sessionId): array
    {
        return $this->exceptionModel->exceptionsForSession($sessionId);
    }
}
