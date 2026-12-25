<?php
/**
 * Compare local erp_user_module_access vs Downloads server SQL (reference only).
 * Does NOT mutate data.
 */
declare(strict_types=1);

$outDir = __DIR__;
$serverSqlPath = 'C:\\Users\\ADMIN\\Downloads\\erp_user_module_access server.sql';
$mysqli = new mysqli('127.0.0.1', 'root', 'mysql', 'erp_db');
if ($mysqli->connect_error) {
    fwrite(STDERR, "DB connect failed: {$mysqli->connect_error}\n");
    exit(1);
}
$mysqli->set_charset('utf8mb4');

// Historical Artic Fox: server brand_id=1 → BR26W3Z5V8AD
// Branch ints from pre-cutover Artic Fox (best-effort from local cutover + branch codes)
$brandMap = [
    '1' => 'BR26W3Z5V8AD',
];
$branchMap = [
    '1' => 'BH26NDX76FG5', // Main Factory
    '2' => 'BH26DLHS95Z5', // Corporate Office (ARICBH2)
    '3' => 'BH26E6Y2K6KY', // Manufacturing Unit
    '4' => 'BH2694RPE5FP', // Warehouse (approx; server branch 4 rare)
    '5' => 'BH268666XV85', // TM Demo HO
    '6' => 'BH26DLHS95Z5',
    '7' => 'BH2694RPE5FP',
    '8' => 'BH268666XV85',
];

function normalizeKey(string $userId, string $brandId, ?string $branchId, string $module): string
{
    $b = ($branchId === null || $branchId === '' || strtoupper($branchId) === 'NULL') ? 'NULL' : $branchId;
    return $userId . '|' . $brandId . '|' . $b . '|' . $module;
}

function parseServerSql(string $path, array $brandMap, array $branchMap): array
{
    $raw = file_get_contents($path);
    if ($raw === false) {
        throw new RuntimeException("Cannot read $path");
    }
    $rows = [];
    // (id, user_id, brand_id, branch_id|NULL, 'module', 'status', 'level', ...)
    $re = "/\\((\\d+),\\s*(\\d+),\\s*(\\d+|NULL),\\s*(\\d+|NULL),\\s*'([^']+)',\\s*'([^']+)',\\s*'([^']+)'/";
    if (!preg_match_all($re, $raw, $m, PREG_SET_ORDER)) {
        throw new RuntimeException('No server rows parsed');
    }
    foreach ($m as $g) {
        $legacyBrand = $g[3];
        $legacyBranch = $g[4];
        $mappedBrand = ($legacyBrand !== 'NULL' && isset($brandMap[$legacyBrand]))
            ? $brandMap[$legacyBrand]
            : (($legacyBrand === 'NULL') ? null : ('LEGACY_BRAND_' . $legacyBrand));
        $mappedBranch = null;
        if ($legacyBranch !== 'NULL') {
            $mappedBranch = $branchMap[$legacyBranch] ?? ('LEGACY_BRANCH_' . $legacyBranch);
        }
        $rows[] = [
            'server_id' => (int)$g[1],
            'user_id' => (string)$g[2],
            'legacy_brand_id' => $legacyBrand,
            'legacy_branch_id' => $legacyBranch,
            'brand_id' => $mappedBrand,
            'branch_id' => $mappedBranch,
            'module_key' => $g[5],
            'access_status' => $g[6],
            'access_level' => $g[7],
            'artic_fox' => ($mappedBrand === 'BR26W3Z5V8AD'),
        ];
    }
    return $rows;
}

$serverRows = parseServerSql($serverSqlPath, $brandMap, $branchMap);

$localRes = $mysqli->query(
    "SELECT a.id, a.user_id, a.brand_id, a.branch_id, a.module_key, a.access_status, a.access_level,
            u.email, u.display_name, u.status AS user_status
     FROM erp_user_module_access a
     LEFT JOIN erp_users u ON u.id = a.user_id
     ORDER BY a.id"
);
$localRows = [];
while ($r = $localRes->fetch_assoc()) {
    $localRows[] = $r;
}

$serverByKey = [];
foreach ($serverRows as $r) {
    if ($r['brand_id'] === null) {
        continue;
    }
    $k = normalizeKey($r['user_id'], (string)$r['brand_id'], $r['branch_id'], $r['module_key']);
    $serverByKey[$k] = $r;
}

$localByKey = [];
foreach ($localRows as $r) {
    $k = normalizeKey((string)$r['user_id'], (string)$r['brand_id'], $r['branch_id'], (string)$r['module_key']);
    $localByKey[$k] = $r;
}

$matched = [];
$conflicts = [];
$localOnly = [];
$serverOnlyArtic = [];
$serverOnlyOther = [];
$invalidRefs = [];

foreach ($localByKey as $k => $l) {
    // Validate brand/branch exist in Factor (read-only). brands.brand_id is canonical.
    $bid = $mysqli->real_escape_string((string)$l['brand_id']);
    $chk = $mysqli->query("SELECT 1 FROM factor_db2.brands WHERE brand_id='{$bid}' OR id='{$bid}' LIMIT 1");
    $brandOk = $chk && $chk->num_rows > 0;
    $branchOk = true;
    if ($l['branch_id'] !== null && $l['branch_id'] !== '') {
        $brid = $mysqli->real_escape_string((string)$l['branch_id']);
        $chk2 = $mysqli->query("SELECT 1 FROM factor_db2.branches WHERE id='{$brid}' AND brand_id='{$bid}' LIMIT 1");
        $branchOk = $chk2 && $chk2->num_rows > 0;
    }
    if (!$brandOk || !$branchOk) {
        $invalidRefs[] = array_merge($l, ['brand_ok' => $brandOk, 'branch_ok' => $branchOk]);
    }

    if (!isset($serverByKey[$k])) {
        $localOnly[] = $l;
        continue;
    }
    $s = $serverByKey[$k];
    $row = ['key' => $k, 'local' => $l, 'server' => $s];
    if ($l['access_status'] !== $s['access_status'] || $l['access_level'] !== $s['access_level']) {
        $conflicts[] = $row;
    } else {
        $matched[] = $row;
    }
}

foreach ($serverByKey as $k => $s) {
    if (isset($localByKey[$k])) {
        continue;
    }
    if ($s['artic_fox']) {
        $serverOnlyArtic[] = $s;
    } else {
        $serverOnlyOther[] = $s;
    }
}

// Classification of local grants for cleanup
$demoEmailRe = '/(@efactor-payroll-demo\\.local$|@demo\\.com$)/i';
$confirmedDemo = [];
$retain = [];
foreach ($localRows as $l) {
    $email = (string)($l['email'] ?? '');
    $name = (string)($l['display_name'] ?? '');
    $id = (int)$l['id'];
    $reason = null;

    // Confirmed test side-effect from multi-branch fixture (user 2 Corporate HRMS manager)
    if ($id === 11076) {
        $reason = 'Multi-branch stabilization test side-effect: user 2 HRMS manager on Corporate (BH26DLHS95Z5); not a production grant';
    } elseif (preg_match($demoEmailRe, $email)) {
        $reason = 'Confirmed demo identity email (' . $email . ')';
    } elseif (stripos($name, 'FoundVal') !== false) {
        $reason = 'FoundVal test-fixture display name';
    } elseif (strcasecmp(trim($name), 'Test EMP') === 0) {
        $reason = 'Explicit Test EMP fixture display name';
    } elseif (strcasecmp(trim($name), 'Production User') === 0 && preg_match('/demo/i', $email)) {
        $reason = 'Production User demo fixture';
    }

    if ($reason !== null) {
        $confirmedDemo[] = array_merge($l, ['delete_reason' => $reason]);
    } else {
        $retain[] = $l;
    }
}

$report = [
    'generated_at' => date('c'),
    'counts' => [
        'local_total' => count($localRows),
        'server_total_parsed' => count($serverRows),
        'server_artic_fox_mapped' => count(array_filter($serverRows, fn($r) => $r['artic_fox'])),
        'matched_same_level' => count($matched),
        'conflicts_level_or_status' => count($conflicts),
        'local_only' => count($localOnly),
        'server_only_artic_fox' => count($serverOnlyArtic),
        'server_only_other_org' => count($serverOnlyOther),
        'invalid_company_or_branch_refs' => count($invalidRefs),
        'confirmed_demo_to_delete' => count($confirmedDemo),
        'valid_to_retain' => count($retain),
    ],
    'brand_map_note' => 'Server dump uses legacy bigint brand_id/branch_id. Only brand 1 mapped to BR26W3Z5V8AD. Other server brands are reference-only and must NOT be imported.',
    'do_not_import_server_grants' => true,
];

file_put_contents($outDir . '/comparison_summary.json', json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/matched.json', json_encode($matched, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/conflicts.json', json_encode($conflicts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/local_only.json', json_encode($localOnly, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/server_only_artic_fox.json', json_encode($serverOnlyArtic, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/server_only_other.json', json_encode($serverOnlyOther, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/invalid_refs.json', json_encode($invalidRefs, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/confirmed_demo_deletes.json', json_encode($confirmedDemo, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
file_put_contents($outDir . '/retain_grants.json', json_encode($retain, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "OK comparison written to $outDir\n";
echo json_encode($report['counts'], JSON_PRETTY_PRINT) . "\n";
echo "Demo IDs: " . implode(',', array_map(fn($r) => $r['id'], $confirmedDemo)) . "\n";
echo "Retain IDs: " . implode(',', array_map(fn($r) => $r['id'], $retain)) . "\n";
