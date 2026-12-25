<?php

namespace App\Services\Finance\Accounting;

use App\Models\Finance\FinanceStore;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Money;
use App\Services\Finance\Setup\AccountingSetupService;
use App\Services\Finance\Setup\FinanceSetupService;

/**
 * Builds voucher-specific accounting lines and posts them through AccountingEngine.
 */
class VoucherEntryService
{
    /** @var FinanceStore */
    protected $store;
    /** @var AccountingEngine */
    protected $engine;
    /** @var AccountingSetupService */
    protected $accounting;
    /** @var FinanceSetupService */
    protected $finance;

    public function __construct()
    {
        $this->store = new FinanceStore();
        $this->engine = new AccountingEngine();
        $this->accounting = new AccountingSetupService();
        $this->finance = new FinanceSetupService();
    }

    public function workspace(array $context)
    {
        $companyId = (int) $context['company_id'];
        $ledgers = $this->store->all(
            'SELECT l.id, l.name, l.system_code, l.bill_wise, l.opening_balance, l.opening_side, g.name AS group_name, g.system_code AS group_code
             FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id
             WHERE l.company_id = ? AND l.status = ? ORDER BY l.name ASC',
            'is',
            array($companyId, 'active')
        );
        $items = $this->store->all(
            'SELECT id, name, sku, hsn FROM fin_stock_items WHERE company_id = ? AND status = ? ORDER BY name ASC',
            'is',
            array($companyId, 'active')
        );
        $types = $this->store->all(
            'SELECT id, name, base_type, prefix, suffix, next_number, is_system FROM fin_voucher_types WHERE company_id = ? AND status = ? ORDER BY name ASC',
            'is',
            array($companyId, 'active')
        );
        $setup = $this->accounting->read($context);
        $finance = $this->finance->read($context);
        return array(
            'ledgers' => $ledgers,
            'items' => $items,
            'voucher_types' => $types,
            'features' => $setup['features'],
            'custom_fields' => $finance['custom_fields'],
            'company' => $setup['company_name'],
            'currency' => $setup['currency'],
        );
    }

    public function preview(array $context, array $input)
    {
        $payload = $this->compose($context, $input);
        $preview = $this->engine->preview($context, $payload);
        $preview['entry_mode'] = $payload['entry_mode'];
        $preview['narration'] = $payload['narration'];
        return $preview;
    }

    public function save(array $context, array $input, $post)
    {
        $payload = $this->compose($context, $input);
        if ($post && $this->accounting->enabled($context, 'require_approval') && empty($input['approved'])) {
            $draft = $this->engine->saveDraft($context, $payload);
            $draft['awaiting_approval'] = 1;
            return $draft;
        }
        if ($post) {
            return $this->engine->post($context, $payload);
        }
        return $this->engine->saveDraft($context, $payload);
    }

    public function compose(array $context, array $input)
    {
        $base = strtolower(trim((string) ($input['base_type'] ?? '')));
        $allowed = array('contra', 'payment', 'receipt', 'journal', 'sales', 'purchase', 'credit_note', 'debit_note');
        if (!in_array($base, $allowed, true)) {
            throw new FinanceException('Select a voucher type.');
        }
        $mode = strtolower(trim((string) ($input['entry_mode'] ?? 'single')));
        $this->assertMode($context, $base, $mode);
        if ($this->accounting->enabled($context, 'require_narration') && trim((string) ($input['narration'] ?? '')) === '') {
            throw new FinanceException('Accounting Setup requires a narration.');
        }
        $module = in_array($base, array('sales', 'credit_note'), true) ? 'invoices' : (in_array($base, array('purchase', 'debit_note'), true) ? 'bills' : $base);
        if (empty($input['discount']) && !empty($input['items']) && is_array($input['items'])) {
            $discount = '0.00';
            foreach ($input['items'] as $item) {
                $discount = Money::add($discount, isset($item['discount']) ? $item['discount'] : '0');
            }
            $input['discount'] = $discount;
        }
        $this->finance->assertModule($context, $module, $input);
        if ($base === 'contra') {
            $built = $this->contra($context, $input);
        } elseif ($base === 'payment') {
            $built = $this->transfer($context, $input, true);
        } elseif ($base === 'receipt') {
            $built = $this->transfer($context, $input, false);
        } elseif ($base === 'journal') {
            $built = $this->journal($context, $input);
        } else {
            $built = $this->invoice($context, $input, $base, $mode);
        }
        $built['base_type'] = $base;
        $built['date'] = trim((string) ($input['date'] ?? ''));
        $built['branch_id'] = trim((string) ($input['branch_id'] ?? ($context['active_branch_id'] ?? '')));
        $built['narration'] = substr(trim((string) ($input['narration'] ?? $built['narration'] ?? '')), 0, 500);
        $built['entry_mode'] = substr($mode, 0, 20);
        $built['idempotency_key'] = substr(trim((string) ($input['idempotency_key'] ?? '')), 0, 80);
        $built['voucher_type_id'] = $this->typeId($context, $input, $base);
        return $built;
    }

    protected function assertMode(array $context, $base, $mode)
    {
        if (in_array($base, array('sales', 'purchase', 'credit_note', 'debit_note'), true)) {
            if ($mode === 'item' && !$this->accounting->enabled($context, 'item_invoice')) {
                throw new FinanceException('Item invoice mode is turned off in Accounting Setup.');
            }
            if ($mode === 'accounting' && !$this->accounting->enabled($context, 'accounting_invoice')) {
                throw new FinanceException('Accounting invoice mode is turned off in Accounting Setup.');
            }
            if (!in_array($mode, array('item', 'accounting', 'voucher'), true)) {
                throw new FinanceException('Choose Item Invoice, Accounting Invoice, or Voucher Entry.');
            }
            return;
        }
        if ($mode === 'double' && !$this->accounting->enabled($context, 'double_entry')) {
            throw new FinanceException('Debit and credit entry is turned off in Accounting Setup.');
        }
        if ($mode !== 'double' && !$this->accounting->enabled($context, 'single_entry')) {
            throw new FinanceException('Single entry mode is turned off in Accounting Setup.');
        }
    }

    protected function contra(array $context, array $input)
    {
        $source = $this->cashBank($context, (int) ($input['source_ledger_id'] ?? 0), 'Source');
        $destination = $this->cashBank($context, (int) ($input['destination_ledger_id'] ?? 0), 'Destination');
        if ((int) $source['id'] === (int) $destination['id']) {
            throw new FinanceException('A contra voucher cannot transfer a ledger to itself.');
        }
        $amount = $this->positive($input['amount'] ?? '0', 'Transfer amount');
        $note = trim((string) ($input['instrument'] ?? '') . ' ' . (string) ($input['reference'] ?? ''));
        return array(
            'lines' => array(
                $this->line($destination, $amount, '0.00', $note),
                $this->line($source, '0.00', $amount, $note),
            ),
            'narration' => trim('Contra ' . $note),
        );
    }

    protected function transfer(array $context, array $input, $payment)
    {
        $account = $this->cashBank($context, (int) ($input['account_ledger_id'] ?? 0), $payment ? 'Payment account' : 'Receiving account');
        $party = $this->ledger($context, (int) ($input['party_ledger_id'] ?? 0));
        if ($this->isCashBank($party)) {
            throw new FinanceException('Use a contra voucher to move money between cash and bank ledgers.');
        }
        $amount = $this->positive($input['amount'] ?? '0', 'Amount');
        $partyLine = $payment ? $this->line($party, $amount, '0.00') : $this->line($party, '0.00', $amount);
        $bankLine = $payment ? $this->line($account, '0.00', $amount) : $this->line($account, $amount, '0.00');
        $payload = array(
            'party_ledger_id' => (int) $party['id'],
            'lines' => array($partyLine, $bankLine),
            'narration' => trim((string) ($input['reference'] ?? '')),
        );
        $payload['allocations'] = $this->allocation($context, $party, $amount, $input);
        return $payload;
    }

    protected function journal(array $context, array $input)
    {
        $rows = isset($input['lines']) && is_array($input['lines']) ? $input['lines'] : array();
        $lines = array();
        $debit = '0.00';
        $credit = '0.00';
        foreach ($rows as $row) {
            $ledgerId = (int) ($row['ledger_id'] ?? 0);
            if ($ledgerId <= 0) {
                continue;
            }
            $ledger = $this->ledger($context, $ledgerId);
            $dr = Money::norm($row['debit'] ?? '0');
            $cr = Money::norm($row['credit'] ?? '0');
            if (Money::isZero($dr) && Money::isZero($cr)) {
                continue;
            }
            $lines[] = $this->line($ledger, $dr, $cr, (string) ($row['narration'] ?? ''));
            $debit = Money::add($debit, $dr);
            $credit = Money::add($credit, $cr);
        }
        if (count($lines) < 2 || Money::cmp($debit, $credit) !== 0 || Money::isZero($debit)) {
            throw new FinanceException('Journal is not balanced. Debit ' . $debit . ', credit ' . $credit . ', difference ' . Money::abs(Money::sub($debit, $credit)) . '.');
        }
        return array('lines' => $lines, 'narration' => '');
    }

    protected function invoice(array $context, array $input, $base, $mode)
    {
        $outputTax = in_array($base, array('sales', 'credit_note'), true);
        $accountCredit = in_array($base, array('sales', 'debit_note'), true);
        $partyDebit = $accountCredit;
        $party = $this->ledger($context, (int) ($input['party_ledger_id'] ?? 0));
        $accountCode = $outputTax ? 'SALES' : 'PURCHASES';
        $account = !empty($input['account_ledger_id'])
            ? $this->ledger($context, (int) $input['account_ledger_id'])
            : $this->byCode($context, $accountCode);
        if ($mode === 'accounting') {
            $group = (string) $account['group_code'];
            if (!$outputTax && !in_array($group, array('PURCHASE_ACCOUNTS', 'DIRECT_EXPENSES', 'INDIRECT_EXPENSES', 'FIXED_ASSETS'), true)) {
                throw new FinanceException('An accounting purchase must use a purchase, expense, or fixed asset ledger.');
            }
        }
        $items = isset($input['items']) && is_array($input['items']) ? $input['items'] : array();
        if ($mode === 'item' && !$items) {
            throw new FinanceException('Add at least one stock item or service.');
        }
        if (!$this->accounting->enabled($context, 'gst') && $this->hasTax($input, $items)) {
            throw new FinanceException('GST is turned off in Accounting Setup.');
        }
        $taxable = '0.00';
        $tax = '0.00';
        $lines = array();
        $interstate = !empty($input['interstate']);
        if ($mode === 'item') {
            foreach ($items as $item) {
                $qty = $this->qty($item['quantity'] ?? '0');
                $rate = Money::norm($item['rate'] ?? '0');
                $gross = Money::norm(bcmul($qty, $rate, 4));
                $discount = Money::norm($item['discount'] ?? '0');
                $rowTaxable = Money::sub($gross, $discount);
                if (!Money::isPositive($rowTaxable)) {
                    throw new FinanceException('Item amount must be greater than zero after discount.');
                }
                $ratePercent = (string) ($item['gst_rate'] ?? '0');
                $split = $this->accounting->enabled($context, 'gst') ? $this->taxSplit($rowTaxable, $ratePercent, $interstate) : array('cgst' => '0.00', 'sgst' => '0.00', 'igst' => '0.00');
                $rowTax = Money::add(Money::add($split['cgst'], $split['sgst']), $split['igst']);
                $taxable = Money::add($taxable, $rowTaxable);
                $tax = Money::add($tax, $rowTax);
                $line = $this->line($account, $accountCredit ? '0.00' : $rowTaxable, $accountCredit ? $rowTaxable : '0.00');
                $line['stock_item_id'] = (int) ($item['stock_item_id'] ?? 0);
                $line['quantity'] = $qty;
                $line['rate'] = $rate;
                $lines[] = $line;
                $this->addTaxLines($context, $lines, $split, $accountCredit);
            }
        } else {
            $taxable = $this->positive($input['amount'] ?? '0', 'Amount');
            $split = $this->accounting->enabled($context, 'gst') ? $this->taxSplit($taxable, (string) ($input['gst_rate'] ?? '0'), $interstate) : array('cgst' => '0.00', 'sgst' => '0.00', 'igst' => '0.00');
            $tax = Money::add(Money::add($split['cgst'], $split['sgst']), $split['igst']);
            $lines[] = $this->line($account, $accountCredit ? '0.00' : $taxable, $accountCredit ? $taxable : '0.00');
            $this->addTaxLines($context, $lines, $split, $accountCredit);
        }
        $charges = Money::norm($input['charges'] ?? '0');
        if (Money::isPositive($charges)) {
            $lines[] = $this->line($account, $accountCredit ? '0.00' : $charges, $accountCredit ? $charges : '0.00', 'Additional charges');
        }
        $round = Money::norm($input['round_off'] ?? '0');
        if (!Money::isZero($round)) {
            $roundLedger = $this->byCode($context, 'ROUNDOFF');
            if (Money::isPositive($round)) {
                $lines[] = $accountCredit ? $this->line($roundLedger, '0.00', $round) : $this->line($roundLedger, $round, '0.00');
            } else {
                $abs = Money::abs($round);
                $lines[] = $accountCredit ? $this->line($roundLedger, $abs, '0.00') : $this->line($roundLedger, '0.00', $abs);
            }
        }
        $total = Money::add(Money::add(Money::add($taxable, $tax), $charges), $round);
        if (!Money::isPositive($total)) {
            throw new FinanceException('The voucher total must be greater than zero.');
        }
        $lines[] = $this->line($party, $partyDebit ? $total : '0.00', $partyDebit ? '0.00' : $total);
        $reference = trim((string) ($input['supplier_invoice_no'] ?? $input['original_reference'] ?? ''));
        $payload = array(
            'party_ledger_id' => (int) $party['id'],
            'lines' => $lines,
            'narration' => trim($reference . ' ' . (string) ($input['reason'] ?? '')),
        );
        if (in_array($base, array('credit_note', 'debit_note'), true) && $reference === '') {
            throw new FinanceException('Credit and debit notes need the original transaction reference.');
        }
        $alloc = $input;
        if ($reference !== '' && trim((string) ($alloc['reference'] ?? '')) === '') {
            $alloc['reference'] = $reference;
            $alloc['allocation'] = in_array($base, array('credit_note', 'debit_note'), true) ? 'against' : 'new';
        }
        $payload['allocations'] = $this->allocation($context, $party, Money::abs($total), $alloc);
        return $payload;
    }

    protected function allocation(array $context, array $ledger, $amount, array $input)
    {
        $wanted = trim((string) ($input['allocation'] ?? ''));
        $billWiseOn = $this->accounting->enabled($context, 'bill_wise') && $this->accounting->enabled($context, 'bill_allocation');
        if (!$billWiseOn) {
            if ($wanted !== '') {
                throw new FinanceException('Bill allocation is turned off in Accounting Setup.');
            }
            if ((int) $ledger['bill_wise'] === 1) {
                throw new FinanceException('Enable bill-wise entry in Accounting Setup before using ' . $ledger['name'] . '.');
            }
            return array();
        }
        if ((int) $ledger['bill_wise'] !== 1) {
            return array();
        }
        $type = $wanted !== '' ? $wanted : 'new';
        if (!in_array($type, array('new', 'against', 'advance', 'on_account'), true)) {
            throw new FinanceException('Bill allocation type is not valid.');
        }
        $name = trim((string) ($input['reference'] ?? ''));
        if ($type !== 'on_account' && $name === '') {
            $name = $type === 'advance' ? 'Advance' : 'Bill';
        }
        return array(array(
            'ledger_id' => (int) $ledger['id'],
            'ref_type' => $type,
            'ref_name' => $name,
            'amount' => $amount,
        ));
    }

    protected function addTaxLines(array $context, array &$lines, array $split, $salesSide)
    {
        $map = $salesSide
            ? array('cgst' => 'OUTPUT_CGST', 'sgst' => 'OUTPUT_SGST', 'igst' => 'OUTPUT_IGST')
            : array('cgst' => 'INPUT_CGST', 'sgst' => 'INPUT_SGST', 'igst' => 'INPUT_IGST');
        foreach ($map as $side => $code) {
            if (!Money::isPositive($split[$side])) {
                continue;
            }
            $ledger = $this->byCode($context, $code);
            $lines[] = $salesSide
                ? $this->line($ledger, '0.00', $split[$side])
                : $this->line($ledger, $split[$side], '0.00');
        }
    }

    protected function taxSplit($taxable, $rate, $interstate)
    {
        $percent = trim((string) $rate);
        if ($percent === '' || Money::isZero(Money::norm($percent))) {
            return array('cgst' => '0.00', 'sgst' => '0.00', 'igst' => '0.00');
        }
        $tax = Money::percent($taxable, $percent);
        if ($interstate) {
            return array('cgst' => '0.00', 'sgst' => '0.00', 'igst' => $tax);
        }
        $half = Money::div($tax, '2');
        return array('cgst' => $half, 'sgst' => Money::sub($tax, $half), 'igst' => '0.00');
    }

    protected function hasTax(array $input, array $items)
    {
        if (!Money::isZero(Money::norm($input['gst_rate'] ?? '0'))) {
            return true;
        }
        foreach ($items as $item) {
            if (!Money::isZero(Money::norm($item['gst_rate'] ?? '0'))) {
                return true;
            }
        }
        return false;
    }

    protected function typeId(array $context, array $input, $base)
    {
        $id = (int) ($input['voucher_type_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        $type = $this->store->one(
            'SELECT base_type FROM fin_voucher_types WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $context['company_id'], $id)
        );
        if (!$type || (string) $type['base_type'] !== $base) {
            return null;
        }
        return $id;
    }

    protected function cashBank(array $context, $id, $label)
    {
        $ledger = $this->ledger($context, $id);
        if (!$this->isCashBank($ledger)) {
            throw new FinanceException($label . ' must be a cash or bank ledger.');
        }
        return $ledger;
    }

    protected function isCashBank(array $ledger)
    {
        return in_array((string) $ledger['group_code'], array('CASH_IN_HAND', 'BANK_ACCOUNTS', 'BANK_OD'), true);
    }

    protected function ledger(array $context, $id)
    {
        $ledger = $this->store->one(
            'SELECT l.*, g.system_code AS group_code, g.name AS group_name FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id WHERE l.company_id = ? AND l.id = ? AND l.status = ? LIMIT 1',
            'iis',
            array((int) $context['company_id'], (int) $id, 'active')
        );
        if (!$ledger) {
            throw new FinanceException('Select a ledger.');
        }
        return $ledger;
    }

    protected function byCode(array $context, $code)
    {
        $ledger = $this->store->one(
            'SELECT l.*, g.system_code AS group_code, g.name AS group_name FROM fin_ledgers l INNER JOIN fin_groups g ON g.id = l.group_id WHERE l.company_id = ? AND l.system_code = ? LIMIT 1',
            'is',
            array((int) $context['company_id'], (string) $code)
        );
        if (!$ledger) {
            throw new FinanceException('The ' . $code . ' ledger is not available.');
        }
        return $ledger;
    }

    protected function line(array $ledger, $debit, $credit, $narration = '')
    {
        return array(
            'ledger_id' => (int) $ledger['id'],
            'debit' => Money::norm($debit),
            'credit' => Money::norm($credit),
            'narration' => substr(trim((string) $narration), 0, 255),
        );
    }

    protected function positive($value, $label)
    {
        $amount = Money::norm($value);
        if (!Money::isPositive($amount)) {
            throw new FinanceException($label . ' must be greater than zero.');
        }
        return $amount;
    }

    protected function qty($value)
    {
        $raw = trim((string) $value);
        if ($raw === '' || !preg_match('/^\d+(\.\d+)?$/', $raw)) {
            throw new FinanceException('Quantity must be a number.');
        }
        $qty = bcadd($raw, '0', 4);
        if (bccomp($qty, '0', 4) <= 0) {
            throw new FinanceException('Quantity must be greater than zero.');
        }
        return $qty;
    }
}
