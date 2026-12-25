<?php

namespace App\Services\HRMS\Employees;

use App\Models\HRMS\Employees\EmployeeBaseModel;

/**
 * Canonical HRMS employee ↔ Factor identity resolution.
 *
 * Terminology (new code only):
 * - erp_user_id     = alias of factor_user_id (legacy field name; no erp_users table)
 * - employee_id     = hrms_db.hrms_users.id
 * - factor_user_id  = hrms_users.factor_user_id = Factor users.id
 * - brand_id        = current company/brand employment scope
 *
 * PHP 7.4 compatible.
 */
class EmployeeIdentityResolver
{
    /** @var EmployeeBaseModel */
    protected $base;

    public function __construct(?EmployeeBaseModel $base = null)
    {
        $this->base = $base !== null ? $base : new EmployeeBaseModel();
    }

    /**
     * Resolve brand-scoped HRMS employee by ERP user id.
     *
     * @return array{found:bool,employee_id:int,erp_user_id:int,factor_user_id:int,brand_id:string,row:array,message?:string}
     */
    public function resolveEmployeeByErpUser($brandId, int $erpUserId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $erpUserId = (int) $erpUserId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $erpUserId <= 0) {
            return $this->emptyEmployee('brand_id and erp_user_id are required.');
        }

        $row = $this->base->queryOne(
            'SELECT id, brand_id, factor_user_id, status, employee_code,
                    branch_id, factor_branch_id, department_id, designation_id,
                    joining_date, employment_type, employment_stage
             FROM hrms_users
             WHERE brand_id = ? AND factor_user_id = ?
             ORDER BY id ASC
             LIMIT 1',
            array($brandId, $erpUserId)
        );

        if (empty($row['id'])) {
            return $this->emptyEmployee('No HRMS employee linked to this ERP user in the current brand.');
        }

        return $this->packEmployee($row);
    }

    /**
     * Resolve ERP identity for a brand-scoped employee.
     *
     * @return array{found:bool,employee_id:int,erp_user_id:int,factor_user_id:int,brand_id:string,erp:array,message?:string}
     */
    public function resolveErpUserByEmployee($brandId, int $employeeId): array
    {
        $employee = $this->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($employee['found'])) {
            return array_merge($this->emptyEmployee((string) ($employee['message'] ?? 'Employee not found.')), array('erp' => array()));
        }

        $erpUserId = (int) $employee['erp_user_id'];
        $erp = array();
        if ($erpUserId > 0) {
            try {
                $proof = (new \App\Services\HRMS\Authorization\ErpFactorIdentityVerifier())->verify($erpUserId);
                if (!empty($proof['verified'])) {
                    $main = \Config\Database::connect('default', false);
                    $factorRow = $main->table('users')
                        ->select('id, email, phone, first_name, last_name, status')
                        ->where('id', $erpUserId)
                        ->get()->getRowArray();
                    if (!empty($factorRow['id']) && strtolower((string) ($factorRow['status'] ?? '')) === 'active') {
                        $erp = array(
                            'id' => (int) $factorRow['id'],
                            'factor_user_id' => (int) $factorRow['id'],
                            'email' => (string) ($factorRow['email'] ?? ''),
                            'phone' => (string) ($factorRow['phone'] ?? ''),
                            'first_name' => (string) ($factorRow['first_name'] ?? ''),
                            'last_name' => (string) ($factorRow['last_name'] ?? ''),
                            'display_name' => trim((string) ($factorRow['first_name'] ?? '') . ' ' . (string) ($factorRow['last_name'] ?? '')),
                            'profile_photo_path' => '',
                            'status' => (string) ($factorRow['status'] ?? 'active'),
                            'source' => 'factor',
                        );
                    }
                }
            } catch (\Throwable $e) {
                $erp = array();
            }
        }

        return array(
            'found' => true,
            'employee_id' => (int) $employee['employee_id'],
            'erp_user_id' => $erpUserId,
            'factor_user_id' => (int) $employee['factor_user_id'],
            'brand_id' => $employee['brand_id'],
            'erp' => $erp,
            'row' => isset($employee['row']) && is_array($employee['row']) ? $employee['row'] : array(),
        );
    }

    /**
     * Resolve Factor link for an employee (verify/sync paths only — not Directory list hydration).
     *
     * @return array{found:bool,employee_id:int,factor_user_id:int,erp_user_id:int,brand_id:string,message?:string}
     */
    public function resolveFactorUser($brandId, int $employeeId): array
    {
        $employee = $this->assertEmployeeInBrand($brandId, $employeeId);
        if (empty($employee['found'])) {
            return array(
                'found' => false,
                'employee_id' => 0,
                'factor_user_id' => 0,
                'erp_user_id' => 0,
                'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId),
                'message' => (string) ($employee['message'] ?? 'Employee not found.'),
            );
        }

        return array(
            'found' => ((int) $employee['factor_user_id']) > 0,
            'employee_id' => (int) $employee['employee_id'],
            'factor_user_id' => (int) $employee['factor_user_id'],
            'erp_user_id' => (int) $employee['erp_user_id'],
            'brand_id' => $employee['brand_id'],
            'message' => ((int) $employee['factor_user_id']) > 0 ? '' : 'No factor_user_id linked on this employee.',
        );
    }

    /**
     * Map logged-in ERP user to current-brand HRMS employee.
     * For Employees domain callers — does not replace base login/session wiring.
     */
    public function resolveCurrentEmployeeForSession($brandId, int $erpUserId): array
    {
        return $this->resolveEmployeeByErpUser($brandId, $erpUserId);
    }

    /**
     * Fail-closed brand membership check.
     *
     * @return array{found:bool,employee_id:int,erp_user_id:int,factor_user_id:int,brand_id:string,row:array,message?:string}
     */
    public function assertEmployeeInBrand($brandId, int $employeeId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $employeeId = (int) $employeeId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            return $this->emptyEmployee('brand_id and employee_id are required.');
        }

        // Profile edit / assignment history need org fields. Omitting them
        // collapses branch/department/designation to empty and corrupts history.
        $row = $this->base->queryOne(
            'SELECT id, brand_id, factor_user_id, status, employee_code,
                    branch_id, factor_branch_id, department_id, designation_id,
                    joining_date, employment_type, employment_stage
             FROM hrms_users
             WHERE id = ? AND brand_id = ?
             LIMIT 1',
            array($employeeId, $brandId)
        );

        if (empty($row['id'])) {
            return $this->emptyEmployee('Employee not found in the current brand.');
        }

        return $this->packEmployee($row);
    }

    /**
     * Fail-closed: branch/department/designation must belong to the current brand.
     *
     * @param array $data
     * @return array{ok:bool,message:string}
     */
    public function assertOrgRefsInBrand($brandId, array $data): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array('ok' => false, 'message' => 'brand_id is required.');
        }

        $checks = array(
                'branch_id' => array('table' => '' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.branches', 'label' => 'Branch'),
            'department_id' => array('table' => 'hrms_departments', 'label' => 'Department'),
            'designation_id' => array('table' => 'hrms_designations', 'label' => 'Designation'),
        );

        foreach ($checks as $field => $meta) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            if ($field === 'branch_id') {
                $id = \App\Services\HRMS\FactorOrganizationKey::id($data[$field]);
                if ($id === '') {
                    continue;
                }
            } else {
                $id = (int) $data[$field];
                if ($id <= 0) {
                    continue;
                }
            }
            $row = $this->base->queryOne(
                'SELECT * FROM ' . $meta['table'] . ' WHERE id = ? AND brand_id = ? LIMIT 1',
                array($id, $brandId)
            );
            if (empty($row['id'])) {
                return array(
                    'ok' => false,
                    'message' => $meta['label'] . ' is not valid for the current brand.',
                );
            }
            if (isset($row['status']) && strtolower((string) $row['status']) !== 'active') {
                return array(
                    'ok' => false,
                    'message' => $meta['label'] . ' is inactive and cannot be assigned to a new or updated employee.',
                );
            }
        }

        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($data['branch_id'] ?? '');
        $departmentId = (int) ($data['department_id'] ?? 0);
        $designationId = (int) ($data['designation_id'] ?? 0);

        if ($departmentId > 0) {
            $department = $this->base->queryOne(
                'SELECT id, branch_id FROM hrms_departments WHERE id = ? AND brand_id = ? LIMIT 1',
                array($departmentId, $brandId)
            );
            $departmentBranchId = \App\Services\HRMS\FactorOrganizationKey::id($department['branch_id'] ?? '');
            if ($branchId !== '' && $departmentBranchId !== '' && $departmentBranchId !== $branchId) {
                return array('ok' => false, 'message' => 'Department does not belong to the selected branch.');
            }
        }

        if ($designationId > 0) {
            $designation = $this->base->queryOne(
                'SELECT g.id, g.department_id, g.status, d.status AS department_status
                 FROM hrms_designations g
                 LEFT JOIN hrms_departments d ON d.id = g.department_id AND d.brand_id = g.brand_id
                 WHERE g.id = ? AND g.brand_id = ? LIMIT 1',
                array($designationId, $brandId)
            );
            $designationDepartmentId = (int) ($designation['department_id'] ?? 0);
            if ($departmentId > 0 && $designationDepartmentId > 0 && $designationDepartmentId !== $departmentId) {
                return array('ok' => false, 'message' => 'Designation does not belong to the selected department.');
            }
            if (strtolower((string) ($designation['department_status'] ?? '')) !== 'active') {
                return array('ok' => false, 'message' => 'This designation belongs to an inactive department and cannot be assigned.');
            }
        }

        return array('ok' => true, 'message' => '');
    }

    /**
     * @param array $row
     * @return array
     */
    private function packEmployee(array $row): array
    {
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['branch_id'] ?? '');
        if ($branchId === '') {
            $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($row['factor_branch_id'] ?? '');
        }
        $row['branch_id'] = $branchId !== '' ? $branchId : null;
        $row['factor_branch_id'] = $branchId !== '' ? $branchId : (string) ($row['factor_branch_id'] ?? '');
        $row['department_id'] = !empty($row['department_id']) ? (int) $row['department_id'] : 0;
        $row['designation_id'] = !empty($row['designation_id']) ? (int) $row['designation_id'] : 0;

        return array(
            'found' => true,
            'employee_id' => (int) ($row['id'] ?? 0),
            'erp_user_id' => (int) ($row['factor_user_id'] ?? 0),
            'factor_user_id' => (int) ($row['factor_user_id'] ?? 0),
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
            'branch_id' => $branchId,
            'department_id' => (int) $row['department_id'],
            'designation_id' => (int) $row['designation_id'],
            'row' => $row,
        );
    }

    /**
     * @param string $message
     * @return array
     */
    private function emptyEmployee(string $message): array
    {
        return array(
            'found' => false,
            'employee_id' => 0,
            'erp_user_id' => 0,
            'factor_user_id' => 0,
            'brand_id' => '',
            'branch_id' => '',
            'department_id' => 0,
            'designation_id' => 0,
            'row' => array(),
            'message' => $message,
        );
    }
}
