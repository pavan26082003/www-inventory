<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use RuntimeException;

/**
 * Tax compliance hooks for voucher posting (GST / TDS validation and line capture).
 * PHP 7.4.33 compatible.
 */
class FinanceTaxComplianceService
{
    /** @var BaseConnection */
    protected $db;

    /** @var FinanceAuditService */
    protected $audit;

    public function __construct(BaseConnection $db = null, FinanceAuditService $audit = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->audit = $audit ?: new FinanceAuditService($this->db);
        $this->ensureTables();
    }

    public function assertVoucherTaxCompliance(int $companyId, array $voucher): void
    {
        $type = strtolower((string) ($voucher['voucher_type'] ?? ''));
        if (!in_array($type, array('payment', 'receipt', 'journal', 'purchase', 'sales'), true)) {
            return;
        }

        $gstin = $this->getCompanyGstin($companyId);
        if ($gstin !== '' && !$this->isValidGstinFormat($gstin)) {
            throw new RuntimeException('Company GSTIN format is invalid. Update Company Setup before tax-related posting.');
        }

        $taxLines = $this->extractTaxLinesFromVoucher($voucher);
        $totalTax = 0.0;
        foreach ($taxLines as $line) {
            $totalTax += (float) ($line['tax_amount'] ?? 0);
        }

        if ($totalTax > 0 && $gstin === '') {
            log_message('warning', 'Finance tax posting contains GST/tax lines but Company GSTIN is not configured. Voucher posting is allowed for demo/workflow continuity; complete Company Setup before statutory filing.');
            return;
        }
    }

    public function recordVoucherTaxLines(int $companyId, int $voucherId, array $voucher, int $userId): int
    {
        $this->ensureTables();
        $taxLines = $this->extractTaxLinesFromVoucher($voucher);
        if (empty($taxLines)) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $count = 0;
        foreach ($taxLines as $line) {
            $this->db->table('finance_voucher_tax_lines')->insert(array(
                'company_id' => $companyId,
                'voucher_id' => $voucherId,
                'tax_type' => $line['tax_type'],
                'tax_rate' => $line['tax_rate'],
                'taxable_amount' => $line['taxable_amount'],
                'tax_amount' => $line['tax_amount'],
                'hsn_sac' => $line['hsn_sac'] ?? null,
                'gst_type' => $line['gst_type'] ?? null,
                'created_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
            ));
            $count++;
        }

        $this->audit->log($companyId, 'voucher_tax', $voucherId, 'tax_lines_recorded', array(), array(
            'line_count' => $count,
            'tax_lines' => $taxLines,
        ), $userId);

        return $count;
    }

    public function extractTaxLinesFromVoucher(array $voucher): array
    {
        $lines = array();
        $payloadTax = isset($voucher['tax_lines']) && is_array($voucher['tax_lines']) ? $voucher['tax_lines'] : array();

        foreach ($payloadTax as $taxLine) {
            $amount = round((float) ($taxLine['tax_amount'] ?? 0), 2);
            if ($amount <= 0) {
                continue;
            }
            $lines[] = array(
                'tax_type' => strtolower((string) ($taxLine['tax_type'] ?? 'gst')),
                'tax_rate' => round((float) ($taxLine['tax_rate'] ?? 0), 2),
                'taxable_amount' => round((float) ($taxLine['taxable_amount'] ?? 0), 2),
                'tax_amount' => $amount,
                'hsn_sac' => isset($taxLine['hsn_sac']) ? (string) $taxLine['hsn_sac'] : null,
                'gst_type' => isset($taxLine['gst_type']) ? (string) $taxLine['gst_type'] : null,
            );
        }

        if (!empty($lines)) {
            return $lines;
        }

        foreach (($voucher['lines'] ?? array()) as $line) {
            $accountName = strtolower((string) ($line['account_name'] ?? ''));
            $amount = max((float) ($line['debit'] ?? 0), (float) ($line['credit'] ?? 0));
            if ($amount <= 0) {
                continue;
            }

            if (strpos($accountName, 'gst') !== false || strpos($accountName, 'cgst') !== false || strpos($accountName, 'sgst') !== false || strpos($accountName, 'igst') !== false) {
                $lines[] = array(
                    'tax_type' => 'gst',
                    'tax_rate' => 0,
                    'taxable_amount' => 0,
                    'tax_amount' => round($amount, 2),
                    'hsn_sac' => null,
                    'gst_type' => $this->inferGstType($accountName),
                );
            } elseif (strpos($accountName, 'tds') !== false || strpos($accountName, 'tcs') !== false) {
                $lines[] = array(
                    'tax_type' => strpos($accountName, 'tcs') !== false ? 'tcs' : 'tds',
                    'tax_rate' => 0,
                    'taxable_amount' => 0,
                    'tax_amount' => round($amount, 2),
                    'hsn_sac' => null,
                    'gst_type' => null,
                );
            }
        }

        return $lines;
    }

    public function getComplianceSummary(int $companyId): array
    {
        $this->ensureTables();
        $gstin = $this->getCompanyGstin($companyId);

        $taxLineCount = 0;
        if ($this->db->tableExists('finance_voucher_tax_lines')) {
            $taxLineCount = (int) $this->db->table('finance_voucher_tax_lines')
                ->where('company_id', $companyId)
                ->countAllResults();
        }

        $dueCount = 0;
        if ($this->db->tableExists('finance_tax_compliance_calendar')) {
            $dueCount = (int) $this->db->table('finance_tax_compliance_calendar')
                ->where('company_id', $companyId)
                ->where('due_date >=', date('Y-m-d'))
                ->countAllResults();
        }

        return array(
            'gstin' => $gstin,
            'gstin_valid' => $gstin !== '' && $this->isValidGstinFormat($gstin),
            'voucher_tax_lines' => $taxLineCount,
            'upcoming_compliance_items' => $dueCount,
        );
    }

    protected function getCompanyGstin(int $companyId): string
    {
        if (!$this->db->tableExists('finance_companies')) {
            return '';
        }

        $fields = $this->db->getFieldNames('finance_companies');
        $gstField = in_array('gstin', $fields, true) ? 'gstin' : (in_array('gst_number', $fields, true) ? 'gst_number' : null);
        if (!$gstField) {
            return '';
        }

        $row = $this->db->table('finance_companies')
            ->select($gstField)
            ->where('id', $companyId)
            ->get()
            ->getRowArray();

        return strtoupper(trim((string) ($row[$gstField] ?? '')));
    }

    protected function isValidGstinFormat(string $gstin): bool
    {
        return (bool) preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', strtoupper($gstin));
    }

    protected function inferGstType(string $accountName): ?string
    {
        if (strpos($accountName, 'igst') !== false) {
            return 'IGST';
        }
        if (strpos($accountName, 'cgst') !== false) {
            return 'CGST';
        }
        if (strpos($accountName, 'sgst') !== false) {
            return 'SGST';
        }

        return 'GST';
    }

    protected function ensureTables(): void
    {
        if ($this->db->tableExists('finance_voucher_tax_lines')) {
            return;
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS finance_voucher_tax_lines (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 0,
            voucher_id INT UNSIGNED NOT NULL,
            tax_type VARCHAR(16) NOT NULL DEFAULT 'gst',
            tax_rate DECIMAL(8,2) NOT NULL DEFAULT 0,
            taxable_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
            tax_amount DECIMAL(18,2) NOT NULL DEFAULT 0,
            hsn_sac VARCHAR(32) NULL,
            gst_type VARCHAR(16) NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY idx_fvtl_voucher (voucher_id),
            KEY idx_fvtl_company (company_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
