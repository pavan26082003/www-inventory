<?php
$t = file_get_contents(__DIR__ . '/../employee-master-reconciliation/e2e-audit-probe-20260725.txt');
if (substr($t, 0, 2) === "\xFF\xFE" || substr($t, 0, 2) === "\xFE\xFF") {
    $t = mb_convert_encoding($t, 'UTF-8', 'UTF-16');
}
$t = str_replace("\r\n", "\n", $t);
$want = array('ORG_UNITS_ALL','DEPT_REFERENCES','ORG_UNIT_POSITION_REFS','TABLES_WITH_DEPARTMENT_ID','FK_ON_ORG_TABLES','ACTIVE_EMPLOYEES_IDENTITY','POSITIONS_ALL','SEATS_ALL','ASSIGNMENTS_ACTIVE','AUDIT_LOG_RECENT_ORG','HEADCOUNT_PLANS');
preg_match_all('/===== (\w+) =====\n(.*?)(?=\n===== |\nAUDIT_PROBE_DONE)/s', $t, $m, PREG_SET_ORDER);
foreach ($m as $sec) {
    if (in_array($sec[1], $want, true)) {
        echo '### ' . $sec[1] . PHP_EOL . trim($sec[2]) . PHP_EOL . PHP_EOL;
    }
}
