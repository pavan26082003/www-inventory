<?php
/**
 * Exit workflow end-to-end probe.
 * Run: php writable/tests/talent_exit_workflow_probe.php
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$pass = 0;
$fail = 0;
$brandId = 1;
$actorUserId = 1;
$exitId = 0;
$employeeId = 0;
$templateCount = 0;
$checklistItemCount = 0;

function step(string $name, callable $fn, bool $stopOnFail = true): void
{
    global $pass, $fail;
    try {
        $detail = $fn();
        $pass++;
        $suffix = ($detail !== null && $detail !== '') ? ' — ' . $detail : '';
        echo "[PASS] {$name}{$suffix}\n";
    } catch (Throwable $e) {
        $fail++;
        echo "[FAIL] {$name} — " . $e->getMessage() . "\n";
        if ($stopOnFail) {
            throw $e;
        }
    }
}

function assertStatus(array $row, string $expected, string $context): void
{
    $actual = (string) ($row['status'] ?? '');
    if ($actual !== $expected) {
        throw new RuntimeException("{$context}: expected status '{$expected}', got '{$actual}'");
    }
}

echo "Talent exit workflow probe (brand {$brandId})\n";
echo str_repeat('=', 56) . "\n";

try {
    $talent = new App\Models\HRMS\HRMSTalentModel();
    $db = Config\HRMS_Database::connect();

    step('Verify exit checklist template rows (hrms_exit_checklist_requirements)', function () use ($db, $brandId, &$templateCount) {
        $res = $db->query(
            "SELECT COUNT(*) AS c FROM hrms_exit_checklist_requirements WHERE brand_id = " . (int) $brandId . " AND is_active = 1"
        );
        if (!$res) {
            throw new RuntimeException('Query failed: ' . $db->error);
        }
        $row = $res->fetch_assoc();
        $templateCount = (int) ($row['c'] ?? 0);
        if ($templateCount <= 0) {
            throw new RuntimeException('No active exit checklist requirement templates for brand ' . $brandId);
        }
        return $templateCount . ' active template row(s)';
    });

    step('Find active employee without open exit record', function () use ($db, $brandId, &$employeeId) {
        $sql = "SELECT u.id, u.display_name, u.work_email, u.status
                FROM hrms_users u
                WHERE u.brand_id = " . (int) $brandId . "
                  AND u.status = 'active'
                  AND u.user_type IN ('employee','contractor')
                  AND NOT EXISTS (
                    SELECT 1 FROM hrms_exit_records e
                    WHERE e.brand_id = u.brand_id
                      AND e.user_id = u.id
                      AND e.status NOT IN ('completed','rejected','cancelled')
                  )
                ORDER BY u.id ASC
                LIMIT 1";
        $res = $db->query($sql);
        if (!$res) {
            throw new RuntimeException('Employee lookup failed: ' . $db->error);
        }
        $emp = $res->fetch_assoc();
        if (empty($emp['id'])) {
            throw new RuntimeException('No suitable active employee found.');
        }
        $employeeId = (int) $emp['id'];
        $label = trim((string) ($emp['display_name'] ?? $emp['work_email'] ?? ('user #' . $employeeId)));
        return "employee #{$employeeId} ({$label})";
    });

    $lastWorkingDate = date('Y-m-d', strtotime('+30 days'));

    step('Create exit record', function () use ($talent, $brandId, $actorUserId, &$exitId, $employeeId, $lastWorkingDate) {
        $record = $talent->createExitRecord($brandId, $actorUserId, array(
            'user_id' => $employeeId,
            'exit_type' => 'resignation',
            'reason' => 'Workflow probe — automated test',
            'requested_last_working_date' => $lastWorkingDate,
            'rehire_eligibility' => 'review_required',
        ));
        $exitId = (int) ($record['id'] ?? 0);
        if ($exitId <= 0) {
            throw new RuntimeException('Exit record id missing after create.');
        }
        assertStatus($record, 'submitted', 'createExitRecord');
        return 'exit #' . $exitId;
    });

    step('Verify checklist instance items created on exit create', function () use ($talent, $brandId, $exitId, $templateCount, &$checklistItemCount) {
        $items = $talent->getExitChecklist($brandId, $exitId);
        $checklistItemCount = count($items);
        if ($checklistItemCount <= 0) {
            throw new RuntimeException('No checklist items created for exit #' . $exitId);
        }
        if ($templateCount > 0 && $checklistItemCount < min($templateCount, 1)) {
            throw new RuntimeException('Expected at least one checklist item from templates.');
        }
        return $checklistItemCount . ' item(s) for exit #' . $exitId;
    });

    step('Approve exit record', function () use ($talent, $brandId, $actorUserId, $exitId, $lastWorkingDate) {
        $record = $talent->approveExitRecord($brandId, $exitId, $actorUserId, array(
            'approved_last_working_date' => $lastWorkingDate,
            'notice_start_date' => date('Y-m-d'),
        ));
        assertStatus($record, 'notice_period', 'approveExitRecord');
        return 'status notice_period';
    });

    step('Start exit clearance', function () use ($talent, $brandId, $actorUserId, $exitId) {
        $record = $talent->startExitClearance($brandId, $exitId, $actorUserId, array());
        assertStatus($record, 'clearance_pending', 'startExitClearance');
        return 'status clearance_pending';
    });

    step('Mark all checklist items complete', function () use ($talent, $brandId, $actorUserId, $exitId) {
        $items = $talent->getExitChecklist($brandId, $exitId);
        if (count($items) === 0) {
            throw new RuntimeException('No checklist items to complete.');
        }
        $done = 0;
        foreach ($items as $item) {
            $itemId = (int) ($item['id'] ?? 0);
            if ($itemId <= 0) {
                continue;
            }
            $status = (string) ($item['status'] ?? 'pending');
            if ($status === 'completed' || $status === 'waived') {
                $done++;
                continue;
            }
            $talent->updateExitChecklistItem($brandId, $itemId, $actorUserId, array(
                'status' => 'completed',
                'notes' => 'Probe auto-complete',
            ));
            $done++;
        }
        $after = $talent->getExitChecklist($brandId, $exitId);
        foreach ($after as $item) {
            $st = (string) ($item['status'] ?? '');
            if ($st !== 'completed' && $st !== 'waived') {
                throw new RuntimeException('Item #' . ($item['id'] ?? '?') . ' still ' . $st);
            }
        }
        return $done . ' item(s) completed';
    });

    step('Send exit to settlement (final_settlement_pending)', function () use ($talent, $brandId, $actorUserId, $exitId) {
        $record = $talent->markExitSettlementPending($brandId, $exitId, $actorUserId, array());
        assertStatus($record, 'final_settlement_pending', 'markExitSettlementPending');
        return 'status final_settlement_pending';
    });

    step('Complete exit record', function () use ($talent, $brandId, $actorUserId, $exitId, $lastWorkingDate, $employeeId) {
        $record = $talent->completeExitRecord($brandId, $exitId, $actorUserId, array(
            'approved_last_working_date' => $lastWorkingDate,
            'rehire_eligibility' => 'eligible',
        ));
        assertStatus($record, 'completed', 'completeExitRecord');
        $fresh = $talent->getExitById($brandId, $exitId);
        if ((string) ($fresh['status'] ?? '') !== 'completed') {
            throw new RuntimeException('getExitById does not show completed.');
        }
        return 'exit #' . $exitId . ' completed; employee #' . $employeeId . ' marked resigned/exited';
    });
} catch (Throwable $e) {
    if ($exitId > 0) {
        echo "[INFO] Partial run — exit record #{$exitId} may remain in DB.\n";
    }
    echo "\nAborted after failure.\n";
}

echo str_repeat('-', 56) . "\n";
echo "Templates (brand {$brandId}): {$templateCount} active requirement row(s)\n";
if ($exitId > 0) {
    echo "Last exit id: {$exitId}, employee id: {$employeeId}, checklist items: {$checklistItemCount}\n";
}
echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);

