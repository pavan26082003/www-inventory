<?php
// V2 configuration integration; shared leave and overtime policy integration.
$av2Asset = function ($file) { return htmlspecialchars(base_url($file), ENT_QUOTES, 'UTF-8'); };
require __DIR__.'/partials/live-context.php';
?>
<link rel="stylesheet" href="<?= $av2Asset('HRMS_Assets/css/attendance-settings-v2/workspace.css') ?>?v=13">
<link rel="stylesheet" href="<?= $av2Asset('HRMS_Assets/css/attendance-settings-v2/mobile.css') ?>?v=11">
<?php $av2SubCss = FCPATH . 'HRMS_Assets/css/attendance-settings-v2/employee-setup-sub.css'; ?>
<link rel="stylesheet" href="<?= $av2Asset('HRMS_Assets/css/attendance-settings-v2/employee-setup-sub.css') ?>?v=<?= is_file($av2SubCss) ? (int) filemtime($av2SubCss) : 1 ?>">
<div class="av2" data-av2-root>
<script type="application/json" class="av2-live-config"><?= json_encode($av2Config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?php require __DIR__.'/partials/page-header.php'; require __DIR__.'/partials/summary-cards.php'; ?>
<?php require __DIR__.'/partials/navigation.php'; ?>
<div class="av2-feedback" role="status" aria-live="polite" hidden></div>
<?php require __DIR__.'/partials/defaults-panel.php'; ?>
<?php
require __DIR__.'/work-schedule/shifts.php';
require __DIR__.'/work-schedule/weekly-off.php';
require __DIR__.'/work-schedule/holidays.php';
require __DIR__.'/attendance-rules/policies.php';
require __DIR__.'/attendance-rules/profiles.php';
require __DIR__.'/deductions-bonuses/rule-register.php';
require __DIR__.'/leave-requests/leave-policies.php';
require __DIR__.'/leave-requests/approval-rules.php';
?>
</div>
<script src="<?= $av2Asset('HRMS_Assets/js/attendance-settings-v2/employee-setup.js') ?>?v=<?= (int) @filemtime(FCPATH . 'HRMS_Assets/js/attendance-settings-v2/employee-setup.js') ?>"></script>
<script src="<?= $av2Asset('HRMS_Assets/js/attendance-settings-v2/index.js') ?>?v=21"></script>
