<?php
/**
 * Inventory existing appraisal cycles/templates by name pattern (read-only).
 */
declare(strict_types=1);

$root = require __DIR__ . '/bootstrap.php';

use Config\HRMS_Database;

$runIdFile = $root . '/writable/appraisals-e2e/CURRENT_RUN_ID.txt';
$runId = is_file($runIdFile) ? trim((string) file_get_contents($runIdFile)) : ('APP-E2E-' . date('Ymd-His'));
$artifactDir = $root . '/writable/appraisals-e2e/' . $runId . '/artifacts';
if (!is_dir($artifactDir)) {
    mkdir($artifactDir, 0777, true);
}

$db = HRMS_Database::connect();
$brandId = 1;

function classifyAppraisalName(string $name, string $code = ''): string
{
    $hay = strtoupper($name . ' ' . $code);
    if (preg_match('/APP-E2E|E2E-APP|\bE2E\b/', $hay)) {
        return 'A';
    }
    if (preg_match('/\bDEMO\b/', $hay)) {
        return 'B';
    }
    if (preg_match('/\bTEST\b/', $hay)) {
        return 'C';
    }
    if (preg_match('/\bSAMPLE\b/', $hay)) {
        return 'D';
    }
    if (preg_match('/\bAPP\b|\bAPPRAISAL\b/i', $hay)) {
        return 'E';
    }
    return 'F';
}

function fetchRows(mysqli $db, string $sql): array
{
    $rows = array();
    $result = $db->query($sql);
    if (!$result) {
        return $rows;
    }
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();
    return $rows;
}

$cycles = fetchRows(
    $db,
    "SELECT id, cycle_code, cycle_name, status, published_at, created_at
     FROM hrms_appraisal_cycles
     WHERE brand_id = {$brandId}
     ORDER BY id DESC"
);
$templates = fetchRows(
    $db,
    "SELECT id, template_code, template_name, status, created_at
     FROM hrms_appraisal_templates
     WHERE brand_id = {$brandId}
     ORDER BY id DESC"
);

$inventory = array(
    'run_id' => $runId,
    'brand_id' => $brandId,
    'generated_at' => date('c'),
    'categories' => array(
        'A' => 'E2E / APP-E2E tagged',
        'B' => 'DEMO',
        'C' => 'TEST',
        'D' => 'SAMPLE',
        'E' => 'Other appraisal-tagged',
        'F' => 'Production / unmarked',
    ),
    'summary' => array(
        'cycles_total' => count($cycles),
        'templates_total' => count($templates),
        'cycles_by_category' => array('A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0, 'F' => 0),
        'templates_by_category' => array('A' => 0, 'B' => 0, 'C' => 0, 'D' => 0, 'E' => 0, 'F' => 0),
    ),
    'cycles' => array(),
    'templates' => array(),
);

foreach ($cycles as $row) {
    $cat = classifyAppraisalName((string) ($row['cycle_name'] ?? ''), (string) ($row['cycle_code'] ?? ''));
    $inventory['summary']['cycles_by_category'][$cat]++;
    $inventory['cycles'][] = array(
        'id' => (int) $row['id'],
        'cycle_code' => (string) $row['cycle_code'],
        'cycle_name' => (string) $row['cycle_name'],
        'status' => (string) $row['status'],
        'category' => $cat,
    );
}

foreach ($templates as $row) {
    $cat = classifyAppraisalName((string) ($row['template_name'] ?? ''), (string) ($row['template_code'] ?? ''));
    $inventory['summary']['templates_by_category'][$cat]++;
    $inventory['templates'][] = array(
        'id' => (int) $row['id'],
        'template_code' => (string) $row['template_code'],
        'template_name' => (string) $row['template_name'],
        'status' => (string) $row['status'],
        'category' => $cat,
    );
}

$outPath = $artifactDir . '/existing_data_inventory.json';
file_put_contents($outPath, json_encode($inventory, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "Existing data inventory (RUN_ID={$runId})\n";
echo str_repeat('-', 60) . "\n";
echo 'Cycles: ' . $inventory['summary']['cycles_total'] . "\n";
foreach ($inventory['summary']['cycles_by_category'] as $cat => $count) {
    echo "  Category {$cat}: {$count}\n";
}
echo 'Templates: ' . $inventory['summary']['templates_total'] . "\n";
foreach ($inventory['summary']['templates_by_category'] as $cat => $count) {
    echo "  Category {$cat}: {$count}\n";
}
echo "\nWritten: {$outPath}\n";
