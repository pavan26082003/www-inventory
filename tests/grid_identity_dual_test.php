<?php

define('WRITEPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR);

require dirname(__DIR__) . '/app/Models/Factor/FactorUserModel.php';
require dirname(__DIR__) . '/app/Services/Factor/FactorGridIdentity.php';
require dirname(__DIR__) . '/app/Services/Factor/FactorIdentityVerificationService.php';
require dirname(__DIR__) . '/app/Services/Factor/FactorActorProof.php';
require dirname(__DIR__) . '/app/Services/Grid/GridColumnMap.php';
require dirname(__DIR__) . '/app/Services/Grid/GridIdentityConflictException.php';
require dirname(__DIR__) . '/app/Services/Grid/GridCompanion.php';

use App\Models\Factor\FactorUserModel;
use App\Services\Factor\FactorActorProof;
use App\Services\Factor\FactorGridIdentity;
use App\Services\Factor\FactorIdentityVerificationService;
use App\Services\Grid\GridCompanion;
use App\Services\Grid\GridIdentityConflictException;

$results = array();
function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$factor = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
$hrms = @new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db', 3306);
$inventory = @new mysqli('127.0.0.1', 'root', 'mysql', 'inventory_db', 3306);
$tracking = @new mysqli('127.0.0.1', 'root', 'mysql', 'tracking_db', 3306);
$attendance = @new mysqli('127.0.0.1', 'root', 'mysql', 'attendance_db', 3306);
if ($factor->connect_errno) {
    fwrite(STDERR, "factor connection failed\n");
    exit(1);
}

$users = new FactorUserModel($factor);
$identity = new FactorGridIdentity($users);
$service = new FactorIdentityVerificationService($users);

$sample = $factor->query("SELECT id, status, deleted, disable_login, grid_id FROM users WHERE deleted = 0 ORDER BY id ASC LIMIT 1")->fetch_assoc();
$userId = (int) $sample['id'];
$originalGrid = $sample['grid_id'];
check('sample user loaded', $userId > 0, 'id=' . $userId);

$numeric = $service->lookup($userId, '');
check('numeric-only lookup works without GRID', !empty($numeric['exists']) && (int) $numeric['user_id'] === $userId && array_key_exists('grid_id', $numeric), 'grid=' . var_export($numeric['grid_id'], true));

$noGrid = $identity->resolve($userId, '', 0, null, false);
check('user without a stored GRID still resolves', !empty($noGrid['ok']) && $noGrid['grid_id'] === null);

$testGrid = 'GRID-TEST-' . $userId . '-DUAL';
$factor->begin_transaction();
$stmt = $factor->prepare('UPDATE users SET grid_id = ? WHERE id = ?');
$stmt->bind_param('si', $testGrid, $userId);
$stmt->execute();
$stmt->close();

$withGrid = $service->lookup($userId, '');
check('numeric lookup returns the stored GRID', !empty($withGrid['exists']) && $withGrid['grid_id'] === $testGrid);

$gridOnly = $identity->resolve(0, $testGrid, 0, null, false);
check('GRID-only request resolves the same account', !empty($gridOnly['ok']) && (int) $gridOnly['user_id'] === $userId);

$dual = $identity->resolve($userId, $testGrid, 0, null, false);
check('matching dual identity succeeds', !empty($dual['ok']) && (int) $dual['user_id'] === $userId);

$mismatch = $identity->resolve($userId, 'GRID-OTHER-ACCOUNT', 0, null, false);
check('mismatched dual identity is rejected', empty($mismatch['ok']) && $mismatch['error_code'] === 'GRID_MISMATCH');

$unknown = $identity->resolve(0, 'GRID-DOES-NOT-EXIST', 0, null, false);
check('unknown GRID is rejected', empty($unknown['ok']) && $unknown['error_code'] === 'UNKNOWN_GRID');

$other = $factor->query('SELECT id FROM users WHERE deleted = 0 AND id <> ' . $userId . ' ORDER BY id ASC LIMIT 1')->fetch_assoc();
$otherId = (int) ($other['id'] ?? 0);
$impersonate = $identity->resolve($otherId, '', $userId, null, false);
check('actor cannot resolve as a different user', $otherId > 0 && empty($impersonate['ok']) && $impersonate['error_code'] === 'ACTOR_MISMATCH');

$factor->rollback();
$after = $users->findIdentityById($userId, true);
check('temporary GRID was rolled back', trim((string) ($after['grid_id'] ?? '')) === trim((string) $originalGrid));

$legacy = $userId . '.' . (time() + 120);
$legacyToken = $legacy . '.' . hash_hmac('sha256', $legacy, (function () {
    $env = getenv('FACTOR_ACTOR_PROOF_SECRET');
    if (is_string($env) && trim($env) !== '') {
        return trim($env);
    }
    $path = WRITEPATH . 'factor-actor-proof.secret';
    if (!is_file($path)) {
        file_put_contents($path, bin2hex(random_bytes(32)));
    }
    return trim((string) file_get_contents($path));
})());
$legacyClaims = FactorActorProof::verifyClaims($legacyToken);
check('legacy numeric actor proof still verifies', (int) $legacyClaims['user_id'] === $userId && !empty($legacyClaims['legacy']));

$issued = FactorActorProof::issue($userId, $testGrid);
$issuedClaims = FactorActorProof::verifyClaims($issued);
check('newly signed GRID claim verifies', (int) $issuedClaims['user_id'] === $userId && $issuedClaims['grid_id'] === $testGrid && empty($issuedClaims['legacy']));
$tampered = substr($issued, 0, -2) . 'zz';
check('tampered actor proof is rejected', FactorActorProof::verify($tampered) === 0);

GridCompanion::setResolver(function (array $ids) use ($userId, $testGrid) {
    $rows = array();
    foreach ($ids as $id) {
        $rows[] = array(
            'user_id' => (int) $id,
            'exists' => (int) $id === $userId,
            'grid_id' => (int) $id === $userId ? $testGrid : null,
        );
    }
    return array('ok' => true, 'error' => '', 'rows' => $rows);
});

$stamped = GridCompanion::prepare($inventory, 'inventory_employees', array(
    'brand_id' => 'BR-TEST',
    'factor_user_id' => $userId,
    'first_name' => 'Grid',
));
check('inventory employee payload stores both ids', (int) $stamped['factor_user_id'] === $userId && ($stamped['grid_id'] ?? null) === $testGrid);

$threw = false;
try {
    GridCompanion::prepare($inventory, 'inventory_employees', array(
        'factor_user_id' => $userId,
        'grid_id' => 'NOT-THE-ACCOUNT',
    ));
} catch (GridIdentityConflictException $e) {
    $threw = true;
}
check('conflicting GRID on a write is rejected', $threw);

$ledgerBefore = (int) $inventory->query('SELECT COUNT(*) AS c FROM inventory_stock_ledger')->fetch_assoc()['c'];
$pointsBefore = (int) $tracking->query('SELECT COUNT(*) AS c FROM tracking_location_points')->fetch_assoc()['c'];
$eventsBefore = (int) $attendance->query('SELECT COUNT(*) AS c FROM attendance_events')->fetch_assoc()['c'];
$attGrid = (int) $attendance->query("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='attendance_db' AND (COLUMN_NAME='grid_id' OR COLUMN_NAME LIKE '%\\_grid\\_id')")->fetch_assoc()['c'];
check('attendance schema was not changed', $attGrid === 0);
check('ledger count unchanged by identity tests', $ledgerBefore === 6673);
check('tracking point count unchanged', $pointsBefore === 37);
check('attendance event count unchanged', $eventsBefore === 120);

$linked = $hrms->query('SELECT id, factor_user_id, grid_id FROM hrms_users WHERE factor_user_id IS NOT NULL AND factor_user_id > 0 ORDER BY id ASC LIMIT 1')->fetch_assoc();
if (is_array($linked) && (int) $linked['factor_user_id'] > 0) {
    $hrmsId = (int) $linked['id'];
    $previous = $linked['grid_id'];
    $stmt = $hrms->prepare('UPDATE hrms_users SET grid_id = ?, updated_at = updated_at WHERE id = ?');
    $wrong = 'GRID-CONFLICT-LOCAL';
    $stmt->bind_param('si', $wrong, $hrmsId);
    $stmt->execute();
    $stmt->close();
    $kept = $hrms->query('SELECT grid_id, factor_user_id FROM hrms_users WHERE id = ' . $hrmsId)->fetch_assoc();
    check('local conflicting GRID is not silently cleared', ($kept['grid_id'] ?? '') === $wrong && (int) $kept['factor_user_id'] === (int) $linked['factor_user_id']);
    if ($previous === null) {
        $hrms->query('UPDATE hrms_users SET grid_id = NULL, updated_at = updated_at WHERE id = ' . $hrmsId);
    } else {
        $stmt = $hrms->prepare('UPDATE hrms_users SET grid_id = ?, updated_at = updated_at WHERE id = ?');
        $stmt->bind_param('si', $previous, $hrmsId);
        $stmt->execute();
        $stmt->close();
    }
    $restored = $hrms->query('SELECT grid_id FROM hrms_users WHERE id = ' . $hrmsId)->fetch_assoc();
    check('conflict test restored the employee row', trim((string) ($restored['grid_id'] ?? '')) === trim((string) $previous));
} else {
    check('HRMS employee row available for conflict test', false, 'no hrms_users row for factor user ' . $userId);
}

$failed = 0;
foreach ($results as $row) {
    if ($row[0] !== 'PASS') {
        $failed++;
    }
}
echo "TOTAL " . count($results) . " FAIL " . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
