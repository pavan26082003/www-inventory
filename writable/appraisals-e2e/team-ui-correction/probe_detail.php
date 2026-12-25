<?php
$root = 'c:/Program Files/Ampps/www';
chdir($root);
$_SERVER['HTTP_HOST'] = 'localhost';
spl_autoload_register(function ($class) use ($root) {
    foreach (['Config\\' => "$root/app/Config/", 'App\\' => "$root/app/"] as $prefix => $base) {
        $len = strlen($prefix);
        if (strncmp($prefix, $class, $len) !== 0) continue;
        $file = $base . str_replace('\\', '/', substr($class, $len)) . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
$model = new App\Models\HRMS\Appraisals\AppraisalManagerReviewModel();
$detail = $model->getTeamReviewDetail(1, 1, 146, ['permissions' => ['*'], 'role_keys' => ['admin']]);
$out = [
  'ok' => is_array($detail),
  'keys' => is_array($detail) ? array_keys($detail) : [],
  'self_sections_type' => gettype($detail['self_sections'] ?? null),
  'manager_sections_type' => gettype($detail['manager_sections'] ?? null),
  'self_count' => is_array($detail['self_sections'] ?? null) ? count($detail['self_sections']) : -1,
  'mgr_count' => is_array($detail['manager_sections'] ?? null) ? count($detail['manager_sections']) : -1,
];
if (!empty($detail['self_sections'][0])) {
  $s = $detail['self_sections'][0];
  $out['self0_keys'] = array_keys($s);
  $out['self0_name'] = $s['section_name'] ?? null;
  $out['self0_qcount'] = isset($s['questions']) ? count($s['questions']) : -1;
  if (!empty($s['questions'][0])) {
    $q = $s['questions'][0];
    $out['q0'] = [
      'id' => $q['question_id'] ?? null,
      'text' => substr((string)($q['question_text'] ?? ''), 0, 80),
      'type' => $q['question_type'] ?? null,
      'answered' => $q['is_answered'] ?? null,
    ];
  }
}
if (!empty($detail['manager_sections'][0])) {
  $s = $detail['manager_sections'][0];
  $out['mgr0_name'] = $s['section_name'] ?? null;
  $out['mgr0_qcount'] = isset($s['questions']) ? count($s['questions']) : -1;
  if (!empty($s['questions'][0])) {
    $q = $s['questions'][0];
    $out['mq0'] = [
      'id' => $q['question_id'] ?? null,
      'text' => substr((string)($q['question_text'] ?? ''), 0, 80),
      'required' => $q['is_required'] ?? null,
      'answered' => $q['is_answered'] ?? null,
    ];
  }
}
file_put_contents("$root/writable/appraisals-e2e/team-ui-correction/detail-146-live.json", json_encode($detail, JSON_PRETTY_PRINT));
echo json_encode($out, JSON_PRETTY_PRINT), PHP_EOL;
