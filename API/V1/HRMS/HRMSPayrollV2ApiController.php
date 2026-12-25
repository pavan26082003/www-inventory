<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\Payroll\StandalonePayrollV2Service;
use Throwable;

/** Canonical standalone Process Payroll compatibility endpoint. No Finance write routes. */
class HRMSPayrollV2ApiController extends HRMSBaseController
{
    public function page()
    {
        if (($login = $this->requireHrmsLogin()) !== true) return $login;
        if ($blocked = $this->requireHrmsPermission('payroll', 'process')) return $blocked;
        try {
            $service = new StandalonePayrollV2Service();
            $month = $service->normalizeMonth($this->request->getGet('month'));
            $data = $service->getPageData($this->getHrmsBrandId(), $month);
            $data['v2_clear_admin'] = $this->isHrmsBrandAdminContext($this->getHrmsContext());
            $data['v2_clear_enabled'] = !empty($data['v2_clear_enabled']) && $data['v2_clear_admin'];
            return $this->renderHrmsPartial('process-payroll', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load standalone Payroll V2.', $e, 500);
        }
    }

    public function action()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) return $blocked;
        if ($blocked = $this->requireHrmsPermission('payroll', 'process')) return $blocked;
        try {
            $service = new StandalonePayrollV2Service();
            $payload = $this->request->getPost() ?: array();
            $requested = (string) ($payload['action'] ?? '');
            if (in_array($requested, array('clear-payroll-preview', 'clear-payroll'), true)) {
                if (!$this->isHrmsBrandAdminContext($this->getHrmsContext())) {
                    return $this->hrmsJsonError('Only an HRMS administrator can clear a payroll run.', 403);
                }
            }
            $result = $service->execute(
                $this->getHrmsBrandId(),
                (string) ($payload['month'] ?? ''),
                (string) ($payload['action'] ?? ''),
                (int) ($payload['run_id'] ?? 0),
                $this->getHrmsUserId(),
                $payload
            );
            return $this->hrmsJsonSuccess($result, (string) ($result['message'] ?? 'Payroll action preview loaded.'));
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }
}
