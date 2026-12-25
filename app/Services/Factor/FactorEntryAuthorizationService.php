<?php

namespace App\Services\Factor;

/**
 * One module-entry decision for an already identified actor.
 * The grant record is an active user_module_access row. The Factor access table
 * is not read. Identity, branch, and the brand subscription still apply.
 * Called from the Factor HTTP API and from in-process module entry. PHP 7.4 compatible.
 */
class FactorEntryAuthorizationService
{
    /**
     * @return array<string,mixed>
     */
    public function decide($userId, $email, $brandId, $branchId, $moduleKey)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = trim((string) $branchId);
        $moduleKey = strtolower(trim((string) $moduleKey));
        $askedAll = $this->isAll($branchId);
        if ($askedAll) {
            $branchId = '';
        }
        if ($userId <= 0 || $moduleKey === '') {
            return $this->denied($userId, $brandId, '', $moduleKey, 'AUTHENTICATION_REQUIRED', 'Authenticated Factor identity and module are required.');
        }

        $grant = (new FactorModuleAccessService())->check($userId, $brandId, $branchId, $moduleKey);
        $grantBrand = (string) ($grant['brand_id'] ?? $brandId);
        $grantBranch = (string) ($grant['branch_id'] ?? $branchId);
        $access = isset($grant['access']) && is_array($grant['access']) ? $grant['access'] : array();
        if (empty($grant['allowed'])) {
            return $this->denied(
                (int) ($grant['user_id'] ?? $userId),
                $grantBrand,
                $grantBranch,
                (string) ($grant['module_key'] ?? $moduleKey),
                (string) ($grant['denial_reason'] ?? 'access_denied_module_grant_missing'),
                (string) ($grant['message'] ?? 'No module grant exists for this user, brand, and module.')
            );
        }

        $decision = array(
            'allowed' => true,
            'denial_reason' => '',
            'message' => (string) ($grant['message'] ?? 'Module access granted.'),
            'user_id' => (int) ($grant['user_id'] ?? $userId),
            'brand_id' => $grantBrand,
            'branch_id' => $grantBranch,
            'module_key' => (string) ($grant['module_key'] ?? $moduleKey),
            'brand_name' => $this->brandName($grantBrand),
            'access_level' => strtolower((string) ($access['access_level'] ?? 'viewer')),
            'access' => $access,
        );
        return $this->allowed($decision, $askedAll, $userId);
    }

    /**
     * @param array<string,mixed> $decision
     * @return array<string,mixed>
     */
    private function allowed(array $decision, $askedAll, $userId)
    {
        $brandId = strtoupper(trim((string) ($decision['brand_id'] ?? '')));
        $operative = trim((string) ($decision['branch_id'] ?? ''));
        $grant = isset($decision['access']) && is_array($decision['access']) ? $decision['access'] : array();
        $grantBranch = trim((string) ($grant['branch_id'] ?? ''));
        $grantIsAll = $this->isAll($grantBranch);
        $moduleKey = (string) ($decision['module_key'] ?? '');
        if ($askedAll && !$grantIsAll) {
            foreach ((new FactorModuleAccessService())->listGrants((int) $userId, $brandId) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (strtolower((string) ($row['access_status'] ?? '')) !== 'active') {
                    continue;
                }
                if (strtolower((string) ($row['module_key'] ?? '')) !== strtolower($moduleKey)) {
                    continue;
                }
                if (!$this->isAll($row['branch_id'] ?? '')) {
                    continue;
                }
                $grant = $row;
                $grantIsAll = true;
                break;
            }
        }
        if ($askedAll && !$grantIsAll) {
            return $this->denied(
                (int) ($decision['user_id'] ?? $userId),
                $brandId,
                $operative,
                $moduleKey,
                'access_denied_module_branch_mismatch',
                'Module grant does not cover all branches.'
            );
        }
        $scopeAll = $grantIsAll;
        $owner = $brandId !== '' && (new FactorOwnershipService())->isCurrentOwner((int) $userId, $brandId);
        return array(
            'allowed' => true,
            'denial_reason' => '',
            'message' => (string) ($decision['message'] ?? 'Module access granted.'),
            'user_id' => (int) ($decision['user_id'] ?? $userId),
            'brand_id' => $brandId,
            'branch_id' => $scopeAll ? '' : $operative,
            'auth_branch_id' => $operative,
            'branch_scope' => $scopeAll ? 'all' : 'branch',
            'module_key' => (string) ($decision['module_key'] ?? ''),
            'brand_name' => (string) ($decision['brand_name'] ?? ''),
            'access_level' => strtolower((string) ($decision['access_level'] ?? ($grant['access_level'] ?? 'viewer'))),
            'is_current_owner' => $owner,
            'access' => $grant,
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function denied($userId, $brandId, $branchId, $moduleKey, $reason, $message)
    {
        return array(
            'allowed' => false,
            'denial_reason' => (string) $reason,
            'message' => (string) $message,
            'user_id' => (int) $userId,
            'brand_id' => strtoupper(trim((string) $brandId)),
            'branch_id' => trim((string) $branchId),
            'auth_branch_id' => trim((string) $branchId),
            'branch_scope' => 'branch',
            'module_key' => (string) $moduleKey,
            'access_level' => '',
            'is_current_owner' => false,
            'access' => array(),
        );
    }

    private function isAll($value)
    {
        $value = strtolower(trim((string) $value));
        return in_array($value, array('all', 'all branches', 'all_branches', 'company', 'company-wide', 'company_wide'), true);
    }

    /**
     * @param string $brandId
     * @return string
     */
    private function brandName($brandId)
    {
        $brandId = strtoupper(trim((string) $brandId));
        if ($brandId === '') {
            return '';
        }
        $db = FactorConnection::mysqli();
        $stmt = $db->prepare('SELECT name FROM brands WHERE brand_id = ? LIMIT 1');
        if (!$stmt) {
            return $brandId;
        }
        $stmt->bind_param('s', $brandId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        $name = trim((string) ($row['name'] ?? ''));
        return $name !== '' ? $name : $brandId;
    }
}
