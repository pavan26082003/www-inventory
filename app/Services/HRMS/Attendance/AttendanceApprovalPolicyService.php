<?php

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSOrganizationModel;

/**
 * Request-type approval policies stored as org rules (request_approval_policy).
 */
class AttendanceApprovalPolicyService extends HRMSOrganizationModel
{
    /** @var array<string,string> */
    private static $requestMap = array(
        'leave' => 'leave',
        'work_from_home' => 'wfh',
        'wfh' => 'wfh',
        'attendance_correction' => 'attendance_correction',
        'missing_punch' => 'missing_punch',
        'overtime' => 'overtime',
        'self_attendance_review' => 'self_attendance_review',
    );

    /**
     * @return array<int,array<string,mixed>>
     */
    public function listPolicies($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        return $this->getRules($brandId, array('request_approval_policy'));
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function savePolicy($brandId, array $payload, int $actorId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $config = $this->normalizePolicyConfig($payload['config'] ?? $payload);
        if (($payload['status'] ?? 'draft') === 'active') throw new \RuntimeException('Custom reviewer routing is not available for activation in this release.');
        $status = 'draft';
        $ruleId = (int) ($payload['id'] ?? ($payload['rule_id'] ?? 0));
        $ruleSetId = 0;
        if ($ruleId > 0) {
            $existing = $this->getRuleById($brandId, $ruleId);
            if (empty($existing) || ($existing['rule_type'] ?? '') !== 'request_approval_policy' || ($existing['status'] ?? '') !== 'draft') throw new \RuntimeException('Select an existing approval draft.');
            $ruleSetId = (int) $existing['rule_set_id'];
            $set = $this->getRuleSetById($brandId, $ruleSetId);
            if (($set['scope_type'] ?? '') !== 'company' || ($set['status'] ?? '') !== 'draft') throw new \RuntimeException('Only company approval drafts can be edited in this release.');
            $old = $this->decodeJson($existing['config_json'] ?? '{}');
            if (!empty($old['_template_id'])) $config['_template_id'] = $old['_template_id'];
            $config['_origin'] = 'customized';
            $payload['rule_code'] = $existing['rule_code'];
        }
        if ($ruleSetId <= 0) {
            $ruleSetId = $this->saveRuleSet($brandId, array(
                'rule_set_name' => $this->safeString($payload['rule_name'] ?? 'Request Approval') . ' · Company',
                'scope_type' => $payload['scope_type'] ?? 'company',
                'effective_from' => $this->validDateOrToday($payload['effective_from'] ?? null),
                'status' => $status === 'active' ? 'active' : 'draft',
            ), $actorId);
        }
        $savedId = parent::saveRule($brandId, array(
            'id' => $ruleId,
            'rule_set_id' => $ruleSetId,
            'rule_type' => 'request_approval_policy',
            'rule_name' => $this->safeString($payload['rule_name'] ?? 'Request approval policy'),
            'rule_code' => $this->safeString($payload['rule_code'] ?? ''),
            'config' => $config,
            'status' => $status,
        ), $actorId);
        if ($savedId <= 0) {
            throw new \RuntimeException('Unable to save approval policy.');
        }
        return array('rule_id' => $savedId, 'rule_set_id' => $ruleSetId);
    }

    /**
     * @return array<string,mixed>
     */
    public function resolveForRequest($brandId, int $userId, string $requestType, string $date): array
    {
        // Drafts must never affect live requests. Custom routing awaits end-to-end enforcement.
        return array();
    }

    /**
     * @param array<string,mixed> $policy
     * @return array<string,mixed>
     */
    public function resolveReviewers($brandId, int $userId, array $policy): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $cfg = is_array($policy['policy'] ?? null) ? $policy['policy'] : $policy;
        $role = (string) ($cfg['reviewer_role'] ?? 'reporting_manager');
        $fallback = (string) ($cfg['fallback_reviewer_role'] ?? 'hr_admin');
        $allowSelf = !empty($cfg['allow_self_approval']);
        $primary = $this->resolveRoleUserId($brandId, $userId, $role);
        if ($primary <= 0 || (!$allowSelf && $primary === $userId)) {
            $primary = $this->resolveRoleUserId($brandId, $userId, $fallback);
        }
        if (!$allowSelf && $primary === $userId) {
            $primary = 0;
        }
        return array(
            'primary_reviewer_user_id' => $primary > 0 ? $primary : null,
            'reviewer_role' => $role,
            'fallback_reviewer_role' => $fallback,
        );
    }

    /**
     * @param array<string,mixed> $policy
     * @param array<string,mixed> $requestInput
     * @return array<string,mixed>
     */
    public function validateRequestAgainstPolicy(array $policy, array $requestInput): array
    {
        $cfg = is_array($policy['policy'] ?? null) ? $policy['policy'] : $policy;
        $requestDate = $this->safeDate($requestInput['from_date'] ?? ($requestInput['attendance_date'] ?? ($requestInput['overtime_date'] ?? null)));
        $today = date('Y-m-d');
        if ($requestDate === null) {
            $requestDate = $today;
        }
        $notice = (int) ($cfg['minimum_notice_days'] ?? 0);
        if ($notice > 0) {
            $minDate = date('Y-m-d', strtotime($today . ' +' . $notice . ' days'));
            if ($requestDate < $minDate) {
                return array('valid' => false, 'message' => 'This request requires at least ' . $notice . ' day(s) advance notice.');
            }
        }
        $retro = (int) ($cfg['maximum_retroactive_days'] ?? 0);
        if ($retro >= 0 && $requestDate < $today) {
            $earliest = date('Y-m-d', strtotime($today . ' -' . $retro . ' days'));
            if ($requestDate < $earliest) {
                return array('valid' => false, 'message' => 'Retroactive requests beyond ' . $retro . ' day(s) are not allowed.');
            }
        }
        if (!empty($cfg['require_evidence']) && trim((string) ($requestInput['attachment_note'] ?? '')) === '') {
            return array('valid' => false, 'message' => 'Supporting evidence is required for this request type.');
        }
        if (!empty($cfg['require_reason']) && trim((string) ($requestInput['description'] ?? ($requestInput['reason'] ?? ''))) === '') {
            return array('valid' => false, 'message' => 'A reason is required for this request type.');
        }
        return array('valid' => true, 'message' => '');
    }

    /**
     * @param array<string,mixed> $config
     * @return array<string,mixed>
     */
    private function normalizePolicyConfig(array $config): array
    {
        return array(
            'request_type' => strtolower(trim((string) ($config['request_type'] ?? ''))),
            'reviewer_role' => strtolower(trim((string) ($config['reviewer_role'] ?? 'reporting_manager'))),
            'fallback_reviewer_role' => strtolower(trim((string) ($config['fallback_reviewer_role'] ?? 'hr_admin'))),
            'approval_levels' => max(1, (int) ($config['approval_levels'] ?? 1)),
            'require_reason' => !empty($config['require_reason']) ? 1 : 0,
            'require_evidence' => !empty($config['require_evidence']) ? 1 : 0,
            'minimum_notice_days' => max(0, (int) ($config['minimum_notice_days'] ?? 0)),
            'maximum_retroactive_days' => max(0, (int) ($config['maximum_retroactive_days'] ?? 0)),
            'allow_self_approval' => !empty($config['allow_self_approval']) ? 1 : 0,
            'action_after_approval' => strtolower(trim((string) ($config['action_after_approval'] ?? 'apply_attendance'))),
        );
    }

    private function resolveRoleUserId($brandId, int $userId, string $role): int
    {
        $role = strtolower(trim($role));
        if ($role === 'reporting_manager') {
            $id = $this->reportingManagerUserId($brandId, $userId);
            return $id > 0 ? $id : 0;
        }
        if ($role === 'department_head') {
            return $this->departmentHeadUserId($brandId, $userId);
        }
        if ($role === 'hr_admin' || $role === 'hrms_role') {
            return $this->hrReviewerUserId($brandId, $userId);
        }
        return 0;
    }

    private function reportingManagerUserId($brandId, int $userId): int
    {
        if ($this->tableExists('hrms_employee_job_assignments')) {
            $row = $this->fetchOne(
                "SELECT reports_to_user_id FROM hrms_employee_job_assignments
                 WHERE brand_id = ? AND user_id = ? AND status = 'active'
                 ORDER BY effective_from DESC, id DESC LIMIT 1",
                array($brandId, $userId)
            );
            $managerId = (int) ($row['reports_to_user_id'] ?? 0);
            if ($managerId > 0) {
                return $managerId;
            }
        }
        $row = $this->fetchOne(
            "SELECT d.manager_user_id FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = u.brand_id
             WHERE u.brand_id = ? AND u.id = ? LIMIT 1",
            array($brandId, $userId)
        );
        return (int) ($row['manager_user_id'] ?? 0);
    }

    private function departmentHeadUserId($brandId, int $userId): int
    {
        $row = $this->fetchOne(
            "SELECT d.manager_user_id FROM hrms_users u
             INNER JOIN hrms_departments d ON d.id = u.department_id AND d.brand_id = u.brand_id
             WHERE u.brand_id = ? AND u.id = ? LIMIT 1",
            array($brandId, $userId)
        );
        return (int) ($row['manager_user_id'] ?? 0);
    }

    private function hrReviewerUserId($brandId, int $excludeUserId): int
    {
        $usersTable = $this->tableName('users');
        $row = $this->fetchOne(
            "SELECT u.id FROM {$usersTable} u
             WHERE u.brand_id = ? AND u.status = 'active' AND u.id <> ?
             ORDER BY u.id ASC LIMIT 20",
            array($brandId, $excludeUserId)
        );
        if (empty($row)) {
            return 0;
        }
        foreach ($this->fetchAll(
            "SELECT u.id FROM {$usersTable} u
             INNER JOIN hrms_user_roles ur ON ur.user_id = u.id AND ur.brand_id = u.brand_id
             INNER JOIN hrms_role_permissions rp ON rp.role_id = ur.role_id
             INNER JOIN hrms_permissions p ON p.id = rp.permission_id
             WHERE u.brand_id = ? AND u.status = 'active' AND u.id <> ?
               AND p.permission_key IN ('organization_rules.manage', '*')
             LIMIT 1",
            array($brandId, $excludeUserId)
        ) as $hr) {
            return (int) ($hr['id'] ?? 0);
        }
        return (int) ($row['id'] ?? 0);
    }

    private function safeDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($dt && $dt->format('Y-m-d') === $value) ? $value : null;
    }

    private function tableExists(string $table): bool
    {
        $row = parent::fetchOne(
            'SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            array($table)
        );
        return (int) ($row['c'] ?? 0) > 0;
    }
}