<?php

namespace App\Models\HRMS\ExitManagement;

use App\Models\HRMS\HRMSBaseModel;
use App\Services\HRMS\ExitManagement\ExitStateMachineService;
use App\Services\HRMS\ExitManagement\ExitOffboardingService;

/**
 * Exit case workspace read/write model.
 *
 * Keeps employee, manager and HR inputs versioned, stores notice-period
 * decisions separately from payroll calculations, and exposes a dedicated
 * case timeline. PHP 7.4 compatible.
 */
class ExitCaseWorkspaceModel extends HRMSBaseModel
{
    public function getCaseWorkspace(int $brandId, int $exitId): array
    {
        $exitModel = new ExitManagementModel();
        $row = $exitModel->getExitById($brandId, $exitId);
        if (empty($row)) {
            throw new \InvalidArgumentException('Exit case was not found.');
        }

        // Workstreams are a derived operational projection only. A projection
        // refresh must never make the authoritative case workspace unreadable.
        // Keep this best-effort because older databases may temporarily lag a
        // projection migration while the Exit case itself remains valid.
        $projectionWarning = null;
        try {
            (new ExitOffboardingService())->refreshProjection($brandId, $exitId);
        } catch (\Throwable $e) {
            $projectionWarning = 'Operational workstream progress could not be refreshed. Authoritative Exit data is still available; retry the workspace before relying on workstream chips.';
            log_message('error', 'Exit workstream projection refresh failed for case ' . $exitId . ': ' . $e->getMessage());
        }

        $reviewHistory = $this->getReviewHistory($brandId, $exitId);
        $reviews = array(
            'employee_submission' => null,
            'manager_review' => null,
            'hr_review' => null,
        );

        foreach ($reviewHistory as $review) {
            $type = (string) ($review['review_type'] ?? '');
            if (array_key_exists($type, $reviews) && $reviews[$type] === null) {
                $reviews[$type] = $review;
            }
        }

        $notice = $this->getNoticeDetails($brandId, $exitId, $row);
        $readiness = $this->buildReadiness($row, $reviews, $notice);
        $closureReadiness = (new \App\Services\HRMS\ExitManagement\ExitReadinessService())->evaluate($brandId, $exitId);
        $employeeRelations = $this->getEmployeeRelationsBundle($brandId, $exitId);
        $retentionSummary = $this->buildRetentionSummary($row, $employeeRelations);

        return array(
            'row' => $row,
            'reviews' => $reviews,
            'review_history' => $reviewHistory,
            'notice' => $notice,
            'timeline' => $this->getTimeline($brandId, $exitId),
            'readiness' => $readiness,
            'closure_readiness' => $closureReadiness,
            'workstreams' => $this->getWorkstreams($brandId, $exitId),
            'projection_warning' => $projectionWarning,
            'tasks' => $this->getNormalizedTasks($brandId, $exitId),
            'waivers' => $this->getTaskWaivers($brandId, $exitId),
            'knowledge_transfer' => $this->getKnowledgeTransfer($brandId, $exitId),
            'integrations' => $this->getIntegrationLinks($brandId, $exitId),
            'access_actions' => $this->getAccessActions($brandId, $exitId),
            'documents' => (new \App\Services\HRMS\ExitManagement\ExitDocumentService())->hydrateDocuments($this->getDocuments($brandId, $exitId)),
            'acknowledgements' => $this->getAcknowledgements($brandId, $exitId),
            'exit_interview' => (new \App\Services\HRMS\ExitManagement\ExitInterviewService())->getForCase($brandId, $exitId),
            'employee_relations' => $employeeRelations,
            'retention_summary' => $retentionSummary,
            'operational_alerts' => $this->buildOperationalAlerts($brandId, $exitId),
            'settlement' => (new \App\Services\HRMS\ExitManagement\ExitSettlementService())->getBundle($brandId, $exitId),
            'clearance_domains' => (new \App\Services\HRMS\ExitManagement\ExitClearanceDomainService())->getBundle($brandId, $exitId),
        );
    }

    public function getBrandAuditEvents(int $brandId, array $filters = array()): array
    {
        $limit = max(1, min(300, (int) ($filters['limit'] ?? 200)));
        $search = trim((string) ($filters['q'] ?? ''));
        $where = 'event.brand_id = ?';
        $params = array($brandId);
        if (empty($filters['_can_view_confidential'])) {
            $where .= " AND COALESCE(exit_record.confidentiality,'standard')='standard'";
        }
        if ($search !== '') {
            $where .= ' AND (event.title LIKE ? OR event.event_key LIKE ? OR employee.display_name LIKE ? OR exit_record.case_number LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        return $this->fetchAll(
            "SELECT event.id,event.exit_record_id,event.employee_id,event.event_key,event.title,event.description,
                    event.actor_user_id,event.actor_role,event.actor_context,event.visibility,event.reason,event.source_module,
                    event.source_reference,event.request_id,event.created_at,exit_record.case_number,
                    employee.display_name AS employee_name,employee.employee_code,actor.display_name AS actor_name
             FROM hrms_exit_case_events event
             INNER JOIN hrms_exit_records exit_record ON exit_record.id=event.exit_record_id AND exit_record.brand_id=event.brand_id
             LEFT JOIN hrms_users employee ON employee.id=event.employee_id AND employee.brand_id=event.brand_id
             LEFT JOIN hrms_users actor ON actor.id=event.actor_user_id AND actor.brand_id=event.brand_id
             WHERE {$where}
             ORDER BY event.created_at DESC,event.id DESC LIMIT {$limit}",
            $params
        );
    }

    public function saveReview(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $exit = $this->requireExit($brandId, $exitId);
        $this->assertEditableState($exit, array('submitted', 'under_review', 'manager_review', 'hr_review', 'returned'), 'Case inputs can be changed only while the exit is under review.');
        $this->requireWorkspaceTable('hrms_exit_case_reviews');

        $reviewType = $this->pickValue(
            $payload['review_type'] ?? '',
            array('employee_submission', 'manager_review', 'hr_review'),
            ''
        );
        if ($reviewType === '') {
            throw new \InvalidArgumentException('Review type is required.');
        }

        if ($reviewType === 'employee_submission') {
            $exitEmployeeId = (int) ($exit['user_id'] ?? 0);
            if ($exitEmployeeId <= 0 || (int) $actorUserId !== $exitEmployeeId) {
                throw new \InvalidArgumentException('Only the exiting employee can submit the employee statement.');
            }
        }

        $existingReview = $this->fetchOne(
            'SELECT id, version_no, status FROM hrms_exit_case_reviews
             WHERE brand_id = ? AND exit_record_id = ? AND review_type = ?
             ORDER BY version_no DESC, id DESC LIMIT 1',
            array($brandId, $exitId, $reviewType)
        );
        if (!empty($existingReview) && (string) ($exit['status'] ?? '') !== 'returned') {
            throw new \LogicException('This review is locked after submission. Return the case for changes to create a new revision.');
        }

        $recommendationsByType = array(
            'employee_submission' => array('statement_submitted'),
            'manager_review' => array('no_recommendation', 'recommend_approve', 'recommend_reject', 'return_for_changes', 'retention_discussion', 'hold'),
            'hr_review' => array('approve', 'reject', 'return_for_changes', 'hold'),
        );
        $recommendation = $this->pickValue(
            $payload['recommendation'] ?? ($reviewType === 'employee_submission' ? 'statement_submitted' : ''),
            $recommendationsByType[$reviewType],
            ''
        );
        if ($recommendation === '') {
            throw new \InvalidArgumentException('Recommendation is required.');
        }

        $summary = $this->nullIfEmpty($payload['summary'] ?? ($payload['comments'] ?? ''));
        if ($summary === null) {
            throw new \InvalidArgumentException('A review summary or comment is required.');
        }
        if ($reviewType === 'hr_review'
            && (string) ($payload['rehire_eligibility'] ?? '') === 'not_eligible'
            && $this->nullIfEmpty($payload['rehire_note'] ?? '') === null) {
            throw new \InvalidArgumentException('A rehire rationale is required when the employee is marked not eligible.');
        }

        $latest = $this->fetchOne(
            'SELECT MAX(version_no) AS version_no FROM hrms_exit_case_reviews WHERE brand_id = ? AND exit_record_id = ? AND review_type = ?',
            array($brandId, $exitId, $reviewType)
        );
        $versionNo = max(1, ((int) ($latest['version_no'] ?? 0)) + 1);

        $reviewData = $this->buildReviewData($reviewType, $payload);

        $now = $this->now();
        $reviewId = $this->insertRow('hrms_exit_case_reviews', array(
            'brand_id' => $brandId,
            'exit_record_id' => $exitId,
            'review_type' => $reviewType,
            'version_no' => $versionNo,
            'reviewer_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'recommendation' => $recommendation,
            'summary' => $summary,
            'review_data_json' => json_encode($reviewData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'status' => 'submitted',
            'submitted_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if ($reviewId <= 0) {
            throw new \RuntimeException('Unable to save the exit case review.');
        }

        if ($reviewType === 'manager_review') {
            $caseUpdates = array(
                'replacement_required' => !empty($reviewData['replacement_required']) ? 1 : 0,
                'updated_at' => $now,
            );
            $this->updateRows('hrms_exit_records', $caseUpdates, array('brand_id' => $brandId, 'id' => $exitId));
        }

        if ($reviewType === 'hr_review') {
            $this->updateRows('hrms_exit_records', array(
                'rehire_eligibility' => (string) ($reviewData['rehire_eligibility'] ?? 'review_required'),
                'rehire_note' => $reviewData['rehire_note'] ?? null,
                'updated_at' => $now,
            ), array('brand_id' => $brandId, 'id' => $exitId));
        }

        $currentStatus = (string) ($exit['status'] ?? '');
        $machine = new ExitStateMachineService();
        if ($reviewType === 'manager_review' && in_array($currentStatus, array('submitted','under_review','returned'), true)) {
            $target = $recommendation === 'return_for_changes' ? 'returned' : ($recommendation === 'hold' ? 'on_hold' : 'manager_review');
            $machine->transition($brandId,$exitId,$actorUserId,$target,$summary,array('actor_role'=>'manager'));
        }
        if ($reviewType === 'hr_review') {
            $hrExceptional = $recommendation === 'return_for_changes' ? 'returned'
                : ($recommendation === 'hold' ? 'on_hold' : ($recommendation === 'reject' ? 'rejected' : null));
            if ($hrExceptional !== null && in_array($currentStatus, array('under_review','manager_review','hr_review','returned','approval_pending'), true)) {
                $machine->transition(
                    $brandId,
                    $exitId,
                    $actorUserId,
                    $hrExceptional,
                    $summary,
                    array('actor_role'=>'hr','visibility'=>$hrExceptional==='rejected'?'restricted':'internal')
                );
            } elseif ($recommendation === 'approve') {
                if (in_array($currentStatus, array('under_review','manager_review','returned'), true)) {
                    $machine->transition($brandId,$exitId,$actorUserId,'hr_review',$summary,array('actor_role'=>'hr'));
                    $currentStatus = 'hr_review';
                }
                if (in_array($currentStatus, array('hr_review'), true)) {
                    $machine->transition($brandId,$exitId,$actorUserId,'approval_pending',$summary,array('actor_role'=>'hr'));
                }
            } elseif (in_array($currentStatus, array('under_review','manager_review','returned'), true)) {
                $machine->transition($brandId,$exitId,$actorUserId,'hr_review',$summary,array('actor_role'=>'hr'));
            }
        }

        $titleMap = array(
            'employee_submission' => 'Employee statement captured',
            'manager_review' => 'Manager review submitted',
            'hr_review' => 'HR review submitted',
        );
        $this->recordEvent(
            $brandId,
            $exitId,
            'exit.review.' . $reviewType,
            $titleMap[$reviewType],
            $summary,
            $actorUserId,
            $reviewType === 'employee_submission' ? 'employee' : ($reviewType === 'manager_review' ? 'manager' : 'hr'),
            $reviewType === 'employee_submission' ? 'employee' : 'internal',
            array('review_id' => $reviewId, 'recommendation' => $recommendation, 'version_no' => $versionNo)
        );

        return $this->getCaseWorkspace($brandId, $exitId);
    }

    public function saveNoticeDetails(int $brandId, int $exitId, int $actorUserId, array $payload): array
    {
        $exit = $this->requireExit($brandId, $exitId);
        $this->assertEditableState($exit, array('submitted', 'under_review', 'manager_review', 'hr_review', 'approval_pending', 'approved', 'notice_period', 'notice_active', 'clearance_pending', 'offboarding_active', 'final_day_review', 'settlement_pending', 'final_settlement_pending', 'ready_to_exit', 'closure_ready'), 'Exit terms can be changed until the case is completed or otherwise closed.');
        $this->requireWorkspaceTable('hrms_exit_notice_details');

        $requiredDays = $this->boundedInt($payload['required_notice_days'] ?? 0, 0, 365);
        $waivedDays = $this->boundedInt($payload['waived_notice_days'] ?? 0, 0, 365);
        if ($waivedDays > $requiredDays) {
            throw new \InvalidArgumentException('Waived notice days cannot exceed required notice days.');
        }

        $noticeStart = $this->validatedDate(
            $payload['notice_start_date'] ?? ($exit['notice_start_date'] ?? date('Y-m-d')),
            'Notice start date'
        );
        $proposedLastWorkingDate = $this->validatedDate(
            $payload['proposed_last_working_date'] ?? ($exit['requested_last_working_date'] ?? ''),
            'Proposed last working date'
        );
        $approvedLastWorkingDate = $this->optionalDate(
            $payload['approved_last_working_date'] ?? ($exit['approved_last_working_date'] ?? '')
        );

        $calculationDate = $approvedLastWorkingDate !== null ? $approvedLastWorkingDate : $proposedLastWorkingDate;
        $servedDays = $this->inclusiveDayDifference($noticeStart, $calculationDate);
        if ($servedDays < 0) {
            throw new \InvalidArgumentException('Last working date cannot be earlier than the notice start date.');
        }
        $shortfallDays = max(0, $requiredDays - $servedDays - $waivedDays);

        $noticePayAction = $this->pickValue(
            $payload['notice_pay_action'] ?? 'none',
            array(
                'none',
                'serve_remaining',
                'employee_recovery',
                'company_pay_in_lieu',
                'buyout',
                'employer_waiver',
                'garden_leave',
                'finance_review_required',
            ),
            'none'
        );
        if ($approvedLastWorkingDate !== null && $shortfallDays > 0 && $noticePayAction === 'none') {
            throw new \InvalidArgumentException('Select how the approved notice shortfall will be handled.');
        }
        $earlyReleaseRequested = !empty($payload['early_release_requested']) ? 1 : 0;
        $earlyReleaseReason = $this->nullIfEmpty($payload['early_release_reason'] ?? '');
        if ($earlyReleaseRequested && $earlyReleaseReason === null) {
            throw new \InvalidArgumentException('Early release reason is required when early release is requested.');
        }

        $now = $this->now();
        $data = array(
            'required_notice_days' => $requiredDays,
            'served_notice_days' => $servedDays,
            'waived_notice_days' => $waivedDays,
            'shortfall_notice_days' => $shortfallDays,
            'notice_start_date' => $noticeStart,
            'proposed_last_working_date' => $proposedLastWorkingDate,
            'approved_last_working_date' => $approvedLastWorkingDate,
            'notice_pay_action' => $noticePayAction,
            'early_release_requested' => $earlyReleaseRequested,
            'early_release_reason' => $earlyReleaseReason,
            'leave_during_notice_allowed' => !empty($payload['leave_during_notice_allowed']) ? 1 : 0,
            'leave_note' => $this->nullIfEmpty($payload['leave_note'] ?? ''),
            'hr_note' => $this->nullIfEmpty($payload['hr_note'] ?? ''),
            'status' => $approvedLastWorkingDate !== null ? 'confirmed' : 'proposed',
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        );

        $existing = $this->fetchOne(
            'SELECT id FROM hrms_exit_notice_details WHERE brand_id = ? AND exit_record_id = ? LIMIT 1',
            array($brandId, $exitId)
        );
        if (!empty($existing['id'])) {
            $ok = $this->updateRows('hrms_exit_notice_details', $data, array(
                'brand_id' => $brandId,
                'exit_record_id' => $exitId,
            ));
            if (!$ok) {
                throw new \RuntimeException('Unable to update notice-period details.');
            }
        } else {
            $data['brand_id'] = $brandId;
            $data['exit_record_id'] = $exitId;
            $data['created_at'] = $now;
            if ($this->insertRow('hrms_exit_notice_details', $data) <= 0) {
                throw new \RuntimeException('Unable to save notice-period details.');
            }
        }

        $this->recordEvent(
            $brandId,
            $exitId,
            'exit.notice.updated',
            'Notice-period plan updated',
            'Required notice: ' . $requiredDays . ' days; served: ' . $servedDays . ' days; waived: ' . $waivedDays . ' days; shortfall: ' . $shortfallDays . ' days.',
            $actorUserId,
            'hr',
            'internal',
            array(
                'required_notice_days' => $requiredDays,
                'served_notice_days' => $servedDays,
                'waived_notice_days' => $waivedDays,
                'shortfall_notice_days' => $shortfallDays,
                'approved_last_working_date' => $approvedLastWorkingDate,
                'notice_pay_action' => $noticePayAction,
            )
        );

        return $this->getCaseWorkspace($brandId, $exitId);
    }

    public function assertApprovalReady(int $brandId, int $exitId): array
    {
        $workspace = $this->getCaseWorkspace($brandId, $exitId);
        $readiness = $workspace['readiness'] ?? array();
        if (empty($readiness['approval_ready'])) {
            $blockers = $readiness['blockers'] ?? array('Required case reviews are incomplete.');
            throw new \LogicException('Exit approval is blocked: ' . implode(' ', $blockers));
        }

        return $workspace;
    }

    public function recordEvent(
        int $brandId,
        int $exitId,
        string $eventKey,
        string $title,
        string $description,
        int $actorUserId = 0,
        string $actorRole = 'system',
        string $visibility = 'internal',
        array $metadata = array()
    ): bool {
        if ($brandId <= 0 || $exitId <= 0 || trim($eventKey) === '' || trim($title) === '') {
            return false;
        }

        if ($this->tableExists('hrms_exit_case_events')) {
            return $this->insertRow('hrms_exit_case_events', array(
                'brand_id' => $brandId,
                'exit_record_id' => $exitId,
                'event_key' => trim($eventKey),
                'title' => trim($title),
                'description' => $this->nullIfEmpty($description),
                'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'actor_role' => $this->pickValue($actorRole, array('employee', 'manager', 'hr', 'department', 'system'), 'system'),
                'visibility' => $this->pickValue($visibility, array('employee', 'internal', 'restricted'), 'internal'),
                'metadata_json' => empty($metadata) ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $this->now(),
            )) > 0;
        }

        if ($this->tableExists('hrms_talent_activity_timeline')) {
            return $this->insertRow('hrms_talent_activity_timeline', array(
                'brand_id' => $brandId,
                'entity_type' => 'exit_record',
                'entity_id' => $exitId,
                'action_key' => trim($eventKey),
                'title' => trim($title),
                'description' => $this->nullIfEmpty($description),
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $this->now(),
            )) > 0;
        }

        return true;
    }

    public function getApprovalPayloadDefaults(array $workspace, array $payload): array
    {
        $notice = $workspace['notice'] ?? array();
        if (empty($payload['approved_last_working_date']) && !empty($notice['approved_last_working_date'])) {
            $payload['approved_last_working_date'] = $notice['approved_last_working_date'];
        }
        if (empty($payload['notice_start_date']) && !empty($notice['notice_start_date'])) {
            $payload['notice_start_date'] = $notice['notice_start_date'];
        }

        $hrReview = $workspace['reviews']['hr_review'] ?? array();
        $hrData = is_array($hrReview['review_data'] ?? null) ? $hrReview['review_data'] : array();
        if (empty($payload['rehire_eligibility']) && !empty($hrData['rehire_eligibility'])) {
            $payload['rehire_eligibility'] = $hrData['rehire_eligibility'];
        }
        if (empty($payload['rehire_note']) && !empty($hrData['rehire_note'])) {
            $payload['rehire_note'] = $hrData['rehire_note'];
        }
        return $payload;
    }

    private function getReviewHistory(int $brandId, int $exitId): array
    {
        if (!$this->tableExists('hrms_exit_case_reviews')) {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT r.*, u.display_name AS reviewer_name, u.employee_code AS reviewer_employee_code
             FROM hrms_exit_case_reviews r
             LEFT JOIN hrms_users u ON u.id = r.reviewer_user_id AND u.brand_id = r.brand_id
             WHERE r.brand_id = ? AND r.exit_record_id = ?
             ORDER BY r.id DESC",
            array($brandId, $exitId)
        );

        foreach ($rows as &$row) {
            $row['review_data'] = $this->decodeJsonObject($row['review_data_json'] ?? null);
        }
        unset($row);

        return $rows;
    }

    private function getNoticeDetails(int $brandId, int $exitId, array $exit): array
    {
        $defaults = array(
            'required_notice_days' => 0,
            'served_notice_days' => 0,
            'waived_notice_days' => 0,
            'shortfall_notice_days' => 0,
            'notice_start_date' => $exit['notice_start_date'] ?? null,
            'proposed_last_working_date' => $exit['requested_last_working_date'] ?? null,
            'approved_last_working_date' => $exit['approved_last_working_date'] ?? null,
            'notice_pay_action' => 'none',
            'early_release_requested' => 0,
            'early_release_reason' => null,
            'leave_during_notice_allowed' => 0,
            'leave_note' => null,
            'hr_note' => null,
            'status' => empty($exit['approved_last_working_date']) ? 'draft' : 'confirmed',
        );

        if (!$this->tableExists('hrms_exit_notice_details')) {
            return $defaults;
        }

        $row = $this->fetchOne(
            'SELECT * FROM hrms_exit_notice_details WHERE brand_id = ? AND exit_record_id = ? LIMIT 1',
            array($brandId, $exitId)
        );
        return empty($row) ? $defaults : array_merge($defaults, $row);
    }

    private function buildReadiness(array $exit, array $reviews, array $notice): array
    {
        $status = strtolower(trim((string) ($exit['status'] ?? '')));
        $terminal = in_array($status, array('withdrawn', 'rejected', 'cancelled', 'completed'), true);
        $managerReady = !empty($reviews['manager_review']) && (string) ($reviews['manager_review']['status'] ?? '') === 'submitted';
        $hrReady = !empty($reviews['hr_review']) && (string) ($reviews['hr_review']['status'] ?? '') === 'submitted';
        $employeeReady = !empty($reviews['employee_submission']) && (string) ($reviews['employee_submission']['status'] ?? '') === 'submitted';
        $managerSupportsApproval = $managerReady && (string) ($reviews['manager_review']['recommendation'] ?? '') === 'recommend_approve';
        $hrData = $hrReady && is_array($reviews['hr_review']['review_data'] ?? null) ? $reviews['hr_review']['review_data'] : array();
        $hrPolicyCompliant = (string) ($hrData['policy_check'] ?? '') === 'compliant';
        $hrSupportsApproval = $hrReady
            && (string) ($reviews['hr_review']['recommendation'] ?? '') === 'approve'
            && $hrPolicyCompliant;
        $noticeReady = !empty($notice['approved_last_working_date']);

        // HR-owned model: manager review is optional. If present it is informational;
        // it must not block HR from approving when HR review + LWD are ready.
        $blockers = array();
        if (!$hrReady) {
            $blockers[] = 'HR policy review is not submitted.';
        } elseif ((string) ($reviews['hr_review']['recommendation'] ?? '') !== 'approve') {
            $blockers[] = 'HR review does not currently approve the separation terms.';
        } elseif (!$hrPolicyCompliant) {
            $blockers[] = 'HR policy validation must be compliant before approval.';
        }
        if (!$noticeReady) {
            $blockers[] = 'Approved last working date is not confirmed in the notice plan.';
        }
        if ($terminal) {
            // Approval prerequisites are historical once the Exit is terminal. They
            // must not render as active blockers on a withdrawn/closed case.
            $blockers = array();
        }

        $readiness = array(
            'employee_input_submitted' => $employeeReady,
            'employee_input_required' => false,
            'manager_review_submitted' => $managerReady,
            'manager_review_supports_approval' => $managerSupportsApproval,
            'hr_review_submitted' => $hrReady,
            'hr_review_supports_approval' => $hrSupportsApproval,
            'notice_ready' => $noticeReady,
            'approval_applicable' => !$terminal,
            'terminal' => $terminal,
            'approval_ready' => !$terminal && empty($blockers),
            'blockers' => $blockers,
            'exit_type' => (string) ($exit['exit_type'] ?? ''),
            'rehire_eligibility' => (string) ($exit['rehire_eligibility'] ?? 'review_required'),
            'rehire_blocks_approval' => false,
        );
        $readiness['guidance'] = $this->buildWorkflowGuidance($exit, $readiness, $reviews);

        return $readiness;
    }

    /**
     * Operator-facing next-action model derived from authoritative readiness rules.
     * Employee statement is optional and never blocks approval.
     * Rehire is captured in HR review (and may be confirmed at Approve) but does not gate readiness.
     * Approved LWD must be set on the Notice plan before Approve is enabled.
     */
    private function buildWorkflowGuidance(array $exit, array $readiness, array $reviews): array
    {
        $status = (string) ($exit['status'] ?? '');
        $blockers = array_values(array_filter(array_map('strval', $readiness['blockers'] ?? array())));
        $guidance = array(
            'current_stage' => $this->statusDisplayLabel($status),
            'workflow_status' => $status,
            'next_actor' => '—',
            'next_action' => 'No action required',
            'what_to_do' => 'This case has no pending Exit-owned decision right now.',
            'blocked' => !empty($blockers),
            'blockers' => $blockers,
            'cta_key' => 'none',
            'cta_label' => '',
            'cta_tab' => 'overview',
            'employee_statement' => array(
                'required' => false,
                'submitted' => !empty($readiness['employee_input_submitted']),
                'blocks_approval' => false,
                'label' => 'Optional',
            ),
            'rehire' => array(
                'owner' => 'HR (policy review; confirmable at final approval)',
                'value' => (string) ($exit['rehire_eligibility'] ?? 'review_required'),
                'blocks_approval' => false,
            ),
            'approved_lwd' => array(
                'owner' => 'HR',
                'stage' => 'Review (exit terms)',
                'set' => !empty($readiness['notice_ready']),
                'blocks_approval' => empty($readiness['notice_ready']) && in_array($status, array('submitted', 'under_review', 'manager_review', 'hr_review', 'approval_pending'), true),
            ),
        );

        if (in_array($status, array('withdrawn', 'rejected', 'cancelled', 'completed'), true)) {
            $guidance['next_actor'] = '—';
            if ($status === 'completed') {
                $guidance['next_action'] = 'Case closed';
                $guidance['what_to_do'] = 'The separation is complete. No further Exit workflow action is available.';
            } elseif ($status === 'withdrawn') {
                $guidance['next_action'] = 'No further Exit action required';
                $guidance['what_to_do'] = 'The resignation was withdrawn through the governed process. The employee remains active and this Exit stays historical.';
            } else {
                $guidance['next_action'] = 'Case closed without separation';
                $guidance['what_to_do'] = 'No further Exit workflow action is available on this case.';
            }
            $guidance['blocked'] = false;
            $guidance['blockers'] = array();
            $guidance['approved_lwd']['blocks_approval'] = false;
            return $guidance;
        }

        if ($status === 'on_hold') {
            $guidance['next_actor'] = 'HR';
            $guidance['next_action'] = 'Resume case';
            $guidance['what_to_do'] = 'Resume the case before continuing reviews or approval.';
            $guidance['cta_key'] = 'resume';
            $guidance['cta_label'] = 'Resume case';
            return $guidance;
        }

        if ($status === 'withdrawal_pending') {
            $guidance['next_actor'] = 'HR Approver';
            $guidance['next_action'] = 'Decide withdrawal request';
            $guidance['what_to_do'] = 'Approve or decline the employee withdrawal request.';
            $guidance['cta_key'] = 'withdrawal';
            $guidance['cta_label'] = 'Review withdrawal';
            return $guidance;
        }

        // Optional manager review: only surface as next action for manager-scoped operators
        // who cannot complete HR review themselves. HR owners skip straight to HR review / notice.
        if (empty($readiness['hr_review_supports_approval'])
            && in_array($status, array('submitted', 'under_review', 'manager_review', 'hr_review', 'returned'), true)
        ) {
            $guidance['current_stage'] = 'Review';
            $guidance['next_actor'] = 'HR';
            $guidance['next_action'] = empty($readiness['hr_review_submitted'])
                ? 'Submit HR policy review'
                : 'Resolve HR review so terms are approved and policy is compliant';
            $guidance['what_to_do'] = 'HR records the policy review (manager input optional). Rehire classification is captured here and synced to the case.';
            $guidance['cta_key'] = 'hr_review';
            $guidance['cta_label'] = 'Open Review';
            $guidance['cta_tab'] = 'review';
            return $guidance;
        }

        if (empty($readiness['notice_ready'])
            && in_array($status, array('submitted', 'under_review', 'manager_review', 'hr_review', 'approval_pending'), true)
        ) {
            $guidance['current_stage'] = 'Review';
            $guidance['next_actor'] = 'HR';
            $guidance['next_action'] = 'Confirm exit terms and last working date';
            $guidance['what_to_do'] = 'Complete the Exit Terms section in Review, including approved LWD and any notice waiver or recovery. Approval stays blocked until the terms are complete.';
            $guidance['cta_key'] = 'notice_plan';
            $guidance['cta_label'] = 'Complete exit terms';
            $guidance['cta_tab'] = 'review';
            return $guidance;
        }

        if (!empty($readiness['approval_ready'])
            && in_array($status, array('submitted', 'under_review', 'manager_review', 'hr_review', 'approval_pending'), true)
        ) {
            $guidance['current_stage'] = 'Review';
            $guidance['next_actor'] = 'HR';
            $guidance['next_action'] = 'Approve separation';
            $guidance['what_to_do'] = 'The required review and exit terms are complete. Approve the exit to start offboarding. Manager input is optional.';
            $guidance['blocked'] = false;
            $guidance['blockers'] = array();
            $guidance['cta_key'] = 'approve';
            $guidance['cta_label'] = 'Approve exit';
            $guidance['cta_tab'] = 'review';
            return $guidance;
        }

        if (in_array($status, array('approved', 'notice_period', 'notice_active'), true)) {
            $guidance['current_stage'] = 'Offboarding';
            $guidance['next_actor'] = 'HR / assigned owners';
            $guidance['next_action'] = 'Complete offboarding work';
            $guidance['what_to_do'] = 'The exit is approved. Complete the assigned clearance, handover, interview, document and other offboarding workstreams.';
            $guidance['blocked'] = false;
            $guidance['cta_key'] = 'clearance_work';
            $guidance['cta_label'] = 'Open offboarding';
            $guidance['cta_tab'] = 'offboarding';
            return $guidance;
        }

        if (in_array($status, array('clearance_pending', 'offboarding_active'), true)) {
            $guidance['current_stage'] = 'Offboarding';
            $guidance['next_actor'] = 'HR';
            $guidance['next_action'] = 'Complete offboarding checklist';
            $guidance['what_to_do'] = 'Finish or waive mandatory items, record HR outcomes where policy allows, and keep authoritative system blockers honest.';
            $guidance['blocked'] = false;
            $guidance['cta_key'] = 'clearance_work';
            $guidance['cta_tab'] = 'offboarding';
            return $guidance;
        }

        if (in_array($status, array('final_day_review', 'settlement_pending', 'final_settlement_pending', 'disputed'), true)) {
            $guidance['current_stage'] = 'Finalize';
            $guidance['next_actor'] = 'Finance / Payroll (external) + HR';
            $guidance['next_action'] = 'Coordinate settlement evidence';
            $guidance['what_to_do'] = 'Exit records settlement coordination only. Owner modules must confirm monetary outcomes.';
            $guidance['blocked'] = false;
            $guidance['cta_tab'] = 'settlement_closure';
            return $guidance;
        }

        if ($status === 'ready_to_exit') {
            $guidance['current_stage'] = 'Finalize';
            $guidance['next_actor'] = 'HR';
            $guidance['next_action'] = 'Complete final checks';
            $guidance['what_to_do'] = 'Review the final readiness checks. When they pass, complete the exit from Finalize.';
            $guidance['blocked'] = false;
            $guidance['cta_key'] = 'complete';
            $guidance['cta_label'] = 'Open Finalize';
            $guidance['cta_tab'] = 'settlement_closure';
            return $guidance;
        }

        if ($status === 'closure_ready') {
            $guidance['current_stage'] = 'Finalize';
            $guidance['next_actor'] = 'HR';
            $guidance['next_action'] = 'Complete exit';
            $guidance['what_to_do'] = 'Complete the exit once all required final checks pass.';
            $guidance['blocked'] = false;
            $guidance['cta_key'] = 'complete';
            $guidance['cta_label'] = 'Complete exit';
            $guidance['cta_tab'] = 'settlement_closure';
            return $guidance;
        }

        return $guidance;
    }

    private function statusDisplayLabel(string $status): string
    {
        $labels = array(
            'submitted' => 'Review',
            'under_review' => 'Review',
            'manager_review' => 'Review',
            'hr_review' => 'Review',
            'approval_pending' => 'Review',
            'returned' => 'Returned for changes',
            'approved' => 'Offboarding',
            'notice_period' => 'Offboarding',
            'notice_active' => 'Offboarding',
            'clearance_pending' => 'Clearance',
            'offboarding_active' => 'Offboarding',
            'final_day_review' => 'Finalize',
            'settlement_pending' => 'Finalize',
            'final_settlement_pending' => 'Finalize',
            'closure_ready' => 'Finalize',
            'ready_to_exit' => 'Finalize',
            'completed' => 'Closed',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            'on_hold' => 'On hold',
            'withdrawal_pending' => 'Withdrawal pending',
        );
        return $labels[$status] ?? ucwords(str_replace('_', ' ', $status));
    }

    private function getTimeline(int $brandId, int $exitId): array
    {
        $events = array();

        if ($this->tableExists('hrms_exit_case_events')) {
            $events = $this->fetchAll(
                "SELECT e.id, e.event_key, e.title, e.description, e.actor_user_id, e.actor_role,
                        e.visibility, e.metadata_json, e.created_at,
                        u.display_name AS actor_name
                 FROM hrms_exit_case_events e
                 LEFT JOIN hrms_users u ON u.id = e.actor_user_id AND u.brand_id = e.brand_id
                 WHERE e.brand_id = ? AND e.exit_record_id = ?
                 ORDER BY e.created_at DESC, e.id DESC
                 LIMIT 200",
                array($brandId, $exitId)
            );
            foreach ($events as &$event) {
                $event['source'] = 'exit';
                $event['metadata'] = $this->decodeJsonObject($event['metadata_json'] ?? null);
            }
            unset($event);
        }

        if ($this->tableExists('hrms_talent_activity_timeline')) {
            $legacy = $this->fetchAll(
                "SELECT t.id, t.action_key AS event_key, t.title, t.description,
                        t.created_by_user_id AS actor_user_id, 'system' AS actor_role,
                        'internal' AS visibility, NULL AS metadata_json, t.created_at,
                        u.display_name AS actor_name
                 FROM hrms_talent_activity_timeline t
                 LEFT JOIN hrms_users u ON u.id = t.created_by_user_id AND u.brand_id = t.brand_id
                 WHERE t.brand_id = ? AND t.entity_type = 'exit_record' AND t.entity_id = ?
                 ORDER BY t.created_at DESC, t.id DESC
                 LIMIT 200",
                array($brandId, $exitId)
            );
            foreach ($legacy as &$event) {
                $event['source'] = 'legacy';
                $event['metadata'] = array();
            }
            unset($event);
            $events = array_merge($events, $legacy);
        }

        usort($events, function (array $left, array $right): int {
            $leftTime = strtotime((string) ($left['created_at'] ?? '')) ?: 0;
            $rightTime = strtotime((string) ($right['created_at'] ?? '')) ?: 0;
            if ($leftTime === $rightTime) {
                return ((int) ($right['id'] ?? 0)) <=> ((int) ($left['id'] ?? 0));
            }
            return $rightTime <=> $leftTime;
        });

        $deduped = array();
        $seen = array();
        foreach ($events as $event) {
            $key = implode('|', array(
                (string) ($event['event_key'] ?? ''),
                (string) ($event['title'] ?? ''),
                (string) ($event['created_at'] ?? ''),
            ));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $deduped[] = $event;
            if (count($deduped) >= 200) {
                break;
            }
        }

        return $deduped;
    }

    private function getWorkstreams(int $brandId, int $exitId): array
    {
        return $this->fetchAll(
            "SELECT workstream.*,department.department_name,owner.display_name AS owner_name,
                    COALESCE(task_stats.total_tasks,0) total_tasks,COALESCE(task_stats.completed_tasks,0) completed_tasks
             FROM hrms_exit_workstreams workstream
             LEFT JOIN hrms_departments department ON department.id=workstream.owner_department_id AND department.brand_id=workstream.brand_id
             LEFT JOIN hrms_users owner ON owner.id=workstream.owner_user_id AND owner.brand_id=workstream.brand_id
             LEFT JOIN (SELECT workstream_id,COUNT(*) total_tasks,SUM(CASE WHEN status IN ('completed','waived','cancelled') THEN 1 ELSE 0 END) completed_tasks
                        FROM hrms_exit_tasks WHERE brand_id=? AND exit_record_id=? GROUP BY workstream_id) task_stats ON task_stats.workstream_id=workstream.id
             WHERE workstream.brand_id=? AND workstream.exit_record_id=? ORDER BY workstream.is_required DESC,workstream.id",
            array($brandId,$exitId,$brandId,$exitId)
        );
    }

    private function getNormalizedTasks(int $brandId, int $exitId): array
    {
        return $this->fetchAll(
            "SELECT task.*,workstream.workstream_key,workstream.workstream_name,owner.display_name AS owner_name,
                    department.department_name AS owner_department_name
             FROM hrms_exit_tasks task
             LEFT JOIN hrms_exit_workstreams workstream ON workstream.id=task.workstream_id AND workstream.brand_id=task.brand_id
             LEFT JOIN hrms_users owner ON owner.id=task.owner_user_id AND owner.brand_id=task.brand_id
             LEFT JOIN hrms_departments department ON department.id=task.owner_department_id AND department.brand_id=task.brand_id
             WHERE task.brand_id=? AND task.exit_record_id=? ORDER BY task.is_mandatory DESC,task.due_at,task.id",
            array($brandId,$exitId)
        );
    }

    private function getTaskWaivers(int $brandId,int $exitId): array
    {
        return $this->fetchAll("SELECT waiver.*,requester.display_name requester_name,decider.display_name decider_name FROM hrms_exit_task_waivers waiver LEFT JOIN hrms_users requester ON requester.id=waiver.requested_by_user_id AND requester.brand_id=waiver.brand_id LEFT JOIN hrms_users decider ON decider.id=waiver.decided_by_user_id AND decider.brand_id=waiver.brand_id WHERE waiver.brand_id=? AND waiver.exit_record_id=? ORDER BY waiver.id DESC",array($brandId,$exitId));
    }

    private function getKnowledgeTransfer(int $brandId, int $exitId): array
    {
        $plan=$this->fetchOne('SELECT plan.*,owner.display_name owner_name FROM hrms_exit_knowledge_transfer_plans plan LEFT JOIN hrms_users owner ON owner.id=plan.owner_user_id AND owner.brand_id=plan.brand_id WHERE plan.brand_id=? AND plan.exit_record_id=? LIMIT 1',array($brandId,$exitId));
        if(empty($plan)){return array('plan'=>null,'items'=>array());}
        $items=$this->fetchAll('SELECT item.*,recipient.display_name recipient_name FROM hrms_exit_knowledge_transfer_items item LEFT JOIN hrms_users recipient ON recipient.id=item.recipient_user_id AND recipient.brand_id=item.brand_id WHERE item.brand_id=? AND item.exit_record_id=? AND item.plan_id=? ORDER BY item.due_at,item.id',array($brandId,$exitId,(int)$plan['id']));
        return array('plan'=>$plan,'items'=>$items);
    }

    private function getIntegrationLinks(int $brandId, int $exitId): array
    {
        return $this->fetchAll('SELECT * FROM hrms_exit_integration_links WHERE brand_id=? AND exit_record_id=? ORDER BY integration_module,purpose_key',array($brandId,$exitId));
    }

    private function getAccessActions(int $brandId, int $exitId): array
    {
        return $this->fetchAll('SELECT id,module_key,action_key,scheduled_for,status,last_error,requested_by_user_id,executed_at,created_at,updated_at FROM hrms_exit_access_actions WHERE brand_id=? AND exit_record_id=? ORDER BY id DESC',array($brandId,$exitId));
    }

    private function getDocuments(int $brandId, int $exitId): array
    {
        return $this->fetchAll('SELECT * FROM hrms_exit_documents WHERE brand_id=? AND exit_record_id=? ORDER BY document_type,version_no DESC,id DESC',array($brandId,$exitId));
    }

    private function getAcknowledgements(int $brandId, int $exitId): array
    {
        return $this->fetchAll('SELECT * FROM hrms_exit_acknowledgements WHERE brand_id=? AND exit_record_id=? ORDER BY status,acknowledgement_key,id',array($brandId,$exitId));
    }

    private function requireExit(int $brandId, int $exitId): array
    {
        if ($exitId <= 0) {
            throw new \InvalidArgumentException('Exit case ID is required.');
        }
        $row = $this->fetchOne(
            'SELECT * FROM hrms_exit_records WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $exitId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('Exit case was not found.');
        }
        return $row;
    }

    private function buildReviewData(string $reviewType, array $payload): array
    {
        if ($reviewType === 'employee_submission') {
            return array(
                'preferred_last_working_date' => $this->optionalDate($payload['preferred_last_working_date'] ?? ''),
                'retention_discussion' => $this->pickValue(
                    $payload['retention_discussion'] ?? 'not_requested',
                    array('not_requested', 'requested', 'completed'),
                    'not_requested'
                ),
                'handover_commitment' => $this->nullIfEmpty($payload['handover_commitment'] ?? ''),
            );
        }

        if ($reviewType === 'manager_review') {
            return array(
                'proposed_last_working_date' => $this->optionalDate($payload['proposed_last_working_date'] ?? ''),
                'business_impact' => $this->nullIfEmpty($payload['business_impact'] ?? ''),
                'knowledge_transfer_owner' => $this->nullIfEmpty($payload['knowledge_transfer_owner'] ?? ''),
                'replacement_required' => !empty($payload['replacement_required']) ? 1 : 0,
            );
        }

        return array(
            'policy_check' => $this->pickValue(
                $payload['policy_check'] ?? '',
                array('compliant', 'exception_required', 'not_compliant'),
                ''
            ),
            'confidentiality' => $this->pickValue(
                $payload['confidentiality'] ?? 'standard',
                array('standard', 'restricted', 'highly_restricted'),
                'standard'
            ),
            'rehire_eligibility' => $this->pickValue(
                $payload['rehire_eligibility'] ?? 'review_required',
                array('review_required', 'eligible', 'not_eligible'),
                'review_required'
            ),
            'rehire_note' => $this->nullIfEmpty($payload['rehire_note'] ?? ''),
            'workplace_concern' => $this->pickValue(
                $payload['workplace_concern'] ?? 'none',
                array('none', 'possible', 'confirmed'),
                'none'
            ),
            'concern_category' => $this->pickValue(
                $payload['concern_category'] ?? 'none',
                array(
                    'none', 'manager_relationship', 'team_relationship', 'workplace_environment',
                    'bullying_harassment', 'retaliation', 'conduct_policy', 'workload_burnout',
                    'role_mismatch', 'other'
                ),
                'none'
            ),
            'confidential_follow_up' => !empty($payload['confidential_follow_up']) ? 1 : 0,
            'retention_opportunity' => $this->pickValue(
                $payload['retention_opportunity'] ?? 'not_assessed',
                array('not_assessed', 'none', 'possible', 'employee_interested', 'employee_declined'),
                'not_assessed'
            ),
            'retention_note' => $this->nullIfEmpty($payload['retention_note'] ?? ''),
        );
    }

    private function getEmployeeRelationsBundle(int $brandId, int $exitId): array
    {
        if (!$this->tableExists('hrms_hr_case_links') || !$this->tableExists('hrms_hr_cases')) {
            return array('links' => array(), 'active_count' => 0, 'latest' => null);
        }

        $rows = $this->fetchAll(
            "SELECT l.id AS link_id,l.notes AS link_notes,l.created_at AS linked_at,
                    c.id,c.case_number,c.case_type_key,c.title,c.status,c.confidentiality,c.severity,
                    c.primary_subject_user_id,c.primary_affected_user_id,c.next_action,c.created_at,c.updated_at,
                    subject_user.display_name AS subject_name,subject_user.employee_code AS subject_employee_code,
                    affected_user.display_name AS affected_name,affected_user.employee_code AS affected_employee_code,
                    (SELECT action.status
                       FROM hrms_hr_case_actions action
                      WHERE action.brand_id=c.brand_id
                        AND action.case_id=c.id
                        AND action.action_code='retention_review'
                      ORDER BY action.id DESC LIMIT 1) AS retention_review_status,
                    (SELECT action.action_label
                       FROM hrms_hr_case_actions action
                      WHERE action.brand_id=c.brand_id
                        AND action.case_id=c.id
                        AND action.action_code='retention_review'
                      ORDER BY action.id DESC LIMIT 1) AS retention_review_label,
                    (SELECT action.completed_at
                       FROM hrms_hr_case_actions action
                      WHERE action.brand_id=c.brand_id
                        AND action.case_id=c.id
                        AND action.action_code='retention_review'
                      ORDER BY action.id DESC LIMIT 1) AS retention_review_completed_at,
                    (SELECT event.metadata_json
                       FROM hrms_hr_case_events event
                      WHERE event.brand_id=c.brand_id
                        AND event.case_id=c.id
                        AND event.event_key='hr_case.retention.employee_decision'
                      ORDER BY event.id DESC LIMIT 1) AS retention_decision_json
             FROM hrms_hr_case_links l
             INNER JOIN hrms_hr_cases c ON c.id=l.case_id AND c.brand_id=l.brand_id
             LEFT JOIN hrms_users subject_user ON subject_user.id=c.primary_subject_user_id AND subject_user.brand_id=c.brand_id
             LEFT JOIN hrms_users affected_user ON affected_user.id=c.primary_affected_user_id AND affected_user.brand_id=c.brand_id
             WHERE l.brand_id=? AND l.linked_entity_type='exit_case' AND l.linked_entity_id=? AND l.link_role='from_exit'
             ORDER BY c.id DESC",
            array($brandId, $exitId)
        );

        foreach ($rows as &$erRow) {
            $decision = array();
            if (is_string($erRow['retention_decision_json'] ?? null) && trim((string) $erRow['retention_decision_json']) !== '') {
                $decoded = json_decode((string) $erRow['retention_decision_json'], true);
                if (is_array($decoded)) {
                    $decision = $decoded;
                }
            }
            $erRow['retention_employee_decision'] = (string) ($decision['employee_decision'] ?? '');
            $erRow['retention_decision_note'] = (string) ($decision['decision_note'] ?? '');
            $erRow['retention_requires_employee_withdrawal'] = !empty($decision['requires_employee_withdrawal']) ? 1 : 0;
            unset($erRow['retention_decision_json']);
        }
        unset($erRow);

        $activeCount = 0;
        $latestActive = null;
        $latestNonCancelled = null;
        foreach ($rows as $row) {
            $rowStatus = (string) ($row['status'] ?? '');
            if ($rowStatus !== 'cancelled' && $latestNonCancelled === null) {
                $latestNonCancelled = $row;
            }
            if (!in_array($rowStatus, array('closed', 'cancelled'), true)) {
                $activeCount++;
                if ($latestActive === null) {
                    $latestActive = $row;
                }
            }
        }

        return array(
            'links' => $rows,
            'active_count' => $activeCount,
            'latest' => !empty($rows) ? $rows[0] : null,
            'latest_active' => $latestActive,
            'latest_non_cancelled' => $latestNonCancelled,
        );
    }

    private function buildRetentionSummary(array $exit, array $employeeRelations): array
    {
        $latest = isset($employeeRelations['latest_active']) && is_array($employeeRelations['latest_active'])
            ? $employeeRelations['latest_active']
            : array();
        if (empty($latest)) {
            return array(
                'has_linked_case' => false,
                'review_status' => '',
                'employee_decision' => '',
                'intervention_label' => '',
                'requires_employee_withdrawal' => false,
                'withdrawal_pending' => (string) ($exit['status'] ?? '') === 'withdrawal_pending',
                'retained' => false,
            );
        }

        $decision = (string) ($latest['retention_employee_decision'] ?? '');
        $exitStatus = strtolower(trim((string) ($exit['status'] ?? '')));
        $withdrawalAvailable = strtolower(trim((string) ($exit['exit_type'] ?? ''))) === 'resignation'
            && \App\Services\HRMS\ExitManagement\ExitStateMachineService::canRequestWithdrawalFrom($exitStatus);
        return array(
            'has_linked_case' => true,
            'review_status' => (string) ($latest['retention_review_status'] ?? ''),
            'employee_decision' => $decision,
            'intervention_label' => (string) ($latest['retention_review_label'] ?? ''),
            'requires_employee_withdrawal' => $withdrawalAvailable && $decision === 'accepted' && !in_array($exitStatus, array('withdrawal_pending', 'withdrawn'), true),
            'withdrawal_pending' => $exitStatus === 'withdrawal_pending',
            'retained' => $exitStatus === 'withdrawn' && $decision === 'accepted',
        );
    }

    private function assertEditableState(array $exit, array $allowedStates, string $message): void
    {
        $status = (string) ($exit['status'] ?? '');
        if (!in_array($status, $allowedStates, true)) {
            throw new \LogicException($message);
        }
    }

    private function requireWorkspaceTable(string $table): void
    {
        if (!$this->tableExists($table)) {
            throw new \RuntimeException('Exit Case Workspace database migration is required before this action can be used.');
        }
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function decodeJsonObject($value): array
    {
        if (!is_string($value) || trim($value) === '') {
            return array();
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : array();
    }

    private function buildOperationalAlerts(int $brandId, int $exitId): array
    {
        $alerts = array();
        $today = date('Y-m-d');
        $tasks = $this->fetchAll(
            "SELECT id, task_title, due_at, status, is_mandatory
             FROM hrms_exit_tasks
             WHERE brand_id=? AND exit_record_id=? AND status NOT IN ('completed','waived','cancelled')",
            array($brandId, $exitId)
        );
        foreach ($tasks as $task) {
            $due = substr((string) ($task['due_at'] ?? ''), 0, 10);
            if ($due === '' || $due >= $today) {
                continue;
            }
            $days = (int) ((strtotime($today) - strtotime($due)) / 86400);
            $alerts[] = array(
                'type' => 'overdue_task',
                'severity' => !empty($task['is_mandatory']) ? 'high' : 'medium',
                'message' => 'Clearance task overdue by ' . $days . ' day(s): ' . (string) ($task['task_title'] ?? 'Task'),
                'task_id' => (int) ($task['id'] ?? 0),
                'days_overdue' => $days,
            );
        }
        $ktItems = $this->fetchAll(
            "SELECT id, knowledge_area, due_at, status
             FROM hrms_exit_knowledge_transfer_items
             WHERE brand_id=? AND exit_record_id=? AND status NOT IN ('completed','cancelled')",
            array($brandId, $exitId)
        );
        foreach ($ktItems as $item) {
            $due = substr((string) ($item['due_at'] ?? ''), 0, 10);
            if ($due === '' || $due >= $today) {
                continue;
            }
            $days = (int) ((strtotime($today) - strtotime($due)) / 86400);
            $alerts[] = array(
                'type' => 'overdue_kt',
                'severity' => 'high',
                'message' => 'Knowledge-transfer item overdue by ' . $days . ' day(s): ' . (string) ($item['knowledge_area'] ?? 'KT item'),
                'item_id' => (int) ($item['id'] ?? 0),
                'days_overdue' => $days,
            );
        }
        $case = $this->fetchOne('SELECT status, approved_last_working_date, requested_last_working_date FROM hrms_exit_records WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $exitId));
        $lwd = (string) (($case['approved_last_working_date'] ?? '') !== '' ? $case['approved_last_working_date'] : ($case['requested_last_working_date'] ?? ''));
        if ($lwd !== '' && !in_array((string) ($case['status'] ?? ''), array('completed', 'withdrawn', 'cancelled', 'rejected'), true)) {
            $daysToLwd = (int) ((strtotime($lwd) - strtotime($today)) / 86400);
            if ($daysToLwd <= 7) {
                $alerts[] = array(
                    'type' => 'lwd_approaching',
                    'severity' => $daysToLwd < 0 ? 'high' : 'medium',
                    'message' => $daysToLwd < 0
                        ? ('Last working date passed ' . abs($daysToLwd) . ' day(s) ago')
                        : ('Last working date in ' . $daysToLwd . ' day(s)'),
                    'days_to_lwd' => $daysToLwd,
                );
            }
        }
        return $alerts;
    }

    private function pickValue($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

    private function boundedInt($value, int $minimum, int $maximum): int
    {
        $value = (int) $value;
        return max($minimum, min($maximum, $value));
    }

    private function validatedDate($value, string $label): string
    {
        $date = $this->optionalDate($value);
        if ($date === null) {
            throw new \InvalidArgumentException($label . ' is required.');
        }
        return $date;
    }

    private function optionalDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $date = \DateTime::createFromFormat('Y-m-d', $value);
        $errors = \DateTime::getLastErrors();
        if (!$date || ($errors !== false && (((int) ($errors['warning_count'] ?? 0)) > 0 || ((int) ($errors['error_count'] ?? 0)) > 0))) {
            throw new \InvalidArgumentException('Date values must use YYYY-MM-DD format.');
        }
        return $date->format('Y-m-d');
    }

    private function inclusiveDayDifference(string $start, string $end): int
    {
        $startDate = new \DateTime($start);
        $endDate = new \DateTime($end);
        if ($endDate < $startDate) {
            return -1;
        }
        return ((int) $startDate->diff($endDate)->format('%a')) + 1;
    }
}
