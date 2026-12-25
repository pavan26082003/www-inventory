<?php

namespace App\Services\HRMS\Employees;

use Config\FactorModuleAuthClient;

/** Read-only checks against existing Factor V1 endpoints. Never infer non-owner from a failed read. */
class FormerOwnerIdentityPolicy
{
    public static function isSystemShadow(array $row): bool
    {
        return ($row['user_type'] ?? '') === 'system'
            && in_array(($row['status'] ?? ''), array('active', 'inactive'), true)
            && trim((string) ($row['employee_code'] ?? '')) === ''
            && trim((string) ($row['biometric_code'] ?? '')) === ''
            && empty($row['joining_date']) && empty($row['current_employment_period_id'])
            && (int) ($row['can_login'] ?? 0) === 0;
    }

    /** Empty grants are safe only with the explicit completed-read proof. */
    public static function permits(array $ownership, array $grants, string $brand, int $factorId): bool
    {
        if ($factorId <= 0 || ($ownership['brand_id'] ?? '') !== $brand
            || (int) ($ownership['user_id'] ?? 0) !== $factorId
            || ($ownership['brand_status'] ?? '') !== 'active'
            || (int) ($ownership['current_owner_user_id'] ?? 0) <= 0
            || (int) $ownership['current_owner_user_id'] === $factorId
            || !array_key_exists('is_current_owner', $ownership) || $ownership['is_current_owner'] !== false
            || ($grants['brand_id'] ?? '') !== $brand || (int) ($grants['user_id'] ?? 0) !== $factorId
            || ($grants['access_read_verified'] ?? false) !== true || !is_array($grants['access'] ?? null)) {
            return false;
        }
        foreach ($grants['access'] as $row) {
            if (!is_array($row) || (int) ($row['id'] ?? 0) <= 0
                || ($row['brand_id'] ?? '') !== $brand || (int) ($row['user_id'] ?? 0) !== $factorId
                || !isset($row['module_key'], $row['access_level'], $row['access_status'])) {
                return false;
            }
            $module = strtolower(trim((string) $row['module_key']));
            if (in_array($module, array('hrms', 'hr'), true)) {
                $level = strtolower(trim((string) $row['access_level']));
                $status = strtolower(trim((string) $row['access_status']));
                if (!in_array($status, array('active', 'inactive', 'revoked', 'suspended', 'disabled', 'blocked'), true)
                    || !in_array($level, array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted', 'employee'), true)
                    || ($status === 'active' && $level === 'owner')) {
                    return false;
                }
            }
        }
        return true;
    }

    public function mayRelease(string $brand, int $factorId): bool
    {
        try {
            $args = array('brand_id' => $brand, 'user_id' => $factorId);
            $owner = $this->read(FactorModuleAuthClient::ownershipCheckUrl(), $args);
            $grants = $this->read(FactorModuleAuthClient::ciEndpoint('module-access/list'), array_merge($args, array('verify_read' => '1')));
            return self::permits($owner, $grants, $brand, $factorId);
        } catch (\Throwable $e) {
            log_message('warning', 'HRMS former-owner verification unavailable.');
            return false;
        }
    }

    /** Require a live Factor HRMS owner/admin decision for the concrete branch. */
    public function mayManageBranch(string $brand, int $actorFactorId, string $branch): bool
    {
        if ($actorFactorId <= 0 || !preg_match('/^BH[A-Z0-9_-]+$/i', $branch)) { return false; }
        try {
            $data = $this->read(FactorModuleAuthClient::ciEndpoint('module-access/check'), array(
                'brand_id' => $brand, 'user_id' => $actorFactorId, 'branch_id' => $branch, 'module_key' => 'hrms',
            ));
            return ($data['allowed'] ?? false) === true
                && (int) ($data['user_id'] ?? 0) === $actorFactorId
                && ($data['brand_id'] ?? '') === $brand && ($data['branch_id'] ?? '') === $branch
                && ($data['module_key'] ?? '') === 'hrms'
                && in_array(strtolower((string) ($data['access']['access_level'] ?? '')), array('owner', 'admin'), true);
        } catch (\Throwable $e) { return false; }
    }

    private function read(string $url, array $args): array
    {
        $key = FactorModuleAuthClient::apiKey();
        if ($url === '' || $key === '') { return array(); }
        $ch = curl_init($url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($args));
        if ($ch === false) { return array(); }
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HTTPHEADER => array('X-API-Key: ' . $key, 'Accept: application/json', 'X-Requested-With: XMLHttpRequest'),
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8,
        ));
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($status !== 200 || !is_string($raw)) { return array(); }
        $body = json_decode($raw, true);
        if (!is_array($body) || ($body['success'] ?? false) !== true
            || ($body['source'] ?? '') !== 'factor_api' || !is_array($body['data'] ?? null)) { return array(); }
        return $body['data'];
    }
}
