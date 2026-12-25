<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\Employees\WorkforceAuthorityModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Recruitment\WorkforcePlanningService;

/**
 * Positions & Workforce workspace + idempotent bootstrap/review.
 * Does NOT cut over Recruitment Workforce source.
 * PHP 7.4 compatible.
 */
class WorkforceService
{
    /** @var HRMSEmployeeModel */
    protected $employees;

    /** @var WorkforcePlanningService */
    protected $planning;

    /** @var PositionService */
    protected $positions;

    /** @var EmployeeAssignmentService */
    protected $assignments;

    /** @var OrganizationModel */
    protected $organization;

    /** @var WorkforceAuthorityService */
    protected $authorityService;

    /** @var WorkforceReconciliationService */
    protected $reconciliation;

    /** @var WorkforceDemandService */
    protected $demand;

    public function __construct(
        ?HRMSEmployeeModel $employees = null,
        ?WorkforcePlanningService $planning = null,
        ?PositionService $positions = null,
        ?EmployeeAssignmentService $assignments = null,
        ?OrganizationModel $organization = null,
        ?WorkforceAuthorityService $authorityService = null,
        ?WorkforceReconciliationService $reconciliation = null,
        ?WorkforceDemandService $demand = null
    ) {
        $this->employees = $employees !== null ? $employees : new HRMSEmployeeModel();
        $this->planning = $planning !== null ? $planning : new WorkforcePlanningService();
        $this->positions = $positions !== null ? $positions : new PositionService();
        $this->assignments = $assignments !== null ? $assignments : new EmployeeAssignmentService();
        $this->organization = $organization !== null ? $organization : new OrganizationModel();
        $this->authorityService = $authorityService !== null ? $authorityService : new WorkforceAuthorityService();
        $this->reconciliation = $reconciliation !== null ? $reconciliation : new WorkforceReconciliationService(
            $this->employees,
            $this->positions,
            $this->assignments,
            $this->organization
        );
        $this->demand = $demand !== null ? $demand : new WorkforceDemandService(null, $this->planning, $this->positions, $this->organization, $this->employees);
    }

    /**
     * @return array
     */
    public function getWorkspaceData($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $coverage = $this->planning->getWorkforceCoverage($brandId);
        $lookups = $this->employees->getHeadcountLookups($brandId);
        $plans = $this->employees->getHeadcountPlans($brandId, array());
        $positionList = $this->positions->listPositions($brandId, array());
        $vacancies = $this->positions->listVacancies($brandId, array());
        $parity = $this->headcountParity($brandId, $plans, $positionList['positions']);
        $authority = $this->authorityService->getStatus($brandId);
        $reconciliation = $this->reconciliation->reconcile($brandId);
        $demand = $this->demand->getDemand($brandId);

        $source = (string) ($authority['authority_source'] ?? WorkforceAuthorityModel::SOURCE_LEGACY);
        $sourceLabel = $source === WorkforceAuthorityModel::SOURCE_POSITIONS
            ? 'Positions & Seats are authoritative. Recruitment Workforce remains on legacy headcount plans until cutover is approved.'
            : 'Legacy Headcount is still the Recruitment authority. Open vacant seats here for capacity; hiring need still comes from active workforce plans.';

        return array(
            'source_label' => $sourceLabel,
            'source_key' => $source,
            'authority' => $authority,
            'authority_banner' => (string) ($authority['banner'] ?? ''),
            'recruitment_link' => array(
                'hash' => 'recruitment-hiring-jobs',
                'tab' => 'workforce',
                'label' => 'Open Recruitment Workforce Plan (independent module)',
            ),
            'coverage' => is_array($coverage) ? $coverage : array(),
            'lookups' => is_array($lookups) ? $lookups : array(),
            'plans' => is_array($plans) ? $plans : array(),
            'designations' => isset($lookups['designations']) && is_array($lookups['designations']) ? $lookups['designations'] : array(),
            'org_units' => $this->organization->orgUnits()->listUnits($brandId, array('status' => 'active')),
            'positions' => $positionList['positions'],
            'vacancies' => $vacancies['vacancies'],
            'parity' => $parity,
            'reconciliation' => $reconciliation,
            'parity_view' => isset($reconciliation['parity_view']) ? $reconciliation['parity_view'] : array(),
            'mapping_issues' => isset($reconciliation['mapping_issues']) ? $reconciliation['mapping_issues'] : array(),
            'readiness' => isset($authority['readiness']) ? $authority['readiness'] : array(),
            'demand' => $demand,
            'bootstrap' => $this->getMigrationReview($brandId),
            'api_base' => function_exists('site_url') ? site_url('hrms/admin/employees/positions-workforce') : '/hrms/admin/employees/positions-workforce',
        );
    }

    /**
     * @param array $plans
     * @param array $positions
     * @return array
     */
    public function headcountParity($brandId, array $plans, array $positions): array
    {
        $legacyPlanned = 0;
        foreach ($plans as $plan) {
            if ((string) ($plan['status'] ?? '') !== 'active' && (string) ($plan['status'] ?? '') !== 'draft') {
                // count active-like; include draft for visibility
            }
            $legacyPlanned += (int) ($plan['planned_headcount'] ?? ($plan['required_headcount'] ?? 0));
        }
        $approved = 0;
        $filled = 0;
        $vacant = 0;
        foreach ($positions as $p) {
            $approved += (int) ($p['approved_headcount'] ?? 0);
            $filled += (int) ($p['filled_count'] ?? 0);
            $vacant += (int) ($p['vacant_count'] ?? 0);
        }
        return array(
            'legacy_planned_headcount' => $legacyPlanned,
            'new_approved_seats' => $approved,
            'current_filled' => $filled,
            'current_vacant' => $vacant,
            'note' => 'Parity is informational. Recruitment Workforce still uses hrms_headcount_plans.',
        );
    }

    public function getMigrationReview($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $rows = $this->positions->positions()->listBootstrapReviews($brandId);
        $counts = array(
            'AUTO_MAPPED' => 0,
            'NEEDS_REVIEW' => 0,
            'NO_POSITION_MATCH' => 0,
            'OVER_CAPACITY' => 0,
            'AMBIGUOUS' => 0,
            'SKIPPED' => 0,
        );
        foreach ($rows as $row) {
            $c = (string) ($row['classification'] ?? '');
            if (!isset($counts[$c])) {
                $counts[$c] = 0;
            }
            $counts[$c]++;
        }
        return array('counts' => $counts, 'rows' => $rows);
    }

    /**
     * Idempotent bootstrap from headcount plans + current employees.
     *
     * @return array
     */
    public function bootstrapFromLegacy($brandId, int $actorEmployeeId = 0): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (!$this->positions->positions()->tableReady()) {
            return array('success' => false, 'message' => 'Positions table not installed.');
        }

        $this->positions->positions()->clearBootstrapReviews($brandId);

        $plans = $this->employees->getHeadcountPlans($brandId, array());
        $createdPositions = 0;
        $skippedPositions = 0;
        $assigned = 0;
        $classCounts = array(
            'AUTO_MAPPED' => 0,
            'NEEDS_REVIEW' => 0,
            'NO_POSITION_MATCH' => 0,
            'OVER_CAPACITY' => 0,
            'AMBIGUOUS' => 0,
            'SKIPPED' => 0,
        );

        foreach ($plans as $plan) {
            $planId = (int) ($plan['id'] ?? 0);
            $deptId = (int) ($plan['department_id'] ?? 0);
            $desigId = (int) ($plan['designation_id'] ?? 0);
            $branchId = \App\Services\HRMS\FactorOrganizationKey::id($plan['branch_id'] ?? '');
            $planned = (int) ($plan['planned_headcount'] ?? ($plan['required_headcount'] ?? 0));
            if ($planId <= 0 || $deptId <= 0 || $desigId <= 0) {
                $this->review($brandId, 'SKIPPED', 'headcount_plan', $planId, null, null, null, null, 'Plan missing department/designation.', $plan);
                $classCounts['SKIPPED']++;
                continue;
            }

            $orgUnit = $this->organization->orgUnits()->findByLegacyDepartment($brandId, $deptId);
            if (empty($orgUnit['id'])) {
                $this->review($brandId, 'NEEDS_REVIEW', 'headcount_plan', $planId, null, null, null, null, 'No org unit mapped for department_id=' . $deptId, $plan);
                $classCounts['NEEDS_REVIEW']++;
                continue;
            }

            $deptCode = (string) ($plan['department_code'] ?? ('D' . $deptId));
            $desigCode = (string) ($plan['designation_code'] ?? ('G' . $desigId));
            $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $deptCode . '-' . $desigCode));
            if ($code === '' || $code === '-') {
                $code = 'PLAN-' . $planId;
            }
            $existing = $this->positions->positions()->findByCode($brandId, $code);
            if (!empty($existing['id'])) {
                $skippedPositions++;
            } else {
                $create = $this->positions->createPosition($brandId, array(
                    'org_unit_id' => (int) $orgUnit['id'],
                    'designation_id' => $desigId,
                    'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' ? $branchId : null,
                    'position_code' => $code,
                    'position_name' => trim((string) (($plan['designation_name'] ?? 'Role') . ' — ' . ($plan['department_name'] ?? 'Dept'))),
                    'employment_type' => (string) ($plan['employment_type'] ?? ''),
                    'level_name' => (string) ($plan['level_name'] ?? ''),
                    'pay_grade' => (string) ($plan['pay_grade'] ?? ''),
                    'approved_headcount' => max(0, $planned),
                    'minimum_headcount' => isset($plan['minimum_headcount']) ? (int) $plan['minimum_headcount'] : null,
                    'status' => 'active',
                    'description' => 'Bootstrap from headcount_plan #' . $planId,
                ), $actorEmployeeId);
                if (empty($create['success'])) {
                    $this->review($brandId, 'NEEDS_REVIEW', 'headcount_plan', $planId, null, null, null, null, (string) ($create['message'] ?? 'create failed'), $plan);
                    $classCounts['NEEDS_REVIEW']++;
                    continue;
                }
                $createdPositions++;
            }
        }

        $employees = $this->organization->queryAll(
            "SELECT id, department_id, designation_id, branch_id, display_name, employee_code, status
             FROM hrms_users
             WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'
             ORDER BY id ASC",
            array($brandId)
        );

        $posIndex = array();
        foreach ($this->positions->positions()->listPositions($brandId, array()) as $p) {
            $ou = $this->organization->orgUnits()->getUnit($brandId, (int) $p['org_unit_id']);
            $legacyDept = (int) ($ou['legacy_department_id'] ?? 0);
            $desig = (int) ($p['designation_id'] ?? 0);
            if ($legacyDept <= 0 || $desig <= 0) {
                continue;
            }
            $key = $legacyDept . ':' . $desig;
            if (!isset($posIndex[$key])) {
                $posIndex[$key] = array();
            }
            $posIndex[$key][] = $p;
        }

        foreach ($employees as $emp) {
            $employeeId = (int) ($emp['id'] ?? 0);
            $deptId = (int) ($emp['department_id'] ?? 0);
            $desigId = (int) ($emp['designation_id'] ?? 0);
            if ($employeeId <= 0 || $deptId <= 0 || $desigId <= 0) {
                $this->review($brandId, 'SKIPPED', 'employee', $employeeId, $employeeId, null, null, null, 'Missing department/designation on employee.', $emp);
                $classCounts['SKIPPED']++;
                continue;
            }

            $existingAssign = $this->assignments->assignments()->findActivePrimaryForEmployee($brandId, $employeeId);
            if (!empty($existingAssign['id'])) {
                $this->review($brandId, 'SKIPPED', 'employee', $employeeId, $employeeId, (int) $existingAssign['position_id'], (int) $existingAssign['seat_id'], (int) $existingAssign['id'], 'Already has active primary assignment.', $emp);
                $classCounts['SKIPPED']++;
                continue;
            }

            $key = $deptId . ':' . $desigId;
            $matches = isset($posIndex[$key]) ? $posIndex[$key] : array();
            if (count($matches) === 0) {
                $this->review($brandId, 'NO_POSITION_MATCH', 'employee', $employeeId, $employeeId, null, null, null, 'No position for department+designation.', $emp);
                $classCounts['NO_POSITION_MATCH']++;
                continue;
            }
            if (count($matches) > 1) {
                $this->review($brandId, 'AMBIGUOUS', 'employee', $employeeId, $employeeId, null, null, null, 'Multiple positions match department+designation.', array('employee' => $emp, 'matches' => count($matches)));
                $classCounts['AMBIGUOUS']++;
                continue;
            }

            $position = $matches[0];
            $positionId = (int) $position['id'];
            $vacancies = $this->positions->seats()->listVacantSeats($brandId, array('position_id' => $positionId));
            if (empty($vacancies)) {
                $this->review($brandId, 'OVER_CAPACITY', 'employee', $employeeId, $employeeId, $positionId, null, null, 'No vacant seat for matched position.', $emp);
                $classCounts['OVER_CAPACITY']++;
                continue;
            }

            $seat = $vacancies[0];
            $assign = $this->assignments->assignPrimary($brandId, array(
                'employee_id' => $employeeId,
                'position_id' => $positionId,
                'seat_id' => (int) $seat['id'],
                'assignment_type' => 'legacy_migration',
                'reason' => 'Bootstrap auto-map from department+designation',
                'source_type' => 'bootstrap',
                'source_id' => $employeeId,
                'effective_from' => date('Y-m-d'),
            ), $actorEmployeeId);

            if (empty($assign['success'])) {
                $this->review($brandId, 'NEEDS_REVIEW', 'employee', $employeeId, $employeeId, $positionId, (int) $seat['id'], null, (string) ($assign['message'] ?? 'assign failed'), $emp);
                $classCounts['NEEDS_REVIEW']++;
                continue;
            }

            $assigned++;
            $this->review(
                $brandId,
                'AUTO_MAPPED',
                'employee',
                $employeeId,
                $employeeId,
                $positionId,
                (int) $seat['id'],
                (int) $assign['assignment_id'],
                'Auto mapped to unique department+designation position.',
                $emp
            );
            $classCounts['AUTO_MAPPED']++;
        }

        return array(
            'success' => true,
            'created_positions' => $createdPositions,
            'skipped_existing_positions' => $skippedPositions,
            'assigned_employees' => $assigned,
            'classifications' => $classCounts,
            'review' => $this->getMigrationReview($brandId),
            'message' => 'Bootstrap complete. Recruitment Workforce source unchanged.',
        );
    }

    /**
     * @param mixed $payload
     */
    protected function review(
        $brandId,
        string $classification,
        string $sourceType,
        $sourceId,
        $employeeId,
        $positionId,
        $seatId,
        $assignmentId,
        string $message,
        $payload
    ): void {
        $this->positions->positions()->insertBootstrapReview(array(
            'brand_id' => $brandId,
            'classification' => $classification,
            'source_type' => $sourceType,
            'source_id' => $sourceId !== null ? (int) $sourceId : null,
            'employee_id' => $employeeId !== null ? (int) $employeeId : null,
            'position_id' => $positionId !== null ? (int) $positionId : null,
            'seat_id' => $seatId !== null ? (int) $seatId : null,
            'assignment_id' => $assignmentId !== null ? (int) $assignmentId : null,
            'message' => $message,
            'payload_json' => is_array($payload) || is_object($payload) ? json_encode($payload) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }
}
