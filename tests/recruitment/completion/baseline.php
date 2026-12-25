<?php
/** Read-only source/schema baseline. No credentials or employee records are exported. */
$root = dirname(__DIR__, 3);
chdir($root);
require_once $root . '/app/Config/HRMS_Database.php';
$out = $root . '/writable/recruitment-completion';
if (!is_dir($out)) { mkdir($out, 0770, true); }
$target = $out . '/baseline.json';
if (is_file($target)) { fwrite(STDERR, "Baseline already exists; refusing to overwrite it.\n"); exit(1); }
$sources = array();
foreach (array('API/V1/HRMS', 'app/Controllers/HRMS', 'app/Models/HRMS', 'app/Services/HRMS', 'app/Views/Hrms', 'app/Config', 'HRMS_Assets', 'tests/recruitment') as $directory) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        if (!$file->isFile() || !in_array(strtolower($file->getExtension()), array('php', 'js', 'css', 'sql'), true)) { continue; }
        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        $sources[$relative] = hash_file('sha256', $file->getPathname());
    }
}
ksort($sources);
echo count($sources) . " source hashes captured; reading schema.\n";
$db = Config\HRMS_Database::connect();
$tables = array();
$result = $db->query("SHOW TABLES LIKE 'hrms_rec_v2_%'");
while ($row = $result->fetch_row()) {
    $name = $row[0];
    $ddl = $db->query('SHOW CREATE TABLE `' . $name . '`')->fetch_row();
    $count = $db->query('SELECT COUNT(*) total FROM `' . $name . '`')->fetch_assoc();
    $tables[$name] = array('count' => (int) $count['total'], 'ddl' => $ddl[1]);
}
$data = array('captured_at' => date(DATE_ATOM), 'php' => PHP_VERSION, 'mysql' => $db->server_info, 'sources' => $sources, 'tables' => $tables);
file_put_contents($target, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo count($sources) . ' source hashes; ' . count($tables) . " V2 tables captured.\n";
foreach ($tables as $name => $table) { echo $name . ': ' . $table['count'] . " rows\n"; }
