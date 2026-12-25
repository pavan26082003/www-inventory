<?php

/**
 * Disposable Central Messaging Build 01 integration test.
 *
 * Default mode is read-only. Pass --write-fixture to publish the HRMS brand
 * directory, exercise the existing valid Factor users 177 and 240, and then
 * remove only rows created by this run.
 * PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) { define('FCPATH', $root . DIRECTORY_SEPARATOR); }
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use App\Models\Messaging\MessageModel;
use App\Services\HRMS\Messaging\HrmsMessagingDirectoryPublisher;
use Config\HRMS_Database;
use Config\Messaging\Database;

if (!in_array('--write-fixture', $argv, true)) {
    echo 'NOT RUN: pass --write-fixture for a disposable 177 -> 240 central Messaging flow.' . PHP_EOL;
    exit(0);
}

$brandId = 1;
$senderId = 177;
$recipientId = 240;
$directKey = $senderId . ':' . $recipientId;
$runKey = 'MSG-B01-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
$db = Database::connect();
$hrms = HRMS_Database::connect();
$createdConversationId = 0;
$preDirectoryIds = array();
$pass = 0;
$fail = 0;

function b01Check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo '[PASS] ' . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL; return; }
    $fail++; echo '[FAIL] ' . $name . ($detail !== '' ? ' - ' . $detail : '') . PHP_EOL;
}

function b01Scalar(\mysqli $db, string $sql)
{
    $result = $db->query($sql);
    if (!$result) { return null; }
    $row = $result->fetch_row();
    $result->free();
    return $row ? $row[0] : null;
}

function b01HrmsCounts(\mysqli $db): array
{
    $tables = array('hrms_message_threads','hrms_message_members','hrms_messages','hrms_message_attachments','hrms_message_reactions');
    $counts = array();
    foreach ($tables as $table) {
        $exists = (int) b01Scalar($db, "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='{$table}'");
        if ($exists === 1) { $counts[$table] = (int) b01Scalar($db, "SELECT COUNT(*) FROM {$table}"); }
    }
    return $counts;
}

$preHrmsCounts = b01HrmsCounts($hrms);
$profileResult = $db->query("SELECT id FROM msg_directory_profiles WHERE brand_id={$brandId}");
while ($row = $profileResult->fetch_assoc()) { $preDirectoryIds[(int) $row['id']] = true; }
$profileResult->free();

try {
    $factor = \Config\Database::connect('default', false);
    $validPair = 0;
    foreach (array($senderId, $recipientId) as $factorId) {
        $row = $factor->query('SELECT id FROM users WHERE id=? AND status=\'active\' AND deleted=0 LIMIT 1', array($factorId))->getRowArray();
        if ($row) { $validPair++; }
    }
    b01Check('REAL_FACTOR_IDENTITIES', $validPair === 2);

    $existingId = (int) b01Scalar($db, "SELECT COALESCE(MAX(id),0) FROM msg_conversations WHERE brand_id={$brandId} AND direct_key='{$directKey}'");
    if ($existingId > 0) {
        throw new RuntimeException('A pre-existing 177:240 conversation exists; test refused to alter it.');
    }

    $published = (new HrmsMessagingDirectoryPublisher())->publishBrand($brandId);
    b01Check('HRMS_DIRECTORY_PUBLISHED', $published > 0, (string) $published);
    b01Check('RECIPIENT_240_DISCOVERABLE', (int) b01Scalar($db,
        "SELECT COUNT(*) FROM msg_directory_profiles WHERE brand_id={$brandId} AND factor_user_id={$recipientId} AND status='active' AND can_message=1") === 1);

    $model = new MessageModel();
    $start = $model->startDirectThread($brandId, $senderId, $recipientId);
    $createdConversationId = (int) ($start['thread_id'] ?? 0);
    b01Check('DIRECT_CONVERSATION_CREATED', !empty($start['success']) && $createdConversationId > 0);
    b01Check('DIRECT_DEDUPLICATED', (int) b01Scalar($db,
        "SELECT COUNT(*) FROM msg_conversations WHERE brand_id={$brandId} AND direct_key='{$directKey}'") === 1);
    b01Check('TWO_MEMBERS_CREATED', (int) b01Scalar($db,
        "SELECT COUNT(*) FROM msg_conversation_members WHERE brand_id={$brandId} AND thread_id={$createdConversationId}") === 2);

    $accepted = $model->acceptThreadInvitation($brandId, $recipientId, $createdConversationId);
    b01Check('RECIPIENT_ACCEPTED', !empty($accepted['success']));

    $sent = $model->sendMessage($brandId, $senderId, $createdConversationId, $runKey);
    $messageId = (int) ($sent['message_id'] ?? 0);
    b01Check('MESSAGE_PERSISTED', !empty($sent['success']) && $messageId > 0);
    $history = $model->getMessages($brandId, $recipientId, $createdConversationId, array('limit' => 20));
    $found = false;
    foreach ($history as $message) {
        if ((int) ($message['id'] ?? 0) === $messageId && (string) ($message['body'] ?? '') === $runKey) { $found = true; }
    }
    b01Check('AUTHORIZED_HISTORY_RETURNS_MESSAGE', $found);
    b01Check('CROSS_BRAND_HISTORY_DENIED', empty($model->getMessages($brandId + 999, $recipientId, $createdConversationId)));

    b01Check('EXPLICIT_READ_MUTATION', $model->markThreadRead($brandId, $recipientId, $createdConversationId, $messageId));
    b01Check('READ_POINTER_SAVED', (int) b01Scalar($db,
        "SELECT COALESCE(last_read_message_id,0) FROM msg_conversation_members WHERE brand_id={$brandId} AND thread_id={$createdConversationId} AND factor_user_id={$recipientId}") === $messageId);
} catch (Throwable $e) {
    b01Check('INTEGRATION_EXECUTION', false, $e->getMessage());
} finally {
    if ($createdConversationId > 0) {
        $db->begin_transaction();
        try {
            $db->query("DELETE FROM msg_message_reactions WHERE brand_id={$brandId} AND thread_id={$createdConversationId}");
            $db->query("DELETE FROM msg_message_attachments WHERE brand_id={$brandId} AND thread_id={$createdConversationId}");
            $db->query("DELETE FROM msg_messages WHERE brand_id={$brandId} AND thread_id={$createdConversationId}");
            $db->query("DELETE FROM msg_conversation_members WHERE brand_id={$brandId} AND thread_id={$createdConversationId}");
            $db->query("DELETE FROM msg_conversations WHERE brand_id={$brandId} AND id={$createdConversationId} AND direct_key='{$directKey}'");
            $db->commit();
        } catch (Throwable $cleanupError) {
            $db->rollback();
            b01Check('FIXTURE_CLEANUP', false, $cleanupError->getMessage());
        }
    }

    $newProfiles = array();
    $result = $db->query("SELECT id FROM msg_directory_profiles WHERE brand_id={$brandId}");
    while ($row = $result->fetch_assoc()) {
        $id = (int) $row['id'];
        if (!isset($preDirectoryIds[$id])) { $newProfiles[] = $id; }
    }
    $result->free();
    if ($newProfiles) {
        $db->query('DELETE FROM msg_directory_profiles WHERE brand_id=' . $brandId . ' AND id IN (' . implode(',', $newProfiles) . ')');
    }

    b01Check('CENTRAL_FIXTURE_CLEANUP', (int) b01Scalar($db,
        "SELECT COUNT(*) FROM msg_conversations WHERE brand_id={$brandId} AND direct_key='{$directKey}'") === 0);
    b01Check('HRMS_TABLES_UNCHANGED', $preHrmsCounts === b01HrmsCounts($hrms));
}

echo json_encode(array('PASS' => $pass, 'FAIL' => $fail, 'run_key' => $runKey), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail > 0 ? 1 : 0);

