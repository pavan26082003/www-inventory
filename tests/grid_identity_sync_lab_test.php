<?php

fwrite(STDERR, "Retired. This local script assigns GRID IDs on Factor users and is excluded from production deliverables.\n");
exit(2);

define('WRITEPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR);
putenv('GRID_SYNC_DISABLE_COOLDOWN=1');

require dirname(__DIR__) . '/app/Services/Factor/FactorGridIdentity.php';
require dirname(__DIR__) . '/app/Services/Factor/FactorActorProof.php';
require dirname(__DIR__) . '/app/Services/Factor/FactorConnection.php';
require dirname(__DIR__) . '/app/Services/Factor/FactorGridIssuer.php';
require dirname(__DIR__) . '/app/Models/Factor/FactorUserModel.php';
require dirname(__DIR__) . '/app/Services/Factor/FactorSharedCredentials.php';
require dirname(__DIR__) . '/app/Config/FactorModuleAuthClient.php';
require dirname(__DIR__) . '/app/Services/Grid/GridColumnMap.php';
require dirname(__DIR__) . '/app/Services/Grid/GridIdentityConflictException.php';
require dirname(__DIR__) . '/app/Services/Grid/FactorGridHttpClient.php';
require dirname(__DIR__) . '/app/Services/Grid/GridCompanion.php';
require dirname(__DIR__) . '/app/Services/Grid/GridIdentitySync.php';

use App\Models\Factor\FactorUserModel;
use App\Services\Factor\FactorActorProof;
use App\Services\Factor\FactorGridIdentity;
use App\Services\Factor\FactorGridIssuer;
use App\Services\Factor\FactorSharedCredentials;
use App\Services\Grid\GridCompanion;
use App\Services\Grid\GridIdentityConflictException;
use App\Services\Grid\GridIdentitySync;

$results = array();
function check($name, $ok, $detail = '')
{
    global $results;
    $results[] = array($ok ? 'PASS' : 'FAIL', $name, $detail);
    echo ($ok ? 'PASS' : 'FAIL') . ' ' . $name . ($detail !== '' ? ' — ' . $detail : '') . PHP_EOL;
}

$root = @new mysqli('127.0.0.1', 'root', 'mysql', 'mysql', 3306);
$factor = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
$hrms = @new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db', 3306);
$inventory = @new mysqli('127.0.0.1', 'root', 'mysql', 'inventory_db', 3306);
$tracking = @new mysqli('127.0.0.1', 'root', 'mysql', 'tracking_db', 3306);
$attendance = @new mysqli('127.0.0.1', 'root', 'mysql', 'attendance_db', 3306);
if ($root->connect_errno || $factor->connect_errno) {
    fwrite(STDERR, "database connection failed\n");
    exit(1);
}

$statePath = WRITEPATH . 'cache' . DIRECTORY_SEPARATOR . 'grid-identity-sync.json';
$stateBackup = is_file($statePath) ? file_get_contents($statePath) : null;
$touchedUsers = array(177, 243, 2);
$originalUsers = array();
foreach ($touchedUsers as $id) {
    $stmt = $factor->prepare('SELECT grid_id FROM users WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    $originalUsers[$id] = $row ? $row['grid_id'] : null;
}

$restore = function () use ($root, $factor, $originalUsers, $statePath, $stateBackup) {
    $factor->query("UPDATE users SET grid_id = NULL WHERE grid_id LIKE 'LAB-TEMP-%'");
    foreach ($originalUsers as $id => $grid) {
        if ($grid === null || trim((string) $grid) === '') {
            $stmt = $factor->prepare('UPDATE users SET grid_id = NULL WHERE id = ? AND grid_id LIKE \'LAB-TEMP-%\'');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            continue;
        }
        $stmt = $factor->prepare('UPDATE users SET grid_id = ? WHERE id = ?');
        $stmt->bind_param('si', $grid, $id);
        $stmt->execute();
        $stmt->close();
    }
    foreach (array('hrms_db', 'inventory_db', 'tracking_db', 'messaging_db') as $schema) {
        $tables = $root->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '" . $schema . "' AND (COLUMN_NAME = 'grid_id' OR COLUMN_NAME LIKE '%\\_grid\\_id')");
        if (!$tables) {
            continue;
        }
        while ($col = $tables->fetch_assoc()) {
            $table = $col['TABLE_NAME'];
            $column = $col['COLUMN_NAME'];
            $hasUpdated = $root->query("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '" . $schema . "' AND TABLE_NAME = '" . $table . "' AND COLUMN_NAME = 'updated_at' LIMIT 1");
            $preserve = ($hasUpdated && $hasUpdated->fetch_row()) ? ', updated_at = updated_at' : '';
            $root->query('UPDATE `' . $schema . '`.`' . $table . '` SET `' . $column . '` = NULL' . $preserve . ' WHERE `' . $column . '` LIKE \'LAB-TEMP-%\'');
        }
    }
    GridIdentitySync::useLab(array(), null);
    if ($stateBackup === null) {
        @unlink($statePath);
    } else {
        file_put_contents($statePath, $stateBackup);
    }
    $root->query("DELETE FROM tracking_db.tracking_sessions WHERE session_no = 'LAB-TEMP-SESSION'");
    $root->query('DROP DATABASE IF EXISTS grid_identity_lab');
};

register_shutdown_function($restore);

$businessBefore = array(
    'ledger_in' => $inventory->query('SELECT ROUND(SUM(quantity_in), 4) AS c FROM inventory_stock_ledger')->fetch_assoc()['c'],
    'ledger_out' => $inventory->query('SELECT ROUND(SUM(quantity_out), 4) AS c FROM inventory_stock_ledger')->fetch_assoc()['c'],
    'on_hand' => $inventory->query('SELECT ROUND(SUM(quantity_on_hand), 4) AS c FROM inventory_stock_balances')->fetch_assoc()['c'],
    'attendance' => $attendance->query('SELECT COUNT(*) AS c, SUM(id) AS s FROM attendance_events')->fetch_assoc(),
    'points' => $tracking->query('SELECT COUNT(*) AS c, MIN(latitude) AS lat, MAX(longitude) AS lng FROM tracking_location_points')->fetch_assoc(),
    'messages' => $hrms->query('SELECT COUNT(*) AS c, SUM(id) AS s FROM hrms_messages')->fetch_assoc(),
);

$malformed = (new FactorGridIdentity(new FactorUserModel($factor)))->resolve(177, str_repeat('A', 101), 0, null, false);
check('malformed GRID is rejected and not treated as omitted', empty($malformed['ok']) && $malformed['error_code'] === 'MALFORMED_GRID');
$issuer = new FactorGridIssuer();
check('no GRID format is confirmed, so issuance does not mint an id', FactorGridIssuer::formatConfirmed() === false && empty($issuer->assign(177, '')['ok']));

$root->query('CREATE DATABASE grid_identity_lab');
$lab = @new mysqli('127.0.0.1', 'root', 'mysql', 'grid_identity_lab', 3306);
$lab->query('CREATE TABLE lab_subjects (id INT NOT NULL PRIMARY KEY, factor_user_id INT NOT NULL, grid_id VARCHAR(100) NULL, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP, note VARCHAR(40) NULL)');
for ($i = 1; $i <= 250; $i++) {
    $factorId = 910000 + $i;
    $lab->query('INSERT INTO lab_subjects (id, factor_user_id, note) VALUES (' . $i . ', ' . $factorId . ', \'missing\')');
}
file_put_contents($statePath, '{}');
GridIdentitySync::useLab(array('grid_identity_lab' => $lab), array(
    array('database' => 'grid_identity_lab', 'table' => 'lab_subjects', 'numeric' => 'factor_user_id', 'grid' => 'grid_id', 'has_id' => 1),
));
$seen = array();
for ($n = 0; $n < 20; $n++) {
    $tick = GridIdentitySync::tick(false);
    foreach ($tick['last_batch_ids'] as $id) {
        $seen[(int) $id] = true;
    }
    if (count($seen) >= 250) {
        break;
    }
}
check('sync walks more than 200 distinct missing identities', count($seen) > 200, 'seen=' . count($seen));

$lab->query('CREATE TABLE lab_known (id INT NOT NULL PRIMARY KEY, factor_user_id INT NOT NULL, grid_id VARCHAR(100) NULL, updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP)');
$lab->query('INSERT INTO lab_known (id, factor_user_id) VALUES (1, 177), (2, 243), (3, 2)');
$lab->query("INSERT INTO lab_known (id, factor_user_id, grid_id) VALUES (4, 177, 'WRONG-GRID')");
$set = $factor->prepare('UPDATE users SET grid_id = ? WHERE id = ? AND (grid_id IS NULL OR grid_id = \'\')');
foreach (array(177 => 'LAB-TEMP-177', 243 => 'LAB-TEMP-243') as $id => $grid) {
    $set->bind_param('si', $grid, $id);
    $set->execute();
}
$set->close();
file_put_contents($statePath, '{}');
GridIdentitySync::useLab(array('grid_identity_lab' => $lab), array(
    array('database' => 'grid_identity_lab', 'table' => 'lab_known', 'numeric' => 'factor_user_id', 'grid' => 'grid_id', 'has_id' => 1),
));
$filled = array();
for ($n = 0; $n < 8; $n++) {
    GridIdentitySync::tick(false);
    $res = $lab->query('SELECT id, factor_user_id, grid_id FROM lab_known ORDER BY id');
    $filled = array();
    while ($row = $res->fetch_assoc()) {
        $filled[(int) $row['id']] = $row;
    }
    if (($filled[1]['grid_id'] ?? '') === 'LAB-TEMP-177' && ($filled[2]['grid_id'] ?? '') === 'LAB-TEMP-675') {
        break;
    }
}
check('HTTP sync fills a null companion from Factor', ($filled[1]['grid_id'] ?? '') === 'LAB-TEMP-177' && ($filled[2]['grid_id'] ?? '') === 'LAB-TEMP-243', json_encode($filled));
check('HTTP sync does not overwrite a conflicting GRID', ($filled[4]['grid_id'] ?? '') === 'WRONG-GRID');
check('user without a Factor GRID stays null', ($filled[3]['grid_id'] ?? null) === null || $filled[3]['grid_id'] === '');

$lateGrid = 'LAB-TEMP-2';
$set = $factor->prepare('UPDATE users SET grid_id = ? WHERE id = 2 AND (grid_id IS NULL OR grid_id = \'\')');
$set->bind_param('s', $lateGrid);
$set->execute();
$set->close();
$late = GridIdentitySync::tick(true);
$lateRow = $lab->query('SELECT grid_id FROM lab_known WHERE id = 3')->fetch_assoc();
check('a GRID assigned after an earlier null response is applied on retry', ($lateRow['grid_id'] ?? '') === 'LAB-TEMP-2', (string) ($late['last_result'] ?? '') . ' grid=' . (string) ($lateRow['grid_id'] ?? ''));

putenv('FACTOR_GRID_MAP_URL=http://127.0.0.1:9/grid-map');
$beforeOutage = $lab->query('SELECT grid_id FROM lab_known WHERE id = 1')->fetch_assoc();
file_put_contents($statePath, '{}');
GridIdentitySync::tick(true);
$afterOutage = $lab->query('SELECT grid_id FROM lab_known WHERE id = 1')->fetch_assoc();
check('API outage does not clear a verified companion', ($beforeOutage['grid_id'] ?? '') === ($afterOutage['grid_id'] ?? '') && $afterOutage['grid_id'] === 'LAB-TEMP-177');
putenv('FACTOR_GRID_MAP_URL');

$preserved = false;
GridCompanion::setResolver(function () {
    return array('ok' => false, 'error' => 'FACTOR_GRID_API_FAILED', 'rows' => array());
});
$lab->query("UPDATE lab_known SET grid_id = 'LAB-TEMP-177' WHERE id = 1");
$updated = GridCompanion::prepare($lab, 'lab_known', array('note' => 'same-user'), array('id' => 1), true);
$preserved = !array_key_exists('grid_id', $updated);
$current = $lab->query('SELECT grid_id FROM lab_known WHERE id = 1')->fetch_assoc();
check('unchanged numeric identity keeps its GRID when lookup fails', $preserved && ($current['grid_id'] ?? '') === 'LAB-TEMP-177');
GridCompanion::setResolver(null);

$key = FactorSharedCredentials::mainUserApiKey();
$http = function ($url, $method) use ($key) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => array('X-API-Key: ' . $key, 'Accept: application/json'),
        CURLOPT_TIMEOUT => 8,
    ));
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $body = json_decode((string) $raw, true);
    return array($status, is_array($body) ? $body : array());
};
list($status, $body) = $http('http://127.0.0.1/index.php/api/v1/factor/identity?action=lookup&user_id=177', 'GET');
check('numeric identity lookup succeeds without a GRID', $status === 200 && !empty($body['success']), 'status=' . $status);
list($status, $body) = $http('http://127.0.0.1/index.php/api/v1/factor/identity?action=lookup&user_id=177&grid_id=' . urlencode(str_repeat('B', 101)), 'GET');
check('identity API rejects a malformed GRID', $status === 422 && (($body['error_code'] ?? ($body['data']['error_code'] ?? '')) === 'MALFORMED_GRID'), 'status=' . $status);
list($status, $body) = $http('http://127.0.0.1/index.php/api/v1/factor/identity?action=lookup&user_id=177&grid_id=NOT-THIS-ACCOUNT', 'GET');
check('identity API rejects a mismatched pair', $status === 422, 'status=' . $status);
list($status, $body) = $http('http://127.0.0.1/index.php/api/v1/factor/identity?action=grid-sync-retry', 'GET');
check('sync retry is rejected on GET', $status === 405, 'status=' . $status);

$proofUser = 177;
$proofGrid = 'LAB-TEMP-177';
$issued = FactorActorProof::issue($proofUser, $proofGrid);
$bound = FactorActorProof::authenticatedClaims($issued);
check('signed GRID proof matches Factor', !empty($bound['ok']) && $bound['grid_id'] === $proofGrid && (int) $bound['user_id'] === $proofUser);
$legacyBody = $proofUser . '.' . (time() + 120);
$secretPath = WRITEPATH . 'factor-actor-proof.secret';
$secret = trim((string) file_get_contents($secretPath));
$legacyToken = $legacyBody . '.' . hash_hmac('sha256', $legacyBody, $secret);
$legacyBound = FactorActorProof::authenticatedClaims($legacyToken);
check('legacy three-part proof still authenticates the numeric user', !empty($legacyBound['ok']) && !empty($legacyBound['legacy']) && (int) $legacyBound['user_id'] === $proofUser);

$tracking->query("INSERT INTO tracking_sessions (session_no, brand_id, source_module, purpose, factor_user_id, main_user_id, erp_user_id, status, started_at) VALUES ('LAB-TEMP-SESSION', 'LAB', 'grid-test', 'grid-test', 177, 177, 177, 'completed', NOW())");
file_put_contents($statePath, '{}');
$catalog = array();
$priority = array();
$connections = array(
    'hrms_db' => $hrms,
    'inventory_db' => $inventory,
    'tracking_db' => $tracking,
);
$maps = array(
    'hrms_db' => \App\Services\Grid\GridColumnMap::hrms(),
    'inventory_db' => \App\Services\Grid\GridColumnMap::inventory(),
    'tracking_db' => \App\Services\Grid\GridColumnMap::tracking(),
);
$first = array(
    'hrms_db.hrms_users.factor_user_id' => true,
    'inventory_db.inventory_employees.factor_user_id' => true,
    'hrms_db.hrms_messages.sender_factor_user_id' => true,
    'tracking_db.tracking_sessions.factor_user_id' => true,
);
foreach ($maps as $dbName => $tables) {
    foreach ($tables as $table => $pairs) {
        $exists = $connections[$dbName]->query("SHOW TABLES LIKE '" . $connections[$dbName]->real_escape_string($table) . "'");
        if (!$exists || !$exists->fetch_row()) {
            continue;
        }
        $idColumn = $connections[$dbName]->query("SHOW COLUMNS FROM `" . $table . "` LIKE 'id'");
        $hasId = $idColumn && $idColumn->fetch_row();
        foreach ($pairs as $numeric => $grid) {
            $cols = $connections[$dbName]->query("SHOW COLUMNS FROM `" . $table . "` LIKE '" . $connections[$dbName]->real_escape_string($numeric) . "'");
            $gridCol = $connections[$dbName]->query("SHOW COLUMNS FROM `" . $table . "` LIKE '" . $connections[$dbName]->real_escape_string($grid) . "'");
            if (!$cols || !$cols->fetch_row() || !$gridCol || !$gridCol->fetch_row()) {
                continue;
            }
            $item = array('database' => $dbName, 'table' => $table, 'numeric' => $numeric, 'grid' => $grid, 'has_id' => $hasId ? 1 : 0);
            $key = $dbName . '.' . $table . '.' . $numeric;
            if (isset($first[$key])) {
                $priority[] = $item;
            } else {
                $catalog[] = $item;
            }
        }
    }
}
GridIdentitySync::useLab($connections, array_merge($priority, $catalog));
$want = array(
    'hrms' => false,
    'inventory' => false,
    'messages' => false,
    'tracking' => false,
);
for ($n = 0; $n < 40 && in_array(false, $want, true); $n++) {
    GridIdentitySync::tick(false);
    $hrmsRow = $hrms->query('SELECT grid_id FROM hrms_users WHERE factor_user_id = 177 AND grid_id IS NOT NULL LIMIT 1')->fetch_assoc();
    $invRow = $inventory->query('SELECT grid_id FROM inventory_employees WHERE factor_user_id = 243 AND grid_id IS NOT NULL LIMIT 1')->fetch_assoc();
    $msgRow = $hrms->query('SELECT sender_grid_id FROM hrms_messages WHERE sender_factor_user_id = 177 AND sender_grid_id IS NOT NULL LIMIT 1')->fetch_assoc();
    $trackRow = $tracking->query("SELECT grid_id FROM tracking_sessions WHERE session_no = 'LAB-TEMP-SESSION' LIMIT 1")->fetch_assoc();
    $want['hrms'] = is_array($hrmsRow) && $hrmsRow['grid_id'] === 'LAB-TEMP-177';
    $want['inventory'] = is_array($invRow) && $invRow['grid_id'] === 'LAB-TEMP-243';
    $want['messages'] = is_array($msgRow) && $msgRow['sender_grid_id'] === 'LAB-TEMP-177';
    $want['tracking'] = is_array($trackRow) && $trackRow['grid_id'] === 'LAB-TEMP-177';
}
check('existing HRMS row received the Factor GRID', $want['hrms']);
check('existing Inventory employee received the Factor GRID', $want['inventory']);
check('existing message sender received the Factor GRID', $want['messages']);
check('existing tracking session received the Factor GRID', $want['tracking'], 'ticks checked');

$businessAfter = array(
    'ledger_in' => $inventory->query('SELECT ROUND(SUM(quantity_in), 4) AS c FROM inventory_stock_ledger')->fetch_assoc()['c'],
    'ledger_out' => $inventory->query('SELECT ROUND(SUM(quantity_out), 4) AS c FROM inventory_stock_ledger')->fetch_assoc()['c'],
    'on_hand' => $inventory->query('SELECT ROUND(SUM(quantity_on_hand), 4) AS c FROM inventory_stock_balances')->fetch_assoc()['c'],
    'attendance' => $attendance->query('SELECT COUNT(*) AS c, SUM(id) AS s FROM attendance_events')->fetch_assoc(),
    'points' => $tracking->query('SELECT COUNT(*) AS c, MIN(latitude) AS lat, MAX(longitude) AS lng FROM tracking_location_points')->fetch_assoc(),
    'messages' => $hrms->query('SELECT COUNT(*) AS c, SUM(id) AS s FROM hrms_messages')->fetch_assoc(),
);
check('stock quantities are unchanged', $businessBefore['ledger_in'] === $businessAfter['ledger_in'] && $businessBefore['ledger_out'] === $businessAfter['ledger_out'] && $businessBefore['on_hand'] === $businessAfter['on_hand']);
check('attendance rows are unchanged', $businessBefore['attendance'] == $businessAfter['attendance']);
check('tracking coordinates are unchanged', $businessBefore['points'] == $businessAfter['points']);
check('message rows are unchanged', $businessBefore['messages'] == $businessAfter['messages']);
$attGrid = (int) $attendance->query("SELECT COUNT(*) AS c FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='attendance_db' AND (COLUMN_NAME='grid_id' OR COLUMN_NAME LIKE '%\\_grid\\_id')")->fetch_assoc()['c'];
check('attendance_db has no GRID columns', $attGrid === 0);

$restore();
$left = (int) $factor->query("SELECT COUNT(*) AS c FROM users WHERE grid_id LIKE 'LAB-TEMP-%'")->fetch_assoc()['c'];
check('temporary Factor GRID values were removed', $left === 0, 'left=' . $left);

$failed = 0;
foreach ($results as $row) {
    if ($row[0] !== 'PASS') {
        $failed++;
    }
}
echo 'TOTAL ' . count($results) . ' FAIL ' . $failed . PHP_EOL;
exit($failed > 0 ? 1 : 0);
