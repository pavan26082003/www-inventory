<?php

namespace App\Services\Finance\Masters;

use App\Models\Finance\CompanyModel;
use App\Models\Finance\FinanceStore;
use App\Models\Finance\Masters\GroupModel;
use App\Models\Finance\Masters\LedgerModel;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Money;

class LedgerService
{
    /** @var LedgerModel */
    protected $ledgers;
    /** @var GroupModel */
    protected $groups;
    /** @var CompanyModel */
    protected $companies;

    public function __construct(FinanceStore $store = null)
    {
        $store = $store ?: new FinanceStore();
        $this->ledgers = new LedgerModel($store);
        $this->groups = new GroupModel($store);
        $this->companies = new CompanyModel($store);
    }

    public function listAll(array $context, $query = '')
    {
        $rows = $this->ledgers->listAll((int) $context['company_id'], $query);
        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->present($row);
        }
        return $out;
    }

    public function save(array $context, array $input, $id = 0)
    {
        $companyId = (int) $context['company_id'];
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new FinanceException('Ledger name is required.');
        }
        $group = $this->groups->find($companyId, (int) ($input['group_id'] ?? 0));
        if (!$group || (string) $group['status'] !== 'active') {
            throw new FinanceException('Select an active group for this ledger.');
        }
        $kind = $this->kindForGroup((string) ($group['system_code'] ?? ''), (string) ($input['ledger_kind'] ?? ''));
        $party = (string) ($input['party_type'] ?? 'none');
        if ($kind === 'customer') {
            $party = 'customer';
        } elseif ($kind === 'supplier') {
            $party = 'supplier';
        } elseif (!in_array($party, array('none', 'customer', 'supplier'), true)) {
            $party = 'none';
        }
        $billWise = !empty($input['bill_wise']) || in_array($kind, array('customer', 'supplier'), true) ? 1 : 0;
        $row = array(
            'group_id' => (int) $group['id'],
            'name' => $name,
            'code' => trim((string) ($input['code'] ?? '')),
            'alias_name' => trim((string) ($input['alias'] ?? ($input['alias_name'] ?? ''))),
            'nature' => (string) $group['nature'],
            'opening_balance' => Money::norm($input['opening_balance'] ?? '0'),
            'opening_side' => (string) ($input['opening_side'] ?? '') === 'credit' ? 'credit' : 'debit',
            'bill_wise' => $billWise,
            'credit_period_days' => max(0, (int) ($input['credit_period_days'] ?? 0)),
            'credit_limit' => Money::norm($input['credit_limit'] ?? '0'),
            'gst_applicable' => !empty($input['gst_applicable']) ? 1 : 0,
            'gstin' => strtoupper(trim((string) ($input['gstin'] ?? ''))),
            'tds_applicable' => !empty($input['tds_applicable']) ? 1 : 0,
            'currency_code' => strtoupper(trim((string) ($input['currency_code'] ?? 'INR'))) ?: 'INR',
            'bank_name' => $kind === 'bank' ? trim((string) ($input['bank_name'] ?? '')) : '',
            'bank_account_no' => $kind === 'bank' ? trim((string) ($input['bank_account_no'] ?? '')) : '',
            'bank_ifsc' => $kind === 'bank' ? strtoupper(trim((string) ($input['bank_ifsc'] ?? ''))) : '',
            'party_type' => $party,
            'ledger_kind' => $kind,
            'cost_centre' => !empty($input['cost_centre']) ? 1 : 0,
            'description' => trim((string) ($input['description'] ?? '')),
            'status' => (isset($input['status']) && (string) $input['status'] === 'inactive') ? 'inactive' : 'active',
        );
        $id = (int) $id;
        if ($id > 0) {
            $current = $this->ledgers->find($companyId, $id);
            if (!$current) {
                throw new FinanceException('Ledger was not found.', 404);
            }
            if ((int) $current['is_system'] === 1) {
                throw new FinanceException('System ledgers are protected.');
            }
            $used = $this->ledgers->postedUsage($companyId, $id);
            if ($used > 0) {
                $row['group_id'] = (int) $current['group_id'];
                $row['opening_balance'] = (string) $current['opening_balance'];
                $row['opening_side'] = (string) $current['opening_side'];
                if ((string) $row['status'] === 'inactive') {
                    throw new FinanceException('A ledger used by posted vouchers cannot be deactivated.');
                }
            }
            $duplicate = $this->ledgers->findByName($companyId, $name);
            if ($duplicate && (int) $duplicate['id'] !== $id) {
                throw new FinanceException('A ledger with this name already exists.');
            }
            $this->ledgers->update($companyId, $id, $row);
        } else {
            if ($this->ledgers->findByName($companyId, $name)) {
                throw new FinanceException('A ledger with this name already exists.');
            }
            $row['company_id'] = $companyId;
            $row['system_code'] = null;
            $row['is_system'] = 0;
            $id = $this->ledgers->insert($row);
        }
        $this->companies->audit($companyId, (string) ($context['active_branch_id'] ?? ''), (int) ($context['user_id'] ?? 0), 'ledger_save', 'ledger', $id, $name);
        return $this->present($this->ledgers->find($companyId, $id));
    }

    public function fieldRules($groupCode)
    {
        $kind = $this->kindForGroup((string) $groupCode, '');
        return array(
            'ledger_kind' => $kind,
            'show_bank' => $kind === 'bank',
            'show_party' => in_array($kind, array('customer', 'supplier'), true),
            'show_bill_wise' => in_array($kind, array('customer', 'supplier', 'general'), true),
            'show_gst' => in_array($kind, array('customer', 'supplier', 'income', 'expense', 'tax'), true),
            'default_bill_wise' => in_array($kind, array('customer', 'supplier'), true),
        );
    }

    public function kindForGroup($groupCode, $requested)
    {
        $map = array(
            'BANK_ACCOUNTS' => 'bank',
            'BANK_OD' => 'bank',
            'CASH_IN_HAND' => 'cash',
            'SUNDRY_DEBTORS' => 'customer',
            'SUNDRY_CREDITORS' => 'supplier',
            'DUTIES_TAXES' => 'tax',
            'SALES_ACCOUNTS' => 'income',
            'DIRECT_INCOMES' => 'income',
            'INDIRECT_INCOMES' => 'income',
            'PURCHASE_ACCOUNTS' => 'expense',
            'DIRECT_EXPENSES' => 'expense',
            'INDIRECT_EXPENSES' => 'expense',
            'FIXED_ASSETS' => 'asset',
            'STOCK_IN_HAND' => 'stock',
            'CAPITAL_ACCOUNT' => 'capital',
            'RESERVES_SURPLUS' => 'capital',
            'LOANS_LIABILITY' => 'loan',
            'SECURED_LOANS' => 'loan',
            'UNSECURED_LOANS' => 'loan',
        );
        if (isset($map[$groupCode])) {
            return $map[$groupCode];
        }
        $allowed = array('general', 'cash', 'bank', 'customer', 'supplier', 'tax', 'income', 'expense', 'asset', 'stock', 'capital', 'loan', 'salary', 'statutory', 'pl');
        return in_array($requested, $allowed, true) ? $requested : 'general';
    }

    public function present($row)
    {
        if (!$row) {
            return null;
        }
        $row['id'] = (int) $row['id'];
        $row['group_id'] = (int) $row['group_id'];
        $row['opening_balance'] = Money::norm($row['opening_balance']);
        $row['credit_limit'] = Money::norm($row['credit_limit']);
        $row['is_system'] = (int) $row['is_system'];
        $row['bill_wise'] = (int) $row['bill_wise'];
        return $row;
    }
}
