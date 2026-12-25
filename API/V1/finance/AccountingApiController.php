<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Models\Finance\CompanyModel;
use App\Services\Finance\Access\AccessService;
use App\Services\Finance\Masters\CompanyService;

class AccountingApiController extends FinanceBaseController
{
    public function gateway()
    {
        try {
            $context = $this->requireModule('accounting');
            $company = (new CompanyModel())->find((int) $context['company_id']);
            $years = (new CompanyModel())->years((int) $context['company_id']);
            $current = null;
            foreach ($years as $year) {
                if ((int) $year['is_current'] === 1 || (int) ($context['financial_year_id'] ?? 0) === (int) $year['id']) {
                    $current = $year;
                }
            }
            $groups = (new CompanyService())->seedGroups((int) $context['company_id']);
            return $this->ok(array(
                'company' => $company['display_name'] ?? '',
                'books_status' => $company['books_status'] ?? 'open',
                'financial_year' => $current,
                'branch' => (string) ($context['active_branch_id'] ?? ''),
                'branch_scope' => (string) ($context['branch_scope'] ?? ''),
                'predefined_groups' => $groups,
                'valuation_method' => 'weighted_average',
            ));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function periods()
    {
        try {
            $context = $this->requireModule('accounting');
            $yearId = (int) ($this->request->getGet('financial_year_id') ?? 0);
            $years = (new CompanyModel())->years((int) $context['company_id']);
            if ($yearId <= 0 && $years) {
                $yearId = (int) $years[0]['id'];
            }
            return $this->ok(array(
                'years' => $years,
                'periods' => (new CompanyModel())->periods((int) $context['company_id'], $yearId),
            ));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function lockPeriod()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.approve');
            $input = $this->input();
            (new CompanyModel())->lockPeriod((int) $context['company_id'], (int) ($input['period_id'] ?? 0), !empty($input['locked']) ? 'locked' : 'open');
            return $this->ok(array(), 'Accounting period updated.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function closeYear()
    {
        try {
            $context = $this->requireModule('accounting');
            (new AccessService())->requireAbility($context, 'accounting.approve');
            $input = $this->input();
            $yearId = (int) ($input['financial_year_id'] ?? 0);
            (new CompanyModel())->setYearStatus((int) $context['company_id'], $yearId, 'closed', 0);
            $company = (new CompanyModel())->find((int) $context['company_id']);
            $start = (new CompanyService())->financialYearStart(date('Y-m-d', strtotime('+1 year')));
            (new CompanyService())->seedYear((int) $company['id'], $start);
            return $this->ok(array(), 'Financial year closed. The next year is ready for opening balances.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}
