<?php
/**
 * Pre-test snapshot. Records the exact row count and MAX(id) of every pm_ table
 * plus the storage tree, so cleanup can be verified against a real baseline
 * rather than an assumption.
 */
require __DIR__ . '/lib.php';

$stamp = date('YmdHis');
$prefix = 'PMS-TEST-PROJECT-E2E-' . $stamp;

$state = e2e_state_load();
if (!empty($state['prefix'])) {
    // Never silently start a second run on top of an unfinished one.
    fwrite(STDERR, "A previous run state already exists (prefix {$state['prefix']}).\n");
    fwrite(STDERR, "Run 03_cleanup.php first, or delete run_state.json deliberately.\n");
    exit(3);
}

echo "=== PMS Projects E2E - pre-test snapshot ===\n";
echo "Prefix: $prefix\n\n";

// --- table counts -----------------------------------------------------------
$tables = e2e_rows('pm', "SELECT table_name AS tname FROM information_schema.tables
                          WHERE table_schema='project_management_db' AND table_name LIKE 'pm\\_%'
                          ORDER BY table_name");
$counts = array();
foreach ($tables as $t) {
    $name = $t['tname'];
    $row = e2e_one('pm', "SELECT COUNT(*) c, COALESCE(MAX(id),0) m FROM `$name`");
    $counts[$name] = array('count' => (int) $row['c'], 'max_id' => (int) $row['m']);
}
printf("pm_ tables: %d   non-empty: %d\n", count($counts), count(array_filter($counts, fn($c) => $c['count'] > 0)));

// --- storage ----------------------------------------------------------------
$storageRoots = array();
foreach (array('files', 'writable/uploads', 'ProjectManagementAssets/uploads', 'writable/pms') as $rel) {
    $abs = realpath(__DIR__ . '/../../../' . $rel);
    if ($abs && is_dir($abs)) {
        $n = 0;
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($abs, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $n++;
            }
        }
        $storageRoots[$rel] = array('path' => $abs, 'files' => $n);
        printf("storage %-34s %d files\n", $rel, $n);
    }
}

// --- identity fixtures ------------------------------------------------------
echo "\n=== fixtures available ===\n";
$people = e2e_rows('pm', "SELECT id, display_name, erp_user_id, work_email, status
                          FROM pm_people WHERE brand_id=1 AND status='active' AND erp_user_id>0
                          ORDER BY id LIMIT 8");
foreach ($people as $p) {
    printf("  person id=%-4s erp_user=%-5s %-28s %s\n", $p['id'], $p['erp_user_id'], $p['display_name'], $p['work_email']);
}
$existingProjects = e2e_rows('pm', "SELECT id, project_code, title, status FROM pm_projects ORDER BY id");
echo "\n  existing projects (must survive untouched):\n";
foreach ($existingProjects as $p) {
    printf("    id=%-4s %-16s %-40s %s\n", $p['id'], $p['project_code'], $p['title'], $p['status']);
}

$state = array(
    'prefix'            => $prefix,
    'started_at'        => date('c'),
    'snapshot'          => $counts,
    'storage'           => $storageRoots,
    'baseline_projects' => array_column($existingProjects, 'id'),
    'people'            => $people,
    'created'           => array(),
    'sessions'          => array(),
);
e2e_state_save($state);

echo "\nSnapshot written to " . e2e_state_path() . "\n";
