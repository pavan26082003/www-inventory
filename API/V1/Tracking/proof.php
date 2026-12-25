<?php

declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

/**
 * Approved files root. Does not create the directory.
 * Production path is used only when it already exists.
 */
function tracking_storage_root(): string
{
    $configured = getenv('HRMS_STORAGE_ROOT');
    if (is_string($configured) && trim($configured) !== '') {
        return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, trim($configured)), "\\/");
    }
    $production = '/var/www/html/files';
    if (is_dir($production)) {
        return $production;
    }
    $doc = tracking_project_root() . DIRECTORY_SEPARATOR . 'files';
    return rtrim($doc, "\\/");
}

/**
 * When the ERP CSRF cookie is present, the upload must send the same token.
 * Clients without that cookie (native tracking apps) are unchanged.
 */
function tracking_require_browser_csrf(): void
{
    $cookieName = 'rise_csrf_cookie';
    $tokenName = 'rise_csrf_token';
    $cookie = isset($_COOKIE[$cookieName]) ? (string) $_COOKIE[$cookieName] : '';
    if ($cookie === '' || preg_match('/^[0-9a-f]{32}$/i', $cookie) !== 1) {
        return;
    }
    $posted = '';
    if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
        $posted = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
    } elseif (isset($_POST[$tokenName])) {
        $posted = (string) $_POST[$tokenName];
    }
    if ($posted === '' || !hash_equals($cookie, $posted)) {
        tracking_json_response(false, 'Invalid security token. Refresh the page and try again.', array(), 403);
    }
}

$payload = tracking_request_payload();
$action = tracking_action('list');
$actor = tracking_require_actor($payload);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'upload') {
    tracking_require_browser_csrf();
    $sessionId = tracking_positive_int($payload, array('session_id'));
    if ($sessionId <= 0) {
        tracking_json_response(false, 'Missing session_id.', array(), 400);
    }

    $session = tracking_require_session_owner($sessionId, $actor);
    tracking_reject_presence_as_work_evidence($session);

    $upload = $_FILES['proof_file'] ?? ($_FILES['file'] ?? null);
    if (!$upload || !is_array($upload) || (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        tracking_json_response(false, 'Proof file upload failed or file is missing.', array('upload_error' => $upload['error'] ?? null), 400);
    }

    $originalName = basename((string) ($upload['name'] ?? 'proof'));
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $allowed = array('jpg', 'jpeg', 'png', 'webp', 'pdf');
    if (!in_array($extension, $allowed, true)) {
        tracking_json_response(false, 'Unsupported proof file type.', array('allowed' => $allowed), 400);
    }

    $factorUserId = (int) ($session['factor_user_id'] ?? $actor['factor_user_id'] ?? 0);
    if ($factorUserId <= 0) {
        tracking_json_response(false, 'Storage requires a linked Factor user.', array(), 422);
    }
    $storageRoot = tracking_storage_root();
    if ($storageRoot === '' || !is_dir($storageRoot)) {
        tracking_json_response(false, 'Storage unavailable.', array(), 503);
    }
    $relativeDir = 'users/' . $factorUserId . '/hrms/field-operations/proofs/' . $sessionId;
    $absoluteDir = rtrim($storageRoot, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeDir);
    $parent = $absoluteDir;
    while ($parent !== '' && !is_dir($parent)) {
        $next = dirname($parent);
        if ($next === $parent) {
            break;
        }
        $parent = $next;
    }
    $rootReal = realpath($storageRoot);
    $parentReal = $parent !== '' ? realpath($parent) : false;
    $rootSlash = $rootReal ? rtrim(str_replace('\\', '/', $rootReal), '/') . '/' : '';
    $parentSlash = $parentReal ? str_replace('\\', '/', $parentReal) : '';
    if (!$rootReal || !$parentReal || ($parentSlash !== rtrim($rootSlash, '/') && strpos($parentSlash . '/', $rootSlash) !== 0) || !is_writable($parentReal)) {
        tracking_json_response(false, 'Directory not writable.', array(), 503);
    }
    if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
        tracking_json_response(false, 'Directory not writable.', array(), 503);
    }
    $dirReal = realpath($absoluteDir);
    if (!$dirReal || strpos(str_replace('\\', '/', $dirReal) . '/', $rootSlash) !== 0 || !is_writable($dirReal)) {
        tracking_json_response(false, 'Directory not writable.', array(), 503);
    }
    $denyFile = $dirReal . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($denyFile)) {
        @file_put_contents($denyFile, "Require all denied\nDeny from all\n");
    }

    $storedName = 'proof_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
    $absolutePath = $dirReal . DIRECTORY_SEPARATOR . $storedName;
    if (is_file($absolutePath) || !move_uploaded_file((string) $upload['tmp_name'], $absolutePath)) {
        tracking_json_response(false, 'Upload failure.', array(), 500);
    }

    $mime = null;
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo) {
            $mime = finfo_file($finfo, $absolutePath) ?: null;
            finfo_close($finfo);
        }
    }

    // Extension alone is not a reliable proof-file validation boundary. Keep
    // the existing format contract, but require detected content to agree
    // before a receipt or field proof can be persisted.
    $allowedMimes = array(
        'jpg' => array('image/jpeg'),
        'jpeg' => array('image/jpeg'),
        'png' => array('image/png'),
        'webp' => array('image/webp'),
        'pdf' => array('application/pdf', 'application/x-pdf'),
    );
    if (empty($mime) || !in_array($mime, $allowedMimes[$extension] ?? array(), true)) {
        if (is_file($absolutePath)) {
            @unlink($absolutePath);
        }
        tracking_json_response(false, 'Uploaded proof content is not a supported file type.', array(), 400);
    }

    $filePath = $relativeDir . '/' . $storedName;
    $proofId = tracking_insert('tracking_proofs', array(
        'session_id' => $sessionId,
        'brand_id' => (int) ($session['brand_id'] ?? $actor['brand_id'] ?? 0),
        'branch_id' => !empty($session['branch_id']) ? (int) $session['branch_id'] : null,
        'source_module' => tracking_nullable_string($session['source_module'] ?? ''),
        'reference_type' => tracking_nullable_string($session['reference_type'] ?? ''),
        'reference_id' => tracking_nullable_string($session['reference_id'] ?? ''),
        'factor_user_id' => (int) ($session['factor_user_id'] ?? $actor['factor_user_id'] ?? 0),
        'proof_type' => tracking_string($payload, array('proof_type'), 'site_photo'),
        'file_original_name' => $originalName,
        'file_stored_name' => $storedName,
        'file_path' => $filePath,
        'file_mime' => $mime,
        'file_size' => (int) ($upload['size'] ?? filesize($absolutePath)),
        'hash_value' => hash_file('sha256', $absolutePath) ?: null,
        'latitude' => tracking_nullable_float($payload, 'latitude'),
        'longitude' => tracking_nullable_float($payload, 'longitude'),
        'accuracy_meters' => tracking_nullable_float($payload, 'accuracy_meters'),
        'captured_at_device' => tracking_nullable_string($payload['captured_at_device'] ?? ''),
        'uploaded_at_server' => tracking_now(),
        'verification_status' => 'pending',
        'remarks' => tracking_nullable_string($payload['remarks'] ?? ''),
        'payload_json' => tracking_json_or_null($payload),
        'created_at' => tracking_now(),
    ));

    tracking_event($sessionId, 'proof_uploaded', 'Proof uploaded', $filePath, array_merge($payload, array('proof_id' => $proofId, 'file_path' => $filePath)));

    tracking_json_response(true, 'Proof uploaded.', array('proof_id' => $proofId, 'file_path' => $filePath));
}

// Proof list read — ownership / manager scope required.
$sessionId = tracking_positive_int($payload, array('session_id', 'id'));
if ($sessionId <= 0) {
    tracking_json_response(false, 'Missing session_id.', array(), 400);
}

tracking_require_session_read_access($sessionId, $actor);
$proofs = tracking_fetch_all('SELECT * FROM tracking_proofs WHERE session_id = ? ORDER BY uploaded_at_server DESC', array($sessionId));
tracking_json_response(true, 'Proofs loaded.', array('proofs' => $proofs));
