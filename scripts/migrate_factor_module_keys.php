<?php

/**
 * Rewrite Factor grant keys to official FactorModuleKeys values.
 *
 * Usage:
 *   php scripts/migrate_factor_module_keys.php           # dry-run
 *   php scripts/migrate_factor_module_keys.php --apply   # write changes
 *
 * Targets factor_db2:
 *   - access.module_access JSON arrays
 *   - user_module_access.module_key overlay rows
 *
 * PHP 7.4.33 compatible.
 */

declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
require_once $root . '/app/Services/Factor/FactorModuleKeys.php';

use App\Services\Factor\FactorModuleKeys;

$apply = in_array('--apply', $argv, true);

function pdoFactor()
{
    $hosts = array('127.0.0.1', 'localhost');
    $users = array(
        array('root', 'mysql'),
        array('root', ''),
        array('root', 'root'),
    );
    foreach ($hosts as $host) {
        foreach ($users as $cred) {
            try {
                $pdo = new PDO(
                    'mysql:host=' . $host . ';dbname=factor_db2;charset=utf8mb4',
                    $cred[0],
                    $cred[1],
                    array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
                );
                echo "Connected factor_db2 as {$cred[0]}@{$host}\n";
                return $pdo;
            } catch (Throwable $e) {
            }
        }
    }
    throw new RuntimeException('Cannot connect to factor_db2');
}

/**
 * @param mixed $json
 * @return array{changed:bool,before:string[],after:string[],encoded:string}
 */
function canonicalizeModuleAccessJson($json)
{
    $decoded = json_decode((string) $json, true);
    $before = array();
    if (is_array($decoded)) {
        foreach ($decoded as $mk) {
            $mk = strtolower(trim((string) $mk));
            if ($mk !== '') {
                $before[] = $mk;
            }
        }
    }
    $after = array();
    $rewroteAlias = false;
    foreach ($before as $mk) {
        $canonical = FactorModuleKeys::canonicalize($mk);
        if ($canonical !== $mk) {
            $rewroteAlias = true;
        }
        if ($canonical !== '' && !in_array($canonical, $after, true)) {
            $after[] = $canonical;
        }
    }
    sort($after);
    $beforeUnique = array_values(array_unique($before));
    sort($beforeUnique);
    $encoded = json_encode($after);
    if (!is_string($encoded)) {
        $encoded = '[]';
    }
    $changed = $rewroteAlias || json_encode($beforeUnique) !== $encoded;
    return array(
        'changed' => $changed,
        'before' => $before,
        'after' => $after,
        'encoded' => $encoded,
    );
}

$pdo = pdoFactor();
echo $apply ? "Mode: APPLY\n" : "Mode: DRY-RUN (pass --apply to write)\n";

$accessChanged = 0;
$accessSame = 0;
$rows = $pdo->query('SELECT id, user_id, brand_id, branch_id, module_access FROM access ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row) {
    $plan = canonicalizeModuleAccessJson($row['module_access'] ?? '');
    if (!$plan['changed']) {
        $accessSame++;
        continue;
    }
    $accessChanged++;
    echo sprintf(
        "[access#%d] user=%d brand=%s\n  before=%s\n  after =%s\n",
        (int) $row['id'],
        (int) $row['user_id'],
        (string) $row['brand_id'],
        json_encode($plan['before']),
        $plan['encoded']
    );
    if ($apply) {
        $stmt = $pdo->prepare('UPDATE access SET module_access = ? WHERE id = ?');
        $stmt->execute(array($plan['encoded'], (int) $row['id']));
    }
}
echo "access.module_access: {$accessChanged} to update, {$accessSame} already clean\n";

$aliasKeys = array('sales', 'crm', 'salescrm', 'dms', 'document', 'hr', 'asset', 'assets', 'ams');
$placeholders = implode(',', array_fill(0, count($aliasKeys), '?'));
$stmt = $pdo->prepare(
    "SELECT id, user_id, brand_id, branch_id, module_key, access_status, access_level
     FROM user_module_access
     WHERE module_key IN ({$placeholders})
     ORDER BY id ASC"
);
$stmt->execute($aliasKeys);
$overlayRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$overlayRenamed = 0;
$overlayDeactivated = 0;
$overlaySkipped = 0;

foreach ($overlayRows as $row) {
    $id = (int) $row['id'];
    $userId = (int) $row['user_id'];
    $brandId = (string) $row['brand_id'];
    $branchId = (string) $row['branch_id'];
    $oldKey = (string) $row['module_key'];
    $newKey = FactorModuleKeys::canonicalize($oldKey);
    if ($newKey === '' || $newKey === $oldKey) {
        $overlaySkipped++;
        continue;
    }

    $dup = $pdo->prepare(
        'SELECT id, access_status, access_level FROM user_module_access
         WHERE user_id = ? AND brand_id = ? AND branch_id = ? AND module_key = ? AND id <> ?
         LIMIT 1'
    );
    $dup->execute(array($userId, $brandId, $branchId, $newKey, $id));
    $existing = $dup->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        echo sprintf(
            "[overlay#%d] DEACTIVATE alias %s (canonical %s already id=%d) user=%d brand=%s branch=%s\n",
            $id,
            $oldKey,
            $newKey,
            (int) $existing['id'],
            $userId,
            $brandId,
            $branchId
        );
        $overlayDeactivated++;
        if ($apply) {
            $upd = $pdo->prepare(
                "UPDATE user_module_access
                 SET access_status = 'inactive', module_key = CONCAT(module_key, '_alias_retired_', id)
                 WHERE id = ?"
            );
            $upd->execute(array($id));
        }
        continue;
    }

    echo sprintf(
        "[overlay#%d] RENAME %s -> %s user=%d brand=%s branch=%s\n",
        $id,
        $oldKey,
        $newKey,
        $userId,
        $brandId,
        $branchId
    );
    $overlayRenamed++;
    if ($apply) {
        $upd = $pdo->prepare('UPDATE user_module_access SET module_key = ? WHERE id = ?');
        $upd->execute(array($newKey, $id));
    }
}

echo "user_module_access: {$overlayRenamed} rename, {$overlayDeactivated} deactivate duplicate alias, {$overlaySkipped} skipped\n";

$left = $pdo->prepare(
    "SELECT module_key, COUNT(*) c FROM user_module_access
     WHERE module_key IN ({$placeholders})
     GROUP BY module_key"
);
$left->execute($aliasKeys);
$remaining = $left->fetchAll(PDO::FETCH_ASSOC);
if ($remaining) {
    echo "Remaining alias overlay keys" . ($apply ? ' AFTER apply' : ' (dry-run)') . ":\n";
    foreach ($remaining as $r) {
        echo '  ' . $r['module_key'] . ' = ' . $r['c'] . "\n";
    }
} else {
    echo "No alias keys left in user_module_access" . ($apply ? ".\n" : " after a successful apply.\n");
}

echo "Done.\n";
