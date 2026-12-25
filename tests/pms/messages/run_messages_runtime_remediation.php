<?php
/**
 * PMS Messages backend runtime remediation regression harness.
 *
 * Product rows created after the direct-thread bootstrap are wrapped in a
 * transaction and rolled back. A newly created DM shell is removed explicitly.
 * The private attachment fixture is deleted after verification.
 *
 * PHP 7.4 compatible.
 */

$root = require dirname(__DIR__, 2) . '/appraisals/e2e/bootstrap.php';

use App\Models\ProjectManagement\ProjectManagementMessagingModel;
use App\Services\ProjectManagement\ProjectManagementCollaborationService;
use App\Services\ProjectManagement\ProjectManagementStorageService;
use Config\ProjectManagement_Database;

class PmsMessagesFixtureUpload
{
    /** @var string */
    private $source;

    public function __construct(string $source)
    {
        $this->source = $source;
    }

    public function move(string $directory, string $name, bool $overwrite = false): void
    {
        $target = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $name;
        if (!$overwrite && is_file($target)) {
            throw new RuntimeException('Fixture upload target already exists.');
        }
        if (!@copy($this->source, $target)) {
            throw new RuntimeException('Fixture upload could not be copied.');
        }
    }
}

$results = array();
$passed = 0;
$failed = 0;

function pmsmsg_record(array &$results, int &$passed, int &$failed, string $case, bool $ok, string $detail): void
{
    $status = $ok ? 'PASS' : 'FAIL';
    $results[] = array('case' => $case, 'status' => $status, 'detail' => $detail);
    if ($ok) {
        $passed++;
    } else {
        $failed++;
    }
    echo '[' . $status . '] ' . $case . ': ' . $detail . PHP_EOL;
}

function pmsmsg_one(mysqli $db, string $sql): array
{
    $result = $db->query($sql);
    if (!$result) {
        throw new RuntimeException('Fixture query failed: ' . $db->error);
    }
    $row = $result->fetch_assoc();
    $result->free();
    return is_array($row) ? $row : array();
}

function pmsmsg_scalar(mysqli $db, string $sql): int
{
    $row = pmsmsg_one($db, $sql);
    if (empty($row)) {
        return 0;
    }
    $values = array_values($row);
    return (int) ($values[0] ?? 0);
}

function pmsmsg_context(int $userId, string $name): array
{
    return array(
        'external_user_id' => $userId,
        'main_user_id' => $userId,
        'erp_user_id' => $userId,
        'user_id' => $userId,
        'brand_id' => 1,
        'branch_id' => 1,
        'display_name' => $name,
        'email' => '',
        'permissions' => array('*'),
        'access_level' => 'owner',
        'can_login' => 1,
        'can_access' => 1,
    );
}

function pmsmsg_has_message(array $rows, int $messageId): bool
{
    foreach ($rows as $row) {
        if ((int) ($row['message_id'] ?? ($row['id'] ?? 0)) === $messageId) {
            return true;
        }
    }
    return false;
}

function pmsmsg_thread_message(array $thread, int $messageId): array
{
    $rows = is_array($thread['messages'] ?? null) ? $thread['messages'] : array();
    foreach ($rows as $row) {
        if ((int) ($row['id'] ?? 0) === $messageId) {
            return $row;
        }
    }
    return array();
}

$db = ProjectManagement_Database::connect();
$model = new ProjectManagementMessagingModel($db);
$ctx177 = pmsmsg_context(177, 'Praful Shah');
$ctx184 = pmsmsg_context(184, 'Violet Evergarden');
$ctx999 = pmsmsg_context(999999, 'Unauthorized Fixture User');
$marker = 'PMS-MSG-RUNTIME-' . date('YmdHis') . '-' . substr(sha1(uniqid('', true)), 0, 8);
$directKey = '177:184';
$existingDirect = pmsmsg_one($db, "SELECT id FROM pm_message_threads WHERE brand_id=1 AND thread_type='direct' AND direct_key='177:184' AND status='active' LIMIT 1");
$existingDirectId = (int) ($existingDirect['id'] ?? 0);
$createdDirectId = 0;
$transactionOpen = false;
$storedPath = '';
$fixtureSource = '';

try {
    $readiness = $model->getMessagingReadiness(true);
    pmsmsg_record($results, $passed, $failed, 'SCHEMA_READINESS',
        !empty($readiness['ready']) && (string) ($readiness['database'] ?? '') === 'project_management_db' && empty($readiness['missing']),
        'Readiness checks the active project_management_db connection and reports no missing table/column.');

    $uniqueCount = pmsmsg_scalar($db,
        "SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND INDEX_NAME IN ('uq_pm_message_reaction_user','uq_pm_message_save_user','uq_pm_message_pin_thread') AND NON_UNIQUE=0");
    pmsmsg_record($results, $passed, $failed, 'ENHANCEMENT_UNIQUENESS', $uniqueCount === 10,
        'Reaction/save/pin unique indexes contain the expected 4 + 3 + 3 indexed columns.');

    $bootstrap = $model->getInitialData($ctx177);
    $bootstrapOk = isset($bootstrap['direct_threads'], $bootstrap['team_channels'], $bootstrap['project_channels'], $bootstrap['counts']);
    pmsmsg_record($results, $passed, $failed, 'MESSAGES_BOOTSTRAP', $bootstrapOk,
        'Initial conversation lists and unread counts load after schema reconciliation.');

    $direct = $model->startDirect($ctx177, 184);
    $directThreadId = (int) ($direct['data']['thread_id'] ?? 0);
    if ($existingDirectId <= 0) {
        $createdDirectId = $directThreadId;
    }
    pmsmsg_record($results, $passed, $failed, 'DM_CREATE_OPEN', !empty($direct['success']) && $directThreadId > 0,
        'ERP-backed users 177 and 184 can create/open their direct conversation.');
    if ($directThreadId <= 0) {
        throw new RuntimeException('Direct-message fixture could not be established.');
    }

    if (!$db->begin_transaction()) {
        throw new RuntimeException('Unable to start fixture transaction.');
    }
    $transactionOpen = true;

    $rootSend = $model->sendMessage($ctx177, array(
        'thread_id' => $directThreadId,
        'body' => $marker . ' root @[Violet Evergarden](user:184)',
    ));
    $rootMessageId = (int) ($rootSend['data']['message_id'] ?? 0);
    pmsmsg_record($results, $passed, $failed, 'DM_SEND_MENTION', !empty($rootSend['success']) && $rootMessageId > 0
        && pmsmsg_scalar($db, 'SELECT COUNT(*) FROM pm_message_mentions WHERE message_id=' . $rootMessageId . ' AND recipient_user_id=184') === 1,
        'Direct send creates a normal message and a server-resolved user mention.');

    $reply = $model->sendMessage($ctx177, array(
        'thread_id' => $directThreadId,
        'parent_message_id' => $rootMessageId,
        'body' => $marker . ' reply',
    ));
    $replyId = (int) ($reply['data']['message_id'] ?? 0);
    $replyStored = pmsmsg_one($db, 'SELECT parent_message_id FROM pm_messages WHERE id=' . $replyId);
    pmsmsg_record($results, $passed, $failed, 'DM_REPLY', !empty($reply['success']) && (int) ($replyStored['parent_message_id'] ?? 0) === $rootMessageId,
        'Reply parent is persisted and constrained to the same accessible conversation by the model.');

    $edited = $model->updateMessage($ctx177, $replyId, array('body' => $marker . ' reply edited'));
    $foreignEdit = $model->updateMessage($ctx184, $replyId, array('body' => 'unauthorized edit'));
    pmsmsg_record($results, $passed, $failed, 'DM_EDIT_OWNERSHIP', !empty($edited['success']) && empty($foreignEdit['success']),
        'The sender can edit; another participant cannot edit that message.');

    $unreadBefore = pmsmsg_scalar($db, 'SELECT unread_count FROM pm_message_thread_members WHERE thread_id=' . $directThreadId . ' AND user_id=184');
    $model->getThread($ctx184, $directThreadId);
    $unreadAfter = pmsmsg_scalar($db, 'SELECT unread_count FROM pm_message_thread_members WHERE thread_id=' . $directThreadId . ' AND user_id=184');
    pmsmsg_record($results, $passed, $failed, 'DM_UNREAD_READ', $unreadBefore > 0 && $unreadAfter === 0,
        'Recipient unread count increments and opening the thread clears it.');

    $team = $model->ensureChannel($ctx177, 'team', 1);
    $teamThreadId = (int) ($team['data']['thread_id'] ?? 0);
    $teamMemberRead = $teamThreadId > 0 ? $model->getThread($ctx184, $teamThreadId) : array();
    $teamNonMemberRead = $teamThreadId > 0 ? $model->getThread($ctx999, $teamThreadId) : array();
    $teamSend = $teamThreadId > 0 ? $model->sendMessage($ctx177, array('thread_id' => $teamThreadId, 'body' => $marker . ' team')) : array();
    pmsmsg_record($results, $passed, $failed, 'TEAM_MEMBER_ACCESS', $teamThreadId > 0 && !empty($teamMemberRead) && !empty($teamSend['success']) && empty($teamNonMemberRead),
        'Active Team members can read/send and a non-member cannot read the channel.');

    $db->query("UPDATE pm_team_members SET status='removed' WHERE brand_id=1 AND team_id=1 AND user_id=184");
    $removedTeamRead = $model->getThread($ctx184, $teamThreadId);
    $db->query("UPDATE pm_team_members SET status='active' WHERE brand_id=1 AND team_id=1 AND user_id=184");
    pmsmsg_record($results, $passed, $failed, 'TEAM_REMOVAL_DENIAL', empty($removedTeamRead),
        'A removed Team member is denied by the live source-membership check.');

    $project = $model->ensureChannel($ctx177, 'project', 3);
    $projectThreadId = (int) ($project['data']['thread_id'] ?? 0);
    $projectMemberRead = $projectThreadId > 0 ? $model->getThread($ctx184, $projectThreadId) : array();
    $projectSend = $projectThreadId > 0 ? $model->sendMessage($ctx184, array('thread_id' => $projectThreadId, 'body' => $marker . ' project')) : array();
    $projectNonMemberRead = $projectThreadId > 0 ? $model->getThread($ctx999, $projectThreadId) : array();
    pmsmsg_record($results, $passed, $failed, 'PROJECT_MEMBER_ACCESS', $projectThreadId > 0 && !empty($projectMemberRead) && !empty($projectSend['success']) && empty($projectNonMemberRead),
        'Active Project members can read/send and a non-member cannot read the channel.');

    $db->query("UPDATE pm_projects SET status='archived' WHERE brand_id=1 AND id=3");
    $archivedRead = $model->getThread($ctx177, $projectThreadId);
    $db->query("UPDATE pm_projects SET status='active' WHERE brand_id=1 AND id=3");
    pmsmsg_record($results, $passed, $failed, 'PROJECT_ARCHIVED_DENIAL', empty($archivedRead),
        'Archived/cancelled Project channels are excluded from messaging access.');

    $reactionAdd = $model->toggleMessageReaction($ctx184, $rootMessageId, 'like');
    $reactionThread = $model->getThread($ctx177, $directThreadId);
    $reactionMessage = pmsmsg_thread_message($reactionThread, $rootMessageId);
    $reactionRows = is_array($reactionMessage['reactions'] ?? null) ? $reactionMessage['reactions'] : array();
    $duplicateInsert = $db->query(
        "INSERT IGNORE INTO pm_message_reactions (brand_id,thread_id,message_id,user_id,reaction_key,created_at) VALUES (1," .
        $directThreadId . ',' . $rootMessageId . ",184,'like',NOW())"
    );
    $duplicatePrevented = $duplicateInsert && $db->affected_rows === 0;
    $reactionRemove = $model->toggleMessageReaction($ctx184, $rootMessageId, 'like');
    pmsmsg_record($results, $passed, $failed, 'REACTION_TOGGLE_UNIQUE', !empty($reactionAdd['success']) && count($reactionRows) === 1
        && (int) ($reactionRows[0]['count'] ?? 0) === 1 && $duplicatePrevented && !empty($reactionRemove['success']),
        'Reaction add/count/remove works and the unique key rejects an identical duplicate.');

    $saveAdd = $model->toggleSavedMessage($ctx177, $rootMessageId);
    $saved177 = $model->getSavedMessages($ctx177, 20);
    $saved184 = $model->getSavedMessages($ctx184, 20);
    $saveRemove = $model->toggleSavedMessage($ctx177, $rootMessageId);
    pmsmsg_record($results, $passed, $failed, 'SAVED_PRIVATE_TOGGLE', !empty($saveAdd['success']) && pmsmsg_has_message($saved177, $rootMessageId)
        && !pmsmsg_has_message($saved184, $rootMessageId) && !empty($saveRemove['success']),
        'Saved state is private to the authenticated user and toggles cleanly.');

    $pinAdd = $model->togglePinnedMessage($ctx177, $rootMessageId);
    $pinThread = $model->getThread($ctx177, $directThreadId);
    $unauthorizedPin = $model->togglePinnedMessage($ctx999, $rootMessageId);
    $pinRemove = $model->togglePinnedMessage($ctx177, $rootMessageId);
    pmsmsg_record($results, $passed, $failed, 'PIN_SCOPE_AUTHORIZATION', !empty($pinAdd['success'])
        && pmsmsg_has_message(is_array($pinThread['pinned_messages'] ?? null) ? $pinThread['pinned_messages'] : array(), $rootMessageId)
        && empty($unauthorizedPin['success']) && !empty($pinRemove['success']),
        'Pins are conversation-scoped; inaccessible users cannot manipulate them.');

    $invalidReminder = $model->setMessageReminder($ctx177, $rootMessageId, array('remind_at' => 'invalid', 'timezone' => 'UTC'));
    $reminder = $model->setMessageReminder($ctx177, $rootMessageId, array('remind_at' => gmdate('Y-m-d H:i:s', time() + 3600), 'timezone' => 'UTC'));
    $reminderId = (int) ($reminder['data']['reminder_id'] ?? 0);
    $reminderUpdate = $model->setMessageReminder($ctx177, $rootMessageId, array('remind_at' => gmdate('Y-m-d H:i:s', time() + 7200), 'timezone' => 'UTC'));
    $reminderList = $model->getMessageReminders($ctx177, 20);
    pmsmsg_record($results, $passed, $failed, 'REMINDER_CREATE_RESCHEDULE_LIST', (int) ($invalidReminder['data']['http_status'] ?? 0) === 422
        && $reminderId > 0 && (int) ($reminderUpdate['data']['reminder_id'] ?? 0) === $reminderId
        && pmsmsg_has_message($reminderList, $rootMessageId),
        'Reminder validation is 422; create, reschedule, and private list use one user/message record.');
    $reminderCancel = $model->cancelMessageReminder($ctx177, $reminderId);
    pmsmsg_record($results, $passed, $failed, 'REMINDER_CANCEL', !empty($reminderCancel['success'])
        && pmsmsg_scalar($db, 'SELECT COUNT(*) FROM pm_message_reminders WHERE id=' . $reminderId . " AND status='cancelled'") === 1,
        'Pending reminder cancels without affecting another user.');

    $invalidSchedule = $model->scheduleMessage($ctx177, array('thread_id' => $directThreadId, 'body' => 'invalid time', 'scheduled_for' => 'invalid', 'timezone' => 'UTC'));
    $scheduled = $model->scheduleMessage($ctx177, array(
        'thread_id' => $directThreadId,
        'body' => $marker . ' scheduled-cancel',
        'scheduled_for' => gmdate('Y-m-d H:i:s', time() + 7200),
        'timezone' => 'UTC',
    ));
    $scheduledId = (int) ($scheduled['data']['scheduled_message_id'] ?? 0);
    $scheduledUpdate = $model->updateScheduledMessage($ctx177, $scheduledId, array(
        'body' => $marker . ' scheduled-cancel-edited',
        'scheduled_for' => gmdate('Y-m-d H:i:s', time() + 10800),
        'timezone' => 'UTC',
    ));
    $scheduledCancel = $model->cancelScheduledMessage($ctx177, $scheduledId);
    pmsmsg_record($results, $passed, $failed, 'SCHEDULE_CREATE_EDIT_CANCEL', (int) ($invalidSchedule['data']['http_status'] ?? 0) === 422
        && $scheduledId > 0 && !empty($scheduledUpdate['success']) && !empty($scheduledCancel['success']),
        'Scheduled validation is 422; pending rows can be edited and cancelled by their sender.');

    $dueReminder = $model->setMessageReminder($ctx177, $rootMessageId, array('remind_at' => gmdate('Y-m-d H:i:s', time() + 3600), 'timezone' => 'UTC'));
    $dueReminderId = (int) ($dueReminder['data']['reminder_id'] ?? 0);
    $dueSchedule = $model->scheduleMessage($ctx177, array(
        'thread_id' => $directThreadId,
        'body' => $marker . ' scheduled-dispatch @[Violet Evergarden](user:184)',
        'scheduled_for' => gmdate('Y-m-d H:i:s', time() + 3600),
        'timezone' => 'UTC',
    ));
    $dueScheduleId = (int) ($dueSchedule['data']['scheduled_message_id'] ?? 0);
    $db->query("UPDATE pm_message_reminders SET remind_at_utc=UTC_TIMESTAMP()-INTERVAL 1 MINUTE WHERE id=" . $dueReminderId);
    $db->query("UPDATE pm_scheduled_messages SET scheduled_for_utc=UTC_TIMESTAMP()-INTERVAL 1 MINUTE WHERE id=" . $dueScheduleId);
    $dispatch = $model->dispatchDueMessaging(20);
    $sentSchedule = pmsmsg_one($db, 'SELECT status,sent_message_id FROM pm_scheduled_messages WHERE id=' . $dueScheduleId);
    $sentMessageId = (int) ($sentSchedule['sent_message_id'] ?? 0);
    $deliveryMention = $sentMessageId > 0
        ? pmsmsg_scalar($db, 'SELECT COUNT(*) FROM pm_message_mentions WHERE message_id=' . $sentMessageId . ' AND recipient_user_id=184')
        : 0;
    $reminderSent = pmsmsg_scalar($db, 'SELECT COUNT(*) FROM pm_message_reminders WHERE id=' . $dueReminderId . " AND status='sent'");
    pmsmsg_record($results, $passed, $failed, 'DISPATCH_DUE', (int) ($dispatch['scheduled_messages']['sent'] ?? 0) === 1
        && (int) ($dispatch['reminders']['triggered'] ?? 0) === 1 && (string) ($sentSchedule['status'] ?? '') === 'sent'
        && $sentMessageId > 0 && $deliveryMention === 1 && $reminderSent === 1,
        'Dispatcher atomically claims due rows, delivers a normal message with mentions/unread processing, and emits the reminder.');

    $workItem = pmsmsg_one($db, 'SELECT id FROM pm_work_items WHERE brand_id=1 AND project_id=1 AND deleted_at IS NULL ORDER BY id LIMIT 1');
    $workItemId = (int) ($workItem['id'] ?? 0);
    $shared = $workItemId > 0 ? (new ProjectManagementCollaborationService())->shareContext($ctx177, array(
        'context_type' => 'work_item',
        'context_id' => $workItemId,
        'destination_type' => 'thread',
        'destination_id' => $directThreadId,
        'note' => $marker . ' work-item-share',
    )) : array();
    $sharedMessageId = (int) ($shared['data']['message_id'] ?? 0);
    $referenceCount = $sharedMessageId > 0
        ? pmsmsg_scalar($db, 'SELECT COUNT(*) FROM pm_message_contexts WHERE message_id=' . $sharedMessageId . " AND context_type='work_item' AND context_id=" . $workItemId)
        : 0;
    $deepLink = $shared['data']['context']['deep_link'] ?? array();
    pmsmsg_record($results, $passed, $failed, 'PMS_WORK_ITEM_SHARE', !empty($shared['success']) && $sharedMessageId > 0
        && $referenceCount === 1 && is_array($deepLink) && (int) ($deepLink['context_id'] ?? 0) === $workItemId,
        'Work Item sharing stores a compact reference, returns a canonical deep-link contract, and reuses domain access checks.');

    $fixtureSource = tempnam(sys_get_temp_dir(), 'pmsmsg_');
    if ($fixtureSource === false || @file_put_contents($fixtureSource, 'PMS private attachment fixture ' . $marker) === false) {
        throw new RuntimeException('Unable to create attachment fixture.');
    }
    $storage = new ProjectManagementStorageService();
    $stored = $storage->storePrivateUploadedFile(new PmsMessagesFixtureUpload($fixtureSource), 177, 'messages', $directThreadId, 'attachments', $marker . '.txt');
    $storedPath = (string) ($stored['absolute_path'] ?? '');
    $attachment = $model->createAttachment($ctx177, $rootMessageId, array(
        'storage_reference' => (string) ($stored['storage_reference'] ?? ''),
        'file_name' => $marker . '.txt',
        'original_file_name' => 'runtime-fixture.txt',
        'mime_type' => 'text/plain',
        'extension' => 'txt',
        'file_size' => (int) @filesize($storedPath),
        'checksum_sha256' => (string) @hash_file('sha256', $storedPath),
    ));
    $attachmentId = (int) ($attachment['data']['attachment_id'] ?? 0);
    $authorizedAttachment = $attachmentId > 0 ? $model->getAttachment($ctx184, $attachmentId) : array();
    $unauthorizedAttachment = $attachmentId > 0 ? $model->getAttachment($ctx999, $attachmentId) : array();
    $docRoot = realpath($root);
    $privateRoot = realpath($storage->privateRoot());
    $outsideWebRoot = $docRoot !== false && $privateRoot !== false
        && stripos(rtrim($privateRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR, rtrim($docRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) !== 0;
    pmsmsg_record($results, $passed, $failed, 'ATTACHMENT_PRIVATE_AUTHORIZATION', !empty($attachment['success'])
        && strpos((string) ($stored['storage_reference'] ?? ''), 'private/users/177/pms/messages/') === 0
        && $outsideWebRoot && $storage->resolveExistingPath((string) ($stored['storage_reference'] ?? '')) === $storedPath
        && !empty($authorizedAttachment) && empty($unauthorizedAttachment),
        'New message bytes are outside the document root and remain available only after conversation authorization.');

    $deleted = $model->deleteMessage($ctx177, $replyId);
    $replyDeleted = pmsmsg_scalar($db, 'SELECT COUNT(*) FROM pm_messages WHERE id=' . $replyId . ' AND deleted_at IS NOT NULL');
    pmsmsg_record($results, $passed, $failed, 'DM_DELETE_OWN', !empty($deleted['success']) && $replyDeleted === 1,
        'The sender can soft-delete their own message and enhancement cleanup executes.');
} catch (Throwable $e) {
    pmsmsg_record($results, $passed, $failed, 'HARNESS_EXCEPTION', false,
        get_class($e) . ': ' . $e->getMessage());
} finally {
    if ($transactionOpen) {
        $db->rollback();
    }
    if ($createdDirectId > 0) {
        $db->query('DELETE FROM pm_message_thread_members WHERE brand_id=1 AND thread_id=' . $createdDirectId);
        $db->query('DELETE FROM pm_message_threads WHERE brand_id=1 AND id=' . $createdDirectId);
    }
    if ($storedPath !== '' && is_file($storedPath)) {
        @unlink($storedPath);
    }
    if ($fixtureSource !== '' && is_file($fixtureSource)) {
        @unlink($fixtureSource);
    }
}

echo PHP_EOL . 'SUMMARY pass=' . $passed . ' fail=' . $failed . PHP_EOL;
exit($failed === 0 ? 0 : 1);
