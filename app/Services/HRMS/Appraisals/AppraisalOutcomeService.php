<?php

namespace App\Services\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalOutcomeModel;

/**
 * Appraisal Outcome Actions command service.
 * Business decisions are already approved before this service executes them.
 * PHP 7.4 compatible.
 */
class AppraisalOutcomeService extends AppraisalOutcomeModel
{
    public function syncApprovedOutcomes($brandId, int $viewerUserId, array $payload = array(), array $viewerContext = array(), array $meta = array()): array
    {
        if (!$this->canManageOutcomeActionsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to synchronize approved appraisal outcomes.');
        }
        $assignmentId = (int) ($payload['assignment_id'] ?? 0);
        if ($assignmentId > 0) {
            $sync = $this->syncOutcomePackageFromApprovedRecommendations($brandId, $assignmentId, $viewerUserId, $meta);
            return array('sync' => $sync, 'page' => $this->getOutcomeActionsPageData($brandId, $viewerUserId, array('assignment_id' => $assignmentId), $viewerContext));
        }
        $rows = $this->fetchAll(
            "SELECT DISTINCT a.id AS assignment_id
             FROM {$this->tables['assignments']} a
             INNER JOIN {$this->tables['recommendations']} r ON r.brand_id = a.brand_id AND r.assignment_id = a.id AND r.status = 'active' AND r.recommendation_status = 'approved'
             WHERE a.brand_id = ? AND a.status IN ('finalized','published')
             ORDER BY a.id DESC LIMIT 500",
            array($brandId)
        );
        $summary = array('scanned' => count($rows), 'synced' => 0, 'warnings' => array());
        foreach ($rows as $row) {
            $result = $this->syncOutcomePackageFromApprovedRecommendations($brandId, (int) $row['assignment_id'], $viewerUserId, $meta);
            if (!empty($result['synced'])) { $summary['synced']++; }
            elseif (!empty($result['warning'])) { $summary['warnings'][] = $result['warning']; }
        }
        return array('sync' => $summary, 'page' => $this->getOutcomeActionsPageData($brandId, $viewerUserId, array(), $viewerContext));
    }

    public function saveOutcomePreparation($brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->saveOutcomePreparation($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        if (!$this->canPrepareOutcomeActionsFromContext($viewerContext)) {
            throw new \RuntimeException('You do not have permission to prepare appraisal outcomes.');
        }
        $itemId = (int) ($payload['item_id'] ?? 0);
        $item = $this->outcomeItemForUpdate($brandId, $itemId);
        if (empty($item)) { throw new \RuntimeException('Outcome item was not found.'); }
        if ((string) $item['decision_status'] !== 'approved') { throw new \RuntimeException('Only management-approved outcomes can be prepared.'); }
        if ((string) $item['execution_status'] === 'applied') { throw new \RuntimeException('This outcome is already applied.'); }

        $type = (string) $item['action_type'];
        $approved = $this->decodeJsonArray($item['approved_payload_json'] ?? null);
        $execution = $this->decodeJsonArray($item['execution_payload_json'] ?? null);
        $effectiveDate = trim((string) ($payload['effective_date'] ?? ($item['effective_date'] ?? '')));
        if ($effectiveDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) {
            throw new \RuntimeException('Select a valid effective date.');
        }
        $note = $this->cleanString($payload['execution_note'] ?? ($payload['note'] ?? ''), 1500);
        $overrideReason = $this->cleanString($payload['override_reason'] ?? '', 1500);
        $overrideRequired = false;

        if ($type === 'salary_increment') {
            $current = $this->currentSalarySnapshot($brandId, (int) $item['employee_user_id'], $effectiveDate);
            if (empty($current['id'])) {
                // A future date may not yet have a row; use current salary as preparation baseline.
                $current = $this->currentSalarySnapshot($brandId, (int) $item['employee_user_id']);
            }
            if (empty($current['id']) || (float) ($current['monthly_gross'] ?? 0) <= 0) {
                throw new \RuntimeException('No active salary structure exists for this employee. Configure Payroll salary before preparing the increment.');
            }
            $finalGross = round((float) ($payload['final_monthly_gross'] ?? 0), 2);
            if ($finalGross <= 0) { throw new \RuntimeException('Enter the final new monthly gross salary.'); }
            $oldGross = (float) $current['monthly_gross'];
            if ($finalGross <= $oldGross) { throw new \RuntimeException('The new monthly gross must be greater than the current monthly gross for an increment.'); }
            $actualPct = round((($finalGross - $oldGross) / $oldGross) * 100, 2);
            $approvedPct = (float) ($approved['salary_increment_percent'] ?? 0);
            if ($approvedPct > 0 && abs($actualPct - $approvedPct) > 0.5) { $overrideRequired = true; }
            if ($overrideRequired && (!$this->canOverrideOutcomeDecisionFromContext($viewerContext) || $overrideReason === '')) {
                throw new \RuntimeException('The prepared salary differs materially from the management-approved increment. An authorized override with reason is required.');
            }
            $execution = array_merge($execution, array(
                'final_monthly_gross' => $finalGross,
                'current_monthly_gross' => $oldGross,
                'actual_increment_percent' => $actualPct,
                'approved_increment_percent' => $approvedPct,
                'execution_note' => $note,
            ));
        } elseif ($type === 'promotion') {
            $designationId = (int) ($payload['new_designation_id'] ?? 0);
            if ($designationId <= 0) { throw new \RuntimeException('Select the final designation.'); }
            $designation = $this->fetchOne("SELECT id, department_id, designation_name, level_name, pay_grade FROM {$this->tables['designations']} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1", array($brandId, $designationId));
            if (empty($designation['id'])) { throw new \RuntimeException('Selected designation is not available.'); }
            $approvedDesignationId = (int) ($approved['new_designation_id'] ?? ($approved['proposed_designation_id'] ?? 0));
            if ($approvedDesignationId > 0 && $designationId !== $approvedDesignationId) { $overrideRequired = true; }
            if ($overrideRequired && (!$this->canOverrideOutcomeDecisionFromContext($viewerContext) || $overrideReason === '')) {
                throw new \RuntimeException('The selected designation differs from the management-approved promotion. An authorized override with reason is required.');
            }
            $reportsToUserId = (int) ($payload['reports_to_user_id'] ?? 0);
            if ($reportsToUserId > 0) {
                if ($reportsToUserId === (int) $item['employee_user_id']) { throw new \RuntimeException('An employee cannot report to themselves.'); }
                $manager = $this->fetchOne("SELECT id FROM {$this->tables['users']} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1", array($brandId, $reportsToUserId));
                if (empty($manager['id'])) { throw new \RuntimeException('Selected reporting manager is not active or available.'); }
            }
            $execution = array_merge($execution, array(
                'new_designation_id' => $designationId,
                'new_designation_name' => (string) ($designation['designation_name'] ?? ''),
                'department_id' => (int) ($payload['department_id'] ?? ($designation['department_id'] ?? 0)),
                'reports_to_user_id' => $reportsToUserId,
                'job_level' => (string) ($designation['level_name'] ?? ''),
                'pay_grade' => (string) ($designation['pay_grade'] ?? ''),
                'execution_note' => $note,
            ));
        } else {
            // Dedicated system handlers can be added later. For now HR prepares an auditable completion note.
            if ($note === '') { throw new \RuntimeException('Add an HR execution note describing how this approved outcome will be handled.'); }
            $execution = array_merge($execution, array('execution_note' => $note));
        }

        $today = date('Y-m-d');
        $nextStatus = $effectiveDate > $today ? 'scheduled' : 'ready';
        $now = date('Y-m-d H:i:s');
        $this->dbUpdateRow($this->tables['outcome_items'], array(
            'execution_status' => $nextStatus,
            'effective_date' => $effectiveDate,
            'execution_payload_json' => $this->encodeJson($execution),
            'override_required' => $overrideRequired ? 1 : 0,
            'override_reason' => $overrideReason !== '' ? $overrideReason : null,
            'prepared_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'prepared_at' => $now,
            'failure_code' => null,
            'failure_message' => null,
            'updated_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $itemId));
        $this->dbUpdateRow($this->tables['outcome_packages'], array('owner_user_id' => $viewerUserId > 0 ? $viewerUserId : null, 'prepared_at' => $now, 'updated_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null, 'updated_at' => $now), array('brand_id' => $brandId, 'id' => (int) $item['package_id']));
        $packageStatus = $this->refreshOutcomePackageStatus($brandId, (int) $item['package_id']);
        $this->recordOutcomeEvent($brandId, (int) $item['package_id'], $itemId, $viewerUserId, 'outcome.prepared', $type === 'salary_increment' ? 'Salary change prepared' : ($type === 'promotion' ? 'Promotion prepared' : 'Outcome execution prepared'), array('effective_date' => $effectiveDate, 'execution_status' => $nextStatus, 'override_required' => $overrideRequired));
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_outcome.prepared', $item, array('item_id' => $itemId, 'execution_status' => $nextStatus, 'effective_date' => $effectiveDate, 'package_status' => $packageStatus), $meta);
        return $this->getOutcomePackageDetail($brandId, (int) $item['package_id'], $viewerContext) ?: array();
    }

    public function applyOutcomeItem($brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->applyOutcomeItem($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        $itemId = (int) ($payload['item_id'] ?? 0);
        $item = $this->outcomeItemForUpdate($brandId, $itemId);
        if (empty($item)) { throw new \RuntimeException('Outcome item was not found.'); }
        if ((string) $item['decision_status'] !== 'approved') { throw new \RuntimeException('This outcome was not approved by management.'); }
        if ((string) $item['execution_status'] === 'applied') { throw new \RuntimeException('This outcome has already been applied.'); }
        $effectiveDate = (string) ($item['effective_date'] ?? '');
        if ($effectiveDate === '' || $effectiveDate > date('Y-m-d')) { throw new \RuntimeException('This outcome is scheduled for a future effective date and cannot be applied yet.'); }
        $type = (string) $item['action_type'];
        if ($type === 'salary_increment') {
            if (!$this->canApplySalaryOutcomeFromContext($viewerContext)) { throw new \RuntimeException('You do not have permission to apply salary changes.'); }
            $result = $this->applySalaryIncrement($brandId, $viewerUserId, $item);
        } elseif ($type === 'promotion') {
            if (!$this->canApplyJobOutcomeFromContext($viewerContext)) { throw new \RuntimeException('You do not have permission to apply job changes.'); }
            $result = $this->applyPromotion($brandId, $viewerUserId, $item);
        } else {
            throw new \RuntimeException('This outcome does not have a direct system apply handler. Use Record Completed after the approved action is implemented in its owning HR process.');
        }
        $now = date('Y-m-d H:i:s');
        $this->dbUpdateRow($this->tables['outcome_items'], array(
            'execution_status' => 'applied',
            'before_snapshot_json' => $this->encodeJson($result['before'] ?? array()),
            'after_snapshot_json' => $this->encodeJson($result['after'] ?? array()),
            'applied_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'applied_at' => $now,
            'failure_code' => null,
            'failure_message' => null,
            'updated_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null,
            'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $itemId));
        $status = $this->refreshOutcomePackageStatus($brandId, (int) $item['package_id']);
        $this->recordOutcomeEvent($brandId, (int) $item['package_id'], $itemId, $viewerUserId, 'outcome.applied', $type === 'salary_increment' ? 'Salary change applied' : 'Promotion applied', $result);
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_outcome.applied', $item, array_merge($result, array('package_status' => $status)), $meta);
        return $this->getOutcomePackageDetail($brandId, (int) $item['package_id'], $viewerContext) ?: array();
    }

    public function recordOutcomeItemCompleted($brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        if (empty($meta['_appraisal_tx'])) {
            $meta['_appraisal_tx'] = 1;
            return $this->runInAppraisalTransaction(function () use ($brandId, $viewerUserId, $payload, $viewerContext, $meta) {
                return $this->recordOutcomeItemCompleted($brandId, $viewerUserId, $payload, $viewerContext, $meta);
            });
        }
        if (!$this->canPrepareOutcomeActionsFromContext($viewerContext)) { throw new \RuntimeException('You do not have permission to record appraisal outcome completion.'); }
        $itemId = (int) ($payload['item_id'] ?? 0);
        $item = $this->outcomeItemForUpdate($brandId, $itemId);
        if (empty($item)) { throw new \RuntimeException('Outcome item was not found.'); }
        if (in_array((string) $item['action_type'], array('salary_increment','promotion'), true)) { throw new \RuntimeException('Salary and promotion outcomes must use their direct system Apply action.'); }
        if ((string) $item['execution_status'] === 'applied') { throw new \RuntimeException('This outcome is already recorded as completed.'); }
        $note = $this->cleanString($payload['completion_note'] ?? ($payload['note'] ?? ($payload['execution_note'] ?? '')), 1500);
        if ($note === '') { throw new \RuntimeException('Completion note is required.'); }
        $effectiveDate = trim((string) ($payload['effective_date'] ?? ($item['effective_date'] ?? date('Y-m-d'))));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $effectiveDate)) { throw new \RuntimeException('Select a valid effective date.'); }
        if ($effectiveDate > date('Y-m-d')) { throw new \RuntimeException('A future-dated outcome cannot be recorded as completed yet.'); }
        $execution = $this->decodeJsonArray($item['execution_payload_json'] ?? null);
        $execution['execution_note'] = $note;
        $now = date('Y-m-d H:i:s');
        $this->dbUpdateRow($this->tables['outcome_items'], array(
            'execution_status' => 'applied', 'effective_date' => $effectiveDate,
            'execution_payload_json' => $this->encodeJson($execution),
            'applied_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null, 'applied_at' => $now,
            'updated_by_user_id' => $viewerUserId > 0 ? $viewerUserId : null, 'updated_at' => $now,
        ), array('brand_id' => $brandId, 'id' => $itemId));
        $this->refreshOutcomePackageStatus($brandId, (int) $item['package_id']);
        $this->recordOutcomeEvent($brandId, (int) $item['package_id'], $itemId, $viewerUserId, 'outcome.recorded_completed', 'Outcome completion recorded', array('effective_date' => $effectiveDate, 'note' => $note));
        $this->writeAppraisalAudit($brandId, $viewerUserId, 'appraisal_outcome.recorded_completed', $item, array('note' => $note, 'effective_date' => $effectiveDate), $meta);
        return $this->getOutcomePackageDetail($brandId, (int) $item['package_id'], $viewerContext) ?: array();
    }

    private function outcomeItemForUpdate($brandId, int $itemId): array
    {
        if ($itemId <= 0 || !$this->hasTable($this->tables['outcome_items'])) { return array(); }
        return $this->fetchOne(
            "SELECT i.*, p.employee_user_id, p.assignment_id, p.cycle_id, p.final_result_id
             FROM {$this->tables['outcome_items']} i
             INNER JOIN {$this->tables['outcome_packages']} p ON p.id = i.package_id AND p.brand_id = i.brand_id AND p.status = 'active'
             WHERE i.brand_id = ? AND i.id = ? AND i.status = 'active' LIMIT 1",
            array($brandId, $itemId)
        ) ?: array();
    }

    private function applySalaryIncrement($brandId, int $actorUserId, array $item): array
    {
        $execution = $this->decodeJsonArray($item['execution_payload_json'] ?? null);
        $newGross = round((float) ($execution['final_monthly_gross'] ?? 0), 2);
        if ($newGross <= 0) { throw new \RuntimeException('Prepare the final salary before applying this outcome.'); }
        $effectiveDate = (string) $item['effective_date'];
        $salaryTable = 'hrms_employee_salary_structures';
        if (!$this->hasTable($salaryTable)) { throw new \RuntimeException('Payroll salary structures table is not available.'); }
        $employeeId = (int) $item['employee_user_id'];
        $duplicate = $this->fetchOne("SELECT id FROM {$salaryTable} WHERE brand_id = ? AND user_id = ? AND effective_from = ? LIMIT 1", array($brandId, $employeeId, $effectiveDate));
        if (!empty($duplicate['id'])) { throw new \RuntimeException('A salary structure already exists for this employee on the selected effective date. Review Payroll history before applying.'); }
        $current = $this->fetchOne(
            "SELECT * FROM {$salaryTable} WHERE brand_id = ? AND user_id = ? AND status = 'active' AND effective_from < ? AND (effective_to IS NULL OR effective_to >= ?) ORDER BY effective_from DESC, id DESC LIMIT 1",
            array($brandId, $employeeId, $effectiveDate, $effectiveDate)
        );
        if (empty($current['id'])) { throw new \RuntimeException('No active salary structure covers the selected effective date.'); }
        $oldGross = (float) ($current['monthly_gross'] ?? 0);
        if ($oldGross <= 0) { throw new \RuntimeException('Current monthly gross is invalid.'); }
        $ratio = $newGross / $oldGross;
        $next = $this->fetchOne("SELECT effective_from FROM {$salaryTable} WHERE brand_id = ? AND user_id = ? AND effective_from > ? AND status = 'active' ORDER BY effective_from ASC LIMIT 1", array($brandId, $employeeId, $effectiveDate));
        $newEffectiveTo = !empty($next['effective_from']) ? date('Y-m-d', strtotime((string) $next['effective_from'] . ' -1 day')) : null;
        $scaleFields = array('monthly_ctc','basic_amount','hra_amount','allowance_amount','other_earnings_amount');
        $newRow = array();
        $copyFields = array('salary_template_id','employee_code_snapshot','employee_name_snapshot','structure_name','pf_enabled','esi_enabled','professional_tax_enabled','tds_enabled','bonus_enabled','overtime_enabled','unused_cl_reward_enabled','statutory_config_json','component_config_json','payroll_bank_account_id','payroll_payment_mode','bank_verification_required');
        foreach ($copyFields as $field) { if (array_key_exists($field, $current)) { $newRow[$field] = $current[$field]; } }
        $newRow['brand_id'] = $brandId; $newRow['user_id'] = $employeeId;
        $newRow['structure_name'] = trim((string) ($current['structure_name'] ?? 'Salary')) . ' · Appraisal Revision';
        $newRow['monthly_gross'] = $newGross;
        foreach ($scaleFields as $field) { $newRow[$field] = round(((float) ($current[$field] ?? 0)) * $ratio, 2); }
        // Preserve payroll component policy/configuration exactly. Only the concrete salary amounts above are revised.
        // Fixed policy values (for example leave rewards or overtime rates) must not be scaled by an appraisal increment.
        if (array_key_exists('component_config_json', $current)) { $newRow['component_config_json'] = $current['component_config_json']; }
        $newRow['effective_from'] = $effectiveDate; $newRow['effective_to'] = $newEffectiveTo; $newRow['status'] = 'active';
        $newRow['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null; $newRow['updated_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
        $newRow['created_at'] = date('Y-m-d H:i:s'); $newRow['updated_at'] = date('Y-m-d H:i:s');
        $newId = $this->dbInsertRow($salaryTable, $newRow);
        $this->dbUpdateRow($salaryTable, array('effective_to' => date('Y-m-d', strtotime($effectiveDate . ' -1 day')), 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null, 'updated_at' => date('Y-m-d H:i:s')), array('brand_id' => $brandId, 'id' => (int) $current['id']));
        return array('before' => array('salary_structure_id' => (int) $current['id'], 'monthly_gross' => $oldGross, 'effective_from' => $current['effective_from'] ?? null, 'effective_to' => $current['effective_to'] ?? null), 'after' => array('salary_structure_id' => (int) $newId, 'monthly_gross' => $newGross, 'effective_from' => $effectiveDate, 'effective_to' => $newEffectiveTo));
    }

    private function applyPromotion($brandId, int $actorUserId, array $item): array
    {
        $execution = $this->decodeJsonArray($item['execution_payload_json'] ?? null);
        $designationId = (int) ($execution['new_designation_id'] ?? 0);
        if ($designationId <= 0) { throw new \RuntimeException('Prepare the final designation before applying this outcome.'); }
        $designation = $this->fetchOne("SELECT * FROM {$this->tables['designations']} WHERE brand_id = ? AND id = ? AND status = 'active' LIMIT 1", array($brandId, $designationId));
        if (empty($designation['id'])) { throw new \RuntimeException('Final designation is not available.'); }
        $employeeId = (int) $item['employee_user_id'];
        $effectiveDate = (string) $item['effective_date'];
        $employee = $this->fetchOne("SELECT * FROM {$this->tables['users']} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $employeeId));
        if (empty($employee['id'])) { throw new \RuntimeException('Employee was not found.'); }
        $departmentId = (int) ($execution['department_id'] ?? ($designation['department_id'] ?? ($employee['department_id'] ?? 0)));
        $reportsToUserId = (int) ($execution['reports_to_user_id'] ?? 0);
        $jobTable = $this->tables['job_assignments'];
        if (!$this->hasTable($jobTable)) { throw new \RuntimeException('Employee job history table is not installed.'); }
        $duplicate = $this->fetchOne("SELECT id FROM {$jobTable} WHERE brand_id = ? AND user_id = ? AND effective_from = ? LIMIT 1", array($brandId, $employeeId, $effectiveDate));
        if (!empty($duplicate['id'])) { throw new \RuntimeException('A job assignment already exists on the selected effective date. Review job history before applying.'); }
        $current = $this->currentJobSnapshot($brandId, $employeeId, $effectiveDate);
        $next = $this->fetchOne("SELECT effective_from FROM {$jobTable} WHERE brand_id = ? AND user_id = ? AND effective_from > ? AND status = 'active' ORDER BY effective_from ASC LIMIT 1", array($brandId, $employeeId, $effectiveDate));
        $newEffectiveTo = !empty($next['effective_from']) ? date('Y-m-d', strtotime((string) $next['effective_from'] . ' -1 day')) : null;
        $openRows = $this->fetchAll("SELECT id FROM {$jobTable} WHERE brand_id = ? AND user_id = ? AND status = 'active' AND effective_from < ? AND (effective_to IS NULL OR effective_to >= ?)", array($brandId, $employeeId, $effectiveDate, $effectiveDate));
        foreach ($openRows as $open) {
            $this->dbUpdateRow($jobTable, array('effective_to' => date('Y-m-d', strtotime($effectiveDate . ' -1 day')), 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null, 'updated_at' => date('Y-m-d H:i:s')), array('brand_id' => $brandId, 'id' => (int) $open['id']));
        }
        $jobId = $this->dbInsertRow($jobTable, array(
            'brand_id' => $brandId, 'user_id' => $employeeId, 'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($employee['branch_id'] ?? '') ?: null,
            'department_id' => $departmentId > 0 ? $departmentId : null, 'designation_id' => $designationId,
            'reports_to_user_id' => $reportsToUserId > 0 ? $reportsToUserId : null,
            'job_level' => (string) ($designation['level_name'] ?? ''), 'pay_grade' => (string) ($designation['pay_grade'] ?? ''),
            'effective_from' => $effectiveDate, 'effective_to' => $newEffectiveTo, 'change_type' => 'promotion',
            'source_module' => 'appraisals', 'source_reference_id' => (int) $item['package_id'],
            'change_note' => (string) ($execution['execution_note'] ?? 'Promotion applied from approved appraisal outcome.'),
            'status' => 'active', 'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null, 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
        ));
        $this->dbUpdateRow($this->tables['users'], array('department_id' => $departmentId > 0 ? $departmentId : null, 'designation_id' => $designationId, 'updated_at' => date('Y-m-d H:i:s')), array('brand_id' => $brandId, 'id' => $employeeId));
        return array('before' => array('department_id' => (int) ($employee['department_id'] ?? 0), 'designation_id' => (int) ($employee['designation_id'] ?? 0), 'designation_name' => (string) ($current['designation_name'] ?? '')), 'after' => array('job_assignment_id' => (int) $jobId, 'department_id' => $departmentId, 'designation_id' => $designationId, 'designation_name' => (string) ($designation['designation_name'] ?? ''), 'effective_from' => $effectiveDate, 'effective_to' => $newEffectiveTo));
    }

}
