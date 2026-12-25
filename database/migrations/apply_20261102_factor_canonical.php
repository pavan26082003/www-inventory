<?php
/**
 * Local factor_db2 alignment to the production Factor contract.
 *
 * - Company-wide branch scope becomes the literal "All branches".
 *   Existing empty branch values were the previous local company-wide sentinel.
 * - subscriptions.module_plan_status becomes the entitlement store.
 *   A legacy row with an empty module_key and no module list is expanded once
 *   into the active software catalogue, which is what that row previously entitled.
 * - Explicit module rows are overlaid and then collapsed to one row per brand+branch.
 * - Dropped subscription columns are retained in subscriptions_legacy_20261102.
 *
 * PHP 7.4 compatible. Uses the credentials already in app/Config/Database.php.
 * Does not connect to a second Factor database.
 */

$host = '127.0.0.1';
$user = 'root';
$pass = 'mysql';
$dbName = 'factor_db2';

$mysqli = new mysqli($host, $user, $pass, $dbName);
if ($mysqli->connect_error) {
    fwrite(STDERR, $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset('utf8mb4');

function q($mysqli, $sql)
{
    if (!$mysqli->query($sql)) {
        throw new RuntimeException($mysqli->error . ' SQL: ' . $sql);
    }
}

function rows($mysqli, $sql)
{
    $result = $mysqli->query($sql);
    if (!$result) {
        throw new RuntimeException($mysqli->error . ' SQL: ' . $sql);
    }
    $out = array();
    while ($row = $result->fetch_assoc()) {
        $out[] = $row;
    }
    $result->free();
    return $out;
}

function hasColumn($mysqli, $table, $column)
{
    $table = $mysqli->real_escape_string($table);
    $column = $mysqli->real_escape_string($column);
    $found = rows($mysqli, "SELECT 1 AS ok FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}' AND COLUMN_NAME = '{$column}' LIMIT 1");
    return !empty($found);
}

$all = 'All branches';

q($mysqli, 'CREATE TABLE IF NOT EXISTS subscriptions_legacy_20261102 LIKE subscriptions');
$legacyCount = rows($mysqli, 'SELECT COUNT(*) AS c FROM subscriptions_legacy_20261102');
if ((int) $legacyCount[0]['c'] === 0) {
    q($mysqli, 'INSERT INTO subscriptions_legacy_20261102 SELECT * FROM subscriptions');
}

if (!hasColumn($mysqli, 'subscriptions', 'module_plan_status')) {
    q($mysqli, 'ALTER TABLE subscriptions ADD COLUMN module_plan_status LONGTEXT NULL');
}

$catalogue = array();
foreach (rows($mysqli, "SELECT module_key FROM software_modules WHERE status = 'active' ORDER BY sort_order, id") as $mod) {
    $key = strtolower(trim((string) $mod['module_key']));
    if ($key !== '') {
        $catalogue[] = $key;
    }
}

if (hasColumn($mysqli, 'subscriptions', 'module_key')) {
    $subs = rows($mysqli, 'SELECT * FROM subscriptions ORDER BY id ASC');
    $groups = array();
    foreach ($subs as $row) {
        $branch = trim((string) ($row['branch_id'] ?? ''));
        if ($branch === '' || strcasecmp($branch, 'all') === 0 || strcasecmp($branch, 'all_branches') === 0 || strcasecmp($branch, 'all branches') === 0 || $branch === '0') {
            $branch = $all;
        }
        $groupKey = strtoupper(trim((string) $row['brand_id'])) . "\0" . $branch;
        if (!isset($groups[$groupKey])) {
            $groups[$groupKey] = array(
                'keep_id' => (int) $row['id'],
                'branch_id' => $branch,
                'entries' => array(),
                'drop_ids' => array(),
                'brand_wide' => null,
            );
        } else {
            $groups[$groupKey]['drop_ids'][] = (int) $row['id'];
        }
        $decoded = json_decode((string) ($row['module_plan_status'] ?? ''), true);
        if (is_array($decoded)) {
            foreach ($decoded as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                $mk = strtolower(trim((string) ($entry['module_key'] ?? '')));
                if ($mk !== '') {
                    $groups[$groupKey]['entries'][$mk] = array(
                        'module_key' => $mk,
                        'plan' => strtolower(trim((string) ($entry['plan'] ?? 'pro'))) ?: 'pro',
                        'status' => strtolower(trim((string) ($entry['status'] ?? 'active'))) ?: 'active',
                    );
                }
            }
        }
        $moduleKey = strtolower(trim((string) ($row['module_key'] ?? '')));
        $plan = strtolower(trim((string) ($row['plan_code'] ?? 'pro')));
        $status = strtolower(trim((string) ($row['subscription_status'] ?? 'inactive')));
        if ($plan === '') {
            $plan = 'pro';
        }
        if ($status === '') {
            $status = 'inactive';
        }
        if ($moduleKey === '') {
            $json = trim((string) ($row['modules_json'] ?? ''));
            if (($json === '' || $json === 'null') && in_array($status, array('active', 'trial'), true)) {
                $groups[$groupKey]['brand_wide'] = array('plan' => $plan, 'status' => $status);
            }
        } else {
            $groups[$groupKey]['entries'][$moduleKey] = array(
                'module_key' => $moduleKey,
                'plan' => $plan,
                'status' => $status,
            );
        }
    }

    $update = $mysqli->prepare('UPDATE subscriptions SET branch_id = ?, module_plan_status = ? WHERE id = ?');
    $delete = $mysqli->prepare('DELETE FROM subscriptions WHERE id = ?');
    foreach ($groups as $group) {
        if ($group['brand_wide'] !== null) {
            foreach ($catalogue as $mk) {
                if (!isset($group['entries'][$mk])) {
                    $group['entries'][$mk] = array(
                        'module_key' => $mk,
                        'plan' => $group['brand_wide']['plan'],
                        'status' => $group['brand_wide']['status'],
                    );
                }
            }
        }
        $json = json_encode(array_values($group['entries']));
        $id = (int) $group['keep_id'];
        $branch = $group['branch_id'];
        $update->bind_param('ssi', $branch, $json, $id);
        if (!$update->execute()) {
            throw new RuntimeException($update->error);
        }
        foreach ($group['drop_ids'] as $dropId) {
            $delete->bind_param('i', $dropId);
            if (!$delete->execute()) {
                throw new RuntimeException($delete->error);
            }
        }
    }
    $update->close();
    $delete->close();

    foreach (array('uk_subscriptions_scope', 'uk_subscriptions_brand_scope_module', 'uk_subscriptions_brand', 'idx_subscriptions_module', 'idx_subscriptions_status', 'idx_subscriptions_plan') as $index) {
        $found = rows($mysqli, "SELECT 1 AS ok FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscriptions' AND INDEX_NAME = '" . $mysqli->real_escape_string($index) . "' LIMIT 1");
        if ($found) {
            q($mysqli, 'ALTER TABLE subscriptions DROP INDEX `' . $index . '`');
        }
    }
    foreach (array('module_key', 'plan_code', 'modules_json', 'subscription_status') as $column) {
        if (hasColumn($mysqli, 'subscriptions', $column)) {
            q($mysqli, 'ALTER TABLE subscriptions DROP COLUMN `' . $column . '`');
        }
    }
}

$branchFix = "UPDATE %s SET branch_id = 'All branches' WHERE branch_id IS NULL OR TRIM(branch_id) = '' OR BINARY LOWER(TRIM(branch_id)) IN ('all','all_branches','0')";
q($mysqli, sprintf($branchFix, 'access'));
q($mysqli, sprintf($branchFix, 'subscriptions'));
q($mysqli, sprintf($branchFix, 'user_module_access'));

q($mysqli, "ALTER TABLE access MODIFY COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT 'All branches'");
q($mysqli, "ALTER TABLE access MODIFY COLUMN access_status ENUM('active','inactive','disabled','suspended','removed') NOT NULL DEFAULT 'active'");
q($mysqli, "ALTER TABLE subscriptions MODIFY COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT 'All branches'");
q($mysqli, "ALTER TABLE user_module_access MODIFY COLUMN branch_id VARCHAR(60) NOT NULL DEFAULT 'All branches'");

$unique = rows($mysqli, "SELECT 1 AS ok FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscriptions' AND INDEX_NAME = 'uk_subscriptions_brand_branch' LIMIT 1");
if (!$unique) {
    q($mysqli, 'ALTER TABLE subscriptions ADD UNIQUE KEY uk_subscriptions_brand_branch (brand_id, branch_id)');
}

echo "factor canonical migration applied\n";
$check = rows($mysqli, "SELECT id, brand_id, branch_id, JSON_LENGTH(module_plan_status) AS modules, expires_at FROM subscriptions ORDER BY id");
foreach ($check as $row) {
    echo $row['id'] . ' ' . $row['brand_id'] . ' ' . $row['branch_id'] . ' modules=' . $row['modules'] . ' expires=' . $row['expires_at'] . PHP_EOL;
}
