<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Party/sub-ledger masters. User sees "ABC Traders"; GL posts to the control ledger.
 * PHP 7.4.33 compatible.
 */
class FinanceSubLedgerService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function listForCompany(int $companyId, $type = '', $search = ''): array
    {
        if (!$this->db->tableExists('finance_subledgers')) {
            return array();
        }
        $builder = $this->db->table('finance_subledgers sl')
            ->select('sl.*, ga.account_name AS control_account_name')
            ->join('finance_gl_accounts ga', 'ga.id = sl.control_account_id', 'left')
            ->where('sl.company_id', $companyId);
        if ($this->db->fieldExists('deleted_at', 'finance_subledgers')) {
            $builder->where('sl.deleted_at', null);
        }
        if ($type !== '') {
            $builder->where('sl.subledger_type', $type);
        }
        $search = trim((string) $search);
        if ($search !== '') {
            $builder->groupStart()
                ->like('sl.subledger_name', $search)
                ->orLike('sl.subledger_code', $search)
                ->orLike('sl.alias', $search)
                ->orLike('sl.gstin', $search)
                ->groupEnd();
        }
        $rows = $builder->orderBy('sl.subledger_name', 'ASC')->limit(200)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->present($row);
        }
        return $out;
    }

    public function findById(int $companyId, int $id)
    {
        if ($id <= 0 || !$this->db->tableExists('finance_subledgers')) {
            return null;
        }
        $row = $this->db->table('finance_subledgers')
            ->where('company_id', $companyId)
            ->where('id', $id)
            ->get(1)
            ->getRowArray();
        return $row ? $this->present($row) : null;
    }

    public function findByName(int $companyId, $name, $type = '')
    {
        $name = trim((string) $name);
        if ($name === '' || !$this->db->tableExists('finance_subledgers')) {
            return null;
        }
        $builder = $this->db->table('finance_subledgers')
            ->where('company_id', $companyId)
            ->groupStart()
            ->where('subledger_name', $name)
            ->orWhere('alias', $name)
            ->groupEnd();
        if ($type !== '') {
            $builder->where('subledger_type', $type);
        }
        $row = $builder->orderBy('id', 'ASC')->get(1)->getRowArray();
        return $row ? $this->present($row) : null;
    }

    /**
     * @return array{success:bool,message:string,row:array}
     */
    public function create(int $companyId, int $userId, array $payload): array
    {
        (new FinanceAccountingWorkspaceSchemaService($this->db))->ensure();
        $name = trim((string) ($payload['name'] ?? ($payload['subledger_name'] ?? '')));
        if ($name === '') {
            return array('success' => false, 'message' => 'Name is required.', 'row' => array());
        }
        $existing = $this->findByName($companyId, $name);
        if ($existing) {
            return array('success' => true, 'message' => 'Party already exists.', 'row' => $existing);
        }

        $type = $this->normalizeType((string) ($payload['subledger_type'] ?? ($payload['type'] ?? 'other')));
        $control = $this->resolveControlAccount($companyId, $type, (int) ($payload['control_account_id'] ?? 0));
        if ($control <= 0) {
            return array(
                'success' => false,
                'message' => 'Create the control ledger first (Sundry Creditors or Sundry Debtors).',
                'row' => array(),
            );
        }

        $now = date('Y-m-d H:i:s');
        $row = array(
            'company_id' => $companyId,
            'subledger_code' => $this->nextCode($companyId, $type, $name),
            'subledger_name' => $name,
            'alias' => trim((string) ($payload['alias'] ?? '')),
            'subledger_type' => $type,
            'entity_id' => !empty($payload['entity_id']) ? (int) $payload['entity_id'] : null,
            'control_account_id' => $control,
            'opening_balance' => (float) ($payload['opening_balance'] ?? 0),
            'opening_side' => strtolower((string) ($payload['opening_side'] ?? '')),
            'bill_wise_enabled' => isset($payload['bill_wise_enabled']) ? ((int) $payload['bill_wise_enabled'] ? 1 : 0) : 1,
            'credit_days' => (int) ($payload['credit_days'] ?? 30),
            'gstin' => strtoupper(trim((string) ($payload['gstin'] ?? ''))),
            'pan' => strtoupper(trim((string) ($payload['pan'] ?? ''))),
            'address' => trim((string) ($payload['address'] ?? '')),
            'state' => trim((string) ($payload['state'] ?? '')),
            'status' => 'active',
            'created_by' => $userId > 0 ? $userId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );
        $this->db->table('finance_subledgers')->insert($this->filter($row));
        $id = (int) $this->db->insertID();
        if ($id <= 0) {
            return array('success' => false, 'message' => 'Could not create party.', 'row' => array());
        }
        $saved = $this->findById($companyId, $id);
        return array('success' => true, 'message' => 'Party created.', 'row' => $saved ? $saved : array());
    }

    public function resolveControlAccount(int $companyId, $type, int $preferredId = 0): int
    {
        if ($preferredId > 0) {
            return $preferredId;
        }
        $role = $type === 'customer' ? 'customer' : ($type === 'vendor' ? 'vendor' : '');
        $names = $type === 'customer'
            ? array('Sundry Debtors', 'Debtors', 'Accounts Receivable')
            : ($type === 'vendor' ? array('Sundry Creditors', 'Creditors', 'Accounts Payable') : array());

        if ($role !== '' && $this->db->tableExists('finance_gl_accounts') && $this->db->fieldExists('ledger_role', 'finance_gl_accounts')) {
            $row = $this->db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('ledger_role', $role)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if ($row) {
                return (int) $row['id'];
            }
        }
        foreach ($names as $name) {
            $row = $this->db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('account_name', $name)
                ->where('deleted_at', null)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if ($row) {
                return (int) $row['id'];
            }
        }
        return 0;
    }

    public function backfillFromOperationalMasters(int $companyId, int $userId = 0): int
    {
        (new FinanceAccountingWorkspaceSchemaService($this->db))->ensure();
        $created = 0;
        $parties = array();
        if ($this->db->tableExists('finance_ap_purchase_invoices')) {
            $rows = $this->db->table('finance_ap_purchase_invoices')
                ->select('vendor_name')
                ->where('company_id', $companyId)
                ->groupBy('vendor_name')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $name = trim((string) ($row['vendor_name'] ?? ''));
                if ($name !== '') {
                    $parties[] = array('name' => $name, 'type' => 'vendor');
                }
            }
        }
        if ($this->db->tableExists('finance_ar_sales_invoices')) {
            $rows = $this->db->table('finance_ar_sales_invoices')
                ->select('customer_name')
                ->where('company_id', $companyId)
                ->groupBy('customer_name')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $name = trim((string) ($row['customer_name'] ?? ''));
                if ($name !== '') {
                    $parties[] = array('name' => $name, 'type' => 'customer');
                }
            }
        }
        foreach ($parties as $party) {
            $result = $this->create($companyId, $userId, array(
                'name' => $party['name'],
                'subledger_type' => $party['type'],
                'bill_wise_enabled' => 1,
            ));
            if (!empty($result['success']) && stripos((string) $result['message'], 'created') !== false) {
                $created++;
            }
        }
        return $created;
    }

    public function inferTypeFromGroup($groupName): string
    {
        $g = strtolower(trim((string) $groupName));
        if (strpos($g, 'debtor') !== false || strpos($g, 'receivable') !== false) {
            return 'customer';
        }
        if (strpos($g, 'creditor') !== false || strpos($g, 'payable') !== false) {
            return 'vendor';
        }
        if (strpos($g, 'employee') !== false || strpos($g, 'staff') !== false) {
            return 'employee';
        }
        return 'other';
    }

    protected function present(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'subledger_code' => (string) ($row['subledger_code'] ?? ''),
            'subledger_name' => (string) ($row['subledger_name'] ?? ''),
            'name' => (string) ($row['subledger_name'] ?? ''),
            'alias' => (string) ($row['alias'] ?? ''),
            'subledger_type' => (string) ($row['subledger_type'] ?? ''),
            'control_account_id' => (int) ($row['control_account_id'] ?? 0),
            'control_account_name' => (string) ($row['control_account_name'] ?? ''),
            'bill_wise_enabled' => (int) ($row['bill_wise_enabled'] ?? 1),
            'credit_days' => (int) ($row['credit_days'] ?? 30),
            'gstin' => (string) ($row['gstin'] ?? ''),
            'pan' => (string) ($row['pan'] ?? ''),
            'address' => (string) ($row['address'] ?? ''),
            'state' => (string) ($row['state'] ?? ''),
            'status' => (string) ($row['status'] ?? 'active'),
        );
    }

    protected function normalizeType($type): string
    {
        $type = strtolower(trim((string) $type));
        $allowed = array('customer', 'vendor', 'employee', 'bank_party', 'other');
        return in_array($type, $allowed, true) ? $type : 'other';
    }

    protected function nextCode(int $companyId, $type, $name): string
    {
        $pfx = array('customer' => 'CUS', 'vendor' => 'VEN', 'employee' => 'EMP', 'bank_party' => 'BKP', 'other' => 'SL')[$type] ?? 'SL';
        return $pfx . '-' . $companyId . '-' . strtoupper(substr(md5($companyId . '|' . $name . '|' . microtime(true)), 0, 6));
    }

    protected function filter(array $row): array
    {
        $fields = $this->db->getFieldNames('finance_subledgers');
        $out = array();
        foreach ($row as $k => $v) {
            if (in_array($k, $fields, true)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
