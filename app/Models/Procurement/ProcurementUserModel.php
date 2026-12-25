<?php

namespace App\Models\Procurement;

/**
 * Reads ERP users and module/brand access.
 * Does not use the old module_access_json column.
 */
class ProcurementUserModel extends ProcurementErpCoreModel
{
    protected $table = 'erp_users';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = array();

    public function findAllowedUser($mainUserId, $email, $preferredBrandId = 0)
    {
        $mainUserId = (int) $mainUserId;
        if (is_array($email)) {
            $email = reset($email);
        }
        $email = trim((string) $email);
        $preferredBrandId = (int) $preferredBrandId;
        if ($mainUserId <= 0) {
            return null;
        }
        unset($email, $preferredBrandId);
        return null;

        try {
            $builder = $this->db->table('erp_users u');
            $builder->select('u.*');
            $builder->groupStart();
            $builder->where('u.id', $mainUserId);
            $builder->orWhere('u.external_user_id', $mainUserId);
            $builder->groupEnd();
            $builder->where('u.status', 'active');
            if ($email !== '') {
                $builder->groupStart();
                $builder->where('u.email', $email);
                $builder->orWhere('u.external_email', $email);
                $builder->groupEnd();
            }
            $user = $builder->get(1)->getRowArray();
            if (empty($user)) {
                return null;
            }

            // Use single quotes in ON clause for MySQL 5 / ANSI_QUOTES safety.
            $accessBuilder = $this->db->table('erp_user_module_access uma')
                ->select('uma.brand_id, uma.branch_id, uma.access_level, uba.department_id, uba.designation_id, COALESCE(uba.is_default,0) AS is_default')
                ->join('erp_user_brand_access uba', "uba.user_id = uma.user_id AND uba.brand_id = uma.brand_id AND uba.access_status = 'active'", 'left')
                ->where('uma.user_id', (int) $user['id'])
                ->where('uma.module_key', 'procurement')
                ->where('uma.access_status', 'active');

            if ($preferredBrandId > 0) {
                $accessBuilder->where('uma.brand_id', $preferredBrandId);
            }

            $accessRows = $accessBuilder
                ->orderBy('is_default', 'DESC')
                ->orderBy('uma.id', 'ASC')
                ->get()
                ->getResultArray();

            if (empty($accessRows)) {
                return null;
            }

            $access = $accessRows[0];

            if ($preferredBrandId > 0) {
                foreach ($accessRows as $row) {
                    if ((int) (isset($row['brand_id']) ? $row['brand_id'] : 0) === $preferredBrandId) {
                        $access = $row;
                        break;
                    }
                }
            }

            $user['brand_id'] = isset($access['brand_id']) ? (int) $access['brand_id'] : 0;
            $user['branch_id'] = isset($access['branch_id']) ? (int) $access['branch_id'] : 0;
            $user['department_id'] = isset($access['department_id']) ? (int) $access['department_id'] : 0;
            $user['designation_id'] = isset($access['designation_id']) ? (int) $access['designation_id'] : 0;
            $user['access_level'] = isset($access['access_level']) ? $access['access_level'] : 'viewer';
            $user['role'] = $user['access_level'];
            $user['full_name'] = trim((string) (isset($user['display_name']) ? $user['display_name'] : ''));
            if ($user['full_name'] === '') {
                $user['full_name'] = trim((string) (isset($user['first_name']) ? $user['first_name'] : '') . ' ' . (string) (isset($user['last_name']) ? $user['last_name'] : ''));
            }
            if ($user['full_name'] === '') {
                $user['full_name'] = isset($user['email']) ? $user['email'] : 'Procurement User';
            }
            return $user;
        } catch (\Throwable $e) {
            log_message('error', 'ProcurementUserModel::findAllowedUser failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Development fallback: first active procurement user for a brand.
     */
    public function findFirstAllowedUser($preferredBrandId = 0)
    {
        $preferredBrandId = (int) $preferredBrandId;

        try {
            $accessBuilder = $this->db->table('erp_user_module_access uma')
                ->select('uma.user_id, uma.brand_id, uma.branch_id, uma.access_level, uba.department_id, uba.designation_id, COALESCE(uba.is_default,0) AS is_default')
                ->join('erp_users u', 'u.id = uma.user_id', 'inner')
                ->join('erp_user_brand_access uba', "uba.user_id = uma.user_id AND uba.brand_id = uma.brand_id AND uba.access_status = 'active'", 'left')
                ->where('uma.module_key', 'procurement')
                ->where('uma.access_status', 'active')
                ->where('u.status', 'active');

            if ($preferredBrandId > 0) {
                $accessBuilder->where('uma.brand_id', $preferredBrandId);
            }

            $access = $accessBuilder
                ->orderBy('is_default', 'DESC')
                ->orderBy('uma.id', 'ASC')
                ->get(1)
                ->getRowArray();

            if (empty($access)) {
                return null;
            }

            $user = $this->db->table('erp_users')
                ->where('id', (int) (isset($access['user_id']) ? $access['user_id'] : 0))
                ->where('status', 'active')
                ->get(1)
                ->getRowArray();

            if (empty($user)) {
                return null;
            }

            $user['brand_id'] = isset($access['brand_id']) ? (int) $access['brand_id'] : 0;
            $user['branch_id'] = isset($access['branch_id']) ? (int) $access['branch_id'] : 0;
            $user['department_id'] = isset($access['department_id']) ? (int) $access['department_id'] : 0;
            $user['designation_id'] = isset($access['designation_id']) ? (int) $access['designation_id'] : 0;
            $user['access_level'] = isset($access['access_level']) ? $access['access_level'] : 'viewer';
            $user['role'] = $user['access_level'];
            $user['full_name'] = trim((string) (isset($user['display_name']) ? $user['display_name'] : ''));
            if ($user['full_name'] === '') {
                $user['full_name'] = trim((string) (isset($user['first_name']) ? $user['first_name'] : '') . ' ' . (string) (isset($user['last_name']) ? $user['last_name'] : ''));
            }
            if ($user['full_name'] === '') {
                $user['full_name'] = isset($user['email']) ? $user['email'] : 'Procurement User';
            }

            return $user;
        } catch (\Throwable $e) {
            log_message('error', 'ProcurementUserModel::findFirstAllowedUser failed: ' . $e->getMessage());
            return null;
        }
    }
}
