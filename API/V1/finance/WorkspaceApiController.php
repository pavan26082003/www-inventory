<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Operations\WorkspaceService;

class WorkspaceApiController extends FinanceBaseController
{
    public function budgets()
    {
        try {
            $context = $this->requireModule('finance');
            return $this->ok((new WorkspaceService())->budgets($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveBudget()
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'finance.write');
            return $this->ok((new WorkspaceService())->saveBudget($context, $this->input()), 'Budget saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function approvals()
    {
        try {
            $context = $this->requireModule('finance');
            return $this->ok((new WorkspaceService())->approvals($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function decideApproval($id = 0)
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'finance.post');
            $input = $this->input();
            return $this->ok(
                (new WorkspaceService())->decideApproval($context, (int) $id, (string) ($input['status'] ?? ''), (string) ($input['note'] ?? '')),
                'Approval updated.'
            );
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function timesheets()
    {
        try {
            $context = $this->requireModule('finance');
            return $this->ok((new WorkspaceService())->timesheets($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveTimesheet()
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'finance.write');
            return $this->ok((new WorkspaceService())->saveTimesheet($context, $this->input()), 'Timesheet saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function costCentres()
    {
        try {
            $context = $this->requireModule('finance');
            return $this->ok((new WorkspaceService())->costCentres($context));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveCostCentre()
    {
        try {
            $context = $this->requireModule('finance');
            (new AccessService())->requireAbility($context, 'finance.write');
            return $this->ok((new WorkspaceService())->saveCostCentre($context, $this->input()), 'Cost centre saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function notifications()
    {
        try {
            return $this->ok((new WorkspaceService())->notifications($this->financeContext()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}
