<?php
/**
 * Verifies Vendor Return Settlements data lives in finance_db (not factor_db2).
 * Run: php writable/tests/finance_vendor_return_settlements_api_test.php
 */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
require $root . '/app/Config/Finance_Database.php';

$brandId = 1;
$fail = 0;

function assertTrue(bool $cond, string $label): void
{
    global $fail;
    if ($cond) {
        echo "PASS  {$label}\n";
        return;
    }
    echo "FAIL  {$label}\n";
    $fail++;
}

$finance = \Config\Finance_Database::connect();
$financeDbName = (string) ($finance->query('SELECT DATABASE() AS db')->fetch_assoc()['db'] ?? '');
assertTrue($financeDbName === 'finance_db', 'Finance_Database::connect() uses finance_db');

$financeCount = 0;
$pendingCount = 0;
$r = $finance->query(
    'SELECT settlement_status FROM finance_vendor_return_settlements WHERE brand_id = ' . (int) $brandId
);
if ($r) {
    while ($row = $r->fetch_assoc()) {
        $financeCount++;
        $status = strtolower(trim((string) ($row['settlement_status'] ?? '')));
        if (in_array($status, array('pending', 'finance_review'), true)) {
            $pendingCount++;
        }
    }
}

assertTrue($financeCount > 0, 'finance_db has settlement rows for brand_id=' . $brandId);
echo "INFO  finance_db brand_id={$brandId} total={$financeCount} pending={$pendingCount}\n";

$factor = @new mysqli('127.0.0.1', 'root', 'mysql', 'factor_db2', 3306);
assertTrue(!$factor->connect_errno, 'factor_db2 connection for regression check');

$factorCount = 0;
$hasTable = false;
$t = $factor->query("SHOW TABLES LIKE 'finance_vendor_return_settlements'");
if ($t && $t->num_rows > 0) {
    $hasTable = true;
    $c = $factor->query('SELECT COUNT(*) AS c FROM finance_vendor_return_settlements WHERE brand_id = ' . (int) $brandId);
    if ($c && ($row = $c->fetch_assoc())) {
        $factorCount = (int) ($row['c'] ?? 0);
    }
}

if (!$hasTable) {
    echo "INFO  factor_db2 has no finance_vendor_return_settlements table (old controller returned empty UI)\n";
} else {
    echo "INFO  factor_db2 settlement rows for brand_id={$brandId}: {$factorCount}\n";
}

assertTrue($factorCount < $financeCount, 'Settlement data is in finance_db, not factor_db2 fallback');
$factor->close();

echo $fail === 0 ? "\nALL TESTS PASSED\n" : "\n{$fail} TEST(S) FAILED\n";
exit($fail === 0 ? 0 : 1);
