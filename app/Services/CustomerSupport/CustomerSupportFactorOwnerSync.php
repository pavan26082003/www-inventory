<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\AuthorizationModel;
use App\Models\CustomerSupport\PeopleBranchAccessModel;
use App\Models\CustomerSupport\SupportWorkspaceModel;
use App\Services\Factor\FactorAuthorizationService;
use App\Services\Factor\FactorConnection;
use App\Services\Factor\FactorIdentityVerificationService;
use App\Services\Factor\FactorOwnershipService;
use Config\CustomerSupport_Database;

/**
 * When Factor brand ownership is set, ensure a canonical Customer Support
 * workspace, verified company map, Owner role permissions, and Owner person
 * assignment for that BR… / BH… pair.
 *
 * Brand, branch, and owner ids always come from Factor at runtime — never hardcoded.
 * PHP 7.4.33 compatible.
 */
class CustomerSupportFactorOwnerSync
{
    /**
     * Provision (or refresh) CS workspace + Owner RBAC for a Factor brand owner.
     *
     * @param int $userId Factor user id that should become local Owner (0 = current brand owner)
     * @param string $brandId Factor brand code BR…
     * @param string $branchId Factor branch code BH… (empty = resolve from Factor)
     * @return array
     */
    public function ensureOwner($userId, $brandId, $branchId = '')
    {
        $brandId = strtoupper(trim((string) $brandId));
        $branchId = strtoupper(trim((string) $branchId));
        $userId = (int) $userId;

        if ($brandId === '' || !preg_match('/^BR[A-Z0-9]+$/', $brandId)) {
            return array('applied' => false, 'message' => 'Factor brand id (BR…) is required.');
        }
        if ($branchId !== '' && !preg_match('/^BH[A-Z0-9]+$/', $branchId)) {
            $branchId = '';
        }

        $ownership = (new FactorOwnershipService())->decide($userId > 0 ? $userId : 1, $brandId);
        $currentOwnerId = (int) ($ownership['current_owner_user_id'] ?? 0);
        if ($currentOwnerId <= 0) {
            return array('applied' => false, 'message' => 'Factor did not return a current brand owner.');
        }
        if ($userId <= 0) {
            $userId = $currentOwnerId;
        }
        $confirmed = (new FactorOwnershipService())->decide($userId, $brandId);
        if (empty($confirmed['is_current_owner'])) {
            return array(
                'applied' => false,
                'message' => 'Factor ownership was not confirmed for this user and brand.',
                'current_owner_user_id' => $currentOwnerId,
            );
        }

        if ($branchId === '') {
            $branchId = $this->resolveBranch($userId, $brandId);
        }
        if ($branchId === '' || !preg_match('/^BH[A-Z0-9]+$/', $branchId)) {
            return array('applied' => false, 'message' => 'Factor did not return a concrete branch id (BH…) for this brand.');
        }

        $brandName = trim((string) ($confirmed['brand_name'] ?? ''));
        if ($brandName === '') {
            $brandName = $brandId;
        }

        try {
            CustomerSupport_Database::ci();
        } catch (\Throwable $e) {
            return array('applied' => false, 'message' => 'Customer Support database is unavailable: ' . $e->getMessage());
        }

        $workspaceModel = new SupportWorkspaceModel();
        $workspace = $this->ensureCanonicalWorkspace($workspaceModel, $brandId, $brandName, $userId);
        if (empty($workspace['id'])) {
            return array('applied' => false, 'message' => 'Customer Support workspace could not be created.');
        }
        $workspaceId = (int) $workspace['id'];

        $workspaceModel->recordCompanyMapAttempt(
            $workspaceId,
            null,
            null,
            'verified',
            'Auto-provisioned from Factor brand ownership.',
            $brandId,
            $branchId
        );

        // AuthorizationModel resolveWorkspaceId reads BrandContext; activate the desk first.
        $workspaceForContext = $workspaceModel->getWorkspaceById($workspaceId);
        if (!is_array($workspaceForContext)) {
            return array('applied' => false, 'message' => 'Customer Support workspace could not be reloaded.');
        }
        $map = $workspaceModel->getCompanyMap($workspaceId);
        if (is_array($map)) {
            $workspaceForContext['company_map'] = $map;
        }
        BrandContext::current()->activate($workspaceForContext);

        $auth = new AuthorizationModel();
        $ownerRole = $this->ensureWorkspaceOwnerRole($auth, $workspaceId);
        if (empty($ownerRole['id'])) {
            return array('applied' => false, 'message' => 'Owner role could not be installed for this workspace.');
        }
        $auth->ensureOwnerRolePermissions((int) $ownerRole['id']);

        $identity = $this->identityForUser($userId);
        $person = $auth->createBootstrapPerson($workspaceId, $identity, (string) $userId);
        if (empty($person['id'])) {
            return array('applied' => false, 'message' => 'Customer Support Owner person could not be saved.');
        }
        $person = $auth->setPersonDirectoryAccess((int) $person['id'], 1, 'active');
        if (!$person || empty($person['id'])) {
            return array('applied' => false, 'message' => 'Customer Support Owner directory access could not be saved.');
        }

        $auth->changePrimaryRoleInScope(
            (int) $person['id'],
            (int) $ownerRole['id'],
            $workspaceId,
            (string) $userId,
            $branchId
        );

        $branchGrant = (new PeopleBranchAccessModel())->grantAccess(
            $workspaceId,
            (int) $person['id'],
            $branchId,
            true,
            $branchId
        );
        if ($branchGrant === false) {
            return array(
                'applied' => false,
                'message' => 'Customer Support branch access could not be saved for the Factor branch.',
                'workspace_id' => $workspaceId,
                'person_id' => (int) $person['id'],
            );
        }

        return array(
            'applied' => true,
            'module' => 'customer_support',
            'role_key' => 'owner',
            'workspace_id' => $workspaceId,
            'person_id' => (int) $person['id'],
            'role_id' => (int) $ownerRole['id'],
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'factor_user_id' => $userId,
            'message' => 'Customer Support workspace and Owner role are ready.',
        );
    }

    /**
     * After ownership transfer: promote the new owner and demote the previous
     * owner's automatic CS Owner role when a workspace already exists.
     *
     * @param string $brandId
     * @param int $fromUserId
     * @param int $toUserId
     * @param string $branchId
     * @return array
     */
    public function onOwnershipTransfer($brandId, $fromUserId, $toUserId, $branchId = '')
    {
        $brandId = strtoupper(trim((string) $brandId));
        $fromUserId = (int) $fromUserId;
        $toUserId = (int) $toUserId;
        $results = array();

        if ($toUserId > 0) {
            $results['ensure'] = $this->ensureOwner($toUserId, $brandId, $branchId);
        }

        if ($fromUserId > 0 && $fromUserId !== $toUserId) {
            $results['demote'] = $this->demoteOwner($fromUserId, $brandId);
        }

        return array(
            'brand_id' => $brandId,
            'from_user_id' => $fromUserId,
            'to_user_id' => $toUserId,
            'results' => $results,
        );
    }

    /**
     * Remove automatic Owner role for a Factor user on this brand's CS desk.
     *
     * @param int $userId
     * @param string $brandId
     * @return array
     */
    public function demoteOwner($userId, $brandId)
    {
        $userId = (int) $userId;
        $brandId = strtoupper(trim((string) $brandId));
        if ($userId <= 0 || !preg_match('/^BR[A-Z0-9]+$/', $brandId)) {
            return array('demoted' => false, 'message' => 'Factor user and brand are required.');
        }

        try {
            CustomerSupport_Database::ci();
        } catch (\Throwable $e) {
            return array('demoted' => false, 'message' => 'Customer Support database is unavailable.');
        }

        $workspace = (new SupportWorkspaceModel())->getActiveCanonicalByFactorBrandCode($brandId);
        if (empty($workspace['id'])) {
            return array('demoted' => false, 'message' => 'No canonical Customer Support workspace for this brand.');
        }

        $workspaceId = (int) $workspace['id'];
        $workspaceForContext = $workspace;
        $map = (new SupportWorkspaceModel())->getCompanyMap($workspaceId);
        if (is_array($map)) {
            $workspaceForContext['company_map'] = $map;
        }
        BrandContext::current()->activate($workspaceForContext);

        $auth = new AuthorizationModel();
        $person = $auth->resolvePerson($workspaceId, (string) $userId, '', '');
        if (empty($person['id'])) {
            return array('demoted' => false, 'message' => 'No local person for previous owner.');
        }

        $removed = $auth->deactivateRoleKeyForPerson((int) $person['id'], $workspaceId, 'owner', (string) $userId);
        if ($removed) {
            $auth->recordAccessAudit($workspaceId, 'owner.reconcile_removed', 'person', (int) $person['id'], array(
                'factor_user_id' => (string) $userId,
                'factor_brand_code' => $brandId,
                'reason' => 'not_current_factor_brand_owner',
            ));
        }

        return array(
            'demoted' => (bool) $removed,
            'module' => 'customer_support',
            'workspace_id' => $workspaceId,
            'person_id' => (int) $person['id'],
        );
    }

    /**
     * Prefer authorized Factor branches; fall back to active brand branches.
     *
     * @param int $userId
     * @param string $brandId
     * @return string
     */
    protected function resolveBranch($userId, $brandId)
    {
        $head = '';
        $first = '';

        try {
            $listed = (new FactorAuthorizationService())->listAuthorizedBranches($userId, $brandId);
            $branches = isset($listed['branches']) && is_array($listed['branches']) ? $listed['branches'] : array();
            foreach ($branches as $row) {
                $picked = $this->pickBranchCode($row, $head, $first);
                $head = $picked['head'];
                $first = $picked['first'];
                if ($head !== '') {
                    return $head;
                }
            }
        } catch (\Throwable $e) {
            // Fall through to brand-wide Factor branches.
        }

        if ($first !== '') {
            return $first;
        }

        try {
            $db = FactorConnection::mysqli();
            $stmt = $db->prepare(
                "SELECT id, branch_code, is_head_office FROM branches
                 WHERE brand_id = ? AND status = 'active'
                 ORDER BY is_head_office DESC, id ASC"
            );
            if ($stmt) {
                $stmt->bind_param('s', $brandId);
                $stmt->execute();
                $result = $stmt->get_result();
                while ($result && ($row = $result->fetch_assoc())) {
                    $picked = $this->pickBranchCode($row, $head, $first);
                    $head = $picked['head'];
                    $first = $picked['first'];
                    if ($head !== '') {
                        $stmt->close();
                        return $head;
                    }
                }
                $stmt->close();
            }
        } catch (\Throwable $e) {
            return '';
        }

        return $first;
    }

    /**
     * @param array $row
     * @param string $head
     * @param string $first
     * @return array{head:string,first:string}
     */
    protected function pickBranchCode(array $row, $head, $first)
    {
        $candidates = array(
            isset($row['id']) ? $row['id'] : '',
            isset($row['branch_id']) ? $row['branch_id'] : '',
            isset($row['branch_code']) ? $row['branch_code'] : '',
        );
        $id = '';
        foreach ($candidates as $candidate) {
            $candidate = strtoupper(trim((string) $candidate));
            if (preg_match('/^BH[A-Z0-9]+$/', $candidate)) {
                $id = $candidate;
                break;
            }
        }
        if ($id === '') {
            return array('head' => $head, 'first' => $first);
        }
        if ($first === '') {
            $first = $id;
        }
        if (!empty($row['is_head_office']) || !empty($row['is_primary']) || !empty($row['head_office'])) {
            $head = $id;
        }
        return array('head' => $head, 'first' => $first);
    }

    /**
     * @param SupportWorkspaceModel $workspaceModel
     * @param string $brandId
     * @param string $brandName
     * @param int $actorUserId
     * @return array|null
     */
    protected function ensureCanonicalWorkspace(SupportWorkspaceModel $workspaceModel, $brandId, $brandName, $actorUserId)
    {
        $existing = $workspaceModel->getActiveCanonicalByFactorBrandCode($brandId);
        if ($existing && !empty($existing['id'])) {
            $update = array(
                'organization_mode' => 'canonical',
                'status' => 'Active',
                'updated_by_id' => (string) $actorUserId,
                'updated_at' => date('Y-m-d H:i:s'),
            );
            if (empty($existing['workspace_name']) || trim((string) $existing['workspace_name']) === '') {
                $update['workspace_name'] = $brandName . ' Support';
            }
            $workspaceModel->builder()->where('id', (int) $existing['id'])->update($update);
            return $workspaceModel->getWorkspaceById((int) $existing['id']);
        }

        $now = date('Y-m-d H:i:s');
        $key = $this->uniqueWorkspaceKey($workspaceModel, $brandId);
        $payload = array(
            'workspace_key' => $key,
            'workspace_name' => $brandName . ' Support',
            'brand_id' => $brandId,
            'organization_mode' => 'canonical',
            'is_default' => 0,
            'status' => 'Active',
            'created_by_id' => (string) $actorUserId,
            'updated_by_id' => (string) $actorUserId,
            'created_at' => $now,
            'updated_at' => $now,
            'deleted_at' => null,
        );
        if (!$workspaceModel->builder()->insert($payload)) {
            return null;
        }
        $id = (int) $workspaceModel->db->insertID();
        return $id > 0 ? $workspaceModel->getWorkspaceById($id) : null;
    }

    /**
     * @param SupportWorkspaceModel $workspaceModel
     * @param string $brandId
     * @return string
     */
    protected function uniqueWorkspaceKey(SupportWorkspaceModel $workspaceModel, $brandId)
    {
        $base = 'cs_' . strtolower($brandId);
        $candidate = $base;
        $n = 0;
        while ($n < 50) {
            $row = $workspaceModel->builder()
                ->select('id')
                ->where('workspace_key', $candidate)
                ->get()
                ->getRowArray();
            if (!$row) {
                return $candidate;
            }
            $n++;
            $candidate = $base . '_' . $n;
        }
        return $base . '_' . substr(sha1(uniqid((string) mt_rand(), true)), 0, 8);
    }

    /**
     * Clone the system Owner role into the workspace when missing.
     *
     * @param AuthorizationModel $auth
     * @param int $workspaceId
     * @return array|null
     */
    protected function ensureWorkspaceOwnerRole(AuthorizationModel $auth, $workspaceId)
    {
        $workspaceId = (int) $workspaceId;
        $existing = $auth->getRoleByKey('owner', $workspaceId);
        if ($existing && !empty($existing['id'])) {
            $roleWs = isset($existing['workspace_id']) && $existing['workspace_id'] !== null && $existing['workspace_id'] !== ''
                ? (int) $existing['workspace_id']
                : 0;
            if ($roleWs === $workspaceId) {
                return $existing;
            }
            return $auth->ensureBrandScopedMatrixRole((int) $existing['id'], $workspaceId);
        }

        $global = $auth->getRoleByKey('owner', null);
        if (!$global || empty($global['id'])) {
            return null;
        }

        return $auth->ensureBrandScopedMatrixRole((int) $global['id'], $workspaceId);
    }

    /**
     * @param int $userId
     * @return array
     */
    protected function identityForUser($userId)
    {
        $userId = (int) $userId;
        $identity = (new FactorIdentityVerificationService())->lookup($userId, '');
        $user = isset($identity['user']) && is_array($identity['user']) ? $identity['user'] : $identity;
        $email = strtolower(trim((string) ($user['email'] ?? '')));
        $name = trim((string) (($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')));
        if ($name === '') {
            $name = trim((string) ($user['display_name'] ?? $user['name'] ?? ''));
        }
        if ($name === '') {
            $name = $email !== '' ? $email : ('Factor User ' . $userId);
        }

        return array(
            'factor_user_id' => (string) $userId,
            'erp_user_id' => '',
            'email' => $email,
            'display_name' => $name,
        );
    }
}
