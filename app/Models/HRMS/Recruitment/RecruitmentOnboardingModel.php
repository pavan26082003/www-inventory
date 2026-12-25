<?php

namespace App\Models\HRMS\Recruitment;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSOnboardingChecklistModel;
use App\Models\HRMS\HRMSOnboardingDocumentsModel;

/** Canonical domain model generated from the reviewed mixed-model dependency closure. */
class RecruitmentOnboardingModel extends HRMSBaseModel
{
public function getOnboardingRecords($brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 40, 40, 120);

        $hasPlacementOverride = $this->hasColumn('hrms_onboarding_records', 'placement_branch_id')
            && $this->hasColumn('hrms_onboarding_records', 'placement_department_id')
            && $this->hasColumn('hrms_onboarding_records', 'placement_designation_id')
            && $this->hasColumn('hrms_onboarding_records', 'placement_reporting_manager_id')
            && $this->hasColumn('hrms_onboarding_records', 'placement_updated_at');
        $hasOfferManager = $this->hasColumn('hrms_recruitment_offers', 'reporting_manager_user_id');
        $branchExpression = $hasPlacementOverride
            ? 'COALESCE(o.placement_branch_id, off.offered_branch_id, j.branch_id)'
            : 'COALESCE(off.offered_branch_id, j.branch_id)';
        $departmentExpression = $hasPlacementOverride
            ? 'COALESCE(o.placement_department_id, off.offered_department_id, j.department_id)'
            : 'COALESCE(off.offered_department_id, j.department_id)';
        $designationExpression = $hasPlacementOverride
            ? 'COALESCE(o.placement_designation_id, off.offered_designation_id, j.designation_id)'
            : 'COALESCE(off.offered_designation_id, j.designation_id)';
        $offerManagerExpression = $hasOfferManager ? 'off.reporting_manager_user_id' : 'NULL';
        $managerExpression = $hasPlacementOverride
            ? "CASE WHEN o.placement_updated_at IS NOT NULL THEN o.placement_reporting_manager_id ELSE {$offerManagerExpression} END"
            : $offerManagerExpression;

        $workforceSelect = ', NULL AS position_name, NULL AS position_code, NULL AS seat_code, owner.display_name AS hr_owner_name';
        $workforceJoin = ' LEFT JOIN hrms_users owner ON owner.id = o.hr_owner_user_id AND owner.brand_id = o.brand_id';

        $sql = "SELECT o.*, c.first_name AS candidate_first_name, c.last_name AS candidate_last_name,
                       c.display_name AS candidate_name, c.email AS candidate_email, c.mobile AS candidate_mobile,
                       c.city AS candidate_city, c.candidate_status,
                       u.display_name AS employee_name,
                       off.offered_branch_id, off.offered_department_id, off.offered_designation_id,
                       off.employment_type AS offer_employment_type, off.initial_employment_stage,
                       off.joining_date AS offer_joining_date, off.offer_status,
                       j.job_title, j.branch_id AS job_branch_id, j.department_id AS job_department_id, j.designation_id AS job_designation_id,
                       b.branch_name, d.department_name, des.designation_name,
                       {$managerExpression} AS reporting_manager_user_id, manager.display_name AS reporting_manager_name,
                       task_stats.total_tasks, task_stats.completed_tasks,
                       non_account_stats.pending_non_account_tasks,
                       document_stats.required_documents, document_stats.verified_required_documents,
                       document_stats.pending_required_documents{$workforceSelect}
                FROM hrms_onboarding_records o
                LEFT JOIN hrms_recruitment_candidates c ON c.id = o.candidate_id AND c.brand_id = o.brand_id
                LEFT JOIN hrms_recruitment_offers off ON off.id = o.offer_id AND off.brand_id = o.brand_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = off.job_id AND j.brand_id = o.brand_id
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = {$branchExpression} AND b.brand_id = o.brand_id
                LEFT JOIN hrms_departments d ON d.id = {$departmentExpression} AND d.brand_id = o.brand_id
                LEFT JOIN hrms_designations des ON des.id = {$designationExpression} AND des.brand_id = o.brand_id
                LEFT JOIN hrms_users manager ON manager.id = {$managerExpression} AND manager.brand_id = o.brand_id
                LEFT JOIN hrms_users u ON u.id = o.user_id AND u.brand_id = o.brand_id
                {$workforceJoin}
                LEFT JOIN (
                    SELECT onboarding_id,
                           COUNT(*) AS total_tasks,
                           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks
                    FROM hrms_onboarding_tasks
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) task_stats ON task_stats.onboarding_id = o.id
                LEFT JOIN (
                    SELECT onboarding_id,
                           SUM(CASE WHEN task_type <> 'account' AND status NOT IN ('completed','skipped') THEN 1 ELSE 0 END) AS pending_non_account_tasks
                    FROM hrms_onboarding_tasks
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) non_account_stats ON non_account_stats.onboarding_id = o.id
                LEFT JOIN (
                    SELECT onboarding_id,
                           SUM(CASE WHEN COALESCE(is_required, 0) = 1 THEN 1 ELSE 0 END) AS required_documents,
                           SUM(CASE WHEN COALESCE(is_required, 0) = 1
                                     AND requirement_status = 'submitted'
                                     AND verification_status = 'verified' THEN 1 ELSE 0 END) AS verified_required_documents,
                           SUM(CASE WHEN COALESCE(is_required, 0) = 1
                                     AND (COALESCE(requirement_status, 'missing') <> 'submitted'
                                          OR COALESCE(verification_status, 'pending') <> 'verified') THEN 1 ELSE 0 END) AS pending_required_documents
                    FROM hrms_onboarding_document_checklist
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) document_stats ON document_stats.onboarding_id = o.id
                WHERE o.brand_id = ?
                ORDER BY o.updated_at DESC, o.created_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, array($brandId, $brandId, $brandId, $brandId));
    }

public function getOnboardingRecordById($brandId, int $onboardingId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $onboardingId <= 0) {
            return array();
        }

        $hasPlacementOverride = $this->hasColumn('hrms_onboarding_records', 'placement_branch_id')
            && $this->hasColumn('hrms_onboarding_records', 'placement_department_id')
            && $this->hasColumn('hrms_onboarding_records', 'placement_designation_id')
            && $this->hasColumn('hrms_onboarding_records', 'placement_reporting_manager_id')
            && $this->hasColumn('hrms_onboarding_records', 'placement_updated_at');
        $hasOfferManager = $this->hasColumn('hrms_recruitment_offers', 'reporting_manager_user_id');
        $branchExpression = $hasPlacementOverride
            ? 'COALESCE(o.placement_branch_id, off.offered_branch_id, j.branch_id)'
            : 'COALESCE(off.offered_branch_id, j.branch_id)';
        $departmentExpression = $hasPlacementOverride
            ? 'COALESCE(o.placement_department_id, off.offered_department_id, j.department_id)'
            : 'COALESCE(off.offered_department_id, j.department_id)';
        $designationExpression = $hasPlacementOverride
            ? 'COALESCE(o.placement_designation_id, off.offered_designation_id, j.designation_id)'
            : 'COALESCE(off.offered_designation_id, j.designation_id)';
        $offerManagerExpression = $hasOfferManager ? 'off.reporting_manager_user_id' : 'NULL';
        $managerExpression = $hasPlacementOverride
            ? "CASE WHEN o.placement_updated_at IS NOT NULL THEN o.placement_reporting_manager_id ELSE {$offerManagerExpression} END"
            : $offerManagerExpression;

        $workforceSelect = ', NULL AS position_name, NULL AS position_code, NULL AS seat_code, owner.display_name AS hr_owner_name';
        $workforceJoin = ' LEFT JOIN hrms_users owner ON owner.id = o.hr_owner_user_id AND owner.brand_id = o.brand_id';
        $sql = "SELECT o.*, c.first_name AS candidate_first_name, c.last_name AS candidate_last_name,
                       c.display_name AS candidate_name, c.email AS candidate_email, c.mobile AS candidate_mobile,
                       c.city AS candidate_city, c.candidate_status,
                       u.display_name AS employee_name,
                       off.offered_branch_id, off.offered_department_id, off.offered_designation_id,
                       off.employment_type AS offer_employment_type, off.initial_employment_stage,
                       off.joining_date AS offer_joining_date, off.offer_status,
                       j.job_title, j.branch_id AS job_branch_id, j.department_id AS job_department_id, j.designation_id AS job_designation_id,
                       b.branch_name, d.department_name, des.designation_name,
                       {$managerExpression} AS reporting_manager_user_id, manager.display_name AS reporting_manager_name,
                       task_stats.total_tasks, task_stats.completed_tasks,
                       non_account_stats.pending_non_account_tasks{$workforceSelect}
                FROM hrms_onboarding_records o
                LEFT JOIN hrms_recruitment_candidates c ON c.id = o.candidate_id AND c.brand_id = o.brand_id
                LEFT JOIN hrms_recruitment_offers off ON off.id = o.offer_id AND off.brand_id = o.brand_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = off.job_id AND j.brand_id = o.brand_id
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = {$branchExpression} AND b.brand_id = o.brand_id
                LEFT JOIN hrms_departments d ON d.id = {$departmentExpression} AND d.brand_id = o.brand_id
                LEFT JOIN hrms_designations des ON des.id = {$designationExpression} AND des.brand_id = o.brand_id
                LEFT JOIN hrms_users manager ON manager.id = {$managerExpression} AND manager.brand_id = o.brand_id
                LEFT JOIN hrms_users u ON u.id = o.user_id AND u.brand_id = o.brand_id
                {$workforceJoin}
                LEFT JOIN (
                    SELECT onboarding_id,
                           COUNT(*) AS total_tasks,
                           SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks
                    FROM hrms_onboarding_tasks
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) task_stats ON task_stats.onboarding_id = o.id
                LEFT JOIN (
                    SELECT onboarding_id,
                           SUM(CASE WHEN task_type <> 'account' AND status NOT IN ('completed','skipped') THEN 1 ELSE 0 END) AS pending_non_account_tasks
                    FROM hrms_onboarding_tasks
                    WHERE brand_id = ?
                    GROUP BY onboarding_id
                ) non_account_stats ON non_account_stats.onboarding_id = o.id
                WHERE o.brand_id = ? AND o.id = ?
                LIMIT 1";
        return $this->fetchOne($sql, array($brandId, $brandId, $brandId, $onboardingId));
    }

public function getOnboardingByApplicationId($brandId, int $applicationId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0) {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM hrms_onboarding_records WHERE brand_id = ? AND application_id = ? ORDER BY id DESC LIMIT 1',
            array($brandId, $applicationId)
        );
    }

public function getPreOfferVerificationForOnboarding($brandId, int $onboardingId): array
    {
        $record = $this->requireOnboardingRecord($brandId, $onboardingId);
        $applicationId = (int) ($record['application_id'] ?? 0);
        if ($applicationId <= 0 || !$this->tableExists('hrms_recruitment_pre_offer_cases')) {
            return array('case' => array(), 'documents' => array(), 'summary' => array('verified' => false, 'required' => 0, 'verified_count' => 0));
        }

        $case = $this->fetchOne(
            'SELECT * FROM hrms_recruitment_pre_offer_cases WHERE brand_id = ? AND application_id = ? LIMIT 1',
            array($brandId, $applicationId)
        );
        if (empty($case)) {
            return array('case' => array(), 'documents' => array(), 'summary' => array('verified' => false, 'required' => 0, 'verified_count' => 0));
        }
        $documents = $this->fetchAll(
            'SELECT * FROM hrms_recruitment_pre_offer_documents WHERE brand_id = ? AND pre_offer_case_id = ? ORDER BY sort_order ASC, id ASC',
            array($brandId, (int) $case['id'])
        );
        $required = 0;
        $verified = 0;
        foreach ($documents as $row) {
            if (empty($row['is_required'])) {
                continue;
            }
            $required++;
            if (in_array((string) ($row['status'] ?? ''), array('verified','not_applicable'), true)) {
                $verified++;
            }
        }
        return array(
            'case' => $case,
            'documents' => $documents,
            'summary' => array(
                'verified' => (string) ($case['status'] ?? '') === 'verified' && $required === $verified,
                'required' => $required,
                'verified_count' => $verified,
            ),
        );
    }

public function getSimpleOnboardingUploads($brandId, int $onboardingId): array
    {
        $this->requireOnboardingRecord($brandId, $onboardingId);
        if (!$this->tableExists('hrms_recruitment_onboarding_uploads')) {
            return array();
        }
        return $this->fetchAll(
            'SELECT u.*, usr.display_name uploaded_by_name
             FROM hrms_recruitment_onboarding_uploads u
             LEFT JOIN hrms_users usr ON usr.id = u.uploaded_by_user_id AND usr.brand_id = u.brand_id
             WHERE u.brand_id = ? AND u.onboarding_id = ?
             ORDER BY u.uploaded_at DESC, u.id DESC',
            array($brandId, $onboardingId)
        );
    }

public function saveSimpleOnboardingUpload($brandId, int $onboardingId, int $actorUserId, array $payload, array $stored): array
    {
        $this->requireOnboardingRecord($brandId, $onboardingId);
        if (!$this->tableExists('hrms_recruitment_onboarding_uploads')) {
            throw new \RuntimeException('Simple onboarding upload storage is not installed. Apply the Phase 5 migration.');
        }
        $category = strtolower(trim((string) ($payload['category'] ?? 'joining_document')));
        if (!in_array($category, array('joining_document','asset_handover','other'), true)) {
            $category = 'joining_document';
        }
        $label = trim((string) ($payload['document_label'] ?? $payload['label'] ?? ''));
        if ($label === '') {
            throw new \InvalidArgumentException('Document name is required.');
        }
        if (strlen($label) > 180) {
            throw new \InvalidArgumentException('Document name must be 180 characters or less.');
        }
        $note = trim((string) ($payload['note'] ?? ''));
        if (strlen($note) > 1000) {
            throw new \InvalidArgumentException('Document note must be 1000 characters or less.');
        }
        $now = $this->now();
        $id = $this->insertRow('hrms_recruitment_onboarding_uploads', array(
            'brand_id' => $brandId,
            'onboarding_id' => $onboardingId,
            'category' => $category,
            'document_label' => $label,
            'note' => $note !== '' ? $note : null,
            'storage_path' => (string) ($stored['storage_path'] ?? ''),
            'original_name' => (string) ($stored['original_name'] ?? ''),
            'mime_type' => (string) ($stored['mime_type'] ?? 'application/octet-stream'),
            'size_bytes' => (int) ($stored['size_bytes'] ?? 0),
            'sha256' => (string) ($stored['sha256'] ?? ''),
            'uploaded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'uploaded_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to save the onboarding document record.');
        }
        return $this->getSimpleOnboardingUploadById($brandId, $id);
    }

public function getSimpleOnboardingUploadById($brandId, int $uploadId): array
    {
        if ($uploadId <= 0 || !$this->tableExists('hrms_recruitment_onboarding_uploads')) {
            return array();
        }
        return $this->fetchOne(
            'SELECT * FROM hrms_recruitment_onboarding_uploads WHERE brand_id = ? AND id = ? LIMIT 1',
            array($brandId, $uploadId)
        );
    }

public function deleteSimpleOnboardingUpload($brandId, int $uploadId): array
    {
        $row = $this->getSimpleOnboardingUploadById($brandId, $uploadId);
        if (empty($row)) {
            throw new \InvalidArgumentException('Onboarding document was not found.');
        }
        if (!$this->executeStatement('DELETE FROM hrms_recruitment_onboarding_uploads WHERE brand_id = ? AND id = ?', array($brandId, $uploadId))) {
            throw new \RuntimeException('Unable to delete the onboarding document record.');
        }
        return $row;
    }

public function getOnboardingTasks($brandId, int $onboardingId, int $actorUserId = 0): array
    {
        $this->requireOnboardingRecord($brandId, $onboardingId);
        $this->createDefaultOnboardingTasks($brandId, $onboardingId, $actorUserId);
        return $this->fetchAll(
            "SELECT * FROM hrms_onboarding_tasks
             WHERE brand_id = ? AND onboarding_id = ?
             ORDER BY FIELD(task_type, 'document','verification','salary','shift','account','asset','training','other'), id ASC",
            array($brandId, $onboardingId)
        );
    }

public function createDefaultOnboardingTasks($brandId, int $onboardingId, int $actorUserId = 0): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $onboardingId <= 0) {
            return;
        }

        $record = $this->getOnboardingRecordById($brandId, $onboardingId);
        if (empty($record)) {
            $record = array('brand_id' => $brandId, 'id' => $onboardingId);
        }

        $this->onboardingChecklistModel()->ensureTaskRows($brandId, $onboardingId, $record, $actorUserId);
    }

public function updateOnboardingTask($brandId, int $taskId, int $actorUserId, array $payload): array
    {
        if ($taskId <= 0) {
            throw new \InvalidArgumentException('Task ID is missing.');
        }
        $task = $this->fetchOne('SELECT * FROM hrms_onboarding_tasks WHERE id = ? AND brand_id = ? LIMIT 1', array($taskId, $brandId));
        if (empty($task)) {
            throw new \InvalidArgumentException('Onboarding task was not found.');
        }
        $status = $this->pickValue($payload['status'] ?? 'pending', array('pending','in_progress','completed','skipped'), 'pending');
        $now = $this->now();
        $data = array(
            'status' => $status,
            'notes' => array_key_exists('notes', $payload) ? $this->nullIfEmpty($payload['notes']) : ($task['notes'] ?? null),
            'updated_at' => $now,
        );
        if ($status === 'completed') {
            $data['completed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['completed_at'] = $now;
        } else {
            $data['completed_by_user_id'] = null;
            $data['completed_at'] = null;
        }
        $ok = $this->updateRows('hrms_onboarding_tasks', $data, array('id' => $taskId, 'brand_id' => $brandId));
        if (!$ok) {
            throw new \RuntimeException('Unable to update onboarding task.');
        }
        return $this->fetchOne('SELECT * FROM hrms_onboarding_tasks WHERE id = ? AND brand_id = ? LIMIT 1', array($taskId, $brandId));
    }

public function cancelOnboarding($brandId, int $onboardingId, int $actorUserId): array
    {
        $record = $this->requireOnboardingRecord($brandId, $onboardingId);
        $currentStatus = strtolower(trim((string) ($record['onboarding_status'] ?? '')));
        $employeeUserId = (int) ($record['converted_user_id'] ?? ($record['user_id'] ?? 0));

        if ($currentStatus === 'completed' || $employeeUserId > 0) {
            throw new \InvalidArgumentException('Completed onboarding cannot be cancelled after the employee has been created.');
        }
        if ($currentStatus === 'cancelled') {
            return $record;
        }

        $this->beginTransaction();
        try {
            $now = $this->now();
            $ok = $this->updateRows(
                'hrms_onboarding_records',
                array('onboarding_status' => 'cancelled', 'updated_at' => $now),
                array('id' => $onboardingId, 'brand_id' => $brandId)
            );
            if (!$ok) {
                throw new \RuntimeException('Unable to cancel onboarding.');
            }

            if (!empty($record['application_id'])) {
                $applicationId = (int) $record['application_id'];
                $applicationUpdate = array('application_status' => 'offer_accepted', 'updated_at' => $now);
                if ($this->hasColumn('hrms_recruitment_applications', 'stage_changed_at')) {
                    $applicationUpdate['stage_changed_at'] = $now;
                }
                if ($this->hasColumn('hrms_recruitment_applications', 'stage_changed_by_user_id')) {
                    $applicationUpdate['stage_changed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                }
                if (!$this->updateRows(
                    'hrms_recruitment_applications',
                    $applicationUpdate,
                    array('id' => $applicationId, 'brand_id' => $brandId)
                )) {
                    throw new \RuntimeException('Unable to restore the accepted-offer application state.');
                }
                $this->syncCandidateLifecycleForApplication($brandId, $applicationId);
                $this->createTimeline(
                    $brandId,
                    'application',
                    $applicationId,
                    'onboarding_cancelled',
                    'Onboarding cancelled',
                    'Onboarding was cancelled. The accepted offer remains the current recruitment state and can be restarted if required.',
                    $actorUserId
                );
            } elseif (!empty($record['candidate_id'])) {
                $this->syncCandidateLifecycleStatus($brandId, (int) $record['candidate_id']);
            }

            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }

        return $this->getOnboardingRecordById($brandId, $onboardingId);
    }

private function requireOnboardingRecord($brandId, int $onboardingId): array
    {
        $record = $this->getOnboardingRecordById($brandId, $onboardingId);
        if (empty($record)) {
            throw new \InvalidArgumentException('Onboarding record was not found.');
        }
        return $record;
    }

private function dateTimeOrNull($value): ?string
    {
        $value = $this->safeString($value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return null;
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

public function getOnboardingAssetHandovers($brandId, int $onboardingId): array
    {
        $this->requireOnboardingFeatureTables();
        $this->requireOnboardingRecord($brandId, $onboardingId);

        return $this->fetchAll(
            "SELECT ah.*, issuer.display_name AS issued_by_name,
                    ack.title AS acknowledgement_title, ack.status AS acknowledgement_status
             FROM hrms_onboarding_asset_handovers ah
             LEFT JOIN hrms_users issuer ON issuer.id = ah.issued_by_user_id AND issuer.brand_id = ah.brand_id
             LEFT JOIN hrms_onboarding_acknowledgements ack ON ack.id = ah.acknowledgement_id AND ack.brand_id = ah.brand_id
             WHERE ah.brand_id = ? AND ah.onboarding_id = ?
             ORDER BY FIELD(ah.issue_status, 'pending','planned','issued','returned','cancelled'), ah.id DESC",
            array($brandId, $onboardingId)
        );
    }

public function saveOnboardingAssetHandover($brandId, int $actorUserId, array $payload): array
    {
        $this->requireOnboardingFeatureTables();
        $onboardingId = (int) ($payload['onboarding_id'] ?? $payload['id'] ?? 0);
        $record = $this->requireOnboardingRecord($brandId, $onboardingId);

        $assetName = $this->valueOrFallback($payload['asset_name'] ?? '', '');
        if ($assetName === '') {
            throw new \InvalidArgumentException('Asset / access name is required.');
        }

        $assetType = $this->pickValue(
            $payload['asset_type'] ?? 'equipment',
            array('equipment','it_access','id_card','access_card','sim_phone','uniform','workspace','toolkit','software','other'),
            'equipment'
        );
        $condition = $this->pickValue(
            $payload['condition_status'] ?? 'good',
            array('new','good','used','damaged','not_applicable'),
            'good'
        );
        $requestedIssueStatus = strtolower(trim((string) ($payload['issue_status'] ?? 'pending')));
        if (!in_array($requestedIssueStatus, array('planned','requested','pending','prepared'), true)) {
            throw new \InvalidArgumentException('Create or edit the handover in a planning state, then complete it through the audited status action.');
        }
        $issueStatus = $requestedIssueStatus;

        $handoverId = (int) ($payload['handover_id'] ?? $payload['asset_handover_id'] ?? 0);
        $now = $this->now();
        $data = array(
            'brand_id' => $brandId,
            'onboarding_id' => $onboardingId,
            'candidate_id' => !empty($record['candidate_id']) ? (int) $record['candidate_id'] : null,
            'employee_user_id' => !empty($record['converted_user_id']) ? (int) $record['converted_user_id'] : (!empty($record['user_id']) ? (int) $record['user_id'] : null),
            'asset_type' => $assetType,
            'asset_name' => $assetName,
            'asset_code' => $this->nullIfEmpty($payload['asset_code'] ?? ''),
            'serial_number' => $this->nullIfEmpty($payload['serial_number'] ?? ''),
            'quantity' => max(1, (int) ($payload['quantity'] ?? 1)),
            'condition_status' => $condition,
            'issue_status' => $issueStatus,
            'issued_by_user_id' => $issueStatus === 'issued' ? ($actorUserId > 0 ? $actorUserId : null) : $this->positiveIntOrNull($payload['issued_by_user_id'] ?? null),
            'issued_at' => $issueStatus === 'issued' ? ($this->dateTimeOrNull($payload['issued_at'] ?? null) ?: $now) : $this->dateTimeOrNull($payload['issued_at'] ?? null),
            'return_required' => !empty($payload['return_required']) ? 1 : 0,
            'acknowledgement_id' => $this->positiveIntOrNull($payload['acknowledgement_id'] ?? null),
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'updated_at' => $now,
        );
        if ($this->hasColumn('hrms_onboarding_asset_handovers', 'is_required')) {
            $completionEvidence = trim((string) ($payload['completion_evidence'] ?? ''));
            if (in_array($issueStatus, array('issued','activated','handed_over','not_applicable','returned'), true) && $completionEvidence === '') {
                throw new \InvalidArgumentException('Completion evidence or a controlled reference note is required for a resolved handover.');
            }
            $data['is_required'] = array_key_exists('is_required', $payload) ? (!empty($payload['is_required']) ? 1 : 0) : 1;
            $data['blocks_conversion'] = !empty($payload['blocks_conversion']) ? 1 : 0;
            $data['may_defer'] = array_key_exists('may_defer', $payload) ? (!empty($payload['may_defer']) ? 1 : 0) : 1;
            $data['responsible_user_id'] = $this->positiveIntOrNull($payload['responsible_user_id'] ?? null);
            if ($data['responsible_user_id'] === null && in_array($issueStatus, array('issued','activated','handed_over','not_applicable','returned'), true)) {
                $data['responsible_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            }
            $data['completion_evidence'] = $this->nullIfEmpty($completionEvidence);
        }

        if ($handoverId > 0) {
            $existing = $this->fetchOne('SELECT id FROM hrms_onboarding_asset_handovers WHERE id = ? AND brand_id = ? AND onboarding_id = ? LIMIT 1', array($handoverId, $brandId, $onboardingId));
            if (empty($existing)) {
                throw new \InvalidArgumentException('Asset handover record was not found.');
            }
            $ok = $this->updateRows('hrms_onboarding_asset_handovers', $data, array('id' => $handoverId, 'brand_id' => $brandId));
            if (!$ok) {
                throw new \RuntimeException('Unable to update asset handover.');
            }
        } else {
            $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['created_at'] = $now;
            $handoverId = $this->insertRow('hrms_onboarding_asset_handovers', $data);
            if ($handoverId <= 0) {
                throw new \RuntimeException('Unable to create asset handover.');
            }
        }

        $this->syncOnboardingAssetTask($brandId, $onboardingId, $actorUserId);
        return $this->getOnboardingAssetHandoverById($brandId, $handoverId);
    }

public function updateOnboardingAssetHandoverStatus($brandId, int $actorUserId, array $payload): array
    {
        $this->requireOnboardingFeatureTables();
        $handoverId = (int) ($payload['handover_id'] ?? $payload['id'] ?? 0);
        if ($handoverId <= 0) {
            throw new \InvalidArgumentException('Asset handover ID is required.');
        }
        $row = $this->fetchOne('SELECT * FROM hrms_onboarding_asset_handovers WHERE id = ? AND brand_id = ? LIMIT 1', array($handoverId, $brandId));
        if (empty($row)) {
            throw new \InvalidArgumentException('Asset handover record was not found.');
        }
        $status = $this->pickValue($payload['issue_status'] ?? 'issued', array('planned','requested','pending','prepared','issued','activated','handed_over','rejected','returned','not_applicable','cancelled'), 'issued');
        $currentStatus = (string) ($row['issue_status'] ?? '');
        if (in_array($currentStatus, array('issued','activated','handed_over','returned','not_applicable'), true)) {
            if ($status === $currentStatus) {
                return $this->getOnboardingAssetHandoverById($brandId, $handoverId);
            }
            throw new \InvalidArgumentException('Completed handover status is immutable. Preserve its audit evidence.');
        }
        $defer = !empty($payload['defer']);
        $evidence = trim((string) ($payload['completion_evidence'] ?? $payload['evidence'] ?? ''));
        if ($this->hasColumn('hrms_onboarding_asset_handovers', 'blocks_conversion')
            && !$defer && in_array($status, array('issued','activated','handed_over','not_applicable','returned'), true) && $evidence === '') {
            throw new \InvalidArgumentException('Completion evidence or a controlled reference note is required.');
        }
        $data = array(
            'issue_status' => $status,
            'notes' => array_key_exists('notes', $payload) ? $this->nullIfEmpty($payload['notes']) : ($row['notes'] ?? null),
            'updated_at' => $this->now(),
        );
        if ($status === 'issued') {
            $data['issued_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['issued_at'] = $this->now();
        }
        if ($this->hasColumn('hrms_onboarding_asset_handovers', 'completion_evidence')) {
            if ($evidence !== '') {
                $data['completion_evidence'] = $evidence;
            }
            if (in_array($status, array('issued','activated','handed_over','not_applicable','returned'), true)) {
                $data['responsible_user_id'] = $actorUserId > 0 ? $actorUserId : ($row['responsible_user_id'] ?? null);
            }
            if ($defer) {
                $reason = trim((string) ($payload['defer_reason'] ?? $payload['reason'] ?? ''));
                if (empty($row['may_defer'])) {
                    throw new \InvalidArgumentException('This handover is not configured for deferral.');
                }
                if ($reason === '') {
                    throw new \InvalidArgumentException('A deferral reason is required.');
                }
                $data['deferred_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $data['deferred_at'] = $this->now();
                $data['defer_reason'] = $reason;
            }
        }
        $this->updateRows('hrms_onboarding_asset_handovers', $data, array('id' => $handoverId, 'brand_id' => $brandId));
        $this->syncOnboardingAssetTask($brandId, (int) $row['onboarding_id'], $actorUserId);
        return $this->getOnboardingAssetHandoverById($brandId, $handoverId);
    }

public function deleteOnboardingAssetHandover($brandId, int $handoverId): bool
    {
        $this->requireOnboardingFeatureTables();
        if (!$this->hasColumn('hrms_onboarding_asset_handovers', 'is_required')
            || !$this->hasColumn('hrms_onboarding_asset_handovers', 'blocks_conversion')) {
            throw new \InvalidArgumentException('The reviewed onboarding governance migration is required before handover deletion.');
        }
        if ($handoverId <= 0) {
            throw new \InvalidArgumentException('Asset handover ID is required.');
        }
        $row = $this->fetchOne('SELECT * FROM hrms_onboarding_asset_handovers WHERE id = ? AND brand_id = ? LIMIT 1', array($handoverId, $brandId));
        if (empty($row)) {
            throw new \InvalidArgumentException('Asset handover record was not found.');
        }
        if (!empty($row['is_required']) || !empty($row['blocks_conversion'])) {
            throw new \InvalidArgumentException('Required or conversion-blocking handovers cannot be deleted. Complete them or use an explicitly permitted audited deferral.');
        }
        if (!in_array((string) ($row['issue_status'] ?? ''), array('planned','requested','pending','prepared'), true)
            || !empty($row['deferred_at'])) {
            throw new \InvalidArgumentException('Only uncompleted planning records can be deleted. Preserve material handover audit history.');
        }
        $this->executeStatement('DELETE FROM hrms_onboarding_asset_handovers WHERE id = ? AND brand_id = ?', array($handoverId, $brandId));
        return true;
    }

public function getOnboardingAcknowledgementBundle($brandId, int $onboardingId): array
    {
        $this->requireOnboardingFeatureTables();
        $this->requireOnboardingRecord($brandId, $onboardingId);
        return array(
            'templates' => $this->getOnboardingAcknowledgementTemplates($brandId),
            'rows' => $this->getOnboardingAcknowledgements($brandId, $onboardingId),
        );
    }

public function getOnboardingAcknowledgementTemplates($brandId): array
    {
        $this->requireOnboardingFeatureTables();
        $defaultOrder = $this->hasColumn('hrms_onboarding_ack_templates', 'is_default') ? 'is_default DESC,' : '';
        $rows = $this->fetchAll(
            "SELECT * FROM hrms_onboarding_ack_templates
             WHERE (brand_id = ? OR brand_id = 0) AND status = 'active'
             ORDER BY brand_id DESC, {$defaultOrder} sort_order ASC, id ASC",
            array($brandId)
        );
        foreach ($rows as &$row) {
            $row['is_required'] = array_key_exists('is_required', $row) ? (int) $row['is_required'] : 1;
            $row['blocks_conversion'] = array_key_exists('blocks_conversion', $row) ? (int) $row['blocks_conversion'] : 1;
            $row['signature_mode'] = $this->pickValue(
                $row['signature_mode'] ?? 'witnessed_acceptance',
                $this->acknowledgementSignatureModes(),
                'witnessed_acceptance'
            );
            $row['applicable_employment_types'] = $this->decodeJsonList($row['applicable_employment_types_json'] ?? null);
            $row['applicable_branch_ids'] = array_map(array(\App\Services\HRMS\Authorization\FactorBranchId::class, 'normalize'), $this->decodeJsonList($row['applicable_branch_ids_json'] ?? null));
        }
        unset($row);
        return $rows;
    }

public function getOnboardingAcknowledgements($brandId, int $onboardingId): array
    {
        $this->requireOnboardingFeatureTables();
        $templateSignatureSelect = $this->hasColumn('hrms_onboarding_ack_templates', 'signature_mode')
            ? 'tpl.signature_mode'
            : "'witnessed_acceptance'";
        $rows = $this->fetchAll(
            "SELECT ack.*, tpl.template_name, tpl.template_key, {$templateSignatureSelect} AS template_signature_mode, creator.display_name AS created_by_name
             FROM hrms_onboarding_acknowledgements ack
             LEFT JOIN hrms_onboarding_ack_templates tpl ON tpl.id = ack.template_id
             LEFT JOIN hrms_users creator ON creator.id = ack.created_by_user_id AND creator.brand_id = ack.brand_id
             WHERE ack.brand_id = ? AND ack.onboarding_id = ?
             ORDER BY FIELD(ack.status, 'draft','generated','sent','accepted','signed_uploaded','waived','not_applicable','cancelled'), ack.id DESC",
            array($brandId, $onboardingId)
        );
        $renderer = new \App\Services\HRMS\Recruitment\OnboardingAcknowledgementTemplateRenderer();
        foreach ($rows as &$row) {
            try {
                $row['body_html'] = $renderer->sanitize((string) ($row['body_html'] ?? ''));
            } catch (\Throwable $e) {
                log_message('error', 'Unsafe onboarding acknowledgement preview blocked for #' . (int) ($row['id'] ?? 0));
                $row['body_html'] = '<p>Preview unavailable because this historical acknowledgement content requires review.</p>';
            }
        }
        unset($row);
        return $rows;
    }

public function saveOnboardingAcknowledgement($brandId, int $actorUserId, array $payload): array
    {
        $this->requireOnboardingFeatureTables();
        $onboardingId = (int) ($payload['onboarding_id'] ?? $payload['id'] ?? 0);
        $record = $this->requireOnboardingRecord($brandId, $onboardingId);
        $ackId = (int) ($payload['acknowledgement_id'] ?? $payload['ack_id'] ?? 0);
        $templateId = (int) ($payload['template_id'] ?? 0);
        $template = array();
        if ($templateId > 0) {
            $template = $this->fetchOne('SELECT * FROM hrms_onboarding_ack_templates WHERE id = ? AND (brand_id = ? OR brand_id = 0) LIMIT 1', array($templateId, $brandId));
        }
        $ackType = $this->nullIfEmpty($payload['ack_type'] ?? ($template['template_type'] ?? 'general'));
        $title = $this->valueOrFallback($payload['title'] ?? '', (string) ($template['template_name'] ?? 'Onboarding Acknowledgement'));
        $body = $this->nullIfEmpty($payload['body_html'] ?? '');
        if ($body === null && !empty($template)) {
            $body = $this->renderOnboardingAcknowledgementBody($template, $record, $brandId, $onboardingId);
        }
        if ($body === null) {
            $body = '<p>This acknowledgement confirms receipt and acceptance of onboarding items and instructions.</p>';
        }
        $body = (new \App\Services\HRMS\Recruitment\OnboardingAcknowledgementTemplateRenderer())->sanitize($body);

        $existingForUpdate = array();
        if ($ackId > 0) {
            $existingForUpdate = $this->fetchOne(
                'SELECT * FROM hrms_onboarding_acknowledgements WHERE id = ? AND brand_id = ? AND onboarding_id = ? LIMIT 1',
                array($ackId, $brandId, $onboardingId)
            );
            if (empty($existingForUpdate)) {
                throw new \InvalidArgumentException('Acknowledgement was not found.');
            }
            if (in_array((string) ($existingForUpdate['status'] ?? ''), array('accepted','signed_uploaded','waived','not_applicable'), true)) {
                throw new \InvalidArgumentException('Resolved acknowledgement content is immutable. Create a new governed version instead.');
            }
        }

        if ($ackId <= 0 && $templateId > 0) {
            $duplicate = $this->fetchOne(
                'SELECT * FROM hrms_onboarding_acknowledgements WHERE brand_id = ? AND onboarding_id = ? AND template_id = ? LIMIT 1',
                array($brandId, $onboardingId, $templateId)
            );
            if (!empty($duplicate)) {
                throw new \InvalidArgumentException('This acknowledgement template is already initialized for the onboarding case.');
            }
        }

        $now = $this->now();
        $data = array(
            'brand_id' => $brandId,
            'onboarding_id' => $onboardingId,
            'candidate_id' => !empty($record['candidate_id']) ? (int) $record['candidate_id'] : null,
            'employee_user_id' => !empty($record['converted_user_id']) ? (int) $record['converted_user_id'] : (!empty($record['user_id']) ? (int) $record['user_id'] : null),
            'template_id' => $templateId > 0 ? $templateId : null,
            'ack_type' => $ackType,
            'title' => $title,
            'body_html' => $body,
            'status' => $this->pickValue($payload['status'] ?? 'generated', array('draft','generated'), 'generated'),
            'updated_at' => $now,
        );
        $signatureMode = $this->pickValue(
            $payload['signature_mode'] ?? ($template['signature_mode'] ?? 'witnessed_acceptance'),
            $this->acknowledgementSignatureModes(),
            'witnessed_acceptance'
        );
        if ($this->hasColumn('hrms_onboarding_acknowledgements', 'snapshot_hash')) {
            $mergeValues = array();
            $templateVersion = max(1, (int) ($template['version_no'] ?? ($existingForUpdate['template_version_no'] ?? 1)));
            $data['template_version_no'] = $templateVersion;
            $data['merge_values_json'] = json_encode($mergeValues);
            $data['snapshot_schema_version'] = 2;
            $data['snapshot_hash'] = (new \App\Services\HRMS\Recruitment\OnboardingAcknowledgementEvidence())->snapshotHash(
                $body,
                $templateVersion,
                $mergeValues,
                (int) ($record['candidate_id'] ?? 0),
                $onboardingId
            );
            $templateRequired = array_key_exists('is_required', $template) ? !empty($template['is_required']) : true;
            $templateBlocks = array_key_exists('blocks_conversion', $template) ? !empty($template['blocks_conversion']) : true;
            $data['is_required'] = array_key_exists('is_required', $payload) ? (!empty($payload['is_required']) ? 1 : 0) : ($templateRequired ? 1 : 0);
            $data['blocks_conversion'] = array_key_exists('blocks_conversion', $payload) ? (!empty($payload['blocks_conversion']) ? 1 : 0) : ($templateBlocks ? 1 : 0);
            if ($signatureMode === 'none') {
                $data['is_required'] = 0;
                $data['blocks_conversion'] = 0;
            }
        }
        if ($this->hasColumn('hrms_onboarding_acknowledgements', 'signature_mode')) {
            $data['signature_mode'] = $signatureMode;
        }

        if ($ackId > 0) {
            $this->updateRows('hrms_onboarding_acknowledgements', $data, array('id' => $ackId, 'brand_id' => $brandId));
        } else {
            $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['created_at'] = $now;
            $ackId = $this->insertRow('hrms_onboarding_acknowledgements', $data);
            if ($ackId <= 0) {
                throw new \RuntimeException('Unable to create acknowledgement.');
            }
        }

        $this->syncOnboardingAcknowledgementTask($brandId, $onboardingId, $actorUserId);
        return $this->getOnboardingAcknowledgementById($brandId, $ackId);
    }

public function updateOnboardingAcknowledgementStatus($brandId, int $actorUserId, array $payload): array
    {
        $this->requireOnboardingFeatureTables();
        $ackId = (int) ($payload['acknowledgement_id'] ?? $payload['ack_id'] ?? $payload['id'] ?? 0);
        if ($ackId <= 0) {
            throw new \InvalidArgumentException('Acknowledgement ID is required.');
        }
        $row = $this->fetchOne('SELECT * FROM hrms_onboarding_acknowledgements WHERE id = ? AND brand_id = ? LIMIT 1', array($ackId, $brandId));
        if (empty($row)) {
            throw new \InvalidArgumentException('Acknowledgement was not found.');
        }
        $status = $this->pickValue($payload['status'] ?? '', array('draft','generated','sent','accepted','rejected','waived','not_applicable','cancelled'), '');
        if ($status === '') {
            throw new \InvalidArgumentException('Select a valid acknowledgement status.');
        }
        $currentStatus = (string) ($row['status'] ?? '');
        if (in_array($currentStatus, array('accepted','signed_uploaded','waived','not_applicable'), true)) {
            if ($status === $currentStatus) {
                return $this->getOnboardingAcknowledgementById($brandId, $ackId);
            }
            throw new \InvalidArgumentException('Resolved acknowledgement status is immutable. Preserve its audit history.');
        }
        $signatureMode = $this->pickValue(
            $row['signature_mode'] ?? 'witnessed_acceptance',
            $this->acknowledgementSignatureModes(),
            'witnessed_acceptance'
        );
        $acceptedBy = $this->nullIfEmpty($payload['accepted_by_name'] ?? ($row['accepted_by_name'] ?? ''));
        if ($status === 'accepted') {
            if (!in_array($signatureMode, array('witnessed_acceptance','witnessed_or_upload'), true)) {
                throw new \InvalidArgumentException('This acknowledgement requires a signed-file upload rather than witnessed acceptance.');
            }
            if ($acceptedBy === null) {
                throw new \InvalidArgumentException('Record the candidate or authorized signatory name for acknowledgement acceptance.');
            }
        }
        $waiverReason = trim((string) ($payload['waiver_reason'] ?? $payload['reason'] ?? ''));
        if (in_array($status, array('waived','not_applicable'), true) && $waiverReason === '') {
            throw new \InvalidArgumentException('An audited reason is required to waive or mark a required acknowledgement not applicable.');
        }
        $data = array(
            'status' => $status,
            'accepted_by_name' => $acceptedBy,
            'updated_at' => $this->now(),
        );
        if ($status === 'sent' && empty($row['sent_at'])) {
            $data['sent_at'] = $this->now();
        }
        if ($status === 'accepted') {
            $acceptedAt = $this->now();
            $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500) ?: null;
            $acceptedIp = $_SERVER['REMOTE_ADDR'] ?? null;
            $data['accepted_at'] = $acceptedAt;
            $data['accepted_ip'] = $acceptedIp;
            if ($this->hasColumn('hrms_onboarding_acknowledgements', 'signature_method')) {
                $data['signature_method'] = 'witnessed_acceptance';
            }
            if ($this->hasColumn('hrms_onboarding_acknowledgements', 'accepted_recorded_by_user_id')) {
                $data['accepted_recorded_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            }
            if ($this->hasColumn('hrms_onboarding_acknowledgements', 'accepted_user_agent')) {
                $data['accepted_user_agent'] = $userAgent;
            }
            if ($this->hasColumn('hrms_onboarding_acknowledgements', 'evidence_hash')) {
                $data['evidence_hash'] = (new \App\Services\HRMS\Recruitment\OnboardingAcknowledgementEvidence())->acceptanceHash(
                    (string) ($row['snapshot_hash'] ?? ''),
                    array(
                        'method' => 'witnessed_acceptance',
                        'signer' => $acceptedBy,
                        'accepted_at' => $acceptedAt,
                        'ip' => $acceptedIp,
                        'user_agent' => $userAgent,
                        'recorded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    )
                );
            }
        }
        if ($this->hasColumn('hrms_onboarding_acknowledgements', 'waived_at')) {
            if (in_array($status, array('waived','not_applicable'), true)) {
                $data['waived_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                $data['waived_at'] = $this->now();
                $data['waiver_reason'] = $waiverReason;
            } else {
                $data['waived_by_user_id'] = null;
                $data['waived_at'] = null;
                $data['waiver_reason'] = null;
            }
        }
        $this->updateRows('hrms_onboarding_acknowledgements', $data, array('id' => $ackId, 'brand_id' => $brandId));
        $this->syncOnboardingAcknowledgementTask($brandId, (int) $row['onboarding_id'], $actorUserId);
        return $this->getOnboardingAcknowledgementById($brandId, $ackId);
    }

public function saveSignedOnboardingAcknowledgement($brandId, int $actorUserId, int $onboardingId, int $ackId, array $stored, string $signedByName = ''): array
    {
        $this->requireOnboardingFeatureTables();
        if ($ackId <= 0 || empty($stored['storage_path'])) {
            throw new \InvalidArgumentException('A valid acknowledgement and signed file are required.');
        }
        $row = $this->fetchOne(
            'SELECT * FROM hrms_onboarding_acknowledgements WHERE id = ? AND brand_id = ? LIMIT 1',
            array($ackId, $brandId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('Acknowledgement was not found.');
        }
        if ((int) ($row['onboarding_id'] ?? 0) !== $onboardingId) {
            throw new \InvalidArgumentException('Acknowledgement does not belong to the selected onboarding case.');
        }
        if (in_array((string) ($row['status'] ?? ''), array('accepted','signed_uploaded','waived','not_applicable'), true)) {
            throw new \InvalidArgumentException('Resolved acknowledgement evidence is immutable. Create a new governed version if correction is required.');
        }
        $mode = $this->pickValue(
            $row['signature_mode'] ?? 'witnessed_acceptance',
            $this->acknowledgementSignatureModes(),
            'witnessed_acceptance'
        );
        if (!in_array($mode, array('signed_upload','portal_or_upload','witnessed_or_upload'), true)) {
            throw new \InvalidArgumentException('This acknowledgement template does not allow signed-file upload.');
        }
        foreach (array('signature_mode','signed_file_original_name','signed_file_mime_type','signed_file_size_bytes','signed_file_sha256','signature_method','signed_uploaded_by_user_id','signed_uploaded_at') as $requiredColumn) {
            if (!$this->hasColumn('hrms_onboarding_acknowledgements', $requiredColumn)) {
                throw new \RuntimeException('Run the signed acknowledgement evidence migration before uploading files. Missing column: ' . $requiredColumn . '.');
            }
        }
        $acceptedAt = $this->now();
        $acceptedIp = $_SERVER['REMOTE_ADDR'] ?? null;
        $userAgent = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500) ?: null;
        $data = array(
            'signed_file_path' => (string) $stored['storage_path'],
            'status' => 'signed_uploaded',
            'accepted_at' => $acceptedAt,
            'accepted_by_name' => $signedByName !== '' ? $signedByName : ($row['accepted_by_name'] ?? null),
            'accepted_ip' => $acceptedIp,
            'updated_at' => $this->now(),
        );
        $data['signed_file_original_name'] = $stored['original_name'] ?? null;
        $data['signed_file_mime_type'] = $stored['mime_type'] ?? null;
        $data['signed_file_size_bytes'] = (int) ($stored['size_bytes'] ?? 0);
        $data['signed_file_sha256'] = $stored['sha256'] ?? null;
        $data['signature_method'] = 'signed_upload';
        $data['signed_uploaded_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        $data['signed_uploaded_at'] = $this->now();
        if ($this->hasColumn('hrms_onboarding_acknowledgements', 'accepted_user_agent')) {
            $data['accepted_user_agent'] = $userAgent;
        }
        if ($this->hasColumn('hrms_onboarding_acknowledgements', 'evidence_hash')) {
            $data['evidence_hash'] = (new \App\Services\HRMS\Recruitment\OnboardingAcknowledgementEvidence())->acceptanceHash(
                (string) ($row['snapshot_hash'] ?? ''),
                array(
                    'method' => 'signed_upload',
                    'signer' => (string) ($data['accepted_by_name'] ?? ''),
                    'accepted_at' => $acceptedAt,
                    'ip' => $acceptedIp,
                    'user_agent' => $userAgent,
                    'file_sha256' => (string) ($data['signed_file_sha256'] ?? ''),
                    'uploaded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                )
            );
        }
        $this->updateRows('hrms_onboarding_acknowledgements', $data, array('id' => $ackId, 'brand_id' => $brandId));
        $this->syncOnboardingAcknowledgementTask($brandId, (int) $row['onboarding_id'], $actorUserId);
        $updated = $this->getOnboardingAcknowledgementById($brandId, $ackId);
        $updated['_previous_signed_file_path'] = (string) ($row['signed_file_path'] ?? '');
        return $updated;
    }

    public function getSignedOnboardingAcknowledgementFile($brandId, int $ackId): array
    {
        if ($ackId <= 0) {
            throw new \InvalidArgumentException('Acknowledgement ID is required.');
        }
        foreach (array('signed_file_original_name','signed_file_mime_type','signed_file_size_bytes','signed_file_sha256') as $requiredColumn) {
            if (!$this->hasColumn('hrms_onboarding_acknowledgements', $requiredColumn)) {
                throw new \RuntimeException('Run the signed acknowledgement evidence migration before downloading files.');
            }
        }
        $row = $this->fetchOne(
            'SELECT id,onboarding_id,title,signed_file_path,signed_file_original_name,signed_file_mime_type,signed_file_size_bytes,signed_file_sha256
             FROM hrms_onboarding_acknowledgements
             WHERE id = ? AND brand_id = ? AND status = ? LIMIT 1',
            array($ackId, $brandId, 'signed_uploaded')
        );
        if (empty($row) || trim((string) ($row['signed_file_path'] ?? '')) === '') {
            throw new \InvalidArgumentException('Signed acknowledgement file was not found.');
        }
        return $row;
    }

public function deleteOnboardingAcknowledgement($brandId, int $ackId): bool
    {
        $this->requireOnboardingFeatureTables();
        if (!$this->hasColumn('hrms_onboarding_acknowledgements', 'is_required')
            || !$this->hasColumn('hrms_onboarding_acknowledgements', 'blocks_conversion')) {
            throw new \InvalidArgumentException('The reviewed onboarding governance migration is required before acknowledgement deletion.');
        }
        if ($ackId <= 0) {
            throw new \InvalidArgumentException('Acknowledgement ID is required.');
        }
        $row = $this->fetchOne('SELECT * FROM hrms_onboarding_acknowledgements WHERE id = ? AND brand_id = ? LIMIT 1', array($ackId, $brandId));
        if (empty($row)) {
            throw new \InvalidArgumentException('Acknowledgement was not found.');
        }
        if (!empty($row['is_required']) || !empty($row['blocks_conversion'])) {
            throw new \InvalidArgumentException('Required or conversion-blocking acknowledgements cannot be deleted. Resolve them through acceptance or an explicitly permitted audited waiver.');
        }
        if (!in_array((string) ($row['status'] ?? ''), array('draft','generated'), true)) {
            throw new \InvalidArgumentException('Only unsent draft/generated acknowledgements can be deleted. Preserve material audit history.');
        }
        $this->executeStatement('DELETE FROM hrms_onboarding_acknowledgements WHERE id = ? AND brand_id = ?', array($ackId, $brandId));
        return true;
    }

public function issueCandidateAcknowledgementToken($brandId, int $actorUserId, int $onboardingId, int $ackId): array
    {
        foreach (array('candidate_token_hash','candidate_token_expires_at','candidate_token_used_at','signature_mode') as $column) {
            if (!$this->hasColumn('hrms_onboarding_acknowledgements', $column)) {
                throw new \RuntimeException('Run the candidate acknowledgement evidence migration before creating portal links.');
            }
        }
        $row = $this->fetchOne(
            'SELECT * FROM hrms_onboarding_acknowledgements WHERE id=? AND brand_id=? AND onboarding_id=? LIMIT 1',
            array($ackId, $brandId, $onboardingId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('Acknowledgement was not found.');
        }
        if (in_array((string) ($row['status'] ?? ''), array('accepted','signed_uploaded','waived','not_applicable','cancelled'), true)) {
            throw new \InvalidArgumentException('Resolved or cancelled acknowledgement links cannot be regenerated.');
        }
        $mode = $this->pickValue($row['signature_mode'] ?? '', $this->acknowledgementSignatureModes(), 'witnessed_acceptance');
        if (!in_array($mode, array('candidate_portal','portal_or_upload'), true)) {
            throw new \InvalidArgumentException('This template is not configured for candidate portal acceptance.');
        }
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + (72 * 3600));
        $this->updateRows('hrms_onboarding_acknowledgements', array(
            'candidate_token_hash' => hash('sha256', $token),
            'candidate_token_expires_at' => $expiresAt,
            'candidate_token_used_at' => null,
            'status' => 'sent',
            'sent_at' => $this->now(),
            'updated_at' => $this->now(),
        ), array('id' => $ackId, 'brand_id' => $brandId));
        return array('token' => $token, 'expires_at' => $expiresAt, 'acknowledgement_id' => $ackId);
    }

public function publicCandidateAcknowledgement(string $token): array
    {
        $token = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return array('state' => 'invalid', 'message' => 'This acknowledgement link is unavailable.');
        }
        $row = $this->fetchOne(
            "SELECT a.*,c.display_name candidate_name,c.email candidate_email,b.name AS brand_name
             FROM hrms_onboarding_acknowledgements a
             INNER JOIN hrms_onboarding_records n ON n.id=a.onboarding_id AND n.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands b ON b.brand_id = a.brand_id
             WHERE a.candidate_token_hash=? LIMIT 1",
            array(hash('sha256', $token))
        );
        if (empty($row)) {
            return array('state' => 'invalid', 'message' => 'This acknowledgement link is unavailable.');
        }
        if (!empty($row['candidate_token_used_at']) || in_array((string) ($row['status'] ?? ''), array('accepted','signed_uploaded','waived','not_applicable'), true)) {
            $row['state'] = 'resolved';
            $row['message'] = 'This acknowledgement has already been resolved.';
        } elseif (empty($row['candidate_token_expires_at']) || strtotime((string) $row['candidate_token_expires_at']) < time()) {
            $row['state'] = 'expired';
            $row['message'] = 'This acknowledgement link has expired. Contact the hiring team for a new link.';
        } else {
            $row['state'] = 'active';
            $row['message'] = 'Review the complete acknowledgement before accepting.';
        }
        $row['body_html'] = (new \App\Services\HRMS\Recruitment\OnboardingAcknowledgementTemplateRenderer())->sanitize((string) ($row['body_html'] ?? ''));
        unset($row['candidate_token_hash']);
        return $row;
    }

public function acceptCandidateAcknowledgement(string $token, string $signerName, array $evidence): array
    {
        $row = $this->publicCandidateAcknowledgement($token);
        if ((string) ($row['state'] ?? '') !== 'active') {
            throw new \InvalidArgumentException((string) ($row['message'] ?? 'This acknowledgement link is unavailable.'));
        }
        $mode = $this->pickValue($row['signature_mode'] ?? '', $this->acknowledgementSignatureModes(), 'witnessed_acceptance');
        if (!in_array($mode, array('candidate_portal','portal_or_upload'), true)) {
            throw new \InvalidArgumentException('This acknowledgement does not permit candidate portal acceptance.');
        }
        $signerName = trim($signerName);
        if ($signerName === '') {
            throw new \InvalidArgumentException('Enter the candidate name to confirm acceptance.');
        }
        $acceptedAt = $this->now();
        $ip = substr(trim((string) ($evidence['ip'] ?? '')), 0, 80) ?: null;
        $userAgent = substr(trim((string) ($evidence['user_agent'] ?? '')), 0, 500) ?: null;
        $evidenceHash = (new \App\Services\HRMS\Recruitment\OnboardingAcknowledgementEvidence())->acceptanceHash(
            (string) ($row['snapshot_hash'] ?? ''),
            array(
                'method' => 'candidate_portal',
                'signer' => $signerName,
                'accepted_at' => $acceptedAt,
                'ip' => $ip,
                'user_agent' => $userAgent,
            )
        );
        $updated = $this->executeStatement(
            "UPDATE hrms_onboarding_acknowledgements
             SET status='accepted',accepted_at=?,accepted_by_name=?,accepted_ip=?,accepted_user_agent=?,
                 signature_method='candidate_portal',evidence_hash=?,candidate_token_used_at=?,updated_at=?
             WHERE id=? AND candidate_token_hash=? AND candidate_token_used_at IS NULL
               AND candidate_token_expires_at>=? AND status IN ('generated','sent')",
            array($acceptedAt,$signerName,$ip,$userAgent,$evidenceHash,$acceptedAt,$acceptedAt,(int)$row['id'],hash('sha256',$token),$acceptedAt)
        );
        $accepted = $updated ? $this->fetchOne(
            "SELECT id FROM hrms_onboarding_acknowledgements
             WHERE id=? AND candidate_token_hash=? AND candidate_token_used_at=?
               AND evidence_hash=? AND status='accepted' LIMIT 1",
            array((int) $row['id'], hash('sha256', $token), $acceptedAt, $evidenceHash)
        ) : array();
        if (empty($accepted)) {
            throw new \InvalidArgumentException('This acknowledgement link was already used or expired.');
        }
        $this->syncOnboardingAcknowledgementTask(\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''), (int) $row['onboarding_id'], 0);
        return $this->publicCandidateAcknowledgement($token);
    }

private function getOnboardingAssetHandoverById($brandId, int $handoverId): array
    {
        return $this->fetchOne(
            "SELECT ah.*, issuer.display_name AS issued_by_name,
                    ack.title AS acknowledgement_title, ack.status AS acknowledgement_status
             FROM hrms_onboarding_asset_handovers ah
             LEFT JOIN hrms_users issuer ON issuer.id = ah.issued_by_user_id AND issuer.brand_id = ah.brand_id
             LEFT JOIN hrms_onboarding_acknowledgements ack ON ack.id = ah.acknowledgement_id AND ack.brand_id = ah.brand_id
             WHERE ah.brand_id = ? AND ah.id = ? LIMIT 1",
            array($brandId, $handoverId)
        );
    }

private function getOnboardingAcknowledgementById($brandId, int $ackId): array
    {
        $templateSignatureSelect = $this->hasColumn('hrms_onboarding_ack_templates', 'signature_mode')
            ? 'tpl.signature_mode'
            : "'witnessed_acceptance'";
        return $this->fetchOne(
            "SELECT ack.*, tpl.template_name, tpl.template_key, {$templateSignatureSelect} AS template_signature_mode, creator.display_name AS created_by_name
             FROM hrms_onboarding_acknowledgements ack
             LEFT JOIN hrms_onboarding_ack_templates tpl ON tpl.id = ack.template_id
             LEFT JOIN hrms_users creator ON creator.id = ack.created_by_user_id AND creator.brand_id = ack.brand_id
             WHERE ack.brand_id = ? AND ack.id = ? LIMIT 1",
            array($brandId, $ackId)
        );
    }

private function requireOnboardingFeatureTables(): void
    {
        if (!$this->tableExists('hrms_onboarding_asset_handovers') || !$this->tableExists('hrms_onboarding_ack_templates') || !$this->tableExists('hrms_onboarding_acknowledgements')) {
            throw new \RuntimeException('Onboarding asset handover and acknowledgement tables are not installed. Run recruitment_onboarding_assets_acknowledgements.sql first.');
        }
    }

private function renderOnboardingAcknowledgementBody(array $template, array $record, $brandId, int $onboardingId): string
    {
        $assetLines = array();
        if ($this->tableExists('hrms_onboarding_asset_handovers')) {
            $assets = $this->fetchAll(
                'SELECT asset_name, asset_code, serial_number, quantity, condition_status
                 FROM hrms_onboarding_asset_handovers
                 WHERE brand_id = ? AND onboarding_id = ? ORDER BY id ASC',
                array($brandId, $onboardingId)
            );
            foreach ($assets as $asset) {
                $assetLines[] = '<li>' . htmlspecialchars((string) ($asset['asset_name'] ?? 'Item'), ENT_QUOTES, 'UTF-8') .
                    (!empty($asset['asset_code']) ? ' · Code: ' . htmlspecialchars((string) $asset['asset_code'], ENT_QUOTES, 'UTF-8') : '') .
                    (!empty($asset['serial_number']) ? ' · Serial: ' . htmlspecialchars((string) $asset['serial_number'], ENT_QUOTES, 'UTF-8') : '') .
                    ' · Qty: ' . (int) ($asset['quantity'] ?? 1) .
                    ' · Condition: ' . htmlspecialchars((string) ($asset['condition_status'] ?? 'good'), ENT_QUOTES, 'UTF-8') . '</li>';
            }
        }
        $assetsHtml = !empty($assetLines)
            ? '<ul>' . implode('', $assetLines) . '</ul>'
            : '<p>No asset or access handover items are recorded.</p>';
        return (new \App\Services\HRMS\Recruitment\OnboardingAcknowledgementTemplateRenderer())->render(
            (string) ($template['body_html'] ?? ''),
            array(
                'candidate_name' => $record['candidate_name'] ?? ($record['employee_name'] ?? 'Candidate'),
                'candidate_email' => $record['candidate_email'] ?? '',
                'candidate_mobile' => $record['candidate_mobile'] ?? '',
                'job_title' => $record['job_title'] ?? ($record['position_name'] ?? ''),
                'department_name' => $record['department_name'] ?? '',
                'designation_name' => $record['designation_name'] ?? '',
                'branch_name' => $record['branch_name'] ?? '',
                'joining_date' => $record['joining_date'] ?? ($record['offer_joining_date'] ?? ''),
                'reporting_manager' => $record['reporting_manager_name'] ?? '',
                'employment_type' => $record['employment_type'] ?? '',
                'company_name' => $record['brand_name'] ?? '',
                'asset_items_html' => $assetsHtml,
            )
        );
    }

private function syncOnboardingAssetTask($brandId, int $onboardingId, int $actorUserId): void
    {
        try {
            $task = $this->fetchOne("SELECT * FROM hrms_onboarding_tasks WHERE brand_id = ? AND onboarding_id = ? AND (task_key = 'asset_handover' OR task_type = 'asset') ORDER BY id ASC LIMIT 1", array($brandId, $onboardingId));
            if (empty($task)) {
                return;
            }
            $pending = $this->countSql("SELECT COUNT(*) AS total FROM hrms_onboarding_asset_handovers WHERE brand_id = ? AND onboarding_id = ? AND issue_status NOT IN ('issued','returned','cancelled')", array($brandId, $onboardingId));
            $issued = $this->countSql("SELECT COUNT(*) AS total FROM hrms_onboarding_asset_handovers WHERE brand_id = ? AND onboarding_id = ? AND issue_status = 'issued'", array($brandId, $onboardingId));
            if ($issued > 0 && $pending === 0) {
                $this->updateOnboardingTask($brandId, (int) $task['id'], $actorUserId, array('status' => 'completed', 'notes' => 'Asset/access handover records completed.'));
            } elseif ($issued > 0) {
                $this->updateOnboardingTask($brandId, (int) $task['id'], $actorUserId, array('status' => 'in_progress', 'notes' => 'Some asset/access items issued.'));
            }
        } catch (\Throwable $e) {}
    }

private function syncOnboardingAcknowledgementTask($brandId, int $onboardingId, int $actorUserId): void
    {
        try {
            $task = $this->fetchOne("SELECT * FROM hrms_onboarding_tasks WHERE brand_id = ? AND onboarding_id = ? AND (task_key LIKE '%ack%' OR task_key LIKE '%policy%' OR task_type = 'verification') ORDER BY id ASC LIMIT 1", array($brandId, $onboardingId));
            if (empty($task)) {
                return;
            }
            $accepted = $this->countSql("SELECT COUNT(*) AS total FROM hrms_onboarding_acknowledgements WHERE brand_id = ? AND onboarding_id = ? AND is_required = 1 AND blocks_conversion = 1 AND status IN ('accepted','signed_uploaded','waived','not_applicable')", array($brandId, $onboardingId));
            $active = $this->countSql("SELECT COUNT(*) AS total FROM hrms_onboarding_acknowledgements WHERE brand_id = ? AND onboarding_id = ? AND is_required = 1 AND blocks_conversion = 1 AND status <> 'cancelled'", array($brandId, $onboardingId));
            if ($active > 0 && $accepted >= $active) {
                $this->updateOnboardingTask($brandId, (int) $task['id'], $actorUserId, array('status' => 'completed', 'notes' => 'Onboarding acknowledgements accepted/uploaded.'));
            } elseif ($active > 0) {
                $this->updateOnboardingTask($brandId, (int) $task['id'], $actorUserId, array('status' => 'in_progress', 'notes' => 'Acknowledgement letters generated.'));
            }
        } catch (\Throwable $e) {}
    }

private function acknowledgementSignatureModes(): array
    {
        return array('candidate_portal','witnessed_acceptance','signed_upload','portal_or_upload','witnessed_or_upload','none');
    }

/** @param mixed $value */
private function decodeJsonList($value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? array_values($decoded) : array();
    }

private function pickValue($value, array $allowed, string $fallback): string
    {
        $value = $this->safeString($value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

private function positiveIntOrNull($value): ?int
    {
        $value = (int) $value;
        return $value > 0 ? $value : null;
    }

private function countSql(string $sql, array $params): int
    {
        $row = $this->fetchOne($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

private function hasColumn(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            array($table, $column)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

private function onboardingChecklistModel(): HRMSOnboardingChecklistModel
    {
        return new HRMSOnboardingChecklistModel();
    }
}
