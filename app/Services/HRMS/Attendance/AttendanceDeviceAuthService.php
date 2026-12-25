<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use Config\Attendance_Database;
use DomainException;
use RuntimeException;

/**
 * HRMS Attendance device credential lifecycle and request authentication (V3.1).
 * Secrets are shown once at issue/rotate time and stored as one-way hashes.
 */
final class AttendanceDeviceAuthService
{
    public const RATE_LIMIT_PER_MINUTE = 60;
    public const NONCE_TTL_SECONDS = 300;
    public const TIMESTAMP_SKEW_SECONDS = 120;

    private function generateSecret(): string
    {
        return 'att_dev_' . rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private function hashSecret(string $secret): string
    {
        $hash = password_hash($secret, PASSWORD_DEFAULT);
        if (!is_string($hash) || $hash === '') {
            throw new RuntimeException('Unable to protect the device credential.');
        }
        return $hash;
    }

    private function hint(string $secret): string
    {
        $len = strlen($secret);
        if ($len <= 8) {
            return '********';
        }
        return substr($secret, 0, 8) . '…' . substr($secret, -4);
    }

    /** @return array<string,mixed> */
    public function publicDevice(array $row, bool $includeSecret = false, string $plaintextSecret = ''): array
    {
        $out = array(
            'id' => (int) ($row['id'] ?? 0),
            'device_uid' => (string) ($row['device_uid'] ?? ''),
            'device_name' => (string) ($row['device_name'] ?? ''),
            'device_type' => (string) ($row['device_type'] ?? ''),
            'brand_id' => (string) ($row['brand_id'] ?? ''),
            'branch_id' => (string) ($row['branch_id'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'location_name' => $row['location_name'] ?? null,
            'timezone' => (string) ($row['timezone'] ?? 'Asia/Kolkata'),
            'credential_hint' => $row['credential_hint'] ?? null,
            'credential_issued_at' => $row['credential_issued_at'] ?? null,
            'credential_revoked_at' => $row['credential_revoked_at'] ?? null,
            'has_credential' => !empty($row['credential_hash']) && empty($row['credential_revoked_at']),
            'last_seen_at' => $row['last_seen_at'] ?? null,
            'last_auth_at' => $row['last_auth_at'] ?? null,
            'created_at' => $row['created_at'] ?? null,
        );
        if ($includeSecret && $plaintextSecret !== '') {
            $out['device_key'] = $plaintextSecret;
            $out['device_key_notice'] = 'Store this device key securely. It is shown only once and cannot be retrieved again.';
        }
        return $out;
    }

    /**
     * Provision a new device and issue its first credential.
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function provision(string $brand, string $branch, int $actorId, array $input): array
    {
        if (!preg_match('/^BR[A-Za-z0-9]{3,58}$/', $brand) || !preg_match('/^BH[A-Za-z0-9]{3,58}$/', $branch)) {
            throw new DomainException('Canonical Factor brand and branch identifiers are required.');
        }
        $uid = trim((string) ($input['device_uid'] ?? ''));
        $name = trim((string) ($input['device_name'] ?? ''));
        $type = trim((string) ($input['device_type'] ?? 'face_kiosk'));
        $allowedTypes = array('face_web', 'face_kiosk', 'mobile', 'api', 'hybrid');
        if (!preg_match('/^[A-Za-z0-9._:-]{3,120}$/D', $uid)) {
            throw new DomainException('device_uid must be 3–120 characters (letters, numbers, . _ : -).');
        }
        if ($name === '' || strlen($name) > 180) {
            throw new DomainException('device_name is required (max 180 characters).');
        }
        if (!in_array($type, $allowedTypes, true)) {
            throw new DomainException('Unsupported device_type for Attendance face clients.');
        }

        $db = Attendance_Database::ci();
        $existing = $db->query(
            'SELECT id FROM attendance_devices WHERE brand_id = ? AND device_uid = ? LIMIT 1',
            array($brand, $uid)
        )->getRowArray();
        if ($existing) {
            throw new DomainException('A device with this device_uid already exists for the company.');
        }

        $secret = $this->generateSecret();
        $hash = $this->hashSecret($secret);
        $hint = $this->hint($secret);
        $now = date('Y-m-d H:i:s');
        $location = isset($input['location_name']) ? trim((string) $input['location_name']) : null;
        if ($location === '') {
            $location = null;
        }

        $ok = $db->table('attendance_devices')->insert(array(
            'brand_id' => $brand,
            'branch_id' => $branch,
            'device_uid' => $uid,
            'device_name' => $name,
            'device_type' => $type,
            'source_system' => 'hrms_device_api',
            'location_name' => $location,
            'timezone' => 'Asia/Kolkata',
            'status' => 'active',
            'credential_hash' => $hash,
            'credential_hint' => $hint,
            'credential_issued_at' => $now,
            'credential_revoked_at' => null,
            'provisioned_by_hrms_user_id' => $actorId > 0 ? $actorId : null,
        ));
        if (!$ok) {
            throw new RuntimeException('Attendance device could not be provisioned.');
        }
        $id = (int) $db->insertID();
        $row = $db->query('SELECT * FROM attendance_devices WHERE id = ? LIMIT 1', array($id))->getRowArray();
        return $this->publicDevice(is_array($row) ? $row : array('id' => $id), true, $secret);
    }

    /** @return array{total:int,devices:array<int,array>} */
    public function listDevices(string $brand, string $branch = ''): array
    {
        $sql = 'SELECT * FROM attendance_devices WHERE brand_id = ?';
        $params = array($brand);
        if ($branch !== '') {
            $sql .= ' AND branch_id = ?';
            $params[] = $branch;
        }
        $sql .= ' ORDER BY id DESC';
        $rows = Attendance_Database::ci()->query($sql, $params)->getResultArray();
        $devices = array();
        foreach ($rows as $row) {
            $devices[] = $this->publicDevice($row, false);
        }
        return array('total' => count($devices), 'devices' => $devices);
    }

    /** @return array<string,mixed> */
    public function rotateCredential(string $brand, int $deviceId, int $actorId): array
    {
        $db = Attendance_Database::ci();
        $row = $db->query(
            'SELECT * FROM attendance_devices WHERE id = ? AND brand_id = ? LIMIT 1',
            array($deviceId, $brand)
        )->getRowArray();
        if (!$row) {
            throw new DomainException('Attendance device was not found in this company.');
        }
        if ((string) ($row['status'] ?? '') !== 'active') {
            throw new DomainException('Only active devices can receive rotated credentials.');
        }

        $secret = $this->generateSecret();
        $hash = $this->hashSecret($secret);
        $hint = $this->hint($secret);
        $now = date('Y-m-d H:i:s');
        $ok = $db->table('attendance_devices')->where('id', $deviceId)->where('brand_id', $brand)->update(array(
            'credential_hash' => $hash,
            'credential_hint' => $hint,
            'credential_issued_at' => $now,
            'credential_revoked_at' => null,
            'revoke_reason' => null,
            'revoked_by_hrms_user_id' => null,
            'provisioned_by_hrms_user_id' => $actorId > 0 ? $actorId : null,
            'status' => 'active',
        ));
        if (!$ok) {
            throw new RuntimeException('Device credential could not be rotated.');
        }
        $row = $db->query('SELECT * FROM attendance_devices WHERE id = ? LIMIT 1', array($deviceId))->getRowArray();
        return $this->publicDevice(is_array($row) ? $row : array(), true, $secret);
    }

    /** @return array<string,mixed> */
    public function revoke(string $brand, int $deviceId, int $actorId, string $reason = ''): array
    {
        $db = Attendance_Database::ci();
        $row = $db->query(
            'SELECT * FROM attendance_devices WHERE id = ? AND brand_id = ? LIMIT 1',
            array($deviceId, $brand)
        )->getRowArray();
        if (!$row) {
            throw new DomainException('Attendance device was not found in this company.');
        }
        $now = date('Y-m-d H:i:s');
        $reason = substr(trim($reason), 0, 255);
        $ok = $db->table('attendance_devices')->where('id', $deviceId)->where('brand_id', $brand)->update(array(
            'status' => 'inactive',
            'credential_revoked_at' => $now,
            'revoked_by_hrms_user_id' => $actorId > 0 ? $actorId : null,
            'revoke_reason' => $reason !== '' ? $reason : 'Revoked by HRMS administrator',
        ));
        if (!$ok) {
            throw new RuntimeException('Device could not be revoked.');
        }
        $row = $db->query('SELECT * FROM attendance_devices WHERE id = ? LIMIT 1', array($deviceId))->getRowArray();
        return $this->publicDevice(is_array($row) ? $row : array(), false);
    }

    /**
     * Authenticate a device API request.
     *
     * @return array{device:array,brand:string,branch:string}
     */
    public function authenticateRequest(
        string $deviceUid,
        string $deviceKey,
        string $nonce,
        $timestamp,
        string $requestPath
    ): array {
        if (!Attendance_Database::enabled()) {
            throw new DomainException('Attendance database is not configured.');
        }
        if (!preg_match('/^[A-Za-z0-9._:-]{3,120}$/D', $deviceUid)) {
            throw new DomainException('Invalid device identifier.');
        }
        if ($deviceKey === '' || strlen($deviceKey) > 200) {
            throw new DomainException('Invalid device credential.');
        }
        if (!preg_match('/^[A-Za-z0-9._:-]{8,128}$/D', $nonce)) {
            throw new DomainException('A unique request nonce is required.');
        }
        $ts = is_numeric($timestamp) ? (int) $timestamp : 0;
        $now = time();
        if ($ts <= 0 || abs($now - $ts) > self::TIMESTAMP_SKEW_SECONDS) {
            throw new DomainException('Request timestamp is outside the allowed window.');
        }

        $db = Attendance_Database::ci();
        $rows = $db->query(
            'SELECT * FROM attendance_devices WHERE device_uid = ? LIMIT 2',
            array($deviceUid)
        )->getResultArray();
        if (count($rows) !== 1) {
            // device_uid must resolve to exactly one device. Ambiguous or unknown credentials fail closed.
            throw new DomainException('Device credentials are invalid.');
        }
        $row = $rows[0];
        if ((string) ($row['status'] ?? '') !== 'active') {
            throw new DomainException('This attendance device is inactive or revoked.');
        }
        if (!empty($row['credential_revoked_at']) || empty($row['credential_hash'])) {
            throw new DomainException('Device credentials are revoked or not issued.');
        }
        if (!password_verify($deviceKey, (string) $row['credential_hash'])) {
            throw new DomainException('Device credentials are invalid.');
        }

        $deviceId = (int) $row['id'];
        $this->assertRateLimit($deviceId);
        $this->consumeNonce($deviceId, (string) $row['brand_id'], $nonce, $requestPath);

        $db->table('attendance_devices')->where('id', $deviceId)->update(array(
            'last_auth_at' => date('Y-m-d H:i:s'),
            'last_seen_at' => date('Y-m-d H:i:s'),
        ));

        return array(
            'device' => $row,
            'brand' => (string) $row['brand_id'],
            'branch' => (string) $row['branch_id'],
        );
    }

    private function assertRateLimit(int $deviceId): void
    {
        $window = (int) floor(time() / 60);
        $db = Attendance_Database::ci();
        $row = $db->query(
            'SELECT id, request_count FROM attendance_device_rate_limits WHERE device_id = ? AND window_start = ? LIMIT 1',
            array($deviceId, $window)
        )->getRowArray();
        if (!$row) {
            $db->table('attendance_device_rate_limits')->insert(array(
                'device_id' => $deviceId,
                'window_start' => $window,
                'request_count' => 1,
            ));
            return;
        }
        if ((int) $row['request_count'] >= self::RATE_LIMIT_PER_MINUTE) {
            throw new DomainException('Device request rate limit exceeded. Try again shortly.');
        }
        $db->table('attendance_device_rate_limits')->where('id', (int) $row['id'])->update(array(
            'request_count' => (int) $row['request_count'] + 1,
        ));
    }

    private function consumeNonce(int $deviceId, string $brand, string $nonce, string $requestPath): void
    {
        $db = Attendance_Database::ci();
        // Housekeeping: drop expired nonces occasionally.
        if (random_int(1, 20) === 1) {
            $db->query('DELETE FROM attendance_device_nonces WHERE expires_at < NOW()');
        }

        $hash = hash('sha256', $nonce);
        $existing = $db->query(
            'SELECT id FROM attendance_device_nonces WHERE device_id = ? AND nonce_hash = ? LIMIT 1',
            array($deviceId, $hash)
        )->getRowArray();
        if ($existing) {
            throw new DomainException('Replay detected: this request nonce was already used.');
        }
        $expires = date('Y-m-d H:i:s', time() + self::NONCE_TTL_SECONDS);
        $path = substr($requestPath, 0, 180);
        try {
            $ok = $db->table('attendance_device_nonces')->insert(array(
                'device_id' => $deviceId,
                'brand_id' => $brand,
                'nonce_hash' => $hash,
                'request_path' => $path,
                'expires_at' => $expires,
            ));
        } catch (\Throwable $e) {
            throw new DomainException('Replay detected: this request nonce was already used.');
        }
        if (!$ok) {
            throw new DomainException('Replay detected: this request nonce was already used.');
        }
    }
}
