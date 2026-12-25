<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Accounting\AccountingEngine;
use App\Services\Finance\Accounting\VoucherEntryService;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Operations\DocumentService;
use App\Services\Finance\Setup\AccountingSetupService;

class VouchersApiController extends FinanceBaseController
{
    public function types()
    {
        try {
            $context = $this->requireModule('accounting');
            $rows = (new FinanceStore())->all(
                'SELECT * FROM fin_voucher_types WHERE company_id = ? ORDER BY name ASC',
                'i',
                array((int) $context['company_id'])
            );
            return $this->ok($rows);
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveType()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.write');
            $input = $this->input();
            $name = trim((string) ($input['name'] ?? ''));
            $base = trim((string) ($input['base_type'] ?? ''));
            $allowed = array('payment', 'receipt', 'contra', 'journal', 'sales', 'purchase', 'credit_note', 'debit_note');
            if ($name === '' || !in_array($base, $allowed, true)) {
                throw new FinanceException('A custom voucher type needs a name and a base transaction type.');
            }
            $store = new FinanceStore();
            $now = $store->now();
            $result = $store->exec(
                'INSERT INTO fin_voucher_types (company_id, system_code, name, abbreviation, base_type, numbering, prefix, suffix, start_number, next_number, fy_reset, branch_specific, requires_approval, entry_modes, is_system, status, created_at, updated_at)
                 VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, 0, ?, ?, ?)',
                'issssssiiiissss',
                array(
                    (int) $context['company_id'],
                    $name,
                    strtoupper(substr(trim((string) ($input['abbreviation'] ?? 'CST')), 0, 12)),
                    $base,
                    (string) ($input['numbering'] ?? 'auto') === 'manual' ? 'manual' : 'auto',
                    (string) ($input['prefix'] ?? ''),
                    (string) ($input['suffix'] ?? ''),
                    max(1, (int) ($input['start_number'] ?? 1)),
                    max(1, (int) ($input['start_number'] ?? 1)),
                    !empty($input['branch_specific']) ? 1 : 0,
                    !empty($input['requires_approval']) ? 1 : 0,
                    'item,accounting',
                    'active',
                    $now,
                    $now,
                )
            );
            return $this->ok(array('id' => (int) $result['id']), 'Voucher type saved. It uses the base type posting rules.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function workspace()
    {
        try {
            $context = $this->requireModule('accounting');
            return $this->ok((new VoucherEntryService())->workspace($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function compose()
    {
        try {
            $context = $this->requireModule('accounting');
            $input = $this->input();
            $action = (string) ($input['action'] ?? 'preview');
            $service = new VoucherEntryService();
            if ($action === 'preview') {
                return $this->ok($service->preview($context, $input));
            }
            if ($action === 'draft' || $action === 'submit') {
                (new AccessService())->requireAbility($context, 'accounting.write');
                return $this->ok($service->save($context, $input, false), 'Draft saved.');
            }
            (new AccessService())->requireAbility($context, 'accounting.post');
            $voucher = $service->save($context, $input, true);
            if (empty($voucher['awaiting_approval'])) {
                (new DocumentService())->reflectPostedVoucher($context, $voucher);
                return $this->ok($voucher, 'Voucher posted.');
            }
            return $this->ok($voucher, 'Submitted for approval. Accounting Setup is set to approval first, so this voucher was not posted.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function numbering()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'settings.manage');
            return $this->ok((new AccountingSetupService())->saveNumbering($context, $this->input()), 'Voucher numbering saved. Later vouchers use this series.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function index()
    {
        try {
            $context = $this->requireModule('accounting');
            return $this->ok((new AccountingEngine())->listVouchers($context, array(
                'base_type' => (string) ($this->request->getGet('base_type') ?? ''),
                'status' => (string) ($this->request->getGet('status') ?? ''),
            )));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $context = $this->requireModule('accounting');
            return $this->ok((new AccountingEngine())->show($context, (int) $id));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function preview()
    {
        try {
            $context = $this->requireModule('accounting');
            return $this->ok((new AccountingEngine())->preview($context, $this->input()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function draft()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.write');
            return $this->ok((new AccountingEngine())->saveDraft($context, $this->input()), 'Draft saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function post()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.post');
            $voucher = (new AccountingEngine())->post($context, $this->input());
            (new DocumentService())->reflectPostedVoucher($context, $voucher);
            return $this->ok($voucher, 'Voucher posted.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function reverse($id = 0)
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.post');
            $input = $this->input();
            $voucher = (new AccountingEngine())->reverse($context, (int) $id, (string) ($input['date'] ?? ''), (string) ($input['reason'] ?? ''));
            (new DocumentService())->reflectPostedVoucher($context, $voucher);
            return $this->ok($voucher, 'Reversal posted.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}
