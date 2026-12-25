<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Bill-wise outstanding and allocations. Does not post GL.
 * PHP 7.4.33 compatible.
 */
class FinanceBillAllocationService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function outstandingForParty(int $companyId, $partyName, $kind = 'payable'): array
    {
        $partyName = trim((string) $partyName);
        $kind = $kind === 'receivable' ? 'receivable' : 'payable';
        $rows = array();
        if ($kind === 'payable' && $this->db->tableExists('finance_ap_purchase_invoices')) {
            $builder = $this->db->table('finance_ap_purchase_invoices')
                ->where('company_id', $companyId)
                ->where('balance_due >', 0);
            if ($this->db->fieldExists('deleted_at', 'finance_ap_purchase_invoices')) {
                $builder->where('deleted_at', null);
            }
            if ($partyName !== '') {
                $builder->where('vendor_name', $partyName);
            }
            foreach ($builder->orderBy('due_date', 'ASC')->get()->getResultArray() as $row) {
                $rows[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'bill_reference_type' => 'purchase_invoice',
                    'bill_no' => (string) ($row['invoice_number'] ?? ''),
                    'bill_date' => (string) ($row['invoice_date'] ?? ''),
                    'due_date' => (string) ($row['due_date'] ?? ''),
                    'party_name' => (string) ($row['vendor_name'] ?? ''),
                    'total' => round((float) ($row['total_amount'] ?? 0), 2),
                    'outstanding' => round((float) ($row['balance_due'] ?? 0), 2),
                );
            }
        }
        if ($kind === 'receivable' && $this->db->tableExists('finance_ar_sales_invoices')) {
            $builder = $this->db->table('finance_ar_sales_invoices')
                ->where('company_id', $companyId)
                ->where('balance_due >', 0);
            if ($this->db->fieldExists('deleted_at', 'finance_ar_sales_invoices')) {
                $builder->where('deleted_at', null);
            }
            if ($partyName !== '') {
                $builder->where('customer_name', $partyName);
            }
            foreach ($builder->orderBy('due_date', 'ASC')->get()->getResultArray() as $row) {
                $rows[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'bill_reference_type' => 'sales_invoice',
                    'bill_no' => (string) ($row['invoice_number'] ?? ''),
                    'bill_date' => (string) ($row['invoice_date'] ?? ''),
                    'due_date' => (string) ($row['due_date'] ?? ''),
                    'party_name' => (string) ($row['customer_name'] ?? ''),
                    'total' => round((float) ($row['total_amount'] ?? 0), 2),
                    'outstanding' => round((float) ($row['balance_due'] ?? 0), 2),
                );
            }
        }
        return $rows;
    }

    public function saveAllocations(int $companyId, int $voucherId, array $allocations, int $subledgerId = 0): void
    {
        if (!$this->db->tableExists('finance_bill_allocations') || $voucherId <= 0) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('finance_bill_allocations')->where('voucher_id', $voucherId)->delete();
        foreach ($allocations as $alloc) {
            if (!is_array($alloc)) {
                continue;
            }
            $amount = round((float) ($alloc['allocated'] ?? ($alloc['allocated_amount'] ?? 0)), 2);
            if ($amount <= 0) {
                continue;
            }
            $this->db->table('finance_bill_allocations')->insert(array(
                'company_id' => $companyId,
                'subledger_id' => $subledgerId > 0 ? $subledgerId : (!empty($alloc['subledger_id']) ? (int) $alloc['subledger_id'] : null),
                'voucher_id' => $voucherId,
                'bill_reference_type' => (string) ($alloc['bill_reference_type'] ?? 'purchase_invoice'),
                'bill_reference_id' => !empty($alloc['id']) ? (int) $alloc['id'] : (!empty($alloc['bill_reference_id']) ? (int) $alloc['bill_reference_id'] : null),
                'bill_reference_no' => (string) ($alloc['bill_no'] ?? ($alloc['bill_reference_no'] ?? '')),
                'allocated_amount' => $amount,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $this->applyToSourceBill($companyId, $alloc, $amount);
        }
    }

    protected function applyToSourceBill(int $companyId, array $alloc, $amount): void
    {
        $type = (string) ($alloc['bill_reference_type'] ?? '');
        $id = (int) ($alloc['id'] ?? ($alloc['bill_reference_id'] ?? 0));
        if ($id <= 0) {
            return;
        }
        if ($type === 'purchase_invoice' && $this->db->tableExists('finance_ap_purchase_invoices')) {
            $row = $this->db->table('finance_ap_purchase_invoices')->where('company_id', $companyId)->where('id', $id)->get(1)->getRowArray();
            if (!$row) {
                return;
            }
            $paid = round((float) ($row['paid_amount'] ?? 0) + $amount, 2);
            $total = round((float) ($row['total_amount'] ?? 0), 2);
            $balance = max(0, round($total - $paid, 2));
            $status = $balance <= 0.009 ? 'Paid' : 'Partially Paid';
            $this->db->table('finance_ap_purchase_invoices')->where('id', $id)->update(array(
                'paid_amount' => $paid,
                'balance_due' => $balance,
                'invoice_status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        if ($type === 'sales_invoice' && $this->db->tableExists('finance_ar_sales_invoices')) {
            $row = $this->db->table('finance_ar_sales_invoices')->where('company_id', $companyId)->where('id', $id)->get(1)->getRowArray();
            if (!$row) {
                return;
            }
            $received = round((float) ($row['received_amount'] ?? 0) + $amount, 2);
            $total = round((float) ($row['total_amount'] ?? 0), 2);
            $balance = max(0, round($total - $received, 2));
            $status = $balance <= 0.009 ? 'Received' : 'Partially Received';
            $this->db->table('finance_ar_sales_invoices')->where('id', $id)->update(array(
                'received_amount' => $received,
                'balance_due' => $balance,
                'invoice_status' => $status,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
    }
}
