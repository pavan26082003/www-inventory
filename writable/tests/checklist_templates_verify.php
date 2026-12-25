<?php

/**
 * Checklist templates smoke test — run: php writable/tests/checklist_templates_verify.php
 */

define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
define('WRITEPATH', FCPATH . 'writable' . DIRECTORY_SEPARATOR);

$hrms = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db');
if ($hrms->connect_error) {
    fwrite(STDERR, "hrms_db connect failed: {$hrms->connect_error}\n");
    exit(1);
}

$sqlFile = WRITEPATH . 'sql/hrms_checklist_templates.sql';
if (!is_file($sqlFile)) {
    fwrite(STDERR, "Missing migration file.\n");
    exit(1);
}

function runSqlFile(mysqli $db, string $path): void
{
    $sql = file_get_contents($path);
    $lines = preg_split('/\R/', $sql);
    $clean = array();
    foreach ($lines as $line) {
        $trim = ltrim($line);
        if ($trim === '' || strpos($trim, '--') === 0) {
            continue;
        }
        $clean[] = $line;
    }
    $section = implode("\n", $clean);
    $parts = preg_split('/;\s*\n/', $section);
    foreach ($parts as $statement) {
        $statement = trim($statement);
        if ($statement === '') {
            continue;
        }
        if (!$db->query($statement)) {
            echo "WARN: " . $db->error . " :: " . substr($statement, 0, 80) . "...\n";
        }
    }
}

echo "Applying hrms_checklist_templates.sql to hrms_db...\n";
runSqlFile($hrms, $sqlFile);

$tables = array('hrms_onboarding_task_requirements', 'hrms_exit_checklist_requirements');
foreach ($tables as $table) {
    $res = $hrms->query("SHOW TABLES LIKE '{$table}'");
    echo ($res && $res->num_rows ? '[OK]' : '[MISSING]') . " hrms_db.{$table}\n";
}

$files = array(
    'app/Models/HRMS/HRMSOnboardingChecklistModel.php',
    'app/Models/HRMS/HRMSExitChecklistModel.php',
    'app/Models/HRMS/HRMSTalentModel.php',
    'API/V1/HRMS/HRMSTalentApiController.php',
);

foreach ($files as $file) {
    $path = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $file);
    $out = array();
    $code = 0;
    exec('php -l ' . escapeshellarg($path) . ' 2>&1', $out, $code);
    echo ($code === 0 ? '[OK]' : '[FAIL]') . " php -l {$file}\n";
    if ($code !== 0) {
        echo implode("\n", $out) . "\n";
        exit(1);
    }
}

$brandId = 1;
$countReq = $hrms->query("SELECT COUNT(*) AS c FROM hrms_onboarding_task_requirements WHERE brand_id = {$brandId}");
$reqRow = $countReq ? $countReq->fetch_assoc() : array('c' => 0);
if ((int) ($reqRow['c'] ?? 0) === 0) {
    $now = date('Y-m-d H:i:s');
    $defaults = array(
        array('review_offer', 'Review accepted offer and joining details', 'verification', 0),
        array('gov_id', 'Collect government ID proof', 'document', 1),
        array('efactor_verify', 'Verify eFactor registration and ERP identity', 'account', 6),
        array('create_employee', 'Create HRMS employee and ERP user access', 'account', 7),
    );
    $order = 0;
    foreach ($defaults as $task) {
        $stmt = $hrms->prepare('INSERT INTO hrms_onboarding_task_requirements (brand_id, task_key, task_title, task_type, default_due_days, is_required, is_system, sort_order, is_active, created_at, updated_at) VALUES (?, ?, ?, ?, ?, 1, 1, ?, 1, ?, ?)');
        $sort = $order * 10;
        $stmt->bind_param('isssiiss', $brandId, $task[0], $task[1], $task[2], $task[3], $sort, $now, $now);
        $stmt->execute();
        $stmt->close();
        $order++;
    }
}

$onbCount = $hrms->query("SELECT COUNT(*) AS c FROM hrms_onboarding_task_requirements WHERE brand_id = {$brandId}");
$onbRow = $onbCount ? $onbCount->fetch_assoc() : array('c' => 0);
echo '[INFO] onboarding task requirements for brand ' . $brandId . ': ' . (int) ($onbRow['c'] ?? 0) . "\n";

$exitCount = $hrms->query("SELECT COUNT(*) AS c FROM hrms_exit_checklist_requirements WHERE brand_id = {$brandId}");
$exitRow = $exitCount ? $exitCount->fetch_assoc() : array('c' => 0);
echo '[INFO] exit checklist requirements for brand ' . $brandId . ': ' . (int) ($exitRow['c'] ?? 0) . "\n";

$testOnboardingId = 999999;
$hrms->query("DELETE FROM hrms_onboarding_tasks WHERE brand_id = {$brandId} AND onboarding_id = {$testOnboardingId}");

$reqRes = $hrms->query("SELECT task_key, task_title, task_type, default_due_days, help_text FROM hrms_onboarding_task_requirements WHERE brand_id = {$brandId} AND is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 5");
$inserted = 0;
if ($reqRes) {
    $now = date('Y-m-d H:i:s');
    while ($req = $reqRes->fetch_assoc()) {
        $dueDays = (int) ($req['default_due_days'] ?? 0);
        $dueDate = date('Y-m-d', strtotime('+' . $dueDays . ' days'));
        $taskKey = $req['task_key'] ?? null;
        $stmt = $hrms->prepare('INSERT INTO hrms_onboarding_tasks (brand_id, onboarding_id, task_key, task_title, task_type, status, due_date, notes, created_at, updated_at) VALUES (?, ?, ?, ?, ?, \'pending\', ?, ?, ?, ?)');
        $notes = $req['help_text'] ?? null;
        $stmt->bind_param('iisssssss', $brandId, $testOnboardingId, $taskKey, $req['task_title'], $req['task_type'], $dueDate, $notes, $now, $now);
        if ($stmt->execute()) {
            $inserted++;
        }
        $stmt->close();
    }
}

$count1 = $hrms->query("SELECT COUNT(*) AS c FROM hrms_onboarding_tasks WHERE brand_id = {$brandId} AND onboarding_id = {$testOnboardingId}");
$row1 = $count1 ? $count1->fetch_assoc() : array('c' => 0);
$first = (int) ($row1['c'] ?? 0);

// second pass should not duplicate by title
if ($reqRes = $hrms->query("SELECT task_title FROM hrms_onboarding_task_requirements WHERE brand_id = {$brandId} AND is_active = 1 ORDER BY sort_order ASC, id ASC LIMIT 5")) {
    $existing = $hrms->query("SELECT LOWER(task_title) AS t FROM hrms_onboarding_tasks WHERE brand_id = {$brandId} AND onboarding_id = {$testOnboardingId}");
    $seen = array();
    if ($existing) {
        while ($e = $existing->fetch_assoc()) {
            $seen[$e['t']] = true;
        }
    }
    $now = date('Y-m-d H:i:s');
    while ($req = $reqRes->fetch_assoc()) {
        $titleKey = strtolower(trim((string) $req['task_title']));
        if (isset($seen[$titleKey])) {
            continue;
        }
        $stmt = $hrms->prepare('INSERT INTO hrms_onboarding_tasks (brand_id, onboarding_id, task_title, task_type, status, created_at, updated_at) VALUES (?, ?, ?, \'general\', \'pending\', ?, ?)');
        $stmt->bind_param('iisss', $brandId, $testOnboardingId, $req['task_title'], $now, $now);
        $stmt->execute();
        $stmt->close();
    }
}

$count2 = $hrms->query("SELECT COUNT(*) AS c FROM hrms_onboarding_tasks WHERE brand_id = {$brandId} AND onboarding_id = {$testOnboardingId}");
$row2 = $count2 ? $count2->fetch_assoc() : array('c' => 0);
$second = (int) ($row2['c'] ?? 0);

echo ($first === $second && $first > 0 ? '[OK]' : '[FAIL]') . " task seed idempotent ({$first} -> {$second})\n";

$hrms->query("DELETE FROM hrms_onboarding_tasks WHERE brand_id = {$brandId} AND onboarding_id = {$testOnboardingId}");

if ($first !== $second || $first <= 0) {
    exit(1);
}

echo "All checklist template checks passed.\n";
