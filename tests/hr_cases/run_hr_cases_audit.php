<?php
/**
 * HR Cases schema / permission / state-machine audit.
 * Prefix: HRCASE-UAT-20260807-
 * PHP 7.4 compatible.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use App\Models\HRMS\HrCases\HrCaseModel;
use App\Services\HRMS\HrCases\HrCasePermissionResolver;
use App\Services\HRMS\HrCases\HrCaseStateMachineService;
use Config\HRMS_Database;

$PREFIX = 'HRCASE-UAT-20260807-';
$brandId = 1;
$pass = 0;
$fail = 0;
$results = array();
$cleanup = array('users' => array(), 'cases' => array());
$hrms = HRMS_Database::connect();

$EXPECTED_TABLES = array(
    'hrms_hr_case_types',
    'hrms_hr_cases',
    'hrms_hr_case_participants',
    'hrms_hr_case_events',
    'hrms_hr_case_evidence',
    'hrms_hr_case_statements',
    'hrms_hr_case_findings',
    'hrms_hr_case_decisions',
    'hrms_hr_case_actions',
    'hrms_hr_case_approvals',
    'hrms_hr_case_escalations',
    'hrms_hr_case_links',
    'hrms_hr_case_sla_rules',
    'hrms_hr_case_contact_attempts',
    'hrms_hr_case_notifications',
);

function arec(array &$results, &$pass, &$fail, string $name, bool $ok, string $detail = ''): void
{
    $results[] = array('name' => $name, 'ok' => $ok, 'detail' => $detail);
    if ($ok) {
        $pass++;
        echo "PASS  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    } else {
        $fail++;
        echo "FAIL  {$name}" . ($detail !== '' ? " — {$detail}" : '') . PHP_EOL;
    }
}

function aone(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return array();
    }
    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? ($res->fetch_assoc() ?: array()) : array();
    $stmt->close();
    return $row;
}

function aexec(mysqli $db, string $sql, array $params = array()): bool
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return false;
    }
    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

function amake(mysqli $db, int $brandId, string $prefix, string $tag): int
{
    $code = $prefix . 'AUD-' . $tag . '-' . mt_rand(1000, 9999);
    $name = $prefix . 'AUD-' . $tag;
    $email = strtolower(preg_replace('/[^a-z0-9]/', '', $prefix . $tag)) . mt_rand(100, 999) . '@example.test';
    $first = 'Aud';
    $last = $tag;
    $type = 'employee';
    $stmt = $db->prepare(
        "INSERT INTO hrms_users (brand_id, employee_code, first_name, last_name, display_name, work_email, user_type, status, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'active', NOW())"
    );
    $stmt->bind_param('issssss', $brandId, $code, $first, $last, $name, $email, $type);
    if (!$stmt->execute()) {
        throw new RuntimeException('Unable to create audit fixture user: ' . $stmt->error);
    }
    $id = (int) $db->insert_id;
    $stmt->close();
    return $id;
}

function acleanCase(mysqli $db, int $caseId): void
{
    if ($caseId <= 0) {
        return;
    }
    $tables = array(
        'hrms_hr_case_notifications', 'hrms_hr_case_contact_attempts', 'hrms_hr_case_escalations',
        'hrms_hr_case_links', 'hrms_hr_case_approvals', 'hrms_hr_case_actions', 'hrms_hr_case_decisions',
        'hrms_hr_case_findings', 'hrms_hr_case_statements', 'hrms_hr_case_evidence',
        'hrms_hr_case_events', 'hrms_hr_case_participants',
    );
    foreach ($tables as $table) {
        $db->query('DELETE FROM ' . $table . ' WHERE case_id=' . (int) $caseId);
    }
    aexec($db, 'DELETE FROM hrms_hr_cases WHERE id=?', array($caseId));
}

echo "=== HR Cases Audit ({$PREFIX}) ===" . PHP_EOL;

try {
    $expected = count($EXPECTED_TABLES);
    $placeholders = implode(',', array_fill(0, $expected, '?'));
    $stmt = $hrms->prepare(
        "SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ({$placeholders})"
    );
    $types = str_repeat('s', $expected);
    $stmt->bind_param($types, ...$EXPECTED_TABLES);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : array();
    $stmt->close();
    $present = (int) ($row['c'] ?? 0);
    arec($results, $pass, $fail, 'SCHEMA_TABLES_PRESENT', $present === $expected, "present={$present} expected={$expected}");

    $viewOnlyMutates = HrCasePermissionResolver::can(array('hr_cases.self.view'), 'hr_cases.self.create')
        || HrCasePermissionResolver::can(array('hr_cases.view'), 'hr_cases.decide');
    $explicitOk = HrCasePermissionResolver::can(array('hr_cases.triage'), 'hr_cases.triage')
        && HrCasePermissionResolver::can(array('hr_cases.confidential.view'), 'hr_cases.confidential.view')
        && HrCasePermissionResolver::can(array('hr_cases.manage'), 'hr_cases.approve');
    arec(
        $results,
        $pass,
        $fail,
        'PERMISSIONS_RESOLVE',
        !$viewOnlyMutates && $explicitOk,
        'view_only_safe=' . (!$viewOnlyMutates ? '1' : '0') . ' explicit=' . ($explicitOk ? '1' : '0')
    );

    $hr = amake($hrms, $brandId, $PREFIX, 'HR');
    $cleanup['users'][] = $hr;
    $model = new HrCaseModel();
    $sm = new HrCaseStateMachineService();
    $case = $model->createCase($brandId, $hr, array(
        'case_type_key' => 'other_hr_concern',
        'title' => $PREFIX . 'AUD State',
        'allegation' => $PREFIX . ' audit allegation',
        'severity' => 'low',
        'confidentiality' => 'standard',
        'reporter_user_id' => $hr,
        'status' => 'submitted',
    ));
    $caseId = (int) ($case['id'] ?? 0);
    $cleanup['cases'][] = $caseId;

    $illegalBlocked = false;
    try {
        $sm->transition($brandId, $caseId, $hr, 'closed', 'illegal jump', array('actor_role' => 'hr'));
    } catch (Throwable $e) {
        $illegalBlocked = true;
    }
    arec($results, $pass, $fail, 'STATE_MACHINE_ILLEGAL_BLOCKED', $illegalBlocked, 'submitted→closed rejected');

    $caseNumber = (string) ($case['case_number'] ?? '');
    $dupBrandBlocked = false;
    try {
        aexec(
            $hrms,
            'INSERT INTO hrms_hr_cases (brand_id, case_number, case_type_key, title, allegation, status, confidentiality, severity, priority, version_no, created_at)
             VALUES (?, ?, \'other_hr_concern\', ?, ?, \'submitted\', \'standard\', \'low\', \'normal\', 1, NOW())',
            array($brandId, $caseNumber, $PREFIX . 'AUD Dup', $PREFIX . ' dup allegation')
        );
        // If execute succeeded without unique violation, treat as fail
        $dupBrandBlocked = false;
        $dupId = (int) $hrms->insert_id;
        if ($dupId > 0) {
            $cleanup['cases'][] = $dupId;
        }
    } catch (Throwable $e) {
        $dupBrandBlocked = true;
    }
    if (!$dupBrandBlocked) {
        // mysqli may not throw — check errno
        if ($hrms->errno === 1062) {
            $dupBrandBlocked = true;
        } else {
            // Re-check uniqueness
            $cnt = aone($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE brand_id=? AND case_number=?', array($brandId, $caseNumber));
            $dupBrandBlocked = (int) ($cnt['c'] ?? 0) === 1;
            if ((int) ($cnt['c'] ?? 0) > 1) {
                $extras = $hrms->query(
                    "SELECT id FROM hrms_hr_cases WHERE brand_id={$brandId} AND case_number='" . $hrms->real_escape_string($caseNumber) . "' AND id<>{$caseId}"
                );
                if ($extras) {
                    while ($ex = $extras->fetch_assoc()) {
                        acleanCase($hrms, (int) $ex['id']);
                    }
                }
                $dupBrandBlocked = false;
            }
        }
    }
    arec($results, $pass, $fail, 'UNIQUE_CASE_NUMBER_BRAND_SCOPED', $dupBrandBlocked && $caseNumber !== '', 'case_number=' . $caseNumber);

    // Cross-brand may reuse case_number string pattern with different brand — allowed by unique (brand_id, case_number)
    $otherBrandInsert = aexec(
        $hrms,
        'INSERT INTO hrms_hr_cases (brand_id, case_number, case_type_key, title, allegation, status, confidentiality, severity, priority, version_no, created_at)
         VALUES (99991, ?, \'other_hr_concern\', ?, ?, \'submitted\', \'standard\', \'low\', \'normal\', 1, NOW())',
        array($caseNumber, $PREFIX . 'AUD OtherBrand', $PREFIX . ' other brand')
    );
    $otherId = (int) $hrms->insert_id;
    if ($otherId > 0) {
        $cleanup['cases'][] = $otherId;
    }
    arec($results, $pass, $fail, 'CASE_NUMBER_UNIQUE_PER_BRAND_NOT_GLOBAL', $otherBrandInsert && $otherId > 0, 'other_brand_id=' . $otherId);
} catch (Throwable $e) {
    arec($results, $pass, $fail, 'FATAL', false, $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
}

echo PHP_EOL . '--- Cleanup ---' . PHP_EOL;
foreach ($cleanup['cases'] as $id) {
    acleanCase($hrms, (int) $id);
}
$hrms->query("DELETE FROM hrms_hr_cases WHERE brand_id=99991 AND title LIKE '" . $hrms->real_escape_string($PREFIX) . "%'");
foreach ($cleanup['users'] as $id) {
    aexec($hrms, 'DELETE FROM hrms_users WHERE id=? AND display_name LIKE ?', array($id, $PREFIX . '%'));
}
aexec($hrms, 'DELETE FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . 'AUD-%'));

$left = aone($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE title LIKE ?', array($PREFIX . 'AUD%'));
$leftU = aone($hrms, 'SELECT COUNT(*) AS c FROM hrms_users WHERE display_name LIKE ?', array($PREFIX . 'AUD-%'));
arec(
    $results,
    $pass,
    $fail,
    'CLEANUP_ZERO',
    ((int) ($left['c'] ?? 0) + (int) ($leftU['c'] ?? 0)) === 0,
    'cases=' . (int) ($left['c'] ?? 0) . ' users=' . (int) ($leftU['c'] ?? 0)
);

echo PHP_EOL . "RESULT: {$pass} PASS / {$fail} FAIL" . PHP_EOL;
exit($fail > 0 ? 1 : 0);
