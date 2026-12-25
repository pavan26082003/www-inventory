<?php

namespace App\Services\Finance\Operations;

use App\Models\Finance\FinanceStore;
use App\Services\Finance\Accounting\AccountingEngine;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Money;
use App\Services\Finance\Tax\TaxService;

/**
 * Finance documents stay drafts until the accounting engine posts them.
 * After posting, the document points at the voucher and is not edited again.
 */
class DocumentService
{
    /** @var FinanceStore */
    protected $store;
    /** @var AccountingEngine */
    protected $engine;
    /** @var TaxService */
    protected $tax;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
        $this->engine = new AccountingEngine($this->store);
        $this->tax = new TaxService($this->store);
    }

    public function listDocuments(array $context, $domain, $docType)
    {
        $sql = 'SELECT d.*, l.name AS ledger_name FROM fin_documents d LEFT JOIN fin_ledgers l ON l.id = d.party_ledger_id WHERE d.company_id = ? AND d.domain = ?';
        $types = 'is';
        $params = array((int) $context['company_id'], (string) $domain);
        if ($docType !== '') {
            $sql .= ' AND d.doc_type = ?';
            $types .= 's';
            $params[] = (string) $docType;
        }
        $branch = trim((string) ($context['active_branch_id'] ?? ''));
        if ($branch !== '') {
            $sql .= ' AND d.branch_id = ?';
            $types .= 's';
            $params[] = $branch;
        } elseif ((string) ($context['branch_scope'] ?? '') !== 'all') {
            $allowed = isset($context['authorized_branches']) && is_array($context['authorized_branches']) ? $context['authorized_branches'] : array('');
            if ($allowed) {
                $sql .= ' AND d.branch_id = ?';
                $types .= 's';
                $params[] = (string) $allowed[0];
            }
        }
        $sql .= ' ORDER BY d.doc_date DESC, d.id DESC LIMIT 200';
        $rows = $this->store->all($sql, $types, $params);
        return $this->attachCustomFields($context, $rows);
    }

    public function show(array $context, $id)
    {
        $doc = $this->store->one(
            'SELECT * FROM fin_documents WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $context['company_id'], (int) $id)
        );
        if (!$doc) {
            throw new FinanceException('Document was not found.', 404);
        }
        $values = (new \App\Services\Finance\Setup\FinanceSetupService())->recordValues((int) $context['company_id']);
        $key = 'document-' . (int) $doc['id'];
        $doc['custom_fields'] = isset($values[$key]) && is_array($values[$key]) ? $values[$key] : array();
        $doc['lines'] = $this->store->all(
            'SELECT * FROM fin_document_lines WHERE document_id = ? ORDER BY line_no ASC',
            'i',
            array((int) $id)
        );
        return $doc;
    }

    public function save(array $context, array $input, $id = 0)
    {
        $companyId = (int) $context['company_id'];
        if ((int) $id > 0) {
            $current = $this->show($context, $id);
            if ((string) $current['status'] === 'posted') {
                throw new FinanceException('A posted document is changed through a reversal or adjustment.');
            }
        }
        $domain = (string) ($input['domain'] ?? '');
        $docType = (string) ($input['doc_type'] ?? '');
        if ($domain === '' || $docType === '') {
            throw new FinanceException('Document type is required.');
        }
        $date = (string) ($input['date'] ?? date('Y-m-d'));
        $built = $this->buildAmounts($context, $input, $date);
        $now = $this->store->now();
        $branch = trim((string) ($input['branch_id'] ?? ($context['active_branch_id'] ?? '')));
        $partyId = (int) ($input['party_ledger_id'] ?? 0);
        if ((int) $id > 0) {
            $this->store->exec(
                'UPDATE fin_documents SET branch_id = ?, doc_date = ?, due_date = ?, party_ledger_id = ?, party_name = ?, place_of_supply = ?, project_name = ?, taxable_amount = ?, tax_amount = ?, total_amount = ?, notes = ?, updated_at = ? WHERE company_id = ? AND id = ? AND status = ?',
                'ssssssssssssiis',
                array(
                    $branch,
                    $date,
                    $this->dateOrNull($input['due_date'] ?? ''),
                    $partyId > 0 ? $partyId : null,
                    trim((string) ($input['party_name'] ?? '')),
                    strtoupper(trim((string) ($input['place_of_supply'] ?? ''))),
                    trim((string) ($input['project_name'] ?? '')),
                    $built['taxable'],
                    $built['tax'],
                    $built['total'],
                    trim((string) ($input['notes'] ?? '')),
                    $now,
                    $companyId,
                    (int) $id,
                    'draft',
                )
            );
            $this->store->exec('DELETE FROM fin_document_lines WHERE document_id = ? AND company_id = ?', 'ii', array((int) $id, $companyId));
            $this->writeLines($companyId, (int) $id, $built['lines']);
            $this->keepCustomFields($context, (int) $id, $input);
            return $this->show($context, (int) $id);
        }
        $result = $this->store->exec(
            'INSERT INTO fin_documents (
                company_id, branch_id, domain, doc_type, doc_number, doc_date, due_date, party_ledger_id, party_name,
                place_of_supply, project_name, taxable_amount, tax_amount, total_amount, status, source_module, source_type, source_id, notes, created_by, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'issssssssssssssssssiss',
            array(
                $companyId,
                $branch,
                $domain,
                $docType,
                trim((string) ($input['number'] ?? '')) !== '' ? trim((string) $input['number']) : ('DOC-' . date('YmdHis')),
                $date,
                $this->dateOrNull($input['due_date'] ?? ''),
                $partyId > 0 ? $partyId : null,
                trim((string) ($input['party_name'] ?? '')),
                strtoupper(trim((string) ($input['place_of_supply'] ?? ''))),
                trim((string) ($input['project_name'] ?? '')),
                $built['taxable'],
                $built['tax'],
                $built['total'],
                'draft',
                'finance',
                $docType,
                '',
                trim((string) ($input['notes'] ?? '')),
                (int) ($context['user_id'] ?? 0),
                $now,
                $now,
            )
        );
        $docId = (int) $result['id'];
        $this->writeLines($companyId, $docId, $built['lines']);
        $this->keepCustomFields($context, $docId, $input);
        return $this->show($context, $docId);
    }

    protected function keepCustomFields(array $context, $id, array $input)
    {
        if (empty($input['custom_fields']) || !is_array($input['custom_fields'])) {
            return;
        }
        (new \App\Services\Finance\Setup\FinanceSetupService())->storeRecordValues($context, 'document-' . (int) $id, $input['custom_fields']);
    }

    protected function attachCustomFields(array $context, array $rows)
    {
        $values = (new \App\Services\Finance\Setup\FinanceSetupService())->recordValues((int) $context['company_id']);
        foreach ($rows as $index => $row) {
            $key = 'document-' . (int) ($row['id'] ?? 0);
            $rows[$index]['custom_fields'] = isset($values[$key]) && is_array($values[$key]) ? $values[$key] : array();
        }
        return $rows;
    }

    public function postDocument(array $context, $id)
    {
        $doc = $this->show($context, $id);
        if ((string) $doc['status'] === 'posted' && !empty($doc['voucher_id'])) {
            return $doc;
        }
        $input = array(
            'domain' => $doc['domain'],
            'doc_type' => $doc['doc_type'],
            'date' => $doc['doc_date'],
            'due_date' => $doc['due_date'],
            'branch_id' => $doc['branch_id'],
            'party_ledger_id' => $doc['party_ledger_id'],
            'place_of_supply' => $doc['place_of_supply'],
            'lines' => $doc['lines'],
            'notes' => $doc['notes'],
        );
        $built = $this->buildAmounts($context, $input, (string) $doc['doc_date']);
        $voucherInput = $this->voucherFromDocument($context, $doc, $built);
        $voucherInput['idempotency_key'] = 'document:' . (int) $doc['id'];
        $voucherInput['source_module'] = 'finance';
        $voucherInput['source_type'] = (string) $doc['doc_type'];
        $voucherInput['source_id'] = (string) $doc['id'];
        $voucher = $this->engine->post($context, $voucherInput);
        $now = $this->store->now();
        $this->store->exec(
            'UPDATE fin_documents SET status = ?, voucher_id = ?, taxable_amount = ?, tax_amount = ?, total_amount = ?, updated_at = ? WHERE company_id = ? AND id = ?',
            'sissssii',
            array('posted', (int) $voucher['id'], $built['taxable'], $built['tax'], $built['total'], $now, (int) $context['company_id'], (int) $doc['id'])
        );
        return $this->show($context, (int) $doc['id']);
    }

    public function reflectPostedVoucher(array $context, array $voucher)
    {
        $companyId = (int) $context['company_id'];
        $existing = $this->store->one(
            'SELECT id FROM fin_documents WHERE company_id = ? AND voucher_id = ? LIMIT 1',
            'ii',
            array($companyId, (int) $voucher['id'])
        );
        if ($existing) {
            return (int) $existing['id'];
        }
        $map = array(
            'sales' => array('sales', 'invoice'),
            'purchase' => array('purchase', 'bill'),
            'receipt' => array('payment', 'receipt'),
            'payment' => array('payment', 'payment'),
            'credit_note' => array('sales', 'credit_note'),
            'debit_note' => array('purchase', 'vendor_credit'),
            'contra' => array('banking', 'transfer'),
        );
        $base = (string) ($voucher['base_type'] ?? '');
        if (!isset($map[$base])) {
            return 0;
        }
        $now = $this->store->now();
        $result = $this->store->exec(
            'INSERT INTO fin_documents (
                company_id, branch_id, domain, doc_type, doc_number, doc_date, due_date, party_ledger_id, party_name,
                place_of_supply, project_name, taxable_amount, tax_amount, total_amount, status, voucher_id,
                source_module, source_type, source_id, notes, created_by, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'isssssssssssssissssiss',
            array(
                $companyId,
                (string) ($voucher['branch_id'] ?? ''),
                $map[$base][0],
                $map[$base][1],
                (string) ($voucher['voucher_number'] ?? ''),
                (string) $voucher['voucher_date'],
                !empty($voucher['party_ledger_id']) ? (int) $voucher['party_ledger_id'] : null,
                '',
                '',
                '',
                (string) ($voucher['total_debit'] ?? '0.00'),
                '0.00',
                (string) ($voucher['total_debit'] ?? '0.00'),
                'posted',
                (int) $voucher['id'],
                (string) ($voucher['source_module'] ?? 'accounting'),
                (string) ($voucher['base_type'] ?? ''),
                (string) ($voucher['id'] ?? ''),
                (string) ($voucher['narration'] ?? ''),
                (int) ($context['user_id'] ?? 0),
                $now,
                $now,
            )
        );
        return (int) $result['id'];
    }

    protected function buildAmounts(array $context, array $input, $date)
    {
        $company = $this->store->one('SELECT * FROM fin_companies WHERE id = ?', 'i', array((int) $context['company_id']));
        $linesIn = isset($input['lines']) && is_array($input['lines']) ? $input['lines'] : array();
        if (!$linesIn) {
            throw new FinanceException('Add at least one line.');
        }
        $taxable = '0.00';
        $tax = '0.00';
        $lines = array();
        $taxParts = array('cgst' => '0.00', 'sgst' => '0.00', 'igst' => '0.00', 'cess' => '0.00');
        $supply = 'intra';
        $n = 1;
        foreach ($linesIn as $line) {
            $qty = trim((string) ($line['quantity'] ?? '1'));
            if ($qty === '' || bccomp($qty, '0', 4) === 0) {
                $qty = '1.0000';
            }
            $rate = (string) ($line['rate'] ?? ($line['taxable_amount'] ?? '0'));
            $amount = isset($line['taxable_amount']) && (string) $line['taxable_amount'] !== ''
                ? Money::norm($line['taxable_amount'])
                : Money::norm(bcmul($qty, $rate, 4));
            $lineTax = array('cgst' => '0.00', 'sgst' => '0.00', 'igst' => '0.00', 'cess' => '0.00', 'total_tax' => '0.00', 'supply' => 'intra');
            $rateId = (int) ($line['tax_rate_id'] ?? ($input['tax_rate_id'] ?? 0));
            if ($rateId > 0) {
                $rateRow = $this->tax->rate((int) $context['company_id'], $rateId, $date);
                $lineTax = $this->tax->compute($amount, $rateRow, (string) ($company['state_code'] ?? ''), (string) ($input['place_of_supply'] ?? ''), !empty($input['inclusive']));
                $amount = $lineTax['taxable'];
                $supply = $lineTax['supply'];
            }
            $taxable = Money::add($taxable, $amount);
            $tax = Money::add($tax, $lineTax['total_tax']);
            foreach (array('cgst', 'sgst', 'igst', 'cess') as $head) {
                $taxParts[$head] = Money::add($taxParts[$head], $lineTax[$head]);
            }
            $lines[] = array(
                'line_no' => $n++,
                'stock_item_id' => (int) ($line['stock_item_id'] ?? 0) ?: null,
                'ledger_id' => (int) ($line['ledger_id'] ?? 0) ?: null,
                'description' => substr(trim((string) ($line['description'] ?? '')), 0, 255),
                'hsn' => substr(trim((string) ($line['hsn'] ?? '')), 0, 20),
                'quantity' => bcadd($qty, '0', 4),
                'rate' => bcadd((string) $rate, '0', 4),
                'taxable_amount' => $amount,
                'tax_rate_id' => $rateId > 0 ? $rateId : null,
                'tax_amount' => $lineTax['total_tax'],
                'line_total' => Money::add($amount, $lineTax['total_tax']),
            );
        }
        return array(
            'lines' => $lines,
            'taxable' => $taxable,
            'tax' => $tax,
            'total' => Money::add($taxable, $tax),
            'parts' => $taxParts,
            'supply' => $supply,
        );
    }

    protected function voucherFromDocument(array $context, array $doc, array $built)
    {
        $companyId = (int) $context['company_id'];
        $type = (string) $doc['doc_type'];
        $partyId = (int) ($doc['party_ledger_id'] ?? 0);
        if ($partyId <= 0) {
            throw new FinanceException('Select a party ledger before posting.');
        }
        $base = 'journal';
        $salesLike = in_array($type, array('invoice', 'credit_note', 'retainer_invoice'), true);
        $purchaseLike = in_array($type, array('bill', 'vendor_credit', 'purchase_return', 'expense', 'expense_claim'), true);
        $receipt = in_array($type, array('receipt', 'customer_advance'), true);
        $payment = in_array($type, array('payment', 'supplier_advance', 'refund'), true);
        if ($salesLike) {
            $base = $type === 'credit_note' ? 'credit_note' : 'sales';
        } elseif ($purchaseLike) {
            $base = in_array($type, array('vendor_credit', 'purchase_return'), true) ? 'debit_note' : 'purchase';
        } elseif ($receipt) {
            $base = 'receipt';
        } elseif ($payment) {
            $base = 'payment';
        } elseif ($type === 'transfer') {
            $base = 'contra';
        }
        $lines = array();
        $partyDebit = in_array($base, array('sales', 'payment', 'debit_note'), true);
        if ($base === 'receipt' || $base === 'credit_note' || $base === 'purchase') {
            $partyDebit = false;
        }
        if ($base === 'payment' || $base === 'debit_note' || $base === 'sales') {
            $partyDebit = $base !== 'purchase';
        }
        $partyDebit = in_array($base, array('sales', 'debit_note', 'payment'), true);
        $total = $built['total'];
        $lines[] = array(
            'ledger_id' => $partyId,
            'debit' => $partyDebit ? $total : '0.00',
            'credit' => $partyDebit ? '0.00' : $total,
        );
        $accountCode = in_array($base, array('sales', 'credit_note'), true) ? 'SALES' : 'PURCHASES';
        if (in_array($type, array('expense', 'expense_claim', 'refund'), true) && !empty($built['lines'][0]['ledger_id'])) {
            $accountId = (int) $built['lines'][0]['ledger_id'];
        } else {
            $account = $this->store->one('SELECT id FROM fin_ledgers WHERE company_id = ? AND system_code = ? LIMIT 1', 'is', array($companyId, $accountCode));
            if (!$account) {
                throw new FinanceException('The default ' . $accountCode . ' ledger is missing.');
            }
            $accountId = (int) $account['id'];
        }
        $accountDebit = !$partyDebit && $base !== 'receipt' && $base !== 'payment';
        if ($base === 'purchase' || $base === 'debit_note') {
            $accountDebit = $base === 'purchase';
        }
        if ($base === 'sales' || $base === 'credit_note') {
            $accountDebit = $base === 'credit_note';
        }
        if ($base === 'receipt' || $base === 'payment') {
            $bankId = (int) ($built['lines'][0]['ledger_id'] ?? 0);
            if ($bankId <= 0) {
                $cash = $this->store->one('SELECT id FROM fin_ledgers WHERE company_id = ? AND system_code = ? LIMIT 1', 'is', array($companyId, 'CASH'));
                $bankId = (int) ($cash['id'] ?? 0);
            }
            $lines[] = array(
                'ledger_id' => $bankId,
                'debit' => $base === 'receipt' ? $total : '0.00',
                'credit' => $base === 'payment' ? $total : '0.00',
            );
        } else {
            $stockId = !empty($built['lines'][0]['stock_item_id']) ? (int) $built['lines'][0]['stock_item_id'] : null;
            $qty = (string) ($built['lines'][0]['quantity'] ?? '0');
            $rate = (string) ($built['lines'][0]['rate'] ?? '0');
            $lines[] = array(
                'ledger_id' => $accountId,
                'debit' => $accountDebit ? $built['taxable'] : '0.00',
                'credit' => $accountDebit ? '0.00' : $built['taxable'],
                'quantity' => $qty,
                'rate' => $rate,
                'stock_item_id' => $stockId,
            );
            $taxMap = array(
                'cgst' => $base === 'sales' || $base === 'credit_note' ? 'OUTPUT_CGST' : 'INPUT_CGST',
                'sgst' => $base === 'sales' || $base === 'credit_note' ? 'OUTPUT_SGST' : 'INPUT_SGST',
                'igst' => $base === 'sales' || $base === 'credit_note' ? 'OUTPUT_IGST' : 'INPUT_IGST',
            );
            $taxLines = array();
            foreach ($taxMap as $part => $code) {
                if (Money::isZero($built['parts'][$part])) {
                    continue;
                }
                $ledger = $this->store->one('SELECT id FROM fin_ledgers WHERE company_id = ? AND system_code = ? LIMIT 1', 'is', array($companyId, $code));
                if (!$ledger) {
                    throw new FinanceException('Tax ledger ' . $code . ' is missing.');
                }
                $taxDebit = $base === 'purchase' || $base === 'credit_note';
                $lines[] = array(
                    'ledger_id' => (int) $ledger['id'],
                    'debit' => $taxDebit ? $built['parts'][$part] : '0.00',
                    'credit' => $taxDebit ? '0.00' : $built['parts'][$part],
                );
                $head = ($base === 'sales' || $base === 'credit_note' ? 'output_' : 'input_') . $part;
                $taxLines[] = array(
                    'ledger_id' => (int) $ledger['id'],
                    'tax_head' => $head,
                    'taxable_amount' => $built['taxable'],
                    'tax_amount' => $built['parts'][$part],
                    'itc_eligible' => strpos($head, 'input_') === 0 ? 1 : 0,
                    'supply_type' => $built['supply'],
                );
            }
        }
        $due = (string) ($doc['due_date'] ?? '');
        $allocations = array(array(
            'ledger_id' => $partyId,
            'ref_type' => in_array($type, array('customer_advance', 'supplier_advance'), true) ? 'advance' : 'new',
            'ref_name' => (string) ($doc['doc_number'] ?: ('DOC-' . $doc['id'])),
            'amount' => $total,
            'due_date' => $due,
        ));
        if ($base === 'receipt' || $base === 'payment') {
            $allocations[0]['ref_type'] = !empty($doc['notes']) && strpos((string) $doc['notes'], 'advance') !== false ? 'advance' : 'against';
            if ($allocations[0]['ref_type'] === 'against' && !empty($inputRef = (string) ($doc['notes'] ?? ''))) {
                $allocations[0]['ref_name'] = $inputRef;
            }
        }
        return array(
            'base_type' => $base,
            'date' => (string) $doc['doc_date'],
            'branch_id' => (string) $doc['branch_id'],
            'narration' => (string) ($doc['notes'] ?? $doc['doc_number']),
            'party_ledger_id' => $partyId,
            'lines' => $lines,
            'allocations' => $allocations,
            'taxes' => isset($taxLines) ? $taxLines : array(),
            'entry_mode' => !empty($built['lines'][0]['stock_item_id']) ? 'item' : 'accounting',
        );
    }

    protected function writeLines($companyId, $docId, array $lines)
    {
        foreach ($lines as $line) {
            $this->store->exec(
                'INSERT INTO fin_document_lines (company_id, document_id, line_no, stock_item_id, ledger_id, description, hsn, quantity, rate, discount_amount, taxable_amount, tax_rate_id, tax_amount, line_total)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'iiisssssssssss',
                array(
                    (int) $companyId,
                    (int) $docId,
                    (int) $line['line_no'],
                    $line['stock_item_id'],
                    $line['ledger_id'],
                    (string) $line['description'],
                    (string) $line['hsn'],
                    (string) $line['quantity'],
                    (string) $line['rate'],
                    '0.00',
                    (string) $line['taxable_amount'],
                    $line['tax_rate_id'],
                    (string) $line['tax_amount'],
                    (string) $line['line_total'],
                )
            );
        }
    }

    protected function dateOrNull($value)
    {
        $value = trim((string) $value);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }
}
