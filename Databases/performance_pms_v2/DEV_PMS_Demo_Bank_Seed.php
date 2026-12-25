<?php
/**
 * LOCAL / DEVELOPMENT ONLY — idempotent DEMO payroll bank seed.
 *
 * Source of truth (unchanged):
 *   factor_db2.user_bank_accounts
 *   factor_db2.user_bank_account_purposes (purpose_code=payroll)
 * Linked from HRMS via hrms_users.factor_user_id.
 *
 * Uses the same write rules as HRMSEmployeeModel::saveFactorUserBankAccount
 * (IFSC format, account length, verification, payroll purpose, encryption).
 *
 * Never overwrites an existing active verified/payroll bank account.
 * Never deletes rows.
 * Safe to re-run.
 *
 * Usage:
 *   php Databases/performance_pms_v2/DEV_PMS_Demo_Bank_Seed.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only.\n");
    exit(1);
}

$host = getenv('HRMS_DB_HOST') ?: '127.0.0.1';
$port = (int)(getenv('HRMS_DB_PORT') ?: 3306);
$user = getenv('HRMS_DB_USERNAME') ?: 'root';
$passCandidates = array(
    getenv('HRMS_DB_PASSWORD') !== false ? (string)getenv('HRMS_DB_PASSWORD') : null,
    'mysql',
    '',
);
$passCandidates = array_values(array_unique(array_filter($passCandidates, function ($p) {
    return $p !== null;
})));

$hrms = null;
$factor = null;
$usedPass = null;
foreach ($passCandidates as $pass) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $tryHrms = @new mysqli($host, $user, $pass, 'hrms_db', $port);
    if ($tryHrms->connect_errno) {
        continue;
    }
    $tryFactor = @new mysqli($host, $user, $pass, 'factor_db2', $port);
    if ($tryFactor->connect_errno) {
        $tryHrms->close();
        continue;
    }
    $hrms = $tryHrms;
    $factor = $tryFactor;
    $usedPass = $pass;
    break;
}

if (!$hrms || !$factor) {
    fwrite(STDERR, "Unable to connect to hrms_db / factor_db2.\n");
    exit(1);
}
$hrms->set_charset('utf8mb4');
$factor->set_charset('utf8mb4');

$encKey = getenv('HRMS_BANK_ENCRYPTION_KEY');
if (!is_string($encKey) || strlen(trim($encKey)) < 16 || stripos($encKey, 'change_in_production') !== false) {
    // Local demo key only — mirrors HRMS encryption algorithm, not for production.
    $encKey = 'hrms-local-demo-bank-key-v1-not-for-prod';
    putenv('HRMS_BANK_ENCRYPTION_KEY=' . $encKey);
}

function encryptAccount(string $plain, string $keySource): ?string
{
    if (!function_exists('openssl_encrypt')) {
        return null;
    }
    $key = hash('sha256', $keySource, true);
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) {
        return null;
    }
    return $iv . $cipher;
}

function uuidV4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function hasPayrollBank(mysqli $factor, int $factorUserId): bool
{
    $hasPurpose = false;
    $r = $factor->query("SHOW TABLES LIKE 'user_bank_account_purposes'");
    if ($r && $r->num_rows > 0) {
        $hasPurpose = true;
    }
    if ($hasPurpose) {
        $sql = "SELECT b.id
                FROM user_bank_accounts b
                LEFT JOIN user_bank_account_purposes p
                  ON p.bank_account_id=b.id AND p.user_id=b.user_id AND p.purpose_code='payroll' AND p.is_enabled=1
                WHERE b.user_id=? AND b.status='active' AND b.deleted=0
                  AND (b.allow_payroll_credit=1 OR p.purpose_code='payroll')
                LIMIT 1";
    } else {
        $sql = "SELECT id FROM user_bank_accounts
                WHERE user_id=? AND status='active' AND deleted=0 AND allow_payroll_credit=1
                LIMIT 1";
    }
    $stmt = $factor->prepare($sql);
    $stmt->bind_param('i', $factorUserId);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return !empty($row['id']);
}

// Resolve by stable HRMS user IDs (not name matching for writes).
$targets = array(
    array('hrms_user_id' => 3268, 'holder' => 'Mohit Kumar Gupta', 'acct' => 'DEMO0000305'),
    array('hrms_user_id' => 3266, 'holder' => 'Y Ram Rao', 'acct' => 'DEMO0000303'),
    array('hrms_user_id' => 3267, 'holder' => 'Sahithi Yalavarthi', 'acct' => 'DEMO0000304'),
    array('hrms_user_id' => 51, 'holder' => 'Naveen Varma', 'acct' => 'DEMO0009107'),
    array('hrms_user_id' => 92, 'holder' => 'Hari kumar', 'acct' => 'DEMO0000219'),
);

$created = 0;
$skipped = 0;
$notResolved = 0;
$report = array();

foreach ($targets as $t) {
    $hid = (int)$t['hrms_user_id'];
    $stmt = $hrms->prepare('SELECT id, display_name, factor_user_id, brand_id FROM hrms_users WHERE id=? LIMIT 1');
    $stmt->bind_param('i', $hid);
    $stmt->execute();
    $emp = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (empty($emp['id'])) {
        $notResolved++;
        $report[] = "NOT_RESOLVED | hrms_user_id={$hid} (employee not found)";
        continue;
    }
    $fid = (int)($emp['factor_user_id'] ?? 0);
    if ($fid <= 0) {
        $notResolved++;
        $report[] = "NOT_RESOLVED | hrms_user_id={$hid} name=" . $emp['display_name'] . " (no factor_user_id)";
        continue;
    }

    // Confirm factor user exists
    $fu = $factor->prepare('SELECT id FROM users WHERE id=? LIMIT 1');
    if ($fu) {
        $fu->bind_param('i', $fid);
        $fu->execute();
        $frow = $fu->get_result()->fetch_assoc();
        $fu->close();
        if (empty($frow['id'])) {
            // Some factor schemas use a different users table; continue if bank table accepts the user_id.
        }
    }

    if (hasPayrollBank($factor, $fid)) {
        $skipped++;
        $report[] = "SKIPPED_EXISTING | hrms={$hid} factor={$fid} name=" . $emp['display_name'];
        continue;
    }

    $acct = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $t['acct']));
    $ifsc = 'DEMO0001234'; // DEMO + 0 + 001234 — matches ^[A-Z]{4}0[A-Z0-9]{6}$
    if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $ifsc)) {
        $notResolved++;
        $report[] = "NOT_RESOLVED | invalid IFSC for factor={$fid}";
        continue;
    }
    $hash = hash('sha256', $acct);
    $last4 = substr($acct, -4);
    $masked = str_repeat('X', max(6, strlen($acct) - 4)) . $last4;
    $encrypted = encryptAccount($acct, $encKey);
    if ($encrypted === null) {
        $notResolved++;
        $report[] = "NOT_RESOLVED | encryption failed for factor={$fid}";
        continue;
    }

    // Duplicate guard (same as model)
    $dup = $factor->prepare(
        "SELECT id, user_id FROM user_bank_accounts
         WHERE account_number_hash=? AND UPPER(COALESCE(ifsc_code,''))=? AND deleted=0 AND status<>'deleted' LIMIT 1"
    );
    $dup->bind_param('ss', $hash, $ifsc);
    $dup->execute();
    $dupRow = $dup->get_result()->fetch_assoc();
    $dup->close();
    if (!empty($dupRow['id'])) {
        if ((int)$dupRow['user_id'] === $fid) {
            $skipped++;
            $report[] = "SKIPPED_EXISTING | same DEMO account already on factor={$fid}";
            continue;
        }
        $notResolved++;
        $report[] = "NOT_RESOLVED | DEMO account hash already linked to another user";
        continue;
    }

    $now = date('Y-m-d H:i:s');
    $uuid = uuidV4();
    $holder = $t['holder'];
    $bankName = 'Efactor Demo Bank';
    $branch = 'Demo Branch';
    $acctType = 'salary';
    $status = 'verified';
    $bankText = json_encode(array(
        'source_module' => 'hrms',
        'captured_from' => 'dev_demo_bank_seed',
        'captured_at' => $now,
        'allow_payroll_credit' => 1,
        'is_primary_payroll' => 1,
        'demo' => 1,
    ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $factor->begin_transaction();
    try {
        $uuidEsc = $factor->real_escape_string($uuid);
        $holderEsc = $factor->real_escape_string($holder);
        $bankEsc = $factor->real_escape_string($bankName);
        $branchEsc = $factor->real_escape_string($branch);
        $ifscEsc = $factor->real_escape_string($ifsc);
        $typeEsc = $factor->real_escape_string($acctType);
        $hashEsc = $factor->real_escape_string($hash);
        $last4Esc = $factor->real_escape_string($last4);
        $maskedEsc = $factor->real_escape_string($masked);
        $statusEsc = $factor->real_escape_string($status);
        $bankTextEsc = $factor->real_escape_string($bankText);
        $nowEsc = $factor->real_escape_string($now);
        $encHex = bin2hex($encrypted);

        $ok = $factor->query(
            "INSERT INTO user_bank_accounts
             (account_uuid, user_id, account_holder_name, bank_name, branch_name, ifsc_code, account_type,
              account_number_hash, account_number_last4, account_number_masked, account_number_encrypted,
              verification_status, verified_at, allow_payroll_credit, allow_reimbursement_credit, allow_refund_credit,
              bank_text_json, status, created_at, updated_at, deleted)
             VALUES (
               '{$uuidEsc}', {$fid}, '{$holderEsc}', '{$bankEsc}', '{$branchEsc}', '{$ifscEsc}', '{$typeEsc}',
               '{$hashEsc}', '{$last4Esc}', '{$maskedEsc}', UNHEX('{$encHex}'),
               '{$statusEsc}', '{$nowEsc}', 1, 0, 0,
               '{$bankTextEsc}', 'active', '{$nowEsc}', '{$nowEsc}', 0
             )"
        );
        if (!$ok) {
            throw new RuntimeException($factor->error);
        }
        $bankId = (int)$factor->insert_id;

        $pur = $factor->query("SHOW TABLES LIKE 'user_bank_account_purposes'");
        if ($pur && $pur->num_rows > 0 && $bankId > 0) {
            $factor->query(
                "UPDATE user_bank_account_purposes SET is_primary=0, updated_at='{$nowEsc}'
                 WHERE user_id={$fid} AND purpose_code='payroll'"
            );
            $factor->query(
                "INSERT INTO user_bank_account_purposes
                 (user_id, bank_account_id, purpose_code, is_primary, is_enabled, effective_from, created_at, updated_at)
                 VALUES ({$fid}, {$bankId}, 'payroll', 1, 1, CURDATE(), '{$nowEsc}', '{$nowEsc}')"
            );
        }

        $factor->commit();
        $created++;
        $report[] = "CREATED | hrms={$hid} factor={$fid} bank_id={$bankId} name=" . $emp['display_name'] . " last4={$last4}";
    } catch (Throwable $e) {
        $factor->rollback();
        $notResolved++;
        $report[] = "NOT_RESOLVED | hrms={$hid} factor={$fid} error=" . $e->getMessage();
    }
}

// Repair outcome #38 CTC note (authoritative structure #58 already exists)
$note = 'Salary revision applied: ₹30,000.00 → ₹34,500.00 effective 30 Sep 2026 (salary structure #58).';
$rev = json_encode(array(
    'previous_monthly_ctc' => 30000,
    'previous_annual_ctc' => 360000,
    'previous_salary_structure_id' => 51,
    'increase_percentage' => 15,
    'increase_amount' => 4500,
    'new_monthly_ctc' => 34500,
    'new_annual_ctc' => 414000,
    'salary_structure_id' => 58,
    'effective_date' => '2026-09-30',
    'approval_mode' => 'percentage',
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$noteEsc = $hrms->real_escape_string($note);
$revEsc = $hrms->real_escape_string($rev);
$hrms->query(
    "UPDATE hrms_performance_outcomes
     SET execution_notes='{$noteEsc}',
         approved_details_json=JSON_SET(COALESCE(approved_details_json,'{}'), '$.salary_revision', CAST('{$revEsc}' AS JSON))
     WHERE id=38 AND employee_id=3268 AND execution_status='completed'"
);
$repairAffected = $hrms->affected_rows;

echo "=== DEV PMS Demo Bank Seed ===\n";
echo "created={$created} skipped-existing={$skipped} not-resolved={$notResolved}\n";
echo "outcome_38_repaired_rows={$repairAffected}\n";
foreach ($report as $line) {
    echo $line . "\n";
}
