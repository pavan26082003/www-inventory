<?php

namespace App\Services\finance;

use App\Services\Factor\FactorAuthorizationService;
use App\Services\Factor\FactorIdentityVerificationService;
use App\Services\Factor\FactorOwnershipService;
use Config\Finance_Database;

/**
 * When Factor assigns finance to a brand, ensure the current Factor owner
 * exists in finance_users as Owner for that BR/BH.
 * Branch id always comes from Factor (BH...), never a numeric default.
 * PHP 7.4.33 compatible.
 */
class FinanceFactorOwnerSync
{
    /**
     * @param string $brandId
     * @param string $branchId concrete BH from Factor; if empty, resolved from Factor branches API/service
     * @return array
     */
    public function ensureOwner($brandId, $branchId = '')
    {
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        if (!preg_match('/^BR[A-Z0-9]+$/', $brandId)) {
            return array('success' => false, 'message' => 'Factor brand id is required.');
        }
        if ($branchId !== '' && !preg_match('/^BH[A-Z0-9]+$/i', $branchId)) {
            $branchId = '';
        }

        $ownerDecision = (new FactorOwnershipService())->decide(0, $brandId);
        // decide() requires user id > 0 for brand regex path... call with a probe via direct owner id.
        $ownerId = 0;
        $probe = (new FactorOwnershipService())->decide(1, $brandId);
        $ownerId = (int) ($probe['current_owner_user_id'] ?? 0);
        unset($ownerDecision);
        if ($ownerId <= 0) {
            return array('success' => false, 'message' => 'Factor did not return a current brand owner.');
        }
        $confirmed = (new FactorOwnershipService())->decide($ownerId, $brandId);
        if (empty($confirmed['is_current_owner'])) {
            return array('success' => false, 'message' => 'Factor ownership API did not confirm the brand owner.');
        }

        $this->repairEveryBrandBranch();

        if ($branchId === '') {
            $branchId = $this->resolveBranch($ownerId, $brandId);
        }
        if (!preg_match('/^BH[A-Z0-9]+$/i', $branchId)) {
            return array('success' => false, 'message' => 'Factor did not return a concrete branch id for this brand.');
        }

        $identity = (new FactorIdentityVerificationService())->lookup($ownerId, '');
        $user = isset($identity['user']) && is_array($identity['user']) ? $identity['user'] : $identity;
        $email = strtolower(trim((string) ($user['email'] ?? '')));
        $name = trim((string) (($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));
        if ($name === '') {
            $name = trim((string) ($user['display_name'] ?? $user['name'] ?? 'Owner'));
        }

        return $this->upsertOwnerRow($ownerId, $brandId, $branchId, $email, $name);
    }

    /**
     * @param int $ownerId
     * @param string $brandId
     * @return string
     */
    protected function resolveBranch($ownerId, $brandId)
    {
        $listed = (new FactorAuthorizationService())->listAuthorizedBranches($ownerId, $brandId);
        $branches = isset($listed['branches']) && is_array($listed['branches']) ? $listed['branches'] : array();
        $head = '';
        $first = '';
        foreach ($branches as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = trim((string) ($row['id'] ?? ''));
            if (!preg_match('/^BH[A-Z0-9]+$/i', $id)) {
                continue;
            }
            if ($first === '') {
                $first = $id;
            }
            if (!empty($row['is_head_office'])) {
                $head = $id;
                break;
            }
        }
        return $head !== '' ? $head : $first;
    }

    /**
     * Fix every finance_users row whose branch_id is not a Factor BH code.
     *
     * @return void
     */
    protected function repairEveryBrandBranch()
    {
        try {
            $db = Finance_Database::ci();
            if (!$db->tableExists('finance_users') || !$db->fieldExists('brand_id', 'finance_users')) {
                return;
            }
            $rows = $db->table('finance_users')->select('brand_id')->where('brand_id !=', '')->get()->getResultArray();
            $seen = array();
            foreach ($rows as $row) {
                $brand = strtoupper(trim((string) ($row['brand_id'] ?? '')));
                if (!preg_match('/^BR[A-Z0-9]+$/', $brand) || isset($seen[$brand])) {
                    continue;
                }
                $seen[$brand] = true;
                $probe = (new FactorOwnershipService())->decide(1, $brand);
                $ownerId = (int) ($probe['current_owner_user_id'] ?? 0);
                if ($ownerId <= 0) {
                    continue;
                }
                $this->repairNonFactorBranches($brand, $ownerId);
            }
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('error', 'Finance branch repair scan failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * Replace numeric finance_users.branch_id values with the Factor BH code for that brand.
     *
     * @param string $brandId
     * @param int $ownerId
     * @return void
     */
    protected function repairNonFactorBranches($brandId, $ownerId)
    {
        $branchId = $this->resolveBranch($ownerId, $brandId);
        if (!preg_match('/^BH[A-Z0-9]+$/i', $branchId)) {
            return;
        }
        try {
            $db = Finance_Database::ci();
            if (!$db->tableExists('finance_users') || !$db->fieldExists('branch_id', 'finance_users') || !$db->fieldExists('brand_id', 'finance_users')) {
                return;
            }
            $rows = $db->table('finance_users')->select('id, branch_id')->where('brand_id', $brandId)->get()->getResultArray();
            foreach ($rows as $row) {
                $stored = trim((string) ($row['branch_id'] ?? ''));
                if (preg_match('/^BH[A-Z0-9]+$/i', $stored)) {
                    continue;
                }
                $update = array('branch_id' => $branchId);
                if ($db->fieldExists('factor_branch_id', 'finance_users')) {
                    $update['factor_branch_id'] = $branchId;
                }
                $db->table('finance_users')->where('id', (int) $row['id'])->update($update);
            }
        } catch (\Throwable $e) {
            if (function_exists('log_message')) {
                log_message('error', 'Finance branch repair failed: ' . $e->getMessage());
            }
        }
    }

    /**
     * @param int $ownerId
     * @param string $brandId
     * @param string $branchId
     * @param string $email
     * @param string $name
     * @return array
     */
    protected function upsertOwnerRow($ownerId, $brandId, $branchId, $email, $name)
    {
        $db = Finance_Database::ci();
        if (!$db->tableExists('finance_users')) {
            return array('success' => false, 'message' => 'finance_users is missing.');
        }
        $fields = array();
        foreach ($db->getFieldNames('finance_users') as $field) {
            $fields[strtolower((string) $field)] = true;
        }

        $builder = $db->table('finance_users');
        if (!empty($fields['user_id'])) {
            $builder->where('user_id', $ownerId);
        } elseif (!empty($fields['external_user_id'])) {
            $builder->where('external_user_id', $ownerId);
        }
        if (!empty($fields['brand_id'])) {
            $builder->where('brand_id', $brandId);
        }
        $existing = $builder->get(1)->getRowArray();
        $existing = is_array($existing) ? $existing : array();

        $row = array();
        if (!empty($fields['user_id'])) {
            $row['user_id'] = $ownerId;
        }
        if (!empty($fields['external_user_id'])) {
            $row['external_user_id'] = $ownerId;
        }
        if (!empty($fields['brand_id'])) {
            $row['brand_id'] = $brandId;
        }
        if (!empty($fields['branch_id'])) {
            $row['branch_id'] = $branchId;
        }
        if (!empty($fields['factor_brand_id'])) {
            $row['factor_brand_id'] = $brandId;
        }
        if (!empty($fields['factor_branch_id'])) {
            $row['factor_branch_id'] = $branchId;
        }
        if (!empty($fields['user_name']) && $email !== '') {
            $row['user_name'] = (string) strtok($email, '@');
        }
        if (!empty($fields['display_name'])) {
            $row['display_name'] = $name;
        }
        if (!empty($fields['external_email'])) {
            $row['external_email'] = $email;
        }
        if (!empty($fields['work_email'])) {
            $row['work_email'] = $email;
        }
        if (!empty($fields['user_type'])) {
            $row['user_type'] = 'owner';
        }
        if (!empty($fields['role'])) {
            $row['role'] = 'owner';
        }
        if (!empty($fields['role_title'])) {
            $row['role_title'] = 'Owner';
        }
        if (!empty($fields['can_login'])) {
            $row['can_login'] = 1;
        }
        if (!empty($fields['status'])) {
            $row['status'] = 'active';
        }
        if (!empty($fields['module_access_status'])) {
            $row['module_access_status'] = 'active';
        }
        if (!empty($fields['updated_at'])) {
            $row['updated_at'] = date('Y-m-d H:i:s');
        }

        if (!empty($existing['id'])) {
            // Do not revive a deliberately disabled owner login.
            if (isset($existing['can_login']) && (int) $existing['can_login'] === 0 && strtolower((string) ($existing['status'] ?? '')) === 'inactive') {
                return array(
                    'success' => true,
                    'updated' => false,
                    'finance_user_id' => (int) $existing['id'],
                    'factor_user_id' => $ownerId,
                    'brand_id' => $brandId,
                    'branch_id' => $branchId,
                    'message' => 'Owner row exists and login stays disabled.',
                );
            }
            $db->table('finance_users')->where('id', (int) $existing['id'])->update($row);
            return array(
                'success' => true,
                'updated' => true,
                'finance_user_id' => (int) $existing['id'],
                'factor_user_id' => $ownerId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'message' => 'Finance owner updated from Factor.',
            );
        }

        if (!empty($fields['created_at'])) {
            $row['created_at'] = date('Y-m-d H:i:s');
        }
        $db->table('finance_users')->insert($row);
        return array(
            'success' => true,
            'created' => true,
            'finance_user_id' => (int) $db->insertID(),
            'factor_user_id' => $ownerId,
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'message' => 'Finance owner created from Factor.',
        );
    }
}
