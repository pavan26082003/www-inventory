<?php
$av2Records = [];
$av2Assignments = $shift_scope_assignments ?? [];
foreach (($shifts ?? []) as $row) {
    $items = []; $isDefault = false;
    foreach ($av2Assignments as $a) {
        if ((int)$a['shift_id'] !== (int)$row['id']) continue;
        $effective = ($a['status'] ?? '') === 'active' && ($a['rule_status'] ?? '') === 'active' && $a['effective_from'] <= $av2Today && (empty($a['effective_to']) || $a['effective_to'] >= $av2Today);
        if ($effective && $a['scope_type'] === 'company') $isDefault = true;
        $items[] = ['id'=>(string)$a['id'],'scope'=>(string)$a['scope_type'],'target'=>(string)$a['target_name'],'from'=>(string)$a['effective_from'],'to'=>(string)($a['effective_to'] ?? ''),'status'=>(string)$a['status'],'rule_status'=>(string)$a['rule_status'],'effective'=>$effective];
    }
    $av2Records[] = ['id'=>(string)$row['id'],'name'=>$row['shift_name'],'code'=>$row['shift_code'],'start'=>substr($row['start_time'],0,5),'end'=>substr($row['end_time'],0,5),'kind'=>'Fixed','scope'=>'Company','active'=>$row['status']==='active','default_shift'=>$isDefault,'assignments'=>$items,'read_only'=>!empty($row['branch_id'])];
}
$av2Definition = $av2DefinitionBase('shifts','Shifts','Manage named work schedules and dated assignments.','clock',[
    $av2Section('Shift information',[$av2Field('name','Shift name','text','',['required'=>true]),$av2Field('code','Shift code','text','')]),
    $av2Section('Working schedule',[$av2Field('start','Start time','time','09:00',['required'=>true]),$av2Field('end','End time','time','18:00',['required'=>true])]),
],$av2Records,['preview'=>'shift','note'=>'Shift templates store start/end only. Weekly rest, paid breaks and qualifying hours belong to their respective policies. Create a new shift for changed timings where history must be preserved.']);
require __DIR__.'/../partials/workspace.php';
