<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesRoleService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesAuditService */
    protected $audit;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->audit = new SalesAuditService($this->model);
    }

    public function listRoles(array $context): array
    {
        $this->access->assertCan($context, 'roles.manage');
        if (!$this->model->tableExists('sales_roles')) {
            return array('items' => array(), 'total' => 0);
        }
        $rows = $this->model->db()->table('sales_roles')
            ->groupStart()
            ->where('company_id', 0)
            ->orWhere('company_id', $this->model->companyId($context))
            ->groupEnd()
            ->where('status', 'active')
            ->orderBy('is_system', 'DESC')
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();
        return array('items' => $rows, 'total' => count($rows));
    }

    public function listPermissions(array $context): array
    {
        $this->access->assertCan($context, 'roles.manage');
        if (!$this->model->tableExists('sales_permissions')) {
            return array('items' => array(), 'total' => 0);
        }
        $rows = $this->model->db()->table('sales_permissions')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->get()
            ->getResultArray();
        return array('items' => $rows, 'total' => count($rows));
    }

    public function assign(array $context, int $userId, int $roleId): array
    {
        $this->access->assertCan($context, 'roles.manage');
        if ($userId <= 0 || $roleId <= 0) {
            throw new \InvalidArgumentException('User and role are required.');
        }
        $role = $this->model->db()->table('sales_roles')
            ->select('code')
            ->where('id', $roleId)
            ->where('status', 'active')
            ->get(1)
            ->getRowArray();
        $roleKey = trim((string) ($role['code'] ?? ''));
        if ($roleKey === '') {
            throw new \InvalidArgumentException('The selected Sales role is invalid or inactive.');
        }
        $row = array(
            'user_id' => $userId,
            'role_key' => $roleKey,
            'effective_from' => date('Y-m-d'),
            'status' => 'active',
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        $brandId = $this->model->factorBrandId($context);
        $branchId = $this->model->factorBranchId($context);
        if ($this->model->salesUserRolesHasColumn('brand_id')) {
            $row['brand_id'] = $brandId !== '' ? $brandId : null;
        }
        if ($this->model->salesUserRolesHasColumn('branch_id')) {
            $row['branch_id'] = $branchId !== '' ? $branchId : null;
        }
        $this->model->db()->table('sales_user_roles')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $this->audit->log($context, 'role', $id, 'assign', null, array('user_id' => $userId, 'role_key' => $roleKey));
        return array('id' => $id, 'user_id' => $userId, 'role_key' => $roleKey);
    }
}
