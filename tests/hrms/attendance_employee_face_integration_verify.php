<?php

declare(strict_types=1);

/**
 * Destructive-only-to-its-own-fixture Attendance employee/face integration test.
 *
 * It creates one disposable attendance_db employee for an existing local HRMS
 * employee that has no Attendance mapping, verifies retry/idempotency, performs
 * synthetic descriptor enrollment/replacement/revocation (not a camera or
 * liveness test), then removes every created row.
 */
$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Services\HRMS\Attendance\AttendanceEmployeeRegistry;
use App\Services\HRMS\Attendance\AttendanceFaceEnrollment;
use App\Services\HRMS\Attendance\AttendanceFaceCrypto;
use Config\Attendance_Database;
use Config\HRMS_Database;

$passed = 0;
$failed = 0;
function aefiCheck(string $name, bool $ok, string $detail = ''): void
{
    global $passed, $failed;
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
    $ok ? $passed++ : $failed++;
}

$hrms = HRMS_Database::ci();
$attendance = Attendance_Database::ci();
$employeeId = 0;
$attendanceUserId = 0;
$brand = '';
$createdUser = false;
$guardAttendanceIds = array();

try {
    foreach (array('users', 'face_data', 'attendance_events', 'hrms_face_enrollment_audit') as $table) {
        aefiCheck('attendance_db table ' . $table, $attendance->tableExists($table));
    }

    $candidate = $hrms->query(
        "SELECT u.id,u.brand_id,u.branch_id
         FROM hrms_users u
         LEFT JOIN hrms_external_employee_mappings m
           ON m.brand_id=u.brand_id AND m.source_code='attendance_system'
          AND m.user_id=u.id AND m.status='active'
         WHERE u.status='active' AND u.branch_id LIKE 'BH%' AND m.id IS NULL
         ORDER BY u.id DESC LIMIT 1"
    )->getRowArray();
    if (!$candidate) throw new RuntimeException('No disposable unmapped HRMS employee is available for the integration test.');
    $employeeId = (int) $candidate['id'];
    $brand = (string) $candidate['brand_id'];
    $actor = $hrms->query(
        'SELECT id FROM hrms_users WHERE brand_id=? AND id<>? AND status=? ORDER BY id LIMIT 1',
        array($brand, $employeeId, 'active')
    )->getRowArray();
    $actorId = (int) ($actor['id'] ?? 0);
    if ($actorId <= 0) throw new RuntimeException('No separate local HRMS actor is available for the enrollment audit test.');

    $registry = new AttendanceEmployeeRegistry();
    $before = $registry->status($brand, $employeeId);
    aefiCheck('employee begins unregistered', empty($before['registered']));

    // A numeric mapping is not identity proof. Verify that privileged and
    // unrelated ordinary Attendance rows are both refused before enrollment.
    $guardCode = 'QA-OWNER-' . $employeeId . '-' . bin2hex(random_bytes(3));
    $attendance->table('users')->insert(array(
        'employee_code' => $guardCode,
        'identity_source' => 'attendance_system',
        'name' => 'Disposable Owner Guard',
        'brand_id' => $brand,
        'branch_id' => (string) $candidate['branch_id'],
        'user_type' => 'owner',
        'status' => 'active',
    ));
    $ownerGuardId = (int) $attendance->insertID();
    if ($ownerGuardId <= 0) throw new RuntimeException('Unable to create owner guard fixture.');
    $guardAttendanceIds[] = $ownerGuardId;
    $hrms->table('hrms_external_employee_mappings')->insert(array(
        'brand_id' => $brand,
        'source_code' => 'attendance_system',
        'external_employee_id' => (string) $ownerGuardId,
        'user_id' => $employeeId,
        'employee_code_snapshot' => $guardCode,
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ));
    $ownerRejected = false;
    try {
        $registry->status($brand, $employeeId);
    } catch (Throwable $e) {
        $ownerRejected = strpos($e->getMessage(), 'Owner/Admin') !== false;
    }
    aefiCheck('privileged Attendance Owner mapping is rejected', $ownerRejected);
    $hrms->table('hrms_external_employee_mappings')
        ->where('brand_id', $brand)->where('source_code', 'attendance_system')->where('user_id', $employeeId)->delete();
    $attendance->table('users')->where('id', $ownerGuardId)->delete();
    $guardAttendanceIds = array_values(array_diff($guardAttendanceIds, array($ownerGuardId)));

    $unverifiedCode = 'QA-EMP-' . $employeeId . '-' . bin2hex(random_bytes(3));
    $attendance->table('users')->insert(array(
        'employee_code' => $unverifiedCode,
        'external_user_id' => 900000000 + $employeeId,
        'identity_source' => 'hrms',
        'name' => 'Disposable Unrelated Employee',
        'brand_id' => $brand,
        'branch_id' => (string) $candidate['branch_id'],
        'user_type' => 'employee',
        'status' => 'active',
    ));
    $unverifiedId = (int) $attendance->insertID();
    if ($unverifiedId <= 0) throw new RuntimeException('Unable to create unverified identity guard fixture.');
    $guardAttendanceIds[] = $unverifiedId;
    $hrms->table('hrms_external_employee_mappings')->insert(array(
        'brand_id' => $brand,
        'source_code' => 'attendance_system',
        'external_employee_id' => (string) $unverifiedId,
        'user_id' => $employeeId,
        'employee_code_snapshot' => $unverifiedCode,
        'status' => 'active',
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s'),
    ));
    $unverifiedRejected = false;
    try {
        $registry->status($brand, $employeeId);
    } catch (Throwable $e) {
        $unverifiedRejected = strpos($e->getMessage(), 'does not prove') !== false;
    }
    aefiCheck('unverified ordinary employee mapping is rejected', $unverifiedRejected);
    $hrms->table('hrms_external_employee_mappings')
        ->where('brand_id', $brand)->where('source_code', 'attendance_system')->where('user_id', $employeeId)->delete();
    $attendance->table('users')->where('id', $unverifiedId)->delete();
    $guardAttendanceIds = array_values(array_diff($guardAttendanceIds, array($unverifiedId)));

    $isolated = false;
    try {
        $registry->status('BR-INVALID-ATTENDANCE-TEST', $employeeId);
    } catch (Throwable $e) {
        $isolated = true;
    }
    aefiCheck('company isolation rejects wrong brand', $isolated);

    $first = $registry->register($brand, $employeeId);
    $attendanceUserId = (int) ($first['attendance_user_id'] ?? 0);
    $createdUser = $attendanceUserId > 0;
    aefiCheck('first registration succeeds', !empty($first['registered']) && $attendanceUserId > 0);

    $second = $registry->register($brand, $employeeId);
    $count = $attendance->query(
        "SELECT COUNT(*) AS n FROM users WHERE identity_source='hrms' AND external_user_id=?",
        array($employeeId)
    )->getRowArray();
    aefiCheck(
        'registration retry is idempotent',
        (int) ($second['attendance_user_id'] ?? 0) === $attendanceUserId && (int) ($count['n'] ?? 0) === 1
    );
    $mappingCount = $hrms->query(
        "SELECT COUNT(*) AS n FROM hrms_external_employee_mappings
         WHERE brand_id=? AND source_code='attendance_system' AND user_id=? AND status='active'",
        array($brand, $employeeId)
    )->getRowArray();
    aefiCheck('exactly one HRMS mapping committed', (int) ($mappingCount['n'] ?? 0) === 1);

    $faces = new AttendanceFaceEnrollment();
    $attendance->table('users')->where('id', $attendanceUserId)->update(array('branch_id' => 'BHQAISOLATION'));
    $registryBranchRejected = false;
    try {
        $registry->register($brand, $employeeId);
    } catch (Throwable $e) {
        $registryBranchRejected = strpos($e->getMessage(), 'Automatic reassignment is denied') !== false;
    }
    aefiCheck('registration refuses silent branch reassignment', $registryBranchRejected);
    $branchRejected = false;
    try {
        $faces->metadata($brand, $employeeId);
    } catch (Throwable $e) {
        $branchRejected = strpos($e->getMessage(), 'branch identifiers do not match') !== false;
    }
    aefiCheck('face enrollment rejects a branch-mismatched identity', $branchRejected);
    $attendance->table('users')->where('id', $attendanceUserId)->update(array('branch_id' => (string) $candidate['branch_id']));

    $descriptorA = array();
    $descriptorB = array();
    for ($i = 0; $i < 128; $i++) {
        $descriptorA[] = sin(($i + 1) * 0.173) * 0.35;
        $descriptorB[] = cos(($i + 1) * 0.137) * 0.35;
    }
    $enrolled = $faces->enroll($brand, $employeeId, $actorId, array(
        'consent_confirmed' => true,
        'consent_reference' => 'LOCAL-QA-CONSENT-' . $employeeId,
        'samples' => array($descriptorA, $descriptorA, $descriptorA),
    ));
    $stored = $attendance->query(
        'SELECT descriptor,image_data FROM face_data WHERE user_id=? AND is_primary=1 ORDER BY id DESC LIMIT 1',
        array($attendanceUserId)
    )->getRowArray();
    aefiCheck('synthetic face enrollment succeeds', !empty($enrolled['face_enrolled']));
    aefiCheck('descriptor is encrypted at rest', strpos((string) ($stored['descriptor'] ?? ''), 'HRMSFACE1:') === 0);
    $decryptedDescriptor = json_decode((new AttendanceFaceCrypto())->decrypt(
        (string) ($stored['descriptor'] ?? ''), $brand, $attendanceUserId
    ), true);
    aefiCheck(
        'encrypted descriptor decrypts only with its tenant/user context',
        is_array($decryptedDescriptor) && count($decryptedDescriptor) === 128
            && abs((float) $decryptedDescriptor[0] - (float) $descriptorA[0]) < 0.000001
    );
    $wrongContextDenied = false;
    try {
        (new AttendanceFaceCrypto())->decrypt((string) $stored['descriptor'], $brand, $attendanceUserId + 1);
    } catch (Throwable $e) {
        $wrongContextDenied = true;
    }
    aefiCheck('encrypted descriptor rejects the wrong employee context', $wrongContextDenied);
    aefiCheck('face image bytes are not retained', ($stored['image_data'] ?? null) === null);
    aefiCheck('metadata does not expose template', !array_key_exists('descriptor', $enrolled));

    $replaced = $faces->enroll($brand, $employeeId, $actorId, array(
        'consent_confirmed' => true,
        'consent_reference' => 'LOCAL-QA-REPLACE-' . $employeeId,
        'replace' => true,
        'samples' => array($descriptorB, $descriptorB, $descriptorB),
    ));
    aefiCheck('explicit face replacement succeeds', !empty($replaced['face_enrolled']));

    $revoked = $faces->revoke($brand, $employeeId, $actorId, 'Local QA revocation cleanup');
    $activeFaceCount = $attendance->query(
        'SELECT COUNT(*) AS n FROM face_data WHERE user_id=? AND is_primary=1',
        array($attendanceUserId)
    )->getRowArray();
    aefiCheck('face revocation clears active enrollment', empty($revoked['face_enrolled']) && (int) ($activeFaceCount['n'] ?? 0) === 0);
    $audits = $attendance->query(
        'SELECT action,consent_reference FROM hrms_face_enrollment_audit WHERE brand_id=? AND hrms_employee_id=? ORDER BY id',
        array($brand, $employeeId)
    )->getResultArray();
    aefiCheck('enroll replace revoke are audited', array_column($audits, 'action') === array('enrolled', 'replaced', 'revoked'));
    aefiCheck(
        'consent audit records staff attestation without accepting client references',
        strpos((string) ($audits[0]['consent_reference'] ?? ''), 'HRMS-STAFF-ATTESTATION-') === 0
            && strpos((string) ($audits[1]['consent_reference'] ?? ''), 'HRMS-STAFF-ATTESTATION-') === 0
            && ($audits[2]['consent_reference'] ?? null) === null
    );

    $modelDir = FCPATH . 'HRMS_Assets/models/attendance-face';
    $missingAssets = array();
    foreach (glob($modelDir . '/*-weights_manifest.json') ?: array() as $manifestPath) {
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        foreach ((array) ($manifest[0]['paths'] ?? array()) as $part) {
            $asset = $modelDir . DIRECTORY_SEPARATOR . basename((string) $part);
            if (!is_file($asset) || filesize($asset) <= 0) $missingAssets[] = basename($manifestPath) . ':' . $part;
        }
    }
    aefiCheck('all face model manifest shards are local', empty($missingAssets), implode(', ', $missingAssets));
} catch (Throwable $e) {
    $failed++;
    echo 'ERROR ' . get_class($e) . ': ' . $e->getMessage() . PHP_EOL;
} finally {
    if ($attendanceUserId > 0) {
        $attendance->table('hrms_face_enrollment_audit')->where('attendance_user_id', $attendanceUserId)->delete();
        $attendance->table('face_data')->where('user_id', $attendanceUserId)->delete();
    }
    if ($employeeId > 0 && $brand !== '') {
        $hrms->table('hrms_external_employee_mappings')
            ->where('brand_id', $brand)->where('source_code', 'attendance_system')->where('user_id', $employeeId)->delete();
    }
    if ($createdUser && $attendanceUserId > 0) {
        $attendance->table('users')->where('id', $attendanceUserId)->where('identity_source', 'hrms')->delete();
    }
    foreach ($guardAttendanceIds as $guardAttendanceId) {
        $attendance->table('users')->where('id', (int) $guardAttendanceId)->delete();
    }
}

echo 'RESULT pass=' . $passed . ' fail=' . $failed . PHP_EOL;
exit($failed === 0 ? 0 : 1);

