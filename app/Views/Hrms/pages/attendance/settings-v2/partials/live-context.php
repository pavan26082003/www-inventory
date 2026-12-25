<?php
// V2 uses V1 data contracts. Never substitute sample records for failed live loads.
$av2CanManageSharedPolicies = !empty($can_manage_organization_rules) && !empty($av2_shared_policy_manage);
$av2Today = date('Y-m-d');
$av2Choices = static function (array $rows, string $label, bool $optional = true): array {
    $out = $optional ? [['value'=>'','label'=>'Not selected']] : [['value'=>'','label'=>'Choose a record']];
    foreach ($rows as $row) {
        $name = (string) ($row[$label] ?? $row['id'] ?? '');
        if ($label === 'display_name' && !empty($row['employee_code'])) $name .= ' · ' . $row['employee_code'];
        if (isset($row['status']) && $row['status'] !== 'active') $name .= ' (' . $row['status'] . ')';
        $out[] = ['value'=>(string)$row['id'], 'label'=>$name];
    }
    return $out;
};
$av2Branches = $av2Choices($lookups['branches'] ?? [], 'branch_name');
$av2Departments = $av2Choices($lookups['departments'] ?? [], 'department_name');
$av2Employees = $av2Choices($lookups['employees'] ?? [], 'display_name', false);
$av2Sets = [];
foreach (($rule_sets ?? []) as $row) $av2Sets[(int)$row['id']] = $row;
$av2OriginLabel = static function (array $config): string {
    $origin = strtolower(trim((string) ($config['_origin'] ?? '')));
    if ($origin === 'system_template' || ($origin === '' && !empty($config['_template_id']))) {
        return 'system';
    }
    if ($origin === 'customized' || $origin === 'custom') {
        return 'custom';
    }
    return 'company';
};
$av2ScopeRecord = static function (array $row, array $set) use ($av2OriginLabel): array {
    $scope = (string)($set['scope_type'] ?? $row['scope_type'] ?? 'company');
    $target = $scope === 'branch' ? ($set['branch_name'] ?? $set['branch_id'] ?? '') : ($scope === 'department' ? ($set['department_name'] ?? $set['department_id'] ?? '') : ($scope === 'employee' ? ($set['employee_name'] ?? $set['user_id'] ?? '') : ($set['designation_name'] ?? '')));
    $config = is_array($row['config'] ?? null) ? $row['config'] : array();
    $ruleStatus = (string) ($row['status'] ?? '');
    $setStatus = (string) ($set['status'] ?? '');
    $isActive = $ruleStatus === 'active' && $setStatus === 'active';
    if ($ruleStatus === 'draft') {
        $isActive = false;
    }
    $editableScope = in_array($scope, array('company', 'branch', 'department'), true);
    $editableStatus = in_array($ruleStatus, array('active', 'draft'), true) && in_array($setStatus, array('active', 'draft'), true);
    return array(
        'id' => (string) $row['id'],
        'name' => (string) $row['rule_name'],
        'active' => $isActive,
        'scope' => ucfirst($scope),
        'target' => (string) $target,
        'branch_id' => (string) ($set['branch_id'] ?? ''),
        'department_id' => (string) ($set['department_id'] ?? ''),
        'from' => (string) ($set['effective_from'] ?? ''),
        'to' => (string) ($set['effective_to'] ?? ''),
        'rule_set_id' => (int) $row['rule_set_id'],
        'origin' => $av2OriginLabel($config),
        'template_id' => (string) ($config['_template_id'] ?? ''),
        'rule_status' => $ruleStatus,
        'rule_code' => (string) ($row['rule_code'] ?? ''),
        'status_label' => $ruleStatus === 'draft' ? 'Draft' : '',
        'read_only' => !$editableScope || !$editableStatus,
    );
};
$av2DefinitionBase = static function (string $key, string $title, string $description, string $icon, array $sections, array $records, array $extra = []): array {
    return array_merge(['key'=>$key,'title'=>$title,'description'=>$description,'icon'=>$icon,'sections'=>$sections,'records'=>$records,'live'=>true],$extra);
};
$av2Field = static function (string $key, string $label, string $type, $default, array $extra = []): array {
    return array_merge(['key'=>$key,'label'=>$label,'type'=>$type,'default'=>$default],$extra);
};
$av2Section = static function (string $title, array $fields): array { return ['title'=>$title,'fields'=>$fields]; };
$av2ScopeFields = [
    $av2Field('scope','Scope','select','Company',['options'=>['Company','Branch','Department']]),
    $av2Field('branch_id','Branch','select','',['options'=>$av2Branches,'required'=>true,'when'=>['scope'=>['Branch']]]),
    $av2Field('department_id','Department','select','',['options'=>$av2Departments,'required'=>true,'when'=>['scope'=>['Department']]]),
    $av2Field('from','Effective from','date',$av2Today,['required'=>true]),
    $av2Field('to','Effective to','date',''),
];
// Standard reference cards remain discoverable even before authorized initialization.
// These are separate from saved records and are never submitted as policy IDs.
$av2References = \App\Services\HRMS\Attendance\AttendanceConfigTemplateCatalogue::referenceOnly();
foreach (\App\Services\HRMS\Attendance\AttendanceConfigTemplateCatalogue::initCandidates() as $template) {
    $type = $template['rule_type'] ?? '';
    $key = $template['entity_type'] === 'shift' ? 'shifts' : (array(
        'weekly_off_policy'=>'weekly-off', 'attendance_policy'=>'policies', 'leave_cl_policy'=>'leave-policies', 'custom_leave_type'=>'leave-policies',
        'overtime_policy'=>'financial-rules', 'attendance_deduction_rule'=>'financial-rules', 'attendance_bonus_rule'=>'financial-rules',
        'request_approval_policy'=>'approval-rules'
    )[$type] ?? '');
    if ($key === '') continue; // Presets use the existing employee setup preset manager.
    $c = $template['config'];
    $details = array('Description'=>$template['description'], 'Initial status'=>$template['status_on_create'] === 'active' ? 'Active after safe initialization' : 'Draft — requires review');
    if ($key === 'shifts') $details += array('Shift code'=>$template['code'],'Start'=>$c['start_time'],'End'=>$c['end_time'],'Company default'=>$template['template_id'] === 'shift.general' ? 'Yes, if no existing assignment' : 'No');
    if ($key === 'weekly-off') $details += array('Primary rest day'=>ucfirst($c['primary_weekly_off']),'Saturday pattern'=>$c['saturday_rule'],'Paid weekly off'=>!empty($c['paid_weekly_off']) ? 'Yes' : 'No');
    if ($key === 'policies') $details += array('Present minimum'=>'480 minutes','Half Day minimum'=>'240 minutes','Late grace'=>'15 minutes','Early exit grace'=>'10 minutes','Missing punches'=>'Review');
    if ($type === 'custom_leave_type') $details += ['Leave code'=>$c['leave_code'],'Allocation'=>$c['allocation'],'Suggested entitlement'=>$c['entitlement'],'Activation'=>'Not available until custom leave processing is supported'];
    if ($type === 'leave_cl_policy') $details += array('Casual Leave'=>$c['casual_leave_annual_entitlement'].' days/year','Sick Leave'=>$c['sick_leave_annual_entitlement'].' days/year','Earned Leave'=>$c['earned_leave_annual_entitlement'].' days/year','Unpaid Leave'=>'Approval-based; unpaid','Entitlements'=>'Suggested only; review before activation');
    if ($key === 'financial-rules') $details += $type === 'overtime_policy' ? array('Minimum'=>$c['minimum_overtime_minutes'].' minutes','Rounding'=>$c['rounding_interval_minutes'].' minutes','Enabled'=>'No — review required') : array('Initial amount'=>$c['method'] === 'salary_pct' ? '0%' : '₹0.00','Enabled'=>'No','Evaluation period'=>'Monthly');
    if ($key === 'approval-rules') $details += array('Reviewer'=>ucwords(str_replace('_',' ',$c['reviewer_role'])),'Levels'=>'1','Activation'=>'Not available; existing workflow remains in use');
    $av2References[$key][] = array('name'=>$template['name'],'description'=>$template['description'],'details'=>$details,'template_id'=>$template['template_id'],'code'=>$template['code'],'kind'=>$type === 'attendance_deduction_rule' ? 'Deduction' : ($type === 'attendance_bonus_rule' ? 'Bonus' : ($type === 'overtime_policy' ? 'Overtime' : '')),'reference_only'=>false);
}
$av2Authority = is_array($av2_authority ?? null) ? $av2_authority : [];
$av2Config = ['defaults_manage'=>!empty($av2_defaults_manage),'manage'=>!empty($can_manage_organization_rules),
    'authority'=>['company_wide'=>!empty($av2Authority['company_wide']),'reason'=>(string)($av2Authority['reason'] ?? ''),'message'=>(string)($av2Authority['message'] ?? '')],
    'defaults_bootstrap'=>is_array($av2_defaults_bootstrap ?? null) ? $av2_defaults_bootstrap : ['ran'=>false,'created'=>0,'errors'=>[]],'brand'=>(string)($brand_id ?? ''),'endpoints'=>$organization_endpoints ?? [],'today'=>$av2Today,
    'references'=>$av2References, 'branches'=>$av2Branches,'departments'=>$av2Departments,'employees'=>$av2Employees];
?>