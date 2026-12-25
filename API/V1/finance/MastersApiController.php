<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Masters\CompanyService;
use App\Services\Finance\Masters\GroupService;
use App\Services\Finance\Masters\LedgerService;

class MastersApiController extends FinanceBaseController
{
    public function groups()
    {
        try {
            $context = $this->requireModule('accounting');
            return $this->ok((new GroupService())->listAll($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveGroup($id = 0)
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.write');
            return $this->ok((new GroupService())->save($context, $this->input(), (int) $id), 'Group saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function ledgers()
    {
        try {
            $context = $this->requireModule('accounting');
            $q = (string) ($this->request->getGet('q') ?? '');
            return $this->ok((new LedgerService())->listAll($context, $q));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function ledgerRules()
    {
        try {
            $this->requireModule('accounting');
            return $this->ok((new LedgerService())->fieldRules((string) ($this->request->getGet('group_code') ?? '')));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveLedger($id = 0)
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.write');
            return $this->ok((new LedgerService())->save($context, $this->input(), (int) $id), 'Ledger saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function applyTemplate()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.write');
            $created = (new CompanyService())->applyTemplate((int) $context['company_id']);
            return $this->ok(array('created' => $created), 'Ledger template applied. Customers, suppliers, and bank accounts were not created.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function subsidiaries()
    {
        try {
            $context = $this->requireModule('accounting');
            $ledgerId = (int) ($this->request->getGet('ledger_id') ?? 0);
            $rows = (new FinanceStore())->all(
                'SELECT ref_name, ref_type, due_date, SUM(debit_amount) AS debit_amount, SUM(credit_amount) AS credit_amount
                 FROM fin_bill_refs WHERE company_id = ? AND ledger_id = ? GROUP BY ref_name, ref_type, due_date ORDER BY ref_name ASC',
                'ii',
                array((int) $context['company_id'], $ledgerId)
            );
            return $this->ok($rows);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}
