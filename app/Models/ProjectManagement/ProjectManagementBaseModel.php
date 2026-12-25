<?php

namespace App\Models\ProjectManagement;

use Config\ProjectManagement_Database;
use mysqli;
use RuntimeException;

/**
 * Shared mysqli helper layer for Project Management models.
 * Matches the existing HRMS low-level model style and keeps PMS database
 * access isolated from ERP/HRMS databases.
 *
 * PHP 7.4 compatible.
 */
class ProjectManagementBaseModel
{
    protected mysqli $db;

    protected array $pmTables = array(
        'templates'           => 'pm_templates',
        'projects'            => 'pm_projects',
        'project_members'     => 'pm_project_members',
        'project_plans'       => 'pm_project_plans',
        'people'              => 'pm_people',
        'teams'               => 'pm_teams',
        'team_members'        => 'pm_team_members',
        'resource_capacity_weeks' => 'pm_resource_capacity_weeks',
        'project_teams'       => 'pm_project_teams',
        'project_team_members' => 'pm_project_team_members',
        'work_items'          => 'pm_work_items',
        'work_item_relationships' => 'pm_work_item_relationships',
        'custom_field_definitions' => 'pm_custom_field_definitions',
        'custom_field_options' => 'pm_custom_field_options',
        'custom_field_values' => 'pm_custom_field_values',
        'checklists'          => 'pm_work_item_checklists',
        'acceptance_criteria' => 'pm_work_item_acceptance_criteria',
        'milestones'          => 'pm_milestones',
        'milestone_work_items' => 'pm_milestone_work_items',
        'meetings'            => 'pm_meetings',
        'meeting_attendees'   => 'pm_meeting_attendees',
        'meeting_actions'     => 'pm_meeting_action_items',
        'timesheets'          => 'pm_timesheets',
        'documents'           => 'pm_documents',
        'comments'            => 'pm_comments',
        'comment_mentions'    => 'pm_comment_mentions',
        'comment_attachments' => 'pm_comment_attachments',
        'comment_context_reads' => 'pm_comment_context_reads',
        'message_threads'     => 'pm_message_threads',
        'message_thread_members' => 'pm_message_thread_members',
        'messages'            => 'pm_messages',
        'message_attachments' => 'pm_message_attachments',
        'message_mentions'    => 'pm_message_mentions',
        'message_contexts'    => 'pm_message_contexts',
        'message_reactions'   => 'pm_message_reactions',
        'message_saves'       => 'pm_message_saves',
        'message_pins'        => 'pm_message_pins',
        'message_reminders'   => 'pm_message_reminders',
        'scheduled_messages'  => 'pm_scheduled_messages',
        'notifications'       => 'pm_notifications',
        'saved_views'         => 'pm_saved_views',
        'activity_logs'       => 'pm_activity_logs',
        'settings'            => 'pm_settings',
        'user_settings'       => 'pm_user_settings',
        'brand_template_settings' => 'pm_brand_template_settings',
        'project_configurations' => 'pm_project_configurations',
        'sprints'             => 'pm_sprints',
        'sprint_work_items'   => 'pm_sprint_work_items',
        'definition_of_done'  => 'pm_work_item_definition_of_done',
        'sprint_burndown'     => 'pm_sprint_burndown_snapshots',
        'releases'            => 'pm_releases',
        'release_work_items'  => 'pm_release_work_items',
        'project_roles'       => 'pm_project_roles',
        'project_role_permissions' => 'pm_project_role_permissions',
        'permission_audit_logs' => 'pm_permission_audit_logs',
    );

    public function __construct(?mysqli $db = null)
    {
        $this->db = $db instanceof mysqli ? $db : ProjectManagement_Database::connect();
    }

    protected function tableName(string $key): string
    {
        if (!isset($this->pmTables[$key])) {
            throw new RuntimeException('Unknown PMS table key: ' . $key);
        }

        return $this->pmTables[$key];
    }

    public function tableExists(string $table): bool
    {
        $table = trim((string) $table);
        if ($table === '') {
            return false;
        }

        // Query information_schema instead of preparing SHOW TABLES.
        // This works consistently across the MySQL versions used by the ERP/PMS stack.
        $stmt = $this->prepareAndExecute(
            'SELECT COUNT(*) AS table_count FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            array($table)
        );
        if (!$stmt) {
            return false;
        }

        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        return (int) ($row['table_count'] ?? 0) > 0;
    }

    protected function fetchAll(string $sql, array $params = array()): array
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return array();
        }

        $result = $stmt->get_result();
        if (!$result) {
            $error = $stmt->error !== '' ? $stmt->error : $this->db->error;
            $stmt->close();
            log_message('error', 'PMS SQL result failed: ' . $error . ' SQL: ' . $sql);
            throw new RuntimeException('PMS database query failed while reading results: ' . ($error !== '' ? $error : 'Unknown database error.'));
        }

        $rows = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return is_array($rows) ? $rows : array();
    }

    protected function fetchOne(string $sql, array $params = array()): array
    {
        $rows = $this->fetchAll($sql, $params);
        return $rows[0] ?? array();
    }

    protected function scalar(string $sql, array $params = array(), $default = 0)
    {
        $row = $this->fetchOne($sql, $params);
        if (empty($row)) {
            return $default;
        }

        $values = array_values($row);
        return $values[0] ?? $default;
    }

    protected function executeStatement(string $sql, array $params = array()): bool
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return false;
        }

        $ok = $stmt->affected_rows >= 0;
        $stmt->close();

        return $ok;
    }

    /**
     * Row count actually changed by a write. Required for conditional claims
     * (UPDATE ... WHERE status=?) where "statement ran" is not the same as
     * "this worker/request won the row". Returns -1 when the statement failed.
     */
    protected function executeAffected(string $sql, array $params = array()): int
    {
        $stmt = $this->prepareAndExecute($sql, $params);
        if (!$stmt) {
            return -1;
        }

        $affected = (int) $stmt->affected_rows;
        $stmt->close();

        return $affected;
    }

    protected function insertRow(string $table, array $data): int
    {
        if (empty($data)) {
            return 0;
        }

        $columns = array_keys($data);
        $placeholders = array_fill(0, count($columns), '?');
        $sql = 'INSERT INTO ' . $table . ' (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $placeholders) . ')';

        $stmt = $this->prepareAndExecute($sql, array_values($data));
        if (!$stmt) {
            return 0;
        }

        $insertId = (int) $this->db->insert_id;
        $stmt->close();

        return $insertId;
    }

    protected function updateRows(string $table, array $data, array $where): bool
    {
        if (empty($data) || empty($where)) {
            return false;
        }

        $setParts = array();
        foreach (array_keys($data) as $column) {
            $setParts[] = '`' . $column . '` = ?';
        }

        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = '`' . $column . '` = ?';
        }

        $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $setParts) . ' WHERE ' . implode(' AND ', $whereParts);

        return $this->executeStatement($sql, array_merge(array_values($data), array_values($where)));
    }

    protected function deleteRows(string $table, array $where): bool
    {
        if (empty($where)) {
            return false;
        }

        $whereParts = array();
        foreach (array_keys($where) as $column) {
            $whereParts[] = '`' . $column . '` = ?';
        }

        $sql = 'DELETE FROM ' . $table . ' WHERE ' . implode(' AND ', $whereParts);
        return $this->executeStatement($sql, array_values($where));
    }

    protected function prepareAndExecute(string $sql, array $params = array())
    {
        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            $error = $this->db->error !== '' ? $this->db->error : 'Unknown database prepare error.';
            log_message('error', 'PMS SQL prepare failed: ' . $error . ' SQL: ' . $sql);
            throw new RuntimeException('PMS database query failed during prepare: ' . $error);
        }

        if (!empty($params)) {
            $types = $this->getParamTypes($params);
            if (!$stmt->bind_param($types, ...$params)) {
                $error = $stmt->error !== '' ? $stmt->error : 'Unable to bind database parameters.';
                log_message('error', 'PMS SQL bind failed: ' . $error . ' SQL: ' . $sql);
                $stmt->close();
                throw new RuntimeException('PMS database query failed while binding parameters: ' . $error);
            }
        }

        if (!$stmt->execute()) {
            $error = $stmt->error !== '' ? $stmt->error : 'Unknown database execution error.';
            log_message('error', 'PMS SQL execute failed: ' . $error . ' SQL: ' . $sql);
            $stmt->close();
            throw new RuntimeException('PMS database query failed during execution: ' . $error);
        }

        return $stmt;
    }

    protected function getParamTypes(array $params): string
    {
        $types = '';

        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }

        return $types;
    }

    /** @var \DateTimeZone|null */
    private static $pmsClockZone = null;

    /**
     * PMS reads and writes every date through the PMS connection, whose session
     * timezone is pinned by Config\ProjectManagement_Database. The PHP-side clock
     * must match it: SQL predicates use CURDATE()/NOW() on that session while PHP
     * derived flags (overdue, this-week, day boundaries) used the framework's
     * application timezone, so the two disagreed by the offset between them for
     * part of every day. Falling back to the app timezone keeps this safe if the
     * configured value is ever unparseable.
     */
    private function pmsClockZone(): \DateTimeZone
    {
        if (self::$pmsClockZone instanceof \DateTimeZone) {
            return self::$pmsClockZone;
        }

        $configured = '';
        if (class_exists('\Config\ProjectManagement_Database') && method_exists('\Config\ProjectManagement_Database', 'timezone')) {
            $configured = trim((string) \Config\ProjectManagement_Database::timezone());
        }

        $zone = null;
        if ($configured !== '') {
            try {
                $zone = new \DateTimeZone($configured);
            } catch (\Throwable $e) {
                $zone = null;
            }
        }
        if (!$zone instanceof \DateTimeZone) {
            $zone = new \DateTimeZone(date_default_timezone_get());
        }

        self::$pmsClockZone = $zone;
        return self::$pmsClockZone;
    }

    protected function pmsClock(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('now', $this->pmsClockZone());
    }

    protected function now(): string
    {
        return $this->pmsClock()->format('Y-m-d H:i:s');
    }

    protected function today(): string
    {
        return $this->pmsClock()->format('Y-m-d');
    }

    protected function safeLimit($limit, int $default = 50, int $max = 250): int
    {
        $limit = (int) $limit;
        if ($limit <= 0) {
            return $default;
        }

        return min($limit, $max);
    }

    protected function safeInt($value, int $default = 0): int
    {
        if (is_numeric($value)) {
            return (int) $value;
        }

        return $default;
    }

    protected function safeString($value): string
    {
        return trim((string) $value);
    }

    protected function nullIfEmpty($value): ?string
    {
        $value = trim((string) $value);
        return $value !== '' ? $value : null;
    }

    protected function clampInt($value, int $min, int $max, int $default): int
    {
        $value = is_numeric($value) ? (int) $value : $default;
        if ($value < $min) {
            return $min;
        }
        if ($value > $max) {
            return $max;
        }

        return $value;
    }

    protected function jsonEncode($value): string
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($json) ? $json : '[]';
    }

    protected function jsonDecode($value): array
    {
        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function formatDateLabel($date): string
    {
        if (empty($date)) {
            return 'Not set';
        }

        $timestamp = strtotime((string) $date);
        if (!$timestamp) {
            return (string) $date;
        }

        return date('d M', $timestamp);
    }

    protected function beginTransaction(): void
    {
        if (!$this->db->begin_transaction()) {
            throw new RuntimeException('PMS database transaction could not be started: ' . ($this->db->error !== '' ? $this->db->error : 'Unknown database error.'));
        }
    }

    protected function commit(): void
    {
        if (!$this->db->commit()) {
            throw new RuntimeException('PMS database transaction could not be committed: ' . ($this->db->error !== '' ? $this->db->error : 'Unknown database error.'));
        }
    }

    protected function rollback(): void
    {
        if (!$this->db->rollback()) {
            log_message('error', 'PMS database transaction rollback failed: ' . ($this->db->error !== '' ? $this->db->error : 'Unknown database error.'));
        }
    }
}
