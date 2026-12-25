<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSPerformanceRulesModel;
use Throwable;

/**
 * Performance rules settings (Work Hive + Appraisals scoring).
 */
class HRMSPerformanceRulesApiController extends HRMSBaseController
{
    protected $rulesModel;

    public function __construct()
    {
        parent::__construct();
        $this->rulesModel = new HRMSPerformanceRulesModel();
    }

    public function performance_rules()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requirePerformanceRulesAccess();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $data = $this->rulesModel->getPageData($brandId);
            $data['endpoints'] = $this->endpoints();

            return $this->renderHrmsPartial('performance-rules', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load performance rules.', $e, 500);
        }
    }

    public function data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requirePerformanceRulesAccess();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            return $this->hrmsJsonSuccess(
                $this->rulesModel->getPageData($this->getHrmsBrandId()),
                'Performance rules loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requirePerformanceRulesManage();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $rules = $this->rulesModel->saveRules(
                $this->getHrmsBrandId(),
                $this->currentHrmsUserId(),
                $payload
            );

            return $this->hrmsJsonSuccess(['rules' => $rules], 'Performance rules saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    protected function endpoints(): array
    {
        return [
            'data' => site_url('hrms/admin/performance-rules/data'),
            'save' => site_url('hrms/admin/performance-rules/save'),
        ];
    }

    protected function requestPayload(): array
    {
        $payload = $this->request->getPost();
        if (!is_array($payload) || empty($payload)) {
            $raw = $this->request->getBody();
            $decoded = json_decode((string) $raw, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        return is_array($payload) ? $payload : [];
    }

    protected function requirePerformanceRulesAccess()
    {
        if ($this->hasAnyHrmsPermission(['settings.view', 'settings.manage', 'work_hive.sync', 'work_hive.approve', 'appraisals.manage'])) {
            return null;
        }

        return $this->requireAnyHrmsPermission(
            ['settings.view', 'settings.manage', 'work_hive.sync', 'work_hive.approve', 'appraisals.manage'],
            'Forbidden: your HRMS role cannot view performance rules.'
        );
    }

    protected function requirePerformanceRulesManage()
    {
        if ($this->hasAnyHrmsPermission(['settings.manage', 'work_hive.sync', 'appraisals.manage'])) {
            return null;
        }

        return $this->requireAnyHrmsPermission(
            ['settings.manage', 'work_hive.sync', 'appraisals.manage'],
            'Forbidden: your HRMS role cannot update performance rules.'
        );
    }
}
