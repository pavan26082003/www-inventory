<?php
/**
 * Factor Invitation API
 *
 * Actions: health|send|bulk|resend|update-contact|status|accept-link
 * Auth: X-API-Key
 * PHP 7.4.33 compatible.
 */
require __DIR__ . '/_bootstrap.php';
date_default_timezone_set('Asia/Kolkata');

$config = factor_api_config();
$input = factor_api_input();
$action = strtolower(trim((string) ($input['action'] ?? 'send')));

if ($action === 'health') {
    factor_api_success(array('api' => 'factor_invitations', 'time' => date('c')), 'Factor Invitations API is reachable.');
}

factor_api_require_key($config);
$db = factor_api_db($config);
factor_api_ensure_invitations_table($db);

if ($action === 'send' || $action === 'resend') {
    $email = strtolower(trim((string) ($input['email'] ?? $input['work_email'] ?? '')));
    $name = trim((string) ($input['name'] ?? $input['display_name'] ?? $input['full_name'] ?? ''));
    $phone = trim((string) ($input['phone'] ?? $input['mobile'] ?? ''));
    $brandId = strtoupper(trim((string) ($input['brand_id'] ?? $input['brand_code'] ?? '')));
    $branchId = trim((string) ($input['branch_id'] ?? $input['branch_code'] ?? ''));
    $moduleKey = strtolower(trim((string) ($input['module_key'] ?? $input['module'] ?? 'finance')));
    $companyId = (int) ($input['company_id'] ?? 0);
    $employeeRef = trim((string) ($input['employee_reference'] ?? $input['finance_user_id'] ?? ''));
    $input = factor_api_grid_first_payload($db, $input);
    $invitedBy = (int) ($input['invited_by_user_id'] ?? $input['actor_user_id'] ?? 0);

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        factor_api_error('A valid invitation email is required.', 422);
    }

    $existingUser = factor_api_user_row($db, 0, $email);
    if (!empty($existingUser['id'])) {
        $user = factor_api_normalize_user($existingUser);
        factor_api_success(array(
            'invitation_status' => 'already_registered',
            'already_registered' => true,
            'can_invite' => false,
            'user' => $user,
            'factor_user_id' => (int) $user['id'],
            'apk_url' => 'https://efactor.tech/scanme/IoEautoApp.apk',
        ), 'Account already registered in eFactor. Link the verified user instead of inviting.');
    }

    $token = bin2hex(random_bytes(24));
    $now = date('Y-m-d H:i:s');
    $expires = date('Y-m-d H:i:s', time() + 7 * 86400);

    if ($action === 'resend') {
        $stmt = $db->prepare("UPDATE factor_module_invitations SET invitation_token = ?, invitation_status = 'pending', name = ?, phone = ?, brand_id = ?, branch_id = ?, module_key = ?, company_id = ?, employee_reference = ?, invited_by_user_id = ?, expires_at = ?, updated_at = ?, resent_at = ? WHERE email = ? AND invitation_status IN ('pending','sent','expired') ORDER BY id DESC LIMIT 1");
        // MySQL does not allow ORDER BY/LIMIT in multi-table UPDATE with prepare easily; do select then update.
        $find = $db->prepare("SELECT id FROM factor_module_invitations WHERE email = ? AND invitation_status IN ('pending','sent','expired') ORDER BY id DESC LIMIT 1");
        $inviteId = 0;
        if ($find) {
            $find->bind_param('s', $email);
            $find->execute();
            $fres = $find->get_result();
            $frow = $fres ? $fres->fetch_assoc() : array();
            $find->close();
            $inviteId = (int) ($frow['id'] ?? 0);
        }
        if ($inviteId > 0) {
            $upd = $db->prepare("UPDATE factor_module_invitations SET invitation_token = ?, invitation_status = 'pending', name = ?, phone = ?, brand_id = ?, branch_id = ?, module_key = ?, company_id = ?, employee_reference = ?, invited_by_user_id = ?, expires_at = ?, updated_at = ?, resent_at = ? WHERE id = ?");
            if ($upd) {
                $upd->bind_param('ssssssisisssi', $token, $name, $phone, $brandId, $branchId, $moduleKey, $companyId, $employeeRef, $invitedBy, $expires, $now, $now, $inviteId);
                $upd->execute();
                $upd->close();
            }
        } else {
            $action = 'send';
        }
    }

    if ($action === 'send') {
        $ins = $db->prepare("INSERT INTO factor_module_invitations (email, name, phone, brand_id, branch_id, module_key, company_id, employee_reference, invitation_token, invitation_status, invited_by_user_id, expires_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)");
        if (!$ins) {
            factor_api_error('Unable to create invitation.', 500, array('error' => $db->error));
        }
        $ins->bind_param('ssssssississs', $email, $name, $phone, $brandId, $branchId, $moduleKey, $companyId, $employeeRef, $token, $invitedBy, $expires, $now, $now);
        if (!$ins->execute()) {
            $err = $ins->error;
            $ins->close();
            factor_api_error('Unable to create invitation: ' . $err, 500);
        }
        $inviteId = (int) $ins->insert_id;
        $ins->close();
    }

    factor_api_success(array(
        'invitation_id' => isset($inviteId) ? (int) $inviteId : 0,
        'invitation_status' => 'pending',
        'invitation_token' => $token,
        'email' => $email,
        'name' => $name,
        'phone' => $phone,
        'brand_id' => $brandId,
        'branch_id' => $branchId,
        'module_key' => $moduleKey,
        'company_id' => $companyId,
        'employee_reference' => $employeeRef,
        'expires_at' => $expires,
        'already_registered' => false,
        'can_invite' => true,
        'apk_url' => 'https://efactor.tech/scanme/IoEautoApp.apk',
        'smtp_skipped' => !empty($input['skip_smtp']),
    ), $action === 'resend' ? 'Invitation resent.' : 'Invitation created.');
}

if ($action === 'bulk') {
    $employees = isset($input['employees']) && is_array($input['employees']) ? $input['employees'] : array();
    $results = array();
    foreach ($employees as $employee) {
        if (!is_array($employee)) {
            continue;
        }
        $payload = array_merge($input, $employee, array('action' => 'send'));
        // Inline send for each without re-auth
        $email = strtolower(trim((string) ($payload['email'] ?? $payload['work_email'] ?? '')));
        if ($email === '') {
            $results[] = array('success' => false, 'email' => '', 'message' => 'Email required.');
            continue;
        }
        $existingUser = factor_api_user_row($db, 0, $email);
        if (!empty($existingUser['id'])) {
            $results[] = array(
                'success' => true,
                'email' => $email,
                'invitation_status' => 'already_registered',
                'factor_user_id' => (int) $existingUser['id'],
                'already_registered' => true,
            );
            continue;
        }
        $name = trim((string) ($payload['name'] ?? $payload['display_name'] ?? ''));
        $phone = trim((string) ($payload['phone'] ?? ''));
        $brandId = strtoupper(trim((string) ($payload['brand_id'] ?? $input['brand_id'] ?? '')));
        $branchId = trim((string) ($payload['branch_id'] ?? $input['branch_id'] ?? ''));
        $moduleKey = strtolower(trim((string) ($payload['module_key'] ?? $input['module_key'] ?? 'finance')));
        $companyId = (int) ($payload['company_id'] ?? $input['company_id'] ?? 0);
        $employeeRef = trim((string) ($payload['employee_reference'] ?? ''));
        $invitePayload = factor_api_grid_first_payload($db, array_merge($input, $payload));
        $invitedBy = (int) ($invitePayload['invited_by_user_id'] ?? $invitePayload['actor_user_id'] ?? 0);
        $token = bin2hex(random_bytes(24));
        $now = date('Y-m-d H:i:s');
        $expires = date('Y-m-d H:i:s', time() + 7 * 86400);
        $ins = $db->prepare("INSERT INTO factor_module_invitations (email, name, phone, brand_id, branch_id, module_key, company_id, employee_reference, invitation_token, invitation_status, invited_by_user_id, expires_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?)");
        if ($ins) {
            $ins->bind_param('ssssssississs', $email, $name, $phone, $brandId, $branchId, $moduleKey, $companyId, $employeeRef, $token, $invitedBy, $expires, $now, $now);
            $ok = $ins->execute();
            $id = (int) $ins->insert_id;
            $ins->close();
            $results[] = array(
                'success' => $ok,
                'email' => $email,
                'invitation_id' => $id,
                'invitation_status' => $ok ? 'pending' : 'failed',
                'invitation_token' => $ok ? $token : '',
            );
        } else {
            $results[] = array('success' => false, 'email' => $email, 'message' => $db->error);
        }
    }
    factor_api_success(array('results' => $results, 'count' => count($results)), 'Bulk invitations processed.');
}

if ($action === 'update-contact') {
    $inviteId = (int) ($input['invitation_id'] ?? 0);
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $phone = trim((string) ($input['phone'] ?? ''));
    $name = trim((string) ($input['name'] ?? ''));
    if ($inviteId <= 0 && $email === '') {
        factor_api_error('invitation_id or email is required.', 400);
    }
    if ($inviteId > 0) {
        $stmt = $db->prepare("UPDATE factor_module_invitations SET name = IF(?='', name, ?), phone = IF(?='', phone, ?), email = IF(?='', email, ?), updated_at = ? WHERE id = ?");
        $now = date('Y-m-d H:i:s');
        $stmt->bind_param('sssssssi', $name, $name, $phone, $phone, $email, $email, $now, $inviteId);
    } else {
        $stmt = $db->prepare("UPDATE factor_module_invitations SET name = IF(?='', name, ?), phone = IF(?='', phone, ?), updated_at = ? WHERE email = ? AND invitation_status IN ('pending','sent') ORDER BY id DESC LIMIT 1");
        // fallback without order/limit
        $find = $db->prepare("SELECT id FROM factor_module_invitations WHERE email = ? AND invitation_status IN ('pending','sent') ORDER BY id DESC LIMIT 1");
        $find->bind_param('s', $email);
        $find->execute();
        $fres = $find->get_result();
        $frow = $fres ? $fres->fetch_assoc() : array();
        $find->close();
        $inviteId = (int) ($frow['id'] ?? 0);
        if ($inviteId <= 0) {
            factor_api_error('Invitation not found.', 404);
        }
        $now = date('Y-m-d H:i:s');
        $stmt = $db->prepare("UPDATE factor_module_invitations SET name = IF(?='', name, ?), phone = IF(?='', phone, ?), updated_at = ? WHERE id = ?");
        $stmt->bind_param('sssssi', $name, $name, $phone, $phone, $now, $inviteId);
    }
    if ($stmt) {
        $stmt->execute();
        $stmt->close();
    }
    factor_api_success(array('invitation_id' => $inviteId, 'email' => $email), 'Invitation contact updated.');
}

if ($action === 'status') {
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $token = trim((string) ($input['invitation_token'] ?? $input['token'] ?? ''));
    $inviteId = (int) ($input['invitation_id'] ?? 0);
    $row = array();
    if ($inviteId > 0) {
        $stmt = $db->prepare('SELECT * FROM factor_module_invitations WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $inviteId);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
    } elseif ($token !== '') {
        $stmt = $db->prepare('SELECT * FROM factor_module_invitations WHERE invitation_token = ? LIMIT 1');
        $stmt->bind_param('s', $token);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
    } elseif ($email !== '') {
        $stmt = $db->prepare('SELECT * FROM factor_module_invitations WHERE email = ? ORDER BY id DESC LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : array();
        $stmt->close();
    }
    if (empty($row['id'])) {
        factor_api_success(array('invitation_status' => 'none', 'exists' => false), 'No invitation found.');
    }
    unset($row['invitation_token']);
    factor_api_success($row, 'Invitation status loaded.');
}

if ($action === 'accept-link') {
    // Called after Factor registration to attach pending module employee references.
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $subject = factor_api_resolve_subject($db, $input);
    $userId = !empty($subject['ok']) ? (int) $subject['user_id'] : 0;
    $token = trim((string) ($input['invitation_token'] ?? ''));
    if ($userId <= 0 || ($email === '' && $token === '')) {
        factor_api_error('grid_id and email or invitation_token are required.', 400);
    }
    $user = !empty($subject['row']) ? $subject['row'] : factor_api_user_row($db, $userId, $email);
    if (empty($user['id'])) {
        factor_api_error('Factor user not found.', 404);
    }
    $now = date('Y-m-d H:i:s');
    if ($token !== '') {
        $stmt = $db->prepare("UPDATE factor_module_invitations SET invitation_status = 'accepted', accepted_user_id = ?, accepted_at = ?, updated_at = ? WHERE invitation_token = ? AND invitation_status IN ('pending','sent')");
        $stmt->bind_param('isss', $userId, $now, $now, $token);
    } else {
        $stmt = $db->prepare("UPDATE factor_module_invitations SET invitation_status = 'accepted', accepted_user_id = ?, accepted_at = ?, updated_at = ? WHERE email = ? AND invitation_status IN ('pending','sent')");
        $stmt->bind_param('isss', $userId, $now, $now, $email);
    }
    $stmt->execute();
    $affected = (int) $stmt->affected_rows;
    $stmt->close();
    factor_api_success(array(
        'linked' => $affected > 0,
        'accepted_user_id' => $userId,
        'accepted_grid_id' => isset($subject['grid_id']) ? $subject['grid_id'] : null,
        'rows_updated' => $affected,
    ), $affected > 0 ? 'Invitation linked to Factor user.' : 'No pending invitation to link.');
}

factor_api_error('Unsupported invitation action.', 400, array('action' => $action));

/**
 * Ensure Factor-owned invitation store exists (factor_db2 only).
 */
function factor_api_ensure_invitations_table(mysqli $db)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;
    $db->query("CREATE TABLE IF NOT EXISTS factor_module_invitations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        email VARCHAR(255) NOT NULL,
        name VARCHAR(180) NULL,
        phone VARCHAR(50) NULL,
        brand_id VARCHAR(80) NULL,
        branch_id VARCHAR(80) NULL,
        module_key VARCHAR(80) NOT NULL DEFAULT 'finance',
        company_id INT NOT NULL DEFAULT 0,
        employee_reference VARCHAR(120) NULL,
        invitation_token CHAR(64) NOT NULL,
        invitation_status ENUM('pending','sent','accepted','expired','cancelled') NOT NULL DEFAULT 'pending',
        invited_by_user_id BIGINT UNSIGNED NULL,
        accepted_user_id BIGINT UNSIGNED NULL,
        expires_at DATETIME NULL,
        accepted_at DATETIME NULL,
        resent_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uq_invitation_token (invitation_token),
        KEY idx_invite_email_status (email, invitation_status),
        KEY idx_invite_module_company (module_key, company_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}
