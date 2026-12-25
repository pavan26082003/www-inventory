<?php
$panel = '';
try {
    $panel = (string) (service('request')->getGet('panel') ?: '');
} catch (\Throwable $e) {
    $panel = '';
}
if ($panel !== 'department') {
    $panel = 'employee';
}
$ilgIcon = 'briefcase';
$ilgTitle = 'Item Custody';
$ilgText = 'Employee custody and department custody will share the custody location already used when a handover is confirmed. This register is not open yet.';
$ilgPageKey = 'logistics-custody';
$ilgFilters = array('employee' => 'Employee Custody', 'department' => 'Department Custody');
$ilgActive = $panel;
$ilgMessage = $panel === 'department'
    ? 'Department custody is not available yet. Confirming a handover can already move stock into the warehouse custody location. This page does not list those balances.'
    : 'Employee custody is not available yet. Confirming a handover can already move stock into the warehouse custody location. This page does not list those balances.';
include __DIR__ . '/partials/pending.php';
