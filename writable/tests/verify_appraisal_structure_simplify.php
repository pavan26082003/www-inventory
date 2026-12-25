<?php
$src = file_get_contents('c:/Program Files/Ampps/www/app/Models/HRMS/HRMSAppraisalsModel.php');
$methods = array(
  'runInAppraisalTransaction','beginAppraisalTransaction','commitAppraisalTransaction','rollbackAppraisalTransaction',
  'appraisalStatusTransitionMap','assertAppraisalStatusTransition','assertAppraisalDateWindow','canBypassAppraisalDeadline',
  'appraisalDeadlineRulesFromCycleBrand','closeAppraisalCycle','forceCloseAppraisalCycle','reopenAppraisalCycle',
  'cancelAppraisalCycle','archiveAppraisalCycle','reopenAppraisalAssignment','publishCycle','saveCycle',
  'buildCycleIncompleteInventory','supersedeAssignmentRevisionDependents'
);
$ok = true;
foreach ($methods as $m) {
  preg_match_all('/function\s+' . preg_quote($m, '/') . '\s*\(/', $src, $mm);
  $n = count($mm[0]);
  if ($n !== 1) {
    echo "BAD $m count=$n\n";
    $ok = false;
  }
}
if (preg_match('/\buse\s+AppraisalIntegrityTrait\b|appraisalCycleService\s*\(|new\s+\\\\App\\\\Services\\\\HRMS\\\\AppraisalCycleService/', $src)) {
  echo "STALE_REF_IN_MODEL\n";
  $ok = false;
}
$ctrl = file_get_contents('c:/Program Files/Ampps/www/API/V1/HRMS/HRMSAppraisalsApiController.php');
$map = array(
  'close_cycle' => 'closeAppraisalCycle',
  'force_close_cycle' => 'forceCloseAppraisalCycle',
  'reopen_cycle' => 'reopenAppraisalCycle',
  'cancel_cycle' => 'cancelAppraisalCycle',
  'archive_cycle' => 'archiveAppraisalCycle',
  'reopen_assignment' => 'reopenAppraisalAssignment',
  'publish_cycle' => 'publishCycle',
);
foreach ($map as $c => $m) {
  if (!preg_match('/function\s+' . preg_quote($c, '/') . '\s*\(/', $ctrl)) {
    echo "CTRL_MISSING $c\n"; $ok = false;
  }
  if (strpos($ctrl, $m) === false) {
    echo "CTRL_NO_CALL $c->$m\n"; $ok = false;
  }
}
echo $ok ? "ALL_CHECKS_OK\n" : "CHECKS_FAILED\n";
exit($ok ? 0 : 1);
