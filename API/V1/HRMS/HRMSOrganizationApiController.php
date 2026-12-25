<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSOrganizationModel;
use App\Services\HRMS\Attendance\AttendanceApprovalPolicyService;
use App\Services\HRMS\Attendance\AttendanceConfigAuthorityService;
use App\Services\HRMS\Attendance\AttendanceConfigInitializerService;
use App\Services\HRMS\Attendance\AttendanceConfigTemplateCatalogue;
use App\Services\HRMS\Attendance\AttendanceFinancialRuleService;
use App\Services\HRMS\Attendance\EmployeeAttendanceSetupService;

class HRMSOrganizationApiController extends HRMSBaseController
{
    protected HRMSOrganizationModel $organizationModel;
    protected EmployeeAttendanceSetupService $employeeAttendanceSetup;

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
        $this->employeeAttendanceSetup = new EmployeeAttendanceSetupService();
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
        // V1 settings.php retired: canonical Attendance Settings is the V2 workspace.
        return $this->renderAttendanceSettingsWorkspace('attendance-settings');
    }

    public function attendance_settings_v2()
    {
        // Legacy hash #attendance-settings-v2 kept as a bookmark alias.
        return $this->renderAttendanceSettingsWorkspace('attendance-settings-v2');
    }

    protected function renderAttendanceSettingsWorkspace(string $activePage = 'attendance-settings')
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
            $authority = $this->companyConfigAuthority();
            $bootstrap = $this->bootstrapCompanyDefaults($authority);
            $data = $this->organizationModel->getOrganizationPageData($this->getHrmsBrandId(), 'attendance-settings');
            unset($data['audit_logs']);
            return $this->renderHrmsPartial('attendance/settings-v2/index', $this->getHrmsBaseViewData(array_merge($data, array(
                'page_title' => 'Attendance Settings',
                'active_page' => $activePage,
                'module_key' => 'attendance',
                'organization_endpoints' => $this->organizationEndpoints(),
                // One server-side decision for every company-level configuration control.
                // The selected branch is navigation only and never influences it.
                // Permission only: per-employee setup stays available to branch-limited managers.
                'can_manage_organization_rules' => $this->canAccessHrmsModule('organization_rules', 'manage'),
                'av2_defaults_manage' => $authority['can_manage'],
                'av2_shared_policy_manage' => $authority['can_manage'],
                'av2_authority' => $authority,
                'av2_defaults_bootstrap' => $bootstrap,
            ))));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Attendance Settings load failed: ' . $e->getMessage());
            error_log('[HRMS][attendance-settings] load failed: ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . basename($e->getFile()) . ':' . $e->getLine());
            return $this->hrmsHtmlError('Unable to load Attendance Settings. No sample configuration will be substituted.', 500);
        }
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

    public function effective_attendance_setup()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('organization_rules', 'view');
        if ($permissionError) {
            return $permissionError;
        }

        $userId = (int) ($this->request->getGet('user_id') ?? 0);
        $date = trim((string) ($this->request->getGet('date') ?? date('Y-m-d')));
        if ($userId <= 0) {
            return $this->hrmsJsonError('Select an employee to inspect Attendance setup.', 422);
        }

        try {
            $data = $this->organizationModel->getEffectiveAttendanceSetup(
                $this->getHrmsBrandId(),
                $userId,
                $date
            );
            if (empty($data)) {
                return $this->hrmsJsonError('Employee Attendance setup could not be resolved.', 404);
            }
            return $this->hrmsJsonSuccess($data, 'Effective Attendance setup loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS effective attendance setup failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to resolve effective Attendance setup.', 500);
        }
    }


    public function store_shift()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $id = $this->organizationModel->saveShiftTemplate(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->getHrmsUserId()
            );
            if ($id <= 0) {
                return $this->respondFailure('Shift name and valid start/end times are required.', 422);
            }
            return $this->respondSuccess(['id' => $id], 'Shift saved successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save shift failed: ' . $e->getMessage());
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to save shift.', 422);
        }
    }

    public function shift_status($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $payload = $this->requestPayload();
            $status = (string) ($payload['status'] ?? 'inactive');
            $ok = $this->organizationModel->changeShiftTemplateStatus(
                $this->getHrmsBrandId(),
                (int) $id,
                $status,
                $this->getHrmsUserId()
            );
            if (!$ok) {
                return $this->respondFailure('Shift was not found.', 404);
            }
            return $this->respondSuccess([], 'Shift status updated.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS shift status failed: ' . $e->getMessage());
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to update shift status.', 422);
        }
    }

    public function store_shift_assignment()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $id = $this->organizationModel->saveShiftScopeAssignment(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->getHrmsUserId()
            );
            if ($id <= 0) {
                return $this->respondFailure('Unable to save shift assignment.', 422);
            }
            return $this->respondSuccess(['id' => $id], 'Shift assignment saved successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save shift assignment failed: ' . $e->getMessage());
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to save shift assignment.', 422);
        }
    }

    public function shift_assignment_status($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $payload = $this->requestPayload();
            $status = (string) ($payload['status'] ?? 'inactive');
            $ok = $this->organizationModel->changeShiftScopeAssignmentStatus(
                $this->getHrmsBrandId(),
                (int) $id,
                $status,
                $this->getHrmsUserId()
            );
            if (!$ok) {
                return $this->respondFailure('Shift assignment was not found.', 404);
            }
            return $this->respondSuccess([], 'Shift assignment status updated.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS shift assignment status failed: ' . $e->getMessage());
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to update shift assignment.', 422);
        }
    }

    public function store_attendance_policy()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }

        try {
            $payload = $this->requestPayload();
            $payload['config'] = $this->collectConfigPayload($payload);
            if (isset($payload['weekly_off_action'])) {
                if (($payload['rule_type'] ?? '') !== 'weekly_off_policy' || !in_array($payload['weekly_off_action'], array('save_draft','activate'), true)) throw new \RuntimeException('Invalid weekly-off draft action.');
                $saved = (new AttendanceConfigInitializerService())->saveWeeklyDraft($this->getHrmsBrandId(), $payload, $this->getHrmsUserId());
                return $this->respondSuccess($saved, $payload['weekly_off_action'] === 'activate' ? 'Weekly-off policy activated for the selected effective date.' : 'Weekly-off draft saved. Attendance is unchanged.');
            }
            $saved = $this->organizationModel->saveAttendancePolicyDefinition(
                $this->getHrmsBrandId(),
                $payload,
                $this->getHrmsUserId()
            );
            return $this->respondSuccess($saved, 'Attendance setting saved successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS simplified Attendance policy save failed: ' . $e->getMessage());
            return $this->respondFailure(
                $e instanceof \RuntimeException ? $e->getMessage() : 'Unable to save Attendance setting.',
                422
            );
        }
    }

    public function store_v2_shared_policy()
    {
        $guard = $this->guardManageRequest();
        if ($guard) return $guard;
        try {
            $p = $this->requestPayload();
            $brand = $this->getHrmsBrandId();
            $type = (string) ($p['rule_type'] ?? '');
            if ($type === 'custom_leave_type') {
                $action = (string) ($p['leave_action'] ?? 'save_draft');
                if ($action === 'save_draft') {
                    $id=$this->organizationModel->saveCustomLeaveDraft($brand,$p,$this->getHrmsUserId());
                    return $this->respondSuccess(['rule_id'=>$id],'Leave type draft saved. Employees cannot request it until it is activated.');
                }
                if (!in_array($action, ['activate','revise','deactivate'], true)) {
                    throw new \RuntimeException('Invalid leave action.');
                }
                $result = $this->organizationModel->transitionCustomLeave($brand, $p, $this->getHrmsUserId());
                $messages = ['activate' => 'Leave type activated. Employees can request it from the effective date.', 'revise' => 'New leave type version saved. Earlier dates keep their previous values.', 'deactivate' => 'Leave type deactivated. Existing approved leave and balances are unchanged.'];
                return $this->respondSuccess($result, $messages[$action]);
            }
            $scope = (string) ($p['scope_type'] ?? '');
            if (!in_array($type, ['leave_cl_policy','overtime_policy'], true) || !in_array($scope, ['company','branch','department'], true)) throw new \RuntimeException('Invalid policy type or scope.');
            $from = (string) ($p['effective_from'] ?? ''); $to = (string) ($p['effective_to'] ?? '');
            foreach ([$from,$to] as $i=>$date) {
                if ($i===1 && $date==='') continue;
                $d = \DateTimeImmutable::createFromFormat('!Y-m-d',$date);
                if (!$d || $d->format('Y-m-d')!==$date) throw new \RuntimeException('Enter valid effective dates.');
            }
            $today=date('Y-m-d');
            $leaveType=(string)($p['leave_type'] ?? '');
            $leaveAction=(string)($p['leave_action'] ?? 'save');
            $partialLeave=$type==='leave_cl_policy' && $leaveType!=='';
            if ($leaveType!=='' && (!$partialLeave || !array_key_exists($leaveType, \App\Services\HRMS\Attendance\AttendanceStandardPolicies::leaves()) || !in_array($leaveAction,['save','save_draft','activate'],true))) throw new \RuntimeException('Invalid individual leave configuration.');
            $saveLeaveDraft=$partialLeave && $leaveAction==='save_draft';
            if ((!$saveLeaveDraft && $from<$today) || ($to!=='' && $to<$from)) throw new \RuntimeException('New policy versions cannot start in the past or end before they start.');
            $sets=[]; foreach ($this->organizationModel->getRuleSets($brand) as $set) $sets[(int)$set['id']]=$set;
            $matches=[]; $id=(int)($p['id'] ?? 0); $selected=null;
            $target=$scope==='branch'?(string)($p['branch_id']??''):($scope==='department'?(string)($p['department_id']??''):'');
            foreach ($this->organizationModel->getRules($brand,[$type]) as $rule) {
                $set=$sets[(int)$rule['rule_set_id']]??[];
                $other=$scope==='branch'?(string)($set['branch_id']??''):($scope==='department'?(string)($set['department_id']??''):'');
                if (($set['scope_type']??'')!==$scope || $other!==$target) continue;
                if (($rule['status']??'')==='archived'||($set['status']??'')==='archived') continue;
                $matches[]=$set;
                if ((int)$rule['id']===$id) $selected=[$rule,$set];
            }
            if ($partialLeave && (!$id || !$selected)) throw new \RuntimeException('Reload the selected leave type before editing.');
            if ($id && !$selected) throw new \RuntimeException('Policy does not belong to the selected scope.');
            if (!$id && $matches) throw new \RuntimeException('Select the existing policy for this scope and create a later version.');
            if ($selected) {
                $old=(string)$selected[1]['effective_from'];
                if (!in_array(($selected[0]['status']??''), ['active','draft'], true)||!in_array(($selected[1]['status']??''), ['active','draft'], true)) throw new \RuntimeException('Inactive or archived policies are read-only.');
                if ($from<$old || ($from===$old && $old<=$today && ($selected[0]['status']??'')==='active')) throw new \RuntimeException('Choose a later start date to preserve historical settings.');
                foreach ($matches as $set) if ((int)$set['id']!==(int)$selected[1]['id'] && (string)$set['effective_from'] >= $from) throw new \RuntimeException('A later policy version already exists. Review the latest assignment first.');
                if ($partialLeave) {
                    $revision=(string)($p['policy_revision']??'');
                    if ($revision==='' || !hash_equals(hash('sha256',(string)($selected[0]['config_json']??'')),$revision)) throw new \RuntimeException('This leave policy changed. Reload settings before saving.');
                    foreach ($matches as $set) if ((int)$set['id']!==(int)$selected[1]['id'] && (string)$set['effective_from'] >= $old) throw new \RuntimeException('Select the latest leave policy version for this scope before editing.');
                    $isDraft=($selected[0]['status']??'')==='draft' && ($selected[1]['status']??'')==='draft';
                    if ($isDraft && !in_array($leaveAction,['save_draft','activate'],true)) throw new \RuntimeException('Save as a draft or explicitly activate the full leave policy.');
                    if (!$isDraft && $leaveAction!=='save') throw new \RuntimeException('This policy is not a draft. Reload settings.');
                    if ($saveLeaveDraft && ($from!==$old || $to!==(string)($selected[1]['effective_to']??''))) throw new \RuntimeException('Save draft values without changing the shared effective dates.');
                }
            }
            $input=$p['config']??[]; if (!is_array($input)) throw new \RuntimeException('Invalid policy configuration.');
            $spec=[];
            if ($type==='leave_cl_policy') {
                foreach (\App\Services\HRMS\Attendance\AttendanceStandardPolicies::leaves() as $prefix=>$defaults) {
                    foreach (['enabled','allow_half_day'] as $key) $spec[$prefix.'_'.$key]=[0,1,1];
                    foreach (['max_request_days','max_monthly_days','max_consecutive_days'] as $key) $spec[$prefix.'_'.$key]=[0.5,366,0.5];
                    foreach (['minimum_notice_days','maximum_retroactive_days'] as $key) $spec[$prefix.'_'.$key]=[0,366,1];
                    if ($prefix!=='unpaid_leave') {
                        foreach (['is_paid','carry_forward','lop_after_exhaustion'] as $key) $spec[$prefix.'_'.$key]=[0,1,1];
                        foreach (['annual_entitlement','monthly_accrual','max_carry_forward'] as $key) $spec[$prefix.'_'.$key]=[0,366,0.01];
                    }
                }
            } else {
                foreach (['overtime_enabled','full_day_allow_week_off','full_day_allow_holiday','retroactive_requests_allowed'] as $key) $spec[$key]=[0,1,1];
                foreach (['minimum_overtime_minutes','rounding_interval_minutes','max_overtime_minutes_per_day','full_day_min_minutes'] as $key) $spec[$key]=[$key==='full_day_min_minutes'?1:0,1440,1];
                foreach (['hourly_multiplier','full_day_multiplier'] as $key) $spec[$key]=[1,100,0.01];
            }
            if ($partialLeave) {
                $spec=array_filter($spec,static function($key) use ($leaveType) {return strpos($key,$leaveType.'_')===0;},ARRAY_FILTER_USE_KEY);
                foreach ($input as $key=>$value) if (!array_key_exists($key,$spec)) throw new \RuntimeException('Only fields for the selected leave type may be changed.');
            }
            $config=[];
            foreach ($spec as $key=>$range) {
                $v=$input[$key]??null;
                if (!is_numeric($v) || !is_finite((float)$v) || (float)$v<$range[0] || (float)$v>$range[1] || abs(((float)$v-$range[0])/$range[2]-round(((float)$v-$range[0])/$range[2]))>0.000001) throw new \RuntimeException('Invalid value for '.str_replace('_',' ',$key).'.');
                $config[$key]=$range[2]===1?(int)$v:(float)$v;
            }
            if ($type==='overtime_policy') {
                $round=(string)($input['rounding_method']??'');
                if (!in_array($round,['down','nearest','up'],true)) throw new \RuntimeException('Invalid rounding method.');
                $config['rounding_method']=$round;
                if ($config['max_overtime_minutes_per_day']>0 && $config['max_overtime_minutes_per_day']<$config['minimum_overtime_minutes']) throw new \RuntimeException('Daily overtime cap cannot be below the minimum eligible duration.');
            }
            if ($saveLeaveDraft) {
                // Keep the shared policy and rule in draft. The other leave types and metadata are unchanged.
                $oldRule=$selected[0];
                $oldConfig=is_array($oldRule['config']??null)?$oldRule['config']:[];
                $savedId=$this->organizationModel->saveRule($brand,[
                    'id'=>$id,'rule_set_id'=>(int)$oldRule['rule_set_id'],'rule_type'=>'leave_cl_policy',
                    'rule_code'=>$oldRule['rule_code'],'rule_name'=>$oldRule['rule_name'],'status'=>'draft',
                    'notes'=>$oldRule['notes']??null,'config'=>array_replace($oldConfig,$config),
                ],$this->getHrmsUserId());
                if (!$savedId) throw new \RuntimeException('Unable to save leave draft.');
                return $this->respondSuccess(['rule_id'=>$savedId,'rule_set_id'=>(int)$oldRule['rule_set_id']],'Leave type draft saved. The shared policy is still inactive.');
            }
            $p['config']=$config; unset($p['rule_set_id']);
            $saved=$this->organizationModel->saveAttendancePolicyDefinition($brand,$p,$this->getHrmsUserId());
            return $this->respondSuccess($saved,'Policy saved using the existing attendance settings.');
        } catch (\Throwable $e) {
            log_message('error','HRMS V2 shared policy save failed: '.$e->getMessage());
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to save policy.',422);
        }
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
            if (($payload['rule_type'] ?? '') === 'custom_leave_type') return $this->respondFailure('Use the Leave Types configuration editor to save leave drafts.', 422);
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
        // Employee-level assignment: stays limited to the verified branch scope of the actor.
        $guard = $this->guardManageRequest(false);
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
        $guard = $this->guardManageRequest(false);
        if ($guard) {
            return $guard;
        }

        $payload = $this->requestPayload();
        $status = (string) ($payload['status'] ?? $this->request->getPost('status') ?? 'inactive');
        $ok = $this->organizationModel->changeProfileStatus($this->getHrmsBrandId(), (int) $id, (string) $status, $this->getHrmsUserId());

        return $ok ? $this->respondSuccess([], 'Profile status updated.') : $this->respondFailure('Unable to update profile status.', 422);
    }

    public function employee_setup_register()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $permissionError = $this->requireHrmsPermission('organization_rules', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        $this->employeeAttendanceSetup->setEmployeeSetupBranch($this->getHrmsBranchId());
        try {
            $filters = array(
                'q' => trim((string) ($this->request->getGet('q') ?? '')),
                'page' => (int) ($this->request->getGet('page') ?? 1),
                'per_page' => (int) ($this->request->getGet('per_page') ?? 25),
                'branch_id' => (string) ($this->request->getGet('branch_id') ?? ''),
                'department_id' => (int) ($this->request->getGet('department_id') ?? 0),
                'designation_id' => (int) ($this->request->getGet('designation_id') ?? 0),
                'status' => (string) ($this->request->getGet('status') ?? 'active'),
                'attendance_mode' => (string) ($this->request->getGet('attendance_mode') ?? ''),
                'config_status' => (string) ($this->request->getGet('config_status') ?? ''),
                'shift_id' => (int) ($this->request->getGet('shift_id') ?? 0),
                'policy_id' => (int) ($this->request->getGet('policy_id') ?? 0),
                'date' => (string) ($this->request->getGet('date') ?? date('Y-m-d')),
            );
            $data = $this->employeeAttendanceSetup->listRegister($this->getHrmsBrandId(), $filters);
            return $this->hrmsJsonSuccess($data, 'Employee attendance register loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee attendance register failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load employee attendance register.', 500);
        }
    }

    public function employee_setup_get()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $permissionError = $this->requireHrmsPermission('organization_rules', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        $userId = (int) ($this->request->getGet('user_id') ?? 0);
        $date = trim((string) ($this->request->getGet('date') ?? date('Y-m-d')));
        if ($userId <= 0) {
            return $this->hrmsJsonError('Select an employee.', 422);
        }
        $this->employeeAttendanceSetup->setEmployeeSetupBranch($this->getHrmsBranchId());
        try {
            $data = $this->employeeAttendanceSetup->getEmployeeConfiguration($this->getHrmsBrandId(), $userId, $date);
            if (empty($data)) {
                return $this->hrmsJsonError('Employee attendance configuration could not be loaded.', 404);
            }
            return $this->hrmsJsonSuccess($data, 'Employee attendance configuration loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee attendance configuration failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to load employee attendance configuration.', 500);
        }
    }

    public function employee_setup_save()
    {
        $guard = $this->guardManageRequest(false);
        if ($guard) {
            return $guard;
        }
        $this->employeeAttendanceSetup->setEmployeeSetupBranch($this->getHrmsBranchId());
        try {
            $saved = $this->employeeAttendanceSetup->saveEmployeeConfiguration(
                $this->getHrmsBrandId(),
                $this->requestPayload(),
                $this->getHrmsUserId()
            );
            return $this->respondSuccess($saved, 'Employee attendance configuration saved.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee attendance save failed: ' . $e->getMessage());
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to save employee attendance configuration.', 422);
        }
    }

    public function employee_setup_bulk_preview()
    {
        $guard = $this->guardManageRequest(false);
        if ($guard) {
            return $guard;
        }
        $this->employeeAttendanceSetup->setEmployeeSetupBranch($this->getHrmsBranchId());
        try {
            $data = $this->employeeAttendanceSetup->bulkPreview($this->getHrmsBrandId(), $this->requestPayload(), $this->getHrmsUserId());
            return $this->respondSuccess($data, 'Bulk assignment preview ready.');
        } catch (\Throwable $e) {
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to preview bulk assignment.', 422);
        }
    }

    public function employee_setup_bulk_apply()
    {
        $guard = $this->guardManageRequest(false);
        if ($guard) {
            return $guard;
        }
        $this->employeeAttendanceSetup->setEmployeeSetupBranch($this->getHrmsBranchId());
        try {
            $data = $this->employeeAttendanceSetup->bulkApply($this->getHrmsBrandId(), $this->requestPayload(), $this->getHrmsUserId());
            return $this->respondSuccess($data, 'Bulk assignment completed.');
        } catch (\Throwable $e) {
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to apply bulk assignment.', 422);
        }
    }

    public function employee_setup_history()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $permissionError = $this->requireHrmsPermission('organization_rules', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        $userId = (int) ($this->request->getGet('user_id') ?? 0);
        if ($userId <= 0) {
            return $this->hrmsJsonError('Select an employee.', 422);
        }
        $this->employeeAttendanceSetup->setEmployeeSetupBranch($this->getHrmsBranchId());
        try {
            $rows = $this->employeeAttendanceSetup->getConfigurationHistory($this->getHrmsBrandId(), $userId);
            return $this->hrmsJsonSuccess(array('history' => $rows), 'Configuration history loaded.');
        } catch (\Throwable $e) {
            return $this->hrmsJsonError('Unable to load configuration history.', 500);
        }
    }

    public function attendance_presets_list()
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
            $rows = $this->employeeAttendanceSetup->listPresets($this->getHrmsBrandId(), false);
            return $this->hrmsJsonSuccess(array('presets' => $rows), 'Attendance presets loaded.');
        } catch (\Throwable $e) {
            return $this->hrmsJsonError('Unable to load attendance presets.', 500);
        }
    }

    public function attendance_presets_store()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        try {
            $id = $this->employeeAttendanceSetup->savePreset($this->getHrmsBrandId(), $this->requestPayload(), $this->getHrmsUserId());
            return $this->respondSuccess(array('id' => $id), 'Attendance preset saved.');
        } catch (\Throwable $e) {
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to save preset.', 422);
        }
    }

    public function attendance_presets_duplicate($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        try {
            $newId = $this->employeeAttendanceSetup->duplicatePreset($this->getHrmsBrandId(), (int) $id, $this->getHrmsUserId());
            return $this->respondSuccess(array('id' => $newId), 'Attendance preset duplicated.');
        } catch (\Throwable $e) {
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to duplicate preset.', 422);
        }
    }

    public function attendance_policy_simulate()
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
            $data = $this->employeeAttendanceSetup->simulatePolicy($this->requestPayload());
            return $this->hrmsJsonSuccess($data, 'Policy simulation completed. No attendance records were written.');
        } catch (\Throwable $e) {
            return $this->hrmsJsonError($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to simulate attendance policy.', 422);
        }
    }

    public function defaults_status()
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
            $service = new AttendanceConfigInitializerService();
            return $this->hrmsJsonSuccess($service->status($this->getHrmsBrandId()), 'Attendance defaults status loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS defaults_status failed: ' . $e->getMessage());
            $message = $e instanceof \RuntimeException && strpos($e->getMessage(), 'Required attendance defaults tables are missing.') === 0 ? $e->getMessage() : 'Unable to load attendance defaults status.';
            return $this->hrmsJsonError($message, 500);
        }
    }

    public function defaults_initialize()
    {
        if (strtolower($this->request->getMethod()) !== 'post') return $this->hrmsJsonError('Initialization requires POST.', 405);
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        try {
            $payload = $this->requestPayload();
            $service = new AttendanceConfigInitializerService();
            $result = $service->initializeMissing($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload);
            if (!empty($result['errors'])) {
                log_message('error', 'HRMS defaults initialization incomplete: ' . json_encode($result['errors']));
                return $this->respondSuccess($result, 'Some attendance defaults could not be created. Review the setup and retry.');
            }
            return $this->respondSuccess($result, 'Attendance defaults are ready.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS defaults_initialize failed: ' . $e->getMessage());
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to initialize attendance defaults.', 422);
        }
    }

    public function financial_rules_store()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        try {
            $service = new AttendanceFinancialRuleService();
            $saved = $service->saveFinancialRule($this->getHrmsBrandId(), $this->requestPayload(), $this->getHrmsUserId());
            return $this->respondSuccess($saved, 'Financial attendance rule saved.');
        } catch (\Throwable $e) {
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to save financial rule.', 422);
        }
    }

    public function financial_rules_preview()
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
            $payload = $this->requestPayload();
            $service = new AttendanceFinancialRuleService();
            $preview = $service->preview(
                $this->getHrmsBrandId(),
                $payload['rule_id'] ?? ($payload['config'] ?? array()),
                is_array($payload['scenario'] ?? null) ? $payload['scenario'] : $payload
            );
            return $this->hrmsJsonSuccess($preview, 'Financial rule preview completed.');
        } catch (\Throwable $e) {
            return $this->hrmsJsonError($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to preview financial rule.', 422);
        }
    }

    public function financial_adjustments_propose()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        return $this->respondFailure('Custom financial adjustment execution is not available in this defaults release.', 409);
    }

    public function financial_adjustments_approve($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        return $this->respondFailure('Custom financial adjustment execution is not available in this defaults release.', 409);
    }

    public function financial_adjustments_reject($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        return $this->respondFailure('Custom financial adjustment execution is not available in this defaults release.', 409);
    }

    public function financial_adjustments_push_payroll($id = 0)
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        return $this->respondFailure('Custom financial adjustment execution is not available in this defaults release.', 409);
    }

    public function financial_adjustments_evaluate_month()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        return $this->respondFailure('Custom financial adjustment execution is not available in this defaults release.', 409);
    }

    public function approval_rules_store()
    {
        $guard = $this->guardManageRequest();
        if ($guard) {
            return $guard;
        }
        try {
            $service = new AttendanceApprovalPolicyService();
            $saved = $service->savePolicy($this->getHrmsBrandId(), $this->requestPayload(), $this->getHrmsUserId());
            return $this->respondSuccess($saved, 'Approval policy saved.');
        } catch (\Throwable $e) {
            return $this->respondFailure($e instanceof \RuntimeException ? $e->getMessage() : 'Unable to save approval policy.', 422);
        }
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

    /**
     * Company-level configuration authority. Verified server-side from Factor; the
     * selected branch and anything in the request body are ignored.
     *
     * @return array<string,mixed>
     */
    protected function companyConfigAuthority(): array
    {
        return (new AttendanceConfigAuthorityService())->decide($this->getHrmsContext());
    }

    /**
     * @param bool $companyWide true for company configuration (shifts, policies, leave types,
     *                          financial and approval rules, presets, defaults). false only for
     *                          per-employee assignment endpoints, which stay branch-limited.
     */
    protected function guardManageRequest(bool $companyWide = true)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('organization_rules', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        if (!$companyWide) {
            return null;
        }
        $authority = $this->companyConfigAuthority();
        if (empty($authority['can_manage'])) {
            error_log('[HRMS][attendance-authority] write_refused reason=' . (string) ($authority['reason'] ?? '') . ' user=' . $this->getHrmsFactorUserId() . ' route=' . (string) uri_string());
            return $this->hrmsJsonError((string) ($authority['message'] ?: 'Company configuration requires company-wide management access.'), 403);
        }
        return null;
    }

    /**
     * Create only the missing starter configurations for the company, at most once per
     * session and catalogue version. Never overwrites customised, disabled, archived or
     * historical records; failures are reported, never hidden.
     *
     * @param array<string,mixed> $authority
     * @return array<string,mixed>
     */
    protected function bootstrapCompanyDefaults(array $authority): array
    {
        $out = array('ran' => false, 'created' => 0, 'errors' => array());
        if (empty($authority['can_manage'])) {
            return $out;
        }
        $brand = $this->getHrmsBrandId();
        $key = 'av2_defaults_' . sha1($brand) . '_' . AttendanceConfigTemplateCatalogue::VERSION;
        $session = session();
        if ($session->get($key)) {
            return $out;
        }
        try {
            $result = (new AttendanceConfigInitializerService())->initializeMissing($brand, $this->getHrmsUserId(), array());
            $out['ran'] = true;
            $out['created'] = count((array) ($result['created'] ?? array()));
            $out['errors'] = (array) ($result['errors'] ?? array());
            if (empty($out['errors'])) {
                $session->set($key, 1);
            } else {
                error_log('[HRMS][attendance-defaults] incomplete brand=' . $brand . ' errors=' . json_encode($out['errors']));
            }
        } catch (\Throwable $e) {
            $out['errors'] = array(array('template_id' => '', 'message' => 'Defaults setup could not run.'));
            error_log('[HRMS][attendance-defaults] failed brand=' . $brand . ' ' . $e->getMessage());
        }
        return $out;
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
            'attendancePolicyStore' => site_url('hrms/admin/organization/attendance-policies/store'),
            'v2SharedPolicyStore' => site_url('hrms/admin/organization/v2-shared-policy/store'),
            'ruleStore' => site_url('hrms/admin/organization/rules/store'),
            'ruleStatusBase' => site_url('hrms/admin/organization/rules/status'),
            'ruleSetStatusBase' => site_url('hrms/admin/organization/rule-sets/status'),
            'calendarStore' => site_url('hrms/admin/organization/calendar-events/store'),
            'calendarStatusBase' => site_url('hrms/admin/organization/calendar-events/status'),
            'profileStore' => site_url('hrms/admin/organization/profiles/store'),
            'profileStatusBase' => site_url('hrms/admin/organization/profiles/status'),
            'shiftStore' => site_url('hrms/admin/organization/shifts/store'),
            'shiftStatusBase' => site_url('hrms/admin/organization/shifts/status'),
            'shiftAssignmentStore' => site_url('hrms/admin/organization/shift-assignments/store'),
            'shiftAssignmentStatusBase' => site_url('hrms/admin/organization/shift-assignments/status'),
            'effectiveAttendanceSetup' => site_url('hrms/admin/organization/effective-attendance-setup'),
            'employeeSetupRegister' => site_url('hrms/admin/organization/employee-setup/register'),
            'employeeSetupGet' => site_url('hrms/admin/organization/employee-setup/employee'),
            'employeeSetupSave' => site_url('hrms/admin/organization/employee-setup/save'),
            'employeeSetupBulkPreview' => site_url('hrms/admin/organization/employee-setup/bulk-preview'),
            'employeeSetupBulkApply' => site_url('hrms/admin/organization/employee-setup/bulk-apply'),
            'employeeSetupHistory' => site_url('hrms/admin/organization/employee-setup/history'),
            'attendancePresetsList' => site_url('hrms/admin/organization/attendance-presets'),
            'attendancePresetsStore' => site_url('hrms/admin/organization/attendance-presets/store'),
            'attendancePresetsDuplicateBase' => site_url('hrms/admin/organization/attendance-presets/duplicate'),
            'attendancePolicySimulate' => site_url('hrms/admin/organization/attendance-policies/simulate'),
            'defaultsStatus' => site_url('hrms/admin/organization/defaults-status'),
            'defaultsInitialize' => site_url('hrms/admin/organization/defaults-initialize'),
            'financialRulesStore' => site_url('hrms/admin/organization/financial-rules/store'),
            'financialRulesPreview' => site_url('hrms/admin/organization/financial-rules/preview'),
            'financialAdjustmentsPropose' => site_url('hrms/admin/organization/financial-adjustments/propose'),
            'financialAdjustmentsEvaluateMonth' => site_url('hrms/admin/organization/financial-adjustments/evaluate-month'),
            'financialAdjustmentsApproveBase' => site_url('hrms/admin/organization/financial-adjustments/approve'),
            'financialAdjustmentsRejectBase' => site_url('hrms/admin/organization/financial-adjustments/reject'),
            'financialAdjustmentsPushPayrollBase' => site_url('hrms/admin/organization/financial-adjustments/push-payroll'),
            'approvalRulesStore' => site_url('hrms/admin/organization/approval-rules/store'),
            'attendanceExternalHealth' => site_url('hrms/admin/attendance/external-health'),
            'attendanceExternalPreview' => site_url('hrms/admin/attendance/external-preview'),
            'attendanceExternalSync' => site_url('hrms/admin/attendance/external-sync'),
        ];
    }
}
