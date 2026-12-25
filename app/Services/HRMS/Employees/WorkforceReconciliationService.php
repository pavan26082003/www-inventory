<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\EmployeeAssignmentModel;
use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\Employees\PositionSeatModel;
use App\Models\HRMS\Employees\WorkforceExceptionModel;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Services\HRMS\Employees\EmployeeIdentityResolver;

/**
 * Brand-scoped legacy vs positions reconciliation + readiness + mapping corrections.
 * Does not silently mutate production data; corrections require reason + audit.
 * PHP 7.4 compatible.
 */
class WorkforceReconciliationService
{
    /** @var HRMSEmployeeModel */
    protected $employees;

    /** @var PositionService */
    protected $positions;

    /** @var EmployeeAssignmentService */
    protected $assignments;

    /** @var OrganizationModel */
    protected $organization;

    /** @var WorkforceExceptionModel */
    protected $exceptions;

    /** @var PositionSeatModel */
    protected $seats;

    /** @var EmployeeAssignmentModel */
    protected $assignmentModel;

    /** @var EmployeeIdentityResolver */
    protected $identity;

    /** @var EmployeeMasterReadinessService */
    protected $employeeReadiness;

    public function __construct(
        ?HRMSEmployeeModel $employees = null,
        ?PositionService $positions = null,
        ?EmployeeAssignmentService $assignments = null,
        ?OrganizationModel $organization = null,
        ?WorkforceExceptionModel $exceptions = null,
        ?EmployeeIdentityResolver $identity = null,
        ?EmployeeMasterReadinessService $employeeReadiness = null
    ) {
        $this->employees = $employees !== null ? $employees : new HRMSEmployeeModel();
        $this->positions = $positions !== null ? $positions : new PositionService();
        $this->assignments = $assignments !== null ? $assignments : new EmployeeAssignmentService();
        $this->organization = $organization !== null ? $organization : new OrganizationModel();
        $this->exceptions = $exceptions !== null ? $exceptions : new WorkforceExceptionModel();
        $this->seats = new PositionSeatModel();
        $this->assignmentModel = new EmployeeAssignmentModel();
        $this->identity = $identity !== null ? $identity : new EmployeeIdentityResolver();
        $this->employeeReadiness = $employeeReadiness !== null
            ? $employeeReadiness
            : new EmployeeMasterReadinessService($this->employees, $this->organization);
    }

    /**
     * Full reconciliation snapshot (read-only).
     *
     * @return array
     */
    public function reconcile($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $plans = $this->employees->getHeadcountPlans($brandId, array());
        $positionList = $this->positions->listPositions($brandId, array());
        $positions = isset($positionList['positions']) ? $positionList['positions'] : array();
        $employees = $this->listActiveEmployees($brandId);
        $exceptionMap = $this->exceptions->activeMapByEmployee($brandId);
        $bootstrap = $this->positions->positions()->listBootstrapReviews($brandId);

        $planIndex = array();
        foreach ($plans as $plan) {
            $deptId = (int) ($plan['department_id'] ?? 0);
            $desigId = (int) ($plan['designation_id'] ?? 0);
            if ($deptId <= 0 || $desigId <= 0) {
                continue;
            }
            $key = $deptId . ':' . $desigId;
            if (!isset($planIndex[$key])) {
                $planIndex[$key] = array(
                    'key' => $key,
                    'department_id' => $deptId,
                    'designation_id' => $desigId,
                    'department_name' => (string) ($plan['department_name'] ?? ''),
                    'designation_name' => (string) ($plan['designation_name'] ?? ''),
                    'legacy_planned' => 0,
                    'legacy_minimum' => null,
                    'plans' => array(),
                );
            }
            $planIndex[$key]['legacy_planned'] += (int) ($plan['planned_headcount'] ?? ($plan['required_headcount'] ?? 0));
            if (isset($plan['minimum_headcount']) && $plan['minimum_headcount'] !== null && $plan['minimum_headcount'] !== '') {
                $min = (int) $plan['minimum_headcount'];
                $planIndex[$key]['legacy_minimum'] = $planIndex[$key]['legacy_minimum'] === null
                    ? $min
                    : min((int) $planIndex[$key]['legacy_minimum'], $min);
            }
            $planIndex[$key]['plans'][] = $plan;
        }

        $posByKey = array();
        $posUnkeyed = array();
        foreach ($positions as $p) {
            $ou = $this->organization->orgUnits()->getUnit($brandId, (int) ($p['org_unit_id'] ?? 0));
            $legacyDept = (int) ($ou['legacy_department_id'] ?? 0);
            $desig = (int) ($p['designation_id'] ?? 0);
            $p['_legacy_department_id'] = $legacyDept;
            if ($legacyDept > 0 && $desig > 0) {
                $key = $legacyDept . ':' . $desig;
                if (!isset($posByKey[$key])) {
                    $posByKey[$key] = array();
                }
                $posByKey[$key][] = $p;
            } else {
                $posUnkeyed[] = $p;
            }
        }

        $empByKey = array();
        $empUnkeyed = array();
        $mappedEmployees = 0;
        $unmappedEmployees = array();
        foreach ($employees as $emp) {
            $eid = (int) ($emp['id'] ?? 0);
            $assign = $this->assignmentModel->findActivePrimaryForEmployee($brandId, $eid);
            $emp['_assignment'] = $assign;
            $emp['_mapped'] = !empty($assign['id']);
            if ($emp['_mapped']) {
                $mappedEmployees++;
            } else {
                $unmappedEmployees[] = $emp;
            }
            $deptId = (int) ($emp['department_id'] ?? 0);
            $desigId = (int) ($emp['designation_id'] ?? 0);
            if ($deptId > 0 && $desigId > 0) {
                $key = $deptId . ':' . $desigId;
                if (!isset($empByKey[$key])) {
                    $empByKey[$key] = array();
                }
                $empByKey[$key][] = $emp;
            } else {
                $empUnkeyed[] = $emp;
            }
        }

        $ambiguousEmployeeIds = array();
        $overCapacityEmployeeIds = array();
        foreach ($bootstrap as $br) {
            $cls = (string) ($br['classification'] ?? '');
            $eid = (int) ($br['employee_id'] ?? 0);
            if ($cls === 'AMBIGUOUS' && $eid > 0) {
                $ambiguousEmployeeIds[$eid] = true;
            }
            if ($cls === 'OVER_CAPACITY' && $eid > 0) {
                $overCapacityEmployeeIds[$eid] = true;
            }
        }

        $rows = array();
        $statusCounts = array(
            'RECONCILED' => 0,
            'HEADCOUNT_MISMATCH' => 0,
            'EMPLOYEE_UNMAPPED' => 0,
            'OVER_CAPACITY' => 0,
            'AMBIGUOUS' => 0,
            'NO_LEGACY_PLAN' => 0,
            'NO_NEW_POSITION' => 0,
            'EXCLUDED_WITH_REASON' => 0,
        );

        $allKeys = array_unique(array_merge(array_keys($planIndex), array_keys($posByKey), array_keys($empByKey)));
        sort($allKeys);

        foreach ($allKeys as $key) {
            $plan = isset($planIndex[$key]) ? $planIndex[$key] : null;
            $posGroup = isset($posByKey[$key]) ? $posByKey[$key] : array();
            $empGroup = isset($empByKey[$key]) ? $empByKey[$key] : array();

            $legacyPlanned = $plan ? (int) $plan['legacy_planned'] : null;
            $legacyMin = $plan ? $plan['legacy_minimum'] : null;
            $approved = 0;
            $countable = 0;
            $filled = 0;
            $vacant = 0;
            $positionIds = array();
            $positionNames = array();
            foreach ($posGroup as $p) {
                $pid = (int) ($p['id'] ?? 0);
                $positionIds[] = $pid;
                $positionNames[] = (string) ($p['position_name'] ?? '');
                $approved += (int) ($p['approved_headcount'] ?? 0);
                $countable += (int) ($p['seat_count'] ?? 0);
                $filled += (int) ($p['filled_count'] ?? 0);
                $vacant += (int) ($p['vacant_count'] ?? 0);
            }

            $activeCount = count($empGroup);
            $mappedInGroup = 0;
            $unmappedInGroup = array();
            $excludedInGroup = 0;
            $hasAmbiguous = false;
            $hasOverCapEmp = false;
            foreach ($empGroup as $emp) {
                $eid = (int) ($emp['id'] ?? 0);
                if (!empty($emp['_mapped'])) {
                    $mappedInGroup++;
                } elseif (isset($exceptionMap[$eid])) {
                    $excludedInGroup++;
                } else {
                    $unmappedInGroup[] = $eid;
                }
                if (isset($ambiguousEmployeeIds[$eid])) {
                    $hasAmbiguous = true;
                }
                if (isset($overCapacityEmployeeIds[$eid])) {
                    $hasOverCapEmp = true;
                }
            }

            $status = 'RECONCILED';
            $diff = null;
            if ($plan === null && !empty($posGroup)) {
                $status = 'NO_LEGACY_PLAN';
            } elseif ($plan !== null && empty($posGroup)) {
                $status = 'NO_NEW_POSITION';
            } elseif ($hasAmbiguous) {
                $status = 'AMBIGUOUS';
            } elseif ($filled > $approved || $hasOverCapEmp) {
                $status = 'OVER_CAPACITY';
            } elseif (!empty($unmappedInGroup)) {
                $status = 'EMPLOYEE_UNMAPPED';
            } elseif ($legacyPlanned !== null && $legacyPlanned !== $approved) {
                $status = 'HEADCOUNT_MISMATCH';
            } elseif ($excludedInGroup > 0 && empty($unmappedInGroup) && ($legacyPlanned === null || $legacyPlanned === $approved)) {
                $status = $excludedInGroup === $activeCount && $activeCount > 0 ? 'EXCLUDED_WITH_REASON' : 'RECONCILED';
            }

            if ($legacyPlanned !== null) {
                $diff = $approved - $legacyPlanned;
            }

            if (!isset($statusCounts[$status])) {
                $statusCounts[$status] = 0;
            }
            $statusCounts[$status]++;

            $label = '';
            if ($plan) {
                $label = trim($plan['designation_name'] . ' — ' . $plan['department_name']);
            } elseif (!empty($positionNames)) {
                $label = implode(', ', $positionNames);
            } else {
                $label = 'Group ' . $key;
            }

            $rows[] = array(
                'group_key' => $key,
                'label' => $label,
                'department_id' => $plan ? (int) $plan['department_id'] : (int) explode(':', $key)[0],
                'designation_id' => $plan ? (int) $plan['designation_id'] : (int) explode(':', $key)[1],
                'position_ids' => $positionIds,
                'position_names' => $positionNames,
                'legacy_planned_headcount' => $legacyPlanned,
                'legacy_minimum_headcount' => $legacyMin,
                'new_approved_headcount' => $approved,
                'countable_seats' => $countable,
                'filled_seats' => $filled,
                'vacant_seats' => $vacant,
                'current_active_employees' => $activeCount,
                'mapped_employees' => $mappedInGroup,
                'unmapped_employees' => count($unmappedInGroup),
                'unmapped_employee_ids' => $unmappedInGroup,
                'excluded_employees' => $excludedInGroup,
                'difference' => $diff,
                'status' => $status,
            );
        }

        foreach ($posUnkeyed as $p) {
            $status = 'NO_LEGACY_PLAN';
            $statusCounts[$status]++;
            $rows[] = array(
                'group_key' => 'position:' . (int) ($p['id'] ?? 0),
                'label' => (string) ($p['position_name'] ?? ''),
                'department_id' => null,
                'designation_id' => (int) ($p['designation_id'] ?? 0),
                'position_ids' => array((int) ($p['id'] ?? 0)),
                'position_names' => array((string) ($p['position_name'] ?? '')),
                'legacy_planned_headcount' => null,
                'legacy_minimum_headcount' => null,
                'new_approved_headcount' => (int) ($p['approved_headcount'] ?? 0),
                'countable_seats' => (int) ($p['seat_count'] ?? 0),
                'filled_seats' => (int) ($p['filled_count'] ?? 0),
                'vacant_seats' => (int) ($p['vacant_count'] ?? 0),
                'current_active_employees' => 0,
                'mapped_employees' => 0,
                'unmapped_employees' => 0,
                'unmapped_employee_ids' => array(),
                'excluded_employees' => 0,
                'difference' => null,
                'status' => $status,
                'note' => 'Position lacks legacy department+designation mapping key.',
            );
        }

        foreach ($empUnkeyed as $emp) {
            $eid = (int) ($emp['id'] ?? 0);
            if (!empty($emp['_mapped']) || isset($exceptionMap[$eid])) {
                continue;
            }
            $status = 'EMPLOYEE_UNMAPPED';
            $statusCounts[$status]++;
            $rows[] = array(
                'group_key' => 'employee:' . $eid,
                'label' => (string) ($emp['display_name'] ?? ('Employee #' . $eid)),
                'department_id' => (int) ($emp['department_id'] ?? 0),
                'designation_id' => (int) ($emp['designation_id'] ?? 0),
                'position_ids' => array(),
                'position_names' => array(),
                'legacy_planned_headcount' => null,
                'legacy_minimum_headcount' => null,
                'new_approved_headcount' => 0,
                'countable_seats' => 0,
                'filled_seats' => 0,
                'vacant_seats' => 0,
                'current_active_employees' => 1,
                'mapped_employees' => 0,
                'unmapped_employees' => 1,
                'unmapped_employee_ids' => array($eid),
                'excluded_employees' => 0,
                'difference' => null,
                'status' => $status,
                'note' => 'Active employee missing department/designation for grouping.',
            );
        }

        return array(
            'brand_id' => $brandId,
            'generated_at' => date('c'),
            'summary' => array(
                'legacy_plans' => count($plans),
                'positions' => count($positions),
                'active_employees' => count($employees),
                'mapped_employees' => $mappedEmployees,
                'unmapped_employees' => count($unmappedEmployees),
                'exceptions_active' => count($exceptionMap),
                'status_counts' => $statusCounts,
            ),
            'rows' => $rows,
            'unmapped_employee_ids' => array_map(function ($e) {
                return (int) ($e['id'] ?? 0);
            }, $unmappedEmployees),
            'mapping_issues' => $this->mappingIssues($brandId, $bootstrap, $unmappedEmployees, $exceptionMap),
            'parity_view' => array_map(function ($r) {
                return array(
                    'position_group' => $r['label'],
                    'legacy_plan' => $r['legacy_planned_headcount'],
                    'new_approved' => $r['new_approved_headcount'],
                    'filled' => $r['filled_seats'],
                    'vacant' => $r['vacant_seats'],
                    'difference' => $r['difference'],
                    'status' => $r['status'],
                );
            }, $rows),
        );
    }

    /**
     * @return array readiness READY|NOT_READY with blockers
     */
    public function assessReadiness($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $employeeReadiness = $this->employeeReadiness->assess($brandId);
        $blockers = isset($employeeReadiness['blockers']) && is_array($employeeReadiness['blockers'])
            ? $employeeReadiness['blockers']
            : array();
        $employees = $this->listActiveEmployees($brandId);
        $exceptionMap = $this->exceptions->activeMapByEmployee($brandId);
        $bootstrap = $this->positions->positions()->listBootstrapReviews($brandId);

        foreach ($employees as $emp) {
            $eid = (int) ($emp['id'] ?? 0);
            $assign = $this->assignmentModel->findActivePrimaryForEmployee($brandId, $eid);
            if (empty($assign['id'])) {
                continue;
            }
            $valid = $this->validateAssignmentIntegrity($brandId, $assign);
            if (!$valid['ok']) {
                $blockers[] = array(
                    'code' => 'INVALID_ASSIGNMENT',
                    'message' => $valid['message'],
                    'employee_id' => $eid,
                    'assignment_id' => (int) $assign['id'],
                );
            }
        }

        foreach ($bootstrap as $br) {
            $cls = (string) ($br['classification'] ?? '');
            $eid = (int) ($br['employee_id'] ?? 0);
            if ($cls === 'AMBIGUOUS' && $eid > 0) {
                $stillActive = false;
                foreach ($employees as $emp) {
                    if ((int) ($emp['id'] ?? 0) === $eid) {
                        $stillActive = true;
                        break;
                    }
                }
                $hasAssign = !empty($this->assignmentModel->findActivePrimaryForEmployee($brandId, $eid)['id']);
                $hasExc = isset($exceptionMap[$eid]);
                if ($stillActive && !$hasAssign && !$hasExc) {
                    $blockers[] = array(
                        'code' => 'AMBIGUOUS',
                        'message' => 'Unresolved AMBIGUOUS mapping for employee #' . $eid,
                        'employee_id' => $eid,
                        'review_id' => (int) ($br['id'] ?? 0),
                    );
                }
            }
            if ($cls === 'OVER_CAPACITY' && $eid > 0) {
                $hasAssign = !empty($this->assignmentModel->findActivePrimaryForEmployee($brandId, $eid)['id']);
                $hasExc = isset($exceptionMap[$eid]);
                if (!$hasAssign && !$hasExc) {
                    $blockers[] = array(
                        'code' => 'OVER_CAPACITY',
                        'message' => 'Unresolved OVER_CAPACITY for active workforce employee #' . $eid,
                        'employee_id' => $eid,
                        'review_id' => (int) ($br['id'] ?? 0),
                    );
                }
            }
        }

        $positionList = $this->positions->listPositions($brandId, array());
        foreach ($positionList['positions'] as $p) {
            $approved = (int) ($p['approved_headcount'] ?? 0);
            $countable = (int) ($p['seat_count'] ?? 0);
            if ($approved !== $countable && in_array((string) ($p['status'] ?? ''), array('active', 'frozen'), true)) {
                $blockers[] = array(
                    'code' => 'HEADCOUNT_SEAT_INCONSISTENCY',
                    'message' => 'Position #' . (int) ($p['id'] ?? 0) . ' approved_headcount=' . $approved . ' but countable seats=' . $countable,
                    'position_id' => (int) ($p['id'] ?? 0),
                );
            }
            $filled = (int) ($p['filled_count'] ?? 0);
            if ($filled > $approved) {
                $blockers[] = array(
                    'code' => 'OVER_CAPACITY',
                    'message' => 'Position #' . (int) ($p['id'] ?? 0) . ' filled (' . $filled . ') exceeds approved (' . $approved . ').',
                    'position_id' => (int) ($p['id'] ?? 0),
                );
            }
        }

        // Cross-brand / duplicate primary seat occupancy
        if ($this->assignmentModel->tableReady()) {
            $cross = $this->organization->queryAll(
                'SELECT a.id, a.employee_id, a.seat_id, a.position_id
                 FROM hrms_employee_position_assignments a
                 LEFT JOIN hrms_users u ON u.id = a.employee_id
                 LEFT JOIN hrms_positions p ON p.id = a.position_id
                 LEFT JOIN hrms_position_seats s ON s.id = a.seat_id
                 WHERE a.brand_id = ? AND a.status = \'active\'
                   AND (
                     (u.id IS NOT NULL AND u.brand_id <> a.brand_id)
                     OR (p.id IS NOT NULL AND p.brand_id <> a.brand_id)
                     OR (s.id IS NOT NULL AND s.brand_id <> a.brand_id)
                   )',
                array($brandId)
            );
            foreach ($cross as $row) {
                $blockers[] = array(
                    'code' => 'CROSS_BRAND_ASSIGNMENT',
                    'message' => 'Assignment #' . (int) ($row['id'] ?? 0) . ' references cross-brand identity.',
                    'assignment_id' => (int) ($row['id'] ?? 0),
                );
            }

            $dupSeats = $this->organization->queryAll(
                'SELECT seat_id, COUNT(*) AS c
                 FROM hrms_employee_position_assignments
                 WHERE brand_id = ? AND status = \'active\' AND is_primary = 1
                 GROUP BY seat_id
                 HAVING c > 1',
                array($brandId)
            );
            foreach ($dupSeats as $row) {
                $blockers[] = array(
                    'code' => 'DUPLICATE_PRIMARY_SEAT',
                    'message' => 'Seat #' . (int) ($row['seat_id'] ?? 0) . ' has multiple active primary assignments.',
                    'seat_id' => (int) ($row['seat_id'] ?? 0),
                );
            }

            $dupEmp = $this->organization->queryAll(
                'SELECT employee_id, COUNT(*) AS c
                 FROM hrms_employee_position_assignments
                 WHERE brand_id = ? AND status = \'active\' AND is_primary = 1
                 GROUP BY employee_id
                 HAVING c > 1',
                array($brandId)
            );
            foreach ($dupEmp as $row) {
                $blockers[] = array(
                    'code' => 'DUPLICATE_PRIMARY_EMPLOYEE',
                    'message' => 'Employee #' . (int) ($row['employee_id'] ?? 0) . ' has multiple active primary assignments.',
                    'employee_id' => (int) ($row['employee_id'] ?? 0),
                );
            }
        }

        // Dedupe blockers by code+message
        $seen = array();
        $unique = array();
        foreach ($blockers as $b) {
            $k = ($b['code'] ?? '') . '|' . ($b['message'] ?? '');
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $unique[] = $b;
        }

        $status = empty($unique) ? 'READY' : 'NOT_READY';
        return array(
            'brand_id' => $brandId,
            'status' => $status,
            'ready' => $status === 'READY',
            'blockers' => $unique,
            'blocker_count' => count($unique),
            'employee_readiness' => $employeeReadiness,
            'checked_at' => date('c'),
        );
    }

    /**
     * Map employee to existing position/seat via assignment service.
     *
     * @param array $data
     * @return array
     */
    public function mapEmployee($brandId, array $data, int $actorEmployeeId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $employeeId = (int) ($data['employee_id'] ?? 0);
        $positionId = (int) ($data['position_id'] ?? 0);
        $seatId = (int) ($data['seat_id'] ?? 0);
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($employeeId <= 0 || $positionId <= 0 || $reason === '') {
            return array('success' => false, 'message' => 'employee_id, position_id, and reason are required.');
        }
        $pack = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($pack['found'])) {
            return array('success' => false, 'message' => (string) ($pack['message'] ?? 'Employee not in brand.'), 'code' => 'BRAND_ISOLATION');
        }
        if ($seatId <= 0) {
            $vacancies = $this->seats->listVacantSeats($brandId, array('position_id' => $positionId));
            if (empty($vacancies)) {
                return array('success' => false, 'message' => 'No vacant seat on position; adjust headcount or pick a seat.');
            }
            $seatId = (int) $vacancies[0]['id'];
        }

        $existing = $this->assignmentModel->findActivePrimaryForEmployee($brandId, $employeeId);
        if (!empty($existing['id'])) {
            $result = $this->assignments->correctPrimaryAssignment($brandId, array(
                'employee_id' => $employeeId,
                'position_id' => $positionId,
                'seat_id' => $seatId,
                'reason' => $reason,
                'assignment_type' => 'legacy_migration',
            ), $actorEmployeeId);
        } else {
            $result = $this->assignments->assignPrimary($brandId, array(
                'employee_id' => $employeeId,
                'position_id' => $positionId,
                'seat_id' => $seatId,
                'reason' => $reason,
                'assignment_type' => 'legacy_migration',
                'source_type' => 'reconciliation',
                'source_id' => $employeeId,
                'effective_from' => date('Y-m-d'),
            ), $actorEmployeeId);
        }
        if (empty($result['success'])) {
            return $result;
        }
        $this->audit($brandId, $actorEmployeeId, 'workforce.employee_mapping.resolved', $employeeId, $existing ?: null, $result, $reason);
        $this->audit($brandId, $actorEmployeeId, 'workforce.reconciliation.corrected', $employeeId, array('action' => 'map_employee'), $result, $reason);
        return array_merge($result, array('message' => 'Employee mapped to position/seat.'));
    }

    /**
     * Create missing position via PositionService only.
     *
     * @param array $data
     * @return array
     */
    public function createMissingPosition($brandId, array $data, int $actorEmployeeId): array
    {
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            return array('success' => false, 'message' => 'Reason is required.');
        }
        unset($data['brand_id']);
        $result = $this->positions->createPosition($brandId, $data, $actorEmployeeId);
        if (empty($result['success'])) {
            return $result;
        }
        $this->audit($brandId, $actorEmployeeId, 'workforce.reconciliation.corrected', (int) ($result['position_id'] ?? 0), null, $result, $reason);
        return $result;
    }

    /**
     * Adjust approved headcount via PositionService only.
     *
     * @return array
     */
    public function adjustHeadcount($brandId, int $positionId, int $approved, string $reason, int $actorEmployeeId): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return array('success' => false, 'message' => 'Reason is required.');
        }
        $result = $this->positions->adjustApprovedHeadcount($brandId, $positionId, $approved, $actorEmployeeId, $reason);
        if (empty($result['success'])) {
            return $result;
        }
        $this->audit($brandId, $actorEmployeeId, 'workforce.reconciliation.corrected', $positionId, array('action' => 'adjust_headcount'), $result, $reason);
        return $result;
    }

    /**
     * Accept exception for historical/non-current or otherwise approved unmapped employee.
     *
     * @return array
     */
    public function acceptException($brandId, int $employeeId, string $reason, int $actorEmployeeId, string $type = 'unmapped_employee'): array
    {
        $reason = trim($reason);
        if ($reason === '') {
            return array('success' => false, 'message' => 'Mandatory reason required to exclude/accept exception.');
        }
        $pack = $this->identity->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($pack['found'])) {
            return array('success' => false, 'message' => (string) ($pack['message'] ?? 'Employee not in brand.'), 'code' => 'BRAND_ISOLATION');
        }
        $before = $this->exceptions->findActive($brandId, $employeeId, $type);
        $result = $this->exceptions->accept($brandId, $employeeId, $type, $reason, $actorEmployeeId);
        if (empty($result['success'])) {
            return $result;
        }
        $this->audit($brandId, $actorEmployeeId, 'workforce.exception.accepted', $employeeId, $before ?: null, $result['exception'], $reason);
        $this->audit($brandId, $actorEmployeeId, 'workforce.reconciliation.corrected', $employeeId, array('action' => 'accept_exception'), $result['exception'], $reason);
        return array('success' => true, 'exception' => $result['exception'], 'message' => 'Exception accepted.');
    }

    /**
     * @return array
     */
    protected function listActiveEmployees($brandId): array
    {
        return $this->organization->queryAll(
            "SELECT id, department_id, designation_id, branch_id, display_name, employee_code, status, brand_id
             FROM hrms_users
             WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'
             ORDER BY id ASC",
            array($brandId)
        );
    }

    /**
     * @param array $assign
     * @return array
     */
    protected function validateAssignmentIntegrity($brandId, array $assign): array
    {
        $positionId = (int) ($assign['position_id'] ?? 0);
        $seatId = (int) ($assign['seat_id'] ?? 0);
        $position = $this->positions->positions()->getPosition($brandId, $positionId);
        if (empty($position['id'])) {
            return array('ok' => false, 'message' => 'Active assignment points to missing position.');
        }
        if (!in_array((string) ($position['status'] ?? ''), array('active', 'frozen'), true)) {
            return array('ok' => false, 'message' => 'Active assignment points to inactive/abolished position #' . $positionId);
        }
        $seat = $this->seats->getSeat($brandId, $seatId);
        if (empty($seat['id'])) {
            return array('ok' => false, 'message' => 'Active assignment points to missing seat.');
        }
        if ((int) ($seat['position_id'] ?? 0) !== $positionId) {
            return array('ok' => false, 'message' => 'Seat does not belong to assignment position.');
        }
        if (!in_array((string) ($seat['control_status'] ?? ''), array('active', 'frozen', 'future'), true)) {
            return array('ok' => false, 'message' => 'Active assignment points to abolished seat.');
        }
        return array('ok' => true);
    }

    /**
     * @param array $bootstrap
     * @param array $unmappedEmployees
     * @param array $exceptionMap
     * @return array
     */
    protected function mappingIssues($brandId, array $bootstrap, array $unmappedEmployees, array $exceptionMap): array
    {
        $issues = array();
        foreach ($bootstrap as $br) {
            $cls = (string) ($br['classification'] ?? '');
            if (in_array($cls, array('AUTO_MAPPED', 'SKIPPED'), true)) {
                continue;
            }
            $issues[] = array(
                'source' => 'bootstrap_review',
                'classification' => $cls,
                'employee_id' => (int) ($br['employee_id'] ?? 0) ?: null,
                'position_id' => (int) ($br['position_id'] ?? 0) ?: null,
                'message' => (string) ($br['message'] ?? ''),
                'review_id' => (int) ($br['id'] ?? 0),
                'resolvable' => in_array($cls, array('NEEDS_REVIEW', 'AMBIGUOUS', 'OVER_CAPACITY', 'NO_POSITION_MATCH'), true),
            );
        }
        foreach ($unmappedEmployees as $emp) {
            $eid = (int) ($emp['id'] ?? 0);
            if (isset($exceptionMap[$eid])) {
                continue;
            }
            $issues[] = array(
                'source' => 'active_employee',
                'classification' => 'EMPLOYEE_UNMAPPED',
                'employee_id' => $eid,
                'position_id' => null,
                'message' => 'Active employee without primary assignment.',
                'employee_name' => (string) ($emp['display_name'] ?? ''),
                'resolvable' => true,
            );
        }
        return $issues;
    }

    /**
     * @param mixed $old
     * @param mixed $new
     */
    protected function audit($brandId, int $actorEmployeeId, string $actionKey, int $recordId, $old, $new, string $reason): void
    {
        try {
            $newData = is_array($new) ? $new : array('value' => $new);
            if ($reason !== '') {
                $newData['_reason'] = $reason;
            }
            $this->organization->addAuditLogPublic(array(
                'brand_id' => $brandId,
                'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                'action_key' => $actionKey,
                'module_key' => 'employees.workforce',
                'record_table' => 'hrms_workforce_reconciliation',
                'record_id' => $recordId,
                'old_data' => $old,
                'new_data' => $newData,
            ));
        } catch (\Throwable $e) {
            // ignore
        }
    }
}
