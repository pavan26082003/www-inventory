<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Seeds Tally-style primary groups. Additive: never deletes existing groups.
 * PHP 7.4.33 compatible.
 */
class FinanceTallyGroupSeedService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    /**
     * @return array{success:bool,message:string,created:int,existing:int,groups:array}
     */
    public function seed(int $companyId, int $userId = 0): array
    {
        $companyId = (int) $companyId;
        if ($companyId <= 0 || !$this->db->tableExists('finance_gl_account_groups')) {
            return array('success' => false, 'message' => 'Ledger groups table is missing.', 'created' => 0, 'existing' => 0, 'groups' => array());
        }

        (new FinanceAccountingWorkspaceSchemaService($this->db))->ensure();

        $gl = new \App\Models\finance\FinanceGeneralLedgerModel();
        $gl->getPageData($companyId, array('tab' => 'groups', 'per_page' => 5));

        $created = 0;
        $existing = 0;
        $ids = array();
        $now = date('Y-m-d H:i:s');

        foreach ($this->catalog() as $row) {
            $found = $this->findGroup($companyId, $row['tally_key'], $row['name']);
            if ($found) {
                $existing++;
                $ids[$row['tally_key']] = (int) $found['id'];
                continue;
            }
            $parentId = 0;
            $parentName = '';
            if (!empty($row['under'])) {
                $parentId = (int) ($ids[$row['under']] ?? 0);
                $parent = $this->findGroup($companyId, $row['under'], '');
                if ($parent) {
                    $parentId = (int) $parent['id'];
                    $parentName = (string) $parent['group_name'];
                }
            }
            $insert = array(
                'company_id' => $companyId,
                'group_code' => $this->nextCode($companyId, $row['tally_key']),
                'tally_key' => $row['tally_key'],
                'group_name' => $row['name'],
                'account_type' => $row['account_type'],
                'nature' => $row['account_type'],
                'statement_type' => in_array($row['account_type'], array('income', 'expense'), true) ? 'profit_and_loss' : 'balance_sheet',
                'normal_balance' => $row['normal_balance'],
                'parent_group' => $parentName !== '' ? $parentName : null,
                'parent_group_id' => $parentId > 0 ? $parentId : null,
                'description' => $row['name'],
                'is_system' => 1,
                'is_control_group' => !empty($row['control']) ? 1 : 0,
                'posting_allowed' => 0,
                'status' => 'active',
                'sort_order' => (int) $row['sort'],
                'created_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'updated_at' => $now,
            );
            $this->db->table('finance_gl_account_groups')->insert($this->filter($insert));
            $id = (int) $this->db->insertID();
            if ($id > 0) {
                $created++;
                $ids[$row['tally_key']] = $id;
            }
        }

        $ledgers = $this->seedControlLedgers($companyId, $userId, $ids);

        return array(
            'success' => true,
            'message' => 'Tally-style groups ready. Created ' . $created . ', already present ' . $existing . '. Control ledgers created ' . (int) $ledgers['created'] . '.',
            'created' => $created,
            'existing' => $existing,
            'control_ledgers' => $ledgers,
            'groups' => $this->listGroups($companyId),
        );
    }

    public function listGroups(int $companyId): array
    {
        if (!$this->db->tableExists('finance_gl_account_groups')) {
            return array();
        }
        $builder = $this->db->table('finance_gl_account_groups')
            ->where('company_id', $companyId);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_account_groups')) {
            $builder->where('deleted_at', null);
        }
        $rows = $builder->orderBy('sort_order', 'ASC')->orderBy('group_name', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'group_name' => (string) ($row['group_name'] ?? ''),
                'alias' => (string) ($row['alias'] ?? ''),
                'under' => (string) ($row['parent_group'] ?? ''),
                'parent_group_id' => (int) ($row['parent_group_id'] ?? 0),
                'account_type' => (string) ($row['account_type'] ?? ''),
                'tally_key' => (string) ($row['tally_key'] ?? ''),
                'is_control_group' => (int) ($row['is_control_group'] ?? 0),
                'is_system' => (int) ($row['is_system'] ?? 0),
            );
        }
        return $out;
    }

    protected function seedControlLedgers(int $companyId, int $userId, array $groupIds): array
    {
        $created = 0;
        $existing = 0;
        if (!$this->db->tableExists('finance_gl_accounts')) {
            return array('created' => 0, 'existing' => 0);
        }
        $now = date('Y-m-d H:i:s');
        $catalog = array(
            array('name' => 'Sundry Creditors', 'under' => 'Sundry Creditors', 'tally_key' => 'sundry_creditors', 'account_type' => 'liability', 'ledger_role' => 'vendor'),
            array('name' => 'Sundry Debtors', 'under' => 'Sundry Debtors', 'tally_key' => 'sundry_debtors', 'account_type' => 'asset', 'ledger_role' => 'customer'),
            array('name' => 'Cash-in-Hand', 'under' => 'Cash-in-Hand', 'tally_key' => 'cash_in_hand', 'account_type' => 'asset', 'ledger_role' => 'cash'),
            array('name' => 'Purchases', 'under' => 'Purchase Accounts', 'tally_key' => 'purchase_accounts', 'account_type' => 'expense', 'ledger_role' => 'expense'),
            array('name' => 'Sales', 'under' => 'Sales Accounts', 'tally_key' => 'sales_accounts', 'account_type' => 'income', 'ledger_role' => 'income'),
            array('name' => 'Input GST', 'under' => 'Duties & Taxes', 'tally_key' => 'duties_taxes', 'account_type' => 'asset', 'ledger_role' => 'tax'),
            array('name' => 'Output GST', 'under' => 'Duties & Taxes', 'tally_key' => 'duties_taxes', 'account_type' => 'liability', 'ledger_role' => 'tax'),
        );
        foreach ($catalog as $row) {
            $found = $this->db->table('finance_gl_accounts')
                ->where('company_id', $companyId)
                ->where('account_name', $row['name'])
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
            if ($found) {
                $existing++;
                continue;
            }
            $group = $this->findGroup($companyId, $row['tally_key'], $row['under']);
            $parentName = $group ? (string) $group['group_name'] : $row['under'];
            $insert = array(
                'company_id' => $companyId,
                'account_code' => 'CTL-' . strtoupper(substr(preg_replace('/[^a-z0-9]+/i', '', $row['name']), 0, 8)) . '-' . $companyId,
                'account_name' => $row['name'],
                'account_type' => $row['account_type'],
                'parent_account' => $parentName,
                'group_id' => $group ? (int) $group['id'] : null,
                'ledger_role' => $row['ledger_role'],
                'control_account_type' => $row['ledger_role'],
                'opening_balance' => 0,
                'posting_allowed' => 1,
                'status' => 'active',
                'created_by' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'updated_at' => $now,
            );
            $fields = $this->db->getFieldNames('finance_gl_accounts');
            $filtered = array();
            foreach ($insert as $k => $v) {
                if (in_array($k, $fields, true)) {
                    $filtered[$k] = $v;
                }
            }
            $this->db->table('finance_gl_accounts')->insert($filtered);
            if ((int) $this->db->insertID() > 0) {
                $created++;
            }
        }
        return array('created' => $created, 'existing' => $existing);
    }

    protected function findGroup(int $companyId, $tallyKey, $name)
    {
        $builder = $this->db->table('finance_gl_account_groups')->where('company_id', $companyId);
        if ($this->db->fieldExists('deleted_at', 'finance_gl_account_groups')) {
            $builder->where('deleted_at', null);
        }
        if ($tallyKey !== '' && $this->db->fieldExists('tally_key', 'finance_gl_account_groups')) {
            $row = $this->db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('tally_key', $tallyKey)
                ->get(1)
                ->getRowArray();
            if ($row) {
                return $row;
            }
        }
        if ($name !== '') {
            return $this->db->table('finance_gl_account_groups')
                ->where('company_id', $companyId)
                ->where('group_name', $name)
                ->orderBy('id', 'ASC')
                ->get(1)
                ->getRowArray();
        }
        return null;
    }

    protected function nextCode(int $companyId, $tallyKey): string
    {
        $base = strtoupper(substr(preg_replace('/[^a-z0-9]+/i', '', (string) $tallyKey), 0, 8));
        if ($base === '') {
            $base = 'GRP';
        }
        return $base . '-' . $companyId . '-' . substr(md5($companyId . '|' . $tallyKey), 0, 4);
    }

    protected function filter(array $row): array
    {
        $fields = $this->db->getFieldNames('finance_gl_account_groups');
        $out = array();
        foreach ($row as $k => $v) {
            if (in_array($k, $fields, true)) {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    protected function catalog(): array
    {
        return array(
            array('tally_key' => 'capital', 'name' => 'Capital Account', 'under' => '', 'account_type' => 'equity', 'normal_balance' => 'credit', 'sort' => 10, 'control' => 0),
            array('tally_key' => 'loans', 'name' => 'Loans (Liability)', 'under' => '', 'account_type' => 'liability', 'normal_balance' => 'credit', 'sort' => 20, 'control' => 0),
            array('tally_key' => 'bank_od', 'name' => 'Bank OD', 'under' => 'loans', 'account_type' => 'liability', 'normal_balance' => 'credit', 'sort' => 21, 'control' => 0),
            array('tally_key' => 'secured_loans', 'name' => 'Secured Loans', 'under' => 'loans', 'account_type' => 'liability', 'normal_balance' => 'credit', 'sort' => 22, 'control' => 0),
            array('tally_key' => 'unsecured_loans', 'name' => 'Unsecured Loans', 'under' => 'loans', 'account_type' => 'liability', 'normal_balance' => 'credit', 'sort' => 23, 'control' => 0),
            array('tally_key' => 'current_liabilities', 'name' => 'Current Liabilities', 'under' => '', 'account_type' => 'liability', 'normal_balance' => 'credit', 'sort' => 30, 'control' => 0),
            array('tally_key' => 'duties_taxes', 'name' => 'Duties & Taxes', 'under' => 'current_liabilities', 'account_type' => 'liability', 'normal_balance' => 'credit', 'sort' => 31, 'control' => 0),
            array('tally_key' => 'provisions', 'name' => 'Provisions', 'under' => 'current_liabilities', 'account_type' => 'liability', 'normal_balance' => 'credit', 'sort' => 32, 'control' => 0),
            array('tally_key' => 'sundry_creditors', 'name' => 'Sundry Creditors', 'under' => 'current_liabilities', 'account_type' => 'liability', 'normal_balance' => 'credit', 'sort' => 33, 'control' => 1),
            array('tally_key' => 'fixed_assets', 'name' => 'Fixed Assets', 'under' => '', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 40, 'control' => 0),
            array('tally_key' => 'investments', 'name' => 'Investments', 'under' => '', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 50, 'control' => 0),
            array('tally_key' => 'current_assets', 'name' => 'Current Assets', 'under' => '', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 60, 'control' => 0),
            array('tally_key' => 'bank_accounts', 'name' => 'Bank Accounts', 'under' => 'current_assets', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 61, 'control' => 0),
            array('tally_key' => 'cash_in_hand', 'name' => 'Cash-in-Hand', 'under' => 'current_assets', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 62, 'control' => 0),
            array('tally_key' => 'deposits', 'name' => 'Deposits', 'under' => 'current_assets', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 63, 'control' => 0),
            array('tally_key' => 'loans_advances', 'name' => 'Loans & Advances', 'under' => 'current_assets', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 64, 'control' => 0),
            array('tally_key' => 'stock_in_hand', 'name' => 'Stock-in-Hand', 'under' => 'current_assets', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 65, 'control' => 0),
            array('tally_key' => 'sundry_debtors', 'name' => 'Sundry Debtors', 'under' => 'current_assets', 'account_type' => 'asset', 'normal_balance' => 'debit', 'sort' => 66, 'control' => 1),
            array('tally_key' => 'sales_accounts', 'name' => 'Sales Accounts', 'under' => '', 'account_type' => 'income', 'normal_balance' => 'credit', 'sort' => 70, 'control' => 0),
            array('tally_key' => 'purchase_accounts', 'name' => 'Purchase Accounts', 'under' => '', 'account_type' => 'expense', 'normal_balance' => 'debit', 'sort' => 80, 'control' => 0),
            array('tally_key' => 'direct_income', 'name' => 'Direct Income', 'under' => '', 'account_type' => 'income', 'normal_balance' => 'credit', 'sort' => 90, 'control' => 0),
            array('tally_key' => 'indirect_income', 'name' => 'Indirect Income', 'under' => '', 'account_type' => 'income', 'normal_balance' => 'credit', 'sort' => 100, 'control' => 0),
            array('tally_key' => 'direct_expenses', 'name' => 'Direct Expenses', 'under' => '', 'account_type' => 'expense', 'normal_balance' => 'debit', 'sort' => 110, 'control' => 0),
            array('tally_key' => 'indirect_expenses', 'name' => 'Indirect Expenses', 'under' => '', 'account_type' => 'expense', 'normal_balance' => 'debit', 'sort' => 120, 'control' => 0),
        );
    }
}
