<?php
/** What does the release-candidate database actually contain? */
mysqli_report(MYSQLI_REPORT_OFF);
$c = @new mysqli('127.0.0.1', 'root', 'mysql', 'project_management_db', 3306);
if ($c->connect_errno) {
    fwrite(STDERR, 'CONNECT FAILED: ' . $c->connect_error . PHP_EOL);
    exit(2);
}
$c->set_charset('utf8mb4');

$tables = array();
$r = $c->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE 'pm\\_%' ORDER BY TABLE_NAME");
while ($row = $r->fetch_assoc()) {
    $tables[] = $row['TABLE_NAME'];
}

$populated = array();
$empty = array();
foreach ($tables as $t) {
    $n = (int) $c->query("SELECT COUNT(*) n FROM `$t`")->fetch_assoc()['n'];
    if ($n > 0) {
        $populated[$t] = $n;
    } else {
        $empty[] = $t;
    }
}

echo "=== PMS DATA INVENTORY (" . count($tables) . " pm_ tables) ===\n\n";
echo "POPULATED (" . count($populated) . "):\n";
arsort($populated);
foreach ($populated as $t => $n) {
    printf("  %-46s %6d\n", $t, $n);
}
echo "\nEMPTY (" . count($empty) . "):\n";
foreach (array_chunk($empty, 3) as $chunk) {
    echo '  ' . implode('', array_map(function ($t) { return str_pad($t, 30); }, $chunk)) . "\n";
}

// ERP identity side
echo "\n=== ERP IDENTITY (shared) ===\n";
$erp = @new mysqli('127.0.0.1', 'root', 'mysql', 'efactor_erp', 3306);
if ($erp->connect_errno) {
    // Try to discover the ERP schema name.
    $probe = @new mysqli('127.0.0.1', 'root', 'mysql', '', 3306);
    $names = array();
    if (!$probe->connect_errno) {
        $rs = $probe->query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA");
        while ($row = $rs->fetch_assoc()) {
            $names[] = $row['SCHEMA_NAME'];
        }
    }
    echo "  efactor_erp not reachable. Schemas present: " . implode(', ', $names) . "\n";
} else {
    foreach (array('erp_users', 'erp_brands', 'erp_roles', 'erp_permissions', 'erp_role_permissions', 'erp_user_roles') as $t) {
        $rs = @$erp->query("SELECT COUNT(*) n FROM `$t`");
        printf("  %-26s %s\n", $t, $rs ? $rs->fetch_assoc()['n'] : 'ABSENT');
    }
}
