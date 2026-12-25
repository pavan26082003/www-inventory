<?php
require dirname(dirname(__DIR__)) . '/tests/appraisals/e2e/bootstrap.php';
$m = new \App\Models\HRMS\Employees\EmployeeBaseModel();
$r = $m->queryPublic("SHOW TABLES LIKE 'hrms\\_%bak%ldr%'");
if (!$r) {
    $r = $m->queryPublic("SHOW TABLES LIKE '%_bak_%'");
}
foreach ((array) $r as $row) {
    echo implode(' | ', array_values((array) $row)) . "\n";
}
echo "---\n";
$r2 = $m->queryPublic("SHOW TABLES LIKE 'bak_ldr%'");
foreach ((array) $r2 as $row) {
    echo implode(' | ', array_values((array) $row)) . "\n";
}
echo "---\n";
$r3 = $m->queryPublic("SHOW TABLES LIKE '%ldr_v1%'");
foreach ((array) $r3 as $row) {
    echo implode(' | ', array_values((array) $row)) . "\n";
}
