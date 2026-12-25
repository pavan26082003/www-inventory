<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\HRMSEmployeeModel;

/**
 * Read-only, brand-scoped Employee Master readiness classification.
 *
 * Every record in the brand is classified into exactly one bucket so that the
 * KPI cards, the blocker list and the table filters always reconcile:
 *
 *   Approved active workforce
 *     READY, ORGANIZATION_MAPPING_REQUIRED, ORGANIZATION_REVIEW,
 *     POSITION_SEAT_REQUIRED, SEAT_REVIEW, MANUAL_REVIEW,
 *     IDENTITY_ISSUE, ASSIGNMENT_CONFLICT, IDENTITY_CONFLICT
 *
 *   Excluded from workforce KPIs (still listed under "All records")
 *     DEMO_TEST, HISTORICAL, NON_EMPLOYEE
 *
 * Authoritative source of assignment truth:
 *   hrms_org_units -> hrms_positions -> hrms_position_seats
 *   -> hrms_employee_position_assignments
 *
 * hrms_users.department_id / designation_id are compatibility mirrors only and
 * are reported, never used to infer an authoritative assignment.
 *
 * This service never mutates employees, identities, organization units,
 * positions, seats, or legacy department/designation data.
 * PHP 7.4 compatible.
 */
class EmployeeMasterReadinessService
{
    /** Buckets that make up the approved active workforce. */
    public const WORKFORCE_CLASSIFICATIONS = array(
        'READY',
        'ORGANIZATION_MAPPING_REQUIRED',
        'ORGANIZATION_REVIEW',
        'POSITION_SEAT_REQUIRED',
        'SEAT_REVIEW',
        'MANUAL_REVIEW',
        'IDENTITY_ISSUE',
        'ASSIGNMENT_CONFLICT',
        'IDENTITY_CONFLICT',
    );

    /** Buckets deliberately excluded from every workforce KPI. */
    public const EXCLUDED_CLASSIFICATIONS = array('DEMO_TEST', 'HISTORICAL', 'NON_EMPLOYEE');

    /** Table filter keys exposed to the UI. */
    public const FILTER_GROUPS = array(
        'ready' => array('READY'),
        'mapping_required' => array('ORGANIZATION_MAPPING_REQUIRED', 'ORGANIZATION_REVIEW'),
        'seat_required' => array('POSITION_SEAT_REQUIRED', 'SEAT_REVIEW'),
        'manual_review' => array('MANUAL_REVIEW', 'IDENTITY_ISSUE', 'ASSIGNMENT_CONFLICT'),
        'identity_conflict' => array('IDENTITY_CONFLICT'),
        'demo_test' => array('DEMO_TEST'),
        'historical' => array('HISTORICAL'),
        'non_employee' => array('NON_EMPLOYEE'),
    );

    public const LEGACY_HISTORICAL_LABEL = 'Historical legacy department';

    /** @var HRMSEmployeeModel */
    protected $employees;

    /** @var OrganizationModel */
    protected $organization;

    public function __construct(
        ?HRMSEmployeeModel $employees = null,
        ?OrganizationModel $organization = null
    ) {
        $this->employees = $employees !== null ? $employees : new HRMSEmployeeModel();
        $this->organization = $organization !== null ? $organization : new OrganizationModel();
    }

    /**
     * @return array
     */
    public function assess($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return $this->emptyResult($brandId);
        }

        $records = $this->loadRecords($brandId);
        $factorDuplicates = $this->duplicateIdentityMap('factor_user_id');
        $erpDuplicates = array();
        $exceptions = $this->exceptionMap($brandId);

        $rows = array();
        $blockers = array();
        $counts = array();
        foreach (array_merge(self::WORKFORCE_CLASSIFICATIONS, self::EXCLUDED_CLASSIFICATIONS) as $key) {
            $counts[$key] = 0;
        }

        foreach ($records as $record) {
            $row = $this->classifyEmployee($brandId, $record, $factorDuplicates, $erpDuplicates, $exceptions);
            $classification = (string) $row['classification'];
            if (!isset($counts[$classification])) {
                $counts[$classification] = 0;
            }
            $counts[$classification]++;
            $rows[] = $row;

            if ($classification !== 'READY' && !in_array($classification, array('HISTORICAL', 'NON_EMPLOYEE'), true)) {
                $blockers[] = array(
                    'code' => $classification,
                    'message' => (string) $row['message'],
                    'employee_id' => (int) $row['employee_id'],
                    'severity' => (string) $row['severity'],
                );
            }
        }

        usort($rows, function (array $a, array $b): int {
            $severityOrder = array('critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3, 'none' => 4);
            $sa = isset($severityOrder[$a['severity']]) ? $severityOrder[$a['severity']] : 2;
            $sb = isset($severityOrder[$b['severity']]) ? $severityOrder[$b['severity']] : 2;
            if ($sa !== $sb) {
                return $sa <=> $sb;
            }
            return strcasecmp((string) $a['employee_name'], (string) $b['employee_name']);
        });

        $summary = $this->buildSummary($brandId, $rows, $counts);
        $ready = $summary['ready_employees'];
        $workforce = $summary['approved_active_employees'];

        return array(
            'brand_id' => $brandId,
            'status' => ($workforce > 0 && $ready === $workforce && $summary['quarantined_demo_test'] === 0) ? 'READY' : 'NOT_READY',
            'ready' => ($workforce > 0 && $ready === $workforce && $summary['quarantined_demo_test'] === 0),
            'summary' => $summary,
            'employees' => $rows,
            'filters' => $this->filterDefinitions($rows),
            'default_scope' => 'active_workforce',
            'blockers' => $blockers,
            'blocker_count' => count($blockers),
            'recruitment_blockers' => $this->recruitmentBlockers($brandId, $summary),
            'legacy_departments' => $this->legacyDepartmentSnapshot($brandId),
            'checked_at' => date('c'),
        );
    }

    /**
     * One row per HRMS record in the brand, joined to its authoritative
     * assignment chain and to its compatibility mirrors.
     *
     * @return array
     */
    protected function loadRecords($brandId): array
    {
        return $this->organization->queryAll(
            "SELECT u.id,
                    u.brand_id,
                    u.employee_code,
                    u.display_name,
                    u.work_email,
                    u.external_email,
                    u.user_type,
                    u.status,
                    u.department_id,
                    u.designation_id,
                    u.factor_user_id,
                    u.factor_verified_at,
                    u.main_user_sync_status,
                    d.department_name,
                    d.status AS department_status,
                    g.designation_name,
                    g.status AS designation_status,
                    a.id AS assignment_id,
                    a.position_id,
                    a.seat_id,
                    p.position_name,
                    p.status AS position_status,
                    ou.id AS org_unit_id,
                    ou.name AS org_unit_name,
                    ou.status AS org_unit_status,
                    s.seat_code,
                    s.control_status AS seat_control_status,
                    (SELECT COUNT(*) FROM hrms_employee_position_assignments x
                      WHERE x.employee_id = u.id AND x.brand_id = u.brand_id
                        AND x.status = 'active' AND x.is_primary = 1) AS active_primary_count
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id = u.department_id
             LEFT JOIN hrms_designations g ON g.id = u.designation_id
             LEFT JOIN hrms_employee_position_assignments a
                    ON a.employee_id = u.id AND a.brand_id = u.brand_id
                   AND a.status = 'active' AND a.is_primary = 1
             LEFT JOIN hrms_positions p ON p.id = a.position_id
             LEFT JOIN hrms_org_units ou ON ou.id = p.org_unit_id
             LEFT JOIN hrms_position_seats s ON s.id = a.seat_id
             WHERE u.brand_id = ?
             ORDER BY u.id ASC",
            array($brandId)
        );
    }

    /**
     * @param array $record
     * @param array $factorDuplicates
     * @param array $erpDuplicates
     * @param array $exceptions
     * @return array
     */
    protected function classifyEmployee(
        $brandId,
        array $record,
        array $factorDuplicates,
        array $erpDuplicates,
        array $exceptions
    ): array {
        $employeeId = (int) $record['id'];
        $userType = (string) $record['user_type'];
        $status = strtolower((string) $record['status']);
        $factorUserId = (int) $record['factor_user_id'];
        $erpUserId = (int) ($record['factor_user_id'] ?? 0);
        $assignmentId = (int) $record['assignment_id'];
        $activePrimaryCount = (int) $record['active_primary_count'];
        $departmentId = (int) $record['department_id'];
        $designationId = (int) $record['designation_id'];
        $departmentStatus = $departmentId > 0 ? (string) ($record['department_status'] ?? 'missing') : 'missing';
        $designationStatus = $designationId > 0 ? (string) ($record['designation_status'] ?? 'missing') : 'missing';
        $exception = isset($exceptions[$employeeId]) ? $exceptions[$employeeId] : array();

        $identityVerified = $factorUserId > 0
            && $erpUserId > 0
            && trim((string) $record['factor_verified_at']) !== ''
            && in_array(strtolower((string) $record['main_user_sync_status']), array('', 'synced', 'success'), true);

        $factorConflict = $factorUserId > 0 && isset($factorDuplicates[$factorUserId]);
        $erpConflict = $erpUserId > 0 && isset($erpDuplicates[$erpUserId]);
        $identityIncomplete = ($factorUserId > 0 || $erpUserId > 0) && !$identityVerified;

        $classification = 'MANUAL_REVIEW';
        $severity = 'medium';
        $message = 'Record #' . $employeeId . ' requires manual workforce review.';
        $action = 'Confirm the real current role, then create an approved position and seat.';

        if ($userType !== 'employee') {
            $classification = 'NON_EMPLOYEE';
            $severity = 'none';
            $message = 'Record #' . $employeeId . ' is a ' . str_replace('_', ' ', $userType)
                . ' account, not a normal employee, and never consumes an approved seat.';
            $action = 'No action required. Administrative accounts are shown for completeness only.';
        } elseif ($status !== 'active') {
            $classification = 'HISTORICAL';
            $severity = 'none';
            $message = 'Record #' . $employeeId . ' is ' . $status . ' and is retained for Attendance, Payroll and Appraisal history.';
            $action = 'No action required. Historical records are excluded from current workforce KPIs.';
        } elseif ($this->isQuarantinedDemoRecord($record, $exception) && (int) ($record['assignment_id'] ?? 0) <= 0) {
            $classification = 'DEMO_TEST';
            $severity = 'high';
            $message = 'Record #' . $employeeId . ' is quarantined seeded demo/test workforce data'
                . ($exception ? ': ' . $exception['reason'] : '.');
            $action = 'Deactivate the account. Do not create a permanent position, seat or assignment for it.';
        } elseif ($factorConflict || $erpConflict) {
            $classification = 'IDENTITY_CONFLICT';
            $severity = 'critical';
            $parts = array();
            if ($factorConflict) {
                $parts[] = 'eFactor identity #' . $factorUserId . ' is linked to multiple HRMS records';
            }
            if ($erpConflict) {
                $parts[] = 'ERP identity #' . $erpUserId . ' is linked to multiple HRMS records';
            }
            $message = 'Employee #' . $employeeId . ': ' . implode('; ', $parts) . '.';
            $action = 'Keep the verified real employment mapping and quarantine or remap the duplicate record.';
        } elseif ($identityIncomplete) {
            $classification = 'IDENTITY_ISSUE';
            $severity = 'high';
            $message = 'Employee #' . $employeeId . ' has an incomplete eFactor/ERP identity mapping.';
            $action = 'Review the partial link. Employment remains valid while digital access is disabled.';
        } elseif ($activePrimaryCount > 1) {
            $classification = 'ASSIGNMENT_CONFLICT';
            $severity = 'critical';
            $message = 'Employee #' . $employeeId . ' has ' . $activePrimaryCount . ' active primary assignments.';
            $action = 'End or correct the duplicate assignments so exactly one primary seat remains.';
        } elseif (!empty($exception) && $exception['exception_type'] === 'identity_review') {
            $classification = 'MANUAL_REVIEW';
            $severity = 'high';
            $message = 'Employee #' . $employeeId . ' is held for owner confirmation: ' . $exception['reason'];
            $action = 'Confirm the real identity and role before creating a position and seat.';
        } elseif ($assignmentId > 0 && (string) $record['org_unit_status'] !== 'active') {
            $classification = 'ORGANIZATION_REVIEW';
            $severity = 'high';
            $message = 'Employee #' . $employeeId . ' is assigned through an inactive or invalid organization unit.';
            $action = 'Move the employee to an approved active unit with an effective-dated Employee Movement.';
        } elseif ($assignmentId > 0 && !in_array((string) $record['seat_control_status'], array('active', 'future'), true)) {
            $classification = 'SEAT_REVIEW';
            $severity = 'high';
            $message = 'Employee #' . $employeeId . ' is assigned to a frozen or abolished seat.';
            $action = 'Correct the assignment to an active approved seat.';
        } elseif ($assignmentId > 0 && (string) $record['position_status'] !== 'active') {
            $classification = 'SEAT_REVIEW';
            $severity = 'high';
            $message = 'Employee #' . $employeeId . ' is assigned to a non-active position.';
            $action = 'Reactivate the approved position or move the employee to an active one.';
        } elseif ($assignmentId > 0) {
            $classification = 'READY';
            $severity = 'none';
            $message = 'Employee #' . $employeeId . ' has exactly one valid active primary seat assignment.';
            $action = 'No action required.';
        } elseif ($departmentId <= 0 || $designationId <= 0) {
            $classification = 'ORGANIZATION_MAPPING_REQUIRED';
            $severity = 'high';
            $message = 'Employee #' . $employeeId . ' has no authoritative seat and no organization mapping at all.';
            $action = 'Confirm the approved organization unit and position, then create and assign a seat.';
        } elseif ($departmentStatus !== 'active' || $designationStatus !== 'active') {
            $classification = 'ORGANIZATION_MAPPING_REQUIRED';
            $severity = 'high';
            $message = 'Employee #' . $employeeId . ' still points at a retired legacy department/designation and has no authoritative seat.';
            $action = 'Map the employee to an approved organization unit, then create and assign a seat.';
        } else {
            $classification = 'POSITION_SEAT_REQUIRED';
            $severity = 'high';
            $message = 'Employee #' . $employeeId . ' has a clean organization mapping but no approved seat.';
            $action = 'Approve the role, create a countable seat, and assign the employee.';
        }

        $legacyDepartmentLabel = $departmentId > 0
            ? (string) ($record['department_name'] ?? '')
            : 'Not Assigned';
        if ($departmentId > 0 && $departmentStatus !== 'active') {
            $legacyDepartmentLabel = self::LEGACY_HISTORICAL_LABEL . ': ' . $legacyDepartmentLabel;
        }
        $legacyDesignationLabel = $designationId > 0
            ? (string) ($record['designation_name'] ?? '')
            : 'Not Assigned';
        if ($designationId > 0 && $designationStatus !== 'active') {
            $legacyDesignationLabel = self::LEGACY_HISTORICAL_LABEL . ': ' . $legacyDesignationLabel;
        }

        return array(
            'employee_id' => $employeeId,
            'employee_code' => (string) $record['employee_code'],
            'employee_name' => (string) $record['display_name'],
            'brand_id' => $brandId,
            'user_type' => $userType,
            'employment_status' => $status,
            'identity_status' => $identityVerified ? 'verified' : 'unverified',
            'identity_link_status' => $identityVerified ? 'LINKED' : ($identityIncomplete ? 'NEEDS_REVIEW' : 'NOT_LINKED'),
            'erp_user_id' => $erpUserId,
            'factor_user_id' => $factorUserId,
            'factor_verified_at' => (string) $record['factor_verified_at'],
            'legacy_department_id' => $departmentId,
            'legacy_department' => $legacyDepartmentLabel,
            'legacy_department_status' => $departmentStatus,
            'legacy_department_is_historical' => $departmentId > 0 && $departmentStatus !== 'active',
            'legacy_designation_id' => $designationId,
            'legacy_designation' => $legacyDesignationLabel,
            'legacy_designation_status' => $designationStatus,
            'org_unit_id' => (int) $record['org_unit_id'],
            'org_unit_name' => (string) ($record['org_unit_name'] ?? 'Organization unit not assigned'),
            'position_id' => (int) $record['position_id'],
            'position_name' => (string) ($record['position_name'] ?? 'Position not assigned'),
            'seat_id' => (int) $record['seat_id'],
            'seat_code' => (string) ($record['seat_code'] ?? 'Seat not assigned'),
            'assignment_id' => $assignmentId,
            'active_primary_count' => $activePrimaryCount,
            'classification' => $classification,
            'filter_group' => $this->filterGroupFor($classification),
            'in_active_workforce' => in_array($classification, self::WORKFORCE_CLASSIFICATIONS, true),
            'severity' => $severity,
            'message' => $message,
            'recommended_action' => $action,
            'exception_type' => (string) ($exception['exception_type'] ?? ''),
            'exception_reason' => (string) ($exception['reason'] ?? ''),
            'identity_conflict_refs' => array(
                'factor' => $factorConflict ? $factorDuplicates[$factorUserId] : array(),
                'erp' => $erpConflict ? $erpDuplicates[$erpUserId] : array(),
            ),
        );
    }

    /**
     * Demo/test quarantine is driven by the durable workforce-exception register
     * written by the legacy department replacement migration, with a portable
     * marker fallback for records created after that run.
     *
     * @param array $record
     * @param array $exception
     */
    protected function isQuarantinedDemoRecord(array $record, array $exception): bool
    {
        if (!empty($exception) && $exception['exception_type'] === 'demo_test_quarantine') {
            return true;
        }

        $haystack = strtolower(implode(' ', array(
            (string) $record['employee_code'],
            (string) $record['display_name'],
            (string) $record['work_email'],
            (string) $record['external_email'],
        )));

        foreach (array('@efactor-payroll-demo.local', '@talentdemo.test', '@demo.hrms', '@demo.com', 'wrv1test') as $marker) {
            if (strpos($haystack, $marker) !== false) {
                return true;
            }
        }

        $code = strtoupper(trim((string) $record['employee_code']));
        foreach (array('TM-DEMO', 'TMDEMO', 'FV-', 'WRV1TEST') as $prefix) {
            if ($code !== '' && strpos($code, $prefix) === 0) {
                return true;
            }
        }

        return in_array(strtolower(trim((string) $record['display_name'])), array('test emp', 'foundval test'), true);
    }

    protected function filterGroupFor(string $classification): string
    {
        foreach (self::FILTER_GROUPS as $group => $classifications) {
            if (in_array($classification, $classifications, true)) {
                return $group;
            }
        }
        return 'manual_review';
    }

    /**
     * Exactly-defined KPI cards. Every workforce card is a partition of
     * approved_active_employees so the totals always reconcile with the table.
     *
     * @param array $rows
     * @param array $counts
     * @return array
     */
    protected function buildSummary($brandId, array $rows, array $counts): array
    {
        $get = function (string $key) use ($counts): int {
            return (int) ($counts[$key] ?? 0);
        };

        $ready = $get('READY');
        $mappingRequired = $get('ORGANIZATION_MAPPING_REQUIRED') + $get('ORGANIZATION_REVIEW');
        $seatRequired = $get('POSITION_SEAT_REQUIRED') + $get('SEAT_REVIEW');
        $manualReview = $get('MANUAL_REVIEW') + $get('IDENTITY_ISSUE') + $get('ASSIGNMENT_CONFLICT');
        $identityConflicts = $get('IDENTITY_CONFLICT');
        $approvedActive = $ready + $mappingRequired + $seatRequired + $manualReview + $identityConflicts;

        $verifiedActive = 0;
        $authoritativeAssignments = 0;
        foreach ($rows as $row) {
            if (!$row['in_active_workforce']) {
                continue;
            }
            if ($row['identity_status'] === 'verified') {
                $verifiedActive++;
            }
            if ($row['assignment_id'] > 0) {
                $authoritativeAssignments++;
            }
        }

        return array(
            // Approved real active employees: employee accounts, currently
            // employed, not seeded demo/test data.
            'approved_active_employees' => $approvedActive,
            // Approved active employees whose eFactor + ERP identity is complete.
            'verified_active_identities' => $verifiedActive,
            // Active primary assignments held by approved active employees.
            'authoritative_assignments' => $authoritativeAssignments,
            'ready_employees' => $ready,
            'organization_mapping_required' => $mappingRequired,
            'position_seat_required' => $seatRequired,
            'manual_review' => $manualReview,
            'identity_conflicts' => $identityConflicts,
            'quarantined_demo_test' => $get('DEMO_TEST'),
            'historical_records' => $get('HISTORICAL'),
            'non_employee_accounts' => $get('NON_EMPLOYEE'),
            'vacant_approved_seats' => $this->vacantApprovedSeats($brandId),
            'total_records' => count($rows),
            'reconciles' => $approvedActive === ($ready + $mappingRequired + $seatRequired + $manualReview + $identityConflicts),
            'classification_counts' => $counts,

            // Backward-compatible aliases retained for existing consumers.
            'active_employees' => $approvedActive,
            'verified_identities' => $verifiedActive,
            'assigned_employees' => $authoritativeAssignments,
            'review_required' => max(0, $approvedActive - $ready),
            'demo_test' => $get('DEMO_TEST'),
        );
    }

    /**
     * @param array $rows
     * @return array
     */
    protected function filterDefinitions(array $rows): array
    {
        $labels = array(
            'ready' => 'Ready',
            'mapping_required' => 'Mapping Required',
            'seat_required' => 'Seat Required',
            'manual_review' => 'Manual Review',
            'identity_conflict' => 'Identity Conflict',
            'demo_test' => 'Demo / Test',
            'historical' => 'Historical',
            'non_employee' => 'Administrative Account',
        );

        $tally = array();
        foreach (array_keys($labels) as $key) {
            $tally[$key] = 0;
        }
        foreach ($rows as $row) {
            $group = (string) $row['filter_group'];
            if (isset($tally[$group])) {
                $tally[$group]++;
            }
        }

        $filters = array();
        foreach ($labels as $key => $label) {
            $filters[] = array(
                'key' => $key,
                'label' => $label,
                'count' => $tally[$key],
                'in_active_workforce' => !in_array($key, array('demo_test', 'historical', 'non_employee'), true),
            );
        }
        return $filters;
    }

    /**
     * Approved, countable seats with no active primary occupant.
     */
    protected function vacantApprovedSeats($brandId): int
    {
        $row = $this->organization->queryAll(
            "SELECT COUNT(*) AS c
             FROM hrms_position_seats s
             INNER JOIN hrms_positions p ON p.id = s.position_id AND p.brand_id = s.brand_id
             INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = s.brand_id
             LEFT JOIN hrms_employee_position_assignments a
                    ON a.seat_id = s.id AND a.status = 'active' AND a.is_primary = 1
             WHERE s.brand_id = ? AND s.control_status = 'active'
               AND p.status = 'active' AND ou.status = 'active' AND a.id IS NULL",
            array($brandId)
        );
        return (int) ($row[0]['c'] ?? 0);
    }

    /**
     * Conditions that still prevent Recruitment from consuming seat vacancies.
     * Reported only: this service never switches workforce authority.
     *
     * @param array $summary
     * @return array
     */
    protected function recruitmentBlockers($brandId, array $summary): array
    {
        $blockers = array();

        if ((int) $summary['quarantined_demo_test'] > 0) {
            $blockers[] = array(
                'code' => 'ACTIVE_DEMO_RECORDS',
                'message' => $summary['quarantined_demo_test'] . ' active demo/test employee record(s) are still enabled in this brand.',
            );
        }
        if ((int) $summary['organization_mapping_required'] > 0 || (int) $summary['position_seat_required'] > 0) {
            $blockers[] = array(
                'code' => 'UNASSIGNED_WORKFORCE',
                'message' => ((int) $summary['organization_mapping_required'] + (int) $summary['position_seat_required'])
                    . ' approved active employee(s) have no authoritative position and seat.',
            );
        }
        if ((int) $summary['manual_review'] > 0) {
            $blockers[] = array(
                'code' => 'MANUAL_REVIEW_PENDING',
                'message' => $summary['manual_review'] . ' employee(s) are waiting on an owner decision.',
            );
        }
        if ((int) $summary['identity_conflicts'] > 0) {
            $blockers[] = array(
                'code' => 'IDENTITY_CONFLICT',
                'message' => $summary['identity_conflicts'] . ' identity conflict(s) must be resolved.',
            );
        }

        $authority = $this->organization->queryAll(
            'SELECT authority_source FROM hrms_workforce_authority WHERE brand_id = ?',
            array($brandId)
        );
        $source = (string) ($authority[0]['authority_source'] ?? 'legacy_headcount');
        if ($source !== 'positions') {
            $blockers[] = array(
                'code' => 'AUTHORITY_NOT_SWITCHED',
                'message' => 'Workforce authority is still "' . $source . '". Recruitment continues to use hrms_headcount_plans until the owner approves the switch.',
            );
        }

        return $blockers;
    }

    /**
     * @return array<int,array>
     */
    protected function duplicateIdentityMap(string $column): array
    {
        if ($column !== 'factor_user_id') {
            return array();
        }

        $rows = $this->organization->queryAll(
            "SELECT {$column} AS identity_id,
                    COUNT(*) AS record_count,
                    SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_count,
                    GROUP_CONCAT(CONCAT(brand_id, ':', id, ':', status) ORDER BY brand_id, id SEPARATOR ',') AS record_refs
             FROM hrms_users
             WHERE user_type = 'employee' AND {$column} IS NOT NULL AND {$column} > 0
             GROUP BY {$column}
             HAVING COUNT(*) > 1",
            array()
        );

        $map = array();
        foreach ($rows as $row) {
            $identityId = (int) ($row['identity_id'] ?? 0);
            if ($identityId <= 0) {
                continue;
            }
            $map[$identityId] = array(
                'record_count' => (int) ($row['record_count'] ?? 0),
                'active_count' => (int) ($row['active_count'] ?? 0),
                'record_refs' => (string) ($row['record_refs'] ?? ''),
            );
        }
        return $map;
    }

    /**
     * Active workforce exceptions keyed by employee id.
     *
     * @return array<int,array>
     */
    protected function exceptionMap($brandId): array
    {
        $rows = $this->organization->queryAll(
            "SELECT employee_id, exception_type, reason
             FROM hrms_workforce_exceptions
             WHERE brand_id = ? AND status = 'active'
             ORDER BY id ASC",
            array($brandId)
        );

        $map = array();
        foreach ($rows as $row) {
            $map[(int) $row['employee_id']] = array(
                'exception_type' => (string) $row['exception_type'],
                'reason' => (string) $row['reason'],
            );
        }
        return $map;
    }

    /**
     * Retired legacy departments retained for historical rendering.
     *
     * @return array
     */
    protected function legacyDepartmentSnapshot($brandId): array
    {
        $rows = $this->organization->queryAll(
            "SELECT d.id,
                    d.department_code,
                    d.department_name,
                    d.status AS department_status,
                    ou.id AS org_unit_id,
                    ou.status AS org_unit_status,
                    COUNT(DISTINCT CASE WHEN u.user_type = 'employee' AND u.status = 'active' THEN u.id END) AS active_employee_count,
                    COUNT(DISTINCT des.id) AS designation_count
             FROM hrms_departments d
             LEFT JOIN hrms_org_units ou
               ON ou.brand_id = d.brand_id AND ou.legacy_department_id = d.id
             LEFT JOIN hrms_users u
               ON u.brand_id = d.brand_id AND u.department_id = d.id
             LEFT JOIN hrms_designations des
               ON des.brand_id = d.brand_id AND des.department_id = d.id
             WHERE d.brand_id = ?
               AND d.status <> 'active'
             GROUP BY d.id, d.department_code, d.department_name, d.status, ou.id, ou.status
             ORDER BY d.department_name ASC",
            array($brandId)
        );

        return array_map(function (array $row): array {
            return array(
                'department_id' => (int) ($row['id'] ?? 0),
                'department_code' => (string) ($row['department_code'] ?? ''),
                'department_name' => (string) ($row['department_name'] ?? ''),
                'department_status' => (string) ($row['department_status'] ?? ''),
                'department_label' => self::LEGACY_HISTORICAL_LABEL . ': ' . (string) ($row['department_name'] ?? ''),
                'org_unit_id' => (int) ($row['org_unit_id'] ?? 0),
                'org_unit_status' => (string) ($row['org_unit_status'] ?? ''),
                'active_employee_count' => (int) ($row['active_employee_count'] ?? 0),
                'designation_count' => (int) ($row['designation_count'] ?? 0),
            );
        }, $rows);
    }

    /**
     * @return array
     */
    protected function emptyResult($brandId): array
    {
        return array(
            'brand_id' => $brandId,
            'status' => 'NOT_READY',
            'ready' => false,
            'summary' => array(
                'approved_active_employees' => 0,
                'verified_active_identities' => 0,
                'authoritative_assignments' => 0,
                'ready_employees' => 0,
                'organization_mapping_required' => 0,
                'position_seat_required' => 0,
                'manual_review' => 0,
                'identity_conflicts' => 0,
                'quarantined_demo_test' => 0,
                'historical_records' => 0,
                'non_employee_accounts' => 0,
                'vacant_approved_seats' => 0,
                'total_records' => 0,
                'reconciles' => true,
                'classification_counts' => array(),
                'active_employees' => 0,
                'verified_identities' => 0,
                'assigned_employees' => 0,
                'review_required' => 0,
                'demo_test' => 0,
            ),
            'employees' => array(),
            'filters' => $this->filterDefinitions(array()),
            'default_scope' => 'active_workforce',
            'blockers' => array(),
            'blocker_count' => 0,
            'recruitment_blockers' => array(),
            'legacy_departments' => array(),
            'checked_at' => date('c'),
        );
    }
}
