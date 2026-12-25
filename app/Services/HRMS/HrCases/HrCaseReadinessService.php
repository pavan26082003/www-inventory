<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Business-readiness gate for resolving and closing Employee Relations cases.
 * The state machine controls legal status edges; this service controls whether
 * the underlying case work is actually complete enough to use those edges.
 * PHP 7.4 compatible.
 */
class HrCaseReadinessService extends HRMSBaseModel
{
    public function evaluate($brandId, int $caseId): array
    {
        $case = $this->fetchOne(
            'SELECT id, brand_id, status, case_number FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }

        $status = (string) ($case['status'] ?? '');
        if (in_array($status, array('cancelled', 'closed'), true)) {
            // Terminal cases have no remaining readiness work. In particular, a
            // cancelled intake must not misleadingly ask HR to finalize a decision.
            return array(
                'status' => $status,
                'work_ready' => true,
                'can_resolve' => false,
                'can_close' => false,
                'blockers' => array(),
                'decision' => array('id' => 0, 'code' => '', 'finalized' => false),
                'approvals' => array('required' => 0, 'total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'unassigned' => 0),
                'actions' => array('total' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'cancelled' => 0),
                'links' => array('exit_referral' => false, 'pip_referral' => false),
                'referral_requirements' => array('exit_required' => false, 'pip_required' => false),
            );
        }

        $decision = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_decisions
             WHERE brand_id=? AND case_id=? AND status='finalized'
             ORDER BY decided_at DESC, id DESC LIMIT 1",
            array($brandId, $caseId)
        );

        $blockers = array();
        $decisionId = (int) ($decision['id'] ?? 0);
        $decisionCode = HrCaseVocabularyService::normalizeDecisionCode($decision['decision_code'] ?? '', false);
        if ($decisionId <= 0) {
            $blockers[] = 'Finalize the HR Case decision.';
        }

        $approval = array(
            'required' => 0,
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'rejected' => 0,
            'unassigned' => 0,
        );
        if ($decisionId > 0 && !empty($decision['requires_approval'])) {
            // Legacy approval rows are retained for audit/history, but the simplified
            // Employee Relations operating model no longer allows another user to
            // block the authorised HR owner from completing the case.
            $counts = $this->fetchOne(
                "SELECT COUNT(*) AS total,
                        SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending_total,
                        SUM(CASE WHEN status='approved' THEN 1 ELSE 0 END) AS approved_total,
                        SUM(CASE WHEN status='rejected' THEN 1 ELSE 0 END) AS rejected_total,
                        SUM(CASE WHEN approver_user_id IS NULL OR approver_user_id=0 THEN 1 ELSE 0 END) AS unassigned_total
                 FROM hrms_hr_case_approvals
                 WHERE brand_id=? AND case_id=? AND decision_id=?",
                array($brandId, $caseId, $decisionId)
            );
            $approval = array(
                'required' => 0,
                'total' => (int) ($counts['total'] ?? 0),
                'pending' => (int) ($counts['pending_total'] ?? 0),
                'approved' => (int) ($counts['approved_total'] ?? 0),
                'rejected' => (int) ($counts['rejected_total'] ?? 0),
                'unassigned' => (int) ($counts['unassigned_total'] ?? 0),
                'legacy_informational' => 1,
            );
        }

        $actionCounts = $this->fetchOne(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status='pending' THEN 1 ELSE 0 END) AS pending_total,
                    SUM(CASE WHEN status='in_progress' THEN 1 ELSE 0 END) AS in_progress_total,
                    SUM(CASE WHEN status='completed' THEN 1 ELSE 0 END) AS completed_total,
                    SUM(CASE WHEN status='cancelled' THEN 1 ELSE 0 END) AS cancelled_total
             FROM hrms_hr_case_actions
             WHERE brand_id=? AND case_id=?",
            array($brandId, $caseId)
        );
        $actions = array(
            'total' => (int) ($actionCounts['total'] ?? 0),
            'pending' => (int) ($actionCounts['pending_total'] ?? 0),
            'in_progress' => (int) ($actionCounts['in_progress_total'] ?? 0),
            'completed' => (int) ($actionCounts['completed_total'] ?? 0),
            'cancelled' => (int) ($actionCounts['cancelled_total'] ?? 0),
        );
        if ($actions['pending'] > 0 || $actions['in_progress'] > 0) {
            $blockers[] = 'Complete or cancel all open corrective actions.';
        }

        $links = array(
            'exit_referral' => false,
            'pip_referral' => false,
        );
        $linkRows = $this->fetchAll(
            "SELECT linked_entity_type, link_role, linked_entity_id
             FROM hrms_hr_case_links
             WHERE brand_id=? AND case_id=?
               AND ((linked_entity_type='exit' AND link_role='exit_referral')
                 OR (linked_entity_type='pip_referral' AND link_role='pip_referral'))",
            array($brandId, $caseId)
        );
        foreach ($linkRows as $link) {
            if ((string) ($link['linked_entity_type'] ?? '') === 'exit'
                && (string) ($link['link_role'] ?? '') === 'exit_referral'
                && (int) ($link['linked_entity_id'] ?? 0) > 0) {
                $links['exit_referral'] = true;
            }
            if ((string) ($link['linked_entity_type'] ?? '') === 'pip_referral'
                && (string) ($link['link_role'] ?? '') === 'pip_referral') {
                $links['pip_referral'] = true;
            }
        }

        // Referral readiness must use the same controlled vocabulary semantics as
        // HrCaseDecisionService::hasApprovedSeparationAction(). A finalized
        // decision may express the outcome itself, or an approved corrective action
        // may carry the separation/PIP code. Do not allow a case to resolve merely
        // because the decision and action paths happened to use different fields.
        $actionCodes = $this->fetchAll(
            "SELECT a.action_code
             FROM hrms_hr_case_actions a
             INNER JOIN hrms_hr_case_decisions d
                ON d.id=a.decision_id AND d.case_id=a.case_id AND d.brand_id=a.brand_id
             WHERE a.brand_id=? AND a.case_id=?
               AND a.status IN ('pending','in_progress','completed')
               AND d.status='finalized'",
            array($brandId, $caseId)
        );
        $actionRequiresExit = false;
        $actionRequiresPip = false;
        foreach ($actionCodes as $actionCodeRow) {
            $actionCode = $actionCodeRow['action_code'] ?? '';
            if (HrCaseVocabularyService::isSeparationCode($actionCode)) {
                $actionRequiresExit = true;
            }
            if (HrCaseVocabularyService::normalizeActionCode($actionCode, false) === 'pip_referral') {
                $actionRequiresPip = true;
            }
        }

        $requiresExitReferral = $decisionId > 0
            && (HrCaseVocabularyService::isSeparationCode($decisionCode) || $actionRequiresExit);
        $requiresPipReferral = $decisionId > 0
            && (HrCaseVocabularyService::isPipCode($decisionCode) || $actionRequiresPip);

        if ($requiresExitReferral && !$links['exit_referral']) {
            $blockers[] = 'Create the approved Exit referral before resolving this case.';
        }

        if ($requiresPipReferral && !$links['pip_referral']) {
            $blockers[] = 'Record the PIP coordination referral before resolving this case.';
        }

        $blockers = array_values(array_unique($blockers));
        $workReady = empty($blockers);

        return array(
            'status' => $status,
            'work_ready' => $workReady,
            'can_resolve' => $workReady && $status === 'action_pending',
            'can_close' => $workReady && $status === 'resolved',
            'blockers' => $blockers,
            'decision' => array(
                'id' => $decisionId,
                'code' => $decisionCode,
                'finalized' => $decisionId > 0,
            ),
            'approvals' => $approval,
            'actions' => $actions,
            'links' => $links,
            'referral_requirements' => array(
                'exit_required' => $requiresExitReferral,
                'pip_required' => $requiresPipReferral,
            ),
        );
    }

    public function assertReadyForTransition($brandId, int $caseId, string $targetStatus): array
    {
        if (!in_array($targetStatus, array('resolved', 'closed'), true)) {
            return array();
        }

        $readiness = $this->evaluate($brandId, $caseId);
        $ready = $targetStatus === 'resolved'
            ? !empty($readiness['can_resolve'])
            : !empty($readiness['can_close']);
        if (!$ready) {
            $blockers = isset($readiness['blockers']) && is_array($readiness['blockers'])
                ? $readiness['blockers']
                : array();
            if (empty($blockers)) {
                $blockers[] = $targetStatus === 'resolved'
                    ? 'Case is not ready to resolve from its current stage.'
                    : 'Case must be resolved before it can be closed.';
            }
            throw new \LogicException('HR Case is not ready to ' . $targetStatus . ': ' . implode(' ', $blockers));
        }
        return $readiness;
    }
}
