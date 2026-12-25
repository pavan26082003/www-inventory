<?php

namespace App\Models\HRMS\Appraisals;


/**
 * Appraisal cycle / eligibility / reviewer-mapping domain model.
 *
 * Phase 2B-4 owns cycle CRUD and page data, employee eligibility, reviewer
 * candidates/overrides/batch confirmation, assignment health/preview, and Setup
 * workspace cycle assembly. Lifecycle orchestration now lives in
 * AppraisalCycleService. This model temporarily extends the legacy model only for
 * shared protected DB/audit primitives while the remaining domains are split.
 *
 * PHP 7.4 compatible.
 */
class AppraisalCycleModel extends AppraisalBaseModel
{
















    public function saveCycleWizard($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId,$actorUserId,$payload,$meta) {
            $cyclePayload = is_array($payload['cycle'] ?? null) ? $payload['cycle'] : $payload;
            $cyclePayload['reviewer_mode'] = 'manual';
            $cycle = $this->saveCycle($brandId,$actorUserId,$cyclePayload,$meta);
            $cycleId = (int) ($cycle['id'] ?? 0);
            $mappings = is_array($payload['reviewer_assignments'] ?? null) ? $payload['reviewer_assignments'] : array();
            if (!empty($mappings)) {
                $this->saveCycleReviewersBatchInner($brandId,$actorUserId,array('cycle_id'=>$cycleId,'reviewer_assignments'=>$mappings),$meta);
            }
            $detail = $this->getCycleDetail($brandId, $cycleId) ?: $cycle;
            if (!empty($payload['wizard_complete'])) {
                $summary = is_array($detail['reviewer_summary'] ?? null) ? $detail['reviewer_summary'] : array();
                $eligibleTotal = (int) ($summary['eligible_total'] ?? 0);
                $manualTotal = (int) ($summary['manual_override_total'] ?? 0);
                $problemTotal = (int) ($summary['missing_reviewer_total'] ?? 0)
                    + (int) ($summary['self_reviewer_total'] ?? 0)
                    + (int) ($summary['inactive_reviewer_total'] ?? 0);
                if ($eligibleTotal <= 0) {
                    throw new \RuntimeException('No eligible employees match this cycle scope and template. Adjust the scope before completing the cycle wizard.');
                }
                if ($problemTotal > 0 || $manualTotal !== $eligibleTotal) {
                    throw new \RuntimeException('Every eligible employee must have an explicitly confirmed active reviewer before completing the cycle wizard.');
                }
            }
            return $detail;
        });
    }



    public function saveCycleReviewersBatch($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->runInAppraisalTransaction(function () use ($brandId, $actorUserId, $payload, $meta) {
            return $this->saveCycleReviewersBatchInner($brandId, $actorUserId, $payload, $meta);
        });
    }



    private function saveCycleReviewersBatchInner($brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        $cycleId = (int) ($payload['cycle_id'] ?? 0);
        $rows = is_array($payload['reviewer_assignments'] ?? null) ? $payload['reviewer_assignments'] : array();
        if ($cycleId <= 0) { throw new \RuntimeException('Cycle id is required.'); }
        if (empty($rows)) { throw new \RuntimeException('Assign at least one reviewer.'); }

        $cycle = $this->getCycleBasicRow($brandId, $cycleId);
        if (empty($cycle)) { throw new \RuntimeException('Cycle was not found.'); }
        $eligibleEmployees = $this->eligibleCycleEmployees($brandId, $cycle['assignment_scope'] ?? array(), $cycle);
        $eligibleMap = array();
        foreach ($eligibleEmployees as $eligibleEmployee) {
            $eligibleId = (int) ($eligibleEmployee['id'] ?? 0);
            if ($eligibleId > 0) { $eligibleMap[$eligibleId] = true; }
        }

        $seen = array();
        foreach ($rows as $row) {
            if (!is_array($row)) { throw new \RuntimeException('Reviewer assignment payload is invalid.'); }
            $employeeId = (int) ($row['employee_user_id'] ?? 0);
            $reviewerId = (int) ($row['reviewer_user_id'] ?? 0);
            if ($employeeId <= 0 || $reviewerId <= 0) { throw new \RuntimeException('Every reviewer mapping must include an employee and reviewer.'); }
            if (empty($eligibleMap[$employeeId])) { throw new \RuntimeException('Reviewer mappings may only be saved for employees currently eligible for this cycle.'); }
            if (isset($seen[$employeeId])) { throw new \RuntimeException('An employee appears more than once in the reviewer mapping.'); }
            $seen[$employeeId] = true;
        }

        $saved = 0;
        foreach ($rows as $row) {
            $this->saveCycleReviewerOverride($brandId, $actorUserId, array(
                'cycle_id' => $cycleId,
                'employee_user_id' => (int) ($row['employee_user_id'] ?? 0),
                'reviewer_user_id' => (int) ($row['reviewer_user_id'] ?? 0),
                'reason' => $row['reason'] ?? 'Assigned in cycle wizard',
            ), $meta);
            $saved++;
        }
        return array('saved' => $saved, 'cycle' => $this->getCycleDetail($brandId, $cycleId));
    }
































    public function getCyclePageData($brandId, array $filters = [], array $viewerContext = []): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $filters = $this->normalizeCycleFilters($filters);
        $schema = $this->cycleSchemaStatus();
        $lookups = $this->getLookups($brandId);
        $templates = $schema['schema_ready'] ? $this->fetchActiveTemplatesForCycles($brandId) : array();
        $canManage = $this->viewerCanManageCycles($viewerContext);
        if (!$schema['schema_ready']) {
            return array('schema_ready' => false, 'missing_tables' => $schema['missing_tables'], 'filters' => $filters, 'summary' => $this->emptyCycleSummary(), 'cycles' => array(), 'selected_cycle' => null, 'lookups' => $lookups, 'templates' => $templates, 'can_manage' => $canManage, 'configuration_catalog' => $this->getAppraisalConfigurationCatalog($brandId));
        }
        $cycles = $this->fetchCycleRows($brandId, $filters);
        $selectedId = (int) ($filters['cycle_id'] ?? 0);
        if ($selectedId <= 0 && !empty($cycles[0]['id'])) { $selectedId = (int) $cycles[0]['id']; }
        return array('schema_ready' => true, 'missing_tables' => array(), 'filters' => $filters, 'summary' => $this->cycleSummary($brandId), 'cycles' => $cycles, 'selected_cycle' => $selectedId > 0 ? $this->getCycleDetail($brandId, $selectedId) : null, 'lookups' => $lookups, 'templates' => $templates, 'reviewer_candidates' => $this->activeCycleReviewerCandidates($brandId), 'can_manage' => $canManage, 'configuration_catalog' => $this->getAppraisalConfigurationCatalog($brandId));
    }


    public function getCycleDetail($brandId, int $cycleId): ?array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $cycleId <= 0 || !$this->cycleSchemaStatus()['schema_ready']) { return null; }
        $cycles = $this->tables['cycles']; $templates = $this->tables['templates']; $assignments = $this->tables['assignments'];
        $row = $this->fetchOne("SELECT c.*, t.template_name, t.template_code, t.status AS template_status, (SELECT COUNT(*) FROM {$assignments} a WHERE a.brand_id = c.brand_id AND a.cycle_id = c.id) AS assignment_count FROM {$cycles} c LEFT JOIN {$templates} t ON t.id = c.template_id AND t.brand_id = c.brand_id WHERE c.brand_id = ? AND c.id = ? LIMIT 1", array($brandId, $cycleId));
        if (empty($row)) { return null; }
        $cycle = $this->formatCycleRow($row);
        $cycle['assignment_status_counts'] = $this->assignmentStatusCounts($brandId, $cycleId);
        $cycle['assignments_preview'] = $this->assignmentPreviewRows($brandId, $cycleId, 8);
        $previewStarted = microtime(true);
        $cycle['reviewer_preview'] = $this->cycleReviewerPreviewRows($brandId, $cycleId, 2000);
        $cycle['reviewer_summary'] = $this->reviewerPreviewSummary($cycle['reviewer_preview']);
        $cycle['assignment_health'] = $this->cycleAssignmentHealth($brandId, $cycleId, (int) ($cycle['template_id'] ?? 0), $cycle['assignment_scope'] ?? array(), $cycle['reviewer_preview']);
        $uniqueReviewers = array();
        foreach ($cycle['reviewer_preview'] as $previewRow) {
            $rid = (int) ($previewRow['reviewer_user_id'] ?? 0);
            if ($rid > 0) { $uniqueReviewers[$rid] = true; }
        }
        $cycle['reviewer_perf'] = array(
            'eligible_total' => (int) (($cycle['reviewer_summary']['eligible_total'] ?? count($cycle['reviewer_preview']))),
            'preview_rows' => count($cycle['reviewer_preview']),
            'unique_reviewer_ids' => count($uniqueReviewers),
            'preview_ms' => round((microtime(true) - $previewStarted) * 1000, 2),
            'loader' => 'batch_in',
        );
        return $cycle;
    }


    public function saveCycle($brandId, int $actorUserId, array $payload, array $meta = []): array
    {
        if (!$this->cycleSchemaStatus()['schema_ready']) {
            throw new \RuntimeException('Appraisal cycle tables are not installed yet.');
        }
        $cycles = $this->tables['cycles'];
        $cycleId = (int) ($payload['id'] ?? ($payload['cycle_id'] ?? 0));
        $old = array();
        if ($cycleId > 0) {
            $old = $this->fetchOne("SELECT * FROM {$cycles} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $cycleId));
            if (empty($old)) { throw new \RuntimeException('Cycle not found.'); }
        }
        $existingStatus = (string) ($old['status'] ?? 'draft');
        if ($cycleId > 0 && in_array($existingStatus, array('archived','cancelled'), true)) {
            throw new \RuntimeException('Archived or cancelled cycles are read-only.');
        }
        if ($cycleId > 0 && $existingStatus !== 'draft') {
            foreach (array('template_id','rating_scale_id','weight_profile_id','attendance_weight_pct','reviewer_mode') as $frozenField) {
                if (array_key_exists($frozenField, $payload) && (string) $payload[$frozenField] !== (string) ($old[$frozenField] ?? '')) {
                    throw new \RuntimeException('Published cycle configuration is immutable. Clone or create a new cycle for policy changes.');
                }
            }
            if (isset($payload['assignment_scope'])) {
                $incomingScope = $this->encodeJson($this->sanitizeCycleScope($payload['assignment_scope']));
                $oldScope = (string) ($old['assignment_scope_json'] ?? '');
                if ($incomingScope !== $oldScope && $incomingScope !== '{}' && $oldScope !== '') {
                    throw new \RuntimeException('Assignment scope cannot be changed after publish.');
                }
            }
        }

        $name = $this->cleanString($payload['cycle_name'] ?? '', 180);
        if ($name === '') { throw new \RuntimeException('Cycle name is required.'); }
        $code = $this->cleanString($payload['cycle_code'] ?? '', 80);
        if ($code === '') { $code = $this->generateCycleCode($brandId); }
        $dupe = $this->fetchOne("SELECT id FROM {$cycles} WHERE brand_id = ? AND cycle_code = ? AND id <> ? LIMIT 1", array($brandId, $code, $cycleId));
        if (!empty($dupe['id'])) { throw new \RuntimeException('Cycle code already exists.'); }

        $start = $this->validDateOrNull($payload['review_period_start'] ?? '');
        $end = $this->validDateOrNull($payload['review_period_end'] ?? '');
        if (!$start || !$end) { throw new \RuntimeException('Review period start and end are required.'); }
        if (strtotime($end) < strtotime($start)) { throw new \RuntimeException('Review period end cannot be before start.'); }

        $templateId = (int) ($payload['template_id'] ?? ($old['template_id'] ?? 0));
        if ($templateId <= 0 || !$this->templateExistsForBrand($brandId, $templateId)) {
            throw new \RuntimeException('Select a valid appraisal template.');
        }
        $ratingScaleId = (int) ($payload['rating_scale_id'] ?? ($old['rating_scale_id'] ?? 0));
        $weightProfileId = (int) ($payload['weight_profile_id'] ?? ($old['weight_profile_id'] ?? 0));
        $attendanceWeight = $this->decimalBetween($payload['attendance_weight_pct'] ?? ($old['attendance_weight_pct'] ?? 10), 0, 100);
        $reviewerMode = $this->cleanSettingKey($payload['reviewer_mode'] ?? ($old['reviewer_mode'] ?? 'manual'), 30);
        if (!in_array($reviewerMode, array('manual','legacy_auto'), true)) { $reviewerMode = 'manual'; }
        if ($cycleId <= 0) { $reviewerMode = 'manual'; }

        $scope = $this->sanitizeCycleScope($payload['assignment_scope'] ?? ($this->decodeJsonArray($old['assignment_scope_json'] ?? '') ?: array()));
        $branchIds = $scope['branch_ids'] ?? array();
        $status = $this->cycleStatus($payload['status'] ?? ($old['status'] ?? 'draft'));
        if ($cycleId > 0 && $existingStatus !== 'draft' && $status === 'draft') { $status = $existingStatus; }

        $data = array(
            'brand_id' => $brandId,
            'branch_id' => !empty($branchIds[0]) ? $branchIds[0] : null,
            'cycle_code' => $code,
            'cycle_name' => $name,
            'cycle_type' => $this->cycleType($payload['cycle_type'] ?? ($old['cycle_type'] ?? 'yearly')),
            'review_period_start' => $start,
            'review_period_end' => $end,
            'self_review_start' => $this->validDateOrNull($payload['self_review_start'] ?? ($old['self_review_start'] ?? '')),
            'self_review_due' => $this->validDateOrNull($payload['self_review_due'] ?? ($old['self_review_due'] ?? '')),
            'manager_review_start' => $this->validDateOrNull($payload['manager_review_start'] ?? ($old['manager_review_start'] ?? '')),
            'manager_review_due' => $this->validDateOrNull($payload['manager_review_due'] ?? ($old['manager_review_due'] ?? '')),
            'calibration_due' => $this->validDateOrNull($payload['calibration_due'] ?? ($old['calibration_due'] ?? '')),
            'result_publish_date' => $this->validDateOrNull($payload['result_publish_date'] ?? ($old['result_publish_date'] ?? '')),
            'template_id' => $templateId,
            'assignment_scope_json' => $this->encodeJson($scope),
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($this->hasAppraisalColumn($cycles, 'rating_scale_id')) { $data['rating_scale_id'] = $ratingScaleId > 0 ? $ratingScaleId : null; }
        if ($this->hasAppraisalColumn($cycles, 'weight_profile_id')) { $data['weight_profile_id'] = $weightProfileId > 0 ? $weightProfileId : null; }
        if ($this->hasAppraisalColumn($cycles, 'attendance_weight_pct')) { $data['attendance_weight_pct'] = $attendanceWeight; }
        if ($this->hasAppraisalColumn($cycles, 'reviewer_mode')) { $data['reviewer_mode'] = $reviewerMode; }
        $this->validateCycleMilestoneDates($data);

        if ($cycleId > 0) {
            unset($data['brand_id']);
            $this->dbUpdateRow($cycles, $data, array('brand_id' => $brandId, 'id' => $cycleId));
        } else {
            $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['created_at'] = date('Y-m-d H:i:s');
            $cycleId = (int) $this->dbInsertRow($cycles, $data);
        }
        $detail = $this->getCycleDetail($brandId, $cycleId);
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_cycle.saved', $old, $detail ?: array(), $meta);
        return $detail ?: array();
    }


    public function saveCycleReviewerOverride($brandId, int $actorUserId, array $payload, array $meta = []): array
    {
        if (!$this->cycleSchemaStatus()['schema_ready']) { throw new \RuntimeException('Appraisal cycle tables are not installed yet.'); }
        if (!$this->hasTable($this->tables['reviewer_overrides'])) { throw new \RuntimeException('Reviewer override table is not installed. Run the Ticket 3 SQL first.'); }

        $cycleId = (int) ($payload['cycle_id'] ?? $payload['id'] ?? 0);
        $employeeUserId = (int) ($payload['employee_user_id'] ?? 0);
        $reviewerUserId = (int) ($payload['reviewer_user_id'] ?? 0);
        $reason = $this->cleanString($payload['reason'] ?? '', 500);

        if ($cycleId <= 0) { throw new \RuntimeException('Cycle id is required.'); }
        if ($employeeUserId <= 0) { throw new \RuntimeException('Employee is required.'); }
        if ($reviewerUserId <= 0) { throw new \RuntimeException('Reviewer is required.'); }
        if ($employeeUserId === $reviewerUserId) { throw new \RuntimeException('Employee cannot be assigned as their own reviewer. Select a different reviewer.'); }

        $cycle = $this->getCycleBasicRow($brandId, $cycleId);
        if (empty($cycle)) { throw new \RuntimeException('Cycle not found.'); }
        $employee = $this->fetchOne("SELECT id, display_name, status FROM {$this->tables['users']} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $employeeUserId));
        if (empty($employee['id'])) { throw new \RuntimeException('Employee was not found for this brand.'); }
        $reviewer = $this->fetchOne("SELECT id, display_name, status, user_type FROM {$this->tables['users']} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $reviewerUserId));
        if (empty($reviewer['id'])) { throw new \RuntimeException('Reviewer was not found for this brand.'); }
        if ((string) ($reviewer['status'] ?? '') !== 'active') { throw new \RuntimeException('Reviewer must be an active HRMS user.'); }
        if ((string) ($reviewer['user_type'] ?? '') === 'system') { throw new \RuntimeException('System users cannot be assigned as appraisal reviewers.'); }

        $table = $this->tables['reviewer_overrides'];
        $old = $this->fetchOne("SELECT * FROM {$table} WHERE brand_id = ? AND cycle_id = ? AND employee_user_id = ? LIMIT 1", array($brandId, $cycleId, $employeeUserId));
        $data = array(
            'brand_id' => $brandId,
            'cycle_id' => $cycleId,
            'employee_user_id' => $employeeUserId,
            'reviewer_user_id' => $reviewerUserId,
            'source_type' => 'manual_override',
            'reason' => $reason,
            'is_active' => 1,
            'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => date('Y-m-d H:i:s')
        );
        if (!empty($old['id'])) {
            unset($data['brand_id'], $data['cycle_id'], $data['employee_user_id']);
            $this->dbUpdateRow($table, $data, array('brand_id' => $brandId, 'id' => (int) $old['id']));
        } else {
            $data['created_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['created_at'] = date('Y-m-d H:i:s');
            $this->dbInsertRow($table, $data);
        }

        $assignment = $this->fetchOne("SELECT id, status FROM {$this->tables['assignments']} WHERE brand_id = ? AND cycle_id = ? AND employee_user_id = ? LIMIT 1", array($brandId, $cycleId, $employeeUserId));
        if (!empty($assignment['id']) && in_array((string) ($assignment['status'] ?? 'not_started'), array('not_started','self_draft','self_submitted','manager_draft','sent_back_to_employee'), true)) {
            $this->dbUpdateRow($this->tables['assignments'], array('reviewer_user_id' => $reviewerUserId, 'updated_at' => date('Y-m-d H:i:s')), array('brand_id' => $brandId, 'id' => (int) $assignment['id']));
        }

        $detail = $this->getCycleDetail($brandId, $cycleId);
        $this->writeAppraisalAudit($brandId, $actorUserId, 'appraisal_cycle.reviewer_override_saved', $old ?: array(), array('cycle_id' => $cycleId, 'employee_user_id' => $employeeUserId, 'reviewer_user_id' => $reviewerUserId), $meta);
        return $detail ?: array();
    }


    protected function cycleSchemaStatus(): array
    {
        $missing = array(); foreach (array('cycles','templates','assignments','users') as $key) { if (!$this->hasTable($this->tables[$key])) { $missing[] = $this->tables[$key]; } } return array('schema_ready' => empty($missing), 'missing_tables' => $missing);
    }

    private function normalizeCycleFilters(array $filters): array
    {
        $status = $this->cleanString($filters['status'] ?? 'all', 40); if (!in_array($status, array('all','draft','published','self_review_open','manager_review_open','calibration','finalized','results_published','closed','archived','cancelled'), true)) { $status = 'all'; }
        $type = $this->cleanString($filters['cycle_type'] ?? 'all', 40); if (!in_array($type, array('all','monthly','quarterly','half_yearly','yearly','custom'), true)) { $type = 'all'; }
        return array('q' => $this->cleanString($filters['q'] ?? ($filters['search'] ?? ''), 120), 'status' => $status, 'cycle_type' => $type, 'cycle_id' => (int) ($filters['cycle_id'] ?? 0));
    }

    private function fetchCycleRows($brandId, array $filters): array
    {
        $cycles = $this->tables['cycles']; $templates = $this->tables['templates']; $assignments = $this->tables['assignments']; $where = array('c.brand_id = ?'); $params = array($brandId);
        if (($filters['status'] ?? 'all') !== 'all') { $where[] = 'c.status = ?'; $params[] = $filters['status']; }
        if (($filters['cycle_type'] ?? 'all') !== 'all') { $where[] = 'c.cycle_type = ?'; $params[] = $filters['cycle_type']; }
        if (!empty($filters['q'])) { $where[] = '(c.cycle_name LIKE ? OR c.cycle_code LIKE ? OR t.template_name LIKE ?)'; $needle = '%' . $filters['q'] . '%'; $params[] = $needle; $params[] = $needle; $params[] = $needle; }
        $rows = $this->fetchAll("SELECT c.*, t.template_name, t.template_code, t.status AS template_status, (SELECT COUNT(*) FROM {$assignments} a WHERE a.brand_id = c.brand_id AND a.cycle_id = c.id) AS assignment_count FROM {$cycles} c LEFT JOIN {$templates} t ON t.id = c.template_id AND t.brand_id = c.brand_id WHERE " . implode(' AND ', $where) . " ORDER BY c.created_at DESC, c.id DESC LIMIT 100", $params);
        $out = array(); foreach ($rows as $row) { $out[] = $this->formatCycleRow($row); } return $out;
    }

    private function formatCycleRow(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['template_id'] = (int) ($row['template_id'] ?? 0);
        $row['rating_scale_id'] = (int) ($row['rating_scale_id'] ?? 0);
        $row['weight_profile_id'] = (int) ($row['weight_profile_id'] ?? 0);
        $row['attendance_weight_pct'] = round((float) ($row['attendance_weight_pct'] ?? 10), 2);
        $row['reviewer_mode'] = (string) ($row['reviewer_mode'] ?? 'legacy_auto');
        $row['assignment_count'] = (int) ($row['assignment_count'] ?? 0);
        $row['assignment_scope'] = $this->decodeJsonArray($row['assignment_scope_json'] ?? '');
        $row['config_snapshot'] = $this->decodeJsonArray($row['config_snapshot_json'] ?? '');
        $row['status_raw'] = (string) ($row['status'] ?? 'draft');
        $row['lifecycle_status'] = $this->normalizeCycleLifecycleStatus($row['status_raw']);
        $row['status_label'] = $this->cycleLifecycleStatusLabel($row['status_raw']);
        $row['cycle_type_label'] = ucwords(str_replace('_', ' ', (string) ($row['cycle_type'] ?? 'yearly')));
        foreach (array('review_period_start','review_period_end','self_review_start','self_review_due','manager_review_start','manager_review_due','calibration_due','result_publish_date','published_at','created_at','updated_at') as $f) {
            $v = (string) ($row[$f] ?? '');
            $row[$f . '_label'] = $v !== '' ? date(strpos($v, ':') !== false ? 'M d, Y h:i A' : 'M d, Y', strtotime($v)) : 'Not set';
        }
        return $row;
    }

    private function cycleSummary($brandId): array
    {
        $summary = $this->emptyCycleSummary(); if (!$this->cycleSchemaStatus()['schema_ready']) { return $summary; }
        $cycles = $this->tables['cycles']; $assignments = $this->tables['assignments'];
        $row = $this->fetchOne("SELECT COUNT(*) AS total_cycles, SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) AS draft_cycles, SUM(CASE WHEN status IN (" . $this->cycleLifecycleActiveSqlList() . ") THEN 1 ELSE 0 END) AS active_cycles, SUM(CASE WHEN status IN ('finalized','results_published') THEN 1 ELSE 0 END) AS finalized_cycles, SUM(CASE WHEN status = 'closed' THEN 1 ELSE 0 END) AS closed_cycles FROM {$cycles} WHERE brand_id = ?", array($brandId));
        $assignmentRow = $this->fetchOne("SELECT COUNT(*) AS total_assignments FROM {$assignments} WHERE brand_id = ?", array($brandId));
        $summary['total_cycles'] = (int) ($row['total_cycles'] ?? 0); $summary['draft_cycles'] = (int) ($row['draft_cycles'] ?? 0); $summary['active_cycles'] = (int) ($row['active_cycles'] ?? 0); $summary['finalized_cycles'] = (int) ($row['finalized_cycles'] ?? 0); $summary['closed_cycles'] = (int) ($row['closed_cycles'] ?? 0); $summary['total_assignments'] = (int) ($assignmentRow['total_assignments'] ?? 0); return $summary;
    }

    private function emptyCycleSummary(): array { return array('total_cycles'=>0,'draft_cycles'=>0,'active_cycles'=>0,'finalized_cycles'=>0,'closed_cycles'=>0,'total_assignments'=>0); }

    private function assignmentStatusCounts($brandId, int $cycleId): array { $rows = $this->fetchAll("SELECT status, COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND cycle_id = ? GROUP BY status", array($brandId, $cycleId)); $out = array(); foreach ($rows as $row) { $out[(string)($row['status'] ?? '')] = (int)($row['total'] ?? 0); } return $out; }

    private function assignmentPreviewRows($brandId, int $cycleId, int $limit = 8): array
    {
        $a=$this->tables['assignments']; $u=$this->tables['users']; $d=$this->tables['departments']; $ds=$this->tables['designations']; $limit=max(1,min(20,$limit));
        $rows=$this->fetchAll("SELECT a.id,a.employee_user_id,a.reviewer_user_id,a.status,u.employee_code,u.display_name,COALESCE(d.department_name,'No Department') AS department_name,COALESCE(ds.designation_name,'Employee') AS designation_name,r.display_name AS reviewer_name FROM {$a} a INNER JOIN {$u} u ON u.id=a.employee_user_id AND u.brand_id=a.brand_id LEFT JOIN {$u} r ON r.id=a.reviewer_user_id AND r.brand_id=a.brand_id LEFT JOIN {$d} d ON d.id=a.department_id AND d.brand_id=a.brand_id LEFT JOIN {$ds} ds ON ds.id=a.designation_id AND ds.brand_id=a.brand_id WHERE a.brand_id=? AND a.cycle_id=? ORDER BY u.display_name ASC LIMIT {$limit}", array($brandId,$cycleId));
        foreach ($rows as $i=>$row) { $rows[$i]['status_label'] = ucwords(str_replace('_',' ',(string)($row['status'] ?? 'not_started'))); } return $rows;
    }

    private function fetchActiveTemplatesForCycles($brandId): array { if (!$this->hasTable($this->tables['templates'])) { return array(); } return $this->fetchAll("SELECT id, template_code, template_name, status FROM {$this->tables['templates']} WHERE brand_id = ? AND status = 'active' ORDER BY template_name ASC", array($brandId)); }

    protected function eligibleCycleEmployees($brandId, array $scope, array $cycle = array()): array
    {
        $u = $this->tables['users'];
        $d = $this->tables['departments'];
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $where = array('u.brand_id = ?');
        $params = array($brandId);

        $settings = $this->getWorkflowSettings($brandId);
        $visibility = is_array($settings['visibility_rules'] ?? null) ? $settings['visibility_rules'] : array();
        $rules = is_array($visibility['appraisable_rules'] ?? null) ? $visibility['appraisable_rules'] : array();
        $templateApplies = $this->templateAppliesToForCycle($brandId, (int) ($cycle['template_id'] ?? 0));

        $excludeStatuses = $this->cleanStringList($rules['exclude_statuses'] ?? array('inactive','blocked','resigned'), 40);
        if (!empty($excludeStatuses)) {
            $where[] = 'u.status NOT IN (' . implode(',', array_fill(0, count($excludeStatuses), '?')) . ')';
            foreach ($excludeStatuses as $status) { $params[] = $status; }
        } else {
            $where[] = "u.status = 'active'";
        }

        $includeUserTypes = $this->cleanStringList($rules['include_user_types'] ?? array('brand_admin','employee','contractor'), 60);
        if (empty($includeUserTypes)) { $includeUserTypes = array('employee'); }
        if (empty($rules['include_brand_admins'])) { $includeUserTypes = array_values(array_diff($includeUserTypes, array('brand_admin'))); }
        if (empty($rules['include_contractors'])) { $includeUserTypes = array_values(array_diff($includeUserTypes, array('contractor'))); }
        if (!empty($templateApplies['user_types'])) { $includeUserTypes = array_values(array_intersect($includeUserTypes, $this->cleanStringList($templateApplies['user_types'], 60))); }
        if (!empty($includeUserTypes)) {
            $where[] = 'u.user_type IN (' . implode(',', array_fill(0, count($includeUserTypes), '?')) . ')';
            foreach ($includeUserTypes as $type) { $params[] = $type; }
        }

        $includeEmploymentTypes = $this->cleanStringList($rules['include_employment_types'] ?? array(), 60);
        if (!empty($templateApplies['employee_types'])) {
            $tplTypes = $this->cleanStringList($templateApplies['employee_types'], 60);
            $includeEmploymentTypes = empty($includeEmploymentTypes) ? $tplTypes : array_values(array_intersect($includeEmploymentTypes, $tplTypes));
        }
        $scopeTypes = $this->cleanStringList($scope['employee_types'] ?? array(), 60);
        if (!empty($scopeTypes)) {
            $includeEmploymentTypes = empty($includeEmploymentTypes) ? $scopeTypes : array_values(array_intersect($includeEmploymentTypes, $scopeTypes));
        }
        if (!empty($includeEmploymentTypes)) {
            $where[] = 'u.employment_type IN (' . implode(',', array_fill(0, count($includeEmploymentTypes), '?')) . ')';
            foreach ($includeEmploymentTypes as $type) { $params[] = $type; }
        }

        $includeStages = $this->cleanStringList($rules['include_employment_stages'] ?? array(), 60);
        if (!empty($templateApplies['employment_stages'])) {
            $tplStages = $this->cleanStringList($templateApplies['employment_stages'], 60);
            $includeStages = empty($includeStages) ? $tplStages : array_values(array_intersect($includeStages, $tplStages));
        }
        if (!empty($includeStages)) {
            $where[] = 'u.employment_stage IN (' . implode(',', array_fill(0, count($includeStages), '?')) . ')';
            foreach ($includeStages as $stage) { $params[] = $stage; }
        }

        foreach (array('branch_ids' => 'u.branch_id', 'department_ids' => 'u.department_id', 'designation_ids' => 'u.designation_id') as $k => $col) {
            $ids = $k === 'branch_ids' ? $this->factorBranchList($scope[$k] ?? array()) : $this->positiveIntList($scope[$k] ?? array());
            $tplKey = $k;
            $hasExplicitScope = !empty($scope[$k]) || !empty($templateApplies[$tplKey]);
            if (!empty($templateApplies[$tplKey])) {
                $tplIds = $k === 'branch_ids' ? $this->factorBranchList($templateApplies[$tplKey]) : $this->positiveIntList($templateApplies[$tplKey]);
                $ids = empty($ids) ? $tplIds : array_values(array_intersect($ids, $tplIds));
            }
            if (!empty($ids)) {
                $where[] = $col . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
                foreach ($ids as $id) { $params[] = $id; }
            } elseif ($hasExplicitScope) {
                $where[] = '1=0';
            }
        }

        if (!empty($rules['require_login_enabled'])) {
            $where[] = 'u.can_login = 1';
        }
        $minimumServiceDays = (int) ($rules['minimum_service_days'] ?? 0);
        if ($minimumServiceDays > 0 && !empty($cycle['review_period_start'])) {
            $cutoff = date('Y-m-d', strtotime((string) $cycle['review_period_start'] . ' -' . $minimumServiceDays . ' days'));
            $where[] = '(u.joining_date IS NULL OR u.joining_date <= ?)';
            $params[] = $cutoff;
        }
        if (!empty($rules['exclude_joined_after_cycle_start']) && !empty($cycle['review_period_start'])) {
            $where[] = '(u.joining_date IS NULL OR u.joining_date <= ?)';
            $params[] = (string) $cycle['review_period_start'];
        }

        return $this->fetchAll(
            "SELECT u.id,u.branch_id,u.department_id,u.designation_id,u.employee_code,u.display_name,u.work_email,u.employment_type,u.employment_stage,u.user_type,u.can_login,u.joining_date,d.manager_user_id,
                    COALESCE(d.department_name, 'No Department') AS department_name,
                    COALESCE(ds.designation_name, 'Employee') AS designation_name
             FROM {$u} u
             LEFT JOIN {$d} d ON d.id = u.department_id AND d.brand_id = u.brand_id
             LEFT JOIN {$this->tables['designations']} ds ON ds.id = u.designation_id AND ds.brand_id = u.brand_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY u.display_name ASC",
            $params
        );
    }


    private function templateAppliesToForCycle($brandId, int $templateId): array
    {
        if ($templateId <= 0 || !$this->hasTable($this->tables['templates'])) { return array(); }
        $row = $this->fetchOne("SELECT applies_to_json FROM {$this->tables['templates']} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $templateId));
        return $this->decodeJsonArray($row['applies_to_json'] ?? null);
    }


    protected function workflowReviewerRules($brandId): array
    {
        $settings = $this->getWorkflowSettings($brandId);
        $visibility = is_array($settings['visibility_rules'] ?? null) ? $settings['visibility_rules'] : array();
        $rules = is_array($visibility['reviewer_rules'] ?? null) ? $visibility['reviewer_rules'] : array();
        return $rules;
    }


    private function cycleAssignmentHealth($brandId, int $cycleId, int $templateId, array $scope, array $reviewerPreview = array()): array
    {
        $summary = $this->reviewerPreviewSummary($reviewerPreview);
        $health = array(
            'eligible_total' => 0,
            'assignment_total' => 0,
            'missing_reviewer_total' => 0,
            'self_reviewer_total' => 0,
            'inactive_reviewer_total' => 0,
            'manual_override_total' => 0,
            'new_assignments_possible' => 0,
            'reviewer_required' => !empty($this->workflowReviewerRules($brandId)['require_reviewer_before_publish']),
            'warnings' => array(),
        );
        if ($cycleId <= 0) { return $health; }
        $cycle = $this->getCycleBasicRow($brandId, $cycleId);
        if (!empty($cycle)) { $cycle['template_id'] = $templateId; }
        $eligible = $this->eligibleCycleEmployees($brandId, $scope, $cycle ?: array('template_id' => $templateId));
        $health['eligible_total'] = count($eligible);
        $health['missing_reviewer_total'] = (int) ($summary['missing_reviewer_total'] ?? 0);
        $health['self_reviewer_total'] = (int) ($summary['self_reviewer_total'] ?? 0);
        $health['inactive_reviewer_total'] = (int) ($summary['inactive_reviewer_total'] ?? 0);
        $health['manual_override_total'] = (int) ($summary['manual_override_total'] ?? 0);
        $row = $this->fetchOne("SELECT COUNT(*) AS total FROM {$this->tables['assignments']} WHERE brand_id = ? AND cycle_id = ?", array($brandId, $cycleId));
        $health['assignment_total'] = (int) ($row['total'] ?? 0);
        $health['new_assignments_possible'] = max(0, $health['eligible_total'] - $health['assignment_total']);
        if ($health['eligible_total'] <= 0) { $health['warnings'][] = 'No eligible employees match the cycle scope and template applicability.'; }
        if ($health['reviewer_required'] && $health['missing_reviewer_total'] > 0) { $health['warnings'][] = $health['missing_reviewer_total'] . ' employee(s) do not have a reviewer selected.'; }
        if ($health['self_reviewer_total'] > 0) { $health['warnings'][] = $health['self_reviewer_total'] . ' employee(s) are mapped to themselves as reviewer.'; }
        if ($health['inactive_reviewer_total'] > 0) { $health['warnings'][] = $health['inactive_reviewer_total'] . ' selected reviewer(s) are inactive.'; }
        if ($templateId <= 0) { $health['warnings'][] = 'No active template selected.'; }
        return $health;
    }


    private function reviewerPreviewSummary(array $previewRows): array
    {
        $summary = array('eligible_total' => count($previewRows), 'ready_total' => 0, 'missing_reviewer_total' => 0, 'self_reviewer_total' => 0, 'inactive_reviewer_total' => 0, 'manual_override_total' => 0);
        foreach ($previewRows as $row) {
            $status = (string) ($row['reviewer_status_key'] ?? '');
            if ($status === 'ready') { $summary['ready_total']++; }
            if ($status === 'missing_reviewer') { $summary['missing_reviewer_total']++; }
            if ($status === 'self_reviewer') { $summary['self_reviewer_total']++; }
            if ($status === 'inactive_reviewer') { $summary['inactive_reviewer_total']++; }
            if (!empty($row['is_manual_override'])) { $summary['manual_override_total']++; }
        }
        return $summary;
    }


    private function activeCycleReviewerCandidates($brandId, int $limit = 1000): array
    {
        if (!$this->hasTable($this->tables['users'])) { return array(); }
        $limit = max(25, min(2000, $limit));
        try {
            $rows = $this->fetchAll(
                "SELECT u.id, u.display_name, u.employee_code, u.work_email, u.user_type, u.department_id, COALESCE(d.department_name, 'No Department') AS department_name
                 FROM {$this->tables['users']} u
                 LEFT JOIN {$this->tables['departments']} d ON d.id = u.department_id AND d.brand_id = u.brand_id
                 WHERE u.brand_id = ? AND u.status = 'active' AND u.user_type <> 'system'
                 ORDER BY u.user_type = 'brand_admin' DESC, u.display_name ASC
                 LIMIT {$limit}",
                array($brandId)
            );
        } catch (\Throwable $e) { return array(); }
        foreach ($rows as $i => $row) {
            $rows[$i]['id'] = (int) ($row['id'] ?? 0);
            $rows[$i]['label'] = trim((string) ($row['display_name'] ?? 'User') . (!empty($row['employee_code']) ? ' · ' . (string) $row['employee_code'] : '') . (!empty($row['department_name']) ? ' · ' . (string) $row['department_name'] : ''));
        }
        return $rows;
    }


    protected function reviewerOverrideMap($brandId, int $cycleId): array
    {
        if ($cycleId <= 0 || !$this->hasTable($this->tables['reviewer_overrides'])) { return array(); }
        $rows = $this->fetchAll("SELECT * FROM {$this->tables['reviewer_overrides']} WHERE brand_id = ? AND cycle_id = ? AND is_active = 1 ORDER BY id DESC", array($brandId, $cycleId));
        $out = array();
        foreach ($rows as $row) {
            $employeeUserId = (int) ($row['employee_user_id'] ?? 0);
            if ($employeeUserId > 0 && !isset($out[$employeeUserId])) { $out[$employeeUserId] = $row; }
        }
        return $out;
    }


    protected function resolveCycleReviewer(array $employee, array $overrideMap): array
    {
        $employeeUserId = (int) ($employee['id'] ?? 0);
        if ($employeeUserId > 0 && !empty($overrideMap[$employeeUserId]['reviewer_user_id'])) {
            return array('reviewer_user_id' => (int) $overrideMap[$employeeUserId]['reviewer_user_id'], 'source_type' => 'manual_override', 'override_id' => (int) ($overrideMap[$employeeUserId]['id'] ?? 0));
        }
        if (!empty($employee['manager_user_id'])) {
            return array('reviewer_user_id' => (int) $employee['manager_user_id'], 'source_type' => 'department_manager', 'override_id' => 0);
        }
        return array('reviewer_user_id' => 0, 'source_type' => 'not_mapped', 'override_id' => 0);
    }


    private function cycleReviewerPreviewRows($brandId, int $cycleId, int $limit = 80): array
    {
        if ($cycleId <= 0) { return array(); }
        $cycle = $this->getCycleBasicRow($brandId, $cycleId);
        if (empty($cycle)) { return array(); }
        $eligible = $this->eligibleCycleEmployees($brandId, $cycle['assignment_scope'] ?? array(), $cycle);
        $overrideMap = $this->reviewerOverrideMap($brandId, $cycleId);
        $limit = max(10, min(5000, $limit));
        $slice = array_slice($eligible, 0, $limit);

        // Resolve reviewer IDs first, then batch-load user rows (no per-employee SELECT).
        $resolvedByEmployee = array();
        $reviewerIds = array();
        foreach ($slice as $emp) {
            $employeeUserId = (int) ($emp['id'] ?? 0);
            if ($employeeUserId <= 0) { continue; }
            $resolved = $this->resolveCycleReviewer($emp, $overrideMap);
            $resolvedByEmployee[$employeeUserId] = $resolved;
            $reviewerId = (int) ($resolved['reviewer_user_id'] ?? 0);
            if ($reviewerId > 0) { $reviewerIds[$reviewerId] = $reviewerId; }
        }

        $reviewersById = $this->fetchUsersByIds($brandId, array_values($reviewerIds));
        $out = array();
        foreach ($slice as $emp) {
            $employeeUserId = (int) ($emp['id'] ?? 0);
            if ($employeeUserId <= 0) { continue; }
            $resolved = isset($resolvedByEmployee[$employeeUserId]) ? $resolvedByEmployee[$employeeUserId] : array();
            $reviewerId = (int) ($resolved['reviewer_user_id'] ?? 0);
            $reviewer = ($reviewerId > 0 && isset($reviewersById[$reviewerId])) ? $reviewersById[$reviewerId] : array();
            $statusKey = 'ready';
            $statusLabel = 'Ready';
            if ($reviewerId <= 0) { $statusKey = 'missing_reviewer'; $statusLabel = 'Missing reviewer'; }
            elseif ($reviewerId === $employeeUserId) { $statusKey = 'self_reviewer'; $statusLabel = 'Self-review conflict'; }
            elseif ((string) ($reviewer['status'] ?? '') !== 'active') { $statusKey = 'inactive_reviewer'; $statusLabel = 'Reviewer inactive'; }
            $out[] = array(
                'employee_user_id' => $employeeUserId,
                'employee_name' => (string) ($emp['display_name'] ?? 'Employee'),
                'employee_code' => (string) ($emp['employee_code'] ?? ''),
                'department_name' => (string) ($emp['department_name'] ?? 'No Department'),
                'designation_name' => (string) ($emp['designation_name'] ?? 'Employee'),
                'employment_type' => (string) ($emp['employment_type'] ?? ''),
                'reviewer_user_id' => $reviewerId,
                'reviewer_name' => (string) ($reviewer['display_name'] ?? ($reviewerId > 0 ? 'Reviewer #' . $reviewerId : 'Not mapped')),
                'reviewer_code' => (string) ($reviewer['employee_code'] ?? ''),
                'reviewer_status' => (string) ($reviewer['status'] ?? ''),
                'reviewer_status_key' => $statusKey,
                'reviewer_status_label' => $statusLabel,
                'reviewer_source' => (string) ($resolved['source_type'] ?? 'not_mapped'),
                'is_manual_override' => ((string) ($resolved['source_type'] ?? '') === 'manual_override') ? 1 : 0,
            );
        }
        return $out;
    }

    /**
     * Batch-load users by id for reviewer preview (bounded IN chunks).
     * @param int[] $userIds
     * @return array<int,array>
     */
    private function fetchUsersByIds($brandId, array $userIds): array
    {
        $out = array();
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || empty($userIds) || !$this->hasTable($this->tables['users'])) { return $out; }
        $ids = array();
        foreach ($userIds as $id) {
            $id = (int) $id;
            if ($id > 0) { $ids[$id] = $id; }
        }
        if (empty($ids)) { return $out; }
        foreach (array_chunk(array_values($ids), 500) as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $params = array_merge(array($brandId), $chunk);
            $rows = $this->fetchAll(
                "SELECT id, display_name, employee_code, work_email, status, user_type, department_id
                 FROM {$this->tables['users']}
                 WHERE brand_id = ? AND id IN ({$placeholders})",
                $params
            );
            foreach ($rows as $row) {
                $id = (int) ($row['id'] ?? 0);
                if ($id > 0) { $out[$id] = $row; }
            }
        }
        return $out;
    }


    private function getCycleBasicRow($brandId, int $cycleId): array
    {
        if ($cycleId <= 0 || !$this->hasTable($this->tables['cycles'])) { return array(); }
        $row = $this->fetchOne("SELECT id, template_id, review_period_start, review_period_end, assignment_scope_json FROM {$this->tables['cycles']} WHERE brand_id = ? AND id = ? LIMIT 1", array($brandId, $cycleId));
        if (empty($row)) { return array(); }
        $row['assignment_scope'] = $this->decodeJsonArray($row['assignment_scope_json'] ?? null);
        return $row;
    }


    protected function templateExistsForBrand($brandId, int $templateId, bool $mustBeActive = false): bool { if ($templateId<=0 || !$this->hasTable($this->tables['templates'])) { return false; } $where='brand_id=? AND id=?'; $params=array($brandId,$templateId); if($mustBeActive){$where.=" AND status='active'";} $row=$this->fetchOne("SELECT id FROM {$this->tables['templates']} WHERE {$where} LIMIT 1", $params); return !empty($row['id']); }

    private function sanitizeCycleScope($value): array { if (!is_array($value)) { $value=array(); } $branches=$this->factorBranchList($value['branch_ids'] ?? array()); if (in_array('__invalid_branch_scope__', $branches, true)) { throw new \InvalidArgumentException('Select valid Factor branches for the appraisal scope.'); } return array('branch_ids'=>$branches, 'department_ids'=>$this->positiveIntList($value['department_ids'] ?? array()), 'designation_ids'=>$this->positiveIntList($value['designation_ids'] ?? array()), 'employee_types'=>$this->cleanStringList($value['employee_types'] ?? array(),60)); }

    private function factorBranchList($value): array
    {
        if (!is_array($value)) { return $value === null || $value === '' ? array() : array('__invalid_branch_scope__'); }
        $branches = array();
        foreach ($value as $raw) {
            $branch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($raw);
            if ($branch === '') { return array('__invalid_branch_scope__'); }
            $branches[$branch] = $branch;
        }
        return array_values($branches);
    }

    private function cycleType($type): string { $type=strtolower(trim((string)$type)); return in_array($type,array('monthly','quarterly','half_yearly','yearly','custom'),true)?$type:'yearly'; }

    private function cycleStatus($status): string { $status=strtolower(trim((string)$status)); return in_array($status,array('draft','published','self_review_open','manager_review_open','calibration','finalized','results_published','closed','archived','cancelled'),true)?$status:'draft'; }

    private function validateCycleMilestoneDates(array $data): void { if (!empty($data['self_review_start']) && !empty($data['self_review_due']) && strtotime($data['self_review_due']) < strtotime($data['self_review_start'])) { throw new \RuntimeException('Self-review due date cannot be before start date.'); } if (!empty($data['manager_review_start']) && !empty($data['manager_review_due']) && strtotime($data['manager_review_due']) < strtotime($data['manager_review_start'])) { throw new \RuntimeException('Manager-review due date cannot be before start date.'); } }

    private function generateCycleCode($brandId): string { for($i=0;$i<15;$i++){ $code='APP-CYC-'.date('ymd').'-'.strtoupper(substr(md5((string)microtime(true).mt_rand(1000,9999)),0,6)); $row=$this->fetchOne("SELECT id FROM {$this->tables['cycles']} WHERE brand_id=? AND cycle_code=? LIMIT 1",array($brandId,$code)); if(empty($row['id'])){return $code;} } return 'APP-CYC-'.date('ymdHis'); }

    protected function viewerCanManageCycles(array $context): bool { $permissions=is_array($context['permissions'] ?? null)?$context['permissions']:array(); return in_array('*',$permissions,true)||in_array('appraisals.cycles.manage',$permissions,true); }


    public function getAppraisalSetupWorkspaceData($brandId, int $viewerUserId, string $tab, array $filters = [], array $viewerContext = []): array
    {
        $tab = strtolower(trim($tab));
        $out = array('workspace' => 'appraisal-setup', 'tab' => $tab, 'cycles' => null, 'templates' => null, 'settings' => null);
        if ($tab === 'templates') {
            $out['templates'] = $this->getTemplatePageData($brandId, $filters, $viewerContext);
        } elseif ($tab === 'settings') {
            $out['settings'] = $this->getSettingsPageData($brandId, $viewerContext);
        } else {
            $out['cycles'] = $this->getCyclePageData($brandId, $filters, $viewerContext);
            $out['tab'] = 'cycles';
        }
        return $out;
    }

    /** @internal Transitional bridge used only by inherited Phase 2B-4 lifecycle code. */
    public function cycleSchemaStatusForLegacyWorkflow(): array
    {
        return $this->cycleSchemaStatus();
    }

    /** @internal Transitional bridge used only by inherited Phase 2B-4 lifecycle code. */
    public function eligibleCycleEmployeesForLegacyWorkflow($brandId, array $scope, array $cycle = array()): array
    {
        return $this->eligibleCycleEmployees($brandId, $scope, $cycle);
    }

    /** @internal Transitional bridge used only by inherited Phase 2B-4 lifecycle code. */
    public function workflowReviewerRulesForLegacyWorkflow($brandId): array
    {
        return $this->workflowReviewerRules($brandId);
    }

    /** @internal Transitional bridge used only by inherited Phase 2B-4 lifecycle code. */
    public function reviewerOverrideMapForLegacyWorkflow($brandId, int $cycleId): array
    {
        return $this->reviewerOverrideMap($brandId, $cycleId);
    }

    /** @internal Transitional bridge used only by inherited Phase 2B-4 lifecycle code. */
    public function resolveCycleReviewerForLegacyWorkflow(array $employee, array $overrideMap): array
    {
        return $this->resolveCycleReviewer($employee, $overrideMap);
    }

    /** @internal Transitional bridge used only by inherited Phase 2B-4 lifecycle code. */
    public function templateExistsForBrandForLegacyWorkflow($brandId, int $templateId, bool $mustBeActive = false): bool
    {
        return $this->templateExistsForBrand($brandId, $templateId, $mustBeActive);
    }

    /** @internal Transitional bridge used only by inherited Phase 2B-4 lifecycle code. */
    public function viewerCanManageCyclesForLegacyWorkflow(array $context): bool
    {
        return $this->viewerCanManageCycles($context);
    }

}
