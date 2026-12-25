<?php
$today = date('Y-m-d');
$employmentDone = trim((string) ($employee['joining_date'] ?? '')) !== '' && trim((string) ($employee['department_id'] ?? '')) !== '';
$identityDone = !empty($factorIdentityLinked);
$documentsDone = count($documents) > 0;
$destination = null;
foreach ($bankAccounts as $bankRow) {
    if (!empty($bankRow['is_primary_payroll'])) {
        $destination = $bankRow;
        break;
    }
}
$bankSelected = is_array($destination);
$bankVerified = $bankSelected && strtolower((string) ($destination['verification_status'] ?? '')) === 'verified';
$statutoryStatus = strtolower((string) ($statutoryProfile['status'] ?? 'not_configured'));
$statutoryReady = in_array($statutoryStatus, array('ready', 'active'), true);
$activeSalary = null;
foreach ($salaryStructures as $structureRow) {
    $from = (string) ($structureRow['effective_from'] ?? '');
    $to = (string) ($structureRow['effective_to'] ?? '');
    if (($structureRow['status'] ?? '') === 'active' && $from !== '' && $from <= $today && ($to === '' || $to >= $today)) {
        $activeSalary = $structureRow;
        break;
    }
}
$steps = array(
    array('Employment details', $employmentDone ? 'Ready' : 'Missing', $employmentDone ? '' : 'Blocking', 'employment'),
    array('Identity linkage', $identityDone ? 'Ready' : 'Missing', $identityDone ? '' : 'Warning', 'identity'),
    array('Employee documents', $documentsDone ? 'Ready' : 'Missing', $documentsDone ? '' : 'Warning', 'documents'),
    array('Payroll bank destination', $bankSelected ? 'Ready' : 'Missing', 'Warning', 'bank'),
    array('Bank verification', $bankVerified ? 'Ready' : ($bankSelected ? 'Needs Review' : 'Not Applicable'), 'Warning', 'bank'),
    array('Statutory information', $statutoryReady ? 'Ready' : ($statutoryStatus === 'not_configured' ? 'Missing' : 'Needs Review'), $statutoryReady ? '' : 'Warning', 'statutory'),
    array('Active salary', $activeSalary ? 'Ready' : 'Missing', $activeSalary ? '' : 'Blocking', 'salary'),
    array('Payroll period', $activeSalary && $employmentDone ? 'Ready' : 'Needs Review', 'Warning', 'salary'),
);
?>
<div class="er-overview-card" data-er-readiness>
    <div class="er-overview-title"><strong>Payroll readiness</strong></div>
    <div class="er-metric-grid">
        <?php foreach ($steps as $step): ?>
            <div class="er-metric">
                <span><?= er1_esc($step[0]); ?></span>
                <strong><?= er1_esc($step[1]); ?></strong>
                <?php if ($step[2] !== '' && in_array($step[3], array('documents', 'bank', 'statutory', 'salary'), true)): ?>
                    <button type="button" class="er-link-btn" data-er-open-setup="<?= er1_esc($step[3]); ?>">Open section</button>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="er-card-note">This readiness card is separate from the four-section setup count. Missing bank details do not block a salary draft. A completed setup does not mean payroll has been processed.</p>
</div>
