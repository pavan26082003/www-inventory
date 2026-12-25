<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSDashboardModel;

/**
 * HRMSDashboardApiController
 *
 * Dedicated DB-driven dashboard controller.
 * Keeps HRMS_Controller as the admin shell / SPA fallback only.
 * PHP 7.4 compatible.
 */
class HRMSDashboardApiController extends HRMSBaseController
{
    protected HRMSDashboardModel $dashboardModel;

    public function __construct()
    {
        parent::__construct();
        $this->dashboardModel = new HRMSDashboardModel();
    }

    public function dashboard()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

      
       

        try {
            $dashboardData = $this->dashboardModel->getDashboardData($this->getHrmsContext());

            $viewData = $this->getHrmsBaseViewData(array(
                'page_title' => 'Dashboard',
                'active_page' => 'dashboard',
                'module_key' => 'dashboard',
                'dashboard_data' => $dashboardData,
                'dashboardRange' => $dashboardData['range_label'] ?? '',
                'kpis' => $dashboardData['kpis'] ?? array(),
                'quickActions' => $dashboardData['quick_actions'] ?? array(),
                'requestActions' => $dashboardData['request_actions'] ?? array(),
                'leaveRequests' => $dashboardData['leave_requests'] ?? array(),
                'corrections' => $dashboardData['corrections'] ?? array(),
                'activities' => $dashboardData['activities'] ?? array(),
                'trend' => $dashboardData['trend'] ?? array(),
                'absence' => $dashboardData['absence'] ?? array(),
            ));

            return $this->renderHrmsPartial('dashboard', $viewData);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS dashboard page failed: ' . $e->getMessage());
            return $this->hrmsHtmlException('Unable to load dashboard.', $e, 500);
        }
    }

    public function data()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(array('dashboard.view'));
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $dashboardData = $this->dashboardModel->getDashboardData($this->getHrmsContext());
            return $this->hrmsJsonSuccess($dashboardData, 'Dashboard data loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS dashboard data failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load dashboard data.', 500);
        }
    }

    public function summary()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireAnyHrmsPermission(array('dashboard.view'));
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $summary = $this->dashboardModel->getSummary($this->getHrmsContext());
            return $this->hrmsJsonSuccess($summary, 'Dashboard summary loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS dashboard summary failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load dashboard summary.', 500);
        }
    }
}
