<?php

/**
 * Read-only Central Messaging Build 01 integration audit.
 *
 * This script never creates, updates, or deletes data.
 * PHP 7.4 compatible.
 */

$root = dirname(__DIR__, 2);
if (!defined('FCPATH')) {
    define('FCPATH', $root . DIRECTORY_SEPARATOR);
}
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

use Config\Messaging\Database;

$required = array(
    'msg_directory_profiles',
    'msg_conversations',
    'msg_conversation_members',
    'msg_messages',
    'msg_message_attachments',
    'msg_message_reactions',
    'msg_invitations',
);

$expectedColumns = array(
    'msg_directory_profiles' => array('brand_id', 'factor_user_id', 'display_name', 'status', 'can_message'),
    'msg_conversations' => array('id', 'brand_id', 'thread_type', 'direct_key', 'created_by_factor_user_id', 'status'),
    'msg_conversation_members' => array('brand_id', 'thread_id', 'factor_user_id', 'status', 'last_read_message_id'),
    'msg_messages' => array('id', 'brand_id', 'thread_id', 'sender_factor_user_id', 'body', 'created_at'),
    'msg_message_attachments' => array('brand_id', 'thread_id', 'message_id', 'file_path'),
    'msg_message_reactions' => array('brand_id', 'message_id', 'factor_user_id', 'reaction'),
    'msg_invitations' => array('brand_id'),
);

$pass = 0;
$fail = 0;
function messagingAuditCheck(string $name, bool $ok, string $detail = ''): void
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

try {
    $db = Database::connect();
    messagingAuditCheck('MESSAGING_DB_CONNECT', true, Database::databaseName());

    $schema = $db->real_escape_string(Database::databaseName());
    $result = $db->query("SELECT TABLE_NAME,COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='{$schema}' ORDER BY TABLE_NAME,ORDINAL_POSITION");
    $columns = array();
    while ($row = $result->fetch_assoc()) {
        $columns[(string) $row['TABLE_NAME']][] = (string) $row['COLUMN_NAME'];
    }
    $result->free();
    echo '[INFO] TABLES ' . implode(',', array_keys($columns)) . PHP_EOL;
    if (in_array('--verbose', $argv, true)) {
        foreach ($columns as $tableName => $tableColumns) {
            echo '[INFO] COLUMNS ' . $tableName . ' ' . implode(',', $tableColumns) . PHP_EOL;
        }
    }

    foreach ($required as $table) {
        if ($table === 'msg_invitations' && !isset($columns[$table])) {
            echo '[INFO] MSG_INVITATIONS Pending conversation membership is the active Build 01 invitation store.' . PHP_EOL;
            continue;
        }
        messagingAuditCheck('TABLE_' . strtoupper($table), isset($columns[$table]));
        foreach ($expectedColumns[$table] as $column) {
            messagingAuditCheck(
                'COLUMN_' . strtoupper($table . '_' . $column),
                isset($columns[$table]) && in_array($column, $columns[$table], true)
            );
        }
    }

    $indexResult = $db->query("SELECT INDEX_NAME,GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) columns_list,NON_UNIQUE
        FROM INFORMATION_SCHEMA.STATISTICS
        WHERE TABLE_SCHEMA='{$schema}' AND TABLE_NAME='msg_conversations'
        GROUP BY INDEX_NAME,NON_UNIQUE");
    $hasDirectUnique = false;
    while ($index = $indexResult->fetch_assoc()) {
        if ((int) $index['NON_UNIQUE'] === 0 && (string) $index['columns_list'] === 'brand_id,direct_key') {
            $hasDirectUnique = true;
        }
    }
    $indexResult->free();
    messagingAuditCheck('UNIQUE_BRAND_DIRECT_KEY', $hasDirectUnique);

    $directoryResult = $db->query("SELECT brand_id,factor_user_id,display_name FROM msg_directory_profiles
        WHERE status='active' AND can_message=1 ORDER BY brand_id,factor_user_id LIMIT 20");
    $directory = array();
    while ($profile = $directoryResult->fetch_assoc()) {
        $directory[] = array(
            'brand_id' => (int) $profile['brand_id'],
            'factor_user_id' => (int) $profile['factor_user_id'],
            'display_name' => (string) $profile['display_name'],
        );
    }
    $directoryResult->free();
    echo '[INFO] ACTIVE_DIRECTORY ' . json_encode($directory, JSON_UNESCAPED_SLASHES) . PHP_EOL;

    $group = \Config\Database::connect('messaging_db', false);
    $groupRow = $group->query('SELECT DATABASE() AS schema_name')->getRowArray();
    messagingAuditCheck(
        'CI_GROUP_MESSAGING_DB',
        strtolower((string) ($groupRow['schema_name'] ?? '')) === strtolower(Database::databaseName()),
        (string) ($groupRow['schema_name'] ?? '')
    );
    $group->close();

    $controller = new ReflectionClass(\Api\V1\Messaging\MessagingApiController::class);
    foreach (array(
        'health','init','searchUsers','threads','thread','startDirect','startGroup',
        'groupMembers','acceptThread','declineThread','send','markRead','threadRead',
        'editMessage','deleteMessage','toggleReaction','updateThreadFlags','renameGroup',
        'addGroupMembers','removeGroupMember','leaveGroup','searchConversations',
        'searchInThread','downloadAttachment'
    ) as $method) {
        messagingAuditCheck('CONTROLLER_METHOD_' . strtoupper($method), $controller->hasMethod($method));
    }

    $model = new ReflectionClass(\App\Models\Messaging\MessageModel::class);
    foreach (array(
        'getInitialData','searchUsers','getThreads','getThread','getMessages',
        'startDirectThread','sendMessage','markThreadRead','canAccessThread','canSendInThread'
    ) as $method) {
        messagingAuditCheck('MODEL_METHOD_' . strtoupper($method), $model->hasMethod($method));
    }
} catch (Throwable $e) {
    messagingAuditCheck('MESSAGING_DB_CONNECT', false, $e->getMessage());
}

echo json_encode(array('PASS' => $pass, 'FAIL' => $fail), JSON_UNESCAPED_SLASHES) . PHP_EOL;
exit($fail > 0 ? 1 : 0);
