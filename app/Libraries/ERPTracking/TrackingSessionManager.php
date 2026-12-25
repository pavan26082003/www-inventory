<?php

declare(strict_types=1);

namespace App\Libraries\ERPTracking;

use App\Models\Tracking\TrackingSessionModel;
use Config\Tracking;

class TrackingSessionManager
{
    protected Tracking $config;
    protected TrackingSessionModel $sessionModel;
    protected TrackingAuditLogger $audit;

    public function __construct(?Tracking $config = null)
    {
        $this->config = $config ?: new Tracking();
        $this->sessionModel = new TrackingSessionModel();
        $this->audit = new TrackingAuditLogger();
    }

    public function start(array $actor, array $payload): array
    {
        $sourceModule = strtolower(trim((string) ($payload['source_module'] ?? '')));
        $purpose = strtolower(trim((string) ($payload['purpose'] ?? '')));

        if ($sourceModule === '' || !$this->config->acceptsSourceModule($sourceModule)) {
            return array('success' => false, 'message' => 'Invalid or missing source_module.');
        }
        if ($purpose === '' || !$this->config->acceptsPurpose($purpose)) {
            return array('success' => false, 'message' => 'Invalid or missing tracking purpose.');
        }

        $brandId = $this->orgId($payload['brand_id'] ?? ($actor['brand_id'] ?? ''));
        if ($brandId === '') {
            return array('success' => false, 'message' => 'A company brand is required to start tracking.');
        }
        $branchId = $this->orgId($payload['branch_id'] ?? ($actor['branch_id'] ?? ''));

        $now = date('Y-m-d H:i:s');
        $sessionNo = 'TRK-' . strtoupper($sourceModule) . '-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

        $data = array(
            'session_no' => $sessionNo,
            'brand_id' => $brandId,
            'branch_id' => $branchId !== '' ? $branchId : null,
            'department_id' => (int) ($payload['department_id'] ?? $actor['department_id'] ?? 0),
            'source_module' => $sourceModule,
            'purpose' => $purpose,
            'reference_type' => trim((string) ($payload['reference_type'] ?? '')),
            'reference_id' => trim((string) ($payload['reference_id'] ?? '')),
            'factor_user_id' => (int) ($payload['factor_user_id'] ?? $actor['factor_user_id'] ?? 0),
            'main_user_id' => (int) ($actor['main_user_id'] ?? 0),
            'erp_user_id' => (int) ($actor['erp_user_id'] ?? 0),
            'hrms_user_id' => (int) ($payload['hrms_user_id'] ?? $actor['hrms_user_id'] ?? 0),
            'employee_id' => (int) ($payload['employee_id'] ?? $actor['employee_id'] ?? 0),
            'display_name' => trim((string) ($payload['display_name'] ?? $actor['display_name'] ?? '')),
            'email' => trim((string) ($payload['email'] ?? $actor['email'] ?? '')),
            'status' => 'active',
            'started_at' => $payload['started_at'] ?? $now,
            'start_lat' => $payload['latitude'] ?? null,
            'start_lng' => $payload['longitude'] ?? null,
            'last_lat' => $payload['latitude'] ?? null,
            'last_lng' => $payload['longitude'] ?? null,
            'last_accuracy_meters' => $payload['accuracy_meters'] ?? null,
            'last_seen_at' => $now,
            'destination_name' => trim((string) ($payload['destination_name'] ?? '')),
            'destination_lat' => $payload['destination_lat'] ?? null,
            'destination_lng' => $payload['destination_lng'] ?? null,
            'destination_radius_meters' => $payload['destination_radius_meters'] ?? null,
            'device_id' => trim((string) ($payload['device_id'] ?? '')),
            'device_info_json' => !empty($payload['device_info']) ? json_encode($payload['device_info'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'policy_json' => !empty($payload['policy']) ? json_encode($payload['policy'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'payload_json' => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'created_at' => $now,
            'updated_at' => $now,
        );

        $id = $this->sessionModel->createSession($data);
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Unable to create tracking session.');
        }

        $this->audit->event($id, 'session_started', 'Tracking session started', '', array(
            'latitude' => $data['start_lat'],
            'longitude' => $data['start_lng'],
            'accuracy_meters' => $data['last_accuracy_meters'],
        ));

        $session = $this->sessionModel->findById($id);

        return array('success' => true, 'message' => 'Tracking session started.', 'session' => $session);
    }

    public function stop(array $actor, array $payload): array
    {
        $sessionId = (int) ($payload['session_id'] ?? 0);
        if ($sessionId <= 0) {
            return array('success' => false, 'message' => 'Missing session_id.');
        }

        $session = $this->sessionModel->findById($sessionId);
        if (empty($session)) {
            return array('success' => false, 'message' => 'Tracking session not found.');
        }

        $now = date('Y-m-d H:i:s');
        $this->sessionModel->updateById($sessionId, array(
            'status' => 'completed',
            'ended_at' => $payload['ended_at'] ?? $now,
            'end_lat' => $payload['latitude'] ?? null,
            'end_lng' => $payload['longitude'] ?? null,
            'last_lat' => $payload['latitude'] ?? ($session['last_lat'] ?? null),
            'last_lng' => $payload['longitude'] ?? ($session['last_lng'] ?? null),
            'last_accuracy_meters' => $payload['accuracy_meters'] ?? ($session['last_accuracy_meters'] ?? null),
            'last_seen_at' => $now,
        ));

        $this->audit->event($sessionId, 'session_stopped', 'Tracking session stopped', '', array(
            'latitude' => $payload['latitude'] ?? null,
            'longitude' => $payload['longitude'] ?? null,
            'accuracy_meters' => $payload['accuracy_meters'] ?? null,
        ));

        return array('success' => true, 'message' => 'Tracking session stopped.', 'session' => $this->sessionModel->findById($sessionId));
    }

    public function changeStatus(int $sessionId, string $status): array
    {
        if (!in_array($status, array('active', 'paused', 'cancelled'), true)) {
            return array('success' => false, 'message' => 'Invalid status.');
        }

        $session = $this->sessionModel->findById($sessionId);
        if (empty($session)) {
            return array('success' => false, 'message' => 'Tracking session not found.');
        }

        $this->sessionModel->updateById($sessionId, array('status' => $status));
        $this->audit->event($sessionId, 'session_' . $status, 'Tracking session ' . $status);

        return array('success' => true, 'message' => 'Tracking session updated.', 'session' => $this->sessionModel->findById($sessionId));
    }

    private function orgId($value): string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0') {
            return '';
        }
        return $value;
    }
}
