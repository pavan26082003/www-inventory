<?php
$mysqli = new mysqli('127.0.0.1', 'root', 'mysql');
$mysqli->set_charset('utf8mb4');

$local = 'hrms_db_local_ref';
$server = 'hrms_db_server_stage';
$outDir = dirname(__DIR__, 2) . '/docs/sql/server_migration_20261123';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

function fetchCol(mysqli $db, string $sql): array
{
    $rows = array();
    $res = $db->query($sql);
    if (!$res) {
        throw new RuntimeException($db->error . ' :: ' . $sql);
    }
    while ($row = $res->fetch_row()) {
        $rows[] = $row[0];
    }
    return $rows;
}

function fetchAll(mysqli $db, string $sql): array
{
    $rows = array();
    $res = $db->query($sql);
    if (!$res) {
        throw new RuntimeException($db->error . ' :: ' . $sql);
    }
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

$localTables = fetchCol($mysqli, "SELECT table_name FROM information_schema.tables WHERE table_schema='$local' AND table_type='BASE TABLE' ORDER BY table_name");
$serverTables = fetchCol($mysqli, "SELECT table_name FROM information_schema.tables WHERE table_schema='$server' AND table_type='BASE TABLE' ORDER BY table_name");
$localOnly = array_values(array_diff($localTables, $serverTables));
$serverOnly = array_values(array_diff($serverTables, $localTables));
$common = array_values(array_intersect($localTables, $serverTables));

$missingColumns = array();
$typeDiffs = array();
$nullDiffs = array();
$defaultDiffs = array();

foreach ($common as $table) {
    $lCols = fetchAll($mysqli, "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_KEY, COLLATION_NAME
        FROM information_schema.columns WHERE table_schema='$local' AND table_name='$table' ORDER BY ORDINAL_POSITION");
    $sCols = fetchAll($mysqli, "SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_KEY, COLLATION_NAME
        FROM information_schema.columns WHERE table_schema='$server' AND table_name='$table' ORDER BY ORDINAL_POSITION");
    $lMap = array();
    foreach ($lCols as $c) {
        $lMap[$c['COLUMN_NAME']] = $c;
    }
    $sMap = array();
    foreach ($sCols as $c) {
        $sMap[$c['COLUMN_NAME']] = $c;
    }
    foreach ($lMap as $name => $lc) {
        if (!isset($sMap[$name])) {
            $missingColumns[] = array('table' => $table, 'column' => $name, 'local' => $lc);
            continue;
        }
        $sc = $sMap[$name];
        if (strtolower($lc['COLUMN_TYPE']) !== strtolower($sc['COLUMN_TYPE'])) {
            $typeDiffs[] = array('table' => $table, 'column' => $name, 'local' => $lc['COLUMN_TYPE'], 'server' => $sc['COLUMN_TYPE']);
        }
        if ($lc['IS_NULLABLE'] !== $sc['IS_NULLABLE']) {
            $nullDiffs[] = array('table' => $table, 'column' => $name, 'local' => $lc['IS_NULLABLE'], 'server' => $sc['IS_NULLABLE']);
        }
        $ld = $lc['COLUMN_DEFAULT'];
        $sd = $sc['COLUMN_DEFAULT'];
        if ((string) $ld !== (string) $sd) {
            // Ignore common MySQL 5.7/8 CURRENT_TIMESTAMP representation noise for now if both are CURRENT_TIMESTAMP-ish
            $lNorm = strtoupper((string) $ld);
            $sNorm = strtoupper((string) $sd);
            if (!(strpos($lNorm, 'CURRENT_TIMESTAMP') !== false && strpos($sNorm, 'CURRENT_TIMESTAMP') !== false)) {
                $defaultDiffs[] = array('table' => $table, 'column' => $name, 'local' => $ld, 'server' => $sd);
            }
        }
    }
}

$indexDiffs = array();
foreach ($common as $table) {
    $lIdx = fetchAll($mysqli, "SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, INDEX_TYPE
        FROM information_schema.statistics WHERE table_schema='$local' AND table_name='$table'
        ORDER BY INDEX_NAME, SEQ_IN_INDEX");
    $sIdx = fetchAll($mysqli, "SELECT INDEX_NAME, NON_UNIQUE, SEQ_IN_INDEX, COLUMN_NAME, INDEX_TYPE
        FROM information_schema.statistics WHERE table_schema='$server' AND table_name='$table'
        ORDER BY INDEX_NAME, SEQ_IN_INDEX");
    $pack = function ($rows) {
        $map = array();
        foreach ($rows as $r) {
            $map[$r['INDEX_NAME']][] = $r['COLUMN_NAME'] . '|' . $r['NON_UNIQUE'] . '|' . $r['INDEX_TYPE'];
        }
        ksort($map);
        foreach ($map as $k => $v) {
            $map[$k] = implode(',', $v);
        }
        return $map;
    };
    $lm = $pack($lIdx);
    $sm = $pack($sIdx);
    foreach ($lm as $name => $sig) {
        if (!isset($sm[$name])) {
            $indexDiffs[] = array('table' => $table, 'index' => $name, 'status' => 'missing_on_server', 'local' => $sig, 'server' => '');
        } elseif ($sm[$name] !== $sig) {
            $indexDiffs[] = array('table' => $table, 'index' => $name, 'status' => 'definition_diff', 'local' => $sig, 'server' => $sm[$name]);
        }
    }
}

$fkDiffs = array();
foreach ($common as $table) {
    $lFk = fetchAll($mysqli, "SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE table_schema='$local' AND table_name='$table' AND REFERENCED_TABLE_NAME IS NOT NULL
        ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION");
    $sFk = fetchAll($mysqli, "SELECT CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE
        WHERE table_schema='$server' AND table_name='$table' AND REFERENCED_TABLE_NAME IS NOT NULL
        ORDER BY CONSTRAINT_NAME, ORDINAL_POSITION");
    $packFk = function ($rows) {
        $map = array();
        foreach ($rows as $r) {
            $map[$r['CONSTRAINT_NAME']][] = $r['COLUMN_NAME'] . '>' . $r['REFERENCED_TABLE_NAME'] . '.' . $r['REFERENCED_COLUMN_NAME'];
        }
        ksort($map);
        foreach ($map as $k => $v) {
            $map[$k] = implode(',', $v);
        }
        return $map;
    };
    $lm = $packFk($lFk);
    $sm = $packFk($sFk);
    foreach ($lm as $name => $sig) {
        if (!isset($sm[$name])) {
            $fkDiffs[] = array('table' => $table, 'fk' => $name, 'status' => 'missing_on_server', 'local' => $sig);
        } elseif ($sm[$name] !== $sig) {
            $fkDiffs[] = array('table' => $table, 'fk' => $name, 'status' => 'definition_diff', 'local' => $sig, 'server' => $sm[$name]);
        }
    }
}

$report = array(
    'local_tables' => count($localTables),
    'server_tables' => count($serverTables),
    'local_only_tables' => $localOnly,
    'server_only_tables' => $serverOnly,
    'missing_columns_count' => count($missingColumns),
    'missing_columns' => $missingColumns,
    'type_diffs_count' => count($typeDiffs),
    'type_diffs_sample' => array_slice($typeDiffs, 0, 80),
    'null_diffs_count' => count($nullDiffs),
    'default_diffs_count' => count($defaultDiffs),
    'index_diffs_count' => count($indexDiffs),
    'index_diffs_missing' => array_values(array_filter($indexDiffs, function ($r) { return $r['status'] === 'missing_on_server'; })),
    'fk_diffs_count' => count($fkDiffs),
    'fk_diffs' => $fkDiffs,
);

file_put_contents($outDir . '/schema_diff.json', json_encode($report, JSON_PRETTY_PRINT));
echo "Local tables: " . count($localTables) . PHP_EOL;
echo "Server tables: " . count($serverTables) . PHP_EOL;
echo "Local-only: " . count($localOnly) . PHP_EOL;
foreach ($localOnly as $t) {
    echo "  + $t\n";
}
echo "Server-only: " . count($serverOnly) . PHP_EOL;
foreach ($serverOnly as $t) {
    echo "  - $t\n";
}
echo "Missing columns: " . count($missingColumns) . PHP_EOL;
foreach ($missingColumns as $c) {
    echo "  + {$c['table']}.{$c['column']} {$c['local']['COLUMN_TYPE']}\n";
}
echo "Type diffs: " . count($typeDiffs) . PHP_EOL;
echo "Null diffs: " . count($nullDiffs) . PHP_EOL;
echo "Default diffs: " . count($defaultDiffs) . PHP_EOL;
echo "Index diffs: " . count($indexDiffs) . PHP_EOL;
echo "FK diffs: " . count($fkDiffs) . PHP_EOL;
echo "Wrote $outDir/schema_diff.json\n";
