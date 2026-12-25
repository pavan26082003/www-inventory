<?php
/** Read-only, loopback-only comparison. SQL dumps are parsed, NEVER executed. */
$root = dirname(__DIR__, 2);
require_once $root . '/system/Config/DotEnv.php';
(new CodeIgniter\Config\DotEnv($root))->load();
require_once $root . '/app/Config/ERP_Database.php';
$config = new ReflectionClass(Config\ERP_Database::class);
$host = getenv('ERP_DB_HOST');
$host = $host === false || trim($host) === '' ? $config->getConstant('DEFAULT_HOST') : trim($host);
if (!in_array($host, array('localhost', '127.0.0.1', '::1'), true)) {
    throw new RuntimeException('Comparison permits only the configured local ERP database.');
}
function ddlColumns(string $body): array
{
    preg_match_all('/^\s*`([^`]+)`\s+(.+?)\s*,?$/m', $body, $matches, PREG_SET_ORDER);
    $columns = array();
    foreach ($matches as $match) {
        $definition = rtrim(trim($match[2]), ',');
        $definition = preg_replace('/\b(tinyint|smallint|mediumint|int|bigint)\(\d+\)/i', '$1', $definition);
        $columns[$match[1]] = preg_replace('/\s+/', ' ', $definition);
    }
    return $columns;
}
function splitSql(string $text, bool $tuples): array
{
    $out = array(); $start = 0; $depth = 0; $quoted = false;
    for ($i = 0, $length = strlen($text); $i < $length; $i++) {
        $char = $text[$i];
        if ($quoted) {
            if ($char === '\\') { $i++; continue; }
            if ($char === "'") {
                if ($i + 1 < $length && $text[$i + 1] === "'") { $i++; continue; }
                $quoted = false;
            }
            continue;
        }
        if ($char === "'") { $quoted = true; continue; }
        if ($tuples) {
            if ($char === '(') { if ($depth === 0) { $start = $i + 1; } $depth++; }
            elseif ($char === ')') { $depth--; if ($depth === 0) { $out[] = substr($text, $start, $i - $start); } }
        } elseif ($char === ',') {
            $out[] = trim(substr($text, $start, $i - $start)); $start = $i + 1;
        }
    }
    if ($quoted || $depth !== 0) { throw new RuntimeException('Unsupported or truncated SQL literal'); }
    if (!$tuples) { $out[] = trim(substr($text, $start)); }
    return $out;
}
function sqlValue(string $value)
{
    if (strtoupper($value) === 'NULL') { return null; }
    if (strlen($value) >= 2 && $value[0] === "'" && substr($value, -1) === "'") {
        $value = str_replace("''", "'", substr($value, 1, -1));
        return preg_replace_callback('/\\\\(.)/s', static function ($m) {
            $map = array('0' => "\0", 'n' => "\n", 'r' => "\r", 't' => "\t", 'Z' => chr(26));
            return $map[$m[1]] ?? $m[1];
        }, $value);
    }
    return $value;
}
function parseDump(string $sql): array
{
    $out = array('tables' => array(), 'rows' => array());
    preg_match_all('/^CREATE TABLE `([^`]+)` \(\r?\n(.*?)\r?\n\) (.+?);/ms', $sql, $matches, PREG_SET_ORDER);
    foreach ($matches as $match) {
        $out['tables'][$match[1]] = ddlColumns($match[2]);
    }
    preg_match_all('/^ALTER TABLE `([^`]+)`\s*\r?\n(.*?);/ms', $sql, $matches, PREG_SET_ORDER);
    foreach ($matches as $match) {
        preg_match_all('/^\s*MODIFY `([^`]+)` (.+)$/m', $match[2], $modifications, PREG_SET_ORDER);
        foreach ($modifications as $modification) {
            $definition = preg_replace('/,\s*AUTO_INCREMENT=\d+\s*$/', '', trim($modification[2]));
            $column = ddlColumns('`' . $modification[1] . '` ' . $definition);
            $out['tables'][$match[1]][$modification[1]] = $column[$modification[1]];
        }
    }
    preg_match_all('/^INSERT INTO `([^`]+)` \(([^\r\n]+)\) VALUES\s*\r?\n(.*?);(?=\r?\n|$)/ms', $sql, $matches, PREG_SET_ORDER);
    foreach ($matches as $match) {
        preg_match_all('/`([^`]+)`/', $match[2], $columnMatches);
        foreach (splitSql($match[3], true) as $tuple) {
            $values = array_map('sqlValue', splitSql($tuple, false));
            if (count($values) !== count($columnMatches[1])) { throw new RuntimeException('Unsupported row layout: ' . $match[1]); }
            $out['rows'][$match[1]][] = array_combine($columnMatches[1], $values);
        }
    }
    return $out;
}
function compareSchemas(array $local, array $dump): array
{
    $result = array('only_local' => array_values(array_diff(array_keys($local), array_keys($dump))),
        'only_dump' => array_values(array_diff(array_keys($dump), array_keys($local))), 'column_differences' => array());
    foreach (array_intersect(array_keys($local), array_keys($dump)) as $table) {
        $missing = array_values(array_diff(array_keys($local[$table]), array_keys($dump[$table])));
        $extra = array_values(array_diff(array_keys($dump[$table]), array_keys($local[$table])));
        $changed = array();
        foreach (array_intersect(array_keys($local[$table]), array_keys($dump[$table])) as $column) {
            if ($local[$table][$column] !== $dump[$table][$column]) {
                $changed[$column] = array('local' => $local[$table][$column], 'dump' => $dump[$table][$column]);
            }
        }
        if ($missing || $extra || $changed) { $result['column_differences'][$table] = array('missing_in_dump' => $missing, 'only_in_dump' => $extra, 'definitions' => $changed); }
    }
    return $result;
}
function rowDigests(array $rows, array $columns): array
{
    $out = array();
    foreach ($rows as $row) {
        $values = array();
        foreach ($columns as $column) { $values[] = isset($row[$column]) ? (string) $row[$column] : null; }
        $out[] = hash('sha256', serialize($values));
    }
    sort($out); return $out;
}
$sql = file_get_contents('C:/Users/ADMIN/Downloads/erp_db (4).sql');
$dump = parseDump($sql);
$zip = new ZipArchive();
if ($zip->open('C:/Users/ADMIN/Desktop/HRMS_Updated.zip') !== true) { throw new RuntimeException('ZIP unavailable'); }
$packedSql = $zip->getFromName('HRMS_Updated/Databases/erp_db (2).sql');
$zip->close();
if ($packedSql === false) { throw new RuntimeException('Packed ERP snapshot missing'); }
$packed = parseDump($packedSql);
$db = Config\ERP_Database::connect();
$db->query('SET TRANSACTION READ ONLY');
$db->query('START TRANSACTION READ ONLY');
try {
    $tables = array(); $rowCounts = array(); $rowDifferences = array();
    $tableResult = $db->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
    while ($table = $tableResult->fetch_row()) {
        $name = $table[0];
        if (!preg_match('/^[a-zA-Z0-9_]+$/D', $name)) { throw new RuntimeException('Unexpected identifier'); }
        $definition = $db->query('SHOW CREATE TABLE `' . $name . '`')->fetch_row();
        $tables[$name] = ddlColumns($definition[1]);
        $count = (int) $db->query('SELECT COUNT(*) FROM `' . $name . '`')->fetch_row()[0];
        $rowCounts[$name] = array('local' => $count, 'dump4' => count($dump['rows'][$name] ?? array()), 'zip_dump2' => count($packed['rows'][$name] ?? array()));
        if ($count <= 10000 && isset($dump['tables'][$name])) {
            $rows = $db->query('SELECT * FROM `' . $name . '` LIMIT 10001')->fetch_all(MYSQLI_ASSOC);
            $columns = array_values(array_intersect(array_keys($tables[$name]), array_keys($dump['tables'][$name])));
            $a = rowDigests($rows, $columns); $b = rowDigests($dump['rows'][$name] ?? array(), $columns);
            if ($a !== $b) { $rowDifferences[$name] = array('only_local_row_hashes' => count(array_diff($a, $b)), 'only_dump_row_hashes' => count(array_diff($b, $a))); }
        }
    }
    $version = $db->query('SELECT VERSION()')->fetch_row()[0];
    $result = array('local_mysql' => $version, 'table_counts' => array('local' => count($tables), 'dump4' => count($dump['tables']), 'zip_dump2' => count($packed['tables'])),
        'local_vs_dump4' => compareSchemas($tables, $dump['tables']),
        'zip_dump2_vs_dump4' => compareSchemas($packed['tables'], $dump['tables']),
        'row_counts' => $rowCounts, 'local_vs_dump4_row_differences' => $rowDifferences,
        'ci_sessions_in_erp_dump' => isset($dump['tables']['ci_sessions']),
        'notes' => 'Read-only comparison of base-table columns and data hashes; excludes indexes, constraints, views, routines and triggers. No dump SQL was executed. No personal row values are output.');
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
} finally { $db->rollback(); }
