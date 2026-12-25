<?php

namespace App\Models\AssetManagement;

class AssetManagementUserModel extends AssetManagementErpCoreModel
{
    public function findAllowedUser($externalUserId, $email = '', $preferredBrandId = 0)
    {
        $externalUserId = (int) $externalUserId;
        if ($externalUserId <= 0) return null;
        unset($email, $preferredBrandId);
        return null;

        $builder = $this->db->table('erp_users u')->select('u.*')
            ->groupStart()->where('u.id', $externalUserId)->orWhere('u.external_user_id', $externalUserId)->groupEnd()
            ->where('u.status', 'active');
        if (trim($email) !== '') {
            $builder->groupStart()->where('u.email', trim($email))->orWhere('u.external_email', trim($email))->groupEnd();
        }
        $user = $builder->get(1)->getRowArray();
        if (!$user) return null;

        $access = $this->db->table('erp_user_module_access uma')
            ->select('uma.brand_id,uma.branch_id,uma.access_level,uba.department_id,uba.designation_id,COALESCE(uba.is_default,0) is_default')
            ->join('erp_user_brand_access uba', 'uba.user_id=uma.user_id AND uba.brand_id=uma.brand_id AND uba.access_status="active"', 'left')
            ->where('uma.user_id', (int) $user['id'])->where('uma.module_key', 'asset_management')
            ->where('uma.access_status', 'active');
        if ((int) $preferredBrandId > 0) $access->where('uma.brand_id', (int) $preferredBrandId);
        $row = $access->orderBy('is_default', 'DESC')->orderBy('uma.id', 'ASC')->get(1)->getRowArray();
        if (!$row) return null;

        $user = array_merge($user, $row);
        $user['brand_id'] = (int) $row['brand_id'];
        $user['branch_id'] = (int) ($row['branch_id'] ?? 0);
        $user['department_id'] = (int) ($row['department_id'] ?? 0);
        $user['role'] = strtolower((string) ($row['access_level'] ?? 'viewer'));
        // Manager / Admin / Head are the same AMS admin capability.
        if ($user['role'] === 'manager') {
            $user['role'] = 'admin';
        }
        $roleLabels = array(
            'admin' => 'Admin',
            'owner' => 'Admin',
            'manager' => 'Admin',
            'operator' => 'Team Lead',
            'viewer' => 'Member',
            'restricted' => 'Member',
        );
        $user['role_label'] = $roleLabels[$user['role']] ?? ucwords($user['role']);
        $user['is_team_lead'] = ($user['role'] === 'operator');
        $user['is_department_head'] = in_array($user['role'], array('admin', 'owner'), true);
        $user['can_manage_disposal'] = in_array($user['role'], array('admin', 'owner', 'operator'), true);
        $user['full_name'] = trim((string) ($user['display_name'] ?? ''));
        if ($user['full_name'] === '') $user['full_name'] = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
        if ($user['full_name'] === '') $user['full_name'] = (string) ($user['email'] ?? 'Asset Management User');

        // Enrich profile labels used by staff dashboard
        $user['brand_name'] = $this->lookupName('erp_brands', (int) $user['brand_id'], array('brand_name', 'company_name', 'name'));
        if ($user['brand_name'] === '') {
            $user['brand_name'] = 'Brand ' . (int) $user['brand_id'];
        }
        $user['department_name'] = $this->lookupName('erp_departments', (int) $user['department_id'], array('department_name', 'name'));
        $user['branch_name'] = $this->lookupName('erp_branches', (int) $user['branch_id'], array('branch_name', 'name'));
        $user['designation_name'] = $this->lookupName('erp_designations', (int) ($row['designation_id'] ?? 0), array('designation_name', 'name'));
        $user['manager_name'] = '';
        $user['employee_code'] = (string) ($user['employee_code'] ?? $user['employee_id'] ?? $user['external_user_id'] ?? $user['id']);

        return $user;
    }

    protected function lookupName($table, $id, array $columns)
    {
        if ($id <= 0) {
            return '';
        }
        try {
            if (!$this->db->tableExists($table)) {
                return '';
            }
            $row = $this->db->table($table)->where('id', $id)->get(1)->getRowArray();
            if (!$row) {
                return '';
            }
            foreach ($columns as $col) {
                if (!empty($row[$col])) {
                    return (string) $row[$col];
                }
            }
        } catch (\Throwable $e) {
        }
        return '';
    }

    public function employees($brandId, $search = '', $departmentId = 0)
    {
        $builder = $this->db->table('erp_users u')
            ->select('u.id,u.external_user_id,u.display_name,u.first_name,u.last_name,u.email,uba.branch_id,uba.department_id')
            ->join('erp_user_brand_access uba', 'uba.user_id=u.id AND uba.access_status="active"', 'inner')
            ->where('uba.brand_id', (int) $brandId)->where('u.status', 'active');
        if ((int) $departmentId > 0) {
            $builder->where('uba.department_id', (int) $departmentId);
        }
        if (trim($search) !== '') {
            $q = trim($search);
            $builder->groupStart()
                ->like('u.display_name', $q)
                ->orLike('u.email', $q)
                ->orLike('u.external_user_id', $q)
                ->orLike('u.first_name', $q)
                ->orLike('u.last_name', $q)
            ->groupEnd();
        }
        $rows = $builder->orderBy('u.display_name', 'ASC')->limit(250)->get()->getResultArray();
        $tagModel = null;
        try {
            $tagModel = new TagLookupModel();
        } catch (\Throwable $e) {
            $tagModel = null;
        }
        foreach ($rows as &$row) {
            $name = trim((string) ($row['display_name'] ?? ''));
            if ($name === '') $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
            $row['name'] = $name !== '' ? $name : (string) $row['email'];
            $row['employee_code'] = (string) ($row['external_user_id'] ?? $row['id']);
            $row['grid_id'] = $row['employee_code'];
            $row['department_id'] = (int) ($row['department_id'] ?? 0);
            $row['department_name'] = $this->lookupName('erp_departments', (int) $row['department_id'], array('department_name', 'name'));
            $row['tag_uid'] = '';
            if ($tagModel) {
                try {
                    $row['tag_uid'] = $tagModel->tagForUser((int) $brandId, (int) $row['id']);
                } catch (\Throwable $e) {
                    $row['tag_uid'] = '';
                }
            }
            if ($row['tag_uid'] === '' && !empty($row['external_user_id'])) {
                $row['tag_uid'] = (string) $row['external_user_id'];
            }
        }
        return $rows;
    }

    /** Active departments for a brand (assignment pickers). */
    public function departments($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            return array();
        }
        try {
            if (!$this->db->tableExists('erp_departments')) {
                return array();
            }
            $rows = $this->db->table('erp_departments')
                ->select('id, department_name, department_code, brand_id, status')
                ->where('brand_id', $brandId)
                ->orderBy('department_name', 'ASC')
                ->limit(300)
                ->get()->getResultArray();
            $out = array();
            foreach ($rows as $row) {
                $name = trim((string) ($row['department_name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $status = strtolower((string) ($row['status'] ?? 'active'));
                if ($status !== '' && !in_array($status, array('active', '1', 'enabled'), true)) {
                    continue;
                }
                $out[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'name' => $name,
                    'code' => (string) ($row['department_code'] ?? ''),
                );
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function linkTag($brandId, $userId, $tagUid)
    {
        $employees = $this->employees((int) $brandId, '');
        $employee = null;
        foreach ($employees as $candidate) {
            if ((int) $candidate['id'] === (int) $userId) {
                $employee = $candidate;
                break;
            }
        }
        if (!$employee) {
            throw new \RuntimeException('Employee not found in this brand.');
        }
        $tagModel = new TagLookupModel();
        $clean = $tagModel->cleanTag($tagUid);
        if ($clean === '') {
            throw new \InvalidArgumentException('A valid employee tag ID is required.');
        }
        $tagModel->linkEmployeeTag((int) $brandId, (int) $userId, $clean, $employee['name'], $employee['email'] ?? '');
        $employee['tag_uid'] = $clean;
        return $employee;
    }

    /** Active AMS users in the same brand department (Team Lead's team). */
    public function teamMemberIds($brandId, $departmentId, $excludeUserId = 0)
    {
        $brandId = (int) $brandId;
        $departmentId = (int) $departmentId;
        if ($brandId <= 0 || $departmentId <= 0) {
            return array();
        }
        $builder = $this->db->table('erp_users u')
            ->select('u.id')
            ->join('erp_user_brand_access uba', 'uba.user_id = u.id AND uba.access_status = "active"', 'inner')
            ->join('erp_user_module_access uma', 'uma.user_id = u.id AND uma.brand_id = uba.brand_id AND uma.module_key = "asset_management" AND uma.access_status = "active"', 'inner')
            ->where('uba.brand_id', $brandId)
            ->where('uba.department_id', $departmentId)
            ->where('u.status', 'active');
        if ((int) $excludeUserId > 0) {
            $builder->where('u.id !=', (int) $excludeUserId);
        }
        $rows = $builder->get()->getResultArray();
        return array_values(array_filter(array_map(static function ($row) {
            return (int) ($row['id'] ?? 0);
        }, $rows)));
    }
}
