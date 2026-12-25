<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\EmployeeAssignmentModel;
use App\Models\HRMS\Employees\EmployeeBaseModel;
use App\Models\HRMS\Employees\OrgUnitModel;
use App\Models\HRMS\Employees\PositionModel;
use App\Models\HRMS\Employees\PositionSeatModel;

/**
 * Owner-authorized Artic Fox (brand_id=1) organization cutover.
 * Idempotent. Dry-run safe. Does not recreate employees or alter identity IDs.
 * PHP 7.4 compatible.
 */
class ArcticFoxOrgCutoverService
{
    public const BRAND_ID = 1;
    public const COMPANY_HEAD_USER_ID = 1;
    public const REASON = 'Arctic Fox IoT organization cutover';
    public const BRAND_DISPLAY_NAME = 'Arctic Fox IoT Technologies';

    /** @var EmployeeBaseModel */
    protected $db;

    /** @var OrgUnitModel */
    protected $units;

    /** @var PositionModel */
    protected $positions;

    /** @var PositionSeatModel */
    protected $seats;

    /** @var EmployeeAssignmentModel */
    protected $assignments;

    /** @var EmployeeAssignmentService */
    protected $assignmentService;

    public function __construct(
        ?EmployeeBaseModel $db = null,
        ?OrgUnitModel $units = null,
        ?PositionModel $positions = null,
        ?PositionSeatModel $seats = null,
        ?EmployeeAssignmentModel $assignments = null,
        ?EmployeeAssignmentService $assignmentService = null
    ) {
        $this->db = $db !== null ? $db : new EmployeeBaseModel();
        $this->units = $units !== null ? $units : new OrgUnitModel();
        $this->positions = $positions !== null ? $positions : new PositionModel();
        $this->seats = $seats !== null ? $seats : new PositionSeatModel();
        $this->assignments = $assignments !== null ? $assignments : new EmployeeAssignmentModel();
        $this->assignmentService = $assignmentService !== null ? $assignmentService : new EmployeeAssignmentService();
    }

    /**
     * Approved mapping source of truth for this cutover (not hardcoded in UI).
     *
     * @return array
     */
    public function approvedMappings(): array
    {
        return array(
            array(
                'employee_id' => 90,
                'unit_code' => 'AF-CORP',
                'unit_name' => 'Corporate Services',
                'position_code' => 'AF-CORP-PAC',
                'position_name' => 'People & Administration Coordinator',
                'designation_name' => 'People & Administration Coordinator',
                'legacy_department_name' => 'Administration',
            ),
            array(
                'employee_id' => 92,
                'unit_code' => 'AF-OPS',
                'unit_name' => 'Operations & Supply Chain',
                'position_code' => 'AF-OPS-OTL',
                'position_name' => 'Operations Team Lead',
                'designation_name' => 'Operations Team Lead',
                'legacy_department_name' => 'Production',
            ),
            array(
                'employee_id' => 93,
                'unit_code' => 'AF-PE',
                'unit_name' => 'Product & Engineering',
                'position_code' => 'AF-PE-IOTSE',
                'position_name' => 'IoT Software Engineer',
                'designation_name' => 'IoT Software Engineer',
                'legacy_department_name' => 'Engineering',
            ),
            array(
                'employee_id' => 94,
                'unit_code' => 'AF-CSOL',
                'unit_name' => 'Customer Solutions',
                'position_code' => 'AF-CSOL-FE',
                'position_name' => 'Field Employee',
                'designation_name' => 'Field Employee',
                'legacy_department_name' => 'Warehouse',
            ),
        );
    }

    /**
     * @return array
     */
    public function run(bool $dryRun = true, int $actorUserId = 1): array
    {
        $before = $this->reconcileTotals();
        $validation = $this->validateEmployees();
        if (empty($validation['ok'])) {
            return array(
                'success' => false,
                'dry_run' => $dryRun,
                'message' => (string) ($validation['message'] ?? 'Validation failed.'),
                'validation' => $validation,
                'before' => $before,
                'after' => $before,
            );
        }

        $plan = array(
            'brand_display_name' => self::BRAND_DISPLAY_NAME,
            'schema' => array('ensure_org_status_planned'),
            'units' => array(
                array('code' => 'AF-IOT', 'name' => self::BRAND_DISPLAY_NAME, 'unit_type' => 'company', 'status' => 'active', 'sort_order' => 0, 'parent_code' => null),
                array('code' => 'AF-EXEC', 'name' => 'Executive Office', 'unit_type' => 'division', 'status' => 'active', 'sort_order' => 10, 'parent_code' => 'AF-IOT'),
                array('code' => 'AF-PE', 'name' => 'Product & Engineering', 'unit_type' => 'division', 'status' => 'active', 'sort_order' => 20, 'parent_code' => 'AF-IOT'),
                array('code' => 'AF-OPS', 'name' => 'Operations & Supply Chain', 'unit_type' => 'division', 'status' => 'active', 'sort_order' => 30, 'parent_code' => 'AF-IOT'),
                array('code' => 'AF-CSOL', 'name' => 'Customer Solutions', 'unit_type' => 'division', 'status' => 'active', 'sort_order' => 40, 'parent_code' => 'AF-IOT'),
                array('code' => 'AF-CORP', 'name' => 'Corporate Services', 'unit_type' => 'division', 'status' => 'active', 'sort_order' => 50, 'parent_code' => 'AF-IOT'),
                array('code' => 'AF-SALES', 'name' => 'Sales & Marketing', 'unit_type' => 'division', 'status' => 'planned', 'sort_order' => 60, 'parent_code' => 'AF-IOT'),
            ),
            'mappings' => $this->approvedMappings(),
            'company_head_user_id' => self::COMPANY_HEAD_USER_ID,
            'reason' => self::REASON,
        );

        if ($dryRun) {
            return array(
                'success' => true,
                'dry_run' => true,
                'message' => 'Dry-run passed. No data was written.',
                'validation' => $validation,
                'plan' => $plan,
                'before' => $before,
                'after' => $before,
                'levi_field_check' => $this->leviFieldSnapshot(),
            );
        }

        // ENUM ALTER auto-commits in MySQL — run before the cutover transaction.
        $this->ensurePlannedStatusEnum();

        if (!$this->db->beginTransaction()) {
            return array(
                'success' => false,
                'dry_run' => false,
                'message' => 'Unable to begin database transaction.',
                'before' => $before,
            );
        }

        $log = array('schema: org unit status includes planned');
        try {
            $this->db->executeStatementPublic(
                'UPDATE ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.brands SET brand_name = ?, updated_at = NOW() WHERE id = ? LIMIT 1',
                array(self::BRAND_DISPLAY_NAME, self::BRAND_ID)
            );
            $log[] = 'brand_name updated to ' . self::BRAND_DISPLAY_NAME;

            // Clear legacy_department_id on non-AF units that will conflict with remapping.
            foreach ($this->approvedMappings() as $map) {
                $dept = $this->findDepartmentByName($map['legacy_department_name']);
                if (!empty($dept['id'])) {
                    $this->db->executeStatementPublic(
                        'UPDATE hrms_org_units SET legacy_department_id = NULL, updated_at = NOW()
                         WHERE brand_id = ? AND legacy_department_id = ? AND code NOT LIKE ?',
                        array(self::BRAND_ID, (int) $dept['id'], 'AF-%')
                    );
                }
            }

            $unitIds = array();
            foreach ($plan['units'] as $spec) {
                $parentId = null;
                if (!empty($spec['parent_code'])) {
                    $parentId = isset($unitIds[$spec['parent_code']]) ? (int) $unitIds[$spec['parent_code']] : 0;
                    if ($parentId <= 0) {
                        throw new \RuntimeException('Parent unit missing for ' . $spec['code']);
                    }
                }
                $legacyDeptId = null;
                foreach ($this->approvedMappings() as $map) {
                    if ($map['unit_code'] === $spec['code']) {
                        $dept = $this->findDepartmentByName($map['legacy_department_name']);
                        $legacyDeptId = !empty($dept['id']) ? (int) $dept['id'] : null;
                        break;
                    }
                }
                $headId = null;
                if (in_array($spec['code'], array('AF-IOT', 'AF-EXEC'), true)) {
                    $headId = self::COMPANY_HEAD_USER_ID;
                }
                $unitIds[$spec['code']] = $this->upsertUnit($spec, $parentId, $legacyDeptId, $headId);
                $log[] = 'unit upsert ' . $spec['code'] . ' => ' . $unitIds[$spec['code']];
            }

            // Deactivate non-approved active units (keep history).
            $keepCodes = array_keys($unitIds);
            $allUnits = $this->units->listUnits(self::BRAND_ID, array());
            foreach ($allUnits as $unit) {
                $code = (string) ($unit['code'] ?? '');
                if (in_array($code, $keepCodes, true)) {
                    continue;
                }
                if ((string) ($unit['status'] ?? '') === 'inactive') {
                    continue;
                }
                $this->units->updateUnit(self::BRAND_ID, (int) $unit['id'], array(
                    'status' => 'inactive',
                    'updated_at' => date('Y-m-d H:i:s'),
                    'updated_by_user_id' => $actorUserId,
                ));
                $log[] = 'deactivated legacy unit ' . $code;
            }

            $assignmentResults = array();
            foreach ($this->approvedMappings() as $map) {
                $unitId = (int) ($unitIds[$map['unit_code']] ?? 0);
                if ($unitId <= 0) {
                    throw new \RuntimeException('Missing org unit for ' . $map['unit_code']);
                }
                $desigId = $this->ensureDesignation($map['designation_name'], $map['legacy_department_name']);
                $positionId = $this->upsertPosition($map, $unitId, $desigId, $actorUserId);
                $seatId = $this->ensureSingleActiveSeat($positionId, $map['position_code'], $actorUserId);
                $assign = $this->ensurePrimaryAssignment((int) $map['employee_id'], $positionId, $seatId, $actorUserId);
                if (empty($assign['success'])) {
                    throw new \RuntimeException(
                        'Assignment failed for employee ' . $map['employee_id'] . ': ' . (string) ($assign['message'] ?? 'unknown')
                    );
                }
                $assignmentResults[] = array(
                    'employee_id' => (int) $map['employee_id'],
                    'unit_code' => $map['unit_code'],
                    'position_code' => $map['position_code'],
                    'position_id' => $positionId,
                    'seat_id' => $seatId,
                    'assignment' => $assign,
                );
                $log[] = 'assigned employee ' . $map['employee_id'] . ' to ' . $map['position_code'];
            }

            // Quarantine non-cutover active vacancies: freeze/abolish vacant seats on other active positions.
            $this->quarantineNonCutoverVacancies(array_column($assignmentResults, 'position_id'), $actorUserId, $log);

            if (!$this->db->commitTransaction()) {
                throw new \RuntimeException('Commit failed.');
            }
        } catch (\Throwable $e) {
            $this->db->rollbackTransaction();
            return array(
                'success' => false,
                'dry_run' => false,
                'message' => 'Cutover rolled back: ' . $e->getMessage(),
                'log' => $log,
                'before' => $before,
                'after' => $this->reconcileTotals(),
                'levi_field_check' => $this->leviFieldSnapshot(),
            );
        }

        $after = $this->reconcileTotals();
        return array(
            'success' => true,
            'dry_run' => false,
            'message' => 'Arctic Fox IoT organization cutover applied.',
            'validation' => $validation,
            'plan' => $plan,
            'log' => $log,
            'assignments' => isset($assignmentResults) ? $assignmentResults : array(),
            'before' => $before,
            'after' => $after,
            'levi_field_check' => $this->leviFieldSnapshot(),
            'praful_company_head' => $this->companyHeadSnapshot(),
        );
    }

    /**
     * @return array
     */
    public function validateEmployees(): array
    {
        $errors = array();
        $rows = array();
        foreach ($this->approvedMappings() as $map) {
            $id = (int) $map['employee_id'];
            $emp = $this->db->queryOne(
                'SELECT id, brand_id, user_type, status, employee_code, display_name,
                        factor_user_id, factor_verified_at, main_user_sync_status
                 FROM hrms_users WHERE id = ? LIMIT 1',
                array($id)
            );
            if (empty($emp['id'])) {
                $errors[] = 'Employee ' . $id . ' not found.';
                continue;
            }
            if (\App\Services\HRMS\FactorOrganizationKey::id($emp['brand_id'] ?? '') !== self::BRAND_ID) {
                $errors[] = 'Employee ' . $id . ' is not brand_id=1.';
            }
            if ((string) ($emp['user_type'] ?? '') !== 'employee') {
                $errors[] = 'Employee ' . $id . ' is not user_type=employee.';
            }
            if ((string) ($emp['status'] ?? '') !== 'active') {
                $errors[] = 'Employee ' . $id . ' is not active.';
            }
            $rows[] = $emp;
        }

        // Explicitly exclude Balaji (41) from this cutover.
        $balaji = $this->db->queryOne('SELECT id, display_name FROM hrms_users WHERE id = 41 AND brand_id = 1 LIMIT 1', array());
        $praful = $this->db->queryOne(
            'SELECT id, display_name, user_type, factor_user_id FROM hrms_users WHERE id = 1 AND brand_id = 1 LIMIT 1',
            array()
        );
        if (empty($praful['id']) || (string) ($praful['user_type'] ?? '') !== 'brand_admin') {
            $errors[] = 'Praful Shah brand_admin (id=1) missing or wrong type.';
        }

        return array(
            'ok' => empty($errors),
            'message' => empty($errors) ? 'Employees validated.' : implode(' ', $errors),
            'errors' => $errors,
            'employees' => $rows,
            'excluded_balaji' => $balaji,
            'company_head' => $praful,
        );
    }

    /**
     * @return array
     */
    public function reconcileTotals(): array
    {
        $brandId = self::BRAND_ID;
        $approvedIds = array(90, 92, 93, 94);
        $activeUnitsWithPeople = $this->db->queryOne(
            'SELECT COUNT(DISTINCT p.org_unit_id) AS c
             FROM hrms_employee_position_assignments a
             INNER JOIN hrms_positions p ON p.id = a.position_id AND p.brand_id = a.brand_id
             INNER JOIN hrms_org_units u ON u.id = p.org_unit_id AND u.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.status = \'active\' AND a.is_primary = 1
               AND p.status = \'active\' AND u.status = \'active\'
               AND a.employee_id IN (90,92,93,94)',
            array($brandId)
        );
        $activePositions = $this->db->queryOne(
            'SELECT COUNT(*) AS c FROM hrms_positions
             WHERE brand_id = ? AND status = \'active\' AND position_code LIKE \'AF-%\'',
            array($brandId)
        );
        $approvedSeats = $this->db->queryOne(
            'SELECT COUNT(*) AS c FROM hrms_position_seats s
             INNER JOIN hrms_positions p ON p.id = s.position_id AND p.brand_id = s.brand_id
             WHERE s.brand_id = ? AND p.position_code LIKE \'AF-%\' AND s.control_status = \'active\'',
            array($brandId)
        );
        $filled = $this->db->queryOne(
            'SELECT COUNT(DISTINCT s.id) AS c
             FROM hrms_position_seats s
             INNER JOIN hrms_positions p ON p.id = s.position_id AND p.brand_id = s.brand_id
             INNER JOIN hrms_employee_position_assignments a
               ON a.seat_id = s.id AND a.brand_id = s.brand_id AND a.status = \'active\' AND a.is_primary = 1
             WHERE s.brand_id = ? AND p.position_code LIKE \'AF-%\' AND s.control_status = \'active\'',
            array($brandId)
        );
        $vacant = $this->db->queryOne(
            'SELECT COUNT(*) AS c
             FROM hrms_position_seats s
             INNER JOIN hrms_positions p ON p.id = s.position_id AND p.brand_id = s.brand_id
             INNER JOIN hrms_org_units u ON u.id = p.org_unit_id AND u.brand_id = p.brand_id
             LEFT JOIN hrms_employee_position_assignments a
               ON a.seat_id = s.id AND a.brand_id = s.brand_id AND a.status = \'active\' AND a.is_primary = 1
             WHERE s.brand_id = ?
               AND s.control_status = \'active\'
               AND p.status = \'active\'
               AND u.status = \'active\'
               AND a.id IS NULL',
            array($brandId)
        );
        $withoutPrimary = array();
        $dupPrimary = 0;
        foreach ($approvedIds as $eid) {
            $rows = $this->db->queryAll(
                'SELECT id FROM hrms_employee_position_assignments
                 WHERE brand_id = ? AND employee_id = ? AND status = \'active\' AND is_primary = 1',
                array($brandId, $eid)
            );
            $n = count($rows);
            if ($n === 0) {
                $withoutPrimary[] = $eid;
            }
            if ($n > 1) {
                $dupPrimary += ($n - 1);
            }
        }

        return array(
            'active_approved_units_with_employees' => (int) ($activeUnitsWithPeople['c'] ?? 0),
            'active_employee_positions_af' => (int) ($activePositions['c'] ?? 0),
            'approved_employee_seats_af' => (int) ($approvedSeats['c'] ?? 0),
            'filled_seats_af' => (int) ($filled['c'] ?? 0),
            'vacant_recruitable_seats' => (int) ($vacant['c'] ?? 0),
            'approved_employees_without_primary' => $withoutPrimary,
            'duplicate_active_primary_count' => $dupPrimary,
            'brand_name' => (string) (($this->db->queryOne('SELECT brand_name FROM ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.brands WHERE id = ?', array($brandId))['brand_name']) ?? ''),
        );
    }

    /**
     * @return array
     */
    public function leviFieldSnapshot(): array
    {
        $profile = $this->db->queryOne(
            'SELECT id, profile_type, profile_name, status, effective_from
             FROM hrms_employee_attendance_profiles
             WHERE user_id = 94 AND profile_type = \'field_work\'
             ORDER BY id DESC LIMIT 1',
            array()
        );
        $assignCount = $this->db->queryOne(
            'SELECT COUNT(*) AS c FROM hrms_field_assignments WHERE employee_user_id = 94',
            array()
        );
        $identity = $this->db->queryOne(
            'SELECT id, employee_code, display_name, factor_user_id, brand_id, user_type, status
             FROM hrms_users WHERE id = 94 LIMIT 1',
            array()
        );
        $seat = $this->db->queryOne(
            'SELECT a.id AS assignment_id, p.position_name, p.position_code, ou.name AS org_unit_name, s.seat_code
             FROM hrms_employee_position_assignments a
             INNER JOIN hrms_positions p ON p.id = a.position_id
             INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id
             INNER JOIN hrms_position_seats s ON s.id = a.seat_id
             WHERE a.brand_id = 1 AND a.employee_id = 94 AND a.status = \'active\' AND a.is_primary = 1
             LIMIT 1',
            array()
        );
        return array(
            'identity' => $identity,
            'field_work_profile' => $profile,
            'field_assignment_count' => (int) ($assignCount['c'] ?? 0),
            'org_assignment' => $seat,
            'ok' => !empty($profile['id'])
                && (string) ($profile['status'] ?? '') === 'active'
                && (int) ($identity['id'] ?? 0) === 94
                && (int) ($identity['factor_user_id'] ?? 0) > 0
                && (int) ($identity['factor_user_id'] ?? 0) > 0,
        );
    }

    /**
     * @return array
     */
    public function companyHeadSnapshot(): array
    {
        $company = $this->db->queryOne(
            'SELECT id, code, name, unit_type, status, head_employee_id FROM hrms_org_units
             WHERE brand_id = 1 AND code = \'AF-IOT\' LIMIT 1',
            array()
        );
        $exec = $this->db->queryOne(
            'SELECT id, code, name, unit_type, status, head_employee_id FROM hrms_org_units
             WHERE brand_id = 1 AND code = \'AF-EXEC\' LIMIT 1',
            array()
        );
        $praful = $this->db->queryOne(
            'SELECT id, display_name, user_type, factor_user_id FROM hrms_users WHERE id = 1 LIMIT 1',
            array()
        );
        return array(
            'company_unit' => $company,
            'executive_office' => $exec,
            'praful' => $praful,
            'ok' => (int) ($company['head_employee_id'] ?? 0) === 1
                && (int) ($exec['head_employee_id'] ?? 0) === 1
                && (string) ($praful['user_type'] ?? '') === 'brand_admin',
        );
    }

    protected function ensurePlannedStatusEnum(): void
    {
        $col = $this->db->queryOne("SHOW COLUMNS FROM hrms_org_units LIKE 'status'", array());
        $type = strtolower((string) ($col['Type'] ?? ''));
        if (strpos($type, 'planned') === false) {
            $this->db->executeStatementPublic(
                "ALTER TABLE hrms_org_units MODIFY COLUMN status ENUM('active','inactive','planned') NOT NULL DEFAULT 'active'",
                array()
            );
        }
    }

    /**
     * @param array $spec
     */
    protected function upsertUnit(array $spec, $parentId, $legacyDeptId, $headId): int
    {
        $existing = $this->db->queryOne(
            'SELECT id FROM hrms_org_units WHERE brand_id = ? AND code = ? LIMIT 1',
            array(self::BRAND_ID, $spec['code'])
        );
        $payload = array(
            'parent_id' => $parentId,
            'unit_type' => $spec['unit_type'],
            'name' => $spec['name'],
            'description' => self::REASON,
            'legacy_department_id' => $legacyDeptId,
            'head_employee_id' => $headId,
            'status' => $spec['status'],
            'sort_order' => (int) $spec['sort_order'],
            'effective_from' => date('Y-m-d'),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $this->units->updateUnit(self::BRAND_ID, $id, $payload);
            return $id;
        }
        $payload['brand_id'] = self::BRAND_ID;
        $payload['code'] = $spec['code'];
        $payload['created_at'] = date('Y-m-d H:i:s');
        $id = $this->units->insertUnit($payload);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to insert org unit ' . $spec['code']);
        }
        return $id;
    }

    protected function findDepartmentByName(string $name): array
    {
        return $this->db->queryOne(
            'SELECT id, department_name FROM hrms_departments WHERE brand_id = ? AND department_name = ? LIMIT 1',
            array(self::BRAND_ID, $name)
        );
    }

    protected function ensureDesignation(string $name, string $legacyDepartmentName = ''): int
    {
        $existing = $this->db->queryOne(
            'SELECT id FROM hrms_designations WHERE brand_id = ? AND designation_name = ? LIMIT 1',
            array(self::BRAND_ID, $name)
        );
        if (!empty($existing['id'])) {
            return (int) $existing['id'];
        }
        $dept = $legacyDepartmentName !== '' ? $this->findDepartmentByName($legacyDepartmentName) : array();
        $departmentId = (int) ($dept['id'] ?? 0);
        if ($departmentId <= 0) {
            // Fallback: first active department in brand (schema requires department_id).
            $fallback = $this->db->queryOne(
                'SELECT id FROM hrms_departments WHERE brand_id = ? AND status = \'active\' ORDER BY id ASC LIMIT 1',
                array(self::BRAND_ID)
            );
            $departmentId = (int) ($fallback['id'] ?? 0);
        }
        if ($departmentId <= 0) {
            throw new \RuntimeException('Unable to resolve department for designation ' . $name);
        }
        $code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '-', $name), 0, 40));
        if ($code === '') {
            $code = 'DESIG-' . time();
        }
        $codeExists = $this->db->queryOne(
            'SELECT id FROM hrms_designations WHERE brand_id = ? AND designation_code = ? LIMIT 1',
            array(self::BRAND_ID, $code)
        );
        if (!empty($codeExists['id'])) {
            $code = $code . '-' . substr((string) time(), -4);
        }
        $id = $this->db->insertRowPublic('hrms_designations', array(
            'brand_id' => self::BRAND_ID,
            'department_id' => $departmentId,
            'designation_name' => $name,
            'designation_code' => $code,
            'status' => 'active',
            'created_at' => date('Y-m-d H:i:s'),
        ));
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create designation ' . $name);
        }
        return $id;
    }

    /**
     * @param array $map
     */
    protected function upsertPosition(array $map, int $unitId, int $desigId, int $actorUserId): int
    {
        $existing = $this->positions->findByCode(self::BRAND_ID, $map['position_code']);
        $payload = array(
            'org_unit_id' => $unitId,
            'designation_id' => $desigId > 0 ? $desigId : null,
            'position_name' => $map['position_name'],
            'description' => self::REASON,
            'approved_headcount' => 1,
            'status' => 'active',
            'effective_from' => date('Y-m-d'),
            'updated_by_user_id' => $actorUserId,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($existing['id'])) {
            $id = (int) $existing['id'];
            $this->positions->updatePosition(self::BRAND_ID, $id, $payload);
            return $id;
        }
        $payload['brand_id'] = self::BRAND_ID;
        $payload['position_code'] = $map['position_code'];
        $payload['created_by_user_id'] = $actorUserId;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $id = $this->positions->insertPosition($payload);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create position ' . $map['position_code']);
        }
        return $id;
    }

    protected function ensureSingleActiveSeat(int $positionId, string $positionCode, int $actorUserId): int
    {
        $seats = $this->seats->listSeats(self::BRAND_ID, array('position_id' => $positionId));
        $active = array();
        foreach ($seats as $seat) {
            if ((string) ($seat['control_status'] ?? '') === 'active') {
                $active[] = $seat;
            }
        }
        if (count($active) === 1) {
            return (int) $active[0]['id'];
        }
        if (count($active) === 0) {
            $code = $this->seats->allocateSeatCode(self::BRAND_ID, $positionId, $positionCode);
            $id = $this->seats->insertSeat(array(
                'brand_id' => self::BRAND_ID,
                'position_id' => $positionId,
                'seat_code' => $code,
                'control_status' => 'active',
                'effective_from' => date('Y-m-d'),
                'created_by_user_id' => $actorUserId,
                'updated_by_user_id' => $actorUserId,
                'created_at' => date('Y-m-d H:i:s'),
            ));
            if ($id <= 0) {
                throw new \RuntimeException('Unable to create seat for ' . $positionCode);
            }
            return $id;
        }
        // Keep the lowest seat id active; abolish extras that are vacant.
        usort($active, function ($a, $b) {
            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });
        $keep = (int) $active[0]['id'];
        for ($i = 1; $i < count($active); $i++) {
            $seat = $active[$i];
            if (($seat['occupancy'] ?? '') === 'filled') {
                continue;
            }
            $this->seats->updateSeat(self::BRAND_ID, (int) $seat['id'], array(
                'control_status' => 'abolished',
                'effective_to' => date('Y-m-d'),
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by_user_id' => $actorUserId,
            ));
        }
        return $keep;
    }

    /**
     * @return array
     */
    protected function ensurePrimaryAssignment(int $employeeId, int $positionId, int $seatId, int $actorUserId): array
    {
        $existing = $this->assignments->findActivePrimaryForEmployee(self::BRAND_ID, $employeeId);
        if (!empty($existing['id']) && (int) ($existing['seat_id'] ?? 0) === $seatId) {
            // Already correct — still sync legacy fields.
            $position = $this->positions->getPosition(self::BRAND_ID, $positionId);
            $this->assignmentService->assignments(); // touch
            $sync = $this->syncLegacy($employeeId, $position);
            return array(
                'success' => true,
                'assignment_id' => (int) $existing['id'],
                'unchanged' => true,
                'legacy_sync' => $sync,
                'message' => 'Assignment already correct.',
            );
        }

        if (!empty($existing['id'])) {
            $ended = $this->assignmentService->endAssignment(
                self::BRAND_ID,
                (int) $existing['id'],
                $actorUserId,
                self::REASON
            );
            if (empty($ended['success'])) {
                return $ended;
            }
        }

        $seatOcc = $this->assignments->findActivePrimaryForSeat(self::BRAND_ID, $seatId);
        if (!empty($seatOcc['id']) && (int) ($seatOcc['employee_id'] ?? 0) !== $employeeId) {
            $endedSeat = $this->assignmentService->endAssignment(
                self::BRAND_ID,
                (int) $seatOcc['id'],
                $actorUserId,
                self::REASON
            );
            if (empty($endedSeat['success'])) {
                return $endedSeat;
            }
        }

        return $this->assignmentService->assignPrimary(self::BRAND_ID, array(
            'employee_id' => $employeeId,
            'position_id' => $positionId,
            'seat_id' => $seatId,
            'assignment_type' => 'legacy_migration',
            'reason' => self::REASON,
            'source_type' => 'arctic_fox_org_cutover',
            'effective_from' => date('Y-m-d'),
        ), $actorUserId);
    }

    /**
     * @param array $position
     * @return array
     */
    protected function syncLegacy(int $employeeId, array $position): array
    {
        $updates = array();
        $designationId = (int) ($position['designation_id'] ?? 0);
        $orgUnitId = (int) ($position['org_unit_id'] ?? 0);
        if ($designationId > 0) {
            $updates['designation_id'] = $designationId;
        }
        if ($orgUnitId > 0) {
            $ou = $this->units->getUnit(self::BRAND_ID, $orgUnitId);
            $deptId = (int) ($ou['legacy_department_id'] ?? 0);
            if ($deptId > 0) {
                $updates['department_id'] = $deptId;
            }
        }
        if (empty($updates)) {
            return array('synced' => false);
        }
        $ok = $this->assignments->syncEmployeeLegacyFields(self::BRAND_ID, $employeeId, $updates);
        return array('synced' => (bool) $ok, 'fields' => $updates);
    }

    /**
     * @param array $keepPositionIds
     * @param array $log
     */
    protected function quarantineNonCutoverVacancies(array $keepPositionIds, int $actorUserId, array &$log): void
    {
        $keep = array();
        foreach ($keepPositionIds as $pid) {
            $keep[(int) $pid] = true;
        }
        $seats = $this->seats->listSeats(self::BRAND_ID, array());
        foreach ($seats as $seat) {
            $pid = (int) ($seat['position_id'] ?? 0);
            if (isset($keep[$pid])) {
                continue;
            }
            if ((string) ($seat['occupancy'] ?? '') === 'filled') {
                continue;
            }
            if (!in_array((string) ($seat['control_status'] ?? ''), array('active', 'future', 'frozen'), true)) {
                continue;
            }
            $this->seats->updateSeat(self::BRAND_ID, (int) $seat['id'], array(
                'control_status' => 'abolished',
                'effective_to' => date('Y-m-d'),
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by_user_id' => $actorUserId,
            ));
            $log[] = 'abolished non-cutover vacant seat ' . (string) ($seat['seat_code'] ?? $seat['id']);
        }

        // Freeze leftover non-AF active positions so they do not drive vacancies.
        $positions = $this->positions->listPositions(self::BRAND_ID, array('status' => 'active'));
        foreach ($positions as $position) {
            $pid = (int) ($position['id'] ?? 0);
            $code = (string) ($position['position_code'] ?? '');
            if (isset($keep[$pid]) || strpos($code, 'AF-') === 0) {
                continue;
            }
            $this->positions->updatePosition(self::BRAND_ID, $pid, array(
                'status' => 'inactive',
                'approved_headcount' => (int) ($position['approved_headcount'] ?? 0),
                'updated_at' => date('Y-m-d H:i:s'),
                'updated_by_user_id' => $actorUserId,
            ));
            $log[] = 'inactivated non-cutover position ' . $code;
        }
    }
}
