<?php

namespace App\Models\HRMS;

/**
 * HRMS Announcement Model
 *
 * Announcement scopes:
 * - all         => every active can-login user in the brand
 * - department  => users matching department_id in scope_ids
 * - designation => users matching designation_id in scope_ids
 * - branch      => users matching branch_id in scope_ids
 *
 * PHP 7.4 compatible.
 */
class HRMSAnnouncementModel extends HRMSBaseModel
{
    public function __construct()
    {
        parent::__construct();

        $this->hrmsTables['announcements']      = 'hrms_announcements';
        $this->hrmsTables['announcement_reads'] = 'hrms_announcement_reads';
        $this->hrmsTables['user_settings']      = 'hrms_user_settings';
    }

    public function getScopeData($brandId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array('departments' => array(), 'designations' => array(), 'branches' => array());
        }

        $deptTable   = $this->tableName('departments');
        $desigTable  = $this->tableName('designations');
        $branchTable = $this->tableName('branches');

        $departments = $this->fetchAll(
            "SELECT id, department_name AS name
               FROM {$deptTable}
              WHERE brand_id = ?
              ORDER BY department_name ASC",
            array($brandId)
        ) ?: array();

        $designations = $this->fetchAll(
            "SELECT id, designation_name AS name
               FROM {$desigTable}
              WHERE brand_id = ?
              ORDER BY designation_name ASC",
            array($brandId)
        ) ?: array();

        $branches = $this->fetchAll(
            "SELECT id, branch_name AS name
               FROM {$branchTable}
              WHERE brand_id = ?
              ORDER BY branch_name ASC",
            array($brandId)
        ) ?: array();

        return array(
            'departments'  => array_values($departments),
            'designations' => array_values($designations),
            'branches'     => array_values($branches),
        );
    }

    public function createAnnouncement($brandId, int $userId, array $data): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return array('success' => false, 'message' => 'Invalid request.');
        }

        $title     = trim((string) ($data['title'] ?? ''));
        $body      = trim((string) ($data['body'] ?? ''));
        $scopeType = (string) ($data['scope_type'] ?? 'all');
        $isPinned  = !empty($data['is_pinned']) ? 1 : 0;
        $expiresAt = trim((string) ($data['expires_at'] ?? ''));

        $rawIds   = $data['scope_ids'] ?? array();
        $scopeIds = array_values(array_filter(array_map('intval', (array) $rawIds), function ($value) {
            return $value > 0;
        }));

        if ($title === '') {
            return array('success' => false, 'message' => 'Please enter a title.');
        }

        if ($body === '') {
            return array('success' => false, 'message' => 'Please enter a message.');
        }

        if (!in_array($scopeType, array('all', 'department', 'designation', 'branch'), true)) {
            $scopeType = 'all';
        }

        if ($scopeType !== 'all' && empty($scopeIds)) {
            return array('success' => false, 'message' => 'Please select at least one ' . $scopeType . '.');
        }

        $expiresAtValue = null;
        if ($expiresAt !== '') {
            $timestamp = strtotime($expiresAt);
            if ($timestamp && $timestamp > time()) {
                $expiresAtValue = date('Y-m-d H:i:s', $timestamp);
            }
        }

        $totalRecipients = $this->computeRecipients($brandId, $scopeType, $scopeIds);
        $annTable = $this->tableName('announcements');

        $announcementId = $this->insertRow($annTable, array(
            'brand_id'           => $brandId,
            'title'              => $title,
            'body'               => $body,
            'scope_type'         => $scopeType,
            'scope_ids'          => $scopeType !== 'all' ? json_encode(array_values($scopeIds)) : null,
            'created_by_user_id' => $userId,
            'is_pinned'          => $isPinned,
            'expires_at'         => $expiresAtValue,
            'total_recipients'   => $totalRecipients,
            'read_count'         => 0,
            'status'             => 'active',
            'created_at'         => $this->now(),
            'updated_at'         => null,
        ));

        if ($announcementId <= 0) {
            return array('success' => false, 'message' => 'Unable to save announcement.');
        }

        return array(
            'success'         => true,
            'message'         => 'Announcement sent.',
            'announcement_id' => $announcementId,
        );
    }

    public function getAnnouncements($brandId, int $userId, int $limit = 80): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return array();
        }

        $limit = $this->safeLimit($limit, 80, 200);

        $userTable = $this->tableName('users');
        $userRow = $this->fetchOne(
            "SELECT department_id, designation_id, branch_id
               FROM {$userTable}
              WHERE brand_id = ? AND id = ? LIMIT 1",
            array($brandId, $userId)
        );

        $deptId   = (int) ($userRow['department_id'] ?? 0);
        $desigId  = (int) ($userRow['designation_id'] ?? 0);
        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($userRow['branch_id'] ?? '');

        $scopeParts  = array("a.scope_type = 'all'");
        $scopeParams = array();

        if ($deptId > 0) {
            $scopeParts[]  = "(a.scope_type = 'department' AND JSON_CONTAINS(a.scope_ids, ?))";
            $scopeParams[] = json_encode($deptId);
        }
        if ($desigId > 0) {
            $scopeParts[]  = "(a.scope_type = 'designation' AND JSON_CONTAINS(a.scope_ids, ?))";
            $scopeParams[] = json_encode($desigId);
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '') {
            $scopeParts[]  = "(a.scope_type = 'branch' AND JSON_CONTAINS(a.scope_ids, ?))";
            $scopeParams[] = json_encode($branchId);
        }

        $scopeCondition = '(' . implode(' OR ', $scopeParts) . ')';

        $annTable      = $this->tableName('announcements');
        $readsTable    = $this->tableName('announcement_reads');
        $settingsTable = $this->tableName('user_settings');

        $params = array_merge(array($userId, $brandId), $scopeParams);

        $rows = $this->fetchAll(
            "
            SELECT
                a.id,
                a.brand_id,
                a.title,
                a.body,
                a.scope_type,
                a.scope_ids,
                a.created_by_user_id,
                a.is_pinned,
                a.expires_at,
                a.total_recipients,
                a.read_count,
                a.status,
                a.created_at,
                u.display_name AS creator_name,
                us.profile_photo_path AS creator_photo,
                r.id AS read_id,
                r.read_at
            FROM {$annTable} a
            LEFT JOIN {$userTable} u
                ON u.id = a.created_by_user_id
               AND u.brand_id = a.brand_id
            LEFT JOIN {$settingsTable} us
                ON us.user_id = u.id
               AND us.brand_id = u.brand_id
            LEFT JOIN {$readsTable} r
                ON r.announcement_id = a.id
               AND r.brand_id = a.brand_id
               AND r.user_id = ?
            WHERE a.brand_id = ?
              AND a.status = 'active'
              AND (a.expires_at IS NULL OR a.expires_at > NOW())
              AND {$scopeCondition}
            ORDER BY a.is_pinned DESC, a.created_at DESC
            LIMIT {$limit}
            ",
            $params
        );

        $announcements = array();
        foreach ((array) $rows as $row) {
            $announcements[] = $this->mapAnnouncementRow($row);
        }

        return $announcements;
    }

    public function getCounts($brandId, int $userId): array
    {
        $announcements = $this->getAnnouncements($brandId, $userId, 200);
        $unread = 0;

        foreach ($announcements as $announcement) {
            if (empty($announcement['is_read'])) {
                $unread++;
            }
        }

        return array(
            'unread' => $unread,
            'total'  => count($announcements),
        );
    }

    public function markRead($brandId, int $userId, int $announcementId): bool
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0 || $announcementId <= 0) {
            return false;
        }

        $readsTable = $this->tableName('announcement_reads');
        $annTable   = $this->tableName('announcements');

        $existing = $this->fetchOne(
            "SELECT id
               FROM {$readsTable}
              WHERE brand_id = ? AND announcement_id = ? AND user_id = ?
              LIMIT 1",
            array($brandId, $announcementId, $userId)
        );

        if (!empty($existing['id'])) {
            return true;
        }

        $readId = $this->insertRow($readsTable, array(
            'brand_id'        => $brandId,
            'announcement_id' => $announcementId,
            'user_id'         => $userId,
            'read_at'         => $this->now(),
        ));

        if ($readId > 0) {
            $this->executeStatement(
                "UPDATE {$annTable}
                    SET read_count = read_count + 1,
                        updated_at = ?
                  WHERE brand_id = ? AND id = ?",
                array($this->now(), $brandId, $announcementId)
            );
            return true;
        }

        return false;
    }

    private function computeRecipients($brandId, string $scopeType, array $scopeIds): int
    {
        $userTable = $this->tableName('users');

        if ($scopeType === 'all') {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS cnt
                   FROM {$userTable}
                  WHERE brand_id = ?
                    AND status = 'active'
                    AND can_login = 1",
                array($brandId)
            );
            return (int) ($row['cnt'] ?? 0);
        }

        if (empty($scopeIds)) {
            return 0;
        }

        $column = ($scopeType === 'department') ? 'department_id' : (($scopeType === 'designation') ? 'designation_id' : 'branch_id');
        $placeholders = implode(',', array_fill(0, count($scopeIds), '?'));
        $params = array_merge(array($brandId), $scopeIds);

        $row = $this->fetchOne(
            "SELECT COUNT(*) AS cnt
               FROM {$userTable}
              WHERE brand_id = ?
                AND status = 'active'
                AND can_login = 1
                AND {$column} IN ({$placeholders})",
            $params
        );

        return (int) ($row['cnt'] ?? 0);
    }

    private function mapAnnouncementRow(array $row): array
    {
        $scopeIds = array();
        $rawIds = (string) ($row['scope_ids'] ?? '');
        if ($rawIds !== '' && $rawIds !== 'null') {
            $decoded = json_decode($rawIds, true);
            if (is_array($decoded)) {
                $scopeIds = array_map('intval', $decoded);
            }
        }

        $scopeType = (string) ($row['scope_type'] ?? 'all');
        $createdAt = (string) ($row['created_at'] ?? '');
        $readCount = (int) ($row['read_count'] ?? 0);
        $totalRecipients = (int) ($row['total_recipients'] ?? 0);

        return array(
            'id'                 => (int) ($row['id'] ?? 0),
            'title'              => (string) ($row['title'] ?? ''),
            'body'               => (string) ($row['body'] ?? ''),
            'scope_type'         => $scopeType,
            'scope_ids'          => $scopeIds,
            'scope_label'        => $this->buildScopeLabel($scopeType),
            'created_by_user_id' => (int) ($row['created_by_user_id'] ?? 0),
            'creator_name'       => (string) ($row['creator_name'] ?? 'Admin'),
            'creator_photo'      => (string) ($row['creator_photo'] ?? ''),
            'is_pinned'          => (int) ($row['is_pinned'] ?? 0),
            'expires_at'         => (string) ($row['expires_at'] ?? ''),
            'total_recipients'   => $totalRecipients,
            'read_count'         => $readCount,
            'read_percent'       => $totalRecipients > 0 ? round(($readCount / $totalRecipients) * 100, 1) : 0,
            'created_at'         => $createdAt,
            'created_label'      => $this->formatRelativeTime($createdAt),
            'created_date'       => $this->formatDate($createdAt),
            'is_read'            => !empty($row['read_id']),
        );
    }

    private function buildScopeLabel(string $scopeType): string
    {
        $labels = array(
            'all'         => 'All employees',
            'department'  => 'By department',
            'designation' => 'By designation',
            'branch'      => 'By branch',
        );
        return $labels[$scopeType] ?? 'All employees';
    }

    private function formatRelativeTime(string $dateTime): string
    {
        if ($dateTime === '') return '';
        $timestamp = strtotime($dateTime);
        if (!$timestamp) return '';

        $diff = time() - $timestamp;
        if ($diff < 60) return 'Just now';
        if ($diff < 3600) return floor($diff / 60) . 'm ago';
        if ($diff < 86400) return floor($diff / 3600) . 'h ago';
        if ($diff < 172800) return 'Yesterday';
        return date('M d', $timestamp);
    }

    private function formatAnnouncementDate(string $dateTime): string
    {
        $timestamp = strtotime($dateTime);
        return $timestamp ? date('M d, Y', $timestamp) : '';
    }
}
