<?php

namespace App\Models\HRMS\Employees;

/**
 * Organization aggregate helpers (summary + department bootstrap sources).
 * Master department CRUD remains on legacy Setup endpoints.
 * PHP 7.4 compatible.
 */
class OrganizationModel extends EmployeeBaseModel
{
    /** @var OrgUnitModel */
    protected $orgUnits;

    public function __construct(?OrgUnitModel $orgUnits = null)
    {
        parent::__construct();
        $this->orgUnits = $orgUnits !== null ? $orgUnits : new OrgUnitModel();
    }

    public function orgUnits(): OrgUnitModel
    {
        return $this->orgUnits;
    }

    /**
     * Legacy departments for bootstrap mapping (brand scoped).
     *
     * @return array
     */
    public function listDepartmentsForBootstrap($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }

        return $this->fetchAll(
            'SELECT d.id, d.brand_id, d.branch_id, d.department_name, d.department_code,
                    d.manager_user_id, d.description, d.status,
                    u.id AS head_employee_id, u.display_name AS head_display_name
             FROM hrms_departments d
             LEFT JOIN hrms_users u
               ON u.id = d.manager_user_id AND u.brand_id = d.brand_id
             WHERE d.brand_id = ?
             ORDER BY d.department_name ASC, d.id ASC',
            array($brandId)
        );
    }

    /**
     * @return array
     */
    public function bootstrapStatus($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $departments = $this->listDepartmentsForBootstrap($brandId);
        $mapped = 0;
        $unmapped = array();
        foreach ($departments as $dept) {
            $deptId = (int) ($dept['id'] ?? 0);
            $existing = $this->orgUnits->findByLegacyDepartment($brandId, $deptId);
            if (!empty($existing['id'])) {
                $mapped++;
            } else {
                $unmapped[] = array(
                    'department_id' => $deptId,
                    'department_code' => (string) ($dept['department_code'] ?? ''),
                    'department_name' => (string) ($dept['department_name'] ?? ''),
                    'status' => (string) ($dept['status'] ?? ''),
                );
            }
        }

        return array(
            'brand_id' => $brandId,
            'org_units_table_ready' => $this->orgUnits->tableReady(),
            'department_count' => count($departments),
            'mapped_count' => $mapped,
            'unmapped_count' => count($unmapped),
            'unmapped' => $unmapped,
            'org_unit_count' => $this->orgUnits->countByBrand($brandId),
            'org_unit_active_count' => $this->orgUnits->countByBrand($brandId, 'active'),
        );
    }

    /**
     * @return array
     */
    public function listBranches($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }
        return $this->fetchAll(
            'SELECT id, brand_id, branch_name, branch_code, status
             FROM ' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches
             WHERE brand_id = ?
             ORDER BY branch_name ASC',
            array($brandId)
        );
    }

    /**
     * Public audit writer for organization domain services.
     *
     * @param array $data
     */
    public function addAuditLogPublic(array $data): int
    {
        return (int) $this->addAuditLog($data);
    }
}
