<?php

namespace App\Services\finance;

use Config\ErpIntegration;

/**
 * Phase 6 — API/MIR cutover audit, deprecated helper registry, upgrade status.
 * Finance DB only; documents legacy paths that must stay unreachable when API-only.
 * PHP 7.4 compatible.
 */
class FinanceIntegrationCutoverService
{
    /**
     * Legacy helpers scheduled for removal after API-only cutover is verified in production.
     *
     * @return array<int,array<string,string>>
     */
    public function deprecatedHelperCatalog(): array
    {
        return array(
            array(
                'id' => 'procurement_payment_writeback',
                'class' => 'ProcurementPaymentWritebackNative',
                'file' => 'app/Services/finance/ProcurementPaymentWritebackNative.php',
                'replacement' => 'FinanceVendorCallbackMirService::publishPaymentStatus (finance.vendor_payment.*)',
                'blocked_when' => 'ERP_INTEGRATION_API_ONLY=1',
            ),
            array(
                'id' => 'procurement_finance_payment_sync',
                'class' => 'ProcurementFinancePaymentSyncNative',
                'file' => 'app/Services/finance/ProcurementFinancePaymentSyncNative.php',
                'replacement' => 'FinanceVendorCallbackMirService / finance AP payment vouchers',
                'blocked_when' => 'ERP_INTEGRATION_API_ONLY=1',
            ),
            array(
                'id' => 'vendor_return_settlement_native',
                'class' => 'FinanceVendorReturnSettlementNative',
                'file' => 'app/Services/finance/FinanceVendorReturnSettlementNative.php',
                'replacement' => 'FinanceVendorSettlementCallbackMirService::publish (finance.purchase_return.*)',
                'blocked_when' => 'ERP_INTEGRATION_API_ONLY=1',
            ),
            array(
                'id' => 'vendor_refund_procurement_db',
                'class' => 'FinanceVendorRefundReceiptService (legacy methods)',
                'file' => 'app/Services/finance/FinanceVendorRefundReceiptService.php',
                'replacement' => 'FinanceVendorSettlementService + finance_vendor_refunds (finance_db)',
                'blocked_when' => 'ERP_INTEGRATION_API_ONLY=1',
            ),
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function runCutoverAudit(): array
    {
        $apiOnly = ErpIntegration::apiOnly();
        $checks = array();
        $allBlocked = true;

        $checks[] = $this->probeDeprecatedHelper(
            'ProcurementPaymentWritebackNative',
            function () {
                return ProcurementPaymentWritebackNative::applyInvoicePaymentStatus(1, 1, array('status' => 'paid'));
            }
        );

        $checks[] = $this->probeDeprecatedHelper(
            'ProcurementFinancePaymentSyncNative',
            function () {
                return ProcurementFinancePaymentSyncNative::repairAwaitingBankInvoices(1, 0);
            }
        );

        $checks[] = $this->probeDeprecatedHelper(
            'FinanceVendorReturnSettlementNative',
            function () {
                return FinanceVendorReturnSettlementNative::recordSettlement(1, 1, array('settlement_status' => 'settled'));
            }
        );

        foreach ($checks as $c) {
            if (empty($c['blocked']) && empty($c['skipped'])) {
                $allBlocked = false;
            }
        }

        $phaseMarkers = $this->upgradePhaseMarkers();

        return array(
            'success' => true,
            'api_only' => $apiOnly,
            'consumers_enabled' => ErpIntegration::consumersEnabled(),
            'legacy_helpers_blocked' => $apiOnly ? $allBlocked : null,
            'deprecated_helpers' => $this->deprecatedHelperCatalog(),
            'probe_checks' => $checks,
            'upgrade_phases' => $phaseMarkers,
            'finance_db_only' => true,
            'rule' => 'When api_only=true, legacy cross-DB helpers must return integration_failed — never silent procurement_db/inventory_db writes.',
        );
    }

    /**
     * Static scan: files that mention procurement_db must also gate on apiOnly.
     *
     * @return array<int,array<string,mixed>>
     */
    public function scanCrossDbGateFiles(): array
    {
        $root = defined('ROOTPATH') ? ROOTPATH : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
        $dir = $root . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'finance';
        $findings = array();

        if (!is_dir($dir)) {
            return $findings;
        }

        $files = glob($dir . DIRECTORY_SEPARATOR . '*.php') ?: array();
        foreach ($files as $file) {
            $src = (string) file_get_contents($file);
            if (stripos($src, 'procurement_db') === false && stripos($src, 'Procurement_Native_Database') === false) {
                continue;
            }
            $basename = basename($file);
            $hasGate = (stripos($src, 'apiOnly') !== false || stripos($src, 'ERP_INTEGRATION_API_ONLY') !== false);
            $findings[] = array(
                'file' => 'app/Services/finance/' . $basename,
                'mentions_procurement_db' => true,
                'has_api_only_gate' => $hasGate,
                'status' => $hasGate ? 'gated' : 'review_required',
            );
        }

        return $findings;
    }

    /**
     * @return array<string,array<string,mixed>>
     */
    public function upgradePhaseMarkers(): array
    {
        $root = defined('ROOTPATH') ? ROOTPATH : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
        $backup = $root . 'writable' . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'finance_enterprise_upgrade_20260721_110500';

        return array(
            'p0' => array('label' => 'Safety pack', 'complete' => is_dir($backup)),
            'p1' => array('label' => 'Ledger governance', 'complete' => is_file($root . 'app/Services/finance/FinanceLedgerGroupHierarchyService.php')),
            'p2' => array('label' => 'COA + numbering', 'complete' => $this->fileContains($root . 'app/Services/finance/AccountingEngine.php', 'allocateVoucherNo')),
            'p3' => array('label' => 'Voucher schemas + preview', 'complete' => is_file($root . 'app/Services/finance/FinanceVoucherSchemaService.php')),
            'p4' => array('label' => 'AP credit allocation', 'complete' => $this->fileContains($root . 'app/Services/finance/FinanceVendorCreditService.php', 'allocateBatch')),
            'p5' => array('label' => 'Item snapshots + match', 'complete' => is_file($root . 'app/Services/finance/FinanceVoucherItemSnapshotService.php')),
            'p6' => array('label' => 'Cutover + regression', 'complete' => is_file($root . 'app/Services/finance/FinanceIntegrationCutoverService.php')),
        );
    }

    /**
     * @return array<string,mixed>
     */
    protected function probeDeprecatedHelper(string $label, callable $invoke): array
    {
        if (!ErpIntegration::apiOnly()) {
            return array(
                'helper' => $label,
                'blocked' => false,
                'skipped' => true,
                'reason' => 'API-only off — legacy path allowed for rollback testing only.',
            );
        }

        try {
            $result = $invoke();
            if (!is_array($result)) {
                return array('helper' => $label, 'blocked' => false, 'raw' => $result);
            }
            $blocked = !empty($result['deprecated'])
                || !empty($result['api_only'])
                || (string) ($result['integration_status'] ?? '') === 'integration_failed'
                || empty($result['success']);
            return array(
                'helper' => $label,
                'blocked' => $blocked,
                'integration_status' => (string) ($result['integration_status'] ?? ($result['success'] ? 'ok' : 'failed')),
                'message' => (string) ($result['message'] ?? ($result['error'] ?? '')),
            );
        } catch (\Throwable $e) {
            return array(
                'helper' => $label,
                'blocked' => true,
                'integration_status' => 'integration_failed',
                'message' => $e->getMessage(),
            );
        }
    }

    protected function fileContains(string $path, string $needle): bool
    {
        if (!is_file($path)) {
            return false;
        }
        return strpos((string) file_get_contents($path), $needle) !== false;
    }
}
