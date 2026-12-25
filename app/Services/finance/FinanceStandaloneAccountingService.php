<?php

namespace App\Services\finance;

use App\Models\finance\FinanceGeneralLedgerModel;
use App\Models\finance\FinanceVouchersModel;
use Config\Finance_Database;
use RuntimeException;

/**
 * Standalone accounting facade for Phase 1.
 * Reuses existing GL / voucher / period engines. Does not touch integrations.
 * PHP 7.4.33 compatible.
 */
class FinanceStandaloneAccountingService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceGeneralLedgerModel */
    protected $glModel;

    /** @var FinanceVouchersModel */
    protected $vouchersModel;

    /** @var FinanceGlReportService */
    protected $reportService;

    /** @var FinancePeriodLockService */
    protected $periodService;

    public function __construct()
    {
        $this->db = Finance_Database::ci();
        $this->glModel = new FinanceGeneralLedgerModel();
        $this->vouchersModel = new FinanceVouchersModel();
        $this->reportService = new FinanceGlReportService($this->db);
        $this->periodService = new FinancePeriodLockService($this->db);
    }

    public function listFinancialYears($companyId)
    {
        $companyId = (int) $companyId;
        $this->ensureFiscalPeriodsTable();

        if (!$this->db->tableExists('finance_fiscal_periods')) {
            return array('rows' => array(), 'active' => null);
        }

        $rows = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->orderBy('fiscal_year', 'DESC')
            ->orderBy('period_key', 'ASC')
            ->get()
            ->getResultArray();

        $years = array();
        foreach ($rows as $row) {
            $fy = (string) ($row['fiscal_year'] ?? '');
            if ($fy === '') {
                continue;
            }
            if (!isset($years[$fy])) {
                $years[$fy] = array(
                    'fiscal_year' => $fy,
                    'start_date' => (string) ($row['period_start'] ?? ''),
                    'end_date' => (string) ($row['period_end'] ?? ''),
                    'periods' => array(),
                    'status' => 'open',
                    'is_active' => false,
                    'closed_count' => 0,
                    'locked_count' => 0,
                    'open_count' => 0,
                );
            }
            $status = strtolower((string) ($row['status'] ?? 'open'));
            $years[$fy]['periods'][] = $row;
            $pStart = (string) ($row['period_start'] ?? '');
            $pEnd = (string) ($row['period_end'] ?? '');
            if ($pStart !== '' && ($years[$fy]['start_date'] === '' || $pStart < $years[$fy]['start_date'])) {
                $years[$fy]['start_date'] = $pStart;
            }
            if ($pEnd !== '' && ($years[$fy]['end_date'] === '' || $pEnd > $years[$fy]['end_date'])) {
                $years[$fy]['end_date'] = $pEnd;
            }
            if ($status === 'closed') {
                $years[$fy]['closed_count']++;
            } elseif ($status === 'locked') {
                $years[$fy]['locked_count']++;
            } else {
                $years[$fy]['open_count']++;
            }
        }

        foreach ($years as $fy => $info) {
            if ($info['open_count'] <= 0 && ($info['closed_count'] > 0 || $info['locked_count'] > 0)) {
                $years[$fy]['status'] = $info['locked_count'] > 0 ? 'locked' : 'closed';
            }
        }

        $range = $this->reportService->getPeriodRange($companyId);
        $activeFy = null;
        if ($this->db->tableExists('finance_active_financial_years')) {
            $activeRow = $this->db->table('finance_active_financial_years')
                ->where('company_id', $companyId)
                ->where('is_active', 1)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if ($activeRow) {
                $activeFy = (string) ($activeRow['fiscal_year'] ?? '');
            }
        }

        $yearRows = array_values($years);
        foreach ($yearRows as $idx => $info) {
            $yearRows[$idx]['is_active'] = ($activeFy !== null && $activeFy === (string) ($info['fiscal_year'] ?? ''));
        }

        return array(
            'rows' => $yearRows,
            'active_fiscal_year' => $activeFy,
            'active_range' => $range,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function createFinancialYear($companyId, array $payload, $userId = 0)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $this->ensureFiscalPeriodsTable();

        $startDate = trim((string) ($payload['start_date'] ?? ($payload['period_start'] ?? '')));
        $endDate = trim((string) ($payload['end_date'] ?? ($payload['period_end'] ?? '')));
        $fiscalYear = trim((string) ($payload['fiscal_year'] ?? ''));

        if ($startDate === '' || $endDate === '') {
            throw new RuntimeException('start_date and end_date are required.');
        }
        if (strtotime($startDate) === false || strtotime($endDate) === false) {
            throw new RuntimeException('Invalid financial year dates.');
        }
        if (strtotime($endDate) <= strtotime($startDate)) {
            throw new RuntimeException('end_date must be after start_date.');
        }

        if ($fiscalYear === '') {
            $startYear = (int) date('Y', strtotime($startDate));
            $endYear = (int) date('Y', strtotime($endDate));
            $fiscalYear = $startYear === $endYear
                ? (string) $startYear
                : ($startYear . '-' . $endYear);
        }

        $existingYear = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->countAllResults();
        if ($existingYear > 0) {
            throw new RuntimeException('Financial year ' . $fiscalYear . ' already exists for this company.');
        }

        // Prevent overlapping date ranges with any period of any FY for the same company.
        $overlap = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->groupStart()
                ->where('period_start <=', $endDate)
                ->where('period_end >=', $startDate)
            ->groupEnd()
            ->countAllResults();

        if ($overlap > 0) {
            throw new RuntimeException('Overlapping financial years/periods already exist for this company.');
        }

        $cursor = strtotime(date('Y-m-01', strtotime($startDate)));
        $endTs = strtotime($endDate);
        $now = date('Y-m-d H:i:s');
        $created = 0;

        while ($cursor !== false && $cursor <= $endTs) {
            $periodStart = date('Y-m-01', $cursor);
            $periodEnd = date('Y-m-t', $cursor);
            if (strtotime($periodEnd) > $endTs) {
                $periodEnd = $endDate;
            }
            if (strtotime($periodStart) < strtotime($startDate)) {
                $periodStart = $startDate;
            }

            $periodKey = date('Y-m', $cursor);
            $exists = $this->db->table('finance_fiscal_periods')
                ->where('company_id', $companyId)
                ->where('period_key', $periodKey)
                ->countAllResults();

            if ($exists <= 0) {
                $insert = array(
                    'company_id' => $companyId,
                    'fiscal_year' => $fiscalYear,
                    'period_key' => $periodKey,
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'status' => 'open',
                    'created_at' => $now,
                    'updated_at' => $now,
                );
                if ($userId > 0 && $this->db->fieldExists('created_by', 'finance_fiscal_periods')) {
                    $insert['created_by'] = $userId;
                }
                if ($userId > 0 && $this->db->fieldExists('updated_by', 'finance_fiscal_periods')) {
                    $insert['updated_by'] = $userId;
                }
                if (!$this->db->table('finance_fiscal_periods')->insert($insert)) {
                    $err = $this->db->error();
                    $msg = is_array($err) && !empty($err['message']) ? $err['message'] : 'insert failed';
                    throw new RuntimeException('Unable to create fiscal period ' . $periodKey . ': ' . $msg);
                }
                $created++;
            }

            $cursor = strtotime('+1 month', $cursor);
        }

        return array(
            'fiscal_year' => $fiscalYear,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'periods_created' => $created,
            'status' => 'open',
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function setFinancialYearStatus($companyId, $fiscalYear, $status, $userId = 0)
    {
        $companyId = (int) $companyId;
        $fiscalYear = urldecode(trim((string) $fiscalYear));
        $status = strtolower(trim((string) $status));
        $userId = (int) $userId;
        if (!in_array($status, array('open', 'closed', 'locked'), true)) {
            throw new RuntimeException('status must be open, closed, or locked.');
        }
        if ($fiscalYear === '') {
            throw new RuntimeException('fiscal_year is required.');
        }

        $this->ensureFiscalPeriodsTable();
        $rows = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            throw new RuntimeException('Financial year not found.');
        }

        $now = date('Y-m-d H:i:s');
        $update = array(
            'status' => $status,
            'updated_at' => $now,
        );
        if ($this->db->fieldExists('closed_by', 'finance_fiscal_periods')) {
            $update['closed_by'] = in_array($status, array('closed', 'locked'), true)
                ? ($userId > 0 ? $userId : null)
                : null;
        }
        if ($this->db->fieldExists('closed_at', 'finance_fiscal_periods')) {
            $update['closed_at'] = in_array($status, array('closed', 'locked'), true) ? $now : null;
        }
        if ($this->db->fieldExists('updated_by', 'finance_fiscal_periods') && $userId > 0) {
            $update['updated_by'] = $userId;
        }

        $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->update($update);

        $updated = count($rows);
        $startDate = null;
        $endDate = null;
        foreach ($rows as $row) {
            $pStart = (string) ($row['period_start'] ?? '');
            $pEnd = (string) ($row['period_end'] ?? '');
            if ($pStart !== '' && ($startDate === null || $pStart < $startDate)) {
                $startDate = $pStart;
            }
            if ($pEnd !== '' && ($endDate === null || $pEnd > $endDate)) {
                $endDate = $pEnd;
            }
        }

        return array(
            'fiscal_year' => $fiscalYear,
            'status' => $status,
            'start_date' => $startDate,
            'end_date' => $endDate,
            'periods_updated' => $updated,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    /**
     * Year-end close: optional P&L closing journal → lock/close all periods in FY.
     * Does not delete history; creates an auditable closing voucher when requested.
     */
    public function yearEndClose($companyId, $fiscalYear, array $options = array(), $userId = 0)
    {
        $companyId = (int) $companyId;
        $fiscalYear = urldecode(trim((string) $fiscalYear));
        $userId = (int) $userId;
        if ($fiscalYear === '') {
            throw new RuntimeException('fiscal_year is required.');
        }

        $this->ensureFiscalPeriodsTable();
        $periods = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->orderBy('period_start', 'ASC')
            ->get()
            ->getResultArray();
        if (empty($periods)) {
            throw new RuntimeException('Financial year not found.');
        }

        $endDate = null;
        foreach ($periods as $p) {
            $pEnd = (string) ($p['period_end'] ?? '');
            if ($pEnd !== '' && ($endDate === null || $pEnd > $endDate)) {
                $endDate = $pEnd;
            }
        }
        if ($endDate === null) {
            $endDate = date('Y-m-d');
        }

        $createClosing = !isset($options['create_closing_voucher']) || !empty($options['create_closing_voucher']);
        $closingVoucher = null;
        if ($createClosing) {
            $closingVoucher = $this->createYearEndClosingVoucher($companyId, $fiscalYear, $endDate, $userId);
        }

        $lockStatus = !empty($options['lock']) ? 'locked' : 'closed';
        $statusResult = $this->setFinancialYearStatus($companyId, $fiscalYear, $lockStatus, $userId);

        return array(
            'fiscal_year' => $fiscalYear,
            'status' => $lockStatus,
            'year_end_date' => $endDate,
            'closing_voucher' => $closingVoucher,
            'periods' => $statusResult,
            'source_type' => 'manual',
            'source_module' => 'finance',
            'message' => 'Financial year ' . $fiscalYear . ' closed (' . $lockStatus . ').',
        );
    }

    /**
     * Carry forward balance-sheet opening balances into the next financial year.
     * Updates ledger opening_balance and optionally creates a posted opening voucher.
     */
    public function carryForwardBalances($companyId, $fromFiscalYear, $toFiscalYear = '', array $options = array(), $userId = 0)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $fromFiscalYear = urldecode(trim((string) $fromFiscalYear));
        $toFiscalYear = urldecode(trim((string) $toFiscalYear));
        if ($fromFiscalYear === '') {
            throw new RuntimeException('from_fiscal_year is required.');
        }

        $this->ensureFiscalPeriodsTable();
        $fromPeriods = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('fiscal_year', $fromFiscalYear)
            ->orderBy('period_end', 'ASC')
            ->get()
            ->getResultArray();
        if (empty($fromPeriods)) {
            throw new RuntimeException('Source financial year not found.');
        }

        $fromEnd = null;
        $fromStart = null;
        foreach ($fromPeriods as $p) {
            $ps = (string) ($p['period_start'] ?? '');
            $pe = (string) ($p['period_end'] ?? '');
            if ($ps !== '' && ($fromStart === null || $ps < $fromStart)) {
                $fromStart = $ps;
            }
            if ($pe !== '' && ($fromEnd === null || $pe > $fromEnd)) {
                $fromEnd = $pe;
            }
        }

        if ($toFiscalYear === '') {
            $nextStart = date('Y-m-d', strtotime($fromEnd . ' +1 day'));
            $nextEnd = date('Y-m-d', strtotime($nextStart . ' +1 year -1 day'));
            $created = $this->createFinancialYear($companyId, array(
                'start_date' => $nextStart,
                'end_date' => $nextEnd,
            ), $userId);
            $toFiscalYear = (string) ($created['fiscal_year'] ?? '');
            $toStart = $nextStart;
        } else {
            $toPeriods = $this->db->table('finance_fiscal_periods')
                ->where('company_id', $companyId)
                ->where('fiscal_year', $toFiscalYear)
                ->orderBy('period_start', 'ASC')
                ->get()
                ->getResultArray();
            if (empty($toPeriods)) {
                throw new RuntimeException('Target financial year not found. Create it first.');
            }
            $toStart = (string) ($toPeriods[0]['period_start'] ?? date('Y-m-d'));
        }

        $accounts = $this->db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->whereIn('account_type', array('asset', 'liability', 'equity'))
            ->get()
            ->getResultArray();

        $updated = array();
        $openingLines = array();
        foreach ($accounts as $acc) {
            $ledgerId = (int) ($acc['id'] ?? 0);
            if ($ledgerId <= 0) {
                continue;
            }
            $net = $this->ledgerNetAsOf($companyId, $ledgerId, $fromEnd);
            // Store signed opening: positive = debit nature surplus for assets; liabilities/equity credit-native as positive credit stored via opening_side
            $type = strtolower((string) ($acc['account_type'] ?? ''));
            $openingValue = $net;
            $this->db->table('finance_gl_accounts')
                ->where('id', $ledgerId)
                ->where('company_id', $companyId)
                ->update($this->filterExistingColumns('finance_gl_accounts', array(
                    'opening_balance' => round($openingValue, 2),
                    'opening_side' => $openingValue >= 0
                        ? (in_array($type, array('liability', 'equity'), true) ? 'credit' : 'debit')
                        : (in_array($type, array('liability', 'equity'), true) ? 'debit' : 'credit'),
                    'updated_at' => date('Y-m-d H:i:s'),
                )));

            if (abs($net) >= 0.01) {
                $debit = 0.0;
                $credit = 0.0;
                if (in_array($type, array('liability', 'equity'), true)) {
                    if ($net >= 0) {
                        $credit = abs($net);
                    } else {
                        $debit = abs($net);
                    }
                } else {
                    if ($net >= 0) {
                        $debit = abs($net);
                    } else {
                        $credit = abs($net);
                    }
                }
                $openingLines[] = array(
                    'account_id' => $ledgerId,
                    'account_name' => (string) ($acc['account_name'] ?? ''),
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => 'Carry forward from ' . $fromFiscalYear,
                );
            }
            $updated[] = array(
                'ledger_id' => $ledgerId,
                'account_name' => (string) ($acc['account_name'] ?? ''),
                'opening_balance' => round($openingValue, 2),
            );
        }

        $openingVoucher = null;
        if (!empty($options['create_opening_voucher']) && count($openingLines) >= 2) {
            $dr = 0.0;
            $cr = 0.0;
            foreach ($openingLines as $line) {
                $dr += (float) $line['debit'];
                $cr += (float) $line['credit'];
            }
            $diff = round($dr - $cr, 2);
            if (abs($diff) >= 0.01) {
                $equity = $this->ensureRetainedEarningsLedger($companyId, $userId);
                if ($diff > 0) {
                    $openingLines[] = array(
                        'account_id' => (int) $equity['id'],
                        'account_name' => (string) $equity['account_name'],
                        'debit' => 0,
                        'credit' => abs($diff),
                        'description' => 'Carry-forward balancing',
                    );
                } else {
                    $openingLines[] = array(
                        'account_id' => (int) $equity['id'],
                        'account_name' => (string) $equity['account_name'],
                        'debit' => abs($diff),
                        'credit' => 0,
                        'description' => 'Carry-forward balancing',
                    );
                }
            }
            $openingVoucher = $this->createManualVoucher($companyId, array(
                'voucher_type' => 'opening',
                'voucher_date' => $toStart,
                'narration' => 'Opening balances carry-forward from FY ' . $fromFiscalYear . ' to ' . $toFiscalYear,
                'status' => 'draft',
                'source_type' => 'manual',
                'source_module' => 'year-end',
                'lines' => $openingLines,
            ), $userId);
            if (!empty($options['post_opening_voucher']) && !empty($openingVoucher['id'])) {
                $openingVoucher = $this->postVoucher($companyId, (int) $openingVoucher['id'], $userId);
            }
        }

        if (!empty($options['activate_target'])) {
            $ops = new FinanceStandaloneOperationsService();
            $ops->markActiveFinancialYear($companyId, $toFiscalYear, $userId);
        }

        return array(
            'from_fiscal_year' => $fromFiscalYear,
            'to_fiscal_year' => $toFiscalYear,
            'to_start_date' => $toStart,
            'ledgers_updated' => count($updated),
            'updated' => $updated,
            'opening_voucher' => $openingVoucher,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    protected function createYearEndClosingVoucher($companyId, $fiscalYear, $asOfDate, $userId = 0)
    {
        $incomeExpense = $this->db->table('finance_gl_accounts')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->whereIn('account_type', array('income', 'expense'))
            ->get()
            ->getResultArray();

        $lines = array();
        $netIncome = 0.0;
        foreach ($incomeExpense as $acc) {
            $net = $this->ledgerNetAsOf((int) $companyId, (int) $acc['id'], $asOfDate);
            if (abs($net) < 0.01) {
                continue;
            }
            $type = strtolower((string) ($acc['account_type'] ?? ''));
            // Close: reverse the net — income credit → debit to close; expense debit → credit to close
            if ($type === 'income') {
                // income net usually credit (negative in debit-credit signed storage if we use debit-credit)
                // ledgerNetAsOf returns debit - credit
                $debit = $net < 0 ? abs($net) : 0;
                $credit = $net > 0 ? abs($net) : 0;
                if ($debit <= 0 && $credit <= 0) {
                    continue;
                }
                // Prefer: Dr Income (to zero credit balance)
                if ($net < 0) {
                    $lines[] = array(
                        'account_id' => (int) $acc['id'],
                        'account_name' => (string) $acc['account_name'],
                        'debit' => abs($net),
                        'credit' => 0,
                        'description' => 'Year-end close ' . $fiscalYear,
                    );
                    $netIncome += abs($net);
                } else {
                    $lines[] = array(
                        'account_id' => (int) $acc['id'],
                        'account_name' => (string) $acc['account_name'],
                        'debit' => 0,
                        'credit' => abs($net),
                        'description' => 'Year-end close ' . $fiscalYear,
                    );
                    $netIncome -= abs($net);
                }
            } else {
                // expense: debit nature → credit to close
                if ($net > 0) {
                    $lines[] = array(
                        'account_id' => (int) $acc['id'],
                        'account_name' => (string) $acc['account_name'],
                        'debit' => 0,
                        'credit' => abs($net),
                        'description' => 'Year-end close ' . $fiscalYear,
                    );
                    $netIncome -= abs($net);
                } else {
                    $lines[] = array(
                        'account_id' => (int) $acc['id'],
                        'account_name' => (string) $acc['account_name'],
                        'debit' => abs($net),
                        'credit' => 0,
                        'description' => 'Year-end close ' . $fiscalYear,
                    );
                    $netIncome += abs($net);
                }
            }
        }

        if (count($lines) < 1) {
            return array('skipped' => true, 'message' => 'No income/expense balances to close.');
        }

        $equity = $this->ensureRetainedEarningsLedger($companyId, $userId);
        if ($netIncome >= 0.01) {
            $lines[] = array(
                'account_id' => (int) $equity['id'],
                'account_name' => (string) $equity['account_name'],
                'debit' => 0,
                'credit' => round($netIncome, 2),
                'description' => 'Transfer to retained earnings',
            );
        } elseif ($netIncome <= -0.01) {
            $lines[] = array(
                'account_id' => (int) $equity['id'],
                'account_name' => (string) $equity['account_name'],
                'debit' => round(abs($netIncome), 2),
                'credit' => 0,
                'description' => 'Transfer net loss to retained earnings',
            );
        }

        if (count($lines) < 2) {
            return array('skipped' => true, 'message' => 'Closing lines incomplete.');
        }

        $voucher = $this->createManualVoucher($companyId, array(
            'voucher_type' => 'journal',
            'voucher_date' => $asOfDate,
            'narration' => 'Year-end closing for FY ' . $fiscalYear,
            'status' => 'draft',
            'source_type' => 'manual',
            'source_module' => 'year-end',
            'lines' => $lines,
        ), $userId);

        if (!empty($voucher['id'])) {
            try {
                $voucher = $this->postVoucher($companyId, (int) $voucher['id'], $userId);
            } catch (\Throwable $e) {
                // Leave draft if post fails; year still closes periods.
                $voucher['post_error'] = $e->getMessage();
            }
        }

        return $voucher;
    }

    protected function ledgerNetAsOf($companyId, $ledgerId, $asOfDate)
    {
        if (!$this->db->tableExists('finance_gl_ledger_entries')) {
            $acc = $this->db->table('finance_gl_accounts')->where('id', (int) $ledgerId)->get()->getRowArray();
            return round((float) ($acc['opening_balance'] ?? 0), 2);
        }
        $builder = $this->db->table('finance_gl_ledger_entries')
            ->select('COALESCE(SUM(debit),0) AS dr, COALESCE(SUM(credit),0) AS cr', false)
            ->where('company_id', (int) $companyId)
            ->where('account_id', (int) $ledgerId)
            ->where('deleted_at', null);
        if ($asOfDate) {
            $builder->where('ledger_date <=', $asOfDate);
        }
        $row = $builder->get()->getRowArray();
        $opening = 0.0;
        $acc = $this->db->table('finance_gl_accounts')->where('id', (int) $ledgerId)->get()->getRowArray();
        if ($acc) {
            $opening = (float) ($acc['opening_balance'] ?? 0);
        }
        return round($opening + (float) ($row['dr'] ?? 0) - (float) ($row['cr'] ?? 0), 2);
    }

    protected function ensureRetainedEarningsLedger($companyId, $userId = 0)
    {
        $existing = $this->db->table('finance_gl_accounts')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->groupStart()
                ->where('account_name', 'Retained Earnings')
                ->orWhere('account_code', 'RE-SURPLUS')
                ->orLike('account_name', 'Reserves and Surplus')
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();
        if ($existing) {
            return $existing;
        }

        $saved = $this->saveLedger((int) $companyId, array(
            'Account Name' => 'Retained Earnings',
            'account_name' => 'Retained Earnings',
            'Account Code' => 'RE-SURPLUS',
            'Parent Account' => 'Reserves and Surplus',
            'parent_account' => 'Reserves and Surplus',
            'Account Type' => 'equity',
            'account_type' => 'equity',
            'Status' => 'active',
            'opening_balance' => 0,
            'source_type' => 'manual',
            'source_module' => 'finance',
        ), (int) $userId);

        $id = (int) ($saved['row']['id'] ?? ($saved['id'] ?? 0));
        return $this->db->table('finance_gl_accounts')->where('id', $id)->get()->getRowArray();
    }

    public function getChartOfAccounts($companyId)
    {
        $companyId = (int) $companyId;
        $groupsData = $this->listLedgerGroups($companyId);
        $ledgersData = $this->listLedgers($companyId, array('per_page' => 500));

        return array(
            'groups' => $groupsData['rows'],
            'ledgers' => $ledgersData['rows'],
            'hierarchy' => $this->buildNestedGroupHierarchy($groupsData['rows'], $ledgersData['rows']),
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    /**
     * 6.2 Ledger groups — flat rows + nested hierarchy.
     */
    public function listLedgerGroups($companyId, array $filters = array())
    {
        $companyId = (int) $companyId;
        $this->glModel->getPageData($companyId, array('tab' => 'groups')); // triggers seed

        $groupsPayload = $this->glModel->getPageData($companyId, array_merge($filters, array(
            'tab' => 'groups',
            'per_page' => 500,
            'page' => 1,
        )));
        $chartPayload = $this->glModel->getPageData($companyId, array(
            'tab' => 'chart',
            'per_page' => 500,
            'page' => 1,
        ));

        $groups = isset($groupsPayload['rows']) && is_array($groupsPayload['rows']) ? $groupsPayload['rows'] : array();
        $accounts = array();
        if (isset($chartPayload['rows']) && is_array($chartPayload['rows'])) {
            $accounts = $chartPayload['rows'];
        }

        $normalized = array();
        foreach ($groups as $group) {
            $accountType = strtolower((string) ($group['account_type'] ?? ($group['Account Type'] ?? '')));
            $statement = strtolower((string) ($group['statement_type'] ?? ''));
            if ($statement === '') {
                $statement = in_array($accountType, array('income', 'expense'), true) ? 'profit_and_loss' : 'balance_sheet';
            }
            $normalized[] = array(
                'id' => (int) ($group['id'] ?? ($group['ID'] ?? 0)),
                'group_code' => (string) ($group['group_code'] ?? ($group['Group Code'] ?? ($group['Code'] ?? ''))),
                'group_name' => (string) ($group['group_name'] ?? ($group['Group Name'] ?? ($group['name'] ?? ''))),
                'account_type' => $accountType,
                'account_nature' => $accountType,
                'statement_type' => $statement,
                'parent_group' => (string) ($group['parent_group'] ?? ($group['Parent Group'] ?? '')),
                'description' => (string) ($group['description'] ?? ($group['Description'] ?? '')),
                'status' => strtolower((string) ($group['status'] ?? ($group['Status'] ?? 'active'))),
                'is_system' => (int) ($group['is_system'] ?? 0),
                'sort_order' => (int) ($group['sort_order'] ?? 0),
            );
        }

        $hierarchy = $this->buildNestedGroupHierarchy($normalized, $accounts);

        return array(
            'rows' => $normalized,
            'ledgers' => $accounts,
            'hierarchy' => $hierarchy,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    protected function buildNestedGroupHierarchy(array $groups, array $accounts)
    {
        $byName = array();
        foreach ($groups as $group) {
            $name = trim((string) ($group['group_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $byName[strtolower($name)] = array_merge($group, array(
                'type' => 'group',
                'children' => array(),
            ));
        }

        $childNames = array();
        foreach ($byName as $key => $node) {
            $parent = trim((string) ($node['parent_group'] ?? ''));
            $parentKey = strtolower($parent);
            if ($parent !== '' && isset($byName[$parentKey]) && $parentKey !== $key) {
                $childNames[$key] = true;
            }
        }

        $attachChildren = null;
        $attachChildren = function ($node) use (&$attachChildren, &$byName, $accounts) {
            $nameKey = strtolower((string) ($node['group_name'] ?? ''));
            $children = array();
            foreach ($byName as $key => $candidate) {
                $parentKey = strtolower(trim((string) ($candidate['parent_group'] ?? '')));
                if ($parentKey === $nameKey && $key !== $nameKey) {
                    $children[] = $attachChildren($candidate);
                }
            }
            foreach ($accounts as $account) {
                $groupKey = strtolower(trim((string) ($account['group_name'] ?? ($account['parent_account'] ?? ''))));
                if ($groupKey === $nameKey) {
                    $children[] = array(
                        'type' => 'ledger',
                        'id' => (int) ($account['id'] ?? 0),
                        'code' => (string) ($account['account_code'] ?? ($account['code'] ?? '')),
                        'name' => (string) ($account['account_name'] ?? ($account['name'] ?? '')),
                        'account_type' => (string) ($account['account_type'] ?? ''),
                        'group_name' => (string) ($account['group_name'] ?? ($account['parent_account'] ?? '')),
                        'opening_balance' => (float) ($account['opening_balance'] ?? 0),
                        'status' => (string) ($account['status'] ?? 'active'),
                        'current_balance' => isset($account['current_balance']) ? (float) $account['current_balance'] : null,
                    );
                }
            }
            $node['children'] = $children;
            return $node;
        };

        $roots = array();
        foreach ($byName as $key => $node) {
            if (!isset($childNames[$key])) {
                $roots[] = $attachChildren($node);
            }
        }

        foreach ($accounts as $account) {
            $groupKey = strtolower(trim((string) ($account['group_name'] ?? ($account['parent_account'] ?? ''))));
            if ($groupKey === '' || !isset($byName[$groupKey])) {
                $roots[] = array(
                    'type' => 'ledger',
                    'id' => (int) ($account['id'] ?? 0),
                    'code' => (string) ($account['account_code'] ?? ($account['code'] ?? '')),
                    'name' => (string) ($account['account_name'] ?? ($account['name'] ?? '')),
                    'account_type' => (string) ($account['account_type'] ?? ''),
                    'group_name' => (string) ($account['group_name'] ?? ''),
                    'opening_balance' => (float) ($account['opening_balance'] ?? 0),
                    'status' => (string) ($account['status'] ?? 'active'),
                    'current_balance' => isset($account['current_balance']) ? (float) $account['current_balance'] : null,
                );
            }
        }

        return $roots;
    }

    public function saveLedgerGroup($companyId, array $payload, $userId = 0)
    {
        $result = $this->glModel->saveRecord((int) $companyId, (int) $userId, 'groups', $payload);
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to save ledger group.'));
        }
        $result['source_type'] = 'manual';
        $result['source_module'] = 'finance';
        return $result;
    }

    public function deleteLedgerGroup($companyId, $groupId, $userId = 0)
    {
        $result = $this->glModel->deleteRecord((int) $companyId, (int) $userId, 'groups', (int) $groupId);
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to delete ledger group.'));
        }
        return $result;
    }

    public function saveLedger($companyId, array $payload, $userId = 0)
    {
        $result = $this->glModel->saveRecord((int) $companyId, (int) $userId, 'chart', $payload);
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to save ledger.'));
        }
        $result['source_type'] = 'manual';
        $result['source_module'] = 'finance';
        return $result;
    }

    public function deleteLedger($companyId, $ledgerId, $userId = 0)
    {
        $result = $this->glModel->deleteRecord((int) $companyId, (int) $userId, 'chart', (int) $ledgerId);
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Unable to delete ledger.'));
        }
        return $result;
    }

    /**
     * 6.3 Ledgers list with balances and filters (API-side, not view-side).
     */
    public function listLedgers($companyId, array $filters = array())
    {
        $companyId = (int) $companyId;
        $filters = array_merge($filters, array(
            'tab' => 'chart',
            'per_page' => max(1, min(500, (int) ($filters['per_page'] ?? 200))),
            'page' => max(1, (int) ($filters['page'] ?? 1)),
        ));
        $page = $this->glModel->getPageData($companyId, $filters);
        $rows = isset($page['rows']) && is_array($page['rows']) ? $page['rows'] : array();

        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $group = trim((string) ($filters['group'] ?? ($filters['group_name'] ?? ($filters['parent_account'] ?? ''))));
        $role = strtolower(trim((string) ($filters['ledger_role'] ?? ($filters['role'] ?? ''))));
        $accountType = strtolower(trim((string) ($filters['account_type'] ?? '')));

        $enriched = array();
        foreach ($rows as $row) {
            $ledger = $this->normalizeLedgerRow($row);
            if ($search !== '') {
                $hay = strtolower($ledger['account_code'] . ' ' . $ledger['account_name'] . ' ' . $ledger['group_name']);
                if (strpos($hay, $search) === false) {
                    continue;
                }
            }
            if ($status !== '' && $status !== 'all' && $ledger['status'] !== $status) {
                continue;
            }
            if ($group !== '' && strcasecmp($ledger['group_name'], $group) !== 0) {
                continue;
            }
            if ($role !== '' && $ledger['ledger_role'] !== $role) {
                continue;
            }
            if ($accountType !== '' && $ledger['account_type'] !== $accountType) {
                continue;
            }

            $stats = $this->computeLedgerStats($companyId, (int) $ledger['id'], (string) $ledger['account_code'], (float) $ledger['opening_balance']);
            $ledger['current_balance'] = $stats['current_balance'];
            $ledger['transaction_count'] = $stats['transaction_count'];
            $ledger['period_debit'] = $stats['period_debit'];
            $ledger['period_credit'] = $stats['period_credit'];
            $enriched[] = $ledger;
        }

        return array(
            'rows' => $enriched,
            'pagination' => isset($page['pagination']) ? $page['pagination'] : array(),
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function getLedgerDetail($companyId, $ledgerId)
    {
        $companyId = (int) $companyId;
        $ledgerId = (int) $ledgerId;
        $list = $this->listLedgers($companyId, array('per_page' => 500));
        foreach ($list['rows'] as $row) {
            if ((int) ($row['id'] ?? 0) === $ledgerId) {
                return array(
                    'ledger' => $row,
                    'source_type' => 'manual',
                    'source_module' => 'finance',
                );
            }
        }
        throw new RuntimeException('Ledger not found.');
    }

    public function getLedgerTransactions($companyId, $ledgerId, array $filters = array())
    {
        $companyId = (int) $companyId;
        $ledgerId = (int) $ledgerId;
        $detail = $this->getLedgerDetail($companyId, $ledgerId);
        $ledger = $detail['ledger'];
        $code = (string) ($ledger['account_code'] ?? '');

        $from = trim((string) ($filters['from_date'] ?? ($filters['date_from'] ?? '')));
        $to = trim((string) ($filters['to_date'] ?? ($filters['date_to'] ?? '')));
        $limit = max(1, min(2000, (int) ($filters['per_page'] ?? ($filters['limit'] ?? 200))));

        $rows = array();
        if ($this->db->tableExists('finance_gl_ledger_entries')) {
            $b = $this->db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->groupStart()
                    ->where('account_id', $ledgerId)
                    ->orWhere('account_code', $code)
                ->groupEnd()
                ->orderBy('ledger_date', 'ASC')
                ->orderBy('id', 'ASC')
                ->limit($limit);
            if ($from !== '') {
                $b->where('ledger_date >=', $from);
            }
            if ($to !== '') {
                $b->where('ledger_date <=', $to);
            }
            $rows = $b->get()->getResultArray();
        }

        return array(
            'ledger' => $ledger,
            'rows' => $rows,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    protected function normalizeLedgerRow(array $row)
    {
        $opening = (float) ($row['opening_balance'] ?? ($row['Opening Balance'] ?? 0));
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'account_code' => (string) ($row['account_code'] ?? ($row['Account Code'] ?? '')),
            'account_name' => (string) ($row['account_name'] ?? ($row['Account Name'] ?? '')),
            'account_type' => strtolower((string) ($row['account_type'] ?? ($row['Account Type'] ?? ''))),
            'group_name' => (string) ($row['group_name'] ?? ($row['parent_account'] ?? ($row['Parent Account'] ?? ''))),
            'parent_account' => (string) ($row['parent_account'] ?? ($row['Parent Account'] ?? ($row['group_name'] ?? ''))),
            'opening_balance' => $opening,
            'opening_debit' => (float) ($row['opening_debit'] ?? ($opening > 0 ? $opening : 0)),
            'opening_credit' => (float) ($row['opening_credit'] ?? ($opening < 0 ? abs($opening) : 0)),
            'opening_side' => (string) ($row['opening_side'] ?? ''),
            'ledger_role' => strtolower((string) ($row['ledger_role'] ?? 'general')),
            'posting_allowed' => (int) ($row['posting_allowed'] ?? 1),
            'cost_centre' => (string) ($row['cost_centre'] ?? ''),
            'bank_name' => (string) ($row['bank_name'] ?? ''),
            'account_number' => (string) ($row['account_number'] ?? ''),
            'account_number_masked' => (string) ($row['account_number_masked'] ?? ''),
            'ifsc_code' => (string) ($row['ifsc_code'] ?? ''),
            'bank_branch' => (string) ($row['bank_branch'] ?? ''),
            'branch_id' => isset($row['branch_id']) ? (int) $row['branch_id'] : (isset($row['_branch_id']) ? (int) $row['_branch_id'] : null),
            'status' => strtolower((string) ($row['status'] ?? ($row['Status'] ?? 'active'))),
        );
    }

    protected function computeLedgerStats($companyId, $accountId, $accountCode, $openingBalance)
    {
        $debit = 0.0;
        $credit = 0.0;
        $count = 0;
        if ($this->db->tableExists('finance_gl_ledger_entries')) {
            $sql = "SELECT
                COALESCE(SUM(debit),0) AS period_debit,
                COALESCE(SUM(credit),0) AS period_credit,
                COUNT(*) AS txn_count
                FROM finance_gl_ledger_entries
                WHERE company_id = ?
                AND (account_id = ? OR account_code = ?)";
            $row = $this->db->query($sql, array((int) $companyId, (int) $accountId, (string) $accountCode))->getRowArray();
            $debit = (float) ($row['period_debit'] ?? 0);
            $credit = (float) ($row['period_credit'] ?? 0);
            $count = (int) ($row['txn_count'] ?? 0);
        }

        return array(
            'period_debit' => round($debit, 2),
            'period_credit' => round($credit, 2),
            'transaction_count' => $count,
            'current_balance' => round(((float) $openingBalance) + $debit - $credit, 2),
        );
    }

    public function createManualVoucher($companyId, array $payload, $userId = 0)
    {
        $payload['company_id'] = (int) $companyId;
        $payload['source_type'] = isset($payload['source_type']) && trim((string) $payload['source_type']) !== ''
            ? trim((string) $payload['source_type'])
            : 'manual';
        $payload['source_module'] = isset($payload['source_module']) && trim((string) $payload['source_module']) !== ''
            ? trim((string) $payload['source_module'])
            : 'finance';
        $payload['created_by'] = (int) $userId;
        $payload['updated_by'] = (int) $userId;

        if (!isset($payload['status']) || trim((string) $payload['status']) === '') {
            $payload['status'] = 'draft';
        }

        $voucherDate = trim((string) ($payload['voucher_date'] ?? ($payload['date'] ?? '')));
        if ($voucherDate !== '') {
            // Period closed/locked + closed FY (even without a period row) + active FY window.
            $this->periodService->assertDatePostable((int) $companyId, $voucherDate, 'create');
            $this->assertDateInActiveFinancialYear((int) $companyId, $voucherDate, 'create');
        }

        return $this->vouchersModel->saveVoucher($payload);
    }

    /**
     * When an active FY is marked, voucher dates must fall within that FY's periods.
     * If no active FY is set, this is a no-op (period open/closed checks still apply).
     */
    public function assertDateInActiveFinancialYear($companyId, $date, $action = 'post')
    {
        $companyId = (int) $companyId;
        $date = substr(trim((string) $date), 0, 10);
        if ($date === '' || strtotime($date) === false) {
            return;
        }
        if (!$this->db->tableExists('finance_active_financial_years')) {
            return;
        }

        $active = $this->db->table('finance_active_financial_years')
            ->where('company_id', $companyId)
            ->where('is_active', 1)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        if (!$active) {
            return;
        }

        $fiscalYear = trim((string) ($active['fiscal_year'] ?? ''));
        if ($fiscalYear === '' || !$this->db->tableExists('finance_fiscal_periods')) {
            return;
        }

        $inYear = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('fiscal_year', $fiscalYear)
            ->where('period_start <=', $date)
            ->where('period_end >=', $date)
            ->countAllResults();

        if ($inYear <= 0) {
            throw new RuntimeException(
                'Voucher date ' . $date . ' is outside active financial year ' . $fiscalYear
                . '. Mark another year active or use a date within the active year before you ' . $action . '.'
            );
        }
    }

    public function validateVoucher($companyId, $voucherId)
    {
        $companyId = (int) $companyId;
        $voucherId = (int) $voucherId;
        $detail = $this->vouchersModel->getVoucherWithLines($companyId, $voucherId);
        if (empty($detail) || empty($detail['id'])) {
            throw new RuntimeException('Voucher not found.');
        }

        $voucher = $detail;
        $lines = isset($detail['lines']) && is_array($detail['lines']) ? $detail['lines'] : array();
        $errors = array();
        $type = strtolower((string) ($voucher['voucher_type'] ?? ''));

        $totalDebit = 0.0;
        $totalCredit = 0.0;
        $validLines = 0;
        $hasBankCash = false;
        foreach ($lines as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);
            if ($debit < 0 || $credit < 0) {
                $errors['line_amount'] = 'Line amounts cannot be negative.';
            }
            if ($debit <= 0 && $credit <= 0) {
                continue;
            }
            if ($debit > 0 && $credit > 0) {
                $errors['line_sides'] = 'A line cannot have both debit and credit.';
            }
            $validLines++;
            $totalDebit += $debit;
            $totalCredit += $credit;
            if (empty($line['account_id']) && empty($line['account_code']) && empty($line['account_name'])) {
                $errors['lines'] = 'Each line must have a ledger account.';
            }

            $accountId = (int) ($line['account_id'] ?? 0);
            if ($accountId > 0 && $this->db->tableExists('finance_gl_accounts')) {
                $acc = $this->db->table('finance_gl_accounts')->where('id', $accountId)->get()->getRowArray();
                if (empty($acc) || (isset($acc['deleted_at']) && $acc['deleted_at'])) {
                    $errors['ledger'] = 'One or more selected ledgers were not found.';
                } elseif (isset($acc['status']) && strtolower((string) $acc['status']) !== 'active') {
                    $errors['ledger'] = 'Selected ledgers must be active.';
                } elseif (isset($acc['posting_allowed']) && (int) $acc['posting_allowed'] === 0) {
                    $errors['ledger'] = 'Selected ledgers must allow posting.';
                }
                $role = strtolower((string) ($acc['ledger_role'] ?? ''));
                if (in_array($role, array('bank', 'cash'), true)) {
                    $hasBankCash = true;
                }
            }
        }

        if ($validLines < 2) {
            $errors['lines'] = 'At least two valid accounting lines are required.';
        }
        if (abs($totalDebit - $totalCredit) > 0.01) {
            $errors['totals'] = 'Total debit must equal total credit.';
        }

        $partyTypes = array('purchase', 'sales', 'debit_note', 'credit_note');
        if (in_array($type, $partyTypes, true)) {
            $partyName = trim((string) ($voucher['party_name'] ?? ''));
            $partyId = (int) ($voucher['party_id'] ?? 0);
            if ($partyName === '' && $partyId <= 0) {
                $errors['party'] = 'Party is required for ' . str_replace('_', ' ', $type) . ' vouchers.';
            }
        }

        if (in_array($type, array('payment', 'receipt', 'contra'), true) && !$hasBankCash) {
            $mode = strtolower((string) ($voucher['payment_mode'] ?? ''));
            if (!in_array($mode, array('cash', 'bank transfer', 'upi', 'cheque', 'card', 'internal transfer'), true)) {
                $errors['bank_cash'] = 'Select a bank/cash ledger (or a valid payment mode) for ' . $type . ' vouchers.';
            }
        }

        $voucherDate = (string) ($voucher['voucher_date'] ?? '');
        if ($voucherDate !== '') {
            try {
                $this->periodService->assertDatePostable($companyId, $voucherDate, 'validate');
            } catch (\Throwable $e) {
                $errors['voucher_date'] = $e->getMessage();
            }
            try {
                $this->assertDateInActiveFinancialYear($companyId, $voucherDate, 'validate');
            } catch (\Throwable $e) {
                $errors['active_fiscal_year'] = $e->getMessage();
            }
        }

        $referenceNo = trim((string) ($voucher['reference_no'] ?? ''));
        if ($referenceNo !== '') {
            $dup = $this->db->table('finance_vouchers')
                ->where('company_id', $companyId)
                ->where('reference_no', $referenceNo)
                ->where('voucher_type', $type)
                ->where('id !=', $voucherId)
                ->whereIn('status', array('draft', 'approved', 'posted'))
                ->countAllResults();
            if ($dup > 0) {
                $errors['duplicate'] = 'Duplicate reference number already used for this voucher type.';
            }
        }

        if ($this->db->tableExists('finance_voucher_tax_lines')) {
            $taxRows = $this->db->table('finance_voucher_tax_lines')
                ->where('voucher_id', $voucherId)
                ->get()
                ->getResultArray();
            foreach ($taxRows as $tax) {
                $rate = (float) ($tax['tax_rate'] ?? 0);
                $taxable = (float) ($tax['taxable_amount'] ?? 0);
                $amount = (float) ($tax['tax_amount'] ?? 0);
                if ($taxable < 0 || $amount < 0 || $rate < 0) {
                    $errors['tax'] = 'Tax lines cannot have negative values.';
                    break;
                }
                if ($rate > 0 && $taxable > 0) {
                    $expected = round(($taxable * $rate) / 100, 2);
                    if (abs($expected - $amount) > 0.05) {
                        $errors['tax'] = 'Tax line amounts do not match taxable amount × rate (recalculated in API).';
                        break;
                    }
                }
            }
        }

        return array(
            'valid' => empty($errors),
            'voucher_id' => $voucherId,
            'voucher_no' => (string) ($voucher['voucher_no'] ?? ''),
            'voucher_type' => $type,
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'line_count' => $validLines,
            'errors' => $errors,
            'source_type' => (string) ($voucher['source_type'] ?? 'manual'),
            'source_module' => (string) ($voucher['source_module'] ?? 'finance'),
        );
    }

    public function approveVoucher($companyId, $voucherId, $userId = 0, $note = '')
    {
        $companyId = (int) $companyId;
        $voucherId = (int) $voucherId;
        $userId = (int) $userId;
        $detail = $this->vouchersModel->getVoucherWithLines($companyId, $voucherId);
        if (empty($detail) || empty($detail['id'])) {
            throw new RuntimeException('Voucher not found.');
        }

        $voucher = $detail;
        $status = strtolower((string) ($voucher['status'] ?? 'draft'));
        if ($status === 'posted') {
            throw new RuntimeException('Posted voucher cannot be approved again.');
        }
        if ($status === 'cancelled') {
            throw new RuntimeException('Cancelled voucher cannot be approved.');
        }

        $validation = $this->validateVoucher($companyId, $voucherId);
        if (empty($validation['valid'])) {
            $msg = 'Voucher validation failed.';
            if (!empty($validation['errors']) && is_array($validation['errors'])) {
                $msg .= ' ' . implode(' ', array_values($validation['errors']));
            }
            throw new RuntimeException($msg);
        }

        $control = new FinancePostingControlService($this->db);
        $control->assertCanApprove($companyId, $voucher, $userId);

        $update = array(
            'status' => 'approved',
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
            'decision_note' => trim((string) $note),
        );

        if ($this->db->fieldExists('approved_by', 'finance_vouchers')) {
            $update['approved_by'] = $userId > 0 ? $userId : null;
        }
        if ($this->db->fieldExists('approved_at', 'finance_vouchers')) {
            $update['approved_at'] = date('Y-m-d H:i:s');
        }

        $this->db->table('finance_vouchers')
            ->where('company_id', $companyId)
            ->where('id', $voucherId)
            ->update($this->filterExistingColumns('finance_vouchers', $update));

        return $this->vouchersModel->getVoucherWithLines($companyId, $voucherId);
    }

    public function postVoucher($companyId, $voucherId, $userId = 0)
    {
        $validation = $this->validateVoucher($companyId, $voucherId);
        if (empty($validation['valid'])) {
            $msg = 'Voucher validation failed before posting.';
            if (!empty($validation['errors']) && is_array($validation['errors'])) {
                $msg .= ' ' . implode(' ', array_values($validation['errors']));
            }
            throw new RuntimeException($msg);
        }

        $engine = new AccountingEngine($this->db);
        $result = $engine->postExistingVoucher((int) $companyId, (int) $voucherId, (int) $userId, array());
        if (empty($result['success'])) {
            throw new RuntimeException((string) ($result['message'] ?? 'Posting failed.'));
        }

        $voucher = $this->vouchersModel->getVoucherWithLines((int) $companyId, (int) $voucherId);
        if (is_array($voucher)) {
            if (!empty($result['posting_summary']) && is_array($result['posting_summary'])) {
                $voucher['posting_summary'] = $result['posting_summary'];
            }
            $voucher['success'] = true;
            return $voucher;
        }

        return $result;
    }

    public function reverseVoucher($companyId, $voucherId, $userId = 0, $reason = '')
    {
        return $this->vouchersModel->reverseVoucher($companyId, $voucherId, (int) $userId, $reason);
    }

    public function cancelVoucher($companyId, $voucherId, $userId = 0, $reason = '')
    {
        return $this->vouchersModel->cancelDraftVoucher((int) $companyId, (int) $voucherId, (int) $userId, $reason);
    }

    public function getPostingSummary($companyId, $voucherId)
    {
        $engine = new AccountingEngine($this->db);
        return $engine->getPostingSummaryForVoucher((int) $companyId, (int) $voucherId);
    }

    public function getReport($companyId, $reportKey, array $filters = array())
    {
        $companyId = (int) $companyId;
        $reportKey = strtolower(trim((string) $reportKey));
        $from = trim((string) ($filters['from_date'] ?? ($filters['date_from'] ?? '')));
        $to = trim((string) ($filters['to_date'] ?? ($filters['date_to'] ?? ($filters['as_of'] ?? ''))));
        $range = $this->reportService->getPeriodRange($companyId);
        if ($from === '') {
            $from = $range['from'];
        }
        if ($to === '') {
            $to = $range['to'];
        }

        if ($reportKey === 'trial-balance' || $reportKey === 'trial_balance') {
            return $this->reportService->buildTrialBalance($companyId, $from, $to);
        }

        $tables = $this->reportService->getReportTables($companyId);
        foreach ($tables as $table) {
            $type = strtolower((string) ($table['report_type'] ?? ''));
            if ($reportKey === 'profit-loss' || $reportKey === 'profit_loss' || $reportKey === 'income_statement') {
                if ($type === 'income_statement') {
                    return $table;
                }
            }
            if ($reportKey === 'balance-sheet' || $reportKey === 'balance_sheet') {
                if ($type === 'balance_sheet') {
                    return $table;
                }
            }
            if ($reportKey === 'trial-balance' || $reportKey === 'trial_balance') {
                if ($type === 'trial_balance') {
                    return $table;
                }
            }
        }

        if ($reportKey === 'general-ledger' || $reportKey === 'general_ledger') {
            return $this->buildGeneralLedgerReport($companyId, $from, $to, $filters);
        }

        throw new RuntimeException('Unsupported report: ' . $reportKey);
    }

    protected function buildGeneralLedgerReport($companyId, $from, $to, array $filters)
    {
        $builder = $this->db->table('finance_gl_ledger_entries')
            ->where('company_id', (int) $companyId)
            ->where('ledger_date >=', $from)
            ->where('ledger_date <=', $to)
            ->orderBy('ledger_date', 'ASC')
            ->orderBy('id', 'ASC');

        if (!empty($filters['account_id'])) {
            $builder->where('account_id', (int) $filters['account_id']);
        }
        if (!empty($filters['account_code'])) {
            $builder->where('account_code', (string) $filters['account_code']);
        }

        $rows = $builder->limit(5000)->get()->getResultArray();

        return array(
            'report_type' => 'general_ledger',
            'title' => 'General Ledger',
            'from_date' => $from,
            'to_date' => $to,
            'rows' => $rows,
        );
    }

    protected function ensureFiscalPeriodsTable()
    {
        if ($this->db->tableExists('finance_fiscal_periods')) {
            return;
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS `finance_fiscal_periods` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `company_id` INT NOT NULL,
            `fiscal_year` VARCHAR(20) NOT NULL,
            `period_key` VARCHAR(20) NOT NULL,
            `period_start` DATE NOT NULL,
            `period_end` DATE NOT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'open',
            `created_by` INT NULL,
            `updated_by` INT NULL,
            `created_at` DATETIME NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_fin_fiscal_period` (`company_id`, `period_key`),
            KEY `idx_fin_fiscal_year` (`company_id`, `fiscal_year`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    protected function filterExistingColumns($table, array $data)
    {
        $fields = $this->db->getFieldNames($table);
        $filtered = array();
        foreach ($data as $key => $value) {
            if (in_array($key, $fields, true)) {
                $filtered[$key] = $value;
            }
        }
        return $filtered;
    }

    // --- 6.5 Bank & Cash accounts (GL ledgers with bank/cash metadata) ---

    public function ensureBankCashAccountColumns()
    {
        if (!$this->db->tableExists('finance_gl_accounts')) {
            return;
        }
        $columns = array(
            'bank_name' => 'VARCHAR(120) NULL',
            'account_holder_name' => 'VARCHAR(180) NULL',
            'account_number' => 'VARCHAR(60) NULL',
            'ifsc_code' => 'VARCHAR(20) NULL',
            'bank_branch' => 'VARCHAR(120) NULL',
        );
        foreach ($columns as $name => $definition) {
            if ($this->db->fieldExists($name, 'finance_gl_accounts')) {
                continue;
            }
            try {
                $this->db->query('ALTER TABLE `finance_gl_accounts` ADD COLUMN `' . $name . '` ' . $definition);
            } catch (\Throwable $e) {
                log_message('error', 'finance_gl_accounts add ' . $name . ' failed: ' . $e->getMessage());
            }
        }
        try {
            if (method_exists($this->db, 'resetDataCache')) {
                $this->db->resetDataCache();
            }
        } catch (\Throwable $e) {
            // ignore
        }
    }

    public function listBankCashAccounts($companyId, array $filters = array())
    {
        $companyId = (int) $companyId;
        $this->ensureBankCashAccountColumns();

        $kind = strtolower(trim((string) ($filters['account_kind'] ?? ($filters['type'] ?? ($filters['ledger_role'] ?? '')))));
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $search = strtolower(trim((string) ($filters['search'] ?? '')));
        $branchId = (int) ($filters['branch_id'] ?? 0);

        $roles = array('bank', 'cash');
        if ($kind === 'bank' || $kind === 'cash') {
            $roles = array($kind);
        }

        $list = $this->listLedgers($companyId, array(
            'per_page' => max(1, min(500, (int) ($filters['per_page'] ?? 200))),
            'page' => max(1, (int) ($filters['page'] ?? 1)),
            'search' => $search,
            'status' => $status,
        ));

        $rows = array();
        foreach ($list['rows'] as $row) {
            $role = strtolower((string) ($row['ledger_role'] ?? 'general'));
            if (!in_array($role, $roles, true)) {
                continue;
            }
            if ($branchId > 0 && (int) ($row['branch_id'] ?? 0) !== $branchId) {
                continue;
            }
            $rows[] = $this->normalizeBankCashAccount($row);
        }

        return array(
            'rows' => $rows,
            'summary' => array(
                'total' => count($rows),
                'bank' => count(array_filter($rows, function ($r) { return ($r['account_kind'] ?? '') === 'bank'; })),
                'cash' => count(array_filter($rows, function ($r) { return ($r['account_kind'] ?? '') === 'cash'; })),
                'active' => count(array_filter($rows, function ($r) { return ($r['status'] ?? '') === 'active'; })),
            ),
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function getBankCashAccount($companyId, $id)
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $this->ensureBankCashAccountColumns();

        $row = $this->db->table('finance_gl_accounts')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if (!$row) {
            throw new RuntimeException('Bank/cash account not found.');
        }
        $role = strtolower((string) ($row['ledger_role'] ?? ''));
        if (!in_array($role, array('bank', 'cash'), true)) {
            throw new RuntimeException('Ledger is not a bank or cash account.');
        }

        $txCount = 0;
        if ($this->db->tableExists('finance_gl_ledger_entries')) {
            $txCount = (int) $this->db->table('finance_gl_ledger_entries')
                ->where('company_id', $companyId)
                ->where('account_id', $id)
                ->where('deleted_at', null)
                ->countAllResults();
        }
        $row['transaction_count'] = $txCount;
        $row['current_balance'] = round((float) ($row['opening_balance'] ?? 0), 2);

        return array(
            'account' => $this->normalizeBankCashAccount($row),
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    public function saveBankCashAccount($companyId, array $payload, $userId = 0, $id = 0)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $id = (int) ($id > 0 ? $id : ($payload['id'] ?? 0));
        $this->ensureBankCashAccountColumns();

        $kind = strtolower(trim((string) ($payload['account_kind'] ?? ($payload['ledger_role'] ?? ($payload['type'] ?? 'bank')))));
        if ($kind === 'bank account') {
            $kind = 'bank';
        }
        if ($kind === 'cash account') {
            $kind = 'cash';
        }
        if (!in_array($kind, array('bank', 'cash'), true)) {
            throw new RuntimeException('account_kind must be bank or cash.');
        }

        $accountName = trim((string) ($payload['account_name'] ?? ($payload['Account Name'] ?? '')));
        if ($accountName === '') {
            throw new RuntimeException('account_name is required.');
        }

        $bankName = trim((string) ($payload['bank_name'] ?? ''));
        $accountHolder = trim((string) ($payload['account_holder_name'] ?? ($payload['account_holder'] ?? '')));
        $accountNumber = preg_replace('/\s+/', '', (string) ($payload['account_number'] ?? ''));
        $ifsc = strtoupper(preg_replace('/\s+/', '', (string) ($payload['ifsc_code'] ?? ($payload['ifsc'] ?? ''))));
        $bankBranch = trim((string) ($payload['bank_branch'] ?? ''));
        $status = strtolower(trim((string) ($payload['status'] ?? 'active')));
        if (in_array($status, array('active', 'inactive'), true) === false) {
            // UI may send Title Case
            $status = strtolower($status) === 'inactive' ? 'inactive' : 'active';
        }
        if ($status === 'Active' || $status === 'active') {
            $status = 'active';
        }
        if ($status === 'Inactive' || $status === 'inactive') {
            $status = 'inactive';
        }

        if ($kind === 'bank') {
            if ($ifsc !== '' && !$this->isValidIfsc($ifsc)) {
                throw new RuntimeException('IFSC format is invalid.');
            }
            if ($accountNumber !== '') {
                $this->assertUniqueBankAccountNumber($companyId, $accountNumber, $id);
            }
        }

        $opening = 0.0;
        if (isset($payload['opening_balance'])) {
            $opening = round((float) $payload['opening_balance'], 2);
        } elseif (isset($payload['opening_debit']) || isset($payload['opening_credit'])) {
            $opening = round((float) ($payload['opening_debit'] ?? 0) - (float) ($payload['opening_credit'] ?? 0), 2);
        }

        $parent = $kind === 'cash' ? 'Cash Accounts' : 'Bank Accounts';
        if (!empty($payload['parent_account'])) {
            $parent = trim((string) $payload['parent_account']);
        }

        $ledgerPayload = array(
            'id' => $id > 0 ? $id : null,
            'Account Name' => $accountName,
            'account_name' => $accountName,
            'Parent Account' => $parent,
            'parent_account' => $parent,
            'Account Type' => 'asset',
            'account_type' => 'asset',
            'ledger_role' => $kind,
            'bank_name' => $kind === 'cash' ? ($bankName !== '' ? $bankName : 'Cash') : $bankName,
            'account_holder_name' => $accountHolder,
            'account_number' => $accountNumber,
            'ifsc_code' => $ifsc,
            'bank_branch' => $bankBranch,
            'branch_id' => (int) ($payload['branch_id'] ?? 0),
            'opening_balance' => abs($opening),
            'opening_debit' => abs($opening),
            'opening_credit' => 0,
            'posting_allowed' => 1,
            'Status' => $status,
            'status' => $status,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
        if ($id > 0 && !empty($payload['account_code'])) {
            $ledgerPayload['Account Code'] = (string) $payload['account_code'];
            $ledgerPayload['account_code'] = (string) $payload['account_code'];
        }

        $saved = $this->saveLedger($companyId, $ledgerPayload, $userId);
        $ledgerId = (int) ($saved['row']['id'] ?? ($saved['id'] ?? $id));

        // Ensure bank master metadata is persisted even if COA field cache was stale mid-request.
        if ($ledgerId > 0 && $this->db->fieldExists('account_holder_name', 'finance_gl_accounts')) {
            $this->db->table('finance_gl_accounts')
                ->where('id', $ledgerId)
                ->where('company_id', $companyId)
                ->update($this->filterExistingColumns('finance_gl_accounts', array(
                    'account_holder_name' => $accountHolder !== '' ? $accountHolder : null,
                    'bank_name' => $kind === 'cash' ? ($bankName !== '' ? $bankName : 'Cash') : ($bankName !== '' ? $bankName : null),
                    'account_number' => $accountNumber !== '' ? $accountNumber : null,
                    'ifsc_code' => $ifsc !== '' ? $ifsc : null,
                    'bank_branch' => $bankBranch !== '' ? $bankBranch : null,
                    'ledger_role' => $kind,
                    'updated_at' => date('Y-m-d H:i:s'),
                )));
        }

        $detail = $this->getBankCashAccount($companyId, $ledgerId);
        $detail['success'] = true;
        $detail['id'] = $ledgerId;
        $detail['message'] = $id > 0 ? 'Bank/cash account updated.' : 'Bank/cash account created.';
        $detail['source_type'] = 'manual';
        $detail['source_module'] = 'finance';
        return $detail;
    }

    public function deleteBankCashAccount($companyId, $id, $userId = 0)
    {
        $companyId = (int) $companyId;
        $id = (int) $id;
        $this->ensureBankCashAccountColumns();
        $detail = $this->getBankCashAccount($companyId, $id);
        $account = $detail['account'] ?? array();

        if ((int) ($account['transaction_count'] ?? 0) > 0) {
            throw new RuntimeException('Cannot delete bank/cash account with transactions. Deactivate it instead.');
        }

        // Soft-deactivate via save (safer than hard delete for used masters).
        return $this->saveBankCashAccount($companyId, array(
            'account_kind' => (string) ($account['account_kind'] ?? 'bank'),
            'account_name' => (string) ($account['account_name'] ?? ''),
            'account_code' => (string) ($account['account_code'] ?? ''),
            'bank_name' => (string) ($account['bank_name'] ?? ''),
            'account_number' => (string) ($account['account_number'] ?? ''),
            'ifsc_code' => (string) ($account['ifsc_code'] ?? ''),
            'bank_branch' => (string) ($account['bank_branch'] ?? ''),
            'branch_id' => (int) ($account['branch_id'] ?? 0),
            'opening_balance' => (float) ($account['opening_balance'] ?? 0),
            'status' => 'inactive',
        ), (int) $userId, $id);
    }

    protected function normalizeBankCashAccount(array $row)
    {
        $role = strtolower((string) ($row['ledger_role'] ?? 'bank'));
        if (!in_array($role, array('bank', 'cash'), true)) {
            $role = 'bank';
        }
        $number = (string) ($row['account_number'] ?? '');
        $masked = (string) ($row['account_number_masked'] ?? $this->maskAccountNumberPublic($number));
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'ledger_id' => (int) ($row['id'] ?? 0),
            'account_kind' => $role,
            'ledger_role' => $role,
            'account_code' => (string) ($row['account_code'] ?? ''),
            'account_name' => (string) ($row['account_name'] ?? ''),
            'bank_name' => (string) ($row['bank_name'] ?? ''),
            'account_holder_name' => (string) ($row['account_holder_name'] ?? ''),
            'account_number' => $number,
            'account_number_masked' => $masked,
            'ifsc_code' => (string) ($row['ifsc_code'] ?? ''),
            'bank_branch' => (string) ($row['bank_branch'] ?? ''),
            'branch_id' => (int) ($row['branch_id'] ?? 0),
            'opening_balance' => round((float) ($row['opening_balance'] ?? 0), 2),
            'current_balance' => isset($row['current_balance']) ? round((float) $row['current_balance'], 2) : round((float) ($row['opening_balance'] ?? 0), 2),
            'transaction_count' => (int) ($row['transaction_count'] ?? 0),
            'status' => strtolower((string) ($row['status'] ?? 'active')),
            'linked_ledger' => true,
            'source_type' => 'manual',
            'source_module' => 'finance',
        );
    }

    protected function maskAccountNumberPublic($number)
    {
        $number = preg_replace('/\s+/', '', (string) $number);
        if ($number === '') {
            return '';
        }
        $len = strlen($number);
        if ($len <= 4) {
            return str_repeat('*', $len);
        }
        return str_repeat('*', max(0, $len - 4)) . substr($number, -4);
    }

    protected function isValidIfsc($ifsc)
    {
        return (bool) preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc);
    }

    protected function assertUniqueBankAccountNumber($companyId, $accountNumber, $excludeId)
    {
        if (!$this->db->fieldExists('account_number', 'finance_gl_accounts')) {
            return;
        }
        $builder = $this->db->table('finance_gl_accounts')
            ->where('company_id', (int) $companyId)
            ->where('account_number', $accountNumber)
            ->whereIn('ledger_role', array('bank', 'cash'))
            ->where('status !=', 'inactive');
        if ($this->db->fieldExists('deleted_at', 'finance_gl_accounts')) {
            $builder->where('deleted_at', null);
        }
        if ($excludeId > 0) {
            $builder->where('id !=', (int) $excludeId);
        }
        if ((int) $builder->countAllResults() > 0) {
            throw new RuntimeException('Duplicate bank account number is not allowed for this company.');
        }
    }
}
