<?php

namespace Api\V1\HRMS\Appraisals;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\Appraisals\AppraisalBaseModel;
use App\Models\HRMS\HRMSPerformanceRulesModel;

/**
 * Shared controller infrastructure for the five Appraisals workspaces.
 *
 * Final split architecture: shared controller helpers use AppraisalBaseModel only.
 * Each workspace controller owns its dedicated domain models/services; the legacy
 * HRMSAppraisalsModel is no longer constructed by active Appraisals controllers.
 */
abstract class AppraisalsBaseApiController extends HRMSBaseController
{
    /** @var AppraisalBaseModel */
    protected $appraisalsModel;

    public function __construct()
    {
        parent::__construct();
        $this->appraisalsModel = new AppraisalBaseModel();
    }

    protected function approvalDeskFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array(
            'assignment_id' => isset($payload['assignment_id']) ? (int) $payload['assignment_id'] : 0,
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'level' => isset($payload['level']) ? trim((string) $payload['level']) : 'all',
            'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
        );
    }

    protected function finalResultsFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array(
            'result_id' => isset($payload['result_id']) ? (int) $payload['result_id'] : 0,
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
        );
    }

    protected function calibrationFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array(
            'calibration_id' => isset($payload['calibration_id']) ? (int) $payload['calibration_id'] : 0,
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
        );
    }

    protected function teamReviewFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array(
            'assignment_id' => isset($payload['assignment_id']) ? (int) $payload['assignment_id'] : 0,
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
        );
    }

    protected function selfReviewFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array('assignment_id' => isset($payload['assignment_id']) ? (int) $payload['assignment_id'] : 0);
    }

    protected function cycleFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array('q' => isset($payload['q']) ? trim((string) $payload['q']) : '', 'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all', 'cycle_type' => isset($payload['cycle_type']) ? trim((string) $payload['cycle_type']) : 'all', 'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0);
    }

    protected function templateFilters(): array
    {
        $get = $this->request->getGet();
        $payload = is_array($get) ? $get : array();

        return array(
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'question_type' => isset($payload['question_type']) ? trim((string) $payload['question_type']) : 'all',
            'template_id' => isset($payload['template_id']) ? (int) $payload['template_id'] : 0,
        );
    }

    protected function requestMeta(): array
    {
        $agent = $this->request->getUserAgent();
        return array(
            'ip_address' => $this->request->getIPAddress(),
            'user_agent' => $agent ? $agent->getAgentString() : '',
        );
    }

    protected function requestPayload(): array
    {
        $post = $this->request->getPost();
        if (is_array($post) && !empty($post)) {
            return $post;
        }

        $raw = $this->request->getBody();
        $json = json_decode((string) $raw, true);
        if (is_array($json)) {
            return $json;
        }

        return array();
    }

    protected function requireAppraisalsAccess()
    {
        if ($this->hasAnyHrmsPermission(array('appraisals.view', 'appraisals.manage', 'appreciation.view'))) {
            return null;
        }

        $context = $this->getHrmsContext();
        if ((int) ($context['hrms_user_id'] ?? 0) > 0) {
            return null;
        }

        return $this->requireAnyHrmsPermission(
            array('appraisals.view', 'appraisals.manage', 'appreciation.view'),
            'Forbidden: your HRMS role does not have permission to view appraisals.'
        );
    }

    protected function leaderboardFilters()
    {
        $get = $this->request->getGet();
        $post = $this->request->getPost();
        $payload = is_array($get) ? $get : [];

        if (is_array($post) && !empty($post)) {
            $payload = array_merge($payload, $post);
        }

        if (empty($payload)) {
            $raw = $this->request->getBody();
            $json = json_decode((string) $raw, true);
            if (is_array($json)) {
                $payload = $json;
            }
        }

        $defaultMonth = isset($payload['period_month']) && $payload['period_month'] !== ''
            ? trim((string) $payload['period_month'])
            : $this->appraisalsModel->getLatestAvailableMonth($this->getHrmsBrandId());

        $rulesModel = new HRMSPerformanceRulesModel();
        $defaultPeriodType = (string) ($rulesModel->getRulesForBrand($this->getHrmsBrandId())['default_appraisal_period_type'] ?? 'monthly');

        return [
            'period_type' => isset($payload['period_type']) && $payload['period_type'] !== ''
                ? trim((string) $payload['period_type'])
                : $defaultPeriodType,
            'period_month' => $defaultMonth,
            'period_year' => isset($payload['period_year']) ? trim((string) $payload['period_year']) : date('Y'),
            'quarter' => isset($payload['quarter']) ? (int) $payload['quarter'] : 0,
            'half' => isset($payload['half']) ? (int) $payload['half'] : 0,
            'period_start' => isset($payload['period_start']) ? trim((string) $payload['period_start']) : '',
            'period_end' => isset($payload['period_end']) ? trim((string) $payload['period_end']) : '',
            'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['branch_id'] ?? ''),
            'department_id' => isset($payload['department_id']) ? (int) $payload['department_id'] : 0,
            'designation_id' => isset($payload['designation_id']) ? (int) $payload['designation_id'] : 0,
            'category' => isset($payload['category']) ? trim((string) $payload['category']) : 'overall',
            'top_count' => isset($payload['top_count']) ? (int) $payload['top_count'] : 25,
        ];
    }

}
