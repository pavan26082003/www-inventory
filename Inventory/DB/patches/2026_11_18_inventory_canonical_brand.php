<?php
/**
 * Convert live inventory_db.brand_id values from Factor numeric ids to canonical brand codes.
 * Backup, legacy, demo, phase, cleanup, and reconciliation snapshots are left unchanged.
 * Branch codes and stock quantities are not rewritten.
 * PHP 7.4 compatible. Run once from CLI.
 */

$mysqli = new mysqli('127.0.0.1', 'root', 'mysql', 'inventory_db', 3306);
if ($mysqli->connect_error) {
    fwrite(STDERR, "connect failed\n");
    exit(1);
}
$mysqli->set_charset('utf8mb4');

$tables = array();
$result = $mysqli->query(
    "SELECT TABLE_NAME, IS_NULLABLE
     FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = 'inventory_db'
       AND COLUMN_NAME = 'brand_id'
       AND DATA_TYPE = 'bigint'
       AND TABLE_NAME LIKE 'inventory\\_%'"
);
while ($row = $result->fetch_assoc()) {
    $name = (string) $row['TABLE_NAME'];
    if (preg_match('/backup|legacy|demo_|phase|cleanup|reconciliation/i', $name)) {
        continue;
    }
    $tables[$name] = ((string) $row['IS_NULLABLE'] === 'YES') ? 'NULL' : 'NOT NULL';
}
$result->free();

if (!$tables) {
    echo "No numeric brand columns left.\n";
    exit(0);
}

$blocked = array();
foreach (array_keys($tables) as $table) {
    $check = $mysqli->query(
        "SELECT brand_id, COUNT(*) AS total
         FROM `{$table}`
         WHERE brand_id IS NOT NULL
           AND brand_id <> 0
           AND CONVERT(CAST(brand_id AS CHAR) USING utf8mb4) COLLATE utf8mb4_unicode_ci NOT IN (
                SELECT CONVERT(CAST(id AS CHAR) USING utf8mb4) COLLATE utf8mb4_unicode_ci FROM factor_db2.brands
           )
         GROUP BY brand_id"
    );
    if (!$check) {
        fwrite(STDERR, "precheck failed for {$table}: {$mysqli->error}\n");
        exit(1);
    }
    while ($row = $check->fetch_assoc()) {
        $blocked[] = $table . ' brand ' . $row['brand_id'] . ' rows ' . $row['total'];
    }
    $check->free();
}
if ($blocked) {
    fwrite(STDERR, "Unmapped brand ids:\n" . implode("\n", $blocked) . "\n");
    exit(1);
}

foreach ($tables as $table => $nullSql) {
    if (!$mysqli->query("ALTER TABLE `{$table}` MODIFY brand_id VARCHAR(60) {$nullSql}")) {
        fwrite(STDERR, "alter failed for {$table}: {$mysqli->error}\n");
        exit(1);
    }
    $update = "UPDATE `{$table}` t
        INNER JOIN factor_db2.brands b
            ON t.brand_id = CONVERT(CAST(b.id AS CHAR) USING utf8mb4) COLLATE utf8mb4_unicode_ci
        SET t.brand_id = b.brand_id
        WHERE t.brand_id REGEXP '^[0-9]+$'";
    if (!$mysqli->query($update)) {
        fwrite(STDERR, "update failed for {$table}: {$mysqli->error}\n");
        exit(1);
    }
    echo $table . ' updated ' . $mysqli->affected_rows . PHP_EOL;
}

$left = $mysqli->query(
    "SELECT COUNT(*) AS total FROM inventory_items WHERE brand_id REGEXP '^[0-9]+$'"
);
$row = $left->fetch_assoc();
echo 'numeric_item_brands=' . (int) $row['total'] . PHP_EOL;
$counts = $mysqli->query(
    "SELECT brand_id, COUNT(*) AS total FROM inventory_items GROUP BY brand_id"
);
while ($row = $counts->fetch_assoc()) {
    echo 'items ' . $row['brand_id'] . ' ' . $row['total'] . PHP_EOL;
}
echo "done\n";
