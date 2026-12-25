<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\EmployeeBaseModel;
use App\Models\HRMS\Employees\EmployeeAssignmentModel;
use App\Models\HRMS\Employees\OrgUnitModel;
use App\Models\HRMS\Employees\PositionModel;
use App\Models\HRMS\Employees\PositionSeatModel;

/**
 * Employee Master — Legacy Department Replacement & Employee Reassignment V1.
 *
 * AUTHORITATIVE (owned by Employee Master):
 *   hrms_org_units -> hrms_positions -> hrms_position_seats
 *   -> hrms_employee_position_assignments -> vacancy
 *
 * COMPATIBILITY ONLY (mirrors written after the authoritative assignment is proven):
 *   hrms_users.department_id
 *   hrms_users.designation_id
 *   hrms_departments / hrms_designations clean rows
 *
 * The compatibility mirror is never read back as authority. Legacy rows are
 * retired (status = inactive) rather than deleted so Attendance, Payroll and
 * Appraisal history keeps rendering its original labels.
 *
 * Recruitment is out of scope: this service never touches hrms_headcount_plans,
 * hrms_hiring_requests, hrms_recruitment_jobs or hrms_workforce_authority.
 *
 * PHP 7.4 compatible.
 */
class LegacyDepartmentReplacementService
{
    public const BRAND_ID = 1;
    public const REASON = 'Employee Master legacy department replacement V1';
    public const COMPANY_ROOT_CODE = 'AF-IOT';

    /** Upstream identity markers that prove a seeded demo/test person. */
    public const DEMO_EMAIL_MARKERS = array(
        '@efactor-payroll-demo.local',
        '@talentdemo.test',
        '@demo.hrms',
        '@demo.com',
    );
    public const DEMO_JOB_TITLES = array('payroll demo user');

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

    public function __construct(
        ?EmployeeBaseModel $db = null,
        ?OrgUnitModel $units = null,
        ?PositionModel $positions = null,
        ?PositionSeatModel $seats = null,
        ?EmployeeAssignmentModel $assignments = null
    ) {
        $this->db = $db !== null ? $db : new EmployeeBaseModel();
        $this->units = $units !== null ? $units : new OrgUnitModel();
        $this->positions = $positions !== null ? $positions : new PositionModel();
        $this->seats = $seats !== null ? $seats : new PositionSeatModel();
        $this->assignments = $assignments !== null ? $assignments : new EmployeeAssignmentModel();
    }

    /**
     * Clean operational departments beneath the approved divisions.
     *
     * "planned" is used where the only legacy evidence was a test/typo row, so
     * the unit exists in the approved structure without being counted as an
     * active operational department or producing recruitable vacancies.
     *
     * @return array
     */
    public function unitPlan(): array
    {
        return array(
            array('code' => 'AF-PE-ENG', 'name' => 'Engineering', 'parent_code' => 'AF-PE', 'status' => 'active', 'sort_order' => 10,
                  'legacy_source' => 'Engineering (dept 9)'),
            array('code' => 'AF-OPS-PROD', 'name' => 'Production', 'parent_code' => 'AF-OPS', 'status' => 'active', 'sort_order' => 10,
                  'legacy_source' => 'Production (dept 1)'),
            array('code' => 'AF-OPS-WH', 'name' => 'Warehouse', 'parent_code' => 'AF-OPS', 'status' => 'active', 'sort_order' => 20,
                  'legacy_source' => 'Warehouse (dept 4)'),
            array('code' => 'AF-CORP-HR', 'name' => 'Human Resources', 'parent_code' => 'AF-CORP', 'status' => 'active', 'sort_order' => 10,
                  'legacy_source' => 'HR (dept 2)'),
            array('code' => 'AF-CORP-FIN', 'name' => 'Finance & Accounts', 'parent_code' => 'AF-CORP', 'status' => 'active', 'sort_order' => 20,
                  'legacy_source' => 'Accounts (dept 3)'),
            array('code' => 'AF-CORP-ADM', 'name' => 'Administration', 'parent_code' => 'AF-CORP', 'status' => 'active', 'sort_order' => 30,
                  'legacy_source' => 'Administration (dept 5)'),
            array('code' => 'AF-CORP-FAC', 'name' => 'Facilities & Administration', 'parent_code' => 'AF-CORP', 'status' => 'planned', 'sort_order' => 40,
                  'legacy_source' => 'cleanning (dept 6) - test/typo row only, no active employees'),
        );
    }

    /**
     * Legacy department -> approved unit conceptual map (documentation + verify).
     *
     * @return array
     */
    public function legacyDepartmentMap(): array
    {
        return array(
            'Production' => 'AF-OPS-PROD',
            'Warehouse' => 'AF-OPS-WH',
            'Engineering' => 'AF-PE-ENG',
            'HR' => 'AF-CORP-HR',
            'Accounts' => 'AF-CORP-FIN',
            'Administration' => 'AF-CORP-ADM',
            'cleanning' => 'AF-CORP-FAC',
            'TM Demo HR' => null,
            'TM Demo Production' => null,
        );
    }

    /**
     * Owner-approved employee -> position mappings that this run may assign.
     *
     * Intentionally empty: no active unassigned employee currently passes
     * real-workforce verification. Ambiguous and demo/test records are pushed
     * to manual review instead of being guessed into a seat.
     *
     * @return array
     */
    public function approvedAssignmentPlan(): array
    {
        return array();
    }

    /**
     * @param array $options dry_run(bool), actor_user_id(int)
     * @return array
     */
    public function run(array $options = array()): array
    {
        $dryRun = !empty($options['dry_run']);
        $actorUserId = (int) ($options['actor_user_id'] ?? 0);
        $log = array();
        $result = array(
            'brand_id' => self::BRAND_ID,
            'mode' => $dryRun ? 'dry_run' : 'apply',
            'success' => false,
            'aborted' => false,
            'abort_reason' => '',
            'preflight' => array(),
            'classification' => array(),
            'planned' => array(),
            'applied' => array(),
            'log' => &$log,
            'before' => array(),
            'after' => array(),
            'started_at' => date('c'),
        );

        $result['before'] = $this->reconcile();

        $preflight = $this->preflight();
        $result['preflight'] = $preflight;
        if (!$preflight['ok']) {
            $result['aborted'] = true;
            $result['abort_reason'] = 'Preflight failed: ' . implode('; ', $preflight['errors']);
            $result['after'] = $result['before'];
            $result['finished_at'] = date('c');
            return $result;
        }

        $classification = $this->classifyActiveEmployees();
        $result['classification'] = $classification;

        $plan = $this->buildPlan($classification);
        $result['planned'] = $plan;

        if ($dryRun) {
            $result['success'] = true;
            $result['after'] = $result['before'];
            $log[] = 'DRY RUN: no rows were written.';
            $result['finished_at'] = date('c');
            return $result;
        }

        $startedTx = false;
        try {
            $startedTx = (bool) $this->db->beginTransaction();
        } catch (\Throwable $e) {
            $startedTx = false;
        }

        try {
            $applied = $this->applyPlan($plan, $classification, $actorUserId, $log);
            $result['applied'] = $applied;

            $postGuard = $this->postApplyGuards();
            if (!$postGuard['ok']) {
                throw new \RuntimeException('Post-apply validation failed: ' . implode('; ', $postGuard['errors']));
            }

            if ($startedTx) {
                $this->db->commitTransaction();
            }
            $result['success'] = true;
        } catch (\Throwable $e) {
            if ($startedTx) {
                $this->db->rollbackTransaction();
            }
            $result['aborted'] = true;
            $result['abort_reason'] = $e->getMessage();
            $log[] = 'ROLLBACK: ' . $e->getMessage();
        }

        $result['after'] = $this->reconcile();
        $result['finished_at'] = date('c');
        return $result;
    }

    // ------------------------------------------------------------------
    // Preflight
    // ------------------------------------------------------------------

    /**
     * @return array
     */
    public function preflight(): array
    {
        $errors = array();
        $checks = array();

        foreach (array(
            'hrms_org_units', 'hrms_departments', 'hrms_designations', 'hrms_positions',
            'hrms_position_seats', 'hrms_employee_position_assignments', 'hrms_users',
        ) as $table) {
            if (!$this->db->hasTable($table)) {
                $errors[] = 'Missing table ' . $table;
            }
        }

        $roots = $this->db->queryAll(
            "SELECT id, code, status FROM hrms_org_units WHERE brand_id = ? AND unit_type = 'company'",
            array(self::BRAND_ID)
        );
        $checks['company_roots'] = count($roots);
        if (count($roots) !== 1) {
            $errors[] = 'Expected exactly one company root for brand ' . self::BRAND_ID . ', found ' . count($roots);
        } elseif ((string) $roots[0]['code'] !== self::COMPANY_ROOT_CODE || (string) $roots[0]['status'] !== 'active') {
            $errors[] = 'Company root must be active ' . self::COMPANY_ROOT_CODE;
        }

        $parents = array();
        foreach ($this->unitPlan() as $spec) {
            $parents[$spec['parent_code']] = true;
        }
        foreach (array_keys($parents) as $code) {
            $row = $this->db->queryOne(
                'SELECT id, status FROM hrms_org_units WHERE brand_id = ? AND code = ? LIMIT 1',
                array(self::BRAND_ID, $code)
            );
            if (empty($row['id'])) {
                $errors[] = 'Approved parent division missing: ' . $code;
            } elseif ((string) $row['status'] !== 'active') {
                $errors[] = 'Approved parent division not active: ' . $code;
            }
        }

        $dupUnits = $this->db->queryAll(
            'SELECT code, COUNT(*) c FROM hrms_org_units WHERE brand_id = ? GROUP BY code HAVING c > 1',
            array(self::BRAND_ID)
        );
        if (!empty($dupUnits)) {
            $errors[] = 'Duplicate org unit codes present';
        }
        $checks['duplicate_unit_codes'] = count($dupUnits);

        $multiPrimary = $this->db->queryAll(
            "SELECT employee_id FROM hrms_employee_position_assignments
             WHERE brand_id = ? AND status = 'active' AND is_primary = 1
             GROUP BY employee_id HAVING COUNT(*) > 1",
            array(self::BRAND_ID)
        );
        if (!empty($multiPrimary)) {
            $errors[] = 'Employees with multiple active primary assignments already exist';
        }
        $checks['multi_primary'] = count($multiPrimary);

        $sharedSeats = $this->db->queryAll(
            "SELECT seat_id FROM hrms_employee_position_assignments
             WHERE brand_id = ? AND status = 'active' AND is_primary = 1
             GROUP BY seat_id HAVING COUNT(*) > 1",
            array(self::BRAND_ID)
        );
        if (!empty($sharedSeats)) {
            $errors[] = 'Seats occupied by more than one active primary assignment';
        }
        $checks['shared_seats'] = count($sharedSeats);

        $authority = $this->db->queryOne(
            'SELECT authority_source FROM hrms_workforce_authority WHERE brand_id = ? LIMIT 1',
            array(self::BRAND_ID)
        );
        $checks['workforce_authority'] = (string) ($authority['authority_source'] ?? 'legacy_headcount');

        return array('ok' => empty($errors), 'errors' => $errors, 'checks' => $checks);
    }

    // ------------------------------------------------------------------
    // Classification
    // ------------------------------------------------------------------

    /**
     * Classify every brand-scoped employee record using live HRMS + upstream data.
     *
     * A populated identity is not sufficient evidence of a real employee:
     * seeded demo identities in eFactor/ERP are also "verified".
     *
     * @return array
     */
    public function classifyActiveEmployees(): array
    {
        $rows = $this->db->queryAll(
            "SELECT u.id, u.brand_id, u.employee_code, u.display_name, u.work_email, u.external_email,
                    u.mobile, u.user_type, u.status, u.department_id, u.designation_id,
                    u.factor_user_id, u.external_user_id, u.factor_verified_at, u.main_user_sync_status,
                    d.department_name, d.status AS department_status,
                    g.designation_name, g.status AS designation_status,
                    a.id AS assignment_id, a.position_id, a.seat_id,
                    p.position_code, p.position_name, p.status AS position_status,
                    ou.id AS org_unit_id, ou.code AS org_unit_code, ou.name AS org_unit_name, ou.status AS org_unit_status,
                    s.seat_code, s.control_status AS seat_status
             FROM hrms_users u
             LEFT JOIN hrms_departments d ON d.id = u.department_id
             LEFT JOIN hrms_designations g ON g.id = u.designation_id
             LEFT JOIN hrms_employee_position_assignments a
                    ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status = 'active' AND a.is_primary = 1
             LEFT JOIN hrms_positions p ON p.id = a.position_id
             LEFT JOIN hrms_org_units ou ON ou.id = p.org_unit_id
             LEFT JOIN hrms_position_seats s ON s.id = a.seat_id
             WHERE u.brand_id = ?
             ORDER BY u.id",
            array(self::BRAND_ID)
        );

        $upstream = $this->upstreamIdentityMap($rows);
        $duplicateFactor = $this->duplicateIdentityIds('factor_user_id');
        $duplicateErp = $this->duplicateIdentityIds('external_user_id');

        $out = array(
            'real_assigned' => array(),
            'real_unassigned' => array(),
            'ambiguous' => array(),
            'demo_test' => array(),
            'historical' => array(),
            'non_employee' => array(),
            'identity_conflict' => array(),
        );

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $status = (string) $row['status'];
            $userType = (string) $row['user_type'];
            $factorId = (int) $row['factor_user_id'];
            $erpId = (int) $row['external_user_id'];
            $up = isset($upstream[$erpId]) ? $upstream[$erpId] : array();

            $evidence = array(
                'employee_id' => $id,
                'employee_code' => (string) $row['employee_code'],
                'display_name' => (string) $row['display_name'],
                'status' => $status,
                'user_type' => $userType,
                'factor_user_id' => $factorId,
                'erp_user_id' => $erpId,
                'factor_verified_at' => (string) $row['factor_verified_at'],
                'sync_status' => (string) $row['main_user_sync_status'],
                'legacy_department' => (string) ($row['department_name'] ?? ''),
                'legacy_department_id' => (int) $row['department_id'],
                'legacy_department_status' => (string) ($row['department_status'] ?? 'missing'),
                'legacy_designation' => (string) ($row['designation_name'] ?? ''),
                'legacy_designation_id' => (int) $row['designation_id'],
                'legacy_designation_status' => (string) ($row['designation_status'] ?? 'missing'),
                'assignment_id' => (int) $row['assignment_id'],
                'org_unit_code' => (string) ($row['org_unit_code'] ?? ''),
                'position_code' => (string) ($row['position_code'] ?? ''),
                'seat_code' => (string) ($row['seat_code'] ?? ''),
                'upstream_email' => (string) ($up['email'] ?? ''),
                'upstream_job_title' => (string) ($up['job_title'] ?? ''),
                'upstream_status' => (string) ($up['status'] ?? ''),
                'reasons' => array(),
            );

            if ($userType !== 'employee') {
                $evidence['reasons'][] = 'Non-employee account (' . $userType . '); never consumes an employee seat.';
                $out['non_employee'][] = $evidence;
                continue;
            }

            if ($status !== 'active') {
                $evidence['reasons'][] = 'Employment status is ' . $status . '; historical record retained for history only.';
                $out['historical'][] = $evidence;
                continue;
            }

            if ($factorId > 0 && in_array($factorId, $duplicateFactor, true)) {
                $evidence['reasons'][] = 'eFactor identity #' . $factorId . ' is mapped to more than one HRMS record.';
                $out['identity_conflict'][] = $evidence;
                continue;
            }
            if ($erpId > 0 && in_array($erpId, $duplicateErp, true)) {
                $evidence['reasons'][] = 'ERP identity #' . $erpId . ' is mapped to more than one HRMS record.';
                $out['identity_conflict'][] = $evidence;
                continue;
            }

            $demoReasons = $this->demoEvidence($row, $up);
            if (!empty($demoReasons)) {
                $evidence['reasons'] = $demoReasons;
                $out['demo_test'][] = $evidence;
                continue;
            }

            if ($factorId <= 0 || $erpId <= 0 || trim((string) $row['factor_verified_at']) === ''
                || !in_array(strtolower((string) $row['main_user_sync_status']), array('synced', 'success'), true)) {
                $evidence['reasons'][] = 'Incomplete verified eFactor/ERP identity; cannot be treated as a real employee.';
                $out['ambiguous'][] = $evidence;
                continue;
            }

            $mismatch = $this->identityMismatch($row, $up);
            if (!empty($mismatch)) {
                $evidence['reasons'] = $mismatch;
                $out['ambiguous'][] = $evidence;
                continue;
            }

            if ((int) $row['assignment_id'] > 0) {
                $out['real_assigned'][] = $evidence;
                continue;
            }

            $evidence['reasons'][] = 'Real verified employee with no authoritative position/seat assignment.';
            $out['real_unassigned'][] = $evidence;
        }

        return $out;
    }

    /**
     * @param array $row
     * @param array $upstream
     * @return array
     */
    protected function demoEvidence(array $row, array $upstream): array
    {
        $reasons = array();
        $emails = array(
            strtolower((string) ($row['work_email'] ?? '')),
            strtolower((string) ($row['external_email'] ?? '')),
            strtolower((string) ($upstream['email'] ?? '')),
        );
        foreach ($emails as $email) {
            if ($email === '') {
                continue;
            }
            foreach (self::DEMO_EMAIL_MARKERS as $marker) {
                if (strpos($email, $marker) !== false) {
                    $reasons[] = 'Seeded demo identity address "' . $email . '".';
                    break 2;
                }
            }
        }

        $jobTitle = strtolower(trim((string) ($upstream['job_title'] ?? '')));
        if ($jobTitle !== '' && in_array($jobTitle, self::DEMO_JOB_TITLES, true)) {
            $reasons[] = 'Upstream eFactor job title is "' . $jobTitle . '".';
        }

        $code = strtoupper(trim((string) ($row['employee_code'] ?? '')));
        foreach (array('TM-DEMO', 'TMDEMO', 'FV-', 'WRV1TEST', 'DEPT-APP-E2E') as $prefix) {
            if ($code !== '' && strpos($code, $prefix) === 0) {
                $reasons[] = 'Employee code prefix "' . $prefix . '" identifies a seeded test record.';
                break;
            }
        }

        $name = strtolower(trim((string) ($row['display_name'] ?? '')));
        if (in_array($name, array('test emp', 'foundval test', 'foundval'), true)) {
            $reasons[] = 'Display name "' . $name . '" identifies a seeded test record.';
        }

        return array_values(array_unique($reasons));
    }

    /**
     * @param array $row
     * @param array $upstream
     * @return array
     */
    protected function identityMismatch(array $row, array $upstream): array
    {
        if (empty($upstream)) {
            return array('Upstream ERP identity row could not be read for verification.');
        }

        $reasons = array();
        $hrmsName = strtolower(preg_replace('/\s+/', ' ', trim((string) $row['display_name'])));
        $upName = strtolower(preg_replace('/\s+/', ' ', trim((string) ($upstream['display_name'] ?? ''))));
        if ($hrmsName !== '' && $upName !== '' && $hrmsName !== $upName) {
            $hrmsTokens = array_filter(explode(' ', $hrmsName));
            $upTokens = array_filter(explode(' ', $upName));
            if (empty(array_intersect($hrmsTokens, $upTokens))) {
                $reasons[] = 'HRMS name "' . $row['display_name'] . '" does not match upstream identity name "' . $upstream['display_name'] . '".';
            }
        }

        $hrmsPhone = preg_replace('/\D+/', '', (string) $row['mobile']);
        $upPhone = preg_replace('/\D+/', '', (string) ($upstream['phone'] ?? ''));
        if ($hrmsPhone !== '' && $upPhone !== '' && substr($hrmsPhone, -10) !== substr($upPhone, -10)) {
            $reasons[] = 'HRMS mobile "' . $row['mobile'] . '" does not match upstream identity phone "' . $upstream['phone'] . '".';
        }

        if ((string) ($upstream['status'] ?? '') !== 'active') {
            $reasons[] = 'Upstream identity status is "' . (string) ($upstream['status'] ?? 'unknown') . '".';
        }

        return $reasons;
    }

    /**
     * @param array $rows
     * @return array
     */
    protected function upstreamIdentityMap(array $rows): array
    {
        $ids = array();
        foreach ($rows as $row) {
            $id = (int) ($row['external_user_id'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if (empty($ids)) {
            return array();
        }

        $map = array();
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $values = array_values($ids);

        $erp = $this->safeQuery('erp_db', "SELECT id, display_name, email, phone, status, user_type FROM erp_users WHERE id IN ({$placeholders})", $values);
        foreach ($erp as $row) {
            $map[(int) $row['id']] = array(
                'display_name' => (string) $row['display_name'],
                'email' => (string) $row['email'],
                'phone' => (string) $row['phone'],
                'status' => (string) $row['status'],
                'user_type' => (string) $row['user_type'],
                'job_title' => '',
            );
        }

        $factor = $this->safeQuery('factor_db2', "SELECT id, email, phone, status, deleted, disable_login, job_title FROM users WHERE id IN ({$placeholders})", $values);
        foreach ($factor as $row) {
            $id = (int) $row['id'];
            if (!isset($map[$id])) {
                $map[$id] = array('display_name' => '', 'email' => (string) $row['email'], 'phone' => (string) $row['phone'],
                                  'status' => (string) $row['status'], 'user_type' => '', 'job_title' => '');
            }
            $map[$id]['job_title'] = (string) $row['job_title'];
            $map[$id]['factor_deleted'] = (int) $row['deleted'];
            $map[$id]['factor_disable_login'] = (int) $row['disable_login'];
        }

        return $map;
    }

    /**
     * Cross-database read helper. Read-only, never throws.
     *
     * @param array $params
     * @return array
     */
    protected function safeQuery(string $database, string $sql, array $params): array
    {
        try {
            $conn = @new \mysqli('127.0.0.1', 'root', 'mysql', $database);
            if ($conn->connect_errno) {
                return array();
            }
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                $conn->close();
                return array();
            }
            if (!empty($params)) {
                $stmt->bind_param(str_repeat('s', count($params)), ...$params);
            }
            $stmt->execute();
            $res = $stmt->get_result();
            $rows = array();
            while ($row = $res->fetch_assoc()) {
                $rows[] = $row;
            }
            $stmt->close();
            $conn->close();
            return $rows;
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * @return array
     */
    protected function duplicateIdentityIds(string $column): array
    {
        if (!in_array($column, array('factor_user_id', 'external_user_id'), true)) {
            return array();
        }
        $rows = $this->db->queryAll(
            "SELECT {$column} AS identity_id FROM hrms_users
             WHERE user_type = 'employee' AND {$column} IS NOT NULL AND {$column} > 0
             GROUP BY {$column} HAVING COUNT(*) > 1",
            array()
        );
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['identity_id'];
        }
        return $ids;
    }

    // ------------------------------------------------------------------
    // Plan
    // ------------------------------------------------------------------

    /**
     * @param array $classification
     * @return array
     */
    public function buildPlan(array $classification): array
    {
        $plan = array(
            'units' => array(),
            'compatibility_departments' => array(),
            'compatibility_designations' => array(),
            'unit_legacy_links' => array(),
            'position_designation_links' => array(),
            'employee_compatibility_mirrors' => array(),
            'workforce_exceptions' => array(),
            'assignments' => array(),
            'skipped' => array(),
        );

        foreach ($this->unitPlan() as $spec) {
            $existing = $this->db->queryOne(
                'SELECT id, parent_id, status FROM hrms_org_units WHERE brand_id = ? AND code = ? LIMIT 1',
                array(self::BRAND_ID, $spec['code'])
            );
            $plan['units'][] = array(
                'code' => $spec['code'],
                'name' => $spec['name'],
                'parent_code' => $spec['parent_code'],
                'status' => $spec['status'],
                'sort_order' => $spec['sort_order'],
                'legacy_source' => $spec['legacy_source'],
                'action' => empty($existing['id']) ? 'create' : 'reuse',
                'existing_id' => (int) ($existing['id'] ?? 0),
            );
        }

        // Compatibility masters are only created for units that actually host an
        // active position occupied by a real employee. Empty approved units do
        // not get a legacy mirror until a position lands there.
        $hosting = $this->db->queryAll(
            "SELECT DISTINCT ou.id AS unit_id, ou.code AS unit_code, ou.name AS unit_name,
                    ou.legacy_department_id
             FROM hrms_positions p
             INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
             WHERE p.brand_id = ? AND p.status = 'active' AND ou.status = 'active'",
            array(self::BRAND_ID)
        );
        foreach ($hosting as $unit) {
            $deptName = (string) $unit['unit_name'];
            $existingDept = $this->db->queryOne(
                "SELECT id, status FROM hrms_departments WHERE brand_id = ? AND department_code = ? AND status = 'active' LIMIT 1",
                array(self::BRAND_ID, (string) $unit['unit_code'])
            );
            $plan['compatibility_departments'][] = array(
                'unit_id' => (int) $unit['unit_id'],
                'unit_code' => (string) $unit['unit_code'],
                'department_name' => $deptName,
                'department_code' => (string) $unit['unit_code'],
                'action' => empty($existingDept['id']) ? 'create' : 'reuse',
                'existing_id' => (int) ($existingDept['id'] ?? 0),
                'current_legacy_department_id' => (int) $unit['legacy_department_id'],
            );
        }

        $activePositions = $this->db->queryAll(
            "SELECT p.id, p.position_code, p.position_name, p.designation_id, p.org_unit_id,
                    ou.code AS unit_code, ou.name AS unit_name,
                    g.status AS designation_status
             FROM hrms_positions p
             INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
             LEFT JOIN hrms_designations g ON g.id = p.designation_id
             WHERE p.brand_id = ? AND p.status = 'active'",
            array(self::BRAND_ID)
        );
        foreach ($activePositions as $position) {
            $needsClean = (string) ($position['designation_status'] ?? 'missing') !== 'active';
            $existingDesig = $this->db->queryOne(
                "SELECT id FROM hrms_designations WHERE brand_id = ? AND designation_code = ? AND status = 'active' LIMIT 1",
                array(self::BRAND_ID, (string) $position['position_code'])
            );
            $plan['compatibility_designations'][] = array(
                'position_id' => (int) $position['id'],
                'position_code' => (string) $position['position_code'],
                'designation_code' => (string) $position['position_code'],
                'designation_name' => (string) $position['position_name'],
                'unit_code' => (string) $position['unit_code'],
                'unit_name' => (string) $position['unit_name'],
                'current_designation_id' => (int) $position['designation_id'],
                'current_designation_status' => (string) ($position['designation_status'] ?? 'missing'),
                'action' => !$needsClean ? 'keep' : (empty($existingDesig['id']) ? 'create' : 'reuse'),
                'existing_id' => (int) ($existingDesig['id'] ?? 0),
            );
        }

        foreach ($classification['real_assigned'] as $employee) {
            $plan['employee_compatibility_mirrors'][] = array(
                'employee_id' => $employee['employee_id'],
                'display_name' => $employee['display_name'],
                'org_unit_code' => $employee['org_unit_code'],
                'position_code' => $employee['position_code'],
                'seat_code' => $employee['seat_code'],
                'from_department_id' => $employee['legacy_department_id'],
                'from_department_status' => $employee['legacy_department_status'],
                'from_designation_id' => $employee['legacy_designation_id'],
                'from_designation_status' => $employee['legacy_designation_status'],
                'action' => 'mirror_from_authoritative_assignment',
            );
        }

        foreach (array('real_unassigned' => 'unmapped_employee', 'ambiguous' => 'identity_review', 'demo_test' => 'demo_test_quarantine') as $bucket => $exceptionType) {
            foreach ($classification[$bucket] as $employee) {
                $plan['workforce_exceptions'][] = array(
                    'employee_id' => $employee['employee_id'],
                    'display_name' => $employee['display_name'],
                    'exception_type' => $exceptionType,
                    'reason' => implode(' ', $employee['reasons']),
                    'bucket' => $bucket,
                );
            }
        }

        foreach ($this->approvedAssignmentPlan() as $assignment) {
            $plan['assignments'][] = $assignment;
        }
        if (empty($plan['assignments'])) {
            $plan['skipped'][] = 'No owner-approved employee assignment mappings are present; no seats or assignments were created.';
        }

        return $plan;
    }

    // ------------------------------------------------------------------
    // Apply
    // ------------------------------------------------------------------

    /**
     * @param array $plan
     * @param array $classification
     * @param array $log
     * @return array
     */
    protected function applyPlan(array $plan, array $classification, int $actorUserId, array &$log): array
    {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $applied = array(
            'units_created' => array(),
            'units_reused' => array(),
            'departments_created' => array(),
            'departments_reused' => array(),
            'designations_created' => array(),
            'designations_reused' => array(),
            'unit_legacy_links' => array(),
            'position_designation_links' => array(),
            'employee_mirrors' => array(),
            'exceptions_created' => array(),
            'assignments_created' => array(),
        );

        // 1. Approved child organization units.
        foreach ($plan['units'] as $spec) {
            $parent = $this->db->queryOne(
                'SELECT id FROM hrms_org_units WHERE brand_id = ? AND code = ? LIMIT 1',
                array(self::BRAND_ID, $spec['parent_code'])
            );
            $parentId = (int) ($parent['id'] ?? 0);
            if ($parentId <= 0) {
                throw new \RuntimeException('Parent division not found for ' . $spec['code']);
            }

            if ($spec['action'] === 'reuse') {
                $applied['units_reused'][] = $spec['code'];
                $log[] = 'Reused existing org unit ' . $spec['code'];
                continue;
            }

            $duplicate = $this->db->queryOne(
                "SELECT id FROM hrms_org_units WHERE brand_id = ? AND parent_id = ? AND name = ? AND status <> 'inactive' LIMIT 1",
                array(self::BRAND_ID, $parentId, $spec['name'])
            );
            if (!empty($duplicate['id'])) {
                throw new \RuntimeException('Duplicate active unit "' . $spec['name'] . '" already exists under ' . $spec['parent_code']);
            }

            $unitId = $this->db->insertRowPublic('hrms_org_units', array(
                'brand_id' => self::BRAND_ID,
                'parent_id' => $parentId,
                'unit_type' => 'department',
                'code' => $spec['code'],
                'name' => $spec['name'],
                'description' => self::REASON . ' — replaces ' . $spec['legacy_source'],
                'status' => $spec['status'],
                'sort_order' => (int) $spec['sort_order'],
                'effective_from' => $today,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($unitId <= 0) {
                throw new \RuntimeException('Unable to create org unit ' . $spec['code']);
            }
            $applied['units_created'][] = array('id' => $unitId, 'code' => $spec['code'], 'status' => $spec['status']);
            $log[] = 'Created org unit ' . $spec['code'] . ' (' . $spec['status'] . ') under ' . $spec['parent_code'];
        }

        // 2. Clean compatibility departments for units hosting real positions.
        $deptByUnit = array();
        foreach ($plan['compatibility_departments'] as $spec) {
            if ($spec['action'] === 'reuse') {
                $deptByUnit[$spec['unit_id']] = $spec['existing_id'];
                $applied['departments_reused'][] = array('id' => $spec['existing_id'], 'name' => $spec['department_name']);
                continue;
            }
            $code = $this->uniqueDepartmentCode($spec['department_code']);
            $deptId = $this->db->insertRowPublic('hrms_departments', array(
                'brand_id' => self::BRAND_ID,
                'department_code' => $code,
                'department_name' => $spec['department_name'],
                'description' => self::REASON . ' — compatibility mirror for org unit ' . $spec['unit_code'],
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($deptId <= 0) {
                throw new \RuntimeException('Unable to create compatibility department ' . $spec['department_name']);
            }
            $deptByUnit[$spec['unit_id']] = $deptId;
            $applied['departments_created'][] = array('id' => $deptId, 'code' => $code, 'name' => $spec['department_name']);
            $log[] = 'Created compatibility department ' . $code . ' / ' . $spec['department_name'];
        }

        // 3. Point each hosting unit's legacy link at its clean compatibility department.
        foreach ($deptByUnit as $unitId => $deptId) {
            $ok = $this->db->executeStatementPublic(
                'UPDATE hrms_org_units SET legacy_department_id = ?, updated_at = ? WHERE id = ? AND brand_id = ?',
                array($deptId, $now, (int) $unitId, self::BRAND_ID)
            );
            if (!$ok) {
                throw new \RuntimeException('Unable to link org unit ' . $unitId . ' to compatibility department ' . $deptId);
            }
            $applied['unit_legacy_links'][] = array('unit_id' => (int) $unitId, 'department_id' => (int) $deptId);
        }

        // 4. Clean compatibility designations for active positions.
        $desigByPosition = array();
        foreach ($plan['compatibility_designations'] as $spec) {
            if ($spec['action'] === 'keep') {
                $desigByPosition[$spec['position_id']] = $spec['current_designation_id'];
                continue;
            }
            if ($spec['action'] === 'reuse') {
                $desigByPosition[$spec['position_id']] = $spec['existing_id'];
                $applied['designations_reused'][] = array('id' => $spec['existing_id'], 'name' => $spec['designation_name']);
                $this->relinkPositionDesignation($spec, (int) $spec['existing_id'], $now, $applied);
                continue;
            }

            $unitDeptId = 0;
            foreach ($plan['compatibility_departments'] as $dept) {
                if ($dept['unit_code'] === $spec['unit_code']) {
                    $unitDeptId = isset($deptByUnit[$dept['unit_id']]) ? (int) $deptByUnit[$dept['unit_id']] : 0;
                    break;
                }
            }
            if ($unitDeptId <= 0) {
                throw new \RuntimeException('No compatibility department resolved for designation ' . $spec['designation_name']);
            }

            $code = $this->uniqueDesignationCode((string) $spec['designation_code']);
            $desigId = $this->db->insertRowPublic('hrms_designations', array(
                'brand_id' => self::BRAND_ID,
                'department_id' => $unitDeptId,
                'designation_code' => $code,
                'designation_name' => $spec['designation_name'],
                'description' => self::REASON . ' — compatibility mirror for position ' . $spec['position_code'],
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($desigId <= 0) {
                throw new \RuntimeException('Unable to create compatibility designation ' . $spec['designation_name']);
            }
            $desigByPosition[$spec['position_id']] = $desigId;
            $applied['designations_created'][] = array('id' => $desigId, 'code' => $code, 'name' => $spec['designation_name']);
            $log[] = 'Created compatibility designation ' . $code . ' / ' . $spec['designation_name'];

            $this->relinkPositionDesignation($spec, $desigId, $now, $applied);
        }

        // 5. Compatibility mirrors on hrms_users — only after the authoritative
        //    assignment has been re-verified inside this transaction.
        foreach ($plan['employee_compatibility_mirrors'] as $mirror) {
            $employeeId = (int) $mirror['employee_id'];
            $assignment = $this->db->queryOne(
                "SELECT a.id, a.brand_id, a.position_id, a.seat_id, p.org_unit_id, p.designation_id,
                        p.status AS position_status, ou.status AS unit_status, s.control_status AS seat_status,
                        u.status AS employee_status, u.brand_id AS employee_brand,
                        u.factor_user_id, u.external_user_id
                 FROM hrms_employee_position_assignments a
                 INNER JOIN hrms_positions p ON p.id = a.position_id AND p.brand_id = a.brand_id
                 INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = a.brand_id
                 INNER JOIN hrms_position_seats s ON s.id = a.seat_id AND s.brand_id = a.brand_id
                 INNER JOIN hrms_users u ON u.id = a.employee_id AND u.brand_id = a.brand_id
                 WHERE a.brand_id = ? AND a.employee_id = ? AND a.status = 'active' AND a.is_primary = 1
                 LIMIT 1",
                array(self::BRAND_ID, $employeeId)
            );
            if (empty($assignment['id'])) {
                throw new \RuntimeException('Employee ' . $employeeId . ' lost its authoritative assignment mid-migration');
            }
            if ((int) $assignment['employee_brand'] !== self::BRAND_ID) {
                throw new \RuntimeException('Cross-brand assignment detected for employee ' . $employeeId);
            }
            if ((string) $assignment['employee_status'] !== 'active') {
                throw new \RuntimeException('Employee ' . $employeeId . ' is not active');
            }
            if ((int) $assignment['factor_user_id'] <= 0 || (int) $assignment['external_user_id'] <= 0) {
                throw new \RuntimeException('Employee ' . $employeeId . ' has no verified identity');
            }
            if ((string) $assignment['position_status'] !== 'active' || (string) $assignment['unit_status'] !== 'active') {
                throw new \RuntimeException('Employee ' . $employeeId . ' is assigned through an inactive position or unit');
            }
            if (!in_array((string) $assignment['seat_status'], array('active', 'future'), true)) {
                throw new \RuntimeException('Employee ' . $employeeId . ' is assigned to a non-countable seat');
            }

            $unitId = (int) $assignment['org_unit_id'];
            $mirrorDeptId = isset($deptByUnit[$unitId]) ? (int) $deptByUnit[$unitId] : 0;
            $mirrorDesigId = isset($desigByPosition[(int) $assignment['position_id']])
                ? (int) $desigByPosition[(int) $assignment['position_id']]
                : (int) $assignment['designation_id'];

            if ($mirrorDeptId <= 0 || $mirrorDesigId <= 0) {
                throw new \RuntimeException('Unable to resolve compatibility mirror for employee ' . $employeeId);
            }

            $ok = $this->db->executeStatementPublic(
                'UPDATE hrms_users SET department_id = ?, designation_id = ?, updated_at = ? WHERE id = ? AND brand_id = ?',
                array($mirrorDeptId, $mirrorDesigId, $now, $employeeId, self::BRAND_ID)
            );
            if (!$ok) {
                throw new \RuntimeException('Unable to write compatibility mirror for employee ' . $employeeId);
            }
            $applied['employee_mirrors'][] = array(
                'employee_id' => $employeeId,
                'department_id' => $mirrorDeptId,
                'designation_id' => $mirrorDesigId,
                'from_department_id' => $mirror['from_department_id'],
                'from_designation_id' => $mirror['from_designation_id'],
            );
            $log[] = 'Mirrored compatibility fields for employee ' . $employeeId . ' from authoritative assignment';
        }

        // 6. Manual-review / quarantine exceptions.
        foreach ($plan['workforce_exceptions'] as $exception) {
            $existing = $this->db->queryOne(
                "SELECT id FROM hrms_workforce_exceptions
                 WHERE brand_id = ? AND employee_id = ? AND exception_type = ? AND status = 'active' LIMIT 1",
                array(self::BRAND_ID, $exception['employee_id'], $exception['exception_type'])
            );
            if (!empty($existing['id'])) {
                continue;
            }
            $id = $this->db->insertRowPublic('hrms_workforce_exceptions', array(
                'brand_id' => self::BRAND_ID,
                'employee_id' => (int) $exception['employee_id'],
                'exception_type' => $exception['exception_type'],
                'reason' => self::REASON . ': ' . $exception['reason'],
                'status' => 'active',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $now,
            ));
            if ($id > 0) {
                $applied['exceptions_created'][] = array(
                    'id' => $id,
                    'employee_id' => (int) $exception['employee_id'],
                    'exception_type' => $exception['exception_type'],
                );
            }
        }

        // 7. Owner-approved assignments (empty by default — see approvedAssignmentPlan()).
        foreach ($plan['assignments'] as $assignment) {
            $applied['assignments_created'][] = $this->createApprovedAssignment($assignment, $actorUserId, $now, $today, $log);
        }

        return $applied;
    }

    /**
     * @param array $spec
     * @param array $applied
     */
    protected function relinkPositionDesignation(array $spec, int $designationId, string $now, array &$applied): void
    {
        if ($designationId <= 0 || (int) $spec['current_designation_id'] === $designationId) {
            return;
        }
        $ok = $this->db->executeStatementPublic(
            'UPDATE hrms_positions SET designation_id = ?, updated_at = ? WHERE id = ? AND brand_id = ?',
            array($designationId, $now, (int) $spec['position_id'], self::BRAND_ID)
        );
        if (!$ok) {
            throw new \RuntimeException('Unable to relink position ' . $spec['position_code'] . ' to clean designation');
        }
        $applied['position_designation_links'][] = array(
            'position_id' => (int) $spec['position_id'],
            'designation_id' => $designationId,
        );
    }

    /**
     * Guarded creation path for an owner-approved employee assignment.
     *
     * @param array $spec
     * @param array $log
     * @return array
     */
    protected function createApprovedAssignment(array $spec, int $actorUserId, string $now, string $today, array &$log): array
    {
        $employeeId = (int) ($spec['employee_id'] ?? 0);
        $employee = $this->db->queryOne(
            'SELECT id, brand_id, status, factor_user_id, external_user_id, main_user_sync_status, factor_verified_at
             FROM hrms_users WHERE id = ? LIMIT 1',
            array($employeeId)
        );
        if (empty($employee['id'])) {
            throw new \RuntimeException('Approved assignment references unknown employee ' . $employeeId);
        }
        if ((int) $employee['brand_id'] !== self::BRAND_ID) {
            throw new \RuntimeException('Refusing cross-brand assignment for employee ' . $employeeId);
        }
        if ((string) $employee['status'] !== 'active') {
            throw new \RuntimeException('Refusing assignment for inactive employee ' . $employeeId);
        }
        if ((int) $employee['factor_user_id'] <= 0 || (int) $employee['external_user_id'] <= 0
            || trim((string) $employee['factor_verified_at']) === '') {
            throw new \RuntimeException('Refusing assignment for unverified identity, employee ' . $employeeId);
        }

        $existingPrimary = $this->db->queryOne(
            "SELECT id FROM hrms_employee_position_assignments
             WHERE brand_id = ? AND employee_id = ? AND status = 'active' AND is_primary = 1 LIMIT 1",
            array(self::BRAND_ID, $employeeId)
        );
        if (!empty($existingPrimary['id'])) {
            throw new \RuntimeException('Refusing duplicate active primary assignment for employee ' . $employeeId);
        }

        $position = $this->db->queryOne(
            "SELECT p.id, p.brand_id, p.position_code, p.status, ou.status AS unit_status
             FROM hrms_positions p
             INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = p.brand_id
             WHERE p.brand_id = ? AND p.position_code = ? LIMIT 1",
            array(self::BRAND_ID, (string) ($spec['position_code'] ?? ''))
        );
        if (empty($position['id']) || (string) $position['status'] !== 'active' || (string) $position['unit_status'] !== 'active') {
            throw new \RuntimeException('Refusing assignment to an inactive or unknown position for employee ' . $employeeId);
        }

        $seat = $this->db->queryOne(
            "SELECT s.id, s.seat_code, s.control_status,
                    (SELECT COUNT(*) FROM hrms_employee_position_assignments a
                      WHERE a.seat_id = s.id AND a.status = 'active' AND a.is_primary = 1) AS occupancy
             FROM hrms_position_seats s
             WHERE s.brand_id = ? AND s.position_id = ? AND s.control_status = 'active'
             ORDER BY s.id ASC LIMIT 1",
            array(self::BRAND_ID, (int) $position['id'])
        );
        if (empty($seat['id'])) {
            throw new \RuntimeException('No active approved seat available on ' . $position['position_code']);
        }
        if ((int) $seat['occupancy'] > 0) {
            throw new \RuntimeException('Refusing to reuse occupied seat ' . $seat['seat_code']);
        }

        $assignmentId = $this->db->insertRowPublic('hrms_employee_position_assignments', array(
            'brand_id' => self::BRAND_ID,
            'employee_id' => $employeeId,
            'position_id' => (int) $position['id'],
            'seat_id' => (int) $seat['id'],
            'assignment_type' => 'legacy_migration',
            'is_primary' => 1,
            'status' => 'active',
            'effective_from' => (string) ($spec['effective_from'] ?? $today),
            'reason' => self::REASON,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
        ));
        if ($assignmentId <= 0) {
            throw new \RuntimeException('Unable to create assignment for employee ' . $employeeId);
        }
        $log[] = 'Created primary assignment ' . $assignmentId . ' for employee ' . $employeeId;
        return array('assignment_id' => $assignmentId, 'employee_id' => $employeeId, 'seat_code' => (string) $seat['seat_code']);
    }

    // ------------------------------------------------------------------
    // Post-apply guards + reconciliation
    // ------------------------------------------------------------------

    /**
     * @return array
     */
    public function postApplyGuards(): array
    {
        $errors = array();

        $multiPrimary = $this->db->queryAll(
            "SELECT employee_id FROM hrms_employee_position_assignments
             WHERE brand_id = ? AND status = 'active' AND is_primary = 1
             GROUP BY employee_id HAVING COUNT(*) > 1",
            array(self::BRAND_ID)
        );
        if (!empty($multiPrimary)) {
            $errors[] = 'Multiple active primary assignments detected';
        }

        $sharedSeats = $this->db->queryAll(
            "SELECT seat_id FROM hrms_employee_position_assignments
             WHERE brand_id = ? AND status = 'active' AND is_primary = 1
             GROUP BY seat_id HAVING COUNT(*) > 1",
            array(self::BRAND_ID)
        );
        if (!empty($sharedSeats)) {
            $errors[] = 'Seat occupied by multiple employees detected';
        }

        $crossBrand = $this->db->queryAll(
            "SELECT a.id FROM hrms_employee_position_assignments a
             INNER JOIN hrms_users u ON u.id = a.employee_id
             INNER JOIN hrms_positions p ON p.id = a.position_id
             INNER JOIN hrms_position_seats s ON s.id = a.seat_id
             WHERE a.status = 'active' AND (u.brand_id <> a.brand_id OR p.brand_id <> a.brand_id OR s.brand_id <> a.brand_id)",
            array()
        );
        if (!empty($crossBrand)) {
            $errors[] = 'Cross-brand assignment detected';
        }

        $dupDept = $this->db->queryAll(
            "SELECT department_code FROM hrms_departments WHERE brand_id = ? AND status = 'active'
             GROUP BY department_code HAVING COUNT(*) > 1",
            array(self::BRAND_ID)
        );
        if (!empty($dupDept)) {
            $errors[] = 'Duplicate active department code detected';
        }

        $dupDesig = $this->db->queryAll(
            "SELECT designation_code FROM hrms_designations WHERE brand_id = ? AND status = 'active'
             GROUP BY designation_code HAVING COUNT(*) > 1",
            array(self::BRAND_ID)
        );
        if (!empty($dupDesig)) {
            $errors[] = 'Duplicate active designation code detected';
        }

        $unverified = $this->db->queryAll(
            "SELECT u.id FROM hrms_employee_position_assignments a
             INNER JOIN hrms_users u ON u.id = a.employee_id AND u.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.status = 'active' AND a.is_primary = 1
               AND (u.factor_user_id IS NULL OR u.factor_user_id <= 0
                    OR u.external_user_id IS NULL OR u.external_user_id <= 0
                    OR u.factor_verified_at IS NULL OR u.status <> 'active')",
            array(self::BRAND_ID)
        );
        if (!empty($unverified)) {
            $errors[] = 'Assigned employee without verified active identity detected';
        }

        $staleMirror = $this->db->queryAll(
            "SELECT u.id FROM hrms_users u
             INNER JOIN hrms_employee_position_assignments a
                     ON a.employee_id = u.id AND a.brand_id = u.brand_id AND a.status = 'active' AND a.is_primary = 1
             LEFT JOIN hrms_departments d ON d.id = u.department_id
             LEFT JOIN hrms_designations g ON g.id = u.designation_id
             WHERE u.brand_id = ?
               AND (d.id IS NULL OR d.status <> 'active' OR g.id IS NULL OR g.status <> 'active')",
            array(self::BRAND_ID)
        );
        if (!empty($staleMirror)) {
            $errors[] = 'Assigned employee still mirrors a retired legacy department/designation';
        }

        return array('ok' => empty($errors), 'errors' => $errors);
    }

    /**
     * @return array
     */
    public function reconcile(): array
    {
        $scalar = function (string $sql, array $params) {
            $row = $this->db->queryOne($sql, $params);
            $values = array_values($row);
            return isset($values[0]) ? (int) $values[0] : 0;
        };

        return array(
            'org_units_total' => $scalar('SELECT COUNT(*) FROM hrms_org_units WHERE brand_id = ?', array(self::BRAND_ID)),
            'org_units_active' => $scalar("SELECT COUNT(*) FROM hrms_org_units WHERE brand_id = ? AND status = 'active'", array(self::BRAND_ID)),
            'org_units_planned' => $scalar("SELECT COUNT(*) FROM hrms_org_units WHERE brand_id = ? AND status = 'planned'", array(self::BRAND_ID)),
            'departments_active' => $scalar("SELECT COUNT(*) FROM hrms_departments WHERE brand_id = ? AND status = 'active'", array(self::BRAND_ID)),
            'departments_retired' => $scalar("SELECT COUNT(*) FROM hrms_departments WHERE brand_id = ? AND status <> 'active'", array(self::BRAND_ID)),
            'designations_active' => $scalar("SELECT COUNT(*) FROM hrms_designations WHERE brand_id = ? AND status = 'active'", array(self::BRAND_ID)),
            'positions_active' => $scalar("SELECT COUNT(*) FROM hrms_positions WHERE brand_id = ? AND status = 'active'", array(self::BRAND_ID)),
            'seats_active' => $scalar("SELECT COUNT(*) FROM hrms_position_seats WHERE brand_id = ? AND control_status = 'active'", array(self::BRAND_ID)),
            'assignments_active_primary' => $scalar("SELECT COUNT(*) FROM hrms_employee_position_assignments WHERE brand_id = ? AND status = 'active' AND is_primary = 1", array(self::BRAND_ID)),
            'employees_active' => $scalar("SELECT COUNT(*) FROM hrms_users WHERE brand_id = ? AND user_type = 'employee' AND status = 'active'", array(self::BRAND_ID)),
            'employees_active_mirroring_retired_masters' => $scalar(
                "SELECT COUNT(*) FROM hrms_users u
                 LEFT JOIN hrms_departments d ON d.id = u.department_id
                 LEFT JOIN hrms_designations g ON g.id = u.designation_id
                 WHERE u.brand_id = ? AND u.user_type = 'employee' AND u.status = 'active'
                   AND (d.id IS NULL OR d.status <> 'active' OR g.id IS NULL OR g.status <> 'active')",
                array(self::BRAND_ID)
            ),
            'vacant_active_seats' => $scalar(
                "SELECT COUNT(*) FROM hrms_position_seats s
                 INNER JOIN hrms_positions p ON p.id = s.position_id AND p.brand_id = s.brand_id
                 INNER JOIN hrms_org_units ou ON ou.id = p.org_unit_id AND ou.brand_id = s.brand_id
                 LEFT JOIN hrms_employee_position_assignments a
                        ON a.seat_id = s.id AND a.status = 'active' AND a.is_primary = 1
                 WHERE s.brand_id = ? AND s.control_status = 'active'
                   AND p.status = 'active' AND ou.status = 'active' AND a.id IS NULL",
                array(self::BRAND_ID)
            ),
            'workforce_exceptions_active' => $scalar("SELECT COUNT(*) FROM hrms_workforce_exceptions WHERE brand_id = ? AND status = 'active'", array(self::BRAND_ID)),
            'workforce_authority' => (string) ($this->db->queryOne(
                'SELECT authority_source FROM hrms_workforce_authority WHERE brand_id = ? LIMIT 1',
                array(self::BRAND_ID)
            )['authority_source'] ?? 'legacy_headcount'),
            'headcount_plans' => $scalar('SELECT COUNT(*) FROM hrms_headcount_plans WHERE brand_id = ?', array(self::BRAND_ID)),
        );
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    protected function uniqueDepartmentCode(string $base): string
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9\-]+/', '-', trim($base)));
        if ($code === '') {
            $code = 'DEPT';
        }
        $code = substr($code, 0, 40);
        $candidate = $code;
        for ($i = 2; $i < 100; $i++) {
            $exists = $this->db->queryOne(
                'SELECT id FROM hrms_departments WHERE brand_id = ? AND department_code = ? LIMIT 1',
                array(self::BRAND_ID, $candidate)
            );
            if (empty($exists['id'])) {
                return $candidate;
            }
            $candidate = substr($code, 0, 37) . '-' . $i;
        }
        throw new \RuntimeException('Unable to allocate a unique department code for ' . $base);
    }

    protected function uniqueDesignationCode(string $base): string
    {
        $code = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '-', trim($base)));
        $code = trim($code, '-');
        if ($code === '') {
            $code = 'DESIG';
        }
        $code = substr($code, 0, 40);
        $candidate = $code;
        for ($i = 2; $i < 100; $i++) {
            $exists = $this->db->queryOne(
                'SELECT id FROM hrms_designations WHERE brand_id = ? AND designation_code = ? LIMIT 1',
                array(self::BRAND_ID, $candidate)
            );
            if (empty($exists['id'])) {
                return $candidate;
            }
            $candidate = substr($code, 0, 37) . '-' . $i;
        }
        throw new \RuntimeException('Unable to allocate a unique designation code for ' . $base);
    }
}
