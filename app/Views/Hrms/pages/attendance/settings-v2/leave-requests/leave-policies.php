<?php
// Individual leave editors project the existing shared dated policy. No new database rows per type.
$av2Records=[];
$leaveDefaults=\App\Services\HRMS\Attendance\AttendanceStandardPolicies::leaves();
$leaveFields=[];
foreach ($leaveDefaults as $type=>$defaults) {
    $f=[];
    $f[]=$av2Field($type.'_enabled','Enable '.$defaults['label'],'checkbox',!empty($defaults['enabled']));
    if ($type !== 'unpaid_leave') {
        foreach (['annual_entitlement'=>'Annual entitlement (days)','monthly_accrual'=>'Monthly credit (days)','max_carry_forward'=>'Maximum carry-forward (days)'] as $k=>$label) {
            $f[]=$av2Field($type.'_'.$k,$label,'number',(float)$defaults[$k],['min'=>0,'max'=>366,'step'=>0.01,'required'=>true]);
        }
        foreach (['is_paid'=>'Paid leave','carry_forward'=>'Allow carry-forward','lop_after_exhaustion'=>'Allow loss of pay after balance exhaustion'] as $k=>$label) $f[]=$av2Field($type.'_'.$k,$label,'checkbox',!empty($defaults[$k]));
    }
    foreach (['max_request_days'=>'Maximum working days per request','max_monthly_days'=>'Maximum working days per month','max_consecutive_days'=>'Maximum consecutive working days'] as $k=>$label) $f[]=$av2Field($type.'_'.$k,$label,'number',(float)$defaults[$k],['min'=>0.5,'max'=>366,'step'=>0.5,'required'=>true]);
    foreach (['minimum_notice_days'=>'Advance notice (days)','maximum_retroactive_days'=>'Maximum retrospective days'] as $k=>$label) $f[]=$av2Field($type.'_'.$k,$label,'number',(int)$defaults[$k],['min'=>0,'max'=>366,'step'=>1,'required'=>true]);
    $f[]=$av2Field($type.'_allow_half_day','Allow half-day leave','checkbox',!empty($defaults['allow_half_day']));
    $section=$av2Section($defaults['label'],$f);
    $section['leave_type']=$type;
    $leaveFields[]=$section;
}
$customSections = [
    $av2Section('Leave information', [
        $av2Field('custom_name','Leave name','text','',['required'=>true]),
        $av2Field('custom_code','Leave code','text','',['required'=>true]),
        $av2Field('custom_is_paid','Paid leave','checkbox',true),
        $av2Field('custom_from','Effective from','date',$av2Today,['required'=>true]),
    ]),
    $av2Section('Entitlement & accrual', [
        $av2Field('custom_allocation','Allocation method','select','annual',['options'=>[['value'=>'annual','label'=>'Annual'],['value'=>'monthly','label'=>'Monthly'],['value'=>'per_event','label'=>'Per event'],['value'=>'earned','label'=>'Earned balance'],['value'=>'approval','label'=>'Approval-based']]]),
        $av2Field('custom_entitlement','Entitlement (days)','number',0,['min'=>0,'max'=>366,'step'=>0.5,'required'=>true]),
        $av2Field('custom_carry_forward','Allow carry forward','checkbox',false),
        $av2Field('custom_carry_limit','Carry-forward limit (days)','number',0,['min'=>0,'max'=>366,'step'=>0.5,'required'=>true]),
    ]),
    $av2Section('Request restrictions', [
        $av2Field('custom_max_request_days','Maximum days per request','number',366,['min'=>0.5,'max'=>366,'step'=>0.5,'required'=>true]),
        $av2Field('custom_notice_days','Advance notice (days)','number',0,['min'=>0,'max'=>366,'step'=>1,'required'=>true]),
        $av2Field('custom_allow_half_day','Allow half day','checkbox',true),
        $av2Field('custom_document_required','Supporting document required','checkbox',false),
    ]),
];
foreach ($customSections as &$section) $section['leave_type']='custom_draft';
unset($section);
// Company leave types are versioned: only the latest version of each code is listed; earlier versions keep resolving for their dates.
$av2LatestCustom=[];
foreach (($rules ?? []) as $row) {
    if ($row['rule_type'] !== 'custom_leave_type') continue;
    $code=strtoupper((string)(($row['config'] ?? [])['leave_code'] ?? ''));
    $from=(string)(($av2Sets[(int)$row['rule_set_id']] ?? [])['effective_from'] ?? '');
    if (!isset($av2LatestCustom[$code]) || $from > $av2LatestCustom[$code]['from'] || ($from === $av2LatestCustom[$code]['from'] && (int)$row['id'] > $av2LatestCustom[$code]['id'])) $av2LatestCustom[$code]=['id'=>(int)$row['id'],'from'=>$from];
}
foreach (($rules ?? []) as $row) {
    if ($row['rule_type'] === 'custom_leave_type') {
        $customCode=strtoupper((string)(($row['config'] ?? [])['leave_code'] ?? ''));
        if (($av2LatestCustom[$customCode]['id'] ?? 0) !== (int)$row['id']) continue;
        $item=$av2ScopeRecord($row,$av2Sets[(int)$row['rule_set_id']] ?? []);
        $c=$row['config'] ?? [];
        $item['id']='custom:'.$row['id']; $item['custom_id']=(int)$row['id'];
        $item['leave_type']='custom_draft'; $item['active']=($row['status']==='active' && ($av2Sets[(int)$row['rule_set_id']]['status'] ?? '')==='active');
        $item['custom_from']=(string)(($av2Sets[(int)$row['rule_set_id']] ?? [])['effective_from'] ?? $av2Today);
        $item['custom_from']=($row['status']==='active') ? date('Y-m-d', strtotime($av2Today.' +1 day')) : max($item['custom_from'], $av2Today);
        $item['custom_name']=$row['rule_name']; $item['custom_code']=(string)($c['leave_code']??'');
        $item['custom_revision']=hash('sha256',(string)$row['rule_name']."\n".(string)($row['config_json']??''));
        $item['read_only']=empty($av2CanManageSharedPolicies) || !in_array($row['status'],['draft','active','inactive'],true);
        foreach ($customSections as $section) foreach ($section['fields'] as $f) {
            $key=$f['key']; if (in_array($key,['custom_name','custom_code','custom_from'],true)) continue;
            $v=$c[substr($key,7)]??$f['default'];
            $item[$key]=$f['type']==='checkbox'?!empty($v):($f['type']==='number'?(float)$v:$v);
        }
        $av2Records[]=$item; continue;
    }
    if ($row['rule_type'] !== 'leave_cl_policy') continue;
    $rec=$av2ScopeRecord($row,$av2Sets[(int)$row['rule_set_id']] ?? []);
    $c=$row['config'] ?? [];
    foreach (['cl_per_year'=>'annual_entitlement','cl_per_month'=>'monthly_accrual','carry_forward'=>'carry_forward','max_carry_forward'=>'max_carry_forward','lop_after_cl_exhausted'=>'lop_after_exhaustion','lop_after_exhausted'=>'lop_after_exhaustion'] as $old=>$new) {
        $key='casual_leave_'.$new;
        if (!array_key_exists($key,$c) && array_key_exists($old,$c)) $c[$key]=$c[$old];
    }
    foreach ($leaveFields as $section) foreach ($section['fields'] as $field) {
        $key=$field['key']; $v=$c[$key] ?? $field['default'];
        $rec[$key]=$field['type']==='checkbox'?!empty($v):(float)$v;
    }
    $rec['read_only']=$rec['read_only'] || empty($av2CanManageSharedPolicies);
    $rec['policy_id']=(string)$row['id'];
    $rec['policy_name']=$rec['name'];
    $rec['policy_revision']=hash('sha256',(string)($row['config_json'] ?? ''));
    foreach ($leaveDefaults as $type=>$definition) {
        $item=$rec;
        $item['id']=$rec['policy_id'].':'.$type;
        $item['leave_type']=$type;
        $item['name']=$definition['label'];
        $item['kind']=$type==='unpaid_leave'?'Unpaid':'Paid';
        $item['active']=$rec['active'] && !empty($rec[$type.'_enabled']);
        $av2Records[]=$item;
    }
}
$av2LeaveScopeSection=$av2Section('Effective dates',$av2ScopeFields); $av2LeaveScopeSection['not_for']=['custom_draft'];
$av2Definition=$av2DefinitionBase('leave-policies','Leave Types','Edit individual leave types and their entitlements.','calendar-heart',array_merge([$av2LeaveScopeSection],$leaveFields,$customSections),$av2Records,['shared_policy'=>true,'individual_leave'=>true,'can_manage'=>$av2CanManageSharedPolicies,'note'=>'Edit the selected leave type and its entitlement. Changes are saved in a dated company policy version; other leave types retain their values. Activating a standard draft applies to the complete leave policy. Company leave types are activated individually and become available to employees from their effective date; changing an active leave type creates a new dated version. Approval is required; unpaid leave is always loss of pay.']);
require __DIR__.'/../partials/workspace.php';
