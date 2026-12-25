<?php
/**
 * HR Cases scale / performance UAT.
 * Prefix: HRCASE-SCALE-20260807-
 * PHP 7.4 compatible. Timings measured with microtime — not invented.
 */
$root = require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

use Config\HRMS_Database;

$PREFIX = 'HRCASE-SCALE-20260807-';
$brandId = 1;
$hrms = HRMS_Database::connect();
$outDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR . 'hr-cases-scale';
if (!is_dir($outDir)) {
    mkdir($outDir, 0775, true);
}

$report = array(
    'prefix' => $PREFIX,
    'brand_id' => $brandId,
    'started_at' => date('c'),
    'php_version' => PHP_VERSION,
    'stage_a' => array(),
    'stage_b' => array(),
    'measurements' => array(),
    'explain' => array(),
    'indexes' => array(),
    'cleanup' => array(),
    'verdict' => '',
    'risks' => array(),
);

function scale_one(mysqli $db, string $sql, array $params = array()): array
{
    $stmt = $db->prepare($sql);
    if (!$stmt) {
        return array();
    }
    if ($params) {
        $types = '';
        foreach ($params as $value) {
            $types .= is_int($value) ? 'i' : 's';
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? ($res->fetch_assoc() ?: array()) : array();
    $stmt->close();
    return $row;
}

function scale_exec(mysqli $db, string $sql): bool
{
    return (bool) $db->query($sql);
}

function scale_explain(mysqli $db, string $sql): array
{
    $rows = array();
    $res = $db->query('EXPLAIN ' . $sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        $res->free();
    }
    return $rows;
}

function scale_ms(float $start, float $end): float
{
    return round(($end - $start) * 1000, 3);
}

function scale_cleanup(mysqli $db, string $prefix, int $brandId): array
{
    $like = $db->real_escape_string($prefix) . '%';
    $caseIds = array();
    $res = $db->query("SELECT id FROM hrms_hr_cases WHERE brand_id={$brandId} AND (title LIKE '{$like}' OR case_number LIKE '{$like}')");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $caseIds[] = (int) $row['id'];
        }
        $res->free();
    }
    $deletedCases = 0;
    $deletedEvents = 0;
    if ($caseIds) {
        $chunkSize = 200;
        $chunks = array_chunk($caseIds, $chunkSize);
        $childTables = array(
            'hrms_hr_case_notifications', 'hrms_hr_case_contact_attempts', 'hrms_hr_case_escalations',
            'hrms_hr_case_links', 'hrms_hr_case_approvals', 'hrms_hr_case_actions', 'hrms_hr_case_decisions',
            'hrms_hr_case_findings', 'hrms_hr_case_statements', 'hrms_hr_case_evidence',
            'hrms_hr_case_events', 'hrms_hr_case_participants',
        );
        foreach ($chunks as $chunk) {
            $ids = implode(',', array_map('intval', $chunk));
            foreach ($childTables as $table) {
                if ($table === 'hrms_hr_case_events') {
                    $before = scale_one($db, "SELECT COUNT(*) AS c FROM {$table} WHERE case_id IN ({$ids})");
                    $deletedEvents += (int) ($before['c'] ?? 0);
                }
                $db->query("DELETE FROM {$table} WHERE case_id IN ({$ids})");
            }
            $db->query("DELETE FROM hrms_hr_cases WHERE id IN ({$ids})");
            $deletedCases += count($chunk);
        }
    }
    $leftCases = (int) (scale_one($db, "SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE brand_id=? AND (title LIKE ? OR case_number LIKE ?)", array($brandId, $prefix . '%', $prefix . '%'))['c'] ?? 0);
    $leftEvents = (int) (scale_one(
        $db,
        "SELECT COUNT(*) AS c FROM hrms_hr_case_events e
         INNER JOIN hrms_hr_cases c ON c.id=e.case_id
         WHERE c.brand_id=? AND (c.title LIKE ? OR c.case_number LIKE ?)",
        array($brandId, $prefix . '%', $prefix . '%')
    )['c'] ?? 0);

    return array(
        'deleted_cases' => $deletedCases,
        'deleted_events_estimate' => $deletedEvents,
        'remaining_cases' => $leftCases,
        'remaining_events' => $leftEvents,
    );
}

echo "=== HR Cases Scale Test ({$PREFIX}) ===" . PHP_EOL;

// Ensure clean slate for this prefix
$pre = scale_cleanup($hrms, $PREFIX, $brandId);
$report['cleanup']['pre'] = $pre;

$statuses = array('submitted', 'triage', 'assigned', 'investigation', 'decision_pending', 'action_pending');
$severities = array('low', 'medium', 'high', 'critical');

function scale_insert_batch(mysqli $db, int $brandId, string $prefix, int $caseCount, int $eventsPerCaseTarget, array $statuses, array $severities): array
{
    $started = microtime(true);
    $insertedCases = 0;
    $insertedEvents = 0;
    $batchSize = 50;
    $now = date('Y-m-d H:i:s');
    $overdueCutoff = date('Y-m-d H:i:s', strtotime('-2 days'));
    $futureDue = date('Y-m-d H:i:s', strtotime('+5 days'));

    for ($offset = 0; $offset < $caseCount; $offset += $batchSize) {
        $n = min($batchSize, $caseCount - $offset);
        $values = array();
        for ($i = 0; $i < $n; $i++) {
            $seq = $offset + $i + 1;
            $caseNumber = $prefix . 'C' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
            $title = $prefix . 'Scale Case ' . $seq;
            $allegation = $prefix . ' synthetic allegation ' . $seq;
            $status = $statuses[$seq % count($statuses)];
            $severity = $severities[$seq % count($severities)];
            $due = ($seq % 5 === 0) ? $overdueCutoff : $futureDue;
            $values[] = sprintf(
                "(%d,'%s','other_hr_concern','%s','%s','%s','standard','%s','normal','%s',1,'%s','%s')",
                $brandId,
                $db->real_escape_string($caseNumber),
                $db->real_escape_string($title),
                $db->real_escape_string($allegation),
                $db->real_escape_string($status),
                $db->real_escape_string($severity),
                $db->real_escape_string($due),
                $db->real_escape_string($now),
                $db->real_escape_string($now)
            );
        }
        $sql = 'INSERT INTO hrms_hr_cases
            (brand_id, case_number, case_type_key, title, allegation, status, confidentiality, severity, priority, due_at, version_no, created_at, updated_at)
            VALUES ' . implode(',', $values);
        if (!$db->query($sql)) {
            throw new RuntimeException('Case batch insert failed: ' . $db->error);
        }
        $insertedCases += $n;
        $firstId = (int) $db->insert_id;
        // insert_id is first of multi-row insert on MySQL
        $ids = array();
        for ($i = 0; $i < $n; $i++) {
            $ids[] = $firstId + $i;
        }

        // Events: distribute toward 2000 total for stage A; for larger stages use eventsPerCaseTarget
        $eventsThisBatch = array();
        foreach ($ids as $idx => $caseId) {
            $globalSeq = $offset + $idx + 1;
            $evCount = $eventsPerCaseTarget;
            // For stage A (4 events avg) keep exact; allow 0 for padding cases when events already met externally
            for ($e = 0; $e < $evCount; $e++) {
                $eventsThisBatch[] = sprintf(
                    "(%d,%d,'scale.event','%s','synthetic',NULL,'system','internal','%s')",
                    $brandId,
                    (int) $caseId,
                    $db->real_escape_string($prefix . 'Event ' . $globalSeq . '-' . $e),
                    $db->real_escape_string($now)
                );
            }
        }
        if ($eventsThisBatch) {
            $evChunk = array_chunk($eventsThisBatch, 200);
            foreach ($evChunk as $chunk) {
                $esql = 'INSERT INTO hrms_hr_case_events
                    (brand_id, case_id, event_key, event_title, description, actor_user_id, actor_role, visibility, created_at)
                    VALUES ' . implode(',', $chunk);
                if (!$db->query($esql)) {
                    throw new RuntimeException('Event batch insert failed: ' . $db->error);
                }
                $insertedEvents += count($chunk);
            }
        }
    }

    $ended = microtime(true);
    return array(
        'cases' => $insertedCases,
        'events' => $insertedEvents,
        'insert_ms' => scale_ms($started, $ended),
        'insert_seconds' => round($ended - $started, 3),
    );
}

try {
    // Stage A: 500 cases + ~2000 events (4 events/case)
    echo "Stage A: inserting 500 cases + 2000 events..." . PHP_EOL;
    $stageA = scale_insert_batch($hrms, $brandId, $PREFIX, 500, 4, $statuses, $severities);
    $report['stage_a'] = $stageA;
    echo "Stage A done: cases={$stageA['cases']} events={$stageA['events']} insert_ms={$stageA['insert_ms']}" . PHP_EOL;

    // Attempt Stage B: +4500 cases (total 5000) if under ~60s insert budget for the batch
    $stageB = array('attempted' => true, 'cases' => 0, 'events' => 0, 'insert_ms' => 0, 'skipped_reason' => '');
    $budgetSeconds = 60.0;
    $remainingBudget = $budgetSeconds - (float) $stageA['insert_seconds'];
    if ($remainingBudget > 5) {
        echo "Stage B: attempting additional cases toward 5000 under remaining budget {$remainingBudget}s..." . PHP_EOL;
        $bStart = microtime(true);
        // Insert in smaller waves and stop if budget exceeded
        $additionalTarget = 4500;
        $wave = 500;
        $added = 0;
        $eventsAdded = 0;
        while ($added < $additionalTarget) {
            $elapsed = microtime(true) - $bStart;
            if ($elapsed > $remainingBudget) {
                $stageB['skipped_reason'] = 'budget_exhausted_mid_wave';
                break;
            }
            $thisWave = min($wave, $additionalTarget - $added);
            // Use unique case_number offset after 500
            $wavePrefix = $PREFIX; // numbers continue via C000501+
            // Hack: temporary offset by inserting with absolute sequence via custom loop
            $startedWave = microtime(true);
            $values = array();
            $now = date('Y-m-d H:i:s');
            $overdueCutoff = date('Y-m-d H:i:s', strtotime('-2 days'));
            $futureDue = date('Y-m-d H:i:s', strtotime('+5 days'));
            $baseSeq = 500 + $added;
            for ($i = 1; $i <= $thisWave; $i++) {
                $seq = $baseSeq + $i;
                $caseNumber = $PREFIX . 'C' . str_pad((string) $seq, 6, '0', STR_PAD_LEFT);
                $title = $PREFIX . 'Scale Case ' . $seq;
                $allegation = $PREFIX . ' synthetic allegation ' . $seq;
                $status = $statuses[$seq % count($statuses)];
                $severity = $severities[$seq % count($severities)];
                $due = ($seq % 5 === 0) ? $overdueCutoff : $futureDue;
                $values[] = sprintf(
                    "(%d,'%s','other_hr_concern','%s','%s','%s','standard','%s','normal','%s',1,'%s','%s')",
                    $brandId,
                    $hrms->real_escape_string($caseNumber),
                    $hrms->real_escape_string($title),
                    $hrms->real_escape_string($allegation),
                    $hrms->real_escape_string($status),
                    $hrms->real_escape_string($severity),
                    $hrms->real_escape_string($due),
                    $hrms->real_escape_string($now),
                    $hrms->real_escape_string($now)
                );
            }
            $sql = 'INSERT INTO hrms_hr_cases
                (brand_id, case_number, case_type_key, title, allegation, status, confidentiality, severity, priority, due_at, version_no, created_at, updated_at)
                VALUES ' . implode(',', $values);
            if (!$hrms->query($sql)) {
                throw new RuntimeException('Stage B insert failed: ' . $hrms->error);
            }
            $firstId = (int) $hrms->insert_id;
            // Minimal events (1 each) for stage B to keep volume manageable
            $evVals = array();
            for ($i = 0; $i < $thisWave; $i++) {
                $cid = $firstId + $i;
                $evVals[] = sprintf(
                    "(%d,%d,'scale.event','%s','synthetic',NULL,'system','internal','%s')",
                    $brandId,
                    $cid,
                    $hrms->real_escape_string($PREFIX . 'BEvent ' . ($baseSeq + $i + 1)),
                    $hrms->real_escape_string($now)
                );
            }
            foreach (array_chunk($evVals, 200) as $chunk) {
                $hrms->query(
                    'INSERT INTO hrms_hr_case_events
                    (brand_id, case_id, event_key, event_title, description, actor_user_id, actor_role, visibility, created_at)
                    VALUES ' . implode(',', $chunk)
                );
                $eventsAdded += count($chunk);
            }
            $added += $thisWave;
            echo "  Stage B wave +{$thisWave} (total additional {$added}) wave_ms=" . scale_ms($startedWave, microtime(true)) . PHP_EOL;
        }
        $bEnd = microtime(true);
        $stageB['cases'] = $added;
        $stageB['events'] = $eventsAdded;
        $stageB['insert_ms'] = scale_ms($bStart, $bEnd);
        $stageB['insert_seconds'] = round($bEnd - $bStart, 3);
        if ($added >= $additionalTarget) {
            $stageB['skipped_reason'] = '';
            $stageB['completed_5000'] = true;
        } else {
            $stageB['completed_5000'] = false;
        }
    } else {
        $stageB['attempted'] = false;
        $stageB['skipped_reason'] = 'stage_a_consumed_budget';
    }
    $report['stage_b'] = $stageB;

    $totalCases = (int) (scale_one($hrms, 'SELECT COUNT(*) AS c FROM hrms_hr_cases WHERE brand_id=? AND title LIKE ?', array($brandId, $PREFIX . '%'))['c'] ?? 0);
    $totalEvents = (int) (scale_one(
        $hrms,
        "SELECT COUNT(*) AS c FROM hrms_hr_case_events e
         INNER JOIN hrms_hr_cases c ON c.id=e.case_id AND c.brand_id=e.brand_id
         WHERE c.brand_id=? AND c.title LIKE ?",
        array($brandId, $PREFIX . '%')
    )['c'] ?? 0);
    $report['dataset'] = array('cases' => $totalCases, 'events' => $totalEvents);
    echo "Dataset: cases={$totalCases} events={$totalEvents}" . PHP_EOL;

    // Index inventory
    $idxRes = $hrms->query("SHOW INDEX FROM hrms_hr_cases");
    $indexes = array();
    if ($idxRes) {
        while ($row = $idxRes->fetch_assoc()) {
            $indexes[] = array(
                'key_name' => $row['Key_name'] ?? '',
                'column' => $row['Column_name'] ?? '',
                'seq' => (int) ($row['Seq_in_index'] ?? 0),
            );
        }
        $idxRes->free();
    }
    $report['indexes'] = $indexes;

    // Measurement 1: inbox first page (list)
    $inboxSql = "SELECT c.id, c.brand_id, c.case_number, c.case_type_key, c.title, c.summary,
                        c.status, c.confidentiality, c.severity, c.priority,
                        c.opened_at, c.due_at, c.updated_at
                 FROM hrms_hr_cases c
                 WHERE c.brand_id={$brandId}
                 ORDER BY c.updated_at DESC, c.id DESC
                 LIMIT 25 OFFSET 0";
    $t0 = microtime(true);
    $inboxRows = array();
    $res = $hrms->query($inboxSql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $inboxRows[] = $row;
        }
        $res->free();
    }
    $t1 = microtime(true);
    $inboxExplain = scale_explain($hrms, $inboxSql);
    $payloadEstimate = strlen(json_encode($inboxRows));
    $report['measurements']['inbox_first_page'] = array(
        'row_count' => count($inboxRows),
        'elapsed_ms' => scale_ms($t0, $t1),
        'payload_bytes_estimate' => $payloadEstimate,
        'payload_kb_estimate' => round($payloadEstimate / 1024, 3),
    );
    $report['explain']['inbox_first_page'] = $inboxExplain;
    echo "Inbox first page: " . $report['measurements']['inbox_first_page']['elapsed_ms'] . " ms, payload≈{$payloadEstimate} bytes" . PHP_EOL;

    // Measurement 2: search by case_number
    $sample = scale_one($hrms, 'SELECT case_number FROM hrms_hr_cases WHERE brand_id=? AND title LIKE ? ORDER BY id ASC LIMIT 1', array($brandId, $PREFIX . '%'));
    $sampleNumber = (string) ($sample['case_number'] ?? ($PREFIX . 'C000001'));
    $searchSql = "SELECT c.id, c.case_number, c.title, c.status, c.severity, c.updated_at
                  FROM hrms_hr_cases c
                  WHERE c.brand_id={$brandId}
                    AND (c.case_number LIKE '%" . $hrms->real_escape_string($sampleNumber) . "%'
                      OR c.title LIKE '%" . $hrms->real_escape_string($sampleNumber) . "%'
                      OR c.summary LIKE '%" . $hrms->real_escape_string($sampleNumber) . "%')
                  ORDER BY c.updated_at DESC, c.id DESC
                  LIMIT 25";
    $t2 = microtime(true);
    $searchCount = 0;
    $res = $hrms->query($searchSql);
    if ($res) {
        $searchCount = $res->num_rows;
        $res->free();
    }
    $t3 = microtime(true);
    // Also measure exact unique lookup
    $exactSql = "SELECT id, case_number, title, status FROM hrms_hr_cases WHERE brand_id={$brandId} AND case_number='" . $hrms->real_escape_string($sampleNumber) . "' LIMIT 1";
    $t2e = microtime(true);
    $hrms->query($exactSql);
    $t3e = microtime(true);
    $report['measurements']['search_case_number_like'] = array(
        'needle' => $sampleNumber,
        'row_count' => $searchCount,
        'elapsed_ms' => scale_ms($t2, $t3),
    );
    $report['measurements']['search_case_number_exact'] = array(
        'needle' => $sampleNumber,
        'elapsed_ms' => scale_ms($t2e, $t3e),
    );
    $report['explain']['search_case_number_like'] = scale_explain($hrms, $searchSql);
    $report['explain']['search_case_number_exact'] = scale_explain($hrms, $exactSql);
    echo "Search LIKE: " . $report['measurements']['search_case_number_like']['elapsed_ms'] . " ms; exact: " . $report['measurements']['search_case_number_exact']['elapsed_ms'] . " ms" . PHP_EOL;

    // Measurement 3: overdue filter
    $overdueSql = "SELECT c.id, c.case_number, c.title, c.status, c.severity, c.due_at
                   FROM hrms_hr_cases c
                   WHERE c.brand_id={$brandId}
                     AND c.status NOT IN ('closed','cancelled')
                     AND c.due_at IS NOT NULL AND c.due_at < NOW()
                   ORDER BY c.due_at ASC
                   LIMIT 25";
    $t4 = microtime(true);
    $overdueRows = 0;
    $res = $hrms->query($overdueSql);
    if ($res) {
        $overdueRows = $res->num_rows;
        $res->free();
    }
    $t5 = microtime(true);
    $report['measurements']['overdue_filter'] = array(
        'row_count' => $overdueRows,
        'elapsed_ms' => scale_ms($t4, $t5),
    );
    $report['explain']['overdue_filter'] = scale_explain($hrms, $overdueSql);
    echo "Overdue filter: " . $report['measurements']['overdue_filter']['elapsed_ms'] . " ms rows={$overdueRows}" . PHP_EOL;

    // Risks based on measured results
    $inboxMs = (float) $report['measurements']['inbox_first_page']['elapsed_ms'];
    $likeMs = (float) $report['measurements']['search_case_number_like']['elapsed_ms'];
    $overdueMs = (float) $report['measurements']['overdue_filter']['elapsed_ms'];
    $risks = array();
    if ($likeMs > 200) {
        $risks[] = array('level' => 'P1', 'item' => 'LIKE search on case_number/title/summary may not use unique index efficiently under volume.');
    } else {
        $risks[] = array('level' => 'P2', 'item' => 'LIKE search acceptable at current fixture volume; monitor under multi-tenant growth.');
    }
    if ($inboxMs > 100) {
        $risks[] = array('level' => 'P1', 'item' => 'Inbox first-page ORDER BY updated_at may need covering index refinement.');
    } else {
        $risks[] = array('level' => 'P3', 'item' => 'Inbox first page timing acceptable at measured dataset size.');
    }
    if ($overdueMs > 100) {
        $risks[] = array('level' => 'P1', 'item' => 'Overdue filter timing elevated; validate idx_hr_cases_inbox usage.');
    } else {
        $risks[] = array('level' => 'P3', 'item' => 'Overdue filter timing acceptable at measured dataset size.');
    }
    $risks[] = array('level' => 'P0', 'item' => 'Do not ship without cleanup of scale fixtures after any local load test.');
    $risks[] = array('level' => 'P2', 'item' => 'List payloads include allegation for authorized full-scope callers — keep page size capped.');
    $report['risks'] = $risks;

    if ($totalCases >= 5000 && $inboxMs < 100 && $overdueMs < 100) {
        $verdict = 'ENTERPRISE-READY AT SCALE (local synthetic)';
    } elseif ($totalCases >= 500 && $inboxMs < 250) {
        $verdict = 'ENTERPRISE-STRUCTURED WITH SCALE LIMITATIONS';
    } else {
        $verdict = 'ENTERPRISE-STRUCTURED WITH SCALE LIMITATIONS';
    }
    $report['verdict'] = $verdict;

    echo PHP_EOL . '--- Cleanup scale fixtures ---' . PHP_EOL;
    $post = scale_cleanup($hrms, $PREFIX, $brandId);
    $report['cleanup']['post'] = $post;
    echo "Cleanup remaining cases={$post['remaining_cases']} events={$post['remaining_events']}" . PHP_EOL;

    if ((int) $post['remaining_cases'] !== 0 || (int) $post['remaining_events'] !== 0) {
        $report['cleanup_ok'] = false;
        echo 'FAIL  CLEANUP_ZERO' . PHP_EOL;
        $exitCode = 1;
    } else {
        $report['cleanup_ok'] = true;
        echo 'PASS  CLEANUP_ZERO' . PHP_EOL;
        $exitCode = 0;
    }
} catch (Throwable $e) {
    $report['fatal'] = $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine();
    echo 'FATAL ' . $report['fatal'] . PHP_EOL;
    try {
        $report['cleanup']['post'] = scale_cleanup($hrms, $PREFIX, $brandId);
    } catch (Throwable $ignore) {
    }
    $exitCode = 1;
}

$report['finished_at'] = date('c');
$json = json_encode($report, JSON_PRETTY_PRINT);
file_put_contents($outDir . DIRECTORY_SEPARATOR . 'latest.json', $json);
file_put_contents($outDir . DIRECTORY_SEPARATOR . 'scale-' . date('Ymd-His') . '.json', $json);
echo PHP_EOL . 'Wrote ' . $outDir . DIRECTORY_SEPARATOR . 'latest.json' . PHP_EOL;
echo 'VERDICT: ' . ($report['verdict'] ?? 'UNKNOWN') . PHP_EOL;
exit($exitCode ?? 1);
