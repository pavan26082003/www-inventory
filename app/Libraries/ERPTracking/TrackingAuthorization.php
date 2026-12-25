<?php

namespace App\Libraries\ERPTracking;

use Config\Tracking_Database;
use RuntimeException;

/**
 * Issues Tracking grants after the calling application has already
 * validated its own user, brand, role, and business task.
 * PHP 7.4 compatible. Does not read another module's business tables.
 */
class TrackingAuthorization
{
    /**
     * @param array<string,mixed> $grant
     * @return array<string,mixed>
     */
    public function issue(array $grant): array
    {
        $module = $this->moduleKey($grant['source_module'] ?? '');
        $brand = $this->orgId($grant['brand_id'] ?? '');
        $factor = (int) ($grant['holder_factor_user_id'] ?? ($grant['factor_user_id'] ?? 0));
        $hrms = (int) ($grant['holder_hrms_user_id'] ?? ($grant['hrms_user_id'] ?? 0));
        $operations = $this->operations($grant['operations'] ?? 'start');
        $scope = $this->scope($grant['scope'] ?? 'owner');
        if ($module === '' || $brand === '' || $factor <= 0 || $operations === '') {
            throw new RuntimeException('Tracking authorization is incomplete.');
        }

        $this->ensureTable();
        $token = bin2hex(random_bytes(32));
        $ttl = (int) ($grant['ttl_seconds'] ?? ($operations === 'start' ? 120 : 900));
        $ttl = max(30, min($ttl, 1800));
        // The standalone Tracking API stores and reads India-local DATETIME values.
        $zone = new \DateTimeZone('Asia/Kolkata');
        $clock = new \DateTimeImmutable('now', $zone);
        $now = $clock->format('Y-m-d H:i:s');
        $expires = $clock->modify('+' . $ttl . ' seconds')->format('Y-m-d H:i:s');
        $subjects = $this->subjectIds($grant['subject_ids'] ?? array());

        $db = Tracking_Database::connect();
        $stmt = $db->prepare(
            'INSERT INTO tracking_authorizations
            (token_hash, source_module, purpose, reference_type, reference_id,
             holder_factor_user_id, holder_hrms_user_id, grid_id, brand_id, branch_id,
             operations, scope, subject_ids, expires_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        if (!$stmt) {
            throw new RuntimeException('Unable to store Tracking authorization.');
        }
        $purpose = substr(trim((string) ($grant['purpose'] ?? '')), 0, 80);
        $refType = substr(trim((string) ($grant['reference_type'] ?? '')), 0, 80);
        $refId = substr(trim((string) ($grant['reference_id'] ?? '')), 0, 64);
        if (in_array('start', explode(',', $operations), true) && ($purpose === '' || $refType === '' || $refId === '' || $scope !== 'owner')) {
            $stmt->close();
            throw new RuntimeException('Tracking start requires an authorized reference and owner scope.');
        }
        $grid = trim((string) ($grant['grid_id'] ?? ''));
        if (strlen($grid) > 64) {
            $stmt->close();
            throw new RuntimeException('Tracking GRID ID exceeds the installed authorization schema capacity.');
        }
        $grid = $grid === '' ? null : $grid;
        $branch = $this->orgId($grant['branch_id'] ?? '');
        $subjectJson = json_encode($subjects);
        $hash = hash('sha256', $token);
        $stmt->bind_param(
            'sssssiissssssss',
            $hash,
            $module,
            $purpose,
            $refType,
            $refId,
            $factor,
            $hrms,
            $grid,
            $brand,
            $branch,
            $operations,
            $scope,
            $subjectJson,
            $expires,
            $now
        );
        if (!$stmt->execute()) {
            $stmt->close();
            throw new RuntimeException('Unable to store Tracking authorization.');
        }
        $stmt->close();

        return array(
            'authorization_token' => $token,
            'expires_at' => $expires,
            'source_module' => $module,
            'purpose' => $purpose,
            'reference_type' => $refType,
            'reference_id' => $refId,
            'brand_id' => $brand,
            'branch_id' => $branch,
            'operations' => $operations,
            'scope' => $scope,
        );
    }

    public function ensureTable(): void
    {
        $db = Tracking_Database::connect();
        try {
            $result = $db->query('SELECT id, token_hash, source_module, purpose, reference_type, reference_id, holder_factor_user_id, holder_hrms_user_id, grid_id, brand_id, branch_id, operations, scope, subject_ids, expires_at, consumed_at, consumed_session_id, created_at FROM tracking_authorizations LIMIT 0');
            if ($result) { $result->free(); return; }
        } catch (\Throwable $e) {
            log_message('error', 'Tracking authorization schema check failed (code ' . (int) $e->getCode() . ').');
        }
        throw new RuntimeException('Tracking authorization schema is not ready. Verify tracking_db configuration and the existing authorization migration.');
    }

    /**
     * @param mixed $value
     */
    private function orgId($value): string
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '0') {
            return '';
        }
        return $value;
    }

    /**
     * @param mixed $value
     */
    private function moduleKey($value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === '' || !preg_match('/^[a-z][a-z0-9_]{1,39}$/', $value)) {
            return '';
        }
        return $value;
    }

    /**
     * @param mixed $value
     */
    private function operations($value): string
    {
        $allowed = array('start' => true, 'read' => true, 'live' => true);
        $parts = is_array($value) ? $value : explode(',', (string) $value);
        $keep = array();
        foreach ($parts as $part) {
            $part = strtolower(trim((string) $part));
            if (isset($allowed[$part])) {
                $keep[$part] = $part;
            }
        }
        return implode(',', array_values($keep));
    }

    /**
     * @param mixed $value
     */
    private function scope($value): string
    {
        $value = strtolower(trim((string) $value));
        if (!in_array($value, array('owner', 'subjects', 'brand'), true)) {
            return 'owner';
        }
        return $value;
    }

    /**
     * Factor user ids and HRMS employee ids are stored separately.
     * A plain list is stored as Factor ids only.
     *
     * @param mixed $value
     * @return array{factor:array<int,int>,hrms:array<int,int>}
     */
    private function subjectIds($value): array
    {
        if (is_string($value) && $value !== '') {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : explode(',', $value);
        }
        $factor = array();
        $hrms = array();
        if (!is_array($value)) {
            return array('factor' => array(), 'hrms' => array());
        }
        if (array_key_exists('factor', $value) || array_key_exists('hrms', $value)) {
            foreach ((array) ($value['factor'] ?? array()) as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $factor[$id] = $id;
                }
            }
            foreach ((array) ($value['hrms'] ?? array()) as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $hrms[$id] = $id;
                }
            }
        } else {
            foreach ($value as $id) {
                $id = (int) $id;
                if ($id > 0) {
                    $factor[$id] = $id;
                }
            }
        }
        return array(
            'factor' => array_values($factor),
            'hrms' => array_values($hrms),
        );
    }
}
