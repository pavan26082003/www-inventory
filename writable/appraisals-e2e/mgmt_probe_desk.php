<?php
$root = 'c:/Program Files/Ampps/www';
chdir($root);
$_SERVER['HTTP_HOST']='localhost';
spl_autoload_register(function ($class) use ($root) {
    foreach (['Config\\'=>"$root/app/Config/",'App\\'=>"$root/app/"] as $prefix=>$base) {
        $len=strlen($prefix);
        if (strncmp($prefix,$class,$len)!==0) continue;
        $file=$base.str_replace('\\','/',substr($class,$len)).'.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
$model = new App\Models\HRMS\Appraisals\AppraisalWorkflowModel();
$ctx = [
  'permissions' => ['*'],
  'role_keys' => ['admin'],
  'role_key' => 'admin',
  'user_type' => 'brand_admin',
];
$data = $model->getApprovalDeskPageData(1, 1, ['assignment_id' => 146], $ctx);
$sel = $data['selected_assignment'] ?? null;
$out = [
  'can_manage_management' => $data['can_manage_management'] ?? null,
  'can_manage_department' => $data['can_manage_department'] ?? null,
  'row_count' => count($data['rows'] ?? []),
];
if ($sel) {
  $out['assignment_id'] = $sel['assignment_id'] ?? $sel['id'] ?? null;
  $out['status'] = $sel['status'] ?? null;
  $out['next_step_key'] = $sel['next_step_key'] ?? null;
  $out['next_step_label'] = $sel['next_step_label'] ?? null;
  $out['management_approval_status'] = $sel['management_approval_status'] ?? null;
  $out['department_approval_status'] = $sel['department_approval_status'] ?? null;
  $out['stage'] = $sel['stage'] ?? null;
  $out['keys'] = array_slice(array_keys($sel), 0, 40);
}
// Also find any pending management in all rows
$pending = [];
foreach (($data['rows'] ?? []) as $row) {
  if (($row['management_approval_status'] ?? '') === 'pending' || ($row['next_step_key'] ?? '') === 'management') {
    $pending[] = [
      'assignment_id' => $row['assignment_id'] ?? null,
      'employee' => $row['employee_name'] ?? null,
      'next' => $row['next_step_key'] ?? null,
      'mgmt' => $row['management_approval_status'] ?? null,
      'dept' => $row['department_approval_status'] ?? null,
      'status' => $row['status'] ?? null,
    ];
  }
}
$out['managementish_rows'] = $pending;
file_put_contents("$root/writable/appraisals-e2e/mgmt_desk_146.json", json_encode($sel, JSON_PRETTY_PRINT));
echo json_encode($out, JSON_PRETTY_PRINT), PHP_EOL;
