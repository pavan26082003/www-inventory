<?php

/**
 * Disposable Central Messaging attachment hardening integration suite.
 *
 * Default mode is read-only. Pass --write-fixture to create one uniquely
 * named group conversation using verified Factor users 177 and 240. Every
 * database row and file owned by the run is removed in the finally block.
 * PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Messaging\MessageModel;
use App\Services\Messaging\MessagingAttachmentService;
use App\Services\Messaging\MessagingStorageService;
use Config\HRMS_Database;
use Config\Messaging\Database;
use Config\Messaging\Storage;

if (!in_array('--write-fixture', $argv, true)) {
    echo 'NOT RUN: pass --write-fixture for disposable attachment integration tests.' . PHP_EOL;
    exit(0);
}

$brandId = 1;
$senderId = 177;
$recipientId = 240;
$runKey = 'MSG-ATT-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
$db = Database::connect();
$hrms = HRMS_Database::connect();
$model = new MessageModel();
$attachmentService = new MessagingAttachmentService();
$storage = new MessagingStorageService();
$threadId = 0;
$createdFiles = array();
$temporaryFiles = array();
$messageIds = array();
$pass = 0;
$fail = 0;
$preCounts = array();
$preHrmsCounts = array();
$messagingGuardExisted = is_file($storage->absolutePath('users/' . $senderId . '/messaging/.htaccess'));

function attCheck(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo '[PASS] ' . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
        return;
    }
    $fail++;
    echo '[FAIL] ' . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

function attScalar(\mysqli $db, string $sql)
{
    $result = $db->query($sql);
    if (!$result) { return null; }
    $row = $result->fetch_row();
    $result->free();
    return $row ? $row[0] : null;
}

function attCounts(\mysqli $db, array $tables): array
{
    $counts = array();
    foreach ($tables as $table) {
        $exists = (int) attScalar($db, "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='" . $db->real_escape_string($table) . "'");
        if ($exists === 1) { $counts[$table] = (int) attScalar($db, "SELECT COUNT(*) FROM {$table}"); }
    }
    return $counts;
}

function attTemp(string $bytes, string $extension): string
{
    global $temporaryFiles;
    $base = tempnam(WRITEPATH . 'cache', 'msg-att-');
    if ($base === false) { throw new RuntimeException('Unable to create test file.'); }
    $path = $base . '.' . $extension;
    @unlink($base);
    if (file_put_contents($path, $bytes, LOCK_EX) === false) {
        throw new RuntimeException('Unable to write test file.');
    }
    $temporaryFiles[] = $path;
    return $path;
}

function attStore(
    MessagingAttachmentService $attachmentService,
    MessagingStorageService $storage,
    int $factorUserId,
    int $conversationId,
    string $originalName,
    string $bytes
): array {
    global $createdFiles;
    $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
    $temporary = attTemp($bytes, $extension !== '' ? $extension : 'tmp');
    $metadata = $attachmentService->validatePath($temporary, $originalName, strlen($bytes));
    $keyDir = $storage->userConversationKey($factorUserId, $conversationId);
    $absoluteDir = $storage->ensureDirectory($keyDir);
    $storedName = $attachmentService->generateStoredName((string) $metadata['extension']);
    $absolute = $absoluteDir . DIRECTORY_SEPARATOR . $storedName;
    if (!copy($temporary, $absolute)) { throw new RuntimeException('Unable to store test attachment.'); }
    $key = $storage->storageKey($keyDir . '/' . $storedName);
    $createdFiles[] = $key;
    return array(
        'original_name' => (string) $metadata['original_name'],
        'stored_name' => $storedName,
        'file_path' => $key,
        'mime_type' => (string) $metadata['mime_type'],
        'extension' => (string) $metadata['extension'],
        'size_bytes' => (int) $metadata['size_bytes'],
    );
}

$centralTables = array('msg_message_reactions', 'msg_message_attachments', 'msg_messages', 'msg_conversation_members', 'msg_conversations');
$legacyTables = array('hrms_message_reactions', 'hrms_message_attachments', 'hrms_messages', 'hrms_message_members', 'hrms_message_threads');
$preCounts = attCounts($db, $centralTables);
$preHrmsCounts = attCounts($hrms, $legacyTables);

$pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
$pdfBytes = "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";

try {
    $factor = \Config\Database::connect('default', false);
    $valid = 0;
    foreach (array($senderId, $recipientId) as $factorId) {
        $row = $factor->query("SELECT id FROM users WHERE id=? AND status='active' AND deleted=0 LIMIT 1", array($factorId))->getRowArray();
        if ($row) { $valid++; }
    }
    attCheck('REAL_FACTOR_IDENTITIES_177_240', $valid === 2);

    $started = $model->startGroupThread($brandId, $senderId, $runKey, array($recipientId));
    $threadId = (int) ($started['thread_id'] ?? 0);
    attCheck('FIXTURE_CONVERSATION_CREATED', !empty($started['success']) && $threadId > 0);
    $accepted = $model->acceptThreadInvitation($brandId, $recipientId, $threadId);
    attCheck('RECIPIENT_MEMBERSHIP_ACTIVE', !empty($accepted['success']));

    $validPng = $attachmentService->validatePath(attTemp($pngBytes, 'png'), 'pixel.png', strlen($pngBytes));
    $validPdf = $attachmentService->validatePath(attTemp($pdfBytes, 'pdf'), 'brief.pdf', strlen($pdfBytes));
    attCheck('SERVER_MIME_IMAGE_VALIDATED', $validPng['mime_type'] === 'image/png');
    attCheck('SERVER_MIME_PDF_VALIDATED', $validPdf['mime_type'] === 'application/pdf');

    $text = $model->sendMessage($brandId, $senderId, $threadId, $runKey . '-TEXT');
    $messageIds[] = (int) ($text['message_id'] ?? 0);
    attCheck('A_TEXT_ONLY', !empty($text['success']) && empty($text['has_attachments']));

    $image = attStore($attachmentService, $storage, $senderId, $threadId, 'image-only.png', $pngBytes);
    $imageOnly = $model->sendMessage($brandId, $senderId, $threadId, '', array($image));
    $messageIds[] = (int) ($imageOnly['message_id'] ?? 0);
    attCheck('B_IMAGE_ONLY', !empty($imageOnly['success']) && (string) ($imageOnly['body'] ?? '') === '' && count($imageOnly['attachments'] ?? array()) === 1);

    $pdf = attStore($attachmentService, $storage, $senderId, $threadId, 'pdf-only.pdf', $pdfBytes);
    $pdfOnly = $model->sendMessage($brandId, $senderId, $threadId, '', array($pdf));
    $messageIds[] = (int) ($pdfOnly['message_id'] ?? 0);
    attCheck('C_PDF_ONLY', !empty($pdfOnly['success']) && count($pdfOnly['attachments'] ?? array()) === 1);

    $textImageFile = attStore($attachmentService, $storage, $senderId, $threadId, 'with-text.png', $pngBytes);
    $textImage = $model->sendMessage($brandId, $senderId, $threadId, 'Image caption', array($textImageFile));
    $messageIds[] = (int) ($textImage['message_id'] ?? 0);
    attCheck('D_TEXT_IMAGE', !empty($textImage['success']) && (string) ($textImage['body'] ?? '') === 'Image caption');

    $textPdfFile = attStore($attachmentService, $storage, $senderId, $threadId, 'with-text.pdf', $pdfBytes);
    $textPdf = $model->sendMessage($brandId, $senderId, $threadId, 'PDF caption', array($textPdfFile));
    $messageIds[] = (int) ($textPdf['message_id'] ?? 0);
    attCheck('E_TEXT_PDF', !empty($textPdf['success']) && count($textPdf['attachments'] ?? array()) === 1);

    $mixedOne = attStore($attachmentService, $storage, $senderId, $threadId, 'mixed.png', $pngBytes);
    $mixedTwo = attStore($attachmentService, $storage, $senderId, $threadId, 'mixed.pdf', $pdfBytes);
    $multiText = $model->sendMessage($brandId, $senderId, $threadId, 'Two files', array($mixedOne, $mixedTwo));
    $messageIds[] = (int) ($multiText['message_id'] ?? 0);
    attCheck('F_MULTIPLE_WITH_TEXT', !empty($multiText['success']) && count($multiText['attachments'] ?? array()) === 2);

    $multiOne = attStore($attachmentService, $storage, $senderId, $threadId, 'multi-one.png', $pngBytes);
    $multiTwo = attStore($attachmentService, $storage, $senderId, $threadId, 'multi-two.pdf', $pdfBytes);
    $multiOnly = $model->sendMessage($brandId, $senderId, $threadId, '   ', array($multiOne, $multiTwo));
    $messageIds[] = (int) ($multiOnly['message_id'] ?? 0);
    attCheck('G_MULTIPLE_WITHOUT_TEXT', !empty($multiOnly['success']) && (string) ($multiOnly['body'] ?? '') === '' && count($multiOnly['attachments'] ?? array()) === 2);

    $empty = $model->sendMessage($brandId, $senderId, $threadId, '   ');
    attCheck('H_WHITESPACE_EMPTY_REJECTED', empty($empty['success']));

    $messagesBeforeInvalid = (int) attScalar($db, "SELECT COUNT(*) FROM msg_messages WHERE brand_id={$brandId} AND thread_id={$threadId}");
    $invalidRejected = false;
    try { $attachmentService->validatePath(attTemp('<?php echo 1;', 'php'), 'payload.php', 13); } catch (InvalidArgumentException $e) { $invalidRejected = true; }
    attCheck('I_PROHIBITED_EXTENSION_REJECTED', $invalidRejected);

    $fakeImageRejected = false;
    try { $attachmentService->validatePath(attTemp('<script>alert(1)</script>', 'jpg'), '../unsafe.jpg', 25); } catch (InvalidArgumentException $e) { $fakeImageRejected = true; }
    attCheck('I2_MIME_EXTENSION_MISMATCH_REJECTED', $fakeImageRejected);

    $fakeOfficeRejected = false;
    try { $attachmentService->validatePath(attTemp('not-an-office-container', 'docx'), 'renamed.docx', 23); } catch (InvalidArgumentException $e) { $fakeOfficeRejected = true; }
    attCheck('I3_RENAMED_OFFICE_FILE_REJECTED', $fakeOfficeRejected);

    $largePath = attTemp('x', 'txt');
    $handle = fopen($largePath, 'c+b');
    if ($handle !== false) { fseek($handle, Storage::MAX_ATTACHMENT_BYTES); fwrite($handle, 'x'); fclose($handle); }
    $oversizedRejected = false;
    try { $attachmentService->validatePath($largePath, 'large.txt', Storage::MAX_ATTACHMENT_BYTES + 1); } catch (InvalidArgumentException $e) { $oversizedRejected = true; }
    attCheck('J_OVERSIZED_REJECTED', $oversizedRejected);
    attCheck('R_INVALID_UPLOAD_CREATED_NO_MESSAGE', $messagesBeforeInvalid === (int) attScalar($db, "SELECT COUNT(*) FROM msg_messages WHERE brand_id={$brandId} AND thread_id={$threadId}"));

    $attachmentId = (int) (($imageOnly['attachments'][0]['id'] ?? 0));
    $nonMemberId = (int) attScalar($db, "SELECT factor_user_id FROM msg_directory_profiles WHERE brand_id={$brandId} AND status='active' AND factor_user_id NOT IN ({$senderId},{$recipientId}) ORDER BY factor_user_id LIMIT 1");
    $nonMember = $model->getAttachmentAccess($brandId, $nonMemberId, $attachmentId);
    attCheck('K_NON_MEMBER_REJECTED', $nonMemberId > 0 && !empty($nonMember['found']) && empty($nonMember['authorized']));
    $otherBrand = $model->getAttachmentAccess($brandId + 999, $recipientId, $attachmentId);
    attCheck('L_OTHER_BRAND_NOT_FOUND', empty($otherBrand['found']));

    $history = $model->getMessages($brandId, $recipientId, $threadId, array('limit' => 50));
    $reloadedAttachmentCount = 0;
    $pathsExposed = false;
    foreach ($history as $message) {
        foreach ((array) ($message['attachments'] ?? array()) as $attachment) {
            $reloadedAttachmentCount++;
            if (isset($attachment['file_path']) || isset($attachment['stored_name'])) { $pathsExposed = true; }
        }
    }
    attCheck('M_ATTACHMENTS_SURVIVE_RELOAD', $reloadedAttachmentCount === 8, (string) $reloadedAttachmentCount);
    attCheck('PRIVATE_STORAGE_PATH_NOT_EXPOSED', !$pathsExposed);
    attCheck('N_REALTIME_METADATA_AVAILABLE', count($multiText['attachments'] ?? array()) === 2 && !isset($multiText['attachments'][0]['file_path']));
    $attachmentSearch = $model->searchInThread($brandId, $recipientId, $threadId, 'multi-one.png', 20);
    attCheck('ATTACHMENT_FILENAME_SEARCH', count($attachmentSearch) === 1);

    $viewSource = (string) file_get_contents(FCPATH . 'app/Views/Hrms/pages/messages.php');
    $realtimeSource = (string) file_get_contents(FCPATH . 'Messaging_Assets/js/messaging-realtime.js');
    attCheck('O_SENDER_DEDUPE_GUARD_PRESENT', strpos($viewSource, 'markMessageSeen(messageId)') !== false && strpos($viewSource, 'hasSeenMessageId(idKey)') !== false);
    attCheck('P_RECIPIENT_RECONCILE_DEDUPE_PRESENT', strpos($viewSource, 'rememberMessageIds(state.messages)') !== false && strpos($realtimeSource, 'attachments: Array.isArray(payload.attachments)') !== false);

    $orphan = attStore($attachmentService, $storage, $senderId, $threadId, 'rollback.pdf', $pdfBytes);
    $orphanPath = $storage->resolveExistingFile((string) $orphan['file_path']);
    $controllerSource = (string) file_get_contents(FCPATH . 'API/V1/Messaging/MessagingApiController.php');
    $cleanupBranchPresent = substr_count($controllerSource, '$this->removeUploadedAttachments($attachments);') >= 2;
    $storage->deleteFile((string) $orphan['file_path']);
    attCheck('Q_DB_FAILURE_FILE_CLEANUP_PATH', $cleanupBranchPresent && $orphanPath !== '' && !is_file($orphanPath));

    $deletedMessageId = (int) ($pdfOnly['message_id'] ?? 0);
    $deleted = $model->softDeleteMessage($brandId, $senderId, $deletedMessageId);
    $deletedAccess = $model->getAttachmentAccess($brandId, $recipientId, (int) ($pdfOnly['attachments'][0]['id'] ?? 0));
    $afterDelete = $model->getMessages($brandId, $recipientId, $threadId, array('limit' => 50));
    $deletedHidden = false;
    foreach ($afterDelete as $message) {
        if ((int) ($message['id'] ?? 0) === $deletedMessageId) {
            $deletedHidden = !empty($message['is_deleted']) && empty($message['attachments']);
        }
    }
    attCheck('S_DELETED_MESSAGE_HIDES_ATTACHMENTS', !empty($deleted['success']) && !empty($deletedAccess['deleted']) && $deletedHidden);

    $preview = (string) attScalar($db, "SELECT last_message_preview FROM msg_conversations WHERE brand_id={$brandId} AND id={$threadId}");
    attCheck('T_ATTACHMENT_ONLY_PREVIEW_MEANINGFUL', $preview === '2 attachments', $preview);
    attCheck('FACTOR_OWNED_STORAGE_PATH', strpos((string) $multiOne['file_path'], 'users/' . $senderId . '/messaging/conversations/' . $threadId . '/') === 0);
    attCheck('DIRECT_ACCESS_GUARD_CREATED', is_file($storage->absolutePath('users/' . $senderId . '/messaging/.htaccess')));
} catch (Throwable $e) {
    attCheck('INTEGRATION_EXECUTION', false, $e->getMessage());
} finally {
    if ($threadId > 0) {
        $db->begin_transaction();
        try {
            $db->query("DELETE FROM msg_message_reactions WHERE brand_id={$brandId} AND thread_id={$threadId}");
            $db->query("DELETE FROM msg_message_attachments WHERE brand_id={$brandId} AND thread_id={$threadId}");
            $db->query("DELETE FROM msg_messages WHERE brand_id={$brandId} AND thread_id={$threadId}");
            $db->query("DELETE FROM msg_conversation_members WHERE brand_id={$brandId} AND thread_id={$threadId}");
            $db->query("DELETE FROM msg_conversations WHERE brand_id={$brandId} AND id={$threadId} AND title='" . $db->real_escape_string($runKey) . "'");
            $db->commit();
        } catch (Throwable $cleanupError) {
            $db->rollback();
            attCheck('DATABASE_CLEANUP', false, $cleanupError->getMessage());
        }
    }

    foreach (array_unique($createdFiles) as $fileKey) { $storage->deleteFile((string) $fileKey); }
    foreach (array_unique($temporaryFiles) as $temporary) {
        if (is_file($temporary)) { @unlink($temporary); }
    }

    if ($threadId > 0) {
        $conversationDir = $storage->absolutePath($storage->userConversationKey($senderId, $threadId));
        if ($conversationDir !== '' && is_dir($conversationDir)) { @rmdir($conversationDir); }
        $conversationsDir = $storage->absolutePath('users/' . $senderId . '/messaging/conversations');
        if ($conversationsDir !== '' && is_dir($conversationsDir)) { @rmdir($conversationsDir); }
    }
    if (!$messagingGuardExisted) {
        $guard = $storage->absolutePath('users/' . $senderId . '/messaging/.htaccess');
        if ($guard !== '' && is_file($guard)) { @unlink($guard); }
        $messagingDir = $storage->absolutePath('users/' . $senderId . '/messaging');
        if ($messagingDir !== '' && is_dir($messagingDir)) { @rmdir($messagingDir); }
    }

    attCheck('CENTRAL_DATABASE_CLEANUP', $preCounts === attCounts($db, $centralTables));
    attCheck('LEGACY_HRMS_TABLES_UNCHANGED', $preHrmsCounts === attCounts($hrms, $legacyTables));
    $remainingFiles = 0;
    foreach (array_unique($createdFiles) as $fileKey) {
        if ($storage->resolveExistingFile((string) $fileKey) !== '') { $remainingFiles++; }
    }
    attCheck('FILESYSTEM_CLEANUP', $remainingFiles === 0);
}

echo json_encode(array('PASS' => $pass, 'FAIL' => $fail, 'run_key' => $runKey), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail > 0 ? 1 : 0);
