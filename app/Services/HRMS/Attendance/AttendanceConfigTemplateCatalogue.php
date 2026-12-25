<?php

namespace App\Services\HRMS\Attendance;

/**
 * System templates for Attendance Settings V2 defaults (catalogue only; no DB writes).
 * PHP 7.4 compatible.
 */
final class AttendanceConfigTemplateCatalogue
{
    public const VERSION = 'v2.6.0';

  /** @var array<string,array<string,mixed>>|null */
    private static $index = null;

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function all(): array
    {
        $templates = array();

        $shiftDefs = array(
            array('shift.general', 'GENERAL', 'General Shift (09:00–18:00)', '09:00', '18:00', false),
            array('shift.morning', 'MORNING', 'Morning Shift (06:00–14:00)', '06:00', '14:00', false),
            array('shift.evening', 'EVENING', 'Evening Shift (14:00–22:00)', '14:00', '22:00', false),
            array('shift.night', 'NIGHT', 'Night Shift (22:00–06:00)', '22:00', '06:00', true),
        );
        foreach ($shiftDefs as $def) {
            $templates[] = self::shiftTemplate($def[0], $def[1], $def[2], $def[3], $def[4], $def[5]);
        }

        $weeklyDefs = array(
            array('weekly_off.sunday_only', 'Sunday Only Weekly Off', 'Primary weekly off on Sunday; no Saturday off; paid weekly off.', 'sunday', 'none', true, true),
            array('weekly_off.sat_sun', 'Saturday & Sunday Weekly Off', 'Primary Sunday with all Saturdays off.', 'sunday', 'all', true, false),
            array('weekly_off.second_fourth_sat', '2nd & 4th Saturday Off', 'Primary Sunday with 2nd and 4th Saturdays off.', 'sunday', '2_4', true, false),
            array('weekly_off.first_third_sat', '1st & 3rd Saturday Off', 'Primary Sunday with 1st and 3rd Saturdays off.', 'sunday', '1_3', true, false),
            array('weekly_off.saturday_only', 'Saturday Only Weekly Off', 'Saturday off; Sunday is a working day.', 'saturday', 'none', true, false),
            array('weekly_off.custom_pattern', 'Custom Weekly Off Pattern', 'Starting point only — customize primary day and Saturday rule in Attendance Settings.', 'sunday', 'none', true, false),
        );
        foreach ($weeklyDefs as $def) {
            $templates[] = self::weeklyOffTemplate($def[0], $def[1], $def[2], $def[3], $def[4], $def[5], $def[6]);
        }

        $templates[] = array(
            'template_id' => 'attendance.standard',
            'workspace' => 'attendance-rules',
            'entity_type' => 'org_rule',
            'rule_type' => 'attendance_policy',
            'code' => self::ruleCode('attendance.standard'),
            'name' => 'Standard Attendance Policy',
            'description' => 'Full-day 480 min, half-day 240 min, grace and punch handling defaults.',
            'status_on_create' => 'active',
            'assign_on_create' => false,
            'create_on_init' => true,
            'origin' => 'system_template',
            'config' => array(
                'minimum_full_day_minutes' => 480,
                'minimum_half_day_minutes' => 240,
                'grace_minutes' => 15,
                'early_exit_grace_minutes' => 10,
                'missing_punch_handling' => 'review',
                'repeat_punch_seconds' => 60,
                'paid_break_minutes' => 0,
                'break_calculation' => 'actual_gaps',
                'auto_mark_absent' => 0,
            ),
        );

        // Alternative attendance policies: independent definitions that never become a second company default.
        $policyBase = array(
            'minimum_full_day_minutes' => 480, 'minimum_half_day_minutes' => 240, 'grace_minutes' => 15,
            'early_exit_grace_minutes' => 10, 'missing_punch_handling' => 'review', 'repeat_punch_seconds' => 60,
            'paid_break_minutes' => 0, 'break_calculation' => 'actual_gaps', 'auto_mark_absent' => 0,
        );
        $policyDefs = array(
            array('attendance.strict_shift', 'STRICT_SHIFT', 'Strict Shift Policy', 'Fixed shift hours with no grace; a single working session per day.', array(
                'policy_type' => 'strict_shift', 'minimum_half_day_minutes' => 300, 'grace_minutes' => 0, 'early_exit_grace_minutes' => 0,
                'allow_multiple_sessions' => 0, 'below_half_action' => 'absent', 'punctuality_mode' => 'fixed',
            )),
            array('attendance.flexible', 'FLEXIBLE', 'Flexible Working Policy', 'Employees may arrive within a window and still complete the required hours.', array(
                'policy_type' => 'flexible', 'grace_minutes' => 0, 'early_exit_grace_minutes' => 0, 'punctuality_mode' => 'flexible',
                'flexible_window_minutes' => 120, 'allow_multiple_sessions' => 1,
            )),
            array('attendance.field', 'FIELD', 'Field Attendance Policy', 'Several visits per day with a wider grace; short days go to review.', array(
                'policy_type' => 'field', 'grace_minutes' => 30, 'early_exit_grace_minutes' => 30, 'allow_multiple_sessions' => 1,
                'max_session_hours' => 16, 'below_half_action' => 'review',
            )),
            array('attendance.work_from_home', 'WFH', 'Work From Home Policy', 'Remote working with a flexible start and multiple sessions.', array(
                'policy_type' => 'work_from_home', 'grace_minutes' => 0, 'early_exit_grace_minutes' => 0, 'punctuality_mode' => 'flexible',
                'flexible_window_minutes' => 180, 'allow_multiple_sessions' => 1,
            )),
            array('attendance.shift_worker', 'SHIFT_WORKER', 'Shift Worker Policy', 'Thresholds follow each employee\'s scheduled shift, including overnight shifts.', array(
                'policy_type' => 'shift_worker', 'grace_minutes' => 10, 'threshold_basis' => 'scheduled', 'full_day_percent' => 100,
                'half_day_percent' => 50, 'allow_multiple_sessions' => 1,
            )),
            array('attendance.part_time', 'PART_TIME', 'Part-Time Attendance Policy', 'Thresholds follow the shorter contracted schedule; short days go to review.', array(
                'policy_type' => 'part_time', 'threshold_basis' => 'scheduled', 'full_day_percent' => 100, 'half_day_percent' => 50,
                'allow_multiple_sessions' => 1, 'below_half_action' => 'review',
            )),
        );
        foreach ($policyDefs as $def) {
            $templates[] = array(
                'template_id' => $def[0],
                'workspace' => 'attendance-rules',
                'entity_type' => 'org_rule',
                'rule_type' => 'attendance_policy',
                'code' => self::ruleCode($def[0]),
                'name' => $def[2],
                'description' => $def[3],
                'status_on_create' => 'active',
                'assign_on_create' => false,
                'create_on_init' => true,
                'origin' => 'system_template',
                'config' => array_merge($policyBase, $def[4]),
            );
        }
        $presetDefs = array(
            array('preset.office', 'OFFICE', 'Standard Office', 'office', array(
                'v2_evidence_enabled' => 0,
                'v2_location_required' => 0,
                'v2_check_in_photo' => 0,
                'v2_check_out_photo' => 0,
                'v2_maximum_accuracy_meters' => 150,
                'v2_multiple_sessions' => 0,
                'requires_manager_review' => 0,
                'allow_remote_without_request' => 0,
            )),
            array('preset.field', 'FIELD', 'Field Employee', 'field', array(
                'v2_evidence_enabled' => 1,
                'v2_location_required' => 1,
                'v2_check_in_photo' => 1,
                'v2_check_out_photo' => 0,
                'v2_maximum_accuracy_meters' => 200,
                'v2_multiple_sessions' => 1,
                'requires_manager_review' => 1,
                'allow_remote_without_request' => 0,
            )),
            array('preset.wfh', 'WFH', 'Work From Home', 'remote', array(
                'v2_evidence_enabled' => 0,
                'v2_location_required' => 0,
                'v2_check_in_photo' => 0,
                'v2_check_out_photo' => 0,
                'v2_maximum_accuracy_meters' => 500,
                'v2_multiple_sessions' => 1,
                'requires_manager_review' => 0,
                'allow_remote_without_request' => 0,
            )),
            array('preset.hybrid', 'HYBRID', 'Hybrid Employee', 'hybrid', array(
                'v2_evidence_enabled' => 0,
                'v2_location_required' => 1,
                'v2_check_in_photo' => 0,
                'v2_check_out_photo' => 0,
                'v2_maximum_accuracy_meters' => 150,
                'v2_multiple_sessions' => 1,
                'requires_manager_review' => 0,
                'allow_remote_without_request' => 0,
            )),
        );
        foreach ($presetDefs as $def) {
            $templates[] = array(
                'template_id' => $def[0],
                'workspace' => 'attendance-modes',
                'entity_type' => 'preset',
                'rule_type' => null,
                'code' => $def[1],
                'name' => $def[2],
                'description' => 'Reusable attendance mode preset for Employee Attendance Setup.',
                'status_on_create' => 'active',
                'assign_on_create' => false,
                'create_on_init' => true,
                'origin' => 'system_template',
                'config' => array_merge($def[4], array('attendance_mode' => $def[3])),
            );
        }

        foreach (self::financialRuleTemplates() as $row) {
            $templates[] = $row;
        }

        $ot = AttendanceStandardPolicies::overtime();
        // Starter draft only: do not change the existing runtime fallback or saved policies.
        $ot['minimum_overtime_minutes'] = 30;
        $ot['rounding_interval_minutes'] = 15;
        $ot['overtime_enabled'] = 0;
        $templates[] = array(
            'template_id' => 'overtime.standard',
            'workspace' => 'financial-rules',
            'entity_type' => 'org_rule',
            'rule_type' => 'overtime_policy',
            'code' => self::ruleCode('overtime.standard'),
            'name' => 'Standard Overtime Policy',
            'description' => 'Default overtime calculation and approval starter from AttendanceStandardPolicies.',
            'status_on_create' => 'draft',
            'assign_on_create' => false,
            'create_on_init' => true,
            'origin' => 'system_template',
            'config' => $ot,
        );

        $templates[] = array(
            'template_id' => 'leave.standard',
            'workspace' => 'leave-requests',
            'entity_type' => 'org_rule',
            'rule_type' => 'leave_cl_policy',
            'code' => self::ruleCode('leave.standard'),
            'name' => 'Standard Leave Policy',
            'description' => 'Casual, sick, earned and unpaid leave entitlements (flat leave_cl_policy keys).',
            'status_on_create' => 'draft',
            'assign_on_create' => false,
            'create_on_init' => true,
            'origin' => 'system_template',
            'config' => self::flattenLeavePolicyConfig(),
        );

        foreach ([
            ['ML','Maternity Leave','approval',0], ['PL','Paternity Leave','approval',0],
            ['CO','Compensatory Off','earned',0], ['BL','Bereavement Leave','per_event',3],
            ['MRL','Marriage Leave','per_event',5], ['OH','Optional Holiday','annual',2],
            ['SPL','Special Leave','approval',0],
        ] as $leave) {
            $templates[] = [
                'template_id'=>'leave.custom.'.strtolower($leave[0]), 'workspace'=>'leave-requests', 'entity_type'=>'org_rule',
                'rule_type'=>'custom_leave_type','code'=>'AV2_CUSTOM_LEAVE_'.$leave[0], 'name'=>$leave[1],
                'description'=>'Editable starter draft. Entitlement is illustrative; no employee balance or payroll effect.',
                'status_on_create'=>'draft','assign_on_create'=>false,'create_on_init'=>true,'origin'=>'system_template',
                'config'=>['leave_code'=>$leave[0],'allocation'=>$leave[2],'entitlement'=>$leave[3], 'is_paid'=>1,
                    'max_request_days'=>366,'notice_days'=>0,'carry_forward'=>0,'carry_limit'=>0,'allow_half_day'=>1,
                    'document_required'=>0,'requires_approval'=>1,'enabled'=>0],
            ];
        }

        foreach (self::approvalPolicyTemplates() as $row) {
            $templates[] = $row;
        }

        $templates[] = array(
            'template_id' => 'holiday.setup_hint',
            'workspace' => 'calendar',
            'entity_type' => 'calendar_hint',
            'rule_type' => null,
            'code' => 'HOLIDAY_SETUP_HINT',
            'name' => 'Holiday Calendar',
            'description' => 'No holiday dates are seeded. Add calendar events when your statutory or company holidays are known.',
            'status_on_create' => 'inactive',
            'assign_on_create' => false,
            'create_on_init' => false,
            'origin' => 'system_template',
            'config' => array('hint' => 'create_calendar_events'),
        );

        return $templates;
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function byId(string $id)
    {
        self::warmIndex();
        return isset(self::$index[$id]) ? self::$index[$id] : null;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function byWorkspace(string $workspace): array
    {
        $out = array();
        foreach (self::all() as $template) {
            if ((string) ($template['workspace'] ?? '') === $workspace) {
                $out[] = $template;
            }
        }
        return $out;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function initCandidates(): array
    {
        $out = array();
        foreach (self::all() as $template) {
            if (!empty($template['create_on_init'])) {
                $out[] = $template;
            }
        }
        return $out;
    }

    public static function ruleCode(string $templateId): string
    {
        $suffix = strtoupper(preg_replace('/[^a-z0-9]+/i', '_', $templateId));
        return 'AV2_TMPL_' . trim($suffix, '_');
    }

    /**
     * @return array<string,mixed>
     */
    private static function shiftTemplate(string $id, string $code, string $name, string $start, string $end, bool $overnight): array
    {
        return array(
            'template_id' => $id,
            'workspace' => 'work-schedule',
            'entity_type' => 'shift',
            'rule_type' => null,
            'code' => $code,
            'name' => $name,
            'description' => 'Named work schedule template.',
            'status_on_create' => 'active',
            'assign_on_create' => false,
            'create_on_init' => true,
            'origin' => 'system_template',
            'config' => array(
                'shift_name' => $name,
                'shift_code' => $code,
                'start_time' => $start,
                'end_time' => $end,
                'is_overnight' => $overnight ? 1 : 0,
            ),
        );
    }

    /**
     * @return array<string,mixed>
     */
    private static function weeklyOffTemplate(string $id, string $name, string $description, string $primary, string $saturday, bool $paid, bool $createOnInit): array
    {
        return array(
            'template_id' => $id,
            'workspace' => 'work-schedule',
            'entity_type' => 'org_rule',
            'rule_type' => 'weekly_off_policy',
            'code' => self::ruleCode($id),
            'name' => $name,
            'description' => $description,
            'status_on_create' => $createOnInit ? 'active' : 'draft',
            'assign_on_create' => false,
            'create_on_init' => true,
            'origin' => 'system_template',
            'config' => array(
                'primary_weekly_off' => $primary,
                'saturday_rule' => $saturday,
                'paid_weekly_off' => $paid ? 1 : 0,
            ),
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function financialRuleTemplates(): array
    {
        $base = array(
            'status_on_create' => 'draft',
            'assign_on_create' => false,
            'create_on_init' => true,
            'origin' => 'system_template',
            'workspace' => 'financial-rules',
            'entity_type' => 'org_rule',
        );

        $shell = array(
            'operator' => 'gte',
            'threshold' => 0,
            'join' => 'AND',
            'metric2' => '',
            'operator2' => 'gte',
            'threshold2' => 0,
            'period' => 'monthly',
            'method' => 'fixed',
            'amount' => 0,
            'salary_basis' => 'none',
            'max_adjustment' => 0,
            'requires_approval' => 1,
            'priority' => 50,
            'conflict_behavior' => 'skip_if_lop',
            'enabled' => 0,
        );

        $deductions = array(
            array('deduction.late_arrival', 'Late Arrival Deduction', 'attendance_deduction_rule', 'late_count', 3, 10),
            array('deduction.early_departure', 'Early Departure Deduction', 'attendance_deduction_rule', 'early_count', 3, 20),
            array('deduction.hours_shortfall', 'Hours Shortfall Deduction', 'attendance_deduction_rule', 'shortfall_minutes', 60, 30),
            array('deduction.excess_absence', 'Excess Absence Deduction', 'attendance_deduction_rule', 'absence_count', 2, 40),
            array('deduction.half_day', 'Half Day Deduction', 'attendance_deduction_rule', 'half_day_count', 0, 45),
            array('deduction.custom', 'Custom Attendance Deduction', 'attendance_deduction_rule', 'late_count', 0, 100),
        );
        $bonuses = array(
            array('bonus.perfect_attendance', 'Perfect Attendance Bonus', 'attendance_bonus_rule', 'attendance_pct', 100, 10),
            array('bonus.punctuality', 'Punctuality Bonus', 'attendance_bonus_rule', 'late_count', 0, 20),
            array('bonus.attendance_pct', 'Attendance Percentage Bonus', 'attendance_bonus_rule', 'attendance_pct', 95, 30),
            array('bonus.custom', 'Custom Attendance Bonus', 'attendance_bonus_rule', 'attendance_pct', 0, 100),
        );

        $rows = array();
        foreach ($deductions as $d) {
            $cfg = array_merge($shell, array(
                'metric' => $d[3],
                'threshold' => $d[4],
                'priority' => $d[5],
                'operator' => 'gt',
                'method' => $d[3] === 'shortfall_minutes' ? 'hourly' : (in_array($d[3], array('late_count', 'early_count', 'absence_count'), true) ? 'per_excess' : 'fixed'),
            ));
            $rows[] = array_merge($base, array(
                'template_id' => $d[0],
                'rule_type' => $d[2],
                'code' => self::ruleCode($d[0]),
                'name' => $d[1],
                'description' => 'Draft monetary rule — enable and set amounts after HR review.',
                'config' => $cfg,
            ));
        }
        foreach ($bonuses as $b) {
            $cfg = array_merge($shell, array(
                'metric' => $b[3],
                'threshold' => $b[4],
                'priority' => $b[5],
                'operator' => in_array($b[0], array('bonus.perfect_attendance', 'bonus.punctuality'), true) ? 'eq' : 'gte',
                'method' => $b[0] === 'bonus.attendance_pct' ? 'salary_pct' : 'fixed',
                'salary_basis' => 'none',
            ));
            $rows[] = array_merge($base, array(
                'template_id' => $b[0],
                'rule_type' => $b[2],
                'code' => self::ruleCode($b[0]),
                'name' => $b[1],
                'description' => 'Draft bonus rule — enable after payroll component mapping is confirmed.',
                'config' => $cfg,
            ));
        }
        return $rows;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function approvalPolicyTemplates(): array
    {
        $base = array(
            'workspace' => 'approvals',
            'entity_type' => 'approval_rule',
            'rule_type' => 'request_approval_policy',
            'status_on_create' => 'draft',
            'assign_on_create' => false,
            'origin' => 'system_template',
        );
        $defs = array(
            array('approval.leave', 'Leave Request Approval', 'leave', true, 1, 366, 'apply_attendance'),
            array('approval.wfh', 'Work From Home Approval', 'wfh', false, 0, 30, 'notify_only'),
            array('approval.missing_punch', 'Missing Punch Approval', 'missing_punch', false, 0, 30, 'apply_attendance'),
            array('approval.attendance_correction', 'Attendance Correction Approval', 'attendance_correction', false, 0, 62, 'apply_attendance'),
            array('approval.overtime', 'Overtime Request Approval', 'overtime', true, 0, 30, 'apply_attendance'),
            array('approval.self_attendance_review', 'Self Attendance Review', 'self_attendance_review', false, 0, 7, 'notify_only'),
        );
        $rows = array();
        foreach ($defs as $d) {
            $rows[] = array_merge($base, array(
                'template_id' => $d[0],
                'code' => self::ruleCode($d[0]),
                'name' => $d[1],
                'description' => 'Who reviews this request type, notice windows and evidence requirements.',
                'create_on_init' => true,
                'config' => array(
                    'request_type' => $d[2],
                    'reviewer_role' => $d[2] === 'attendance_correction' ? 'hr_admin' : 'reporting_manager',
                    'fallback_reviewer_role' => 'hr_admin',
                    'approval_levels' => 1,
                    'require_reason' => 1,
                    'require_evidence' => 0,
                    'minimum_notice_days' => $d[4],
                    'maximum_retroactive_days' => $d[5],
                    'allow_self_approval' => 0,
                    'action_after_approval' => $d[6],
                ),
            ));
        }
        return $rows;
    }

    /**
     * @return array<string,mixed>
     */
    private static function flattenLeavePolicyConfig(): array
    {
        $flat = array();
        foreach (AttendanceStandardPolicies::leaves() as $type => $defaults) {
            foreach ($defaults as $key => $value) {
                if (in_array($key, array('leave_type', 'label', 'source'), true)) {
                    continue;
                }
                $flat[$type . '_' . $key] = $value;
            }
        }
        foreach (array('casual_leave', 'sick_leave', 'earned_leave') as $prefix) {
            if (!array_key_exists($prefix . '_balance_required', $flat)) {
                $flat[$prefix . '_balance_required'] = 1;
            }
            if (!array_key_exists($prefix . '_requires_approval', $flat)) {
                $flat[$prefix . '_requires_approval'] = 1;
            }
        }
        $flat['unpaid_leave_is_paid'] = 0;
        $flat['unpaid_leave_balance_required'] = 0;
        $flat['unpaid_leave_lop_after_exhaustion'] = 1;
        $flat['unpaid_leave_requires_approval'] = 1;

        // Suggested values for NEW draft records only; do not change runtime defaults.
        $flat['casual_leave_carry_forward'] = 0;
        $flat['casual_leave_max_carry_forward'] = 0;
        $flat['earned_leave_annual_entitlement'] = 15.0;
        $flat['earned_leave_monthly_accrual'] = 1.25;
        return $flat;
    }

    /** Read-only reference definitions; never inserted into operational tables. */
    public static function referenceOnly(): array
    {
        $items = array();
        $add = static function ($workspace, $name, $description, array $details) use (&$items) {
            $items[$workspace][] = array('name' => $name, 'description' => $description, 'details' => $details, 'reference_only' => true);
        };
        $add('shifts', 'Half Day Shift', '09:00–13:00 · 4-hour scheduled span', array('Shift code'=>'HALF-DAY','Start'=>'09:00','End'=>'13:00','Availability'=>'Reference only: create it as a custom shift. Attendance policies now credit a full contracted four-hour shift as a full day.'));
        $add('shifts', 'Flexible Shift', 'Flexible working window', array('Working window'=>'Company-defined','Required duration'=>'Company-defined','Availability'=>'Reference only: flexible shift calculation is not implemented.'));
        foreach (self::byWorkspace('work-schedule') as $t) {
            if (($t['rule_type'] ?? '') !== 'weekly_off_policy' || !empty($t['create_on_init'])) continue;
            $c = $t['config'];
            $patterns = array('none'=>'No additional Saturday off','all'=>'All Saturdays','2_4'=>'2nd and 4th Saturdays','1_3'=>'1st and 3rd Saturdays');
            $add('weekly-off', $t['name'], $t['description'], array('Primary rest day'=>ucfirst($c['primary_weekly_off']),'Saturday pattern'=>$patterns[$c['saturday_rule']],'Paid weekly off'=>'Suggested: Yes','How to use'=>'Edit the existing weekly off policy with a new effective date; do not activate overlapping company policies.'));
        }
        $add('holidays','Standard Company Calendar','Company calendar setup',array('Year'=>'Current year','Working days'=>'Resolved from weekly off policy','Holiday dates'=>'Add verified company and applicable public holidays','Special working days'=>'Only where supported by the calendar backend','Availability'=>'Calendar guidance; no invented dates or separate calendar records.'));
        $leave = array(
            array('Maternity Leave','ML','Applicable entitlement','Eligibility and applicable statutory requirements'),
            array('Paternity Leave','PL','Company / applicable entitlement','Eligibility-based'),
            array('Compensatory Off','CO','Earned balance','Approved additional work and expiry'),
            array('Bereavement Leave','BL','3 days per event (suggested)','Company-confirmed eligibility'),
            array('Marriage Leave','MRL','5 days per event (suggested)','Company-confirmed eligibility'),
            array('Optional Holiday','OH','2 days per year (suggested)','Eligible holiday calendar'),
            array('Special Leave','SPL','Case by case','Company-confirmed eligibility'),
        );
        // Additional leave types now have editable draft starter records.
        foreach (array('Compensatory Off'=>'Reporting Manager / HR','Shift Change Request'=>'Reporting Manager','Weekly Off Change'=>'HR Administrator','Holiday Work Request'=>'Reporting Manager','Leave Encashment'=>'HR / Payroll') as $name=>$reviewer) {
            $add('approval-rules',$name,'Proposed request workflow',array('Suggested reviewer'=>$reviewer,'Approval levels'=>'1','Auto approval'=>'Disabled','Availability'=>'Reference only: request lifecycle and reviewer routing must be implemented before activation.'));
        }
        return $items;
    }

    private static function warmIndex(): void
    {
        if (self::$index !== null) {
            return;
        }
        self::$index = array();
        foreach (self::all() as $template) {
            self::$index[(string) $template['template_id']] = $template;
        }
    }
}