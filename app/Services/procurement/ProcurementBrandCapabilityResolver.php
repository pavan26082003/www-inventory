<?php

namespace App\Services\procurement;

use Config\Database;
use Config\ERP_Database;
use Config\Procurement_Database;

/**
 * Session-free brand module capability resolver.
 * Safe for controllers, models, services, and CLI scheduler.
 * Never hardcodes brand IDs.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementBrandCapabilityResolver
{
    /** @var array */
    private static $cache = array();

    /**
     * @param int $brandId
     * @param int $branchId
     * @return array{brand_id:int,branch_id:int,has_inventory:bool,has_finance:bool,inventory_mode:string,finance_mode:string,timezone:string,flags:array}
     */
    public function forBrand($brandId, $branchId = 0)
    {
        $brandId = (int) $brandId;
        $branchId = (int) $branchId;
        if ($brandId <= 0) {
            return $this->emptyResult(0, $branchId);
        }

        $cacheKey = $brandId . ':' . $branchId;
        if (isset(self::$cache[$cacheKey])) {
            return self::$cache[$cacheKey];
        }

        $inv = $this->moduleConnection($brandId, $branchId, 'INVENTORY');
        $fin = $this->moduleConnection($brandId, $branchId, 'FINANCE');
        $flags = $this->workflowFlags($brandId);
        $timezone = $this->brandTimezone($brandId);

        $result = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'has_inventory' => !empty($inv['connected']),
            'has_finance' => !empty($fin['connected']),
            'inventory_mode' => (string) ($inv['mode'] ?? 'manual'),
            'finance_mode' => (string) ($fin['mode'] ?? 'manual'),
            'timezone' => $timezone,
            'flags' => $flags,
        );

        self::$cache[$cacheKey] = $result;
        return $result;
    }

    public function isWorkflowEnabled($brandId, $flagKey)
    {
        $caps = $this->forBrand((int) $brandId, 0);
        $flags = isset($caps['flags']) && is_array($caps['flags']) ? $caps['flags'] : array();
        return !empty($flags[$flagKey]);
    }

    public function clearCache()
    {
        self::$cache = array();
    }

    private function emptyResult($brandId, $branchId)
    {
        return array(
            'brand_id' => (int) $brandId,
            'branch_id' => (int) $branchId,
            'has_inventory' => false,
            'has_finance' => false,
            'inventory_mode' => 'manual',
            'finance_mode' => 'manual',
            'timezone' => '+05:30',
            'flags' => $this->defaultFlags(),
        );
    }

    private function defaultFlags()
    {
        return array(
            'wf_delayed_delivery_enabled' => 0,
            'wf_prn_dispute_enabled' => 0,
            'wf_advance_payment_enabled' => 0,
            'wf_rfq_address_enabled' => 0,
            'wf_new_file_storage_enabled' => 0,
        );
    }

    private function workflowFlags($brandId)
    {
        $flags = $this->defaultFlags();
        try {
            $db = Database::connect((new Procurement_Database())->procurement, false);
            $row = $db->table('proc_company_settings')
                ->where('brand_id', (int) $brandId)
                ->get(1)
                ->getRowArray();
            if (empty($row)) {
                return $flags;
            }
            foreach (array_keys($flags) as $key) {
                if (array_key_exists($key, $row)) {
                    $flags[$key] = (int) $row[$key] ? 1 : 0;
                }
            }
        } catch (\Throwable $e) {
        }
        return $flags;
    }

    private function brandTimezone($brandId)
    {
        try {
            $db = Database::connect((new Procurement_Database())->procurement, false);
            $row = $db->table('proc_company_settings')
                ->select('procurement_timezone')
                ->where('brand_id', (int) $brandId)
                ->get(1)
                ->getRowArray();
            if (!empty($row['procurement_timezone'])) {
                return trim((string) $row['procurement_timezone']);
            }
        } catch (\Throwable $e) {
        }
        return '+05:30';
    }

    private function moduleConnection($brandId, $branchId, $moduleCode)
    {
        $moduleCode = strtoupper(trim((string) $moduleCode));
        $sub = $this->subscriptionRow($brandId, $branchId, $moduleCode);

        if ($moduleCode === 'INVENTORY' && (empty($sub) || !$this->isActiveSubscription($sub))) {
            $external = $this->subscriptionRow($brandId, $branchId, 'EXTERNAL_INVENTORY');
            if (!empty($external) && $this->isActiveSubscription($external)
                && strtolower((string) ($external['integration_mode'] ?? '')) === 'external_api') {
                return array('connected' => true, 'mode' => 'external_api');
            }
        }

        if ($moduleCode === 'FINANCE' && (empty($sub) || !$this->isActiveSubscription($sub))) {
            $external = $this->subscriptionRow($brandId, $branchId, 'EXTERNAL_FINANCE');
            if (!empty($external) && $this->isActiveSubscription($external)
                && strtolower((string) ($external['integration_mode'] ?? '')) === 'external_api') {
                return array('connected' => true, 'mode' => 'external_api');
            }
        }

        if (empty($sub) || !$this->isActiveSubscription($sub)) {
            return array('connected' => false, 'mode' => 'manual');
        }

        $mode = strtolower((string) ($sub['integration_mode'] ?? 'manual'));
        if (!in_array($mode, array('manual', 'internal_erp', 'external_api', 'disabled'), true)) {
            $mode = 'manual';
        }
        if ($mode === 'disabled') {
            $mode = 'manual';
        }

        $connected = in_array($mode, array('internal_erp', 'external_api'), true);
        return array('connected' => $connected, 'mode' => $mode);
    }

    private function subscriptionRow($brandId, $branchId, $moduleCode)
    {
        try {
            $erp = ERP_Database::ci();
            $row = null;

            // Prefer exact branch match when branch provided.
            if ($branchId > 0) {
                $row = $erp->table('erp_company_module_subscriptions')
                    ->where('brand_id', (int) $brandId)
                    ->where('module_code', $moduleCode)
                    ->where('branch_id', (int) $branchId)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
            }

            // Brand-level subscription (branch_id = 0).
            if (empty($row)) {
                $row = $erp->table('erp_company_module_subscriptions')
                    ->where('brand_id', (int) $brandId)
                    ->where('module_code', $moduleCode)
                    ->where('branch_id', 0)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
            }

            // Last resort: any branch for this brand (still brand-scoped; never hardcode brand IDs).
            if (empty($row)) {
                $row = $erp->table('erp_company_module_subscriptions')
                    ->where('brand_id', (int) $brandId)
                    ->where('module_code', $moduleCode)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
            }

            return is_array($row) ? $row : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function isActiveSubscription($row)
    {
        if (!is_array($row)) {
            return false;
        }
        $status = strtolower(trim((string) ($row['subscription_status'] ?? '')));
        return in_array($status, array('active', 'trial'), true);
    }
}
