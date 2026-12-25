<?php
/**
 * MSG-WORKER-01 / MSG-WORKER-02 — live worker acceptance.
 *
 * Creates a controlled scheduled-message fixture, races two workers against it,
 * and removes everything it created. Nothing pre-existing is modified.
 */

$base = dirname(dirname(dirname(__DIR__)));

mysqli_report(MYSQLI_REPORT_OFF);
$c = @new mysqli('127.0.0.1', 'root', 'mysql', 'project_management_db', 3306);
if ($c->connect_errno) {
    exit('CONNECT FAILED: ' . $c->connect_error . PHP_EOL);
}
$c->set_charset('utf8mb4');
$c->query("SET time_zone = '+05:30'");

$pass = 0;
$fail = 0;
function check(string $id, string $what, bool $ok, string $note = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    printf("  %-6s %-14s %-52s %s\n", $ok ? 'PASS' : 'FAIL', $id, $what, $note !== '' ? '[' . $note . ']' : '');
}
function scalar(mysqli $c, string $sql)
{
    $r = $c->query($sql);
    if (!$r) { return null; }
    $row = $r->fetch_row();
    return $row ? $row[0] : null;
}

$THREAD = 6;      // direct thread, members 177 + 184
$SENDER = 177;
$BRAND  = 1;
$MARKER = 'P6-WORKER-RACE-' . bin2hex(random_bytes(4));

echo "=== MSG-WORKER-01  two workers, one due scheduled message ===\n";

$before = (int) scalar($c, "SELECT COUNT(*) FROM pm_messages WHERE thread_id=$THREAD");

// Fixture: due one minute ago so it is unambiguously claimable.
$dueUtc = gmdate('Y-m-d H:i:s', time() - 60);
$now = date('Y-m-d H:i:s');
$stmt = $c->prepare(
    "INSERT INTO pm_scheduled_messages
     (brand_id, thread_id, sender_user_id, branch_id, parent_message_id, body,
      scheduled_for_utc, timezone_name, status, attempt_count, created_at, updated_at)
     VALUES (?, ?, ?, 0, NULL, ?, ?, 'UTC', 'pending', 0, ?, ?)"
);
$stmt->bind_param('iiissss', $BRAND, $THREAD, $SENDER, $MARKER, $dueUtc, $now, $now);
if (!$stmt->execute()) {
    exit('fixture insert failed: ' . $stmt->error . PHP_EOL);
}
$schedId = (int) $c->insert_id;
$stmt->close();
echo "  fixture scheduled_message id=$schedId due_utc=$dueUtc\n";

// Race: launch both workers as close to simultaneously as the OS allows.
$cmd = 'php "' . $base . '\\spark" pms:messages-dispatch-due --limit=50';
$descriptors = array(1 => array('pipe', 'w'), 2 => array('pipe', 'w'));
$procs = array();
$pipes = array();
for ($i = 0; $i < 2; $i++) {
    $p = proc_open($cmd, $descriptors, $pipe, $base);
    if (is_resource($p)) {
        $procs[$i] = $p;
        $pipes[$i] = $pipe;
    }
}
$out = array();
foreach ($procs as $i => $p) {
    $out[$i] = stream_get_contents($pipes[$i][1]);
    fclose($pipes[$i][1]);
    fclose($pipes[$i][2]);
    $out[$i] .= '  exit=' . proc_close($p);
}
foreach ($out as $i => $o) {
    echo '  worker ' . ($i + 1) . ': ' . trim(preg_replace('/\s+/', ' ', $o)) . "\n";
}

// Exactly one delivery.
$delivered = (int) scalar($c, "SELECT COUNT(*) FROM pm_messages WHERE thread_id=$THREAD AND body='" . $c->real_escape_string($MARKER) . "'");
check('MSG-WORKER-01a', 'exactly one message delivered', $delivered === 1, "delivered=$delivered");

$row = $c->query("SELECT status, sent_message_id, attempt_count FROM pm_scheduled_messages WHERE id=$schedId")->fetch_assoc();
check('MSG-WORKER-01b', 'schedule ends in a single terminal sent state', ($row['status'] ?? '') === 'sent' && (int) $row['sent_message_id'] > 0,
    'status=' . $row['status'] . ' sent_message_id=' . $row['sent_message_id'] . ' attempts=' . $row['attempt_count']);

$after = (int) scalar($c, "SELECT COUNT(*) FROM pm_messages WHERE thread_id=$THREAD");
check('MSG-WORKER-01c', 'thread gained exactly one message', $after - $before === 1, "before=$before after=$after");

// Re-running must not resend (idempotent worker).
exec('php "' . $base . '\\spark" pms:messages-dispatch-due --limit=50 2>&1', $rerun, $rc);
$deliveredAfterRerun = (int) scalar($c, "SELECT COUNT(*) FROM pm_messages WHERE thread_id=$THREAD AND body='" . $c->real_escape_string($MARKER) . "'");
check('MSG-WORKER-01d', 'a later run does not redeliver', $deliveredAfterRerun === 1, "delivered=$deliveredAfterRerun rerun_exit=$rc");

echo "\n=== MSG-WORKER-02  access revoked before due time ===\n";

// Fixture 2: sender who holds no PMS access at all.
$ghost = 99999999;
$dueUtc2 = gmdate('Y-m-d H:i:s', time() - 60);
$MARKER2 = 'P6-WORKER-DENY-' . bin2hex(random_bytes(4));
$stmt = $c->prepare(
    "INSERT INTO pm_scheduled_messages
     (brand_id, thread_id, sender_user_id, branch_id, parent_message_id, body,
      scheduled_for_utc, timezone_name, status, attempt_count, created_at, updated_at)
     VALUES (?, ?, ?, 0, NULL, ?, ?, 'UTC', 'pending', 0, ?, ?)"
);
$stmt->bind_param('iiissss', $BRAND, $THREAD, $ghost, $MARKER2, $dueUtc2, $now, $now);
$stmt->execute();
$denyId = (int) $c->insert_id;
$stmt->close();

exec('php "' . $base . '\\spark" pms:messages-dispatch-due --limit=50 2>&1', $o2, $rc2);
echo '  worker exit=' . $rc2 . ' :: ' . trim(implode(' ', $o2)) . "\n";

$denyDelivered = (int) scalar($c, "SELECT COUNT(*) FROM pm_messages WHERE body='" . $c->real_escape_string($MARKER2) . "'");
check('MSG-WORKER-02a', 'delivery denied for a sender without PMS access', $denyDelivered === 0, "delivered=$denyDelivered");

$denyRow = $c->query("SELECT status, last_error FROM pm_scheduled_messages WHERE id=$denyId")->fetch_assoc();
check('MSG-WORKER-02b', 'the denial is recorded, not silently skipped', ($denyRow['status'] ?? '') === 'failed' && trim((string) $denyRow['last_error']) !== '',
    'status=' . $denyRow['status'] . ' err=' . substr((string) $denyRow['last_error'], 0, 46));

check('MSG-WORKER-02c', 'a failed dispatch makes the run non-zero for cron', $rc2 !== 0, "exit=$rc2");

// ---------------------------------------------------------------------------
echo "\n=== CLEANUP (remove only what this test created) ===\n";
$msgIds = array();
$r = $c->query("SELECT id FROM pm_messages WHERE body IN ('" . $c->real_escape_string($MARKER) . "','" . $c->real_escape_string($MARKER2) . "')");
while ($x = $r->fetch_row()) { $msgIds[] = (int) $x[0]; }

$c->query("DELETE FROM pm_scheduled_messages WHERE id IN ($schedId, $denyId)");
$schedGone = (int) scalar($c, "SELECT COUNT(*) FROM pm_scheduled_messages WHERE id IN ($schedId, $denyId)");
if ($msgIds) {
    $in = implode(',', $msgIds);
    $c->query("DELETE FROM pm_message_mentions WHERE message_id IN ($in)");
    $c->query("DELETE FROM pm_message_attachments WHERE message_id IN ($in)");
    $c->query("DELETE FROM pm_message_reminders WHERE message_id IN ($in)");
    $c->query("DELETE FROM pm_notifications WHERE reference_id IN ($in) AND reference_type LIKE '%message%'");
    $c->query("DELETE FROM pm_messages WHERE id IN ($in)");
}
$msgGone = (int) scalar($c, "SELECT COUNT(*) FROM pm_messages WHERE body IN ('" . $c->real_escape_string($MARKER) . "','" . $c->real_escape_string($MARKER2) . "')");

// Repair thread pointers so the fixture leaves no trace in the UI.
$last = $c->query("SELECT id, LEFT(body,120) b, created_at FROM pm_messages WHERE thread_id=$THREAD ORDER BY id DESC LIMIT 1")->fetch_assoc();
if ($last) {
    $st = $c->prepare('UPDATE pm_message_threads SET last_message_id=?, last_message_preview=?, last_message_at=? WHERE id=?');
    $st->bind_param('issi', $last['id'], $last['b'], $last['created_at'], $THREAD);
    $st->execute();
    $st->close();
}
$final = (int) scalar($c, "SELECT COUNT(*) FROM pm_messages WHERE thread_id=$THREAD");
check('CLEANUP', 'fixtures removed, thread restored to original size', $schedGone === 0 && $msgGone === 0 && $final === $before,
    "sched_left=$schedGone msgs_left=$msgGone thread_count=$final (was $before)");

echo "\n" . str_repeat('=', 78) . "\n";
echo "WORKER ACCEPTANCE  PASS: $pass   FAIL: $fail\n";
$c->close();
exit($fail > 0 ? 1 : 0);
