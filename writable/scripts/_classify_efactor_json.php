<?php
/**
 * READ-ONLY classifier over efactor-revalidation JSON. Prints markdown-ready rows.
 */
$files = glob('c:/Program Files/Ampps/www/writable/employee-master-reconciliation/efactor-revalidation-*.json');
rsort($files);
$path = $files[0];
$data = json_decode(file_get_contents($path), true);
echo "SOURCE={$path}\n";
echo 'factor_ok=' . ($data['connections']['factor_ok'] ? '1' : '0') . ' erp_ok=' . ($data['connections']['erp_ok'] ? '1' : '0') . "\n\n";

function demoEvidence(array $h): array
{
    $blob = strtolower(implode(' ', array(
        (string) ($h['display_name'] ?? ''),
        (string) ($h['employee_code'] ?? ''),
        (string) ($h['work_email'] ?? ''),
        (string) ($h['personal_email'] ?? ''),
        (string) ($h['external_email'] ?? ''),
        (string) ($h['first_name'] ?? ''),
        (string) ($h['last_name'] ?? ''),
    )));
    $hits = array();
    $patterns = array(
        '@efactor-payroll-demo.local' => 'efactor-payroll-demo.local',
        '@talentdemo.test' => 'talentdemo.test',
        'tm-demo-' => 'TM-DEMO-* code',
        'tmdemo-' => 'TMDEMO-* code',
        'fv-' => 'FV-* code',
        'cleaned' => 'CLEANED marker',
        'foundval' => 'FoundVal name',
        'test emp' => 'Test EMP name',
        '@demo.hrms' => 'demo.hrms email',
        '@demo.com' => 'demo.com email',
        '@e2e.local' => 'e2e.local',
        'e2e' => 'E2E token',
        'fixture' => 'fixture',
        'seed' => 'seed',
    );
    foreach ($patterns as $p => $label) {
        if (strpos($blob, $p) !== false) {
            $hits[] = $label;
        }
    }
    // name-only demo tokens as whole words
    if (preg_match('/\b(demo|test|fixture|seed)\b/', $blob)) {
        $hits[] = 'demo/test word in identity blob';
    }
    return array_values(array_unique($hits));
}

function normEmail($e)
{
    return strtolower(trim((string) $e));
}

function phonesMatch($a, $b)
{
    $da = preg_replace('/\D+/', '', (string) $a) ?: '';
    $db = preg_replace('/\D+/', '', (string) $b) ?: '';
    if ($da === '' || $db === '') {
        return null;
    }
    if ($da === $db) {
        return true;
    }
    if (strlen($da) >= 10 && strlen($db) >= 10) {
        return substr($da, -10) === substr($db, -10);
    }
    return false;
}

$classCounts = array();
foreach ($data['rows'] as $row) {
    $h = $row['hrms'];
    $f = $row['factor'] ?? array();
    $e = $row['erp'] ?? array();
    $id = (int) $h['id'];
    $userType = (string) $h['user_type'];
    $status = strtolower((string) $h['status']);
    $stage = strtolower((string) $h['employment_stage']);
    $fid = (int) ($h['factor_user_id'] ?? 0);
    $erpId = (int) ($h['external_user_id'] ?? 0);
    $verifiedAt = (string) ($h['factor_verified_at'] ?? '');
    $sync = strtolower((string) ($h['main_user_sync_status'] ?? ''));
    $demo = demoEvidence($h);
    // also check factor email
    if (!empty($f['email'])) {
        $fe = strtolower($f['email']);
        if (strpos($fe, 'efactor-payroll-demo.local') !== false) {
            $demo[] = 'factor email demo domain';
        }
        if (strpos($fe, 'talentdemo.test') !== false) {
            $demo[] = 'factor email talentdemo';
        }
        if (strpos($fe, 'demo') !== false) {
            $demo[] = 'factor email contains demo';
        }
    }
    $demo = array_values(array_unique($demo));

    $factorName = trim(((string) ($f['first_name'] ?? '')) . ' ' . ((string) ($f['last_name'] ?? '')));
    $factorStatus = (string) ($f['status'] ?? '');
    $factorDeleted = isset($f['deleted']) ? (int) $f['deleted'] : null;
    $factorDisable = isset($f['disable_login']) ? (int) $f['disable_login'] : null;
    $factorClient = isset($f['client_id']) ? (string) $f['client_id'] : '';
    $loginEnabled = ($factorDisable === 0 && $factorDeleted === 0 && strtolower($factorStatus) === 'active') ? 'yes' : (($fid > 0 && !empty($f)) ? 'no' : 'n/a');

    $matchNotes = array();
    $matchResult = 'incomplete';

    if ($userType !== 'employee') {
        $class = 'Non-Employee Account';
        $eligible = 'No';
        $reason = 'user_type=' . $userType;
        $owner = 'Yes — Company Head / admin handling';
    } elseif (in_array($status, array('resigned', 'terminated'), true) || in_array($stage, array('exited', 'resigned'), true)) {
        $class = 'Inactive/Exited';
        $eligible = 'No';
        $reason = 'status=' . $status . ' stage=' . $stage;
        $owner = 'No';
    } elseif ($status === 'inactive') {
        $class = 'Inactive/Exited';
        $eligible = 'No';
        $reason = 'inactive employment status';
        $owner = 'No';
    } elseif (!empty($row['factor_blocked']) || !empty($row['erp_blocked'])) {
        $class = 'Revalidation Blocked';
        $eligible = 'No';
        $reason = trim(($row['factor_block_reason'] ?? '') . ' ' . ($row['erp_block_reason'] ?? ''));
        $owner = 'Yes';
    } elseif ($fid <= 0 || $verifiedAt === '' || $verifiedAt === '0000-00-00 00:00:00') {
        $class = 'HRMS Employee without Complete eFactor Verification';
        $eligible = 'No';
        $reason = 'missing factor_user_id and/or factor_verified_at';
        $owner = 'Yes if believed genuine';
    } elseif (empty($f)) {
        $class = 'Revalidation Blocked';
        $eligible = 'No';
        $reason = $row['factor_block_reason'] ?: 'factor_user_id not found in factor_db2.users';
        $owner = 'Yes';
    } elseif (!empty($row['duplicate_factor_hrms_ids']) || !empty($row['duplicate_erp_hrms_ids'])) {
        $class = 'Identity Mismatch or Duplicate';
        $eligible = 'No';
        $reason = 'duplicate factor/erp mapping on HRMS ids ' . implode(',', array_merge($row['duplicate_factor_hrms_ids'], $row['duplicate_erp_hrms_ids']));
        $owner = 'Yes';
        $matchResult = 'conflict_duplicate_mapping';
    } else {
        // Compare identities
        $hrmsEmails = array_filter(array(normEmail($h['work_email'] ?? ''), normEmail($h['external_email'] ?? ''), normEmail($h['personal_email'] ?? '')));
        $fEmail = normEmail($f['email'] ?? '');
        $eEmail = normEmail($e['email'] ?? ($e['external_email'] ?? ''));
        $emailOk = ($fEmail !== '' && (in_array($fEmail, $hrmsEmails, true) || ($eEmail !== '' && $fEmail === $eEmail)));
        if ($fEmail !== '' && !empty($hrmsEmails) && !in_array($fEmail, $hrmsEmails, true)) {
            $matchNotes[] = 'email_mismatch_hrms_vs_factor';
        }
        if ($erpId > 0 && $fid > 0 && $erpId !== $fid) {
            // In this ERP, ids are often aligned with factor ids; note when not
            $matchNotes[] = 'erp_id_ne_factor_id(' . $erpId . '!=' . $fid . ')';
        }
        if ($erpId > 0 && !empty($e)) {
            $erpExt = (int) ($e['external_user_id'] ?? 0);
            if ($erpExt > 0 && $erpExt !== $fid) {
                $matchNotes[] = 'erp.external_user_id_ne_factor_id';
            }
        } elseif ($erpId > 0 && empty($e)) {
            $matchNotes[] = 'erp_user_missing';
        }
        $pm = phonesMatch($h['mobile'] ?? '', $f['phone'] ?? '');
        if ($pm === false) {
            $matchNotes[] = 'phone_mismatch';
        } elseif ($pm === null) {
            $matchNotes[] = 'phone_incomplete';
        }

        $usable = (strtolower($factorStatus) === 'active' && (int) $factorDeleted === 0 && (int) $factorDisable === 0);
        if (!$usable) {
            $matchNotes[] = 'factor_not_usable';
        }
        if ($sync !== 'synced') {
            $matchNotes[] = 'main_user_sync_status=' . ($sync !== '' ? $sync : 'empty');
        }
        if ($erpId <= 0) {
            $matchNotes[] = 'missing_external_user_id';
        }

        // client_id tenancy — cannot prove Artic Fox without mapping table; flag unknown
        if ($factorClient === '' || $factorClient === '0') {
            $matchNotes[] = 'factor_client_id_empty_or_zero';
        } else {
            $matchNotes[] = 'factor_client_id=' . $factorClient . ' (tenant mapping not proven in this audit)';
        }

        if (!empty($demo)) {
            $class = 'Verified Technical Account but Demo/Test';
            $eligible = 'No';
            $reason = 'Technical factor/ERP chain present but demo/test evidence: ' . implode('; ', $demo);
            $owner = 'Only if owner explicitly proves genuine Arctic Fox employment';
            $matchResult = empty($matchNotes) ? 'technical_ok_demo_flagged' : ('technical_with_notes:' . implode(',', $matchNotes));
        } elseif (!$usable || $sync !== 'synced' || $erpId <= 0 || empty($e) || in_array('email_mismatch_hrms_vs_factor', $matchNotes, true) || in_array('phone_mismatch', $matchNotes, true) || in_array('erp_user_missing', $matchNotes, true)) {
            if (in_array('email_mismatch_hrms_vs_factor', $matchNotes, true) || in_array('phone_mismatch', $matchNotes, true) || in_array('erp.external_user_id_ne_factor_id', $matchNotes, true)) {
                $class = 'Identity Mismatch or Duplicate';
            } else {
                $class = 'HRMS Employee without Complete eFactor Verification';
            }
            $eligible = 'No';
            $reason = implode('; ', $matchNotes);
            $owner = 'Yes';
            $matchResult = 'fail:' . implode(',', $matchNotes);
        } else {
            // Technically complete chain, but genuineness still needs owner confirmation
            // Because factor verification does not prove employment legitimacy.
            $class = 'Owner Review Required';
            $eligible = 'Conditional — pending owner confirmation of genuine Arctic Fox employment';
            $reason = 'Technical HRMS–ERP–eFactor chain OK; eFactor verify does not prove genuine employment. client_id tenancy not mapped to brand.';
            $owner = 'Yes — required before Eligible Verified Employee';
            $matchResult = 'technical_chain_ok:' . implode(',', $matchNotes);
            // Do NOT auto-promote to Eligible Verified Employee without owner proof of genuineness
        }
    }

    // Special: if class is Owner Review Required and no demo and chain ok — still not Eligible until owner
    // Eligible Verified Employee only if owner already proven — we never auto-set that here without employment proof.
    // Per rules: "enough evidence for the owner to confirm" — we leave as Owner Review Required when technical OK.

    $classCounts[$class] = ($classCounts[$class] ?? 0) + 1;

    echo implode("\t", array(
        $id,
        (string) ($h['employee_code'] ?? ''),
        (string) ($h['display_name'] ?? ''),
        $userType,
        $status . '/' . $stage,
        $fid,
        $verifiedAt !== '' ? $verifiedAt : '-',
        $sync !== '' ? $sync : '-',
        $erpId,
        $factorName !== '' ? $factorName : '-',
        $factorStatus !== '' ? $factorStatus : '-',
        $loginEnabled,
        $demo ? implode('|', $demo) : '-',
        $matchResult,
        $class,
        $eligible,
        $reason,
        $owner,
    )) . "\n";
}

echo "\n=== CLASS COUNTS ===\n";
print_r($classCounts);

echo "\n=== BRAND ADMINS ===\n";
foreach ($data['brand_admins'] as $a) {
    print_r($a);
}
