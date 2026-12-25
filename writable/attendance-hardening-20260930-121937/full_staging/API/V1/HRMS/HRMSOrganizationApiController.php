<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSOrganizationModel;

class HRMSOrganizationApiController extends HRMSBaseController
{
    protected HRMSOrganizationModel $organizationModel;

    protected array $allowedPages = [
        'company-rules',
        'attendance-settings',
        'attendance-rules',
        'calendar-off-days',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->organizationModel = new HRMSOrganizationModel();
    }

    public function company_rules()
    {
        return $this->page('company-rules');
    }

    public function attendance_rules()
    {
        return $this->page('attendance-rules');
    }

    public function attendance_settings()
    {
        return $this->page('attendance-settings');
    }

    public function calendar_off_days()
    {
        return $this->page('calendar-off-days');
    }

    public function page($page = 'company-rules')
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $page = $this->normalizeHrmsPageKey($page);

        if (!in_array($page, $this->allowedPages, true)) {
            return $this->hrmsHtmlError('Organization rules page not found: ' . $page, 404);
        }

        $permissionError = $this->requireHrmsPermission('organization_rules', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $payload = $this->organizationModel->getOrganizationPageData($brandId, $page);
            $canManage = $this->hasHrmsPermission('organization_rules.manage');
            $canAudit = $this->hasHrmsPermission('organization_rules.audit');

            if (!$canAudit) {
                $payload['audit_logs'] = [];
            }

            $viewData = $this->getHrmsBaseViewData(array_merge([
                'page_title'                       => $page === 'attendance-settings'
                    ? 'Attendance Settings'
                    : ucwords(str_replace('-', ' ', $page)),
                'active_page'                      => $page,
                'module_key'                       => $page === 'attendance-settings'
                    ? 'attendance'
                    : 'organization_rules',
                'organization_endpoints'           => $this->organizationEndpoints(),
                'can_manage_organization_rules'    => $canManage,
                'can_view_organization_rules_audit'=> $canAudit,
            ], $payload));

            return $this->renderHrmsPartial($page, $viewData);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS organization page failed: ' . $e->getMessage());
            return $this->hrmsHtmlException('Unable to load organization rules page: ' . $page, $e, 500);
        }
    }

    public function company_data()
    {
        return $this->jsonPageData('company-rules', 'Company rules loaded.');
    }

    public function attendance_data()
    {
        return $this->jsonPageData('attendance-rules', 'Attendance rules loaded.');
    }

    public function calendar_data()
    {
        return $this->jsonPageData('calendar-off-days', 'Calendar and off-day rules loaded.');
    }

    public function store_rule_set()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $id = $this->organizationModel->saveRuleSet(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->getHrmsUserId()
            );

            if ($id <= 0) {
                return $this->respondFailure('Unable to save rule set. Check required fields.', 422);
            }

            return $this->respondSuccess(['id' => $id], 'Rule set saved successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save rule set failed: ' . $e->getMessage());
            return $this->respondFailure('Unable to save rule set.', 500);
        }
    }

    public function store_rule()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $payload = $this->requestPayload();
            $payload['config'] = $this->collectConfigPayload($payload);

            $id = $this->organizationModel->saveRule(
                $this->getHrmsBrandId(),
                $payload,
                $this->getHrmsUserId()
            );

            if ($id <= 0) {
                return $this->respondFailure('Unable to save rule. Check rule set, rule type, and rule name.', 422);
            }

            return $this->respondSuccess(['id' => $id], 'Rule saved successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save organization rule failed: ' . $e->getMessage());
            return $this->respondFailure('Unable to save rule.', 500);
        }
    }

    public function store_calendar_event()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $id = $this->organizationModel->saveCalendarEvent(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->getHrmsUserId()
            );

            if ($id <= 0) {
                return $this->respondFailure('Unable to save calendar event. Name and date are required.', 422);
            }

            return $this->respondSuccess(['id' => $id], 'Calendar event saved successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save calendar event failed: ' . $e->getMessage());
            return $this->respondFailure('Unable to save calendar event.', 500);
        }
    }

    public function store_profile()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $payload = $this->requestPayload();
            $payload['config'] = $this->collectConfigPayload($payload);

            $id = $this->organizationModel->saveEmployeeAttendanceProfile(
                $this->getHrmsBrandId(),
                $payload,
                $this->getHrmsUserId()
            );

            if ($id <= 0) {
                return $this->respondFailure('Unable to save employee profile. Employee and profile name are required.', 422);
            }

            return $this->respondSuccess(['id' => $id], 'Employee attendance profile saved successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save attendance profile failed: ' . $e->getMessage());
            return $this->respondFailure('Unable to save employee attendance profile.', 500);
        }
    }

    public function rule_status($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        $status = $this->request->getPost('status') ?: 'inactive';
        $ok = $this->organizationModel->changeRuleStatus($this->getHrmsBrandId(), (int) $id, (string) $status, $this->getHrmsUserId());

        return $ok ? $this->respondSuccess([], 'Rule status updated.') : $this->respondFailure('Unable to update rule status.', 422);
    }

    public function rule_set_status($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        $status = $this->request->getPost('status') ?: 'inactive';
        $ok = $this->organizationModel->changeRuleSetStatus($this->getHrmsBrandId(), (int) $id, (string) $status, $this->getHrmsUserId());

        return $ok ? $this->respondSuccess([], 'Rule set status updated.') : $this->respondFailure('Unable to update rule set status.', 422);
    }

    public function calendar_event_status($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        $status = $this->request->getPost('status') ?: 'inactive';
        $ok = $this->organizationModel->changeCalendarEventStatus($this->getHrmsBrandId(), (int) $id, (string) $status, $this->getHrmsUserId());

        return $ok ? $this->respondSuccess([], 'Calendar event status updated.') : $this->respondFailure('Unable to update event status.', 422);
    }

    public function profile_status($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        $payload = $this->requestPayload();
        $status = (string) ($payload['status'] ?? $this->request->getPost('status') ?? 'inactive');
        $ok = $this->organizationModel->changeProfileStatus($this->getHrmsBrandId(), (int) $id, (string) $status, $this->getHrmsUserId());

        return $ok ? $this->respondSuccess([], 'Profile status updated.') : $this->respondFailure('Unable to update profile status.', 422);
    }

    public function debug_organization()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        // added this for role and permission //start
        if (!$this->hasHrmsPermission('*')) {
            return $this->hrmsJsonError('Debug access denied.', 403);
        }
        // end

        $brandId = $this->getHrmsBrandId();
        return $this->hrmsJsonSuccess($this->organizationModel->getOrganizationPageData($brandId, 'company-rules'), 'Organization debug loaded.');
    }

    protected function jsonPageData(string $page, string $message)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('organization_rules', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $data = $this->organizationModel->getOrganizationPageData($this->getHrmsBrandId(), $page);
            if (!$this->hasHrmsPermission('organization_rules.audit')) {
                $data['audit_logs'] = [];
            }
            return $this->hrmsJsonSuccess($data, $message);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS organization json failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load organization rules data.', 500);
        }
    }

    protected function guardManageRequest()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        return $this->requireHrmsPermission('organization_rules', 'manage');
    }

    protected function requestPayload(): array
    {
        $payload = $this->request->getPost();

        if (empty($payload)) {
            $raw = $this->request->getBody();
            $json = json_decode((string) $raw, true);
            if (is_array($json)) {
                $payload = $json;
            }
        }

        return is_array($payload) ? $payload : [];
    }

    protected function collectConfigPayload(array $payload): array
    {
        if (isset($payload['config']) && is_array($payload['config'])) {
            return $payload['config'];
        }

        if (!empty($payload['config_json'])) {
            $decoded = json_decode((string) $payload['config_json'], true);
            return is_array($decoded) ? $decoded : [];
        }

        $config = [];
        foreach ($payload as $key => $value) {
            if (strpos((string) $key, 'config_') === 0) {
                $config[substr((string) $key, 7)] = $value;
            }
        }

        return $config;
    }

    protected function respondSuccess(array $data, string $message)
    {
        if ($this->request->isAJAX()) {
            return $this->hrmsJsonSuccess($data, $message);
        }

        session()->setFlashdata('success', $message);
        return redirect()->back();
    }

    protected function respondFailure(string $message, int $statusCode = 400)
    {
        if ($this->request->isAJAX()) {
            return $this->hrmsJsonError($message, $statusCode);
        }

        session()->setFlashdata('error', $message);
        return redirect()->back()->withInput();
    }

    protected function organizationEndpoints(): array
    {
        return [
            'companyData' => site_url('hrms/admin/organization/company-data'),
            'attendanceData' => site_url('hrms/admin/organization/attendance-data'),
            'calendarData' => site_url('hrms/admin/organization/calendar-data'),
            'ruleSetStore' => site_url('hrms/admin/organization/rule-sets/store'),
            'ruleStore' => site_url('hrms/admin/organization/rules/store'),
            'ruleStatusBase' => site_url('hrms/admin/organization/rules/status'),
            'ruleSetStatusBase' => site_url('hrms/admin/organization/rule-sets/status'),
            'calendarStore' => site_url('hrms/admin/organization/calendar-events/store'),
            'calendarStatusBase' => site_url('hrms/admin/organization/calendar-events/status'),
            'profileStore' => site_url('hrms/admin/organization/profiles/store'),
            'profileStatusBase' => site_url('hrms/admin/organization/profiles/status'),
        ];
    }
}
