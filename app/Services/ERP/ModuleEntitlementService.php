<?php

namespace App\Services\Erp;

/**
 * Company/tenant module entitlement checks using erp_company_module_subscriptions.
 * DMS is optional: when not subscribed/active, callers must skip DMS entirely.
 * PHP 7.4 compatible.
 */
class ModuleEntitlementService
{
    /** @var \mysqli|null */
    protected $erpMysqli = null;

    /** @var array<string,bool> */
    protected $cache = array();

    /**
     * @param int|string $companyId brand_id / company id
     * @param string $moduleCode e.g. DMS, HRMS, FINANCE
     * @param int $branchId optional branch override (0 = company-level)
     * @return bool
     */
    public function isModuleEnabled($companyId, $moduleCode, $branchId = 0)
    {
        $companyId = (int) $companyId;
        $moduleCode = $this->normalizeModuleCode($moduleCode);
        $branchId = (int) $branchId;
        $cacheKey = $companyId . ':' . $branchId . ':' . $moduleCode;
        if (array_key_exists($cacheKey, $this->cache)) {
            return $this->cache[$cacheKey];
        }

        if ($companyId <= 0 || $moduleCode === '') {
            return $this->cache[$cacheKey] = false;
        }

        // Explicit env override for local QA (never hardcode brand_id==1 in callers).
        $forced = $this->envForcedEnabled($companyId, $moduleCode);
        if ($forced !== null) {
            return $this->cache[$cacheKey] = $forced;
        }

        $row = $this->subscriptionRow($companyId, $moduleCode, $branchId);
        $enabled = $this->isActiveSubscription($row);

        return $this->cache[$cacheKey] = $enabled;
    }

    /**
     * @param int|string $companyId
     * @return bool
     */
    public function hasDms($companyId, $branchId = 0)
    {
        return $this->isModuleEnabled($companyId, 'DMS', $branchId);
    }

    /**
     * @param int $companyId
     * @param string $moduleCode
     * @return array
     */
    public function subscriptionDetails($companyId, $moduleCode, $branchId = 0)
    {
        $moduleCode = $this->normalizeModuleCode($moduleCode);
        $row = $this->subscriptionRow((int) $companyId, $moduleCode, (int) $branchId);
        $active = $this->isActiveSubscription($row);

        return array(
            'module_code' => $moduleCode,
            'brand_id' => (int) $companyId,
            'branch_id' => (int) $branchId,
            'subscribed' => $active,
            'subscription_status' => $active
                ? (string) ($row['subscription_status'] ?? 'active')
                : (string) ($row['subscription_status'] ?? ($row ? 'inactive' : 'not_subscribed')),
            'expires_at' => $row['expires_at'] ?? null,
            'integration_mode' => $row['integration_mode'] ?? null,
            'source' => $row ? 'erp_company_module_subscriptions' : 'none',
        );
    }

    /**
     * @param string $moduleCode
     * @return string
     */
    protected function normalizeModuleCode($moduleCode)
    {
        $moduleCode = strtoupper(trim((string) $moduleCode));
        $moduleCode = preg_replace('/[^A-Z0-9_\-]/', '', $moduleCode);
        return $moduleCode !== '' ? $moduleCode : '';
    }

    /**
     * Env:
     *  DMS_FORCE_ENABLED_BRANDS=1,3
     *  DMS_FORCE_DISABLED_BRANDS=2
     *  MODULE_FORCE_ENABLED=DMS:1,3;FINANCE:1
     *
     * @return bool|null null = no override
     */
    protected function envForcedEnabled($companyId, $moduleCode)
    {
        $disabled = $this->parseBrandList(getenv($moduleCode . '_FORCE_DISABLED_BRANDS') ?: '');
        if (in_array($companyId, $disabled, true)) {
            return false;
        }
        $enabled = $this->parseBrandList(getenv($moduleCode . '_FORCE_ENABLED_BRANDS') ?: '');
        if (in_array($companyId, $enabled, true)) {
            return true;
        }

        $map = getenv('MODULE_FORCE_ENABLED');
        if (is_string($map) && $map !== '') {
            foreach (explode(';', $map) as $part) {
                $part = trim($part);
                if ($part === '' || strpos($part, ':') === false) {
                    continue;
                }
                list($mod, $brands) = array_map('trim', explode(':', $part, 2));
                if ($this->normalizeModuleCode($mod) !== $moduleCode) {
                    continue;
                }
                if (in_array($companyId, $this->parseBrandList($brands), true)) {
                    return true;
                }
            }
        }

        return null;
    }

    /**
     * @param string $csv
     * @return int[]
     */
    protected function parseBrandList($csv)
    {
        $out = array();
        foreach (explode(',', (string) $csv) as $part) {
            $id = (int) trim($part);
            if ($id > 0) {
                $out[] = $id;
            }
        }
        return $out;
    }

    /**
     * @return array|null
     */
    protected function subscriptionRow($companyId, $moduleCode, $branchId)
    {
        $mysqli = $this->erpMysqli();
        if (!$mysqli) {
            return null;
        }

        try {
            $sql = 'SELECT * FROM erp_company_module_subscriptions
                    WHERE brand_id = ?
                      AND module_code = ?
                      AND (branch_id = ? OR branch_id = 0)
                    ORDER BY branch_id DESC, id DESC
                    LIMIT 1';
            $stmt = $mysqli->prepare($sql);
            if (!$stmt) {
                return null;
            }
            $stmt->bind_param('isi', $companyId, $moduleCode, $branchId);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result ? $result->fetch_assoc() : null;
            $stmt->close();
            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            log_message('warning', 'ModuleEntitlementService lookup failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @param array|null $row
     * @return bool
     */
    protected function isActiveSubscription($row)
    {
        if (empty($row) || !is_array($row)) {
            return false;
        }

        $status = strtolower((string) ($row['subscription_status'] ?? 'inactive'));
        if (!in_array($status, array('active', 'trial'), true)) {
            return false;
        }

        $expiresAt = $row['expires_at'] ?? null;
        if ($expiresAt && strtotime((string) $expiresAt) !== false
            && strtotime((string) $expiresAt) < strtotime(date('Y-m-d 00:00:00'))) {
            return false;
        }

        $mode = strtolower((string) ($row['integration_mode'] ?? ''));
        if ($mode === 'disabled') {
            return false;
        }

        return true;
    }

    /**
     * @return \mysqli|null
     */
    protected function erpMysqli()
    {
        if ($this->erpMysqli instanceof \mysqli) {
            return $this->erpMysqli;
        }
        try {
            if (class_exists('\\Config\\ERP_Database') && method_exists('\\Config\\ERP_Database', 'connect')) {
                $this->erpMysqli = \Config\ERP_Database::connect();
                return $this->erpMysqli;
            }
        } catch (\Throwable $e) {
            log_message('warning', 'ModuleEntitlementService ERP connect failed: ' . $e->getMessage());
        }
        return null;
    }
}
