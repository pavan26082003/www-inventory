<?php

namespace App\Models\finance;

use App\Services\finance\FinanceAuditService;
use App\Services\finance\FinanceBankStatementService;
use App\Services\finance\FinancePeriodLockService;
use App\Services\finance\FinancePostingControlService;
use App\Services\finance\FinanceStandaloneAccountingService;
use App\Services\finance\FinanceStandaloneOperationsService;
use App\Services\finance\FinanceTaxComplianceService;

/**
 * Enterprise accounting controls: periods, audit, posting summary, bank imports.
 */
class FinanceEnterpriseModel extends FinanceBaseModel
{
    public function bootstrap(int $companyId): void
    {
        new FinanceAuditService($this->financeDb());
        new FinancePeriodLockService($this->financeDb());
        new FinanceBankStatementService($this->financeDb());
        new FinanceTaxComplianceService($this->financeDb());
        (new FinancePeriodLockService($this->financeDb()))->listPeriods($companyId);
    }

    public function getPageData(int $companyId, int $userId): array
    {
        $this->bootstrap($companyId);

        $periodLock = new FinancePeriodLockService($this->financeDb());
        $posting = new FinancePostingControlService($this->financeDb(), $periodLock);
        $audit = new FinanceAuditService($this->financeDb());
        $bank = new FinanceBankStatementService($this->financeDb());
        $tax = new FinanceTaxComplianceService($this->financeDb());

        $periods = $periodLock->listPeriods($companyId);
        $controls = $posting->getControlsSummary($companyId);
        $auditEvents = $audit->listEvents($companyId, array(), 25);
        $bankImports = $bank->listImports($companyId, 10);
        $taxSummary = $tax->getComplianceSummary($companyId);

        $acct = new FinanceStandaloneAccountingService();
        $ops = new FinanceStandaloneOperationsService();
        $financialYears = $acct->listFinancialYears($companyId);
        $financialYears['active'] = $ops->getActiveFinancialYear($companyId);

        return array(
            'company_id' => $companyId,
            'controls' => $controls,
            'financial_years' => $financialYears,
            'periods' => array_map(function ($p) {
                return array(
                    'period_key' => (string) ($p['period_key'] ?? ''),
                    'fiscal_year' => (string) ($p['fiscal_year'] ?? ''),
                    'period_start' => (string) ($p['period_start'] ?? ''),
                    'period_end' => (string) ($p['period_end'] ?? ''),
                    'status' => (string) ($p['status'] ?? 'open'),
                );
            }, $periods),
            'audit_events' => array_map(function ($e) {
                return array(
                    'id' => (int) ($e['id'] ?? 0),
                    'entity_type' => (string) ($e['entity_type'] ?? ''),
                    'entity_id' => (string) ($e['entity_id'] ?? ''),
                    'action' => (string) ($e['action'] ?? ''),
                    'notes' => (string) ($e['notes'] ?? ''),
                    'user_id' => (int) ($e['user_id'] ?? 0),
                    'created_at' => (string) ($e['created_at'] ?? ''),
                );
            }, $auditEvents),
            'bank_imports' => $bankImports,
            'tax_summary' => $taxSummary,
            'integration_center' => $this->getIntegrationCenterData($companyId),
            'kpis' => array(
                array('key' => 'active_fy', 'label' => 'Active FY', 'value' => (string) (($financialYears['active_fiscal_year'] ?? '') ?: (($financialYears['active']['fiscal_year'] ?? null) ?: '—')), 'note' => count($financialYears['rows'] ?? array()) . ' financial years', 'icon' => 'calendar-range'),
                array('key' => 'periods_open', 'label' => 'Open Periods', 'value' => (string) ($controls['periods_open'] ?? 0), 'note' => (string) ($controls['periods_total'] ?? 0) . ' fiscal periods total', 'icon' => 'calendar'),
                array('key' => 'periods_locked', 'label' => 'Locked Periods', 'value' => (string) ($controls['periods_locked'] ?? 0), 'note' => (string) ($controls['periods_closed'] ?? 0) . ' closed', 'icon' => 'lock'),
                array('key' => 'posting_mode', 'label' => 'Posting Mode', 'value' => ucwords(str_replace('_', ' ', (string) ($controls['posting_mode'] ?? 'direct posting'))), 'note' => 'Current voucher posting rule', 'icon' => 'shield-check'),
                array('key' => 'audit_events', 'label' => 'Audit Events', 'value' => (string) count($auditEvents), 'note' => 'Recent append-only trail', 'icon' => 'scroll-text'),
                array('key' => 'tax_compliance', 'label' => 'Tax Compliance', 'value' => (string) ($taxSummary['upcoming_compliance_items'] ?? 0), 'note' => ($taxSummary['gstin_valid'] ?? false) ? 'GSTIN valid' : 'GSTIN pending', 'icon' => 'receipt'),
            ),
        );
    }

    protected function getIntegrationCenterData(int $companyId): array
    {
        $mappings = new FinanceItemAccountingMappingModel();
        $mappings->ensureTables();
        $db = $this->financeDb();

        $failures = array();
        $itemReferences = array();
        try {
            if ($db->tableExists('finance_integration_failures')) {
                $failures = $db->table('finance_integration_failures')
                    ->where('brand_id', $companyId)
                    ->whereIn('failure_status', array('failed', 'retry_pending'))
                    ->orderBy('id', 'DESC')
                    ->get(25)
                    ->getResultArray();
            }
        } catch (\Throwable $e) {
        }

        try {
            $itemReferences = $mappings->listRecentReferences($companyId, 25);
        } catch (\Throwable $e) {
        }

        return array(
            'api_only' => \Config\ErpIntegration::apiOnly(),
            'item_mapping_mode' => 'option_a_reference_only',
            'failures' => $failures,
            // Option A: recent Inventory item references (identity/HSN/UOM), not ledger-mapping queue.
            'item_references' => $itemReferences,
            'mapping_required' => $itemReferences, // backward-compatible key for older UI clients
            'failure_count' => count($failures),
            'item_reference_count' => count($itemReferences),
            'mapping_required_count' => 0, // Option A: ledger mapping is not required
        );
    }
}
