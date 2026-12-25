<?php
/**
 * Completes the existing local Factor organization cutover for appraisal JSON scopes.
 * PHP 7.4 / MySQL 5.7 compatible. Only the verified Arctic Fox legacy IDs 1-4
 * from the pre-cutover hrms_branches backup are mapped. Never changes Factor data.
 *
 * Usage: php tests/hrms/apply_post_factor_branch_scope_followup.php hrms_org_clone --apply
 *        php tests/hrms/apply_post_factor_branch_scope_followup.php hrms_db --apply
 */

require dirname(__DIR__) . '/appraisals/e2e/bootstrap.php';

$schema = isset($argv[1]) ? (string) $argv[1] : '';
$apply = isset($argv[2]) && $argv[2] === '--apply';
if (!in_array($schema, array('hrms_org_clone', 'hrms_db'), true)) {
    fwrite(STDERR, "Only the existing local HRMS clone or local HRMS database is allowed.\n");
    exit(2);
}

$map = array(
    1 => 'BH26NDX76FG5',
    2 => 'BH2694RPE5FP',
    3 => 'BH26DLHS95Z5',
    4 => 'BH268666XV85',
);
$brand = 'BR26W3Z5V8AD';
$db = \Config\HRMS_Database::connect();
foreach ($map as $branch) {
    $statement = $db->prepare("SELECT id FROM factor_db2.branches WHERE id=? AND brand_id=? AND status='active' LIMIT 1");
    $statement->bind_param('ss', $branch, $brand);
    $statement->execute();
    $found = $statement->get_result()->fetch_assoc();
    $statement->close();
    if (empty($found['id'])) {
        fwrite(STDERR, "Verified Factor branch mapping is unavailable.\n");
        exit(2);
    }
}

$db->begin_transaction();
try {
    $table = '`' . $schema . '`.`hrms_appraisal_cycles`';
    $statement = $db->prepare("SELECT id,assignment_scope_json FROM {$table} WHERE brand_id=? ORDER BY id FOR UPDATE");
    $statement->bind_param('s', $brand);
    $statement->execute();
    $rows = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
    $updates = array();
    foreach ($rows as $row) {
        $scope = json_decode((string) ($row['assignment_scope_json'] ?? ''), true);
        if (!is_array($scope)) {
            throw new RuntimeException('Invalid appraisal scope JSON for cycle ' . (int) $row['id']);
        }
        $branches = $scope['branch_ids'] ?? array();
        if (!is_array($branches)) {
            throw new RuntimeException('Invalid appraisal branch scope for cycle ' . (int) $row['id']);
        }
        $canonical = array();
        foreach ($branches as $legacy) {
            if (is_string($legacy) && in_array($legacy, $map, true)) {
                $canonical[] = $legacy;
            } elseif ((is_int($legacy) || (is_string($legacy) && ctype_digit($legacy)))
                && isset($map[(int) $legacy])) {
                $canonical[] = $map[(int) $legacy];
            } else {
                throw new RuntimeException('Unknown appraisal branch ID for cycle ' . (int) $row['id']);
            }
        }
        if ($branches !== $canonical) {
            $scope['branch_ids'] = $canonical;
            $updates[] = array('id' => (int) $row['id'], 'old' => $branches,
                'new' => $canonical, 'json' => json_encode($scope));
        }
    }
    if ($apply) {
        foreach ($updates as $update) {
            $statement = $db->prepare("UPDATE {$table} SET assignment_scope_json=? WHERE id=? AND brand_id=?");
            $statement->bind_param('sis', $update['json'], $update['id'], $brand);
            if (!$statement->execute() || $statement->affected_rows !== 1) {
                throw new RuntimeException('Could not update cycle ' . $update['id']);
            }
            $statement->close();
        }
        $db->commit();
    } else {
        $db->rollback();
    }
    echo json_encode(array('schema' => $schema, 'mode' => $apply ? 'apply' : 'dry-run',
        'cycles_checked' => count($rows), 'cycles_changed' => count($updates),
        'changes' => array_map(function ($row) { return array('id' => $row['id'],
            'old' => $row['old'], 'new' => $row['new']); }, $updates))) . PHP_EOL;
} catch (Throwable $error) {
    $db->rollback();
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}
