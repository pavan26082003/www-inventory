<?php

namespace App\Services\Finance\Accounting;

use App\Models\Finance\CompanyModel;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Money;

/**
 * The only posting engine. Manual vouchers and module documents both call this.
 * Posted rows are not edited. Corrections are reversals.
 */
class AccountingEngine
{
    /** @var FinanceStore */
    protected $store;
    /** @var CompanyModel */
    protected $companies;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
        $this->companies = new CompanyModel($this->store);
    }

    public function preview(array $context, array $input)
    {
        $prepared = $this->prepare($context, $input, false);
        return array(
            'balanced' => true,
            'total_debit' => $prepared['total_debit'],
            'total_credit' => $prepared['total_credit'],
            'lines' => $prepared['lines'],
            'base_type' => $prepared['type']['base_type'],
            'voucher_type' => $prepared['type']['name'],
        );
    }

    public function saveDraft(array $context, array $input)
    {
        $input['post'] = false;
        return $this->write($context, $input);
    }

    public function post(array $context, array $input)
    {
        $input['post'] = true;
        return $this->write($context, $input);
    }

    public function show(array $context, $voucherId)
    {
        $companyId = (int) $context['company_id'];
        $voucher = $this->findVoucher($companyId, (int) $voucherId);
        if (!$voucher) {
            throw new FinanceException('Voucher was not found.', 404);
        }
        $this->assertReadableBranch($context, (string) $voucher['branch_id']);
        $voucher['lines'] = $this->store->all(
            'SELECT vl.*, l.name AS ledger_name, l.system_code AS ledger_code
             FROM fin_voucher_lines vl
             INNER JOIN fin_ledgers l ON l.id = vl.ledger_id
             WHERE vl.voucher_id = ? ORDER BY vl.line_no ASC',
            'i',
            array((int) $voucherId)
        );
        $voucher['taxes'] = $this->store->all(
            'SELECT * FROM fin_tax_entries WHERE voucher_id = ? ORDER BY id ASC',
            'i',
            array((int) $voucherId)
        );
        $voucher['allocations'] = $this->store->all(
            'SELECT * FROM fin_bill_refs WHERE voucher_id = ? ORDER BY id ASC',
            'i',
            array((int) $voucherId)
        );
        return $voucher;
    }

    public function listVouchers(array $context, array $filters = array())
    {
        $companyId = (int) $context['company_id'];
        $sql = 'SELECT v.*, t.name AS voucher_type_name FROM fin_vouchers v INNER JOIN fin_voucher_types t ON t.id = v.voucher_type_id WHERE v.company_id = ?';
        $types = 'i';
        $params = array($companyId);
        $branch = $this->listBranch($context, (string) ($filters['branch_id'] ?? ''));
        if ($branch !== null) {
            $sql .= ' AND v.branch_id = ?';
            $types .= 's';
            $params[] = $branch;
        }
        if (!empty($filters['base_type'])) {
            $sql .= ' AND v.base_type = ?';
            $types .= 's';
            $params[] = (string) $filters['base_type'];
        }
        if (!empty($filters['status'])) {
            $sql .= ' AND v.status = ?';
            $types .= 's';
            $params[] = (string) $filters['status'];
        }
        $sql .= ' ORDER BY v.voucher_date DESC, v.id DESC LIMIT 200';
        return $this->store->all($sql, $types, $params);
    }

    public function reverse(array $context, $voucherId, $date, $reason)
    {
        $original = $this->show($context, (int) $voucherId);
        if ((string) $original['status'] !== 'posted') {
            throw new FinanceException('Only a posted voucher can be reversed.');
        }
        if (!empty($original['reverses_voucher_id'])) {
            throw new FinanceException('A reversal voucher cannot be reversed again. Reverse the original.');
        }
        $already = $this->store->one(
            'SELECT id FROM fin_vouchers WHERE company_id = ? AND reverses_voucher_id = ? AND status = ? LIMIT 1',
            'iis',
            array((int) $context['company_id'], (int) $voucherId, 'posted')
        );
        if ($already) {
            return $this->show($context, (int) $already['id']);
        }
        $lines = array();
        foreach ($original['lines'] as $line) {
            $lines[] = array(
                'ledger_id' => (int) $line['ledger_id'],
                'debit' => (string) $line['credit'],
                'credit' => (string) $line['debit'],
                'quantity' => (string) $line['quantity'],
                'rate' => (string) $line['rate'],
                'stock_item_id' => $line['stock_item_id'] ? (int) $line['stock_item_id'] : null,
                'narration' => 'Reversal',
            );
        }
        $allocations = array();
        foreach ($original['allocations'] as $ref) {
            $amount = Money::cmp($ref['debit_amount'], '0') > 0 ? (string) $ref['debit_amount'] : (string) $ref['credit_amount'];
            $allocations[] = array(
                'ledger_id' => (int) $ref['ledger_id'],
                'ref_type' => (string) $ref['ref_type'],
                'ref_name' => (string) $ref['ref_name'],
                'amount' => $amount,
                'due_date' => $ref['due_date'],
                'flip' => true,
            );
        }
        return $this->post($context, array(
            'voucher_type_id' => (int) $original['voucher_type_id'],
            'date' => $date !== '' ? $date : date('Y-m-d'),
            'branch_id' => (string) $original['branch_id'],
            'narration' => 'Reversal of ' . $original['voucher_number'] . '. ' . trim((string) $reason),
            'lines' => $lines,
            'allocations' => $allocations,
            'idempotency_key' => 'reversal:' . (int) $voucherId,
            'reverses_voucher_id' => (int) $voucherId,
            'source_module' => 'finance',
            'source_type' => 'reversal',
            'source_id' => (string) $voucherId,
            'entry_mode' => (string) $original['entry_mode'],
        ));
    }

    protected function write(array $context, array $input)
    {
        $companyId = (int) $context['company_id'];
        $key = trim((string) ($input['idempotency_key'] ?? ''));
        if ($key !== '') {
            $existing = $this->store->one(
                'SELECT id, status FROM fin_vouchers WHERE company_id = ? AND idempotency_key = ? LIMIT 1',
                'is',
                array($companyId, $key)
            );
            if ($existing && (string) $existing['status'] === 'posted') {
                return $this->show($context, (int) $existing['id']);
            }
        }
        $posting = !empty($input['post']);
        $prepared = $this->prepare($context, $input, $posting);
        $store = $this->store;
        $voucherId = $store->transaction(function () use ($store, $context, $prepared, $posting, $key, $input) {
            if ($key !== '') {
                $existing = $store->one(
                    'SELECT id, status FROM fin_vouchers WHERE company_id = ? AND idempotency_key = ? LIMIT 1',
                    'is',
                    array((int) $prepared['company_id'], $key)
                );
                if ($existing && (string) $existing['status'] === 'posted') {
                    return (int) $existing['id'];
                }
            }
            $number = $posting
                ? $this->allocateNumber($prepared)
                : ('DRAFT-' . str_replace('.', '', uniqid('', true)));
            $now = $store->now();
            $status = $posting ? 'posted' : 'draft';
            $idem = $key !== '' ? $key : null;
            $result = $store->exec(
                'INSERT INTO fin_vouchers (
                    company_id, branch_id, voucher_type_id, financial_year_id, base_type, voucher_number, voucher_date,
                    party_ledger_id, narration, total_debit, total_credit, status, entry_mode, source_module, source_type,
                    source_id, idempotency_key, reverses_voucher_id, posted_at, posted_by, created_by, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isii' . str_repeat('s', 15) . 'iiss',
                array(
                    (int) $prepared['company_id'],
                    (string) $prepared['branch_id'],
                    (int) $prepared['type']['id'],
                    (int) $prepared['year']['id'],
                    (string) $prepared['type']['base_type'],
                    $number,
                    (string) $prepared['date'],
                    $prepared['party_ledger_id'],
                    (string) $prepared['narration'],
                    (string) $prepared['total_debit'],
                    (string) $prepared['total_credit'],
                    $status,
                    (string) $prepared['entry_mode'],
                    (string) $prepared['source_module'],
                    (string) $prepared['source_type'],
                    (string) $prepared['source_id'],
                    $idem,
                    !empty($input['reverses_voucher_id']) ? (int) $input['reverses_voucher_id'] : null,
                    $posting ? $now : null,
                    $posting ? (int) ($context['user_id'] ?? 0) : 0,
                    (int) ($context['user_id'] ?? 0),
                    $now,
                    $now,
                )
            );
            $voucherId = (int) $result['id'];
            $lineIds = array();
            $lineNo = 1;
            foreach ($prepared['lines'] as $line) {
                $inserted = $store->exec(
                    'INSERT INTO fin_voucher_lines (company_id, voucher_id, line_no, ledger_id, stock_item_id, debit, credit, quantity, rate, narration)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'iiiissssss',
                    array(
                        (int) $prepared['company_id'],
                        $voucherId,
                        $lineNo,
                        (int) $line['ledger_id'],
                        $line['stock_item_id'],
                        (string) $line['debit'],
                        (string) $line['credit'],
                        (string) $line['quantity'],
                        (string) $line['rate'],
                        (string) $line['narration'],
                    )
                );
                $line['id'] = (int) $inserted['id'];
                $lineIds[] = $line;
                $lineNo++;
            }
            if ($posting) {
                $this->writeGl($prepared, $voucherId, $lineIds);
                $this->writeBills($prepared, $voucherId, $lineIds);
                $this->writeTax($prepared, $voucherId);
                $this->writeStock($prepared, $voucherId, $lineIds);
            }
            return $voucherId;
        });
        if ($posting) {
            $this->companies->audit($companyId, (string) $prepared['branch_id'], (int) ($context['user_id'] ?? 0), 'voucher_post', 'voucher', (int) $voucherId, (string) $prepared['type']['base_type']);
        }
        return $this->show($context, (int) $voucherId);
    }

    protected function prepare(array $context, array $input, $posting)
    {
        $companyId = (int) $context['company_id'];
        $company = $this->companies->find($companyId);
        if (!$company) {
            throw new FinanceException('Finance company is not initialized.', 409);
        }
        $date = trim((string) ($input['date'] ?? ''));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new FinanceException('Voucher date is required.');
        }
        $branchId = trim((string) ($input['branch_id'] ?? ''));
        $this->assertWritableBranch($context, $branchId);
        $type = $this->resolveType($companyId, $input);
        $year = $this->companies->yearContaining($companyId, $date);
        if (!$year) {
            throw new FinanceException('No financial year covers this voucher date.');
        }
        if ($posting) {
            if ((string) $year['status'] !== 'open') {
                throw new FinanceException('This financial year is closed.');
            }
            $period = $this->companies->openPeriod($companyId, $date);
            if (!$period || (string) $period['lock_status'] !== 'open' || (string) $period['year_status'] !== 'open') {
                throw new FinanceException('This accounting period is locked.');
            }
        }
        $lines = $this->normalizeLines($companyId, isset($input['lines']) && is_array($input['lines']) ? $input['lines'] : array());
        $totalDebit = '0.00';
        $totalCredit = '0.00';
        foreach ($lines as $line) {
            $totalDebit = Money::add($totalDebit, $line['debit']);
            $totalCredit = Money::add($totalCredit, $line['credit']);
        }
        if (Money::cmp($totalDebit, $totalCredit) !== 0 || Money::isZero($totalDebit)) {
            throw new FinanceException('Debits and credits must be equal and greater than zero.');
        }
        $partyId = (int) ($input['party_ledger_id'] ?? 0);
        if ($partyId <= 0) {
            $partyId = null;
        }
        $allocations = $this->normalizeAllocations($companyId, $lines, isset($input['allocations']) && is_array($input['allocations']) ? $input['allocations'] : array());
        return array(
            'company_id' => $companyId,
            'company' => $company,
            'branch_id' => $branchId,
            'date' => $date,
            'year' => $year,
            'type' => $type,
            'lines' => $lines,
            'allocations' => $allocations,
            'taxes' => isset($input['taxes']) && is_array($input['taxes']) ? $input['taxes'] : array(),
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'narration' => substr(trim((string) ($input['narration'] ?? '')), 0, 500),
            'party_ledger_id' => $partyId,
            'entry_mode' => substr(trim((string) ($input['entry_mode'] ?? 'accounting')), 0, 20),
            'source_module' => substr(trim((string) ($input['source_module'] ?? 'finance')), 0, 40),
            'source_type' => substr(trim((string) ($input['source_type'] ?? '')), 0, 40),
            'source_id' => substr(trim((string) ($input['source_id'] ?? '')), 0, 80),
            'reversal' => !empty($input['reverses_voucher_id']),
        );
    }

    protected function normalizeLines($companyId, array $lines)
    {
        if (count($lines) < 2) {
            throw new FinanceException('A voucher needs at least two ledger lines.');
        }
        $out = array();
        foreach ($lines as $line) {
            $ledgerId = (int) ($line['ledger_id'] ?? 0);
            $ledger = $this->store->one(
                'SELECT l.*, g.system_code AS group_code, g.statement FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id WHERE l.company_id = ? AND l.id = ? LIMIT 1',
                'ii',
                array((int) $companyId, $ledgerId)
            );
            if (!$ledger || (string) $ledger['status'] !== 'active') {
                throw new FinanceException('Every voucher line must use an active ledger.');
            }
            $debit = Money::norm($line['debit'] ?? '0');
            $credit = Money::norm($line['credit'] ?? '0');
            if (Money::isPositive($debit) && Money::isPositive($credit)) {
                throw new FinanceException('A voucher line cannot be both a debit and a credit.');
            }
            if (Money::isZero($debit) && Money::isZero($credit)) {
                throw new FinanceException('A voucher line needs a debit or a credit amount.');
            }
            $stockId = (int) ($line['stock_item_id'] ?? 0);
            $out[] = array(
                'ledger_id' => $ledgerId,
                'ledger' => $ledger,
                'debit' => $debit,
                'credit' => $credit,
                'quantity' => $this->qty($line['quantity'] ?? '0'),
                'rate' => $this->qty($line['rate'] ?? '0'),
                'stock_item_id' => $stockId > 0 ? $stockId : null,
                'narration' => substr(trim((string) ($line['narration'] ?? '')), 0, 255),
            );
        }
        return $out;
    }

    protected function normalizeAllocations($companyId, array $lines, array $allocations)
    {
        $byLedger = array();
        foreach ($lines as $line) {
            $id = (int) $line['ledger_id'];
            if (empty($byLedger[$id])) {
                $byLedger[$id] = array('debit' => '0.00', 'credit' => '0.00', 'bill_wise' => (int) $line['ledger']['bill_wise']);
            }
            $byLedger[$id]['debit'] = Money::add($byLedger[$id]['debit'], $line['debit']);
            $byLedger[$id]['credit'] = Money::add($byLedger[$id]['credit'], $line['credit']);
        }
        $used = array();
        $clean = array();
        foreach ($allocations as $allocation) {
            $ledgerId = (int) ($allocation['ledger_id'] ?? 0);
            if ($ledgerId <= 0 || empty($byLedger[$ledgerId])) {
                throw new FinanceException('Bill allocation must refer to a ledger on the voucher.');
            }
            $type = (string) ($allocation['ref_type'] ?? '');
            if (!in_array($type, array('new', 'against', 'advance', 'on_account'), true)) {
                throw new FinanceException('Bill allocation type is not valid.');
            }
            $amount = Money::norm($allocation['amount'] ?? '0');
            if (!Money::isPositive($amount)) {
                throw new FinanceException('Bill allocation amount must be greater than zero.');
            }
            $name = trim((string) ($allocation['ref_name'] ?? ''));
            if ($type !== 'on_account' && $name === '') {
                throw new FinanceException('Bill reference name is required.');
            }
            if (empty($used[$ledgerId])) {
                $used[$ledgerId] = '0.00';
            }
            $used[$ledgerId] = Money::add($used[$ledgerId], $amount);
            $sideDebit = Money::cmp($byLedger[$ledgerId]['debit'], $byLedger[$ledgerId]['credit']) >= 0;
            if (!empty($allocation['flip'])) {
                $sideDebit = !$sideDebit;
            }
            $clean[] = array(
                'ledger_id' => $ledgerId,
                'ref_type' => $type,
                'ref_name' => substr($name, 0, 80),
                'debit_amount' => $sideDebit ? $amount : '0.00',
                'credit_amount' => $sideDebit ? '0.00' : $amount,
                'due_date' => $this->dateOrNull($allocation['due_date'] ?? ''),
            );
        }
        foreach ($byLedger as $ledgerId => $totals) {
            if ((int) $totals['bill_wise'] !== 1) {
                continue;
            }
            $partyAmount = Money::sub($totals['debit'], $totals['credit']);
            $partyAmount = Money::abs($partyAmount);
            $allocated = isset($used[$ledgerId]) ? $used[$ledgerId] : '0.00';
            if (Money::cmp($allocated, $partyAmount) !== 0) {
                throw new FinanceException('Bill-wise allocation must equal the ledger amount.');
            }
        }
        return $clean;
    }

    protected function resolveType($companyId, array $input)
    {
        if (!empty($input['voucher_type_id'])) {
            $type = $this->store->one(
                'SELECT * FROM fin_voucher_types WHERE company_id = ? AND id = ? LIMIT 1',
                'ii',
                array((int) $companyId, (int) $input['voucher_type_id'])
            );
        } else {
            $base = (string) ($input['base_type'] ?? '');
            $type = $this->store->one(
                'SELECT * FROM fin_voucher_types WHERE company_id = ? AND base_type = ? AND is_system = 1 ORDER BY id ASC LIMIT 1',
                'is',
                array((int) $companyId, $base)
            );
        }
        if (!$type || (string) $type['status'] !== 'active') {
            throw new FinanceException('Select an active voucher type.');
        }
        return $type;
    }

    protected function allocateNumber(array $prepared)
    {
        $type = $prepared['type'];
        $branchKey = (int) $type['branch_specific'] === 1 ? (string) $prepared['branch_id'] : '';
        $yearId = (int) $type['fy_reset'] === 1 ? (int) $prepared['year']['id'] : 0;
        if ($yearId === 0) {
            $yearId = (int) $prepared['year']['id'];
        }
        $counter = $this->store->one(
            'SELECT id, next_number FROM fin_voucher_counters WHERE voucher_type_id = ? AND financial_year_id = ? AND branch_key = ? LIMIT 1 FOR UPDATE',
            'iis',
            array((int) $type['id'], $yearId, $branchKey)
        );
        if (!$counter) {
            $next = (int) $type['start_number'];
            $this->store->exec(
                'INSERT INTO fin_voucher_counters (company_id, voucher_type_id, financial_year_id, branch_key, next_number) VALUES (?, ?, ?, ?, ?)',
                'iiisi',
                array((int) $prepared['company_id'], (int) $type['id'], $yearId, $branchKey, $next + 1)
            );
        } else {
            $next = (int) $counter['next_number'];
            $this->store->exec(
                'UPDATE fin_voucher_counters SET next_number = ? WHERE id = ?',
                'ii',
                array($next + 1, (int) $counter['id'])
            );
        }
        return (string) $type['prefix'] . $next . (string) $type['suffix'];
    }

    protected function writeGl(array $prepared, $voucherId, array $lines)
    {
        $now = $this->store->now();
        foreach ($lines as $line) {
            $this->store->exec(
                'INSERT INTO fin_gl_entries (company_id, branch_id, voucher_id, voucher_line_id, ledger_id, group_id, entry_date, debit, credit, is_reversal, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isiiiisssis',
                array(
                    (int) $prepared['company_id'],
                    (string) $prepared['branch_id'],
                    (int) $voucherId,
                    (int) $line['id'],
                    (int) $line['ledger_id'],
                    (int) $line['ledger']['group_id'],
                    (string) $prepared['date'],
                    (string) $line['debit'],
                    (string) $line['credit'],
                    $prepared['reversal'] ? 1 : 0,
                    $now,
                )
            );
        }
    }

    protected function writeBills(array $prepared, $voucherId, array $lines)
    {
        $lineByLedger = array();
        foreach ($lines as $line) {
            $lineByLedger[(int) $line['ledger_id']] = (int) $line['id'];
        }
        $now = $this->store->now();
        foreach ($prepared['allocations'] as $allocation) {
            $this->store->exec(
                'INSERT INTO fin_bill_refs (company_id, branch_id, ledger_id, voucher_id, voucher_line_id, ref_type, ref_name, debit_amount, credit_amount, due_date, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isiisssssss',
                array(
                    (int) $prepared['company_id'],
                    (string) $prepared['branch_id'],
                    (int) $allocation['ledger_id'],
                    (int) $voucherId,
                    isset($lineByLedger[(int) $allocation['ledger_id']]) ? $lineByLedger[(int) $allocation['ledger_id']] : null,
                    (string) $allocation['ref_type'],
                    (string) $allocation['ref_name'],
                    (string) $allocation['debit_amount'],
                    (string) $allocation['credit_amount'],
                    $allocation['due_date'],
                    $now,
                )
            );
        }
    }

    protected function writeTax(array $prepared, $voucherId)
    {
        $rows = $prepared['taxes'];
        if (!$rows) {
            $heads = array(
                'INPUT_CGST' => 'input_cgst',
                'INPUT_SGST' => 'input_sgst',
                'INPUT_IGST' => 'input_igst',
                'OUTPUT_CGST' => 'output_cgst',
                'OUTPUT_SGST' => 'output_sgst',
                'OUTPUT_IGST' => 'output_igst',
            );
            foreach ($prepared['lines'] as $line) {
                $code = (string) ($line['ledger']['system_code'] ?? '');
                if (!isset($heads[$code])) {
                    continue;
                }
                $rows[] = array(
                    'ledger_id' => (int) $line['ledger_id'],
                    'tax_head' => $heads[$code],
                    'taxable_amount' => '0.00',
                    'tax_amount' => Money::isPositive($line['debit']) ? $line['debit'] : $line['credit'],
                    'itc_eligible' => strpos($heads[$code], 'input_') === 0 ? 1 : 0,
                    'supply_type' => 'intra',
                );
            }
        }
        $now = $this->store->now();
        foreach ($rows as $tax) {
            $amount = Money::norm($tax['tax_amount'] ?? '0');
            if (Money::isZero($amount)) {
                continue;
            }
            $this->store->exec(
                'INSERT INTO fin_tax_entries (company_id, branch_id, voucher_id, ledger_id, tax_head, taxable_amount, tax_amount, itc_eligible, supply_type, entry_date, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isiisssisss',
                array(
                    (int) $prepared['company_id'],
                    (string) $prepared['branch_id'],
                    (int) $voucherId,
                    (int) ($tax['ledger_id'] ?? 0),
                    substr((string) ($tax['tax_head'] ?? ''), 0, 30),
                    Money::norm($tax['taxable_amount'] ?? '0'),
                    $amount,
                    !empty($tax['itc_eligible']) ? 1 : 0,
                    (string) ($tax['supply_type'] ?? 'intra') === 'inter' ? 'inter' : 'intra',
                    (string) $prepared['date'],
                    $now,
                )
            );
        }
    }

    protected function writeStock(array $prepared, $voucherId, array $lines)
    {
        $base = (string) $prepared['type']['base_type'];
        foreach ($lines as $line) {
            if (empty($line['stock_item_id'])) {
                continue;
            }
            $item = $this->store->one(
                'SELECT * FROM fin_stock_items WHERE company_id = ? AND id = ? LIMIT 1',
                'ii',
                array((int) $prepared['company_id'], (int) $line['stock_item_id'])
            );
            if (!$item || (int) $item['inventory_tracked'] !== 1) {
                continue;
            }
            $groupCode = (string) ($line['ledger']['group_code'] ?? '');
            $tracks = in_array($groupCode, array('PURCHASE_ACCOUNTS', 'SALES_ACCOUNTS', 'STOCK_IN_HAND', 'DIRECT_EXPENSES'), true);
            if (!$tracks) {
                continue;
            }
            $qty = (string) $line['quantity'];
            if (bccomp($qty, '0', 4) <= 0) {
                throw new FinanceException('Stock lines need a quantity.');
            }
            $inward = in_array($base, array('purchase', 'credit_note'), true);
            if ($prepared['reversal']) {
                $inward = !$inward;
            }
            $last = $this->store->one(
                'SELECT * FROM fin_stock_movements WHERE company_id = ? AND stock_item_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE',
                'ii',
                array((int) $prepared['company_id'], (int) $item['id'])
            );
            $balQty = $last ? $this->qty($last['balance_qty']) : '0.0000';
            $balVal = $last ? Money::norm($last['balance_value']) : '0.00';
            if ($inward) {
                $value = Money::isPositive($line['debit']) ? $line['debit'] : Money::norm(bcmul($qty, $this->qty($line['rate']), 2));
                $newQty = bcadd($balQty, $qty, 4);
                $newVal = Money::add($balVal, $value);
                $qtyIn = $qty;
                $qtyOut = '0.0000';
                $valueIn = $value;
                $valueOut = '0.00';
            } else {
                if (bccomp($qty, $balQty, 4) > 0) {
                    throw new FinanceException('Stock quantity is not enough for ' . $item['name'] . '.');
                }
                if (bccomp($qty, $balQty, 4) === 0) {
                    $value = $balVal;
                } elseif (bccomp($balQty, '0', 4) > 0) {
                    $value = Money::norm(bcdiv(bcmul($balVal, $qty, 4), $balQty, 4));
                } else {
                    $value = '0.00';
                }
                $newQty = bcsub($balQty, $qty, 4);
                $newVal = Money::sub($balVal, $value);
                $qtyIn = '0.0000';
                $qtyOut = $qty;
                $valueIn = '0.00';
                $valueOut = $value;
            }
            $this->store->exec(
                'INSERT INTO fin_stock_movements (
                    company_id, branch_id, stock_item_id, godown_id, voucher_id, movement_date,
                    qty_in, qty_out, value_in, value_out, balance_qty, balance_value, created_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isisissssssss',
                array(
                    (int) $prepared['company_id'],
                    (string) $prepared['branch_id'],
                    (int) $item['id'],
                    $item['godown_id'] !== null ? (int) $item['godown_id'] : null,
                    (int) $voucherId,
                    (string) $prepared['date'],
                    $qtyIn,
                    $qtyOut,
                    $valueIn,
                    $valueOut,
                    $newQty,
                    $newVal,
                    $this->store->now(),
                )
            );
        }
    }

    protected function assertWritableBranch(array $context, $branchId)
    {
        $scope = (string) ($context['branch_scope'] ?? 'branch');
        if ($scope === 'all') {
            return;
        }
        $allowed = isset($context['authorized_branches']) && is_array($context['authorized_branches'])
            ? $context['authorized_branches'] : array();
        if ($branchId === '' || !in_array($branchId, $allowed, true)) {
            throw new FinanceException('This branch is outside the authorized Finance scope.', 403);
        }
    }

    protected function assertReadableBranch(array $context, $branchId)
    {
        if ((string) ($context['branch_scope'] ?? '') === 'all') {
            $active = trim((string) ($context['active_branch_id'] ?? ''));
            if ($active !== '' && $branchId !== $active) {
                throw new FinanceException('Voucher was not found in the selected branch.', 404);
            }
            return;
        }
        $this->assertWritableBranch($context, $branchId);
    }

    protected function listBranch(array $context, $requested)
    {
        $active = trim((string) ($requested !== '' ? $requested : ($context['active_branch_id'] ?? '')));
        if ((string) ($context['branch_scope'] ?? '') === 'all') {
            return $active === '' ? null : $active;
        }
        $allowed = isset($context['authorized_branches']) && is_array($context['authorized_branches'])
            ? $context['authorized_branches'] : array();
        if ($active === '' && count($allowed) === 1) {
            return (string) $allowed[0];
        }
        if ($active === '' || !in_array($active, $allowed, true)) {
            throw new FinanceException('Branch filter is outside the authorized scope.', 403);
        }
        return $active;
    }

    protected function findVoucher($companyId, $id)
    {
        return $this->store->one(
            'SELECT v.*, t.name AS voucher_type_name FROM fin_vouchers v INNER JOIN fin_voucher_types t ON t.id = v.voucher_type_id WHERE v.company_id = ? AND v.id = ? LIMIT 1',
            'ii',
            array((int) $companyId, (int) $id)
        );
    }

    protected function qty($value)
    {
        $raw = trim((string) $value);
        if ($raw === '' || !preg_match('/^-?\d+(\.\d+)?$/', $raw)) {
            return '0.0000';
        }
        return bcadd($raw, '0', 4);
    }

    protected function dateOrNull($value)
    {
        $value = trim((string) $value);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        return $value;
    }
}
