<?php

namespace App\Services\finance;

use App\Services\Erp\ModuleEntitlementService;

/**
 * Finance-side hybrid module capability matrix.
 *
 * Resolves which of Procurement / Inventory / Finance are available for a company
 * and what Finance should own vs mirror vs skip. Additive — does not replace
 * ProcurementIntegrationModel caps used inside Procurement.
 *
 * PHP 7.4.33 compatible.
 */
class FinanceHybridCapabilityService
{
    /** @var ModuleEntitlementService */
    protected $entitlement;

    /** @var array<string,array> */
    protected $cache = array();

    public function __construct(?ModuleEntitlementService $entitlement = null)
    {
        $this->entitlement = $entitlement ?: new ModuleEntitlementService();
    }

    /**
     * @param int $financeCompanyId finance_companies.id (often aligns with ERP brand_id)
     * @param int $brandId optional ERP brand override
     * @param int $branchId optional branch
     * @return array<string,mixed>
     */
    public function resolve($financeCompanyId, $brandId = 0, $branchId = 0)
    {
        $financeCompanyId = (int) $financeCompanyId;
        $brandId = (int) $brandId > 0 ? (int) $brandId : $this->resolveBrandId($financeCompanyId);
        $branchId = (int) $branchId;
        $cacheKey = $financeCompanyId . ':' . $brandId . ':' . $branchId;
        if (isset($this->cache[$cacheKey])) {
            return $this->cache[$cacheKey];
        }

        $finance = $this->moduleState($brandId, 'FINANCE', $branchId);
        $procurement = $this->moduleState($brandId, 'PROCUREMENT', $branchId);
        $inventory = $this->moduleState($brandId, 'INVENTORY', $branchId);

        // External inventory subscription counts as inventory availability for receipt ownership.
        if (empty($inventory['subscribed'])) {
            $externalInv = $this->moduleState($brandId, 'EXTERNAL_INVENTORY', $branchId);
            if (!empty($externalInv['subscribed']) && $externalInv['mode'] === 'external_api') {
                $inventory = $externalInv;
                $inventory['module_code'] = 'INVENTORY';
                $inventory['via_external'] = true;
            }
        }

        // Finance is running this code path — treat as available even if subscription row is missing
        // (standalone Finance installs may not seed erp_company_module_subscriptions).
        $hasFinance = true;
        $hasProcurement = !empty($procurement['subscribed']);
        $hasInventory = !empty($inventory['subscribed']);
        $procurementConnected = !empty($procurement['connected']);
        $inventoryConnected = !empty($inventory['connected']);

        $poOwner = $hasProcurement ? 'procurement' : 'finance';
        $poMode = $hasProcurement ? 'procurement_mirror' : 'finance_local';
        $grnOwner = $hasInventory ? 'inventory' : ($hasProcurement ? 'procurement_manual' : 'finance_manual');
        $prnOwner = $hasProcurement
            ? 'procurement'
            : ($hasInventory ? 'finance_vendor_return' : 'finance_local_return');
        $settlementOwner = $hasFinance ? 'finance' : 'operational_manual';
        $poApprovalOwner = ($hasFinance && $hasProcurement)
            ? 'finance'
            : ($hasProcurement ? 'procurement_internal' : 'finance_internal');

        $modeKey = $this->modeKey($hasFinance, $hasProcurement, $hasInventory);

        $out = array(
            'finance_company_id' => $financeCompanyId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'mode_key' => $modeKey,
            'has_finance' => $hasFinance,
            'has_procurement' => $hasProcurement,
            'has_inventory' => $hasInventory,
            'procurement_connected' => $procurementConnected,
            'inventory_connected' => $inventoryConnected,
            'modules' => array(
                'finance' => $finance,
                'procurement' => $procurement,
                'inventory' => $inventory,
            ),
            // Ownership matrix (section 8)
            'po_owner' => $poOwner,
            'po_mode' => $poMode,
            'po_approval_owner' => $poApprovalOwner,
            'grn_owner' => $grnOwner,
            'prn_owner' => $prnOwner,
            'settlement_owner' => $settlementOwner,
            // Finance UI / API flags
            'show_po_tab' => true,
            'finance_owns_po' => ($poOwner === 'finance'),
            'po_read_only' => ($poOwner === 'procurement'),
            'allow_local_po_create' => ($poOwner === 'finance'),
            'require_finance_po_approval' => ($poApprovalOwner === 'finance'),
            'call_inventory_api' => $inventoryConnected,
            'skip_grn_when_no_inventory' => !$hasInventory,
            'accept_manual_grn_reference' => !$hasInventory,
            'use_procurement_prn' => $hasProcurement,
            'use_finance_vendor_return' => (!$hasProcurement && $hasFinance),
            'audit' => $this->auditRow($modeKey, $poOwner, $grnOwner, $prnOwner, $settlementOwner, $poApprovalOwner),
        );

        return $this->cache[$cacheKey] = $out;
    }

    /**
     * Full 7-mode audit snapshot for diagnostics / operators.
     *
     * @return array<int,array<string,mixed>>
     */
    public function combinationAudit($financeCompanyId = 0, $brandId = 0)
    {
        $defs = array(
            array('key' => 'finance_only', 'fin' => true, 'proc' => false, 'inv' => false),
            array('key' => 'procurement_only', 'fin' => false, 'proc' => true, 'inv' => false),
            array('key' => 'inventory_only', 'fin' => false, 'proc' => false, 'inv' => true),
            array('key' => 'finance_procurement', 'fin' => true, 'proc' => true, 'inv' => false),
            array('key' => 'finance_inventory', 'fin' => true, 'proc' => false, 'inv' => true),
            array('key' => 'procurement_inventory', 'fin' => false, 'proc' => true, 'inv' => true),
            array('key' => 'full', 'fin' => true, 'proc' => true, 'inv' => true),
        );

        $current = $this->resolve((int) $financeCompanyId, (int) $brandId);
        $rows = array();
        foreach ($defs as $def) {
            $poOwner = !empty($def['proc']) ? 'procurement' : (!empty($def['fin']) ? 'finance' : 'n/a');
            $grnOwner = !empty($def['inv'])
                ? 'inventory'
                : (!empty($def['proc']) ? 'procurement_manual' : (!empty($def['fin']) ? 'finance_manual' : 'inventory_local'));
            $prnOwner = !empty($def['proc'])
                ? 'procurement'
                : (!empty($def['fin']) ? 'finance_vendor_return' : 'inventory_local');
            $rows[] = array(
                'mode' => $def['key'],
                'is_current' => ($current['mode_key'] === $def['key']),
                'po_creation' => $poOwner === 'n/a' ? 'n/a' : 'working',
                'po_owner' => $poOwner,
                'po_approval' => (!empty($def['fin']) && !empty($def['proc']))
                    ? 'finance'
                    : (!empty($def['proc']) ? 'procurement_internal' : (!empty($def['fin']) ? 'finance_internal' : 'n/a')),
                'goods_receipt' => $grnOwner,
                'invoice' => !empty($def['fin']) ? 'finance_ap' : (!empty($def['proc']) ? 'procurement_record' : 'n/a'),
                'return_prn' => $prnOwner,
                'refund_credit' => !empty($def['fin']) ? 'finance' : 'operational_manual',
                'payment' => !empty($def['fin']) ? 'finance' : 'external_manual',
                'notes' => $this->modeNotes($def['key']),
            );
        }

        return $rows;
    }

    /**
     * @param int $financeCompanyId
     * @return int
     */
    public function resolveBrandId($financeCompanyId)
    {
        $financeCompanyId = (int) $financeCompanyId;
        if ($financeCompanyId <= 0) {
            return 0;
        }

        // Prefer session ERP brand when present (Finance users linked via ERP).
        try {
            if (function_exists('session') && session()) {
                $sid = (int) (session()->get('erp_brand_id')
                    ?? session()->get('brand_id')
                    ?? 0);
                if ($sid > 0) {
                    return $sid;
                }
            }
        } catch (\Throwable $e) {
            // ignore
        }

        // In this ERP stack finance company id commonly equals brand_id.
        return $financeCompanyId;
    }

    /**
     * @return array<string,mixed>
     */
    protected function moduleState($brandId, $moduleCode, $branchId)
    {
        $brandId = (int) $brandId;
        $details = $this->entitlement->subscriptionDetails($brandId, $moduleCode, $branchId);
        $subscribed = !empty($details['subscribed']);
        $mode = strtolower(trim((string) ($details['integration_mode'] ?? 'manual')));
        if (!in_array($mode, array('manual', 'internal_erp', 'external_api', 'disabled'), true)) {
            $mode = 'manual';
        }
        $connected = $subscribed && in_array($mode, array('internal_erp', 'external_api'), true);

        return array(
            'module_code' => strtoupper((string) $moduleCode),
            'subscribed' => $subscribed,
            'connected' => $connected,
            'mode' => $mode,
            'subscription_status' => (string) ($details['subscription_status'] ?? 'not_subscribed'),
            'source' => (string) ($details['source'] ?? 'none'),
        );
    }

    /**
     * @return string
     */
    protected function modeKey($hasFinance, $hasProcurement, $hasInventory)
    {
        if ($hasFinance && $hasProcurement && $hasInventory) {
            return 'full';
        }
        if ($hasFinance && $hasProcurement) {
            return 'finance_procurement';
        }
        if ($hasFinance && $hasInventory) {
            return 'finance_inventory';
        }
        if ($hasProcurement && $hasInventory) {
            return 'procurement_inventory';
        }
        if ($hasFinance) {
            return 'finance_only';
        }
        if ($hasProcurement) {
            return 'procurement_only';
        }
        if ($hasInventory) {
            return 'inventory_only';
        }
        return 'none';
    }

    /**
     * @return array<string,string>
     */
    protected function auditRow($modeKey, $poOwner, $grnOwner, $prnOwner, $settlementOwner, $poApprovalOwner)
    {
        return array(
            'mode' => (string) $modeKey,
            'po_owner' => (string) $poOwner,
            'po_approval' => (string) $poApprovalOwner,
            'grn_owner' => (string) $grnOwner,
            'prn_owner' => (string) $prnOwner,
            'settlement' => (string) $settlementOwner,
        );
    }

    /**
     * @param string $mode
     * @return string
     */
    protected function modeNotes($mode)
    {
        $map = array(
            'finance_only' => 'Finance owns local PO/invoice/AP/payment. No Proc/Inv APIs.',
            'procurement_only' => 'Procurement internal approval + manual receipt. No Finance/Inventory APIs.',
            'inventory_only' => 'Inventory owns stock locally. No Proc PRN / Finance AP.',
            'finance_procurement' => 'Proc owns PO; Finance approves + mirrors PO; Proc manual receipt; Finance settles.',
            'finance_inventory' => 'Finance owns local PO; Inventory owns GRN; Finance vendor return (no PRN).',
            'procurement_inventory' => 'Proc owns PO/PRN; Inventory owns GRN; settlement operational until Finance enabled.',
            'full' => 'Proc PO → Finance approval/mirror → Inventory GRN → Proc verify → Finance AP/payment; returns via PRN.',
        );
        return isset($map[$mode]) ? $map[$mode] : '';
    }
}
