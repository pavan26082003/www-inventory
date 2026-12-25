<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceSettingsModel;

/**
 * FinanceSettingsController
 * DB API for FinCore Settings / Preferences.
 * PHP 7.4.33 compatible.
 */
class FinanceSettingsController extends Finance_BaseController
{
    private $settingsModel;

    public function __construct()
    {
        parent::__construct();
        $this->settingsModel = new FinanceSettingsModel();
    }


    public function shell()
    {
        try {
            $companyId = $this->getFinanceCompanyId();
            if ($companyId <= 0) {
                $companyId = 1;
            }

            $settings = $this->settingsModel->getShellSettings($companyId);

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'application/json')
                ->setJSON(array(
                    'success' => true,
                    'data' => array(
                        'company_id' => $companyId,
                        'settings' => $settings,
                    ),
                    'message' => 'Website settings loaded from database.',
                ));
        } catch (\Throwable $e) {
            return $this->response
                ->setStatusCode(500)
                ->setHeader('Content-Type', 'application/json')
                ->setJSON(array(
                    'success' => false,
                    'message' => 'Unable to load website settings: ' . $e->getMessage(),
                ));
        }
    }

    public function data()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('settings', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $companyId = (int) $this->request->getGet('company_id');
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        $filters = array(
            'period' => (string) $this->request->getGet('period'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'detail_key' => (string) $this->request->getGet('detail_key'),
        );

        try {
            $data = $this->settingsModel->getPageData($companyId, $this->getFinanceUserId(), $filters);
            return $this->financeJsonSuccess($data, 'Settings loaded from database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Settings data failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to load Settings data: ' . $e->getMessage(), 500);
        }
    }

    public function save()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        if (!$this->canAccessFinancePage('settings', 'edit')
            && !$this->isFinanceAdminContext()
            && !$this->canAccessFinancePage('settings', 'view')) {
            return $this->financeJsonError('Forbidden: your Finance role does not have permission to save settings.', 403);
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->settingsModel->saveSettings($companyId, $this->getFinanceUserId(), $payload);
            if (empty($result['success'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'Unable to save Settings.'), 400, $result);
            }
            $result['settings'] = $this->settingsModel->getShellSettings($companyId);
            $result['page'] = $this->settingsModel->getPageData($companyId, $this->getFinanceUserId(), array('period' => 'all'));
            return $this->financeJsonSuccess($result, 'Settings saved to database.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Settings save failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to save Settings: ' . $e->getMessage(), 500);
        }
    }

    public function reset()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        if (!$this->canAccessFinancePage('settings', 'edit')
            && !$this->isFinanceAdminContext()
            && !$this->canAccessFinancePage('settings', 'view')) {
            return $this->financeJsonError('Forbidden: your Finance role does not have permission to reset settings.', 403);
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $result = $this->settingsModel->resetSettings($companyId, $this->getFinanceUserId());
            $result['settings'] = $this->settingsModel->getShellSettings($companyId);
            $result['page'] = $this->settingsModel->getPageData($companyId, $this->getFinanceUserId(), array('period' => 'all'));
            return $this->financeJsonSuccess($result, 'Settings reset to database defaults.');
        } catch (\Throwable $e) {
            log_message('error', 'Finance Settings reset failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to reset Settings: ' . $e->getMessage(), 500);
        }
    }
}
