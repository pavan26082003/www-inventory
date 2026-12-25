<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalWorkflowModel;

/**
 * Approval/workflow use-case service for Review & Finalize.
 * Owns safe backfill and approval actions while reusing the same model/transaction.
 * PHP 7.4 compatible.
 */
class AppraisalWorkflowService extends AppraisalWorkflowModel
{
    public function backfillApprovalDeskQueue($brandId, int $actorUserId, array $viewerContext = [], array $filters = [], array $meta = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $actorUserId = (int) $actorUserId;

        if (!$this->canManageApprovalDeskFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to build appraisal approval queue.');
        }
        if (empty($this->approvalWorkflowSchemaStatus()['schema_ready'])) {
            throw new \RuntimeException('Approval workflow tables are not installed yet. Import database/hrms_appraisal_enterprise_workflow_schema.sql.');
        }

        $candidates = $this->approvalBackfillCandidateRows($brandId, $filters);
        $summary = array(
            'scanned' => count($candidates),
            'department_steps_created' => 0,
            'department_steps_auto_approved' => 0,
            'management_steps_created' => 0,
            'recommendations_synced' => 0,
            'skipped' => 0,
        );

        foreach ($candidates as $row) {
            $assignmentId = (int) ($row['assignment_id'] ?? 0);
            $cycleId = (int) ($row['cycle_id'] ?? 0);
            $employeeUserId = (int) ($row['employee_user_id'] ?? 0);
            $assignmentStatus = (string) ($row['assignment_status'] ?? '');

            if ($assignmentId <= 0 || $cycleId <= 0 || $employeeUserId <= 0) {
                $summary['skipped']++;
                continue;
            }

            $deptInitialStatus = $assignmentStatus === 'manager_submitted' ? 'pending' : 'approved';
            $deptRemark = $deptInitialStatus === 'approved'
                ? 'Backfilled as approved because this appraisal had already moved beyond manager submission before Approval Desk was enabled.'
                : 'Backfilled from an existing manager-submitted appraisal.';

            if ($this->ensureApprovalStepRow(
                $brandId,
                $cycleId,
                $assignmentId,
                $employeeUserId,
                'department_head',
                'Department / Functional Head Review',
                1,
                $actorUserId,
                $deptInitialStatus,
                $deptRemark
            )) {
                $summary['department_steps_created']++;
                if ($deptInitialStatus === 'approved') {
                    $summary['department_steps_auto_approved']++;
                }
            }

            if ($assignmentStatus === 'finalized' || !empty($row['final_result_id'])) {
                if ($this->ensureApprovalStepRow(
                    $brandId,
                    $cycleId,
                    $assignmentId,
                    $employeeUserId,
                    'management',
                    'Management Final Approval',
                    2,
                    $actorUserId,
                    'pending',
                    'Backfilled from an existing finalized appraisal waiting for management approval / publication.'
                )) {
                    $summary['management_steps_created']++;
                }
            }

            $managerRecommendation = $this->decodeJsonArray($row['manager_recommendation_json'] ?? null);
            if (!empty($managerRecommendation) || !empty($row['manager_review_id'])) {
                $beforeCount = $this->countRecommendationRecords($brandId, $assignmentId);
                $this->syncManagerRecommendations($brandId, $cycleId, $assignmentId, $employeeUserId, $managerRecommendation, $actorUserId);
                $afterCount = $this->countRecommendationRecords($brandId, $assignmentId);
                if ($afterCount > $beforeCount) {
                    $summary['recommendations_synced'] += ($afterCount - $beforeCount);
                }
            }
        }

        $this->writeAppraisalAudit(
            $brandId,
            $actorUserId,
            'appraisal_approval.queue_backfilled',
            array(),
            array('summary' => $summary),
            $meta
        );

        return array(
            'backfill' => $summary,
            'page' => $this->getApprovalDeskPageData($brandId, $actorUserId, $filters, $viewerContext),
        );
    }

    public function saveApprovalDeskAction($brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->saveApprovalDeskAction($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $viewerUserId = (int) $viewerUserId;
        if (!$this->canManageApprovalDeskFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to manage appraisal approvals.');
        }
        if (empty($this->approvalWorkflowSchemaStatus()['schema_ready'])) {
            throw new \RuntimeException('Approval workflow tables are not installed yet. Import database/hrms_appraisal_enterprise_workflow_schema.sql.');
        }

        $assignmentId = (int) ($payload['assignment_id'] ?? 0);
        $stepKey = $this->cleanString($payload['step_key'] ?? ($payload['level'] ?? 'management'), 40);
        if (!in_array($stepKey, array('department_head','functional_head','management'), true)) {
            $stepKey = 'management';
        }
        if ($stepKey === 'functional_head') {
            $stepKey = 'department_head';
        }
        if ($stepKey === 'department_head' && !$this->canManageDepartmentApprovalFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to act on Department / Functional Head approval.');
        }
        if ($stepKey === 'management' && !$this->canManageManagementApprovalFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to act on Management final approval.');
        }
        $action = $this->cleanString($payload['action'] ?? 'approve', 40);
        if (!in_array($action, array('approve','reject','send_back','skip'), true)) {
            $action = 'approve';
        }
        $managementDecisions = is_array($payload['recommendation_decisions'] ?? null) ? $payload['recommendation_decisions'] : array();
        $outcomeSync = null;
        $sendBackTo = strtolower($this->cleanString($payload['send_back_to'] ?? '', 30));
        if ($action === 'send_back' && $stepKey === 'department_head') {
            if (!in_array($sendBackTo, array('employee','manager'), true)) {
                $sendBackTo = 'manager';
            }
        } elseif ($action === 'send_back' && $stepKey === 'management') {
            // Management corrections always return to HR Calibration. The existing
            // approval table does not need a new enum value because the assignment
            // lifecycle and audit trail are the source of truth for this handoff.
            $sendBackTo = 'calibration';
        } else {
            $sendBackTo = '';
        }
        $remarks = $this->cleanString($payload['remarks'] ?? '', 2500);
        if ($assignmentId <= 0) {
            throw new \RuntimeException('Select an appraisal assignment first.');
        }
        if (in_array($action, array('reject','send_back'), true) && strlen(trim($remarks)) < 5) {
            throw new \RuntimeException('Add a short reason before rejecting or sending back.');
        }

        $before = $this->getApprovalDeskAssignmentDetail($brandId, $assignmentId);
        if (empty($before)) {
            throw new \RuntimeException('Appraisal assignment was not found.');
        }
        if (in_array((string) ($before['assignment_status'] ?? ''), array('published','archived','cancelled'), true)) {
            throw new \RuntimeException('This appraisal is already published or closed.');
        }

        $assignmentStatus = (string) ($before['assignment_status'] ?? '');
        $hasFinalResult = !empty($before['final_result_id']);
        $deptStatus = (string) ($before['department_approval_status'] ?? 'pending');
        $mgmtStatus = (string) ($before['management_approval_status'] ?? 'not_ready');
        $deptComplete = in_array($deptStatus, array('approved','skipped'), true)
            || in_array($assignmentStatus, array('hr_calibration','finalized'), true);

        if ($stepKey === 'department_head') {
            if (!in_array($assignmentStatus, array('manager_submitted','hr_calibration','finalized'), true)) {
                throw new \RuntimeException('Department / Functional Head approval is available only after manager review is submitted.');
            }
            if (in_array($deptStatus, array('approved','skipped'), true) && in_array($action, array('approve','skip'), true)) {
                throw new \RuntimeException('Department / Functional Head approval is already completed.');
            }
            if (in_array($deptStatus, array('rejected','sent_back'), true)) {
                throw new \RuntimeException('This department approval step was already closed. Re-submit the manager review to create a fresh approval step.');
            }
        }

        if ($stepKey === 'management') {
            if (!$hasFinalResult && $assignmentStatus !== 'finalized') {
                throw new \RuntimeException('Management approval is available only after HR finalizes the appraisal result.');
            }
            if (!$deptComplete) {
                throw new \RuntimeException('Department / Functional Head approval must be completed before management approval.');
            }
            if (in_array($mgmtStatus, array('approved','skipped'), true) && in_array($action, array('approve','skip'), true)) {
                throw new \RuntimeException('Management final approval is already completed.');
            }
            if (in_array($mgmtStatus, array('rejected','sent_back'), true)) {
                throw new \RuntimeException('This management approval step was already closed. HR must re-finalize the appraisal to create a fresh management approval step.');
            }
        }

        $status = array(
            'approve' => 'approved',
            'reject' => 'rejected',
            'send_back' => 'sent_back',
            'skip' => 'skipped',
        )[$action];
        $levelNo = $stepKey === 'management' ? 2 : 1;
        $stepLabel = $stepKey === 'management' ? 'Management Final Approval' : 'Department / Functional Head Review';
        $now = date('Y-m-d H:i:s');
        $steps = $this->tables['approval_steps'];
        $existing = $this->fetchOne(
            "SELECT * FROM {$steps} WHERE brand_id = ? AND assignment_id = ? AND step_key = ? AND status = 'pending' ORDER BY id DESC LIMIT 1",
            array($brandId, $assignmentId, $stepKey)
        );
        $row = array(
            'brand_id' => $brandId,
            'cycle_id' => (int) ($before['cycle_id'] ?? 0),
            'assignment_id' => $assignmentId,
            'employee_user_id' => (int) ($before['employee_user_id'] ?? 0),
            'approval_level' => $levelNo,
            'step_key' => $stepKey,
            'step_label' => $stepLabel,
            'approver_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'approver_role' => $stepKey === 'management' ? 'management' : 'department_head',
            'status' => $status,
            'remarks' => $remarks !== '' ? $remarks : null,
            'acted_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'acted_at' => $now,
            'updated_at' => $now,
        );
        if (!empty($existing['id'])) {
            $this->dbUpdateRow($steps, $row, array('brand_id' => $brandId, 'id' => (int) $existing['id']));
        } else {
            $row['created_by_user_id'] = $viewerUserId > 0 ? $viewerUserId : null;
            $row['created_at'] = $now;
            $this->dbInsertRow($steps, $row);
        }

        $assignmentUpdates = array('updated_at' => $now);
        if ($action === 'send_back') {
            if ($stepKey === 'management') {
                // Reopen the existing calibration as an editable revision. Re-finalizing
                // it creates a fresh Management Approval step through the existing
                // ensureManagementApprovalStep() path while preserving old history.
                $assignmentUpdates['status'] = 'hr_calibration';
                if (!empty($before['calibration_id']) && $this->hasTable($this->tables['calibrations'])) {
                    $this->dbUpdateRow($this->tables['calibrations'], array(
                        'status' => 'calibrated',
                        'updated_at' => $now,
                    ), array(
                        'brand_id' => $brandId,
                        'id' => (int) $before['calibration_id'],
                    ));
                }
                $this->applyManagementRecommendationDecisions($brandId, $assignmentId, $viewerUserId, 'deferred', $managementDecisions);
            } else {
                $this->cancelPendingApprovalSteps($brandId, $assignmentId, array('management'));
                $reviews = $this->tables['reviews'];
                $managerReview = $this->fetchOne(
                    "SELECT * FROM {$reviews} WHERE brand_id = ? AND assignment_id = ? AND review_type = 'manager' AND COALESCE(status,'') <> 'superseded' ORDER BY id DESC LIMIT 1",
                    array($brandId, $assignmentId)
                );
                if ($sendBackTo === 'employee') {
                    $assignmentUpdates['status'] = 'sent_back_to_employee';
                    $assignmentUpdates['manager_submitted_at'] = null;
                    if (!empty($managerReview['id'])) {
                        $recommendation = $this->decodeJsonArray($managerReview['recommendation_json'] ?? null);
                        $recommendation['sent_back_reason'] = $remarks;
                        $recommendation['send_back_to'] = 'employee';
                        $recommendation['sent_back_at'] = $now;
                        $recommendation['sent_back_by_stage'] = 'department_approval';
                        $this->dbUpdateRow($reviews, array(
                            'status' => 'sent_back',
                            'comments' => $remarks,
                            'recommendation_json' => $this->encodeJson($recommendation),
                            'updated_at' => $now,
                        ), array('brand_id' => $brandId, 'id' => (int) $managerReview['id']));
                    }
                } else {
                    $assignmentUpdates['status'] = 'manager_draft';
                    $assignmentUpdates['manager_submitted_at'] = null;
                    if (!empty($managerReview['id'])) {
                        $recommendation = $this->decodeJsonArray($managerReview['recommendation_json'] ?? null);
                        $recommendation['sent_back_reason'] = $remarks;
                        $recommendation['send_back_to'] = 'manager';
                        $recommendation['sent_back_at'] = $now;
                        $recommendation['sent_back_by_stage'] = 'department_approval';
                        $this->dbUpdateRow($reviews, array(
                            'status' => 'draft',
                            'comments' => $remarks,
                            'recommendation_json' => $this->encodeJson($recommendation),
                            'updated_at' => $now,
                        ), array('brand_id' => $brandId, 'id' => (int) $managerReview['id']));
                    }
                }
            }
            $this->dbUpdateRow($this->tables['assignments'], $assignmentUpdates, array('brand_id' => $brandId, 'id' => $assignmentId));
        } elseif ($action === 'reject') {
            $this->cancelPendingApprovalSteps($brandId, $assignmentId, $stepKey === 'management' ? array() : array('management'));
            if ($stepKey === 'management') {
                $this->applyManagementRecommendationDecisions($brandId, $assignmentId, $viewerUserId, 'rejected', $managementDecisions);
            }
        } elseif ($action === 'approve' || $action === 'skip') {
            if ($stepKey !== 'management') {
                if (in_array($assignmentStatus, array('manager_submitted'), true)) {
                    $assignmentUpdates['status'] = 'hr_calibration';
                    $this->dbUpdateRow($this->tables['assignments'], $assignmentUpdates, array('brand_id' => $brandId, 'id' => $assignmentId));
                }
            } else {
                $this->applyManagementRecommendationDecisions($brandId, $assignmentId, $viewerUserId, 'approved', $managementDecisions);
                $outcomeSync = $this->syncOutcomePackageFromApprovedRecommendations($brandId, $assignmentId, $viewerUserId, $meta);
            }
        }

        $after = $this->getApprovalDeskAssignmentDetail($brandId, $assignmentId);
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_approval.' . $action, $before ?: array(), $after ?: array(), $meta);
        $this->notifyApprovalActionEvent($brandId, $viewerUserId, $after ?: $before, $stepKey, $action, $remarks, $sendBackTo);
        return array(
            'selected_assignment' => $after,
            'rows' => $this->fetchApprovalDeskRows($brandId, array('assignment_id' => $assignmentId), $viewerContext),
            'summary' => $this->approvalDeskSummary($this->fetchApprovalDeskRows($brandId, array(), $viewerContext)),
            'outcome_sync' => $outcomeSync,
        );
    }

    private function approvalBackfillCandidateRows($brandId, array $filters = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $assign = $this->tables['assignments'];
        $cycles = $this->tables['cycles'];
        $reviews = $this->tables['reviews'];
        $fr = $this->tables['final_results'];

        $where = array(
            'a.brand_id = ?',
            "a.status IN ('manager_submitted','hr_calibration','finalized')",
            "c.status NOT IN ('archived','cancelled')"
        );
        $params = array($brandId);

        if (!empty($filters['assignment_id'])) {
            $where[] = 'a.id = ?';
            $params[] = (int) $filters['assignment_id'];
        }
        if (!empty($filters['cycle_id'])) {
            $where[] = 'a.cycle_id = ?';
            $params[] = (int) $filters['cycle_id'];
        }

        $sql = "SELECT a.id AS assignment_id, a.brand_id, a.cycle_id, a.employee_user_id, a.status AS assignment_status,
                       fr.id AS final_result_id,
                       mr.id AS manager_review_id,
                       mr.recommendation_json AS manager_recommendation_json
                FROM {$assign} a
                INNER JOIN {$cycles} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
                LEFT JOIN {$fr} fr ON fr.assignment_id = a.id AND fr.brand_id = a.brand_id
                LEFT JOIN {$reviews} mr ON mr.assignment_id = a.id AND mr.brand_id = a.brand_id AND mr.review_type = 'manager' AND COALESCE(mr.status,'') <> 'superseded'
                WHERE " . implode(' AND ', $where) . "
                ORDER BY FIELD(a.status, 'manager_submitted','hr_calibration','finalized'), a.id ASC";

        return $this->fetchAll($sql, $params);
    }

    private function cancelPendingApprovalSteps($brandId, int $assignmentId, array $stepKeys = array()): void
    {
        if (!$this->hasTable($this->tables['approval_steps']) || $assignmentId <= 0) {
            return;
        }

        $steps = $this->tables['approval_steps'];
        $where = array('brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId), 'assignment_id' => (int) $assignmentId, 'status' => 'pending');
        if (!empty($stepKeys)) {
            foreach ($stepKeys as $stepKey) {
                $stepKey = trim((string) $stepKey);
                if ($stepKey === '') {
                    continue;
                }
                $this->dbUpdateRow($steps, array('status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')), array_merge($where, array('step_key' => $stepKey)));
            }
            return;
        }

        $this->dbUpdateRow($steps, array('status' => 'cancelled', 'updated_at' => date('Y-m-d H:i:s')), $where);
    }

    private function applyManagementRecommendationDecisions($brandId, int $assignmentId, int $actorUserId, string $defaultStatus, array $decisions = array()): void
    {
        if (!$this->hasTable($this->tables['recommendations']) || $assignmentId <= 0) { return; }
        if (!in_array($defaultStatus, array('approved','deferred','rejected'), true)) { return; }

        $byId = array();
        $byType = array();
        foreach ($decisions as $decision) {
            if (!is_array($decision)) { continue; }
            $status = strtolower(trim((string) ($decision['status'] ?? ($decision['decision'] ?? ''))));
            if (!in_array($status, array('approved','deferred','rejected'), true)) { continue; }
            $id = (int) ($decision['recommendation_id'] ?? ($decision['id'] ?? 0));
            $type = trim((string) ($decision['recommendation_type'] ?? ($decision['type'] ?? '')));
            if ($id > 0) { $byId[$id] = $status; }
            if ($type !== '') { $byType[$type] = $status; }
        }

        $records = $this->authoritativeRecommendationRecords($brandId, $assignmentId);
        $now = date('Y-m-d H:i:s');
        foreach ($records as $record) {
            $id = (int) ($record['id'] ?? 0);
            if ($id <= 0) { continue; }
            $type = (string) ($record['recommendation_type'] ?? '');
            $next = $byId[$id] ?? ($byType[$type] ?? $defaultStatus);
            // No-change is not an executable outcome but is still a valid final decision marker.
            $this->dbUpdateRow($this->tables['recommendations'], array(
                'recommendation_status' => $next,
                'approved_by_user_id' => $next === 'approved' && $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'id' => $id));
        }
    }

    private function notifyApprovalActionEvent($brandId, int $actorUserId, array $detail, string $stepKey, string $action, string $remarks = '', string $sendBackTo = ''): void
    {
        if (!$this->hasTable($this->tables['notifications'])) {
            return;
        }
        $employeeName = (string) ($detail['employee_name'] ?? 'Employee');
        $stepLabel = $stepKey === 'management' ? 'Management approval' : 'Department approval';
        $actionLabel = $this->labelText($action);
        $message = $stepLabel . ' was marked as ' . strtolower($actionLabel) . ' for ' . $employeeName . '.';
        if ($remarks !== '') {
            $message .= ' Note: ' . $remarks;
        }
        $recipient = null;
        if ($action === 'send_back') {
            if ($stepKey === 'management') {
                $recipient = (int) ($detail['hr_owner_user_id'] ?? 0);
            } elseif ($sendBackTo === 'employee') {
                $recipient = (int) ($detail['employee_user_id'] ?? 0);
            } else {
                $recipient = (int) ($detail['reviewer_user_id'] ?? 0);
            }
        } elseif ($action === 'reject') {
            $recipient = (int) ($detail['reviewer_user_id'] ?? 0);
        }
        $this->createAppraisalNotification($brandId, $recipient, $actorUserId, 'approval_' . $action, $stepLabel . ' ' . strtolower($actionLabel), $message, array(
            'cycle_id' => (int) ($detail['cycle_id'] ?? 0),
            'assignment_id' => (int) ($detail['assignment_id'] ?? 0),
            'final_result_id' => (int) ($detail['final_result_id'] ?? 0),
            'employee_user_id' => (int) ($detail['employee_user_id'] ?? 0),
            'employee_name' => $employeeName,
            'step_key' => $stepKey,
            'action' => $action,
        ));
    }
}
