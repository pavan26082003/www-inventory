<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;

/** Recommendations, approval chains, final decisions, and actions. PHP 7.4 compatible. */
class HrCaseDecisionService extends HRMSBaseModel
{
    public function saveRecommendation($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $currentFinding = $this->fetchOne(
            "SELECT id FROM hrms_hr_case_findings WHERE brand_id=? AND case_id=? AND is_current=1 ORDER BY id DESC LIMIT 1",
            array($brandId, $caseId)
        );
        if (empty($currentFinding['id'])) {
            throw new \LogicException('Record a current investigation finding before submitting a decision recommendation.');
        }
        $code = HrCaseVocabularyService::normalizeDecisionCode($payload['decision_code'] ?? '');
        $summary = trim((string) ($payload['decision_summary'] ?? ''));
        if ($code === '' || $summary === '') {
            throw new \InvalidArgumentException('Decision code and summary are required.');
        }

        $severity = (string) ($case['severity'] ?? 'medium');
        $levels = $this->approvalLevelsForSeverity($severity);
        // Approval depth is governed by case severity. Do not accept a client-side
        // override that could bypass the required approval chain.
        $requiresApproval = $levels > 0 ? 1 : 0;

        $existing = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_decisions
             WHERE brand_id=? AND case_id=? AND decision_stage='recommendation'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $caseId)
        );

        if ($requiresApproval) {
            $existingDecisionId = (int) ($existing['id'] ?? 0);
            $payload['approver_user_ids'] = $this->resolveApproverIds(
                $brandId,
                $caseId,
                $existingDecisionId,
                $levels,
                $payload
            );
            foreach ($payload['approver_user_ids'] as $approverUserId) {
                $approverUserId = (int) $approverUserId;
                $this->assertUserInBrand($brandId, $approverUserId, 'Approver');
                $this->assertUserCanApprove($brandId, $approverUserId);
                $this->assertApproverNoConflict($brandId, $caseId, $approverUserId);
            }
        }

        $now = $this->now();
        if ($requiresApproval && !empty($existing['id']) && (string) ($existing['status'] ?? '') === 'pending_approval') {
            $started = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_hr_case_approvals
                 WHERE brand_id=? AND case_id=? AND decision_id=? AND status<>'pending'",
                array($brandId, $caseId, (int) $existing['id'])
            );
            if ((int) ($started['total'] ?? 0) > 0) {
                throw new \LogicException('Recommendation cannot be changed after approval has started.');
            }
        }
        if (!empty($existing['id']) && in_array((string) ($existing['status'] ?? ''), array('draft', 'pending_approval'), true)) {
            $updates = array(
                'decision_code' => $code,
                'decision_summary' => $summary,
                'requires_approval' => $requiresApproval,
                'status' => $requiresApproval ? 'pending_approval' : 'draft',
                'updated_at' => $now,
            );
            $this->updateRows('hrms_hr_case_decisions', $updates, array('id' => (int) $existing['id'], 'brand_id' => $brandId));
            $decision = array_merge($existing, $updates);
            $decisionId = (int) $existing['id'];
        } else {
            $decision = array(
                'brand_id' => $brandId,
                'case_id' => $caseId,
                'decision_stage' => 'recommendation',
                'decision_code' => $code,
                'decision_summary' => $summary,
                'requires_approval' => $requiresApproval,
                'status' => $requiresApproval ? 'pending_approval' : 'draft',
                'decided_by_user_id' => null,
                'decided_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            );
            $decisionId = $this->insertRow('hrms_hr_case_decisions', $decision);
            if ($decisionId <= 0) {
                throw new \RuntimeException('Unable to save recommendation.');
            }
            $decision['id'] = $decisionId;
        }

        $approvals = array();
        if ($requiresApproval) {
            $approvals = $this->createApprovalChain($brandId, $caseId, $decisionId, $severity, $payload);
        }

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.decision.recommendation_saved',
            'Decision recommendation saved',
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'metadata' => array(
                    'decision_id' => $decisionId,
                    'decision_code' => $code,
                    'requires_approval' => $requiresApproval,
                    'approval_levels' => $levels,
                ),
                'visibility' => 'restricted',
            )
        );

        if ((string) ($case['status'] ?? '') === 'investigation' || (string) ($case['status'] ?? '') === 'awaiting_response') {
            try {
                (new HrCaseStateMachineService())->transition(
                    $brandId,
                    $caseId,
                    $actorUserId,
                    'decision_pending',
                    'Recommendation recorded.',
                    array('actor_role' => 'hr')
                );
            } catch (\Throwable $e) {
                // Transition is best-effort when already past investigation.
            }
        }

        return array(
            'decision' => $decision,
            'approvals' => $approvals,
        );
    }

    public function createApprovalChain($brandId, int $caseId, int $decisionId, string $severity, array $payload = array()): array
    {
        $levels = $this->approvalLevelsForSeverity($severity);
        if ($levels <= 0) {
            return array();
        }

        $approverIds = $this->resolveApproverIds($brandId, $caseId, $decisionId, $levels, $payload);
        foreach ($approverIds as $approverUserId) {
            $approverUserId = (int) $approverUserId;
            $this->assertUserInBrand($brandId, $approverUserId, 'Approver');
            $this->assertUserCanApprove($brandId, $approverUserId);
            $this->assertApproverNoConflict($brandId, $caseId, $approverUserId);
        }

        $this->executeStatement(
            "DELETE FROM hrms_hr_case_approvals
             WHERE brand_id=? AND case_id=? AND decision_id=? AND status='pending'",
            array($brandId, $caseId, $decisionId)
        );

        $roleKeys = isset($payload['approver_role_keys']) && is_array($payload['approver_role_keys'])
            ? $payload['approver_role_keys']
            : array('hr', 'hr_admin', 'hr_admin');

        $created = array();
        $now = $this->now();
        for ($level = 1; $level <= $levels; $level++) {
            $approverUserId = isset($approverIds[$level - 1]) ? (int) $approverIds[$level - 1] : 0;
            if ($approverUserId <= 0) {
                throw new \LogicException('Every required approval level must have an assigned approver.');
            }
            $row = array(
                'brand_id' => $brandId,
                'case_id' => $caseId,
                'decision_id' => $decisionId,
                'approval_level' => $level,
                'approver_role_key' => isset($roleKeys[$level - 1]) ? (string) $roleKeys[$level - 1] : 'hr',
                'approver_user_id' => $approverUserId > 0 ? $approverUserId : null,
                'status' => 'pending',
                'comments' => null,
                'decided_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            );
            $id = $this->insertRow('hrms_hr_case_approvals', $row);
            if ($id > 0) {
                $row['id'] = $id;
                $created[] = $row;
            }
        }
        return $created;
    }

    public function decideApproval($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $this->requireCase($brandId, $caseId);
        $this->assertApproverNoConflict($brandId, $caseId, $actorUserId);

        $approvalId = (int) ($payload['approval_id'] ?? 0);
        $decision = strtolower(trim((string) ($payload['decision'] ?? '')));
        if (!in_array($decision, array('approved', 'rejected'), true)) {
            throw new \InvalidArgumentException('Approval decision must be approved or rejected.');
        }

        $approval = array();
        if ($approvalId > 0) {
            $approval = $this->fetchOne(
                'SELECT * FROM hrms_hr_case_approvals WHERE brand_id=? AND case_id=? AND id=? LIMIT 1',
                array($brandId, $caseId, $approvalId)
            );
        } else {
            $approval = $this->fetchOne(
                "SELECT * FROM hrms_hr_case_approvals
                 WHERE brand_id=? AND case_id=? AND status='pending'
                 ORDER BY approval_level ASC, id ASC LIMIT 1",
                array($brandId, $caseId)
            );
        }
        if (empty($approval)) {
            throw new \InvalidArgumentException('Pending approval was not found.');
        }
        if ((string) ($approval['status'] ?? '') !== 'pending') {
            throw new \LogicException('This approval has already been decided.');
        }

        $level = (int) ($approval['approval_level'] ?? 0);
        $decisionIdForOrder = (int) ($approval['decision_id'] ?? 0);
        if ($level > 1 && $decisionIdForOrder > 0) {
            $lowerPending = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_hr_case_approvals
                 WHERE brand_id=? AND case_id=? AND decision_id=?
                   AND approval_level < ? AND status='pending'",
                array($brandId, $caseId, $decisionIdForOrder, $level)
            );
            if ((int) ($lowerPending['total'] ?? 0) > 0) {
                throw new \LogicException('Earlier approval levels must be completed first.');
            }
            $lowerRejected = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_hr_case_approvals
                 WHERE brand_id=? AND case_id=? AND decision_id=?
                   AND approval_level < ? AND status='rejected'",
                array($brandId, $caseId, $decisionIdForOrder, $level)
            );
            if ((int) ($lowerRejected['total'] ?? 0) > 0) {
                throw new \LogicException('Earlier approval levels were rejected.');
            }
        }

        $assigned = (int) ($approval['approver_user_id'] ?? 0);
        if ($assigned <= 0) {
            throw new \LogicException('This approval has not been assigned to an approver yet.');
        }
        if ($assigned !== $actorUserId) {
            throw new \LogicException('This approval is assigned to a different user.');
        }

        $updates = array(
            'status' => $decision,
            'approver_user_id' => $actorUserId,
            'comments' => $this->nullIfEmpty($payload['comments'] ?? ''),
            'decided_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $this->updateRows('hrms_hr_case_approvals', $updates, array(
            'id' => (int) $approval['id'],
            'brand_id' => $brandId,
            'case_id' => $caseId,
        ));

        $decisionId = (int) ($approval['decision_id'] ?? 0);
        if ($decision === 'rejected' && $decisionId > 0) {
            $this->updateRows(
                'hrms_hr_case_decisions',
                array('status' => 'rejected', 'updated_at' => $this->now()),
                array('id' => $decisionId, 'brand_id' => $brandId)
            );
        } elseif ($decision === 'approved' && $decisionId > 0) {
            $pending = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_hr_case_approvals
                 WHERE brand_id=? AND case_id=? AND decision_id=? AND status='pending'",
                array($brandId, $caseId, $decisionId)
            );
            if ((int) ($pending['total'] ?? 0) === 0) {
                $this->finalizeDecision($brandId, $caseId, $actorUserId, array(
                    'decision_id' => $decisionId,
                ));
            }
        }

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.approval.' . $decision,
            'Approval ' . $decision,
            $actorUserId,
            array(
                'actor_role' => 'approver',
                'metadata' => array(
                    'approval_id' => (int) $approval['id'],
                    'approval_level' => (int) ($approval['approval_level'] ?? 0),
                    'decision' => $decision,
                ),
                'visibility' => 'restricted',
            )
        );

        return array_merge($approval, $updates);
    }

    public function finalizeDecision($brandId, int $caseId, int $actorUserId, array $payload = array()): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $decisionId = (int) ($payload['decision_id'] ?? 0);
        $decision = array();
        if ($decisionId > 0) {
            $decision = $this->fetchOne(
                'SELECT * FROM hrms_hr_case_decisions WHERE brand_id=? AND case_id=? AND id=? LIMIT 1',
                array($brandId, $caseId, $decisionId)
            );
        } else {
            $decision = $this->fetchOne(
                "SELECT * FROM hrms_hr_case_decisions
                 WHERE brand_id=? AND case_id=?
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $caseId)
            );
        }
        if (empty($decision)) {
            throw new \InvalidArgumentException('Decision was not found.');
        }

        if ((string) ($decision['status'] ?? '') === 'finalized') {
            throw new \LogicException('This decision has already been finalized.');
        }
        if ((string) ($decision['status'] ?? '') === 'rejected') {
            throw new \LogicException('A rejected recommendation cannot be finalized. Record a new recommendation instead.');
        }

        if (!empty($decision['requires_approval'])) {
            // Simplified ER single-owner policy: old approval chains are retained
            // for audit/history only. They no longer block an authorised HR owner
            // from confirming the current decision.
            $this->updateRows(
                'hrms_hr_case_decisions',
                array('requires_approval' => 0, 'updated_at' => $this->now()),
                array('id' => (int) $decision['id'], 'brand_id' => $brandId, 'case_id' => $caseId)
            );
            $decision['requires_approval'] = 0;

            (new HrCaseAuditService())->record(
                $brandId,
                $caseId,
                'hr_case.decision.legacy_approval_released',
                'Legacy approval dependency released',
                $actorUserId,
                array(
                    'actor_role' => 'hr',
                    'visibility' => 'restricted',
                    'metadata' => array(
                        'decision_id' => (int) $decision['id'],
                        'single_owner_flow' => 1,
                    ),
                )
            );
        }

        $code = HrCaseVocabularyService::normalizeDecisionCode($payload['decision_code'] ?? ($decision['decision_code'] ?? ''));
        $summary = trim((string) ($payload['decision_summary'] ?? ($decision['decision_summary'] ?? '')));
        $updates = array(
            'decision_stage' => 'final',
            'decision_code' => $code,
            'decision_summary' => $summary,
            'status' => 'finalized',
            'decided_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'decided_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $this->updateRows('hrms_hr_case_decisions', $updates, array(
            'id' => (int) $decision['id'],
            'brand_id' => $brandId,
            'case_id' => $caseId,
        ));

        $this->updateRows(
            'hrms_hr_cases',
            array(
                'outcome_summary' => $summary,
                'updated_at' => $this->now(),
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            ),
            array('brand_id' => $brandId, 'id' => $caseId)
        );

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.decision.finalized',
            'Decision finalized',
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'metadata' => array(
                    'decision_id' => (int) $decision['id'],
                    'decision_code' => $code,
                ),
                'visibility' => 'restricted',
            )
        );

        $status = (string) ($case['status'] ?? '');
        if (in_array($status, array('decision_pending', 'investigation', 'awaiting_response'), true)) {
            try {
                (new HrCaseStateMachineService())->transition(
                    $brandId,
                    $caseId,
                    $actorUserId,
                    'action_pending',
                    'Final decision recorded.',
                    array('actor_role' => 'hr')
                );
            } catch (\Throwable $e) {
                // ignore if already past
            }
        }

        // Simplified ER V1: a confirmed decision should immediately produce its
        // obvious corrective action so HR does not have to recreate the same choice
        // on a second screen. PIP and separation decisions are intentionally excluded:
        // their dedicated referral itself is the required action. Additional actions can
        // still be added when needed.
        $dedicatedReferralDecision = $code === 'pip_referral' || HrCaseVocabularyService::isSeparationCode($code);
        if ($code !== 'no_action' && !$dedicatedReferralDecision) {
            $existingAction = $this->fetchOne(
                "SELECT id FROM hrms_hr_case_actions
                 WHERE brand_id=? AND case_id=? AND decision_id=? AND action_code=?
                   AND status<>'cancelled'
                 ORDER BY id DESC LIMIT 1",
                array($brandId, $caseId, (int) $decision['id'], $code)
            );
            if (empty($existingAction['id'])) {
                $label = ucwords(str_replace('_', ' ', $code));
                if ($code === 'pip_referral') {
                    $label = 'PIP coordination / referral';
                } elseif ($code === 'written_warning') {
                    $label = 'Written warning';
                } elseif ($code === 'final_warning') {
                    $label = 'Final warning';
                }
                $this->createAction($brandId, $caseId, $actorUserId, array(
                    'decision_id' => (int) $decision['id'],
                    'action_code' => $code,
                    'action_label' => $label,
                    'notes' => 'Created automatically from the confirmed HR decision.',
                ));
            }
        }

        return array_merge($decision, $updates);
    }

    public function createAction($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $code = HrCaseVocabularyService::normalizeActionCode($payload['action_code'] ?? '');
        $label = trim((string) ($payload['action_label'] ?? ''));
        if ($code === '' || $label === '') {
            throw new \InvalidArgumentException('Action code and label are required.');
        }
        if ($code === 'pip_referral' || HrCaseVocabularyService::isSeparationCode($code)) {
            throw new \LogicException(
                'Use the dedicated PIP or Exit referral action. A second corrective-action row is not required.'
            );
        }

        if ($code === 'retention_review') {
            $this->assertRetentionReviewEligible($brandId, $caseId, $payload);
        }

        $decisionId = (int) ($payload['decision_id'] ?? 0);
        $decision = array();
        if ($decisionId > 0) {
            $decision = $this->fetchOne(
                "SELECT id, status, decision_code FROM hrms_hr_case_decisions
                 WHERE brand_id=? AND case_id=? AND id=? LIMIT 1",
                array($brandId, $caseId, $decisionId)
            );
        } else {
            $decision = $this->fetchOne(
                "SELECT id, status, decision_code FROM hrms_hr_case_decisions
                 WHERE brand_id=? AND case_id=? AND status='finalized'
                 ORDER BY decided_at DESC, id DESC LIMIT 1",
                array($brandId, $caseId)
            );
        }
        if (empty($decision['id']) || (string) ($decision['status'] ?? '') !== 'finalized') {
            throw new \LogicException('Finalize the HR Case decision before creating corrective actions.');
        }
        $decisionId = (int) $decision['id'];

        if ($this->isDisciplinaryWarningCode($code)) {
            $subjectId = (int) ($case['primary_subject_user_id'] ?? 0);
            if ($subjectId <= 0) {
                throw new \LogicException('Identify the subject employee before creating a disciplinary warning.');
            }
            $decisionCode = HrCaseVocabularyService::normalizeDecisionCode($decision['decision_code'] ?? '', false);
            if ($decisionCode === '') {
                $decisionRow = $this->fetchOne(
                    'SELECT decision_code FROM hrms_hr_case_decisions WHERE brand_id=? AND case_id=? AND id=? LIMIT 1',
                    array($brandId, $caseId, $decisionId)
                );
                $decisionCode = HrCaseVocabularyService::normalizeDecisionCode($decisionRow['decision_code'] ?? '', false);
            }
            if ($decisionCode !== $code) {
                throw new \LogicException('A disciplinary warning action must match the finalized warning decision.');
            }
        }

        $assigneeId = !empty($payload['assigned_to_user_id']) ? (int) $payload['assigned_to_user_id'] : 0;
        if ($assigneeId > 0) {
            $this->assertUserInBrand($brandId, $assigneeId, 'Action assignee');
        }

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'decision_id' => $decisionId,
            'action_code' => $code,
            'action_label' => $label,
            'status' => 'pending',
            'assigned_to_user_id' => $assigneeId > 0 ? $assigneeId : null,
            'due_at' => $this->nullIfEmpty($payload['due_at'] ?? ''),
            'completed_at' => null,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $id = $this->insertRow('hrms_hr_case_actions', $row);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create action.');
        }
        $row['id'] = $id;

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.action.created',
            'Corrective action created',
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'metadata' => array('action_id' => $id, 'action_code' => $code, 'decision_id' => $decisionId),
            )
        );

        return $row;
    }

    public function updateActionStatus($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $this->requireCase($brandId, $caseId);
        $actionId = (int) ($payload['action_id'] ?? 0);
        $target = strtolower(trim((string) ($payload['target_status'] ?? ($payload['status'] ?? ''))));
        if ($actionId <= 0 || !in_array($target, array('in_progress', 'completed', 'cancelled'), true)) {
            throw new \InvalidArgumentException('Action and target status are required.');
        }

        $action = $this->fetchOne(
            'SELECT * FROM hrms_hr_case_actions WHERE brand_id=? AND case_id=? AND id=? LIMIT 1',
            array($brandId, $caseId, $actionId)
        );
        if (empty($action)) {
            throw new \InvalidArgumentException('Corrective action was not found.');
        }

        $current = (string) ($action['status'] ?? 'pending');
        $actionCode = HrCaseVocabularyService::normalizeActionCode($action['action_code'] ?? '', false);
        if ($this->isDisciplinaryWarningCode($actionCode) && in_array($target, array('in_progress', 'completed'), true)) {
            throw new \LogicException(
                $target === 'in_progress'
                    ? 'Issue the disciplinary warning through the governed Issue warning action.'
                    : 'A disciplinary warning completes when HR formally issues it. Use the governed Issue Warning action instead of completing it manually.'
            );
        }
        if ((string) ($action['action_code'] ?? '') === 'retention_review' && $target === 'completed') {
            throw new \LogicException('Retention review completion is governed by the employee decision and, when accepted, the linked Exit withdrawal.');
        }
        $allowed = array(
            'pending' => array('in_progress', 'completed', 'cancelled'),
            'in_progress' => array('completed', 'cancelled'),
            'completed' => array(),
            'cancelled' => array(),
        );
        if ($current === $target) {
            throw new \LogicException('Corrective action is already ' . str_replace('_', ' ', $target) . '.');
        }
        if (!isset($allowed[$current]) || !in_array($target, $allowed[$current], true)) {
            throw new \LogicException('Corrective action cannot move from ' . $current . ' to ' . $target . '.');
        }

        $updates = array(
            'status' => $target,
            'completed_at' => $target === 'completed' ? $this->now() : null,
            'updated_at' => $this->now(),
        );
        $notes = trim((string) ($payload['notes'] ?? ''));
        if ($target === 'cancelled' && $notes === '') {
            throw new \InvalidArgumentException('A cancellation reason is required for a corrective action.');
        }
        if ($notes !== '') {
            $updates['notes'] = $notes;
        }
        $this->updateRows('hrms_hr_case_actions', $updates, array(
            'id' => $actionId,
            'brand_id' => $brandId,
            'case_id' => $caseId,
        ));

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.action.' . $target,
            'Corrective action ' . str_replace('_', ' ', $target),
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'metadata' => array(
                    'action_id' => $actionId,
                    'action_code' => (string) ($action['action_code'] ?? ''),
                    'from_status' => $current,
                    'to_status' => $target,
                ),
                'visibility' => 'restricted',
            )
        );

        return array_merge($action, $updates);
    }

    /**
     * Issue a governed written/final warning to the case subject.
     *
     * The warning is stored in the restricted audit ledger, an in-app delivery row
     * is queued for the subject, and the corrective action is completed on formal issue.
     * Receipt acknowledgement is a separate optional employee action and does not imply
     * agreement with the decision.
     */
    public function issueDisciplinaryWarning($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $actionId = (int) ($payload['action_id'] ?? 0);
        if ($actionId <= 0) {
            throw new \InvalidArgumentException('Disciplinary action is required.');
        }

        $action = $this->fetchOne(
            "SELECT a.*, d.decision_code, d.decision_summary, d.status AS decision_status
             FROM hrms_hr_case_actions a
             INNER JOIN hrms_hr_case_decisions d
                ON d.id=a.decision_id AND d.brand_id=a.brand_id AND d.case_id=a.case_id
             WHERE a.brand_id=? AND a.case_id=? AND a.id=? LIMIT 1",
            array($brandId, $caseId, $actionId)
        );
        if (empty($action)) {
            throw new \InvalidArgumentException('Disciplinary action was not found.');
        }

        $code = HrCaseVocabularyService::normalizeActionCode($action['action_code'] ?? '', false);
        if (!$this->isDisciplinaryWarningCode($code)) {
            throw new \LogicException('Only written warning and final warning actions can be issued through this workflow.');
        }
        if ((string) ($action['decision_status'] ?? '') !== 'finalized') {
            throw new \LogicException('Finalize the warning decision before issuing it.');
        }
        $decisionCode = HrCaseVocabularyService::normalizeDecisionCode($action['decision_code'] ?? '', false);
        if ($decisionCode !== $code) {
            throw new \LogicException('The corrective action does not match the finalized warning decision.');
        }

        $subjectId = (int) ($case['primary_subject_user_id'] ?? 0);
        if ($subjectId <= 0) {
            throw new \LogicException('Identify the subject employee before issuing a disciplinary warning.');
        }
        $this->assertUserInBrand($brandId, $subjectId, 'Subject employee');

        $status = (string) ($action['status'] ?? 'pending');
        if ($status === 'cancelled') {
            throw new \LogicException('A cancelled disciplinary warning cannot be issued.');
        }

        $existingIssue = $this->latestDisciplinaryEvent($brandId, $caseId, $actionId, 'hr_case.action.warning_issued');
        if (!empty($existingIssue)) {
            // Pre-simplification warning rows may still be in_progress even though the
            // governed warning-issued event already exists. Reconcile that legacy row
            // on an idempotent re-issue so it cannot keep closure blocked forever.
            if (in_array($status, array('pending', 'in_progress'), true)) {
                $completedAt = trim((string) ($existingIssue['created_at'] ?? ''));
                if ($completedAt === '') {
                    $completedAt = $this->now();
                }
                $this->updateRows('hrms_hr_case_actions', array(
                    'status' => 'completed',
                    'completed_at' => $completedAt,
                    'updated_at' => $this->now(),
                ), array(
                    'id' => $actionId,
                    'brand_id' => $brandId,
                    'case_id' => $caseId,
                ));
                $action['status'] = 'completed';
                $action['completed_at'] = $completedAt;
            }
            return array(
                'action' => $action,
                'warning' => $this->disciplinaryWarningState($brandId, $caseId, $actionId),
                'idempotent' => true,
            );
        }
        if ($status === 'completed') {
            throw new \LogicException('This disciplinary warning is already completed.');
        }

        $warningMessage = trim((string) ($payload['warning_message'] ?? ''));
        if ($warningMessage === '') {
            $warningMessage = trim((string) ($action['notes'] ?? ''));
        }
        if ($warningMessage === '') {
            $warningMessage = trim((string) ($action['decision_summary'] ?? ''));
        }
        if ($warningMessage === '') {
            throw new \InvalidArgumentException('Warning message is required before issuing the disciplinary warning.');
        }
        $policyReference = trim((string) ($payload['policy_reference'] ?? ''));

        // In the simplified single-owner flow the HR corrective action is
        // complete once the warning has been formally issued. Employee acknowledgement
        // remains available as a later receipt event, but it does not block HR from
        // resolving the case.
        $issuedAt = $this->now();
        $this->updateRows('hrms_hr_case_actions', array(
            'status' => 'completed',
            'completed_at' => $issuedAt,
            'updated_at' => $issuedAt,
        ), array(
            'id' => $actionId,
            'brand_id' => $brandId,
            'case_id' => $caseId,
        ));
        $action['status'] = 'completed';
        $action['completed_at'] = $issuedAt;
        $action['updated_at'] = $issuedAt;

        $label = $code === 'final_warning' ? 'Final warning issued' : 'Written warning issued';
        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.action.warning_issued',
            $label,
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'visibility' => 'restricted',
                'description' => $label . ' to the case subject.',
                'metadata' => array(
                    'action_id' => $actionId,
                    'action_code' => $code,
                    'target_user_id' => $subjectId,
                    'warning_message' => $warningMessage,
                    'policy_reference' => $policyReference,
                    'acknowledgement_required' => 0,
                ),
            )
        );

        $notification = (new HrCaseNotificationService())->queueEvent(
            $brandId,
            $caseId,
            'disciplinary_warning_issued_' . $actionId,
            array(array('user_id' => $subjectId)),
            array(
                'actor_user_id' => $actorUserId,
                'actor_role' => 'hr',
                'channel' => 'in_app',
            )
        );

        return array(
            'action' => $action,
            'warning' => $this->disciplinaryWarningState($brandId, $caseId, $actionId),
            'notification' => $notification,
            'idempotent' => false,
        );
    }

    /**
     * Record the subject employee's acknowledgement of a disciplinary warning.
     * Acknowledgement means receipt only; it is not treated as agreement with the
     * investigation finding or disciplinary decision.
     */
    public function acknowledgeDisciplinaryWarning($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $actionId = (int) ($payload['action_id'] ?? 0);
        if ($actionId <= 0) {
            throw new \InvalidArgumentException('Disciplinary action is required.');
        }
        $subjectId = (int) ($case['primary_subject_user_id'] ?? 0);
        if ($subjectId <= 0 || $actorUserId !== $subjectId) {
            throw new \LogicException('Only the subject employee can acknowledge this disciplinary warning.');
        }

        $action = $this->fetchOne(
            'SELECT * FROM hrms_hr_case_actions WHERE brand_id=? AND case_id=? AND id=? LIMIT 1',
            array($brandId, $caseId, $actionId)
        );
        if (empty($action)) {
            throw new \InvalidArgumentException('Disciplinary action was not found.');
        }
        $code = HrCaseVocabularyService::normalizeActionCode($action['action_code'] ?? '', false);
        if (!$this->isDisciplinaryWarningCode($code)) {
            throw new \LogicException('This corrective action is not an acknowledgement-based disciplinary warning.');
        }
        if ((string) ($action['status'] ?? '') === 'cancelled') {
            throw new \LogicException('A cancelled disciplinary warning cannot be acknowledged.');
        }

        $issued = $this->latestDisciplinaryEvent($brandId, $caseId, $actionId, 'hr_case.action.warning_issued');
        if (empty($issued)) {
            throw new \LogicException('The disciplinary warning has not been issued yet.');
        }
        $existingAck = $this->latestDisciplinaryEvent($brandId, $caseId, $actionId, 'hr_case.action.warning_acknowledged');
        if (!empty($existingAck)) {
            return array(
                'action' => $action,
                'warning' => $this->disciplinaryWarningState($brandId, $caseId, $actionId),
                'idempotent' => true,
            );
        }

        $employeeNote = trim((string) ($payload['acknowledgement_note'] ?? ''));
        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.action.warning_acknowledged',
            'Disciplinary warning acknowledged',
            $actorUserId,
            array(
                'actor_role' => 'employee',
                'visibility' => 'restricted',
                'description' => 'The subject employee acknowledged receipt of the disciplinary warning. Acknowledgement records receipt only and does not imply agreement.',
                'metadata' => array(
                    'action_id' => $actionId,
                    'action_code' => $code,
                    'target_user_id' => $subjectId,
                    'acknowledgement_note' => $employeeNote,
                    'receipt_only' => 1,
                ),
            )
        );

        $now = $this->now();
        $this->updateRows('hrms_hr_case_actions', array(
            'status' => 'completed',
            'completed_at' => $now,
            'updated_at' => $now,
        ), array(
            'id' => $actionId,
            'brand_id' => $brandId,
            'case_id' => $caseId,
        ));
        $action['status'] = 'completed';
        $action['completed_at'] = $now;
        $action['updated_at'] = $now;

        $recipients = array();
        foreach (array('case_owner_user_id', 'investigator_user_id') as $field) {
            $id = (int) ($case[$field] ?? 0);
            if ($id > 0 && $id !== $actorUserId) {
                $recipients[] = array('user_id' => $id);
            }
        }
        $notification = !empty($recipients)
            ? (new HrCaseNotificationService())->queueEvent(
                $brandId,
                $caseId,
                'disciplinary_warning_acknowledged_' . $actionId,
                $recipients,
                array(
                    'actor_user_id' => $actorUserId,
                    'actor_role' => 'employee',
                    'channel' => 'in_app',
                )
            )
            : array();

        return array(
            'action' => $action,
            'warning' => $this->disciplinaryWarningState($brandId, $caseId, $actionId),
            'notification' => $notification,
            'idempotent' => false,
        );
    }

    /**
     * Record the warning receipt outcome directly by HR.
     *
     * This does not impersonate the employee. It records what HR observed: receipt
     * acknowledged, documented delivery, declined, no response, or not required. The warning action was
     * already completed when issued, so this receipt record is informational only.
     */
    public function recordDisciplinaryWarningReceiptByHr($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $this->requireCase($brandId, $caseId);
        $actionId = (int) ($payload['action_id'] ?? 0);
        if ($actionId <= 0) {
            throw new \InvalidArgumentException('Disciplinary action is required.');
        }

        $action = $this->fetchOne(
            'SELECT * FROM hrms_hr_case_actions WHERE brand_id=? AND case_id=? AND id=? LIMIT 1',
            array($brandId, $caseId, $actionId)
        );
        if (empty($action)) {
            throw new \InvalidArgumentException('Disciplinary action was not found.');
        }
        $code = HrCaseVocabularyService::normalizeActionCode($action['action_code'] ?? '', false);
        if (!$this->isDisciplinaryWarningCode($code)) {
            throw new \LogicException('This corrective action is not a disciplinary warning.');
        }

        $issued = $this->latestDisciplinaryEvent($brandId, $caseId, $actionId, 'hr_case.action.warning_issued');
        if (empty($issued)) {
            throw new \LogicException('Issue the disciplinary warning before recording its receipt outcome.');
        }

        $outcome = strtolower(trim((string) ($payload['receipt_outcome'] ?? '')));
        if (!in_array($outcome, array('acknowledged', 'documented_delivery', 'declined', 'no_response', 'not_required'), true)) {
            throw new \InvalidArgumentException('Receipt outcome must be acknowledged, documented delivery, declined, no response, or not required.');
        }
        $note = trim((string) ($payload['receipt_note'] ?? ($payload['acknowledgement_note'] ?? '')));

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.action.warning_receipt_recorded_by_hr',
            'Warning receipt outcome recorded by HR',
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'visibility' => 'restricted',
                'description' => 'HR recorded the observed warning receipt outcome. This is an HR record and does not impersonate the employee.',
                'metadata' => array(
                    'action_id' => $actionId,
                    'action_code' => $code,
                    'receipt_outcome' => $outcome,
                    'receipt_note' => $note,
                    'recorded_on_behalf' => 1,
                    'single_owner_flow' => 1,
                ),
            )
        );

        return array(
            'action' => $action,
            'warning' => $this->disciplinaryWarningState($brandId, $caseId, $actionId),
        );
    }

    public function disciplinaryWarningState($brandId, int $caseId, int $actionId): array
    {
        $issued = $this->latestDisciplinaryEvent($brandId, $caseId, $actionId, 'hr_case.action.warning_issued');
        $ack = $this->latestDisciplinaryEvent($brandId, $caseId, $actionId, 'hr_case.action.warning_acknowledged');
        $hrReceipt = $this->latestDisciplinaryEvent($brandId, $caseId, $actionId, 'hr_case.action.warning_receipt_recorded_by_hr');

        $receiptOutcome = '';
        $receiptNote = '';
        $receiptRecordedByHr = false;
        $receiptRecordedAt = null;
        $receiptRecordedByUserId = 0;
        if (!empty($hrReceipt)) {
            $receiptOutcome = (string) ($hrReceipt['metadata']['receipt_outcome'] ?? '');
            $receiptNote = (string) ($hrReceipt['metadata']['receipt_note'] ?? '');
            $receiptRecordedByHr = true;
            $receiptRecordedAt = $hrReceipt['created_at'] ?? null;
            $receiptRecordedByUserId = (int) ($hrReceipt['actor_user_id'] ?? 0);
        }

        $acknowledged = !empty($ack) || $receiptOutcome === 'acknowledged';
        $ackAt = !empty($ack) ? ($ack['created_at'] ?? null) : ($receiptOutcome === 'acknowledged' ? $receiptRecordedAt : null);
        $ackBy = !empty($ack) ? (int) ($ack['actor_user_id'] ?? 0) : ($receiptOutcome === 'acknowledged' ? $receiptRecordedByUserId : 0);
        $ackNote = !empty($ack)
            ? (string) ($ack['metadata']['acknowledgement_note'] ?? '')
            : ($receiptOutcome === 'acknowledged' ? $receiptNote : '');

        return array(
            'state' => $acknowledged ? 'acknowledged' : (!empty($issued) ? 'issued' : 'pending_issue'),
            'issued_at' => $issued['created_at'] ?? null,
            'issued_by_user_id' => (int) ($issued['actor_user_id'] ?? 0),
            'warning_message' => (string) ($issued['metadata']['warning_message'] ?? ''),
            'policy_reference' => (string) ($issued['metadata']['policy_reference'] ?? ''),
            'acknowledged_at' => $ackAt,
            'acknowledged_by_user_id' => $ackBy,
            'acknowledgement_note' => $ackNote,
            'receipt_outcome' => $receiptOutcome,
            'receipt_note' => $receiptNote,
            'receipt_recorded_by_hr' => $receiptRecordedByHr ? 1 : 0,
            'receipt_recorded_at' => $receiptRecordedAt,
            'receipt_recorded_by_user_id' => $receiptRecordedByUserId,
        );
    }

    /**
     * Record the employee's retention response as an HR-owned outcome.
     *
     * Simplified ER rule: HR may record the response gathered by phone, meeting,
     * email, or other channel. ER completion never waits for the employee to log in.
     * Any actual Exit withdrawal remains an independent Exit Management workflow.
     */
    public function recordRetentionDecision($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $this->requireCase($brandId, $caseId);

        $actionId = (int) ($payload['action_id'] ?? 0);
        $employeeDecision = strtolower(trim((string) ($payload['employee_decision'] ?? '')));
        $note = trim((string) ($payload['decision_note'] ?? ($payload['notes'] ?? '')));
        if ($actionId <= 0) {
            throw new \InvalidArgumentException('Retention review action is required.');
        }
        if (!in_array($employeeDecision, array('considering', 'accepted', 'declined', 'no_response'), true)) {
            throw new \InvalidArgumentException('Employee decision must be considering, accepted, declined, or no response.');
        }

        $action = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_actions
             WHERE brand_id=? AND case_id=? AND id=? AND action_code='retention_review' LIMIT 1",
            array($brandId, $caseId, $actionId)
        );
        if (empty($action)) {
            throw new \InvalidArgumentException('Retention review was not found.');
        }
        if ((string) ($action['status'] ?? '') === 'cancelled') {
            throw new \LogicException('Cancelled retention reviews cannot accept an employee decision.');
        }

        $sourceExit = $this->sourceExitForCase($brandId, $caseId);
        if (empty($sourceExit['id'])) {
            throw new \LogicException('Retention review is available only for an Employee Relations case opened from an Exit.');
        }
        if (strtolower(trim((string) ($sourceExit['exit_type'] ?? ''))) !== 'resignation') {
            throw new \LogicException('Retention review is available only for a linked voluntary resignation Exit.');
        }

        $exitStatus = strtolower(trim((string) ($sourceExit['status'] ?? '')));
        $previous = $this->latestRetentionDecision($brandId, $caseId, $actionId);
        if ((string) ($previous['employee_decision'] ?? '') === $employeeDecision && $note === (string) ($previous['decision_note'] ?? '')) {
            return array(
                'idempotent' => true,
                'action' => $action,
                'retention' => array_merge($previous, array('linked_exit' => $sourceExit)),
            );
        }
        if (in_array($exitStatus, array('completed', 'withdrawn', 'cancelled', 'rejected'), true)) {
            throw new \LogicException('Retention decision is no longer available because the linked Exit is already ' . str_replace('_', ' ', $exitStatus) . '.');
        }

        $targetActionStatus = $employeeDecision === 'considering' ? 'in_progress' : 'completed';
        $updates = array(
            'status' => $targetActionStatus,
            'completed_at' => $targetActionStatus === 'completed' ? $this->now() : null,
            'updated_at' => $this->now(),
        );
        $this->updateRows('hrms_hr_case_actions', $updates, array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'id' => $actionId,
        ));
        $action = array_merge($action, $updates);

        $metadata = array(
            'action_id' => $actionId,
            'employee_decision' => $employeeDecision,
            'decision_note' => $note,
            'linked_exit_id' => (int) ($sourceExit['id'] ?? 0),
            'linked_exit_case_number' => (string) ($sourceExit['case_number'] ?? ''),
            'linked_exit_status' => (string) ($sourceExit['status'] ?? ''),
            'requires_employee_withdrawal' => 0,
            'exit_withdrawal_follow_up' => $employeeDecision === 'accepted' ? 1 : 0,
        );
        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.retention.employee_decision',
            'Retention employee decision recorded',
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'description' => $employeeDecision === 'accepted'
                    ? 'HR recorded that the employee accepted the retention proposal. Employee Relations work is complete; any Exit withdrawal is handled independently in Exit Management.'
                    : ($employeeDecision === 'declined'
                        ? 'HR recorded that the employee declined the retention proposal. The voluntary Exit continues independently.'
                        : ($employeeDecision === 'no_response'
                            ? 'HR recorded that no employee response was received. Employee Relations may continue without a self-service response.'
                            : 'HR recorded that the employee is still considering the retention proposal.')),
                'metadata' => $metadata,
                'visibility' => 'restricted',
            )
        );

        return array(
            'idempotent' => false,
            'action' => $action,
            'retention' => array_merge($metadata, array(
                'recorded_at' => $this->now(),
                'recorded_by_user_id' => $actorUserId,
                'linked_exit' => $sourceExit,
            )),
        );
    }

    private function resolveApproverIds($brandId, int $caseId, int $decisionId, int $levels, array $payload): array
    {
        $ids = array();
        if (isset($payload['approver_user_ids']) && is_array($payload['approver_user_ids'])) {
            foreach ($payload['approver_user_ids'] as $value) {
                $ids[] = (int) $value;
            }
        }
        if (empty($ids)) {
            for ($level = 1; $level <= $levels; $level++) {
                $key = 'approver_level_' . $level . '_user_id';
                if (isset($payload[$key])) {
                    $ids[] = (int) $payload[$key];
                }
            }
        }
        if (count($ids) < $levels) {
            $existing = $this->fetchAll(
                "SELECT approval_level, approver_user_id FROM hrms_hr_case_approvals
                 WHERE brand_id=? AND case_id=? AND decision_id=?
                 ORDER BY approval_level ASC, id ASC",
                array($brandId, $caseId, $decisionId)
            );
            if (!empty($existing)) {
                $ids = array();
                foreach ($existing as $row) {
                    $ids[] = (int) ($row['approver_user_id'] ?? 0);
                }
            }
        }
        $ids = array_slice($ids, 0, $levels);
        if (count($ids) !== $levels) {
            throw new \InvalidArgumentException('Select an approver for every required approval level.');
        }
        foreach ($ids as $id) {
            if ((int) $id <= 0) {
                throw new \InvalidArgumentException('Select an approver for every required approval level.');
            }
        }
        if (count(array_unique(array_map('intval', $ids))) !== count($ids)) {
            throw new \LogicException('Each approval level must be assigned to a different approver.');
        }
        return array_values(array_map('intval', $ids));
    }

    private function assertUserCanApprove($brandId, int $userId): void
    {
        if ($this->hasEffectivePermission($brandId, $userId, 'hr_cases.manage')
            || $this->hasEffectivePermission($brandId, $userId, 'hr_cases.approve')) {
            return;
        }
        throw new \LogicException('Selected approver does not have HR Case approval permission.');
    }

    private function hasEffectivePermission($brandId, int $userId, string $permissionKey): bool
    {
        $override = $this->fetchOne(
            "SELECT upo.allowed
             FROM hrms_user_permission_overrides upo
             INNER JOIN hrms_permissions p ON p.id=upo.permission_id AND p.status='active'
             WHERE upo.brand_id=? AND upo.user_id=? AND p.permission_key=?
               AND upo.factor_branch_id IS NULL
             ORDER BY upo.id DESC LIMIT 1",
            array($brandId, $userId, $permissionKey)
        );
        if (array_key_exists('allowed', $override)) {
            return (int) $override['allowed'] === 1;
        }

        $rolePermission = $this->fetchOne(
            "SELECT rp.id
             FROM hrms_user_roles ur
             INNER JOIN hrms_roles r ON r.id=ur.role_id AND r.status='active'
             INNER JOIN hrms_role_permissions rp ON rp.role_id=ur.role_id
             INNER JOIN hrms_permissions p ON p.id=rp.permission_id AND p.status='active'
             WHERE ur.brand_id=? AND ur.user_id=? AND ur.status='active' AND ur.is_primary=1 AND p.permission_key=?
             LIMIT 1",
            array($brandId, $userId, $permissionKey)
        );
        return !empty($rolePermission['id']);
    }

    public function approvalLevelsForSeverity(string $severity): int
    {
        // Simplified ER V1: one authorised HR owner makes and finalizes the decision.
        // The approval tables/API remain available for legacy/history and a future
        // optional policy mode, but new decisions do not require another user.
        return 0;
    }

    public function hasApprovedSeparationAction($brandId, int $caseId): bool
    {
        $actions = $this->fetchAll(
            "SELECT a.action_code
             FROM hrms_hr_case_actions a
             INNER JOIN hrms_hr_case_decisions d
                ON d.id=a.decision_id AND d.case_id=a.case_id AND d.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.case_id=?
               AND a.status IN ('pending','in_progress','completed')
               AND d.status='finalized'",
            array($brandId, $caseId)
        );
        foreach ($actions as $action) {
            if (HrCaseVocabularyService::isSeparationCode($action['action_code'] ?? '')) {
                return true;
            }
        }

        $decisions = $this->fetchAll(
            "SELECT decision_code FROM hrms_hr_case_decisions
             WHERE brand_id=? AND case_id=? AND status='finalized'",
            array($brandId, $caseId)
        );
        foreach ($decisions as $decision) {
            if (HrCaseVocabularyService::isSeparationCode($decision['decision_code'] ?? '')) {
                return true;
            }
        }
        return false;
    }

    private function assertApproverNoConflict($brandId, int $caseId, int $approverUserId): void
    {
        if ($approverUserId <= 0) {
            return;
        }
        $case = $this->fetchOne(
            'SELECT reporter_user_id, primary_subject_user_id, primary_affected_user_id, conflict_of_interest_flag
             FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            return;
        }
        $reporter = (int) ($case['reporter_user_id'] ?? 0);
        $subject = (int) ($case['primary_subject_user_id'] ?? 0);
        $affected = (int) ($case['primary_affected_user_id'] ?? 0);
        if ($approverUserId === $subject || $approverUserId === $reporter || $approverUserId === $affected) {
            throw new \LogicException('Approver cannot be the case subject, reporter, or affected employee.');
        }
        if (!empty($case['conflict_of_interest_flag'])) {
            $participant = $this->fetchOne(
                "SELECT id FROM hrms_hr_case_participants
                 WHERE brand_id=? AND case_id=? AND user_id=? AND status='active'
                   AND participant_role IN ('subject','reporter','affected','witness')
                 LIMIT 1",
                array($brandId, $caseId, $approverUserId)
            );
            if (!empty($participant['id'])) {
                throw new \LogicException('Approver has a conflict of interest on this case.');
            }
        }
    }

    private function assertUserInBrand($brandId, int $userId, string $label): void
    {
        if ($userId <= 0) {
            return;
        }
        $row = $this->fetchOne(
            "SELECT id FROM hrms_users WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $userId)
        );
        if (empty($row['id'])) {
            throw new \InvalidArgumentException($label . ' must be an active employee in the current brand.');
        }
    }

    /**
     * Retention is a governed follow-up for HR Cases that originated from an active
     * voluntary Exit. It never withdraws or mutates that Exit by itself.
     */
    private function assertRetentionReviewEligible($brandId, int $caseId, array $payload): void
    {
        $notes = trim((string) ($payload['notes'] ?? ''));
        if ($notes === '') {
            throw new \InvalidArgumentException('Describe the proposed retention intervention before starting the review.');
        }

        $sourceExit = $this->sourceExitForCase($brandId, $caseId);
        if (empty($sourceExit['id'])) {
            throw new \LogicException('Retention review is available only for an Employee Relations case opened from an Exit.');
        }

        if (strtolower(trim((string) ($sourceExit['exit_type'] ?? ''))) !== 'resignation') {
            throw new \LogicException('Retention review is available only for a linked voluntary resignation Exit.');
        }

        $exitStatus = strtolower(trim((string) ($sourceExit['status'] ?? '')));
        if (in_array($exitStatus, array('completed', 'withdrawn', 'cancelled', 'rejected'), true)) {
            throw new \LogicException('Retention review is no longer available because the linked Exit is already ' . str_replace('_', ' ', $exitStatus) . '.');
        }

        $existing = $this->fetchOne(
            "SELECT id,status FROM hrms_hr_case_actions
             WHERE brand_id=? AND case_id=? AND action_code='retention_review'
               AND status IN ('pending','in_progress','completed')
             ORDER BY id DESC LIMIT 1",
            array($brandId, $caseId)
        );
        if (!empty($existing['id'])) {
            throw new \LogicException('A retention review already exists for this HR Case.');
        }
    }

    private function sourceExitForCase($brandId, int $caseId): array
    {
        return $this->fetchOne(
            "SELECT e.id,e.case_number,e.status,e.exit_type,e.user_id,e.approved_last_working_date,e.requested_last_working_date
             FROM hrms_hr_case_links l
             INNER JOIN hrms_exit_records e
                ON e.brand_id=l.brand_id AND e.id=l.linked_entity_id
             WHERE l.brand_id=? AND l.case_id=?
               AND l.linked_entity_type IN ('exit_case','exit') AND l.link_role='from_exit'
             ORDER BY l.id DESC LIMIT 1",
            array($brandId, $caseId)
        );
    }

    private function latestRetentionDecision($brandId, int $caseId, int $actionId = 0): array
    {
        $row = $this->fetchOne(
            "SELECT metadata_json,created_at,actor_user_id
             FROM hrms_hr_case_events
             WHERE brand_id=? AND case_id=? AND event_key='hr_case.retention.employee_decision'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $caseId)
        );
        if (empty($row)) {
            return array();
        }
        $metadata = array();
        if (is_string($row['metadata_json'] ?? null) && trim((string) $row['metadata_json']) !== '') {
            $decoded = json_decode((string) $row['metadata_json'], true);
            if (is_array($decoded)) {
                $metadata = $decoded;
            }
        }
        if ($actionId > 0 && !empty($metadata['action_id']) && (int) $metadata['action_id'] !== $actionId) {
            return array();
        }
        $metadata['recorded_at'] = $row['created_at'] ?? null;
        $metadata['recorded_by_user_id'] = (int) ($row['actor_user_id'] ?? 0);
        return $metadata;
    }

    private function isDisciplinaryWarningCode(string $code): bool
    {
        return in_array($code, array('written_warning', 'final_warning'), true);
    }

    private function latestDisciplinaryEvent($brandId, int $caseId, int $actionId, string $eventKey): array
    {
        $rows = $this->fetchAll(
            'SELECT id, actor_user_id, metadata_json, created_at FROM hrms_hr_case_events WHERE brand_id=? AND case_id=? AND event_key=? ORDER BY id DESC',
            array($brandId, $caseId, $eventKey)
        );
        foreach ($rows as $row) {
            $metadata = array();
            if (is_string($row['metadata_json'] ?? null) && trim((string) $row['metadata_json']) !== '') {
                $decoded = json_decode((string) $row['metadata_json'], true);
                if (is_array($decoded)) {
                    $metadata = $decoded;
                }
            }
            if ((int) ($metadata['action_id'] ?? 0) !== $actionId) {
                continue;
            }
            $row['metadata'] = $metadata;
            return $row;
        }
        return array();
    }

    private function requireCase($brandId, int $caseId): array
    {
        $case = $this->fetchOne(
            'SELECT * FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }
        if (in_array((string) ($case['status'] ?? ''), array('closed', 'cancelled'), true)) {
            throw new \LogicException('Closed or cancelled cases cannot accept decision updates.');
        }
        return $case;
    }

    private function pick($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }
}
