<?php
$av2Records=[];
$av2Defaults=\App\Services\HRMS\Attendance\AttendanceStandardPolicies::attendance();
foreach (($rules ?? []) as $row) {
    if ($row['rule_type'] !== 'attendance_policy') continue;
    $c = array_replace($av2Defaults,$row['config'] ?? []); $rec=$av2ScopeRecord($row,$av2Sets[(int)$row['rule_set_id']] ?? []);
    $rec['present']=(int)$c['minimum_full_day_minutes'];$rec['half']=(int)$c['minimum_half_day_minutes'];$rec['late']=(int)$c['grace_minutes'];$rec['early']=(int)($c['early_exit_grace_minutes'] ?? 0);$rec['repeat']=(int)($c['repeat_punch_seconds'] ?? 60);$rec['paid_break']=(int)($c['paid_break_minutes'] ?? 0);$rec['absent']=!empty($c['auto_mark_absent']);
    $av2Records[]=$rec;
}
$num=static function ($key,$label,$default,$min,$max) use ($av2Field) {return $av2Field($key,$label,'number',$default,['min'=>$min,'max'=>$max,'step'=>1,'required'=>true]);};
$av2Definition=$av2DefinitionBase('policies','Attendance Policies','Manage qualifying hours and existing punch rules.','fingerprint',[
    $av2Section('Effective dates',$av2ScopeFields),
    $av2Section('Working hours & thresholds',[$num('present','Present minimum (minutes)',(int)$av2Defaults['minimum_full_day_minutes'],1,1440),$num('half','Half Day minimum (minutes)',(int)$av2Defaults['minimum_half_day_minutes'],1,1439)]),
    $av2Section('Punctuality',[$num('late','Late grace (minutes)',(int)$av2Defaults['grace_minutes'],0,1440),$num('early','Early-exit grace (minutes)',(int)$av2Defaults['early_exit_grace_minutes'],0,1440)]),
    $av2Section('Sessions & breaks',[$num('repeat','Repeated-punch protection (seconds)',60,0,86400),$num('paid_break','Authorized paid break (minutes)',0,0,1440)]),
    $av2Section('Missing punches',[$av2Field('absent','Mark absent when both punches are missing','checkbox',!empty($av2Defaults['auto_mark_absent']))]),
],$av2Records,['preview'=>'attendance','note'=>'Policy Simulator uses the attendance calculation engine and never writes attendance or payroll. Incomplete sequences stay in review. Early-exit grace affects punctuality minutes only. Thresholds alone do not finalize payroll.']);
require __DIR__.'/../partials/workspace.php';
