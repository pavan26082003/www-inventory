<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceTaxStatutoryRuleModel;

/**
 * FinanceTaxRulesController
 * Dynamic GST/TDS/PF/ESI/Professional Tax rule settings endpoints.
 * PHP 7.4.33 compatible.
 */
class FinanceTaxRulesController extends Finance_BaseController
{
    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $context = $this->getFinanceContext();
            $companyId = $this->resolveCompanyId($context);
            $userId = (int) ($context['finance_user_id'] ?? 0);

            $model = new FinanceTaxStatutoryRuleModel();
            $model->ensureInstalled($companyId, $userId > 0 ? $userId : null);

            $data = $model->getData($companyId);
            $data['company_id'] = $companyId;
            $data['branch_id'] = (int) ($context['branch_id'] ?? 0);

            return $this->financeJsonSuccess($data, 'Tax and statutory rules loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance tax rules data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load tax/statutory rules: ' . $e->getMessage(), 500);
        }
    }

    public function save()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $context = $this->getFinanceContext();
            $companyId = $this->resolveCompanyId($context);
            $branchId = (int) ($context['branch_id'] ?? 0);
            $userId = (int) ($context['finance_user_id'] ?? 0);

            $model = new FinanceTaxStatutoryRuleModel();
            $model->ensureInstalled($companyId, $userId > 0 ? $userId : null);
            $rule = $model->saveRule($companyId, $payload, $userId > 0 ? $userId : null, $branchId > 0 ? $branchId : null);

            return $this->financeJsonSuccess(array(
                'rule' => $rule,
                'rules_data' => $model->getData($companyId),
            ), 'Tax/statutory rule saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance tax rules save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save tax/statutory rule: ' . $e->getMessage(), 422);
        }
    }

    public function delete($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'delete');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $context = $this->getFinanceContext();
            $companyId = $this->resolveCompanyId($context);
            $userId = (int) ($context['finance_user_id'] ?? 0);

            $model = new FinanceTaxStatutoryRuleModel();
            $model->ensureInstalled($companyId, $userId > 0 ? $userId : null);
            $model->deactivateRule($companyId, (int) $id, $userId > 0 ? $userId : null);

            return $this->financeJsonSuccess(array(
                'rules_data' => $model->getData($companyId),
            ), 'Tax/statutory rule deactivated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance tax rules deactivate failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to deactivate rule: ' . $e->getMessage(), 422);
        }
    }

    public function apply()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        try {
            $context = $this->getFinanceContext();
            $companyId = $this->resolveCompanyId($context);
            $module = strtolower(trim((string) ($payload['module'] ?? '')));
            $tab = strtolower(trim((string) ($payload['tab'] ?? '')));

            if ($module === '') {
                return $this->financeJsonError('Module is required for tax calculation.', 422);
            }

            $service = new \App\Services\finance\FinanceStatutoryTaxApplicationService();
            $result = $service->calculateForModule($companyId, $module, $tab, $payload);

            return $this->financeJsonSuccess($result, 'Statutory taxes calculated from company setup rules.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance tax rules apply failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to apply statutory taxes: ' . $e->getMessage(), 422);
        }
    }

    public function preview()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $permissionCheck = $this->requireFinancePermission('company-setup', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        try {
            $context = $this->getFinanceContext();
            $companyId = $this->resolveCompanyId($context);
            $userId = (int) ($context['finance_user_id'] ?? 0);

            $model = new FinanceTaxStatutoryRuleModel();
            $model->ensureInstalled($companyId, $userId > 0 ? $userId : null);
            $preview = $model->calculatePreview($companyId, $payload);

            return $this->financeJsonSuccess($preview, 'Tax/statutory preview calculated.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance tax rules preview failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to calculate preview: ' . $e->getMessage(), 422);
        }
    }

    protected function resolveCompanyId(array $context)
    {
        $companyId = (int) ($context['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = (int) ($context['company_hint_id'] ?? 0);
        }
        if ($companyId <= 0) {
            $companyId = 1;
        }
        return $companyId;
    }
}
