<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Setup\AccountingSetupService;
use App\Services\Finance\Setup\FinanceSetupService;

class SetupApiController extends FinanceBaseController
{
    public function finance()
    {
        try {
            $context = $this->requireModule('finance');
            return $this->ok((new FinanceSetupService())->read($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveFinance()
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'settings.manage');
            return $this->ok((new FinanceSetupService())->save($context, $this->input()), 'Finance Setup saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function accounting()
    {
        try {
            $context = $this->requireModule('accounting');
            return $this->ok((new AccountingSetupService())->read($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveAccounting()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'settings.manage');
            return $this->ok((new AccountingSetupService())->save($context, $this->input()), 'Accounting Setup saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}
