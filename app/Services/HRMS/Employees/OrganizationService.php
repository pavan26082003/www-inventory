<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\OrganizationModel;
use App\Models\HRMS\Employees\OrgUnitModel;
use App\Models\HRMS\HRMSEmployeeModel;

/**
 * Organization Management V1 — org units tree CRUD, move, head, bootstrap.
 * Does not own Positions/Seats/Employment Periods or manager_user_id on hrms_users.
 * PHP 7.4 compatible.
 */
class OrganizationService
{
    /** @var OrganizationModel */
    protected $organization;

    /** @var OrgUnitModel */
    protected $units;

    /** @var EmployeeIdentityResolver */
    protected $identity;

    /** @var HRMSEmployeeModel|null */
    protected $employees;

    public function __construct(
        ?OrganizationModel $organization = null,
        ?OrgUnitModel $units = null,
        ?EmployeeIdentityResolver $identity = null,
        ?HRMSEmployeeModel $employees = null
    ) {
        $this->organization = $organization !== null ? $organization : new OrganizationModel();
        $this->units = $units !== null ? $units : $this->organization->orgUnits();
        $this->identity = $identity !== null ? $identity : new EmployeeIdentityResolver();
        $this->employees = $employees;
    }

    /**
     * Workspace payload for page shell (legacy masters + org units summary).
     *
     * @return array
     */
    public function getWorkspaceData($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $employees = $this->employeesModel();
        $summary = $this->getSummary($brandId);
        $bootstrap = $this->organization->bootstrapStatus($brandId);

        return array(
            'ownership_note' => 'Organization Management V1 owns org-unit hierarchy. Departments/Designations/Branches remain operational masters under Employee Setup.',
            'counts' => array(
                'branches' => (int) $employees->getBranchesCount($brandId),
                'departments' => (int) $employees->getDepartmentsCount($brandId),
                'designations' => (int) $employees->getDesignationsCount($brandId),
                'org_units' => (int) ($summary['org_unit_count'] ?? 0),
                'org_units_active' => (int) ($summary['org_unit_active_count'] ?? 0),
            ),
            'branches' => $this->organization->listBranches($brandId),
            'unit_types' => OrgUnitModel::allowedUnitTypes(),
            'bootstrap' => $bootstrap,
            'summary' => $summary,
            'links' => array(
                array('hash' => 'departments', 'label' => 'Departments', 'owner' => 'setup'),
                array('hash' => 'designations', 'label' => 'Designations', 'owner' => 'setup'),
                array('hash' => 'branches', 'label' => 'Branches', 'owner' => 'setup'),
                array('hash' => 'employee-setup', 'label' => 'Employee Setup', 'owner' => 'setup'),
            ),
        );
    }

    /**
     * @return array
     */
    public function getSummary($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $byType = array();
        foreach (OrgUnitModel::allowedUnitTypes() as $type) {
            $byType[$type] = 0;
        }
        foreach ($this->units->listUnits($brandId, array()) as $row) {
            $t = (string) ($row['unit_type'] ?? 'custom');
            if (!isset($byType[$t])) {
                $byType[$t] = 0;
            }
            $byType[$t]++;
        }

        return array(
            'brand_id' => $brandId,
            'org_unit_count' => $this->units->countByBrand($brandId),
            'org_unit_active_count' => $this->units->countByBrand($brandId, 'active'),
            'org_unit_inactive_count' => $this->units->countByBrand($brandId, 'inactive'),
            'by_type' => $byType,
            'table_ready' => $this->units->tableReady(),
        );
    }

    /**
     * @param array $filters
     * @return array
     */
    public function listUnits($brandId, array $filters = array()): array
    {
        return array(
            'units' => $this->units->listUnits($brandId, $filters),
            'filters' => $filters,
        );
    }

    /**
     * Nested tree from flat brand units.
     *
     * @param array $filters
     * @return array
     */
    public function getTree($brandId, array $filters = array()): array
    {
        $flat = $this->units->listUnits($brandId, $filters);
        $people = $this->units->peopleCountsByUnit($brandId);
        $assignees = $this->assignedEmployeesByUnit($brandId);
        foreach ($flat as &$row) {
            $uid = (int) ($row['id'] ?? 0);
            $row['people_count'] = isset($people[$uid]) ? (int) $people[$uid] : 0;
            $row['assigned_employees'] = isset($assignees[$uid]) ? $assignees[$uid] : array();
            $headUserType = (string) ($row['head_user_type'] ?? '');
            $row['is_company_head_unit'] = ((string) ($row['unit_type'] ?? '') === 'company')
                || ((string) ($row['code'] ?? '') === 'AF-EXEC');
            $row['company_head_label'] = '';
            if (!empty($row['head_employee_id']) && ($row['is_company_head_unit'] || $headUserType === 'brand_admin')) {
                $row['company_head_label'] = 'Company Head';
            }
        }
        unset($row);

        return array(
            'tree' => $this->buildTree($flat),
            'flat' => $flat,
            'filters' => $filters,
        );
    }

    /**
     * @return array<int,array>
     */
    protected function assignedEmployeesByUnit($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || !$this->units->tableReady()) {
            return array();
        }
        $rows = $this->units->queryAll(
            'SELECT p.org_unit_id AS unit_id,
                    emp.id AS employee_id, emp.employee_code, emp.display_name,
                    p.position_name, p.position_code, s.seat_code
             FROM hrms_employee_position_assignments a
             INNER JOIN hrms_positions p ON p.id = a.position_id AND p.brand_id = a.brand_id
             INNER JOIN hrms_position_seats s ON s.id = a.seat_id AND s.brand_id = a.brand_id
             INNER JOIN hrms_users emp ON emp.id = a.employee_id AND emp.brand_id = a.brand_id
             WHERE a.brand_id = ?
               AND a.status = \'active\'
               AND a.is_primary = 1
               AND emp.user_type = \'employee\'
             ORDER BY emp.display_name ASC',
            array($brandId)
        );
        $map = array();
        foreach ($rows as $row) {
            $uid = (int) ($row['unit_id'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            if (!isset($map[$uid])) {
                $map[$uid] = array();
            }
            $map[$uid][] = $row;
        }
        return $map;
    }

    /**
     * @return array
     */
    public function getUnitDetails($brandId, int $unitId): array
    {
        $unit = $this->units->getUnit($brandId, $unitId);
        if (empty($unit['id'])) {
            return array('found' => false, 'message' => 'Organization unit not found in the current brand.');
        }
        $people = $this->units->peopleCountsByUnit($brandId);
        $unit['people_count'] = isset($people[(int) $unit['id']]) ? (int) $people[(int) $unit['id']] : 0;
        $unit['children'] = $this->units->listUnits($brandId, array('parent_id' => (int) $unit['id']));
        $unit['descendant_ids'] = $this->units->descendantIds($brandId, (int) $unit['id']);
        $unit['assigned_employees'] = $this->units->listAssignedEmployeesForUnit($brandId, (int) $unit['id']);
        $unit['is_company_head_unit'] = ((string) ($unit['unit_type'] ?? '') === 'company')
            || ((string) ($unit['code'] ?? '') === 'AF-EXEC');
        $headUserType = (string) ($unit['head_user_type'] ?? '');
        $unit['company_head_label'] = '';
        if (!empty($unit['head_employee_id']) && ($unit['is_company_head_unit'] || $headUserType === 'brand_admin')) {
            $unit['company_head_label'] = 'Company Head';
        }
        return array('found' => true, 'unit' => $unit);
    }

    /**
     * @param array $data
     * @return array
     */
    public function createUnit($brandId, array $data, int $actorEmployeeId = 0): array
    {
        if (!$this->units->tableReady()) {
            return $this->fail('Organization units table is not installed.');
        }

        $normalized = $this->normalizePayload($brandId, $data, 0);
        if (empty($normalized['ok'])) {
            return $this->fail((string) $normalized['message']);
        }
        $row = $normalized['row'];
        $row['brand_id'] = $brandId;
        $row['created_by_user_id'] = $actorEmployeeId > 0 ? $actorEmployeeId : null;
        $row['updated_by_user_id'] = $actorEmployeeId > 0 ? $actorEmployeeId : null;
        $row['created_at'] = date('Y-m-d H:i:s');

        $id = $this->units->insertUnit($row);
        if ($id <= 0) {
            return $this->fail('Unable to create organization unit. Check unique code and references.');
        }

        $after = $this->units->getUnit($brandId, $id);
        $this->audit($brandId, $actorEmployeeId, 'organization.unit.created', $id, null, $after, '');
        return array(
            'success' => true,
            'unit_id' => $id,
            'unit' => $after,
            'message' => 'Organization unit created.',
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function updateUnit($brandId, int $unitId, array $data, int $actorEmployeeId = 0): array
    {
        $before = $this->units->getUnit($brandId, $unitId);
        if (empty($before['id'])) {
            return $this->fail('Organization unit not found in the current brand.');
        }

        // Parent changes go through moveUnit.
        unset($data['parent_id'], $data['brand_id']);

        $normalized = $this->normalizePayload($brandId, array_merge($before, $data), $unitId);
        if (empty($normalized['ok'])) {
            return $this->fail((string) $normalized['message']);
        }

        $row = $normalized['row'];
        unset($row['brand_id'], $row['parent_id']);
        $row['updated_by_user_id'] = $actorEmployeeId > 0 ? $actorEmployeeId : null;
        $row['updated_at'] = date('Y-m-d H:i:s');

        if (!$this->units->updateUnit($brandId, $unitId, $row)) {
            return $this->fail('Unable to update organization unit.');
        }

        $after = $this->units->getUnit($brandId, $unitId);
        $this->audit($brandId, $actorEmployeeId, 'organization.unit.updated', $unitId, $before, $after, '');
        return array(
            'success' => true,
            'unit_id' => $unitId,
            'unit' => $after,
            'message' => 'Organization unit updated.',
        );
    }

    /**
     * @param array $data parent_id, reason, effective_from
     * @return array
     */
    public function moveUnit($brandId, int $unitId, array $data, int $actorEmployeeId = 0): array
    {
        $before = $this->units->getUnit($brandId, $unitId);
        if (empty($before['id'])) {
            return $this->fail('Organization unit not found in the current brand.');
        }

        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            return $this->fail('A reason is required to move an organization unit.');
        }

        $newParentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : null;
        if ($newParentId === '' || $newParentId === null) {
            $newParentId = null;
        } else {
            $newParentId = (int) $newParentId;
        }

        if ($newParentId !== null && $newParentId === $unitId) {
            return $this->fail('A unit cannot be moved under itself.');
        }

        if ($newParentId !== null && $newParentId > 0) {
            $parent = $this->units->getUnit($brandId, $newParentId);
            if (empty($parent['id'])) {
                return $this->fail('Target parent is not valid for the current brand.');
            }
            if ((string) ($parent['status'] ?? '') === 'inactive' && (string) ($before['status'] ?? '') === 'active') {
                return $this->fail('Cannot move an active unit under an inactive parent.');
            }
            $descendants = $this->units->descendantIds($brandId, $unitId);
            if (in_array($newParentId, $descendants, true)) {
                return $this->fail('Cannot move a unit under its descendant (cycle prevention).');
            }
        } else {
            $newParentId = null;
        }

        $update = array(
            'parent_id' => $newParentId,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($data['effective_from'])) {
            $update['effective_from'] = (string) $data['effective_from'];
        }

        if (!$this->units->updateUnit($brandId, $unitId, $update)) {
            return $this->fail('Unable to move organization unit.');
        }

        $after = $this->units->getUnit($brandId, $unitId);
        $this->audit($brandId, $actorEmployeeId, 'organization.unit.moved', $unitId, array(
            'parent_id' => $before['parent_id'] ?? null,
            'parent_name' => $before['parent_name'] ?? null,
        ), array(
            'parent_id' => $after['parent_id'] ?? null,
            'parent_name' => $after['parent_name'] ?? null,
            'reason' => $reason,
            'effective_from' => $update['effective_from'] ?? null,
        ), $reason);

        return array(
            'success' => true,
            'unit_id' => $unitId,
            'unit' => $after,
            'message' => 'Organization unit moved.',
        );
    }

    /**
     * @param array $data head_employee_id (HRMS employee id)
     * @return array
     */
    public function assignHead($brandId, int $unitId, array $data, int $actorEmployeeId = 0): array
    {
        $before = $this->units->getUnit($brandId, $unitId);
        if (empty($before['id'])) {
            return $this->fail('Organization unit not found in the current brand.');
        }

        $headId = array_key_exists('head_employee_id', $data) ? (int) $data['head_employee_id'] : 0;
        if ($headId < 0) {
            $headId = 0;
        }

        if ($headId > 0) {
            $emp = $this->identity->assertEmployeeInBrand($brandId, $headId);
            if (empty($emp['found'])) {
                return $this->fail('Head employee must belong to the current brand (HRMS employee_id).');
            }
        }

        $update = array(
            'head_employee_id' => $headId > 0 ? $headId : null,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if (!$this->units->updateUnit($brandId, $unitId, $update)) {
            return $this->fail('Unable to assign organization head.');
        }

        $after = $this->units->getUnit($brandId, $unitId);
        $this->audit($brandId, $actorEmployeeId, 'organization.unit.head_changed', $unitId, array(
            'head_employee_id' => $before['head_employee_id'] ?? null,
        ), array(
            'head_employee_id' => $after['head_employee_id'] ?? null,
            'head_display_name' => $after['head_display_name'] ?? null,
        ), trim((string) ($data['reason'] ?? '')));

        return array(
            'success' => true,
            'unit_id' => $unitId,
            'unit' => $after,
            'message' => $headId > 0 ? 'Organization head assigned.' : 'Organization head cleared.',
        );
    }

    /**
     * @return array
     */
    public function setStatus($brandId, int $unitId, string $status, int $actorEmployeeId = 0, string $reason = ''): array
    {
        $status = strtolower(trim($status));
        if (!in_array($status, array('active', 'inactive', 'planned'), true)) {
            return $this->fail('Status must be active, inactive, or planned.');
        }

        $before = $this->units->getUnit($brandId, $unitId);
        if (empty($before['id'])) {
            return $this->fail('Organization unit not found in the current brand.');
        }

        // Deactivating a parent while active children remain is what created the
        // confusing "inactive Human Resources + active nested HR" tree. Block it.
        if ($status === 'inactive') {
            $activeChildren = 0;
            foreach ($this->units->listUnits($brandId, array()) as $row) {
                if ((int) ($row['parent_id'] ?? 0) === $unitId && (string) ($row['status'] ?? '') === 'active') {
                    $activeChildren++;
                }
            }
            if ($activeChildren > 0) {
                return $this->fail('Cannot deactivate this unit while it still has ' . $activeChildren . ' active child unit(s). Deactivate or move the children first.');
            }
        }

        if (!$this->units->updateUnit($brandId, $unitId, array(
            'status' => $status,
            'updated_by_user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ))) {
            return $this->fail('Unable to update organization unit status.');
        }

        $after = $this->units->getUnit($brandId, $unitId);
        $action = $status === 'active' ? 'organization.unit.activated' : 'organization.unit.deactivated';
        $this->audit($brandId, $actorEmployeeId, $action, $unitId, $before, $after, $reason);

        return array(
            'success' => true,
            'unit_id' => $unitId,
            'unit' => $after,
            'message' => $status === 'active' ? 'Organization unit activated.' : 'Organization unit deactivated.',
        );
    }

    /**
     * Department → org unit mapping.
     * Default is preview-only. Pass $options['apply']=true after explicit confirmation.
     *
     * @param array $options
     * @return array
     */
    public function bootstrapDepartments($brandId, int $actorEmployeeId = 0, array $options = array()): array
    {
        if (!$this->units->tableReady()) {
            return $this->fail('Organization units table is not installed.');
        }

        $apply = !empty($options['apply']);
        $departments = $this->organization->listDepartmentsForBootstrap($brandId);
        $created = 0;
        $skipped = 0;
        $errors = array();
        $mappedIds = array();
        $preview = array();

        foreach ($departments as $dept) {
            $deptId = (int) ($dept['id'] ?? 0);
            if ($deptId <= 0) {
                continue;
            }
            $existing = $this->units->findByLegacyDepartment($brandId, $deptId);
            if (!empty($existing['id'])) {
                $skipped++;
                $mappedIds[] = (int) $existing['id'];
                $preview[] = array(
                    'department_id' => $deptId,
                    'department_name' => (string) ($dept['department_name'] ?? ''),
                    'action' => 'skip_already_mapped',
                    'unit_id' => (int) $existing['id'],
                );
                continue;
            }

            $code = trim((string) ($dept['department_code'] ?? ''));
            if ($code === '') {
                $code = 'DEPT-' . $deptId;
            }
            if ($this->units->codeExists($brandId, $code)) {
                $code = 'DEPT-' . $deptId . '-' . preg_replace('/[^A-Za-z0-9_-]/', '', $code);
            }

            $headId = (int) ($dept['head_employee_id'] ?? ($dept['manager_user_id'] ?? 0));
            if ($headId > 0) {
                $emp = $this->identity->assertEmployeeInBrand($brandId, $headId);
                if (empty($emp['found'])) {
                    $headId = 0;
                }
            }

            $branchId = \App\Services\HRMS\FactorOrganizationKey::id($dept['branch_id'] ?? '');
            if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '') {
                $branchOk = $this->identity->assertOrgRefsInBrand($brandId, array('branch_id' => $branchId));
                if (empty($branchOk['ok'])) {
                    $branchId = 0;
                }
            }

            $payload = array(
                'unit_type' => 'department',
                'code' => $code,
                'name' => (string) ($dept['department_name'] ?? ('Department ' . $deptId)),
                'description' => (string) ($dept['description'] ?? ''),
                'legacy_department_id' => $deptId,
                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' ? $branchId : null,
                'head_employee_id' => $headId > 0 ? $headId : null,
                'status' => ((string) ($dept['status'] ?? 'active') === 'inactive') ? 'inactive' : 'active',
                'sort_order' => $deptId,
                'parent_id' => null,
            );

            $preview[] = array(
                'department_id' => $deptId,
                'department_name' => (string) ($dept['department_name'] ?? ''),
                'action' => $apply ? 'create' : 'would_create',
                'proposed_code' => $code,
                'proposed_name' => $payload['name'],
            );

            if (!$apply) {
                continue;
            }

            $result = $this->createUnit($brandId, $payload, $actorEmployeeId);
            if (empty($result['success'])) {
                $errors[] = array(
                    'department_id' => $deptId,
                    'message' => (string) ($result['message'] ?? 'create failed'),
                );
                continue;
            }
            $created++;
            $mappedIds[] = (int) $result['unit_id'];
        }

        if (!$apply) {
            $wouldCreate = 0;
            foreach ($preview as $row) {
                if (($row['action'] ?? '') === 'would_create') {
                    $wouldCreate++;
                }
            }
            return array(
                'success' => true,
                'preview' => true,
                'apply' => false,
                'created' => 0,
                'skipped' => $skipped,
                'would_create' => $wouldCreate,
                'errors' => array(),
                'preview_rows' => $preview,
                'status' => $this->organization->bootstrapStatus($brandId),
                'message' => 'Preview only. No organization units were created. Confirm apply to write changes.',
                'warning' => 'Syncing department masters can import demo/E2E departments as top-level units. Prefer the approved Arctic Fox hierarchy.',
            );
        }

        return array(
            'success' => empty($errors),
            'preview' => false,
            'apply' => true,
            'created' => $created,
            'skipped' => $skipped,
            'errors' => $errors,
            'mapped_unit_ids' => $mappedIds,
            'preview_rows' => $preview,
            'status' => $this->organization->bootstrapStatus($brandId),
            'message' => empty($errors)
                ? ('Bootstrap complete: created ' . $created . ', skipped ' . $skipped . '.')
                : ('Bootstrap finished with errors: created ' . $created . ', skipped ' . $skipped . ', errors ' . count($errors) . '.'),
        );
    }

    /**
     * @return array
     */
    public function bootstrapStatus($brandId): array
    {
        return $this->organization->bootstrapStatus($brandId);
    }

    /**
     * Reporting V1: organization heads only (not full manager hierarchy).
     *
     * @return array
     */
    public function getReportingSummary($brandId): array
    {
        $units = $this->units->listUnits($brandId, array('status' => 'active'));
        $heads = array();
        foreach ($units as $unit) {
            $headId = (int) ($unit['head_employee_id'] ?? 0);
            if ($headId <= 0) {
                continue;
            }
            $heads[] = array(
                'unit_id' => (int) $unit['id'],
                'unit_code' => (string) ($unit['code'] ?? ''),
                'unit_name' => (string) ($unit['name'] ?? ''),
                'unit_type' => (string) ($unit['unit_type'] ?? ''),
                'head_employee_id' => $headId,
                'head_display_name' => (string) ($unit['head_display_name'] ?? ''),
                'head_employee_code' => (string) ($unit['head_employee_code'] ?? ''),
                'note' => 'Organization head only — not a complete individual reporting line.',
            );
        }

        return array(
            'note' => 'V1 reporting shows organization-unit heads only. Individual manager hierarchy becomes authoritative after Positions/reporting positions.',
            'heads' => $heads,
            'head_count' => count($heads),
            'active_unit_count' => count($units),
        );
    }

    /**
     * @param array $flat
     * @return array
     */
    protected function buildTree(array $flat): array
    {
        $nodes = array();
        foreach ($flat as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $row['children'] = array();
            $nodes[$id] = $row;
        }

        $roots = array();
        foreach ($nodes as $id => &$node) {
            $pid = $node['parent_id'] !== null && $node['parent_id'] !== '' ? (int) $node['parent_id'] : 0;
            if ($pid > 0 && isset($nodes[$pid])) {
                $nodes[$pid]['children'][] = &$node;
            } else {
                $roots[] = &$node;
            }
        }
        unset($node);

        return $roots;
    }

    /**
     * @param array $data
     * @return array{ok:bool,message?:string,row?:array}
     */
    protected function normalizePayload($brandId, array $data, int $unitId): array
    {
        $type = strtolower(trim((string) ($data['unit_type'] ?? 'department')));
        if ($type === '') {
            $type = 'custom';
        }
        if (!in_array($type, OrgUnitModel::allowedUnitTypes(), true)) {
            return array('ok' => false, 'message' => 'Invalid organization unit type.');
        }

        $code = trim((string) ($data['code'] ?? ''));
        $name = trim((string) ($data['name'] ?? ''));
        if ($code === '') {
            return array('ok' => false, 'message' => 'Organization unit code is required.');
        }
        if ($name === '') {
            return array('ok' => false, 'message' => 'Organization unit name is required.');
        }
        if ($this->units->codeExists($brandId, $code, $unitId)) {
            return array('ok' => false, 'message' => 'Organization unit code already exists in this brand.');
        }

        $parentId = array_key_exists('parent_id', $data) ? $data['parent_id'] : null;
        if ($parentId === '' || $parentId === null || (int) $parentId === 0) {
            $parentId = null;
        } else {
            $parentId = (int) $parentId;
            if ($parentId === $unitId && $unitId > 0) {
                return array('ok' => false, 'message' => 'A unit cannot be its own parent.');
            }
            $parent = $this->units->getUnit($brandId, $parentId);
            if (empty($parent['id'])) {
                return array('ok' => false, 'message' => 'Parent unit must belong to the current brand.');
            }
            if ((string) ($parent['status'] ?? '') === 'inactive') {
                return array('ok' => false, 'message' => 'Cannot place a unit under an inactive parent. Activate the parent first, or choose an active parent.');
            }
            if ($unitId > 0) {
                $descendants = $this->units->descendantIds($brandId, $unitId);
                if (in_array($parentId, $descendants, true)) {
                    return array('ok' => false, 'message' => 'Cannot set a descendant as parent (cycle prevention).');
                }
            }
        }

        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize(isset($data['branch_id']) ? $data['branch_id'] : '');
        $headId = isset($data['head_employee_id']) ? (int) $data['head_employee_id'] : 0;
        $legacyDeptId = isset($data['legacy_department_id']) ? (int) $data['legacy_department_id'] : 0;

        $orgRefs = array();
        if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '') {
            $orgRefs['branch_id'] = $branchId;
        }
        if (!empty($orgRefs)) {
            $refCheck = $this->identity->assertOrgRefsInBrand($brandId, $orgRefs);
            if (empty($refCheck['ok'])) {
                return array('ok' => false, 'message' => (string) ($refCheck['message'] ?? 'Branch is not valid for the current brand.'));
            }
        }

        if ($headId > 0) {
            $emp = $this->identity->assertEmployeeInBrand($brandId, $headId);
            if (empty($emp['found'])) {
                return array('ok' => false, 'message' => 'Head employee must belong to the current brand.');
            }
        }

        if ($legacyDeptId > 0) {
            $dept = $this->organization->queryOne(
                'SELECT id FROM hrms_departments WHERE id = ? AND brand_id = ? LIMIT 1',
                array($legacyDeptId, $brandId)
            );
            if (empty($dept['id'])) {
                return array('ok' => false, 'message' => 'legacy_department_id must belong to the current brand.');
            }
            $existingLegacy = $this->units->findByLegacyDepartment($brandId, $legacyDeptId);
            if (!empty($existingLegacy['id']) && (int) $existingLegacy['id'] !== $unitId) {
                return array('ok' => false, 'message' => 'This department is already mapped to another org unit.');
            }
        }

        $status = strtolower(trim((string) ($data['status'] ?? 'active')));
        if (!in_array($status, array('active', 'inactive', 'planned'), true)) {
            $status = 'active';
        }

        $row = array(
            'parent_id' => $parentId,
            'unit_type' => $type,
            'code' => $code,
            'name' => $name,
            'description' => trim((string) ($data['description'] ?? '')) !== '' ? trim((string) $data['description']) : null,
            'legacy_department_id' => $legacyDeptId > 0 ? $legacyDeptId : null,
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($branchId) !== '' ? $branchId : null,
            'head_employee_id' => $headId > 0 ? $headId : null,
            'status' => $status,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'effective_from' => !empty($data['effective_from']) ? (string) $data['effective_from'] : null,
            'effective_to' => !empty($data['effective_to']) ? (string) $data['effective_to'] : null,
        );

        return array('ok' => true, 'row' => $row);
    }

    protected function employeesModel(): HRMSEmployeeModel
    {
        if ($this->employees === null) {
            $this->employees = new HRMSEmployeeModel();
        }
        return $this->employees;
    }

    /**
     * @param mixed $old
     * @param mixed $new
     */
    protected function audit($brandId, int $actorEmployeeId, string $actionKey, int $recordId, $old, $new, string $reason): void
    {
        try {
            $newData = is_array($new) ? $new : array();
            if ($reason !== '') {
                $newData['_reason'] = $reason;
            }
            $this->organization->addAuditLogPublic(array(
                'brand_id' => $brandId,
                'user_id' => $actorEmployeeId > 0 ? $actorEmployeeId : null,
                'action_key' => $actionKey,
                'module_key' => 'employees.organization',
                'record_table' => 'hrms_org_units',
                'record_id' => $recordId,
                'old_data' => $old,
                'new_data' => $newData,
            ));
        } catch (\Throwable $e) {
            // Audit must not break mutations.
        }
    }

    /**
     * @return array
     */
    protected function fail(string $message): array
    {
        return array(
            'success' => false,
            'message' => $message,
        );
    }
}
