<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;

/** SLA breach escalation evaluator. Idempotent per case+sla_key+level. PHP 7.4 compatible. */
class HrCaseEscalationService extends HRMSBaseModel
{
    public function evaluateOverdue($brandId, int $limit = 200): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new \InvalidArgumentException('Brand id is required.');
        }
        $limit = $this->safeLimit($limit, 200, 500);
        $now = $this->now();

        $openStatuses = array(
            'submitted', 'triage', 'assigned', 'investigation',
            'awaiting_response', 'decision_pending', 'action_pending', 'on_hold',
        );
        $placeholders = implode(',', array_fill(0, count($openStatuses), '?'));
        $params = array_merge(array($brandId), $openStatuses);
        $cases = $this->fetchAll(
            "SELECT * FROM hrms_hr_cases
             WHERE brand_id=? AND status IN ({$placeholders})
             ORDER BY id ASC
             LIMIT {$limit}",
            $params
        );

        $created = array();
        foreach ($cases as $case) {
            $caseCreated = $this->evaluateCase($brandId, $case, $now);
            foreach ($caseCreated as $row) {
                $created[] = $row;
            }
        }

        return array(
            'evaluated' => count($cases),
            'escalations_created' => count($created),
            'rows' => $created,
            'evaluated_at' => $now,
        );
    }

    public function evaluateCase($brandId, array $case, string $now = ''): array
    {
        if ($now === '') {
            $now = $this->now();
        }
        $caseId = (int) ($case['id'] ?? 0);
        if ($caseId <= 0) {
            return array();
        }

        $checks = array(
            array(
                'sla_key' => 'triage',
                'due_at' => $case['due_at'] ?? null,
                'applies' => in_array((string) ($case['status'] ?? ''), array('submitted', 'triage'), true),
            ),
            array(
                'sla_key' => 'investigation',
                'due_at' => $case['investigation_due_at'] ?? null,
                'applies' => in_array((string) ($case['status'] ?? ''), array('assigned', 'investigation', 'awaiting_response'), true),
            ),
            array(
                'sla_key' => 'decision',
                'due_at' => $case['decision_due_at'] ?? null,
                'applies' => in_array((string) ($case['status'] ?? ''), array('decision_pending', 'action_pending'), true),
            ),
        );

        $created = array();
        foreach ($checks as $check) {
            if (empty($check['applies']) || empty($check['due_at'])) {
                continue;
            }
            if (strtotime((string) $check['due_at']) === false || strtotime((string) $check['due_at']) > strtotime($now)) {
                continue;
            }
            $rule = $this->resolveSlaRule($brandId, (string) ($case['case_type_key'] ?? ''), (string) ($case['severity'] ?? 'medium'), $check['sla_key']);
            $level = 1;
            $row = $this->createEscalationIfMissing(
                $brandId,
                $caseId,
                $check['sla_key'],
                $level,
                $rule,
                $case,
                $now
            );
            if (!empty($row)) {
                $created[] = $row;
            }
        }
        return $created;
    }

    private function createEscalationIfMissing(
        $brandId,
        int $caseId,
        string $slaKey,
        int $level,
        array $rule,
        array $case,
        string $now
    ): array {
        $existing = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_escalations
             WHERE brand_id=? AND case_id=? AND sla_key=? AND escalation_level=?
             LIMIT 1",
            array($brandId, $caseId, $slaKey, $level)
        );
        if (!empty($existing['id'])) {
            return array();
        }

        $targetUserId = (int) ($case['case_owner_user_id'] ?? 0);
        $targetRole = !empty($rule['escalate_to_role_key'])
            ? (string) $rule['escalate_to_role_key']
            : 'hr';

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'sla_key' => $slaKey,
            'escalation_level' => $level,
            'target_user_id' => $targetUserId > 0 ? $targetUserId : null,
            'target_role_key' => $targetRole,
            'triggered_at' => $now,
            'resolved_at' => null,
            'status' => 'open',
            'notes' => 'SLA breach detected for ' . $slaKey,
            'created_at' => $now,
        );
        $id = $this->insertRow('hrms_hr_case_escalations', $row);
        if ($id <= 0) {
            return array();
        }
        $row['id'] = $id;

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.escalation.opened',
            'SLA escalation opened',
            0,
            array(
                'actor_role' => 'system',
                'metadata' => array(
                    'escalation_id' => $id,
                    'sla_key' => $slaKey,
                    'escalation_level' => $level,
                ),
            )
        );

        try {
            $recipients = array();
            if ($targetUserId > 0) {
                $recipients[] = array('user_id' => $targetUserId);
            }
            if (!empty($recipients)) {
                (new HrCaseNotificationService())->queueEvent(
                    $brandId,
                    $caseId,
                    'sla_escalation_' . $slaKey,
                    $recipients,
                    array('actor_user_id' => 0, 'actor_role' => 'system')
                );
            }
        } catch (\Throwable $e) {
            // best-effort
        }

        return $row;
    }

    private function resolveSlaRule($brandId, string $typeKey, string $severity, string $slaKey): array
    {
        $row = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_sla_rules
             WHERE status='active' AND sla_key=?
               AND (brand_id=? OR brand_id=0)
               AND (severity=? OR severity IS NULL)
               AND (case_type_key=? OR case_type_key IS NULL)
             ORDER BY brand_id DESC,
               CASE WHEN case_type_key IS NULL THEN 1 ELSE 0 END,
               CASE WHEN severity IS NULL THEN 1 ELSE 0 END
             LIMIT 1",
            array($slaKey, $brandId, $severity, $typeKey)
        );
        return $row;
    }
}
