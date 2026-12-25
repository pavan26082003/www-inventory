<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalCycleModel;

/**
 * Appraisal cycle lifecycle/use-case service.
 *
 * Phase 2B-4 physically owns cycle publication, lifecycle transitions,
 * assignment reopen/supersede orchestration, configuration freeze/snapshot,
 * and lifecycle audit sequencing. It temporarily extends AppraisalCycleModel
 * only to reuse the existing shared transaction/DB/audit infrastructure while
 * the remaining appraisal domains are split. Public routes and payloads are
 * unchanged.
 *
 * PHP 7.4 compatible.
 */
class AppraisalCycleService extends AppraisalCycleModel
{
    public function getPageData($brandId, array $filters = array(), array $viewerContext = array()): array
    {
        return $this->getCyclePageData($brandId, $filters, $viewerContext);
    }

    public function save($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->saveCycle($brandId, $actorUserId, $payload, $meta);
    }

    public function publish($brandId, int $actorUserId, array $payload, array $meta = []): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $actorUserId, $payload, $meta) {
            return $this->publishCycleInner($brandId, $actorUserId, $payload, $meta);
        });
    }

    public function close($brandId, int $actorUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        return $this->changeAppraisalCycleLifecycle($brandId, $actorUserId, $payload, 'closed', $viewerContext, $meta);
    }

    public function forceClose($brandId, int $actorUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $actorUserId, $payload, $viewerContext, $meta) {
            $permissions = is_array($viewerContext['permissions'] ?? null) ? $viewerContext['permissions'] : array();
            // Privileged: exact permission only — no coarse appraisals.manage / cycles.manage fallback.
            if (!in_array('appraisals.cycles.force_close', $permissions, true) && !in_array('*', $permissions, true)) {
                throw new \RuntimeException('Force-close requires appraisals.cycles.force_close.');
            }
            $reason = $this->cleanString($payload['reason'] ?? '', 1500);
            if (strlen($reason) < 8) {
                throw new \RuntimeException('A force-close reason with at least 8 characters is required.');
            }
            $ack = !empty($payload['acknowledge_incomplete_workflow'])
                || (string) ($payload['acknowledge_incomplete_workflow'] ?? '') === '1'
                || strtolower((string) ($payload['acknowledge_incomplete_workflow'] ?? '')) === 'true';
            if (!$ack) {
                throw new \RuntimeException('acknowledge_incomplete_workflow=1 is required for force-close.');
            }

            $cycleId = (int) ($payload['id'] ?? ($payload['cycle_id'] ?? 0));
            if ($cycleId <= 0) {
                throw new \RuntimeException('Cycle id is required.');
            }
            $before = $this->getCycleDetail($brandId, $cycleId);
            if (!$before) {
                throw new \RuntimeException('Cycle not found.');
            }
            $from = (string) ($before['status'] ?? 'draft');
            $this->assertAppraisalStatusTransition('cycle', $from, 'closed');

            $inventory = $this->buildIncompleteInventory($brandId, $cycleId);
            $now = date('Y-m-d H:i:s');
            $this->dbUpdateRow($this->tables['cycles'], array('status' => 'closed', 'updated_at' => $now), array('brand_id' => $brandId, 'id' => $cycleId));
            $after = $this->getCycleDetail($brandId, $cycleId);
            $this->writeAppraisalAudit(
                $brandId,
                $actorUserId,
                'appraisal_cycle.force_closed',
                $before,
                array(
                    'cycle' => $after,
                    'reason' => $reason,
                    'acknowledge_incomplete_workflow' => 1,
                    'incomplete_inventory' => $inventory,
                    'actor_user_id' => $actorUserId,
                    'forced_at' => $now,
                ),
                $meta
            );
            return array(
                'cycle' => $after ?: array(),
                'incomplete_inventory' => $inventory,
                'reason' => $reason,
                'forced' => true,
            );
        });
    }

    public function reopen($brandId, int $actorUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        $reason = $this->cleanString($payload['reason'] ?? '', 1500);
        $rules = $this->appraisalDeadlineRulesFromCycleBrand(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
        if (!empty($rules['reopen_requires_reason']) && strlen($reason) < 8) {
            throw new \RuntimeException('A reopen reason with at least 8 characters is required.');
        }
        $payload['_lifecycle_reason'] = $reason;
        return $this->changeAppraisalCycleLifecycle($brandId, $actorUserId, $payload, 'published', $viewerContext, $meta, true);
    }

    public function cancel($brandId, int $actorUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        $reason = $this->cleanString($payload['reason'] ?? '', 1500);
        if (strlen($reason) < 5) {
            throw new \RuntimeException('Add a short cancel reason. Submitted reviews will be preserved.');
        }
        $payload['_lifecycle_reason'] = $reason;
        return $this->changeAppraisalCycleLifecycle($brandId, $actorUserId, $payload, 'cancelled', $viewerContext, $meta);
    }

    public function archive($brandId, int $actorUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        return $this->changeAppraisalCycleLifecycle($brandId, $actorUserId, $payload, 'archived', $viewerContext, $meta);
    }

    public function reopenAssignment($brandId, int $actorUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $actorUserId, $payload, $viewerContext, $meta) {
            $permissions = is_array($viewerContext['permissions'] ?? null) ? $viewerContext['permissions'] : array();
            $canReopen = in_array('*', $permissions, true)
                || in_array('appraisals.manage', $permissions, true)
                || in_array('appraisals.cycles.manage', $permissions, true)
                || in_array('appraisals.calibration.manage', $permissions, true);
            if (!$canReopen) {
                throw new \RuntimeException('You do not have permission to reopen an appraisal assignment.');
            }

            $assignmentId = (int) ($payload['assignment_id'] ?? ($payload['id'] ?? 0));
            $reason = $this->cleanString($payload['reason'] ?? '', 1500);
            $rules = $this->appraisalDeadlineRulesFromCycleBrand(\App\Services\HRMS\FactorOrganizationKey::id($brandId));
            if (!empty($rules['reopen_requires_reason']) && strlen($reason) < 8) {
                throw new \RuntimeException('A reopen reason with at least 8 characters is required.');
            }
            if ($assignmentId <= 0) {
                throw new \RuntimeException('Assignment id is required.');
            }
            if (strlen($reason) < 8) {
                throw new \RuntimeException('A reopen reason with at least 8 characters is required.');
            }

            $row = $this->fetchOne(
                "SELECT * FROM {$this->tables['assignments']} WHERE brand_id = ? AND id = ? LIMIT 1",
                array($brandId, $assignmentId)
            );
            if (empty($row['id'])) {
                throw new \RuntimeException('Assignment not found.');
            }
            $from = (string) ($row['status'] ?? '');
            if ($from === 'archived') {
                throw new \RuntimeException('Archived assignments cannot be reopened.');
            }

            $completedActions = array();
            if ($this->hasTable($this->tables['action_requests'])) {
                $completedActions = $this->fetchAll(
                    "SELECT id, action_type, action_status, action_title FROM {$this->tables['action_requests']}
                     WHERE brand_id = ? AND assignment_id = ? AND action_status = 'completed' AND status <> 'cancelled'",
                    array($brandId, $assignmentId)
                );
            }
            if (!empty($completedActions)) {
                $ackCompleted = !empty($payload['acknowledge_completed_actions'])
                    || (string) ($payload['acknowledge_completed_actions'] ?? '') === '1';
                $hasPrivileged = in_array('appraisals.assignments.reopen_after_completed_action', $permissions, true)
                    || in_array('*', $permissions, true);
                if (!$hasPrivileged) {
                    throw new \RuntimeException(
                        'This assignment has completed downstream actions. Reopening requires appraisals.assignments.reopen_after_completed_action.'
                    );
                }
                if (!$ackCompleted) {
                    throw new \RuntimeException(
                        'acknowledge_completed_actions=1 is required before reopening after completed actions. Completed actions will be preserved.'
                    );
                }
            }

            $to = 'self_draft';
            if (in_array($from, array('manager_submitted', 'hr_calibration', 'finalized', 'published'), true)) {
                $to = 'manager_draft';
            } elseif (in_array($from, array('self_submitted', 'manager_draft'), true)) {
                $to = 'self_draft';
            }
            $this->assertAppraisalStatusTransition('assignment', $from, $to);

            $now = date('Y-m-d H:i:s');
            $prevRevision = max(1, (int) ($row['workflow_revision'] ?? ($row['revision_no'] ?? 1)));
            $newRevision = $prevRevision + 1;

            $warnings = array();
            if (!empty($completedActions)) {
                $warnings[] = count($completedActions) . ' completed downstream action(s) were preserved and not cancelled.';
            }

            // Preserve previous revision on dependents, then activate the new revision.
            $this->supersedeAssignmentRevisionDependents($brandId, $assignmentId, $prevRevision, $newRevision, $actorUserId, $now, $warnings);

            $assignUpdate = array(
                'status' => $to,
                'updated_at' => $now,
                'self_submitted_at' => null,
                'manager_submitted_at' => null,
                'finalized_at' => null,
                'published_at' => null,
            );
            if ($this->hasAppraisalColumn($this->tables['assignments'], 'workflow_revision')) {
                $assignUpdate['workflow_revision'] = $newRevision;
            }
            if ($this->hasAppraisalColumn($this->tables['assignments'], 'revision_no')) {
                $assignUpdate['revision_no'] = $newRevision;
            }
            if ($this->hasAppraisalColumn($this->tables['assignments'], 'reopen_reason')) {
                $assignUpdate['reopen_reason'] = $reason;
            }
            $this->dbUpdateRow($this->tables['assignments'], $assignUpdate, array('brand_id' => $brandId, 'id' => $assignmentId));

            $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_assignment.reopened', $row, array(
                'status' => $to,
                'reason' => $reason,
                'previous_revision' => $prevRevision,
                'workflow_revision' => $newRevision,
                'warnings' => $warnings,
                'completed_actions_preserved' => count($completedActions),
            ), $meta);

            return array(
                'assignment_id' => $assignmentId,
                'status' => $to,
                'reason' => $reason,
                'previous_revision' => $prevRevision,
                'workflow_revision' => $newRevision,
                'warnings' => $warnings,
                'completed_actions_preserved' => $completedActions,
            );
        });
    }

    public function buildIncompleteInventory($brandId, int $cycleId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $cycleId = (int) $cycleId;
        $assign = $this->tables['assignments'];
        $reviews = $this->tables['reviews'];
        $cal = $this->tables['calibrations'];
        $steps = $this->tables['approval_steps'];
        $results = $this->tables['final_results'];

        $openAssignments = (int) $this->overviewScalar(
            "SELECT COUNT(*) AS total FROM {$assign} WHERE brand_id = ? AND cycle_id = ? AND status NOT IN ('published','cancelled','archived')",
            array($brandId, $cycleId)
        );
        $pendingSelf = $this->hasTable($reviews) ? (int) $this->overviewScalar(
            "SELECT COUNT(*) AS total FROM {$reviews} r
             INNER JOIN {$assign} a ON a.id = r.assignment_id AND a.brand_id = r.brand_id
             WHERE r.brand_id = ? AND a.cycle_id = ? AND r.review_type = 'self'
               AND COALESCE(r.status,'') NOT IN ('submitted','superseded')
               AND a.status NOT IN ('cancelled','archived')",
            array($brandId, $cycleId)
        ) : 0;
        $pendingManager = $this->hasTable($reviews) ? (int) $this->overviewScalar(
            "SELECT COUNT(*) AS total FROM {$reviews} r
             INNER JOIN {$assign} a ON a.id = r.assignment_id AND a.brand_id = r.brand_id
             WHERE r.brand_id = ? AND a.cycle_id = ? AND r.review_type = 'manager'
               AND COALESCE(r.status,'') NOT IN ('submitted','superseded')
               AND a.status NOT IN ('cancelled','archived')",
            array($brandId, $cycleId)
        ) : 0;
        $pendingCalibration = $this->hasTable($cal) ? (int) $this->overviewScalar(
            "SELECT COUNT(*) AS total FROM {$cal} WHERE brand_id = ? AND cycle_id = ? AND status IN ('pending','calibrated')",
            array($brandId, $cycleId)
        ) : 0;
        $pendingApprovals = $this->hasTable($steps) ? (int) $this->overviewScalar(
            "SELECT COUNT(*) AS total FROM {$steps} WHERE brand_id = ? AND cycle_id = ? AND status IN ('pending','not_ready')",
            array($brandId, $cycleId)
        ) : 0;
        $missingResults = $this->hasTable($results) ? (int) $this->overviewScalar(
            "SELECT COUNT(*) AS total FROM {$assign} a
             LEFT JOIN {$results} fr ON fr.assignment_id = a.id AND fr.brand_id = a.brand_id
               AND COALESCE(fr.status,'') NOT IN ('superseded')
             WHERE a.brand_id = ? AND a.cycle_id = ?
               AND a.status NOT IN ('cancelled','archived')
               AND fr.id IS NULL",
            array($brandId, $cycleId)
        ) : 0;
        $unpublishedResults = $this->hasTable($results) ? (int) $this->overviewScalar(
            "SELECT COUNT(*) AS total FROM {$results} WHERE brand_id = ? AND cycle_id = ? AND status IN ('draft','finalized')",
            array($brandId, $cycleId)
        ) : 0;

        return array(
            'open_assignment_count' => $openAssignments,
            'pending_self_reviews' => $pendingSelf,
            'pending_manager_reviews' => $pendingManager,
            'pending_calibrations' => $pendingCalibration,
            'pending_approvals' => $pendingApprovals,
            'missing_final_results' => $missingResults,
            'unpublished_results' => $unpublishedResults,
        );
    }

    public function saveReviewer($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->saveCycleReviewerOverride($brandId, $actorUserId, $payload, $meta);
    }

    public function saveWizard($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->saveCycleWizard($brandId, $actorUserId, $payload, $meta);
    }

    public function saveReviewersBatch($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->saveCycleReviewersBatch($brandId, $actorUserId, $payload, $meta);
    }

    public function getSetupWorkspaceData($brandId, int $viewerUserId, string $tab, array $filters = array(), array $viewerContext = array()): array
    {
        return $this->getAppraisalSetupWorkspaceData($brandId, $viewerUserId, $tab, $filters, $viewerContext);
    }

    private function publishCycleInner($brandId, int $actorUserId, array $payload, array $meta = []): array
    {
        if (!$this->cycleSchemaStatus()['schema_ready']) { throw new \RuntimeException('Appraisal cycle tables are not installed yet.'); }
        $cycleId = (int) ($payload['id'] ?? $payload['cycle_id'] ?? 0); if ($cycleId <= 0) { throw new \RuntimeException('Cycle id is required.'); }
        $cycle = $this->getCycleDetail($brandId, $cycleId); if (!$cycle) { throw new \RuntimeException('Cycle not found.'); }
        $this->assertAppraisalStatusTransition('cycle', (string) ($cycle['status'] ?? 'draft'), 'published');
        if (empty($cycle['template_id'])) { throw new \RuntimeException('Select an active appraisal template before publishing.'); }
        if (!$this->templateExistsForBrand($brandId, (int) $cycle['template_id'], true)) { throw new \RuntimeException('Only active templates can be used to publish a cycle.'); }
        if ((int) ($cycle['rating_scale_id'] ?? 0) <= 0) { throw new \RuntimeException('Select a versioned rating scale before publishing.'); }
        if ((int) ($cycle['weight_profile_id'] ?? 0) <= 0) { throw new \RuntimeException('Select a versioned weight profile before publishing.'); }
        if (empty($this->versionedConfigurationRow($brandId, $this->tables['rating_scales'], (int) $cycle['rating_scale_id']))) { throw new \RuntimeException('The selected rating scale version is unavailable.'); }
        $this->assertCycleWeightProfilePublishReady($brandId, $cycle);

        $employees = $this->eligibleCycleEmployees($brandId, $cycle['assignment_scope'] ?? array(), $cycle);
        if (empty($employees)) { throw new \RuntimeException('No active employees matched this assignment scope and template applicability.'); }

        $reviewerRules = $this->workflowReviewerRules($brandId);
        $reviewerMode = (string) ($cycle['reviewer_mode'] ?? 'legacy_auto');
        $overrideMap = $this->reviewerOverrideMap($brandId, $cycleId);
        $resolvedRows = array();
        $reviewerIds = array();
        foreach ($employees as $emp) {
            $employeeUserId = (int) ($emp['id'] ?? 0);
            if ($employeeUserId <= 0) { continue; }
            $reviewer = $reviewerMode === 'manual'
                ? (!empty($overrideMap[$employeeUserId]['reviewer_user_id'])
                    ? array('reviewer_user_id' => (int) $overrideMap[$employeeUserId]['reviewer_user_id'], 'source_type' => 'manual_override', 'override_id' => (int) ($overrideMap[$employeeUserId]['id'] ?? 0))
                    : array('reviewer_user_id' => 0, 'source_type' => 'not_mapped', 'override_id' => 0))
                : $this->resolveCycleReviewer($emp, $overrideMap);
            $reviewerId = (int) ($reviewer['reviewer_user_id'] ?? 0);
            if ($reviewerId > 0) { $reviewerIds[$reviewerId] = $reviewerId; }
            $resolvedRows[] = array('employee' => $emp, 'reviewer' => $reviewer);
        }

        $reviewerUsers = array();
        if (!empty($reviewerIds)) {
            $placeholders = implode(',', array_fill(0, count($reviewerIds), '?'));
            $reviewerParams = array_merge(array($brandId), array_values($reviewerIds));
            $reviewerRows = $this->fetchAll(
                "SELECT id, status, user_type FROM {$this->tables['users']} WHERE brand_id = ? AND id IN ({$placeholders})",
                $reviewerParams
            );
            foreach ($reviewerRows as $reviewerRow) {
                $reviewerUsers[(int) ($reviewerRow['id'] ?? 0)] = $reviewerRow;
            }
        }

        $missingReviewers = 0;
        $selfReviewers = 0;
        $inactiveReviewers = 0;
        foreach ($resolvedRows as $resolved) {
            $employeeUserId = (int) ($resolved['employee']['id'] ?? 0);
            $reviewerId = (int) ($resolved['reviewer']['reviewer_user_id'] ?? 0);
            if ($reviewerId <= 0) {
                $missingReviewers++;
                continue;
            }
            if ($reviewerId === $employeeUserId) {
                $selfReviewers++;
                continue;
            }
            $reviewerUser = $reviewerUsers[$reviewerId] ?? array();
            if (empty($reviewerUser)
                || (string) ($reviewerUser['status'] ?? '') !== 'active'
                || (string) ($reviewerUser['user_type'] ?? '') === 'system') {
                $inactiveReviewers++;
            }
        }

        if ($reviewerMode === 'manual' || !empty($reviewerRules['require_reviewer_before_publish'])) {
            if ($missingReviewers > 0 || $selfReviewers > 0 || $inactiveReviewers > 0) {
                $problems = array();
                if ($missingReviewers > 0) { $problems[] = $missingReviewers . ' missing'; }
                if ($selfReviewers > 0) { $problems[] = $selfReviewers . ' self-review conflict'; }
                if ($inactiveReviewers > 0) { $problems[] = $inactiveReviewers . ' inactive or invalid'; }
                throw new \RuntimeException('Reviewer mapping is not publish-ready (' . implode(', ', $problems) . '). Confirm an active reviewer for every eligible employee.');
            }
        }

        $assignments = $this->tables['assignments'];
        $created = 0;
        $syncedReviewers = 0;
        foreach ($resolvedRows as $resolved) {
            $emp = $resolved['employee'];
            $reviewer = $resolved['reviewer'];
            $eid = (int) ($emp['id'] ?? 0);
            if ($eid <= 0) { continue; }
            $reviewerId = !empty($reviewer['reviewer_user_id']) ? (int) $reviewer['reviewer_user_id'] : null;
            $exists = $this->fetchOne("SELECT id, reviewer_user_id, status FROM {$assignments} WHERE brand_id = ? AND cycle_id = ? AND employee_user_id = ? LIMIT 1", array($brandId, $cycleId, $eid));
            if (!empty($exists['id'])) {
                $oldReviewerId = !empty($exists['reviewer_user_id']) ? (int) $exists['reviewer_user_id'] : 0;
                $status = (string) ($exists['status'] ?? 'not_started');
                if ($reviewerId !== null && $reviewerId !== $oldReviewerId && in_array($status, array('not_started','self_draft','self_submitted','manager_draft','sent_back_to_employee'), true)) {
                    $this->dbUpdateRow($assignments, array('reviewer_user_id' => $reviewerId, 'updated_at' => date('Y-m-d H:i:s')), array('brand_id' => $brandId, 'id' => (int) $exists['id']));
                    $syncedReviewers++;
                }
                continue;
            }
            $this->dbInsertRow($assignments, array(
                'brand_id' => $brandId,
                'branch_id' => !empty($emp['branch_id']) ? \App\Services\HRMS\Authorization\FactorBranchId::normalize($emp['branch_id'] ?? '') : null,
                'department_id' => !empty($emp['department_id']) ? (int) $emp['department_id'] : null,
                'designation_id' => !empty($emp['designation_id']) ? (int) $emp['designation_id'] : null,
                'cycle_id' => $cycleId,
                'employee_user_id' => $eid,
                'reviewer_user_id' => $reviewerId,
                'hr_owner_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'status' => 'not_started',
                'created_at' => date('Y-m-d H:i:s')
            ));
            $created++;
        }
        $publishedAt = date('Y-m-d H:i:s');
        $cycleUpdate = array(
            'status' => 'published',
            'published_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'published_at' => $publishedAt,
            'updated_at' => $publishedAt,
        );
        if ($this->hasAppraisalColumn($this->tables['cycles'], 'config_snapshot_json')) {
            $cycleUpdate['config_snapshot_json'] = $this->encodeJson($this->buildCycleConfigurationSnapshot($brandId, $cycle, $resolvedRows));
        }
        $this->dbUpdateRow($this->tables['cycles'], $cycleUpdate, array('brand_id' => $brandId, 'id' => $cycleId));
        $this->lockPublishedCycleConfiguration($brandId, $cycle, $cycleId, $publishedAt);
        $detail = $this->getCycleDetail($brandId, $cycleId);
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_cycle.published', $cycle, array('cycle' => $detail, 'created_assignments' => $created, 'synced_reviewers' => $syncedReviewers), $meta);
        return $detail ?: array();
    }

    private function changeAppraisalCycleLifecycle($brandId, int $actorUserId, array $payload, string $toStatus, array $viewerContext = [], array $meta = [], bool $isReopen = false): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $actorUserId, $payload, $toStatus, $viewerContext, $meta, $isReopen) {
            if (!$this->viewerCanManageCycles($viewerContext) && !$this->canManageApprovalDeskFromContext($viewerContext)) {
                $permissions = is_array($viewerContext['permissions'] ?? null) ? $viewerContext['permissions'] : array();
                if (!in_array('*', $permissions, true) && !in_array('appraisals.manage', $permissions, true) && !in_array('appraisals.cycles.manage', $permissions, true)) {
                    throw new \RuntimeException('You do not have permission to change appraisal cycle lifecycle.');
                }
            }
            $cycleId = (int) ($payload['id'] ?? ($payload['cycle_id'] ?? 0));
            if ($cycleId <= 0) {
                throw new \RuntimeException('Cycle id is required.');
            }
            $before = $this->getCycleDetail($brandId, $cycleId);
            if (!$before) {
                throw new \RuntimeException('Cycle not found.');
            }
            $from = (string) ($before['status'] ?? 'draft');
            if ($isReopen && $from === 'closed') {
                $this->assertAppraisalStatusTransition('cycle', 'closed', 'published');
            } else {
                $this->assertAppraisalStatusTransition('cycle', $from, $toStatus);
            }
            if ($toStatus === 'closed') {
                $inventory = $this->buildIncompleteInventory($brandId, $cycleId);
                $open = (int) ($inventory['open_assignment_count'] ?? 0);
                // Normal close always validates completion. Use force-close for incomplete workflows.
                if ($open > 0) {
                    throw new \RuntimeException(
                        'Cannot close cycle while ' . $open . ' assignment(s) are still incomplete. '
                        . 'Finalize and publish remaining appraisals, or use force-close with appraisals.cycles.force_close.'
                    );
                }
            }
            $now = date('Y-m-d H:i:s');
            $update = array('status' => $toStatus, 'updated_at' => $now);
            $this->dbUpdateRow($this->tables['cycles'], $update, array('brand_id' => $brandId, 'id' => $cycleId));
            $after = $this->getCycleDetail($brandId, $cycleId);
            $this->writeAppraisalAudit(
                $brandId,
                $actorUserId,
                'appraisal_cycle.' . ($isReopen ? 'reopened' : $toStatus),
                $before,
                array('cycle' => $after, 'reason' => (string) ($payload['_lifecycle_reason'] ?? '')),
                $meta
            );
            return $after ?: array();
        });
    }

    private function supersedeAssignmentRevisionDependents(
        $brandId,
        int $assignmentId,
        int $prevRevision,
        int $newRevision,
        int $actorUserId,
        string $now,
        array &$warnings
    ): void {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $assignmentId = (int) $assignmentId;

        // Reviews: supersede active rows for previous revision; create fresh draft rows for new revision.
        if ($this->hasTable($this->tables['reviews'])) {
            $reviews = $this->fetchAll(
                "SELECT * FROM {$this->tables['reviews']} WHERE brand_id = ? AND assignment_id = ? AND COALESCE(status,'') <> 'superseded'",
                array($brandId, $assignmentId)
            );
            foreach ($reviews as $review) {
                $oldId = (int) ($review['id'] ?? 0);
                $this->assertAppraisalStatusTransition('review', (string) ($review['status'] ?? 'draft'), 'superseded');
                $upd = array('status' => 'superseded', 'updated_at' => $now);
                if ($this->hasAppraisalColumn($this->tables['reviews'], 'superseded_at')) {
                    $upd['superseded_at'] = $now;
                }
                if ($this->hasAppraisalColumn($this->tables['reviews'], 'superseded_by_user_id')) {
                    $upd['superseded_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                }
                $this->dbUpdateRow($this->tables['reviews'], $upd, array('brand_id' => $brandId, 'id' => $oldId));

                $newReview = array(
                    'brand_id' => $brandId,
                    'cycle_id' => (int) ($review['cycle_id'] ?? 0),
                    'assignment_id' => $assignmentId,
                    'review_type' => (string) ($review['review_type'] ?? 'self'),
                    'reviewer_user_id' => !empty($review['reviewer_user_id']) ? (int) $review['reviewer_user_id'] : null,
                    'status' => 'draft',
                    'created_at' => $now,
                    'updated_at' => $now,
                );
                if ($this->hasAppraisalColumn($this->tables['reviews'], 'workflow_revision')) {
                    $newReview['workflow_revision'] = $newRevision;
                }
                if ($this->hasAppraisalColumn($this->tables['reviews'], 'revision_no')) {
                    $newReview['revision_no'] = $newRevision;
                }
                if ($this->hasAppraisalColumn($this->tables['reviews'], 'supersedes_id')) {
                    $newReview['supersedes_id'] = $oldId;
                }
                $newId = $this->dbInsertRow($this->tables['reviews'], $newReview);
                if ($newId > 0 && $this->hasAppraisalColumn($this->tables['reviews'], 'superseded_by_id')) {
                    $this->dbUpdateRow($this->tables['reviews'], array('superseded_by_id' => $newId), array('brand_id' => $brandId, 'id' => $oldId));
                }
            }
        }

        // Calibrations
        if ($this->hasTable($this->tables['calibrations'])) {
            $cals = $this->fetchAll(
                "SELECT * FROM {$this->tables['calibrations']} WHERE brand_id = ? AND assignment_id = ? AND COALESCE(status,'') <> 'superseded'",
                array($brandId, $assignmentId)
            );
            $seededCal = false;
            foreach ($cals as $cal) {
                $oldId = (int) ($cal['id'] ?? 0);
                $fromCal = (string) ($cal['status'] ?? 'pending');
                if ($fromCal !== 'superseded') {
                    $this->assertAppraisalStatusTransition('calibration', $fromCal, 'superseded');
                }
                $upd = array('status' => 'superseded', 'updated_at' => $now);
                if ($this->hasAppraisalColumn($this->tables['calibrations'], 'superseded_at')) {
                    $upd['superseded_at'] = $now;
                }
                if ($this->hasAppraisalColumn($this->tables['calibrations'], 'superseded_by_user_id')) {
                    $upd['superseded_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                }
                $this->dbUpdateRow($this->tables['calibrations'], $upd, array('brand_id' => $brandId, 'id' => $oldId));

                if (!$seededCal) {
                    $newCal = array(
                        'brand_id' => $brandId,
                        'cycle_id' => (int) ($cal['cycle_id'] ?? 0),
                        'assignment_id' => $assignmentId,
                        'employee_user_id' => (int) ($cal['employee_user_id'] ?? 0),
                        'manager_rating' => null,
                        'status' => 'pending',
                        'created_at' => $now,
                        'updated_at' => $now,
                    );
                    if ($this->hasAppraisalColumn($this->tables['calibrations'], 'workflow_revision')) {
                        $newCal['workflow_revision'] = $newRevision;
                    }
                    if ($this->hasAppraisalColumn($this->tables['calibrations'], 'revision_no')) {
                        $newCal['revision_no'] = $newRevision;
                    }
                    if ($this->hasAppraisalColumn($this->tables['calibrations'], 'supersedes_id')) {
                        $newCal['supersedes_id'] = $oldId;
                    }
                    $newId = $this->dbInsertRow($this->tables['calibrations'], $newCal);
                    if ($newId > 0 && $this->hasAppraisalColumn($this->tables['calibrations'], 'superseded_by_id')) {
                        $this->dbUpdateRow($this->tables['calibrations'], array('superseded_by_id' => $newId), array('brand_id' => $brandId, 'id' => $oldId));
                    }
                    $seededCal = true;
                }
            }
        }

        // Approval steps: cancel only pending/not_ready; preserve completed history with revision stamp.
        if ($this->hasTable($this->tables['approval_steps'])) {
            $pendingSteps = $this->fetchAll(
                "SELECT id, status FROM {$this->tables['approval_steps']}
                 WHERE brand_id = ? AND assignment_id = ? AND status IN ('pending','not_ready')",
                array($brandId, $assignmentId)
            );
            foreach ($pendingSteps as $step) {
                $this->dbUpdateRow($this->tables['approval_steps'], array(
                    'status' => 'cancelled',
                    'updated_at' => $now,
                    'remarks' => 'Cancelled on assignment reopen (revision ' . $newRevision . ').',
                ), array('brand_id' => $brandId, 'id' => (int) $step['id']));
            }
            if ($this->hasAppraisalColumn($this->tables['approval_steps'], 'workflow_revision')) {
                $this->db->query(
                    "UPDATE {$this->tables['approval_steps']} SET workflow_revision = ? WHERE brand_id = ? AND assignment_id = ? AND COALESCE(workflow_revision,1) = ?",
                    array($prevRevision, $brandId, $assignmentId, $prevRevision)
                );
            }
        }

        // Final results → superseded (do not delete)
        if ($this->hasTable($this->tables['final_results'])) {
            $results = $this->fetchAll(
                "SELECT * FROM {$this->tables['final_results']} WHERE brand_id = ? AND assignment_id = ? AND COALESCE(status,'') <> 'superseded'",
                array($brandId, $assignmentId)
            );
            foreach ($results as $fr) {
                $fromFr = (string) ($fr['status'] ?? 'draft');
                $this->assertAppraisalStatusTransition('final_result', $fromFr, 'superseded');
                $upd = array('status' => 'superseded', 'updated_at' => $now);
                if ($this->hasAppraisalColumn($this->tables['final_results'], 'superseded_at')) {
                    $upd['superseded_at'] = $now;
                }
                if ($this->hasAppraisalColumn($this->tables['final_results'], 'superseded_by_user_id')) {
                    $upd['superseded_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                }
                if ($this->hasAppraisalColumn($this->tables['final_results'], 'workflow_revision')) {
                    $upd['workflow_revision'] = $prevRevision;
                }
                $this->dbUpdateRow($this->tables['final_results'], $upd, array('brand_id' => $brandId, 'id' => (int) $fr['id']));

                // Letters for this result
                if ($this->hasTable($this->tables['letters'])) {
                    $letters = $this->fetchAll(
                        "SELECT id, status FROM {$this->tables['letters']} WHERE brand_id = ? AND final_result_id = ? AND status NOT IN ('superseded','cancelled','deleted')",
                        array($brandId, (int) $fr['id'])
                    );
                    foreach ($letters as $letter) {
                        $lu = array('status' => 'superseded', 'updated_at' => $now);
                        if ($this->hasAppraisalColumn($this->tables['letters'], 'superseded_at')) {
                            $lu['superseded_at'] = $now;
                        }
                        if ($this->hasAppraisalColumn($this->tables['letters'], 'superseded_by_user_id')) {
                            $lu['superseded_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                        }
                        $this->dbUpdateRow($this->tables['letters'], $lu, array('brand_id' => $brandId, 'id' => (int) $letter['id']));
                    }
                }

                // Acknowledgements
                if ($this->hasTable($this->tables['acknowledgements'])) {
                    $acks = $this->fetchAll(
                        "SELECT id, acknowledgement_status FROM {$this->tables['acknowledgements']}
                         WHERE brand_id = ? AND final_result_id = ? AND COALESCE(acknowledgement_status,'') <> 'superseded'",
                        array($brandId, (int) $fr['id'])
                    );
                    foreach ($acks as $ack) {
                        $au = array('acknowledgement_status' => 'superseded', 'updated_at' => $now);
                        if ($this->hasAppraisalColumn($this->tables['acknowledgements'], 'superseded_at')) {
                            $au['superseded_at'] = $now;
                        }
                        if ($this->hasAppraisalColumn($this->tables['acknowledgements'], 'superseded_by_user_id')) {
                            $au['superseded_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                        }
                        $this->dbUpdateRow($this->tables['acknowledgements'], $au, array('brand_id' => $brandId, 'id' => (int) $ack['id']));
                    }
                }
            }
        }

        // Recommendations: mark inactive/superseded metadata; preserve rows
        if ($this->hasTable($this->tables['recommendations'])) {
            $recs = $this->fetchAll(
                "SELECT id, status FROM {$this->tables['recommendations']}
                 WHERE brand_id = ? AND assignment_id = ? AND COALESCE(status,'') NOT IN ('deleted','superseded')",
                array($brandId, $assignmentId)
            );
            foreach ($recs as $rec) {
                $ru = array('status' => 'superseded', 'updated_at' => $now);
                if ($this->hasAppraisalColumn($this->tables['recommendations'], 'superseded_at')) {
                    $ru['superseded_at'] = $now;
                }
                if ($this->hasAppraisalColumn($this->tables['recommendations'], 'superseded_by_user_id')) {
                    $ru['superseded_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                }
                if ($this->hasAppraisalColumn($this->tables['recommendations'], 'workflow_revision')) {
                    $ru['workflow_revision'] = $prevRevision;
                }
                $this->dbUpdateRow($this->tables['recommendations'], $ru, array('brand_id' => $brandId, 'id' => (int) $rec['id']));
            }
        }

        // Action requests: cancel pending/in_progress only; preserve completed
        if ($this->hasTable($this->tables['action_requests'])) {
            $pendingActions = $this->fetchAll(
                "SELECT id, action_status FROM {$this->tables['action_requests']}
                 WHERE brand_id = ? AND assignment_id = ?
                   AND action_status IN ('pending','queued','in_progress','processing','failed')
                   AND status <> 'cancelled'",
                array($brandId, $assignmentId)
            );
            foreach ($pendingActions as $action) {
                $fromAct = strtolower(trim((string) ($action['action_status'] ?? 'pending')));
                if ($fromAct === 'queued') {
                    $fromAct = 'pending';
                }
                if ($fromAct === 'processing') {
                    $fromAct = 'in_progress';
                }
                try {
                    $this->assertAppraisalStatusTransition('action_request', $fromAct, 'cancelled');
                } catch (\Throwable $e) {
                    $warnings[] = 'Could not cancel action #' . (int) $action['id'] . ': ' . $e->getMessage();
                    continue;
                }
                $au = array('action_status' => 'cancelled', 'updated_at' => $now);
                if ($this->hasAppraisalColumn($this->tables['action_requests'], 'superseded_at')) {
                    $au['superseded_at'] = $now;
                }
                if ($this->hasAppraisalColumn($this->tables['action_requests'], 'last_error')) {
                    $au['last_error'] = 'Cancelled on assignment reopen (revision ' . $newRevision . ').';
                }
                $this->dbUpdateRow($this->tables['action_requests'], $au, array('brand_id' => $brandId, 'id' => (int) $action['id']));
            }
        }
    }

    private function buildCycleConfigurationSnapshot($brandId, array $cycle, array $resolvedRows): array
    {
        $settings = $this->cycleScoringSettings($brandId, (int) ($cycle['id'] ?? 0), $cycle);
        $template = $this->getTemplateDetail($brandId, (int) ($cycle['template_id'] ?? 0));
        $ratingScale = $this->versionedConfigurationRow($brandId, $this->tables['rating_scales'], (int) ($cycle['rating_scale_id'] ?? 0));
        $weightProfile = $this->versionedConfigurationRow($brandId, $this->tables['weight_profiles'], (int) ($cycle['weight_profile_id'] ?? 0));
        $reviewers = array();
        foreach ($resolvedRows as $row) {
            $employee = $row['employee'] ?? array();
            $reviewer = $row['reviewer'] ?? array();
            $reviewers[] = array(
                'employee_user_id' => (int) ($employee['id'] ?? 0),
                'reviewer_user_id' => (int) ($reviewer['reviewer_user_id'] ?? 0),
                'source_type' => (string) ($reviewer['source_type'] ?? 'manual_override'),
            );
        }
        return array(
            'snapshot_version' => 2,
            'captured_at' => date('Y-m-d H:i:s'),
            'template' => $template,
            'rating_scale' => !empty($ratingScale) ? $ratingScale : array('id' => 0, 'configuration' => $settings['rating_scale'] ?? array()),
            'weight_profile' => !empty($weightProfile) ? $weightProfile : array('id' => 0, 'configuration' => $settings['weightage'] ?? array()),
            'formula_weightage' => $this->assertCycleWeightProfilePublishReady($brandId, $cycle),
            'attendance_weight_pct' => (float) ($settings['cycle_attendance_weight_pct'] ?? 0),
            'grade_mapping' => $settings['grade_mapping'] ?? array(),
            'visibility_rules' => $settings['visibility_rules'] ?? array(),
            'reviewer_assignments' => $reviewers,
        );
    }

    private function versionedConfigurationRow($brandId, string $table, int $id): array
    {
        if ($id <= 0 || !$this->hasTable($table)) { return array(); }
        $row = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $id));
        if (empty($row)) { return array(); }
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['version_no'] = (int) ($row['version_no'] ?? 1);
        $row['is_locked'] = (int) ($row['is_locked'] ?? 0);
        $row['configuration'] = $this->decodeJsonArray($row['configuration_json'] ?? '');
        unset($row['configuration_json']);
        return $row;
    }

    private function cycleScoringSettings($brandId, int $cycleId, array $cycleRow = array()): array
    {
        $settings = $this->getWorkflowSettings($brandId);
        $cycle = $cycleRow;
        if (empty($cycle) && $cycleId > 0 && $this->hasTable($this->tables['cycles'])) {
            $columns = array('id');
            foreach (array('rating_scale_id','weight_profile_id','attendance_weight_pct','config_snapshot_json') as $column) {
                if ($this->hasAppraisalColumn($this->tables['cycles'], $column)) { $columns[] = $column; }
            }
            $cycle = $this->fetchOne(
                'SELECT ' . implode(', ', $columns) . " FROM {$this->tables['cycles']} WHERE brand_id = ? AND id = ? LIMIT 1",
                array($brandId, $cycleId)
            );
        }

        $snapshot = $this->decodeJsonArray($cycle['config_snapshot_json'] ?? '');
        $snapshotScale = is_array($snapshot['rating_scale']['configuration'] ?? null) ? $snapshot['rating_scale']['configuration'] : array();
        $snapshotProfile = is_array($snapshot['formula_weightage'] ?? null)
            ? $snapshot['formula_weightage']
            : (is_array($snapshot['weight_profile']['configuration'] ?? null) ? $snapshot['weight_profile']['configuration'] : array());

        if (!empty($snapshotScale)) {
            $settings['rating_scale'] = $this->mergeRecursiveSettings($settings['rating_scale'] ?? array(), $snapshotScale);
        } else {
            $scale = $this->versionedConfigurationRow($brandId, $this->tables['rating_scales'], (int) ($cycle['rating_scale_id'] ?? 0));
            if (!empty($scale['configuration'])) { $settings['rating_scale'] = $this->mergeRecursiveSettings($settings['rating_scale'] ?? array(), $scale['configuration']); }
        }

        if (!empty($snapshotProfile)) {
            $settings['weightage'] = $this->mergeRecursiveSettings($settings['weightage'] ?? array(), $snapshotProfile);
        } else {
            $profile = $this->versionedConfigurationRow($brandId, $this->tables['weight_profiles'], (int) ($cycle['weight_profile_id'] ?? 0));
            if (!empty($profile['configuration'])) { $settings['weightage'] = $this->mergeRecursiveSettings($settings['weightage'] ?? array(), $profile['configuration']); }
        }

        if (!empty($snapshot['grade_mapping']) && is_array($snapshot['grade_mapping'])) { $settings['grade_mapping'] = $snapshot['grade_mapping']; }
        if (!empty($snapshot['visibility_rules']) && is_array($snapshot['visibility_rules'])) {
            $settings['visibility_rules'] = $this->mergeRecursiveSettings($settings['visibility_rules'] ?? array(), $snapshot['visibility_rules']);
        }

        $attendanceWeight = array_key_exists('attendance_weight_pct', $snapshot)
            ? (float) $snapshot['attendance_weight_pct']
            : (float) ($cycle['attendance_weight_pct'] ?? ($settings['weightage']['attendance'] ?? 10));
        $attendanceWeight = max(0.0, min(100.0, $attendanceWeight));
        $settings['weightage'] = $this->normaliseCycleFormulaWeights($settings['weightage'] ?? array(), $attendanceWeight);
        $settings['cycle_attendance_weight_pct'] = $attendanceWeight;
        return $settings;
    }

    private function normaliseCycleFormulaWeights(array $weightage, float $attendanceWeight): array
    {
        $attendanceWeight = max(0.0, min(100.0, $attendanceWeight));
        $weights = $this->extractVersionedWeights($weightage);
        $weights['attendance'] = round($attendanceWeight, 2);
        $total = 0.0;
        foreach ($weights as $key => $value) {
            if ($key === 'total') { continue; }
            $total += max(0.0, (float) $value);
        }
        $weights['total'] = round($total, 2);
        return $weights;
    }

    private function assertCycleWeightProfilePublishReady($brandId, array $cycle): array
    {
        $profile = $this->versionedConfigurationRow($brandId, $this->tables['weight_profiles'], (int) ($cycle['weight_profile_id'] ?? 0));
        $configuration = is_array($profile['configuration'] ?? null) && !empty($profile['configuration'])
            ? $profile['configuration']
            : ($this->getWorkflowSettings($brandId)['weightage'] ?? array());
        $weights = $this->normaliseCycleFormulaWeights($configuration, (float) ($cycle['attendance_weight_pct'] ?? 0));
        $total = (float) ($weights['total'] ?? 0);
        if (abs($total - 100.0) > 0.01) {
            throw new \RuntimeException('Cycle scoring weights must total exactly 100% before publishing. Current effective total is ' . number_format($total, 2) . '%.');
        }
        return $weights;
    }

    private function lockPublishedCycleConfiguration($brandId, array $cycle, int $cycleId, string $publishedAt): void
    {
        $templateId=(int) ($cycle['template_id'] ?? 0);
        if ($templateId>0 && $this->hasAppraisalColumn($this->tables['templates'],'is_locked')) { $this->dbUpdateRow($this->tables['templates'],array('is_locked'=>1,'locked_by_cycle_id'=>$cycleId,'locked_at'=>$publishedAt,'updated_at'=>$publishedAt),array('brand_id'=>$brandId,'id'=>$templateId)); }
        foreach (array(array('key'=>'rating_scale_id','table'=>$this->tables['rating_scales']),array('key'=>'weight_profile_id','table'=>$this->tables['weight_profiles'])) as $cfg) {
            $id=(int) ($cycle[$cfg['key']] ?? 0); if ($id>0 && $this->hasTable($cfg['table'])) { $this->dbUpdateRow($cfg['table'],array('is_locked'=>1,'locked_at'=>$publishedAt,'updated_at'=>$publishedAt),array('brand_id'=>$brandId,'id'=>$id)); }
        }
    }

}
