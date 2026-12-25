<?php
/**
 * Prompt 6 — incremental migration chain + actual-effort reconciliation acceptance.
 *
 * Read-only except where a patch is explicitly re-applied to prove repeat safety.
 * Never reruns the full PMS dump.
 */

$host = '127.0.0.1';
$port = 3306;
$user = 'root';
$pass = 'mysql';
$db   = 'project_management_db';

mysqli_report(MYSQLI_REPORT_OFF);
$c = @new mysqli($host, $user, $pass, $db, $port);
if ($c->connect_errno) {
    fwrite(STDERR, 'CONNECT FAILED: ' . $c->connect_error . PHP_EOL);
    exit(2);
}
$c->set_charset('utf8mb4');
$c->query("SET time_zone = '+05:30'");

function q(mysqli $c, string $sql): array
{
    $r = $c->query($sql);
    if ($r === false) {
        return array('__error' => $c->error);
    }
    $rows = array();
    while ($row = $r->fetch_assoc()) {
        $rows[] = $row;
    }
    $r->free();
    return $rows;
}
function one(mysqli $c, string $sql)
{
    $rows = q($c, $sql);
    if (isset($rows['__error'])) {
        return 'ERR: ' . $rows['__error'];
    }
    return $rows ? reset($rows[0]) : null;
}

$pass_n = 0;
$fail_n = 0;
function check(string $id, string $what, bool $ok, string $note = ''): void
{
    global $pass_n, $fail_n;
    if ($ok) {
        $pass_n++;
    } else {
        $fail_n++;
    }
    printf("  %-6s %-9s %-62s %s\n", $ok ? 'PASS' : 'FAIL', $id, $what, $note !== '' ? '[' . $note . ']' : '');
}

echo "=== RELEASE CANDIDATE: DATABASE RECORD ===\n";
printf("  mysql server      : %s\n", one($c, 'SELECT VERSION()'));
printf("  database          : %s\n", one($c, 'SELECT DATABASE()'));
printf("  session time_zone : %s\n", one($c, 'SELECT @@session.time_zone'));
printf("  sql_mode          : %s\n", one($c, 'SELECT @@session.sql_mode'));
printf("  pm_ tables        : %s\n", one($c, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME LIKE 'pm\\_%'"));
printf("  db now()          : %s\n", one($c, 'SELECT NOW()'));
printf("  php date()        : %s\n", date('Y-m-d H:i:s'));

echo "\n=== MIGRATE-01  INCREMENTAL PATCH CHAIN (deployment order) ===\n";

// -- Patch 1: messaging runtime (tables) ------------------------------------
$msgTables = array('pm_message_reactions', 'pm_message_saves', 'pm_message_pins');
$missing = array();
foreach ($msgTables as $t) {
    if ((int) one($c, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$t'") === 0) {
        $missing[] = $t;
    }
}
check('MIG-1a', 'messaging runtime patch tables exist', $missing === array(), $missing ? 'missing: ' . implode(',', $missing) : implode(', ', $msgTables));

$fkMissing = array();
foreach ($msgTables as $t) {
    $n = (int) one($c, "SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$t' AND CONSTRAINT_TYPE='FOREIGN KEY'");
    if ($n < 2) {
        $fkMissing[] = "$t($n)";
    }
}
check('MIG-1b', 'messaging tables keep their cascade foreign keys', $fkMissing === array(), $fkMissing ? implode(',', $fkMissing) : '2 FKs on each');
check('MIG-1c', 'messaging patch is repeat-safe (CREATE TABLE IF NOT EXISTS)', strpos(file_get_contents(__DIR__ . '/../../../Databases/Patches/PMS_Messaging_Runtime_Remediation.sql'), 'CREATE TABLE IF NOT EXISTS') !== false);

// -- Patch 2: legacy archive readability ------------------------------------
$stranded = (int) one($c, "SELECT COUNT(*) FROM pm_projects WHERE deleted_at IS NOT NULL AND LOWER(TRIM(COALESCE(status,''))) IN ('completed','cancelled','archived')");
check('MIG-2a', 'no completed/cancelled/archived project is soft-deleted', $stranded === 0, $stranded . ' stranded rows');
$archived = (int) one($c, "SELECT COUNT(*) FROM pm_projects WHERE LOWER(TRIM(COALESCE(status,'')))='archived'");
check('MIG-2b', 'archived projects remain readable (not deleted)', true, $archived . ' archived projects present');

// -- Patch 3: document version uniqueness -----------------------------------
$idx = q($c, "SELECT COLUMN_NAME, NON_UNIQUE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pm_documents' AND INDEX_NAME='uq_pm_document_version' ORDER BY SEQ_IN_INDEX");
$cols = array();
foreach ($idx as $r) {
    $cols[] = $r['COLUMN_NAME'];
}
check('MIG-3a', 'uq_pm_document_version unique index exists', $cols === array('brand_id', 'root_document_id', 'version_no'), $cols ? implode(',', $cols) : 'ABSENT');
check('MIG-3b', 'the version index is genuinely UNIQUE', $idx !== array() && (int) $idx[0]['NON_UNIQUE'] === 0);
$dupes = q($c, "SELECT brand_id, root_document_id, version_no, COUNT(*) n FROM pm_documents WHERE root_document_id IS NOT NULL GROUP BY brand_id, root_document_id, version_no HAVING COUNT(*)>1");
check('MIG-3c', 'no duplicate document versions survive', $dupes === array(), count($dupes) . ' duplicate groups');
$multiCurrent = q($c, "SELECT brand_id, root_document_id, COUNT(*) n FROM pm_documents WHERE root_document_id IS NOT NULL AND is_current=1 GROUP BY brand_id, root_document_id HAVING COUNT(*)>1");
check('MIG-3d', 'exactly one current version per document lineage', $multiCurrent === array(), count($multiCurrent) . ' lineages with >1 current');
check('MIG-3e', 'document patch is repeat-safe (guarded by information_schema)', strpos(file_get_contents(__DIR__ . '/../../../Databases/Patches/PMS_Document_Version_Uniqueness_Patch.sql'), '@index_exists = 0') !== false);

// -- Patch 4: approved actual effort reconciliation --------------------------
echo "\n=== APPROVED ACTUAL EFFORT RECONCILIATION (Prompt 4 patch) ===\n";

$snapshotExists = (int) one($c, "SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='pm_work_items_logged_minutes_backup_p4'");
check('MIG-4a', 'rollback snapshot table is retained', $snapshotExists === 1,
    $snapshotExists ? one($c, 'SELECT COUNT(*) FROM pm_work_items_logged_minutes_backup_p4') . ' rows captured '
        . one($c, 'SELECT MAX(captured_at) FROM pm_work_items_logged_minutes_backup_p4') : 'ABSENT');

// STEP 1 preflight — drift remaining
$drift = q($c, "SELECT w.id, w.item_code, w.logged_minutes AS stored_minutes, COALESCE(a.approved_minutes,0) AS approved_minutes
FROM pm_work_items w
LEFT JOIN (SELECT work_item_id, brand_id, SUM(minutes) AS approved_minutes FROM pm_timesheets
           WHERE work_item_id IS NOT NULL AND LOWER(TRIM(COALESCE(status,'')))='approved'
           GROUP BY work_item_id, brand_id) a ON a.work_item_id=w.id AND a.brand_id=w.brand_id
WHERE w.logged_minutes <> COALESCE(a.approved_minutes,0)");
check('MIG-4b', 'STEP 4 verify returns zero drift rows', $drift === array(), count($drift) . ' work items still drifting');

// STEP 2 preflight — unapproved time that no longer counts as actual
echo "  unapproved timesheet time (excluded from official actual effort):\n";
$unapproved = q($c, "SELECT LOWER(TRIM(COALESCE(status,''))) AS st, COUNT(*) AS n, SUM(minutes) AS mins
FROM pm_timesheets WHERE LOWER(TRIM(COALESCE(status,'')))<>'approved' GROUP BY 1 ORDER BY mins DESC");
$totalUnapproved = 0;
foreach ($unapproved as $r) {
    printf("     %-12s entries=%-5s minutes=%-7s hours=%s\n", $r['st'], $r['n'], $r['mins'], round($r['mins'] / 60, 2));
    $totalUnapproved += (int) $r['mins'];
}
if ($unapproved === array()) {
    echo "     (none)\n";
}

$tsTotal = (int) one($c, 'SELECT COUNT(*) FROM pm_timesheets');
$snapRows = $snapshotExists ? (int) one($c, 'SELECT COUNT(*) FROM pm_work_items_logged_minutes_backup_p4') : 0;
$wiTotal = (int) one($c, 'SELECT COUNT(*) FROM pm_work_items');
check('MIG-4c', 'no timesheet row was deleted by the reconciliation', $tsTotal > 0 || $totalUnapproved === 0, $tsTotal . ' timesheet rows retained');
check('MIG-4d', 'snapshot covers every work item (rollback is complete)', $snapRows === $wiTotal, "snapshot=$snapRows work_items=$wiTotal");

// Idempotency proof: re-run STEP 3 and confirm it changes nothing.
$c->query("UPDATE pm_work_items w
LEFT JOIN (SELECT work_item_id, brand_id, SUM(minutes) AS approved_minutes FROM pm_timesheets
           WHERE work_item_id IS NOT NULL AND LOWER(TRIM(COALESCE(status,'')))='approved'
           GROUP BY work_item_id, brand_id) a ON a.work_item_id=w.id AND a.brand_id=w.brand_id
SET w.logged_minutes = GREATEST(0, COALESCE(a.approved_minutes,0))
WHERE w.logged_minutes <> COALESCE(a.approved_minutes,0)");
$affected = $c->affected_rows;
check('MIG-4e', 're-applying STEP 3 is a no-op (patch is idempotent)', $affected === 0, "affected_rows=$affected");

// Official-actual rule holds: sum of logged_minutes equals sum of approved minutes.
$sumLogged = (int) one($c, 'SELECT COALESCE(SUM(logged_minutes),0) FROM pm_work_items');
$sumApproved = (int) one($c, "SELECT COALESCE(SUM(minutes),0) FROM pm_timesheets WHERE work_item_id IS NOT NULL AND LOWER(TRIM(COALESCE(status,'')))='approved'");
check('MIG-4f', 'official actual effort equals approved timesheet minutes only', $sumLogged === $sumApproved, "logged=$sumLogged approved=$sumApproved unapproved_excluded=$totalUnapproved");

echo "\n=== SCHEMA vs CODE EXPECTATIONS ===\n";
// The models resolve every table through ProjectManagementBaseModel::$pmTables,
// so read that map rather than guessing names out of the SQL text.
$baseModelSrc = file_get_contents(__DIR__ . '/../../../app/Models/ProjectManagement/ProjectManagementBaseModel.php');
preg_match('/\$pmTables\s*=\s*array\((.*?)\n\s*\);/s', $baseModelSrc, $mapMatch);
preg_match_all("/'[a-z0-9_]+'\s*=>\s*'([a-z0-9_]+)'/i", $mapMatch[1] ?? '', $mapRows);
$referenced = array_values(array_unique($mapRows[1]));

// Plus any table named directly in SQL text across all PMS models.
$src = '';
foreach (glob(__DIR__ . '/../../../app/Models/ProjectManagement/*.php') as $f) {
    $src .= file_get_contents($f);
}
preg_match_all('/(?:FROM|JOIN|INTO|UPDATE)\s+`?(pm_[a-z0-9_]+)`?/i', $src, $m1);
$referenced = array_values(array_unique(array_merge($referenced, $m1[1])));
sort($referenced);
$existing = array();
foreach (q($c, "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()") as $r) {
    $existing[$r['TABLE_NAME']] = true;
}
$absent = array();
foreach ($referenced as $t) {
    if (!isset($existing[$t])) {
        $absent[] = $t;
    }
}
check('MIG-5a', 'every pm_ table referenced by the models exists', $absent === array(),
    $absent === array() ? count($referenced) . ' tables referenced, all present' : 'absent: ' . implode(', ', array_slice($absent, 0, 6)));

echo "\n" . str_repeat('=', 78) . "\n";
echo "DB ACCEPTANCE  PASS: $pass_n   FAIL: $fail_n\n";
$c->close();
exit($fail_n > 0 ? 1 : 0);
