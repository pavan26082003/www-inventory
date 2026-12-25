<?php

namespace App\Services\CustomerSupport;

/**
 * Server-side Customer Support application-entry decision.
 *
 * Authorization formula:
 *   Verified Factor identity
 *   + brand/branch membership
 *   + active Factor customer_support module grant
 *   + verified CS workspace map (or historical default desk)
 *   + local role/scope for operations
 *
 * ERP does not authorize human module entry.
 * PHP 7.4.33 compatible. Does not connect to erp_db or factor_db*.
 */
class ApplicationEntryService
{
    const CODE_ALLOWED_OWNER = 'ALLOWED_OWNER';
    const CODE_ALLOWED_FACTOR = 'ALLOWED_FACTOR_GRANT';
    const CODE_ALLOWED_ERP = 'ALLOWED_ERP'; // legacy code retained for diagnostics only
    const CODE_ALLOWED_HISTORICAL = 'ALLOWED_HISTORICAL';
    const CODE_AUTH_REQUIRED = 'AUTH_REQUIRED';
    const CODE_IDENTITY_UNVERIFIED = 'IDENTITY_UNVERIFIED';
    const CODE_SUBSCRIPTION_INACTIVE = 'SUBSCRIPTION_INACTIVE';
    const CODE_FACTOR_MODULE_MISSING = 'FACTOR_MODULE_MISSING';
    const CODE_ERP_MODULE_MISSING = 'ERP_MODULE_MISSING'; // legacy alias
    const CODE_ERP_ACCESS_REVOKED = 'ERP_ACCESS_REVOKED'; // legacy alias
    const CODE_OWNERSHIP_NOT_VERIFIED = 'OWNERSHIP_NOT_VERIFIED';
    const CODE_COMPANY_MISMATCH = 'COMPANY_MEMBERSHIP_MISMATCH';
    const CODE_LOCAL_ROLE_PENDING = 'LOCAL_ROLE_PENDING';
    const CODE_WORKSPACE_RECONCILIATION = 'WORKSPACE_RECONCILIATION_REQUIRED';
    const CODE_PROVIDER_UNAVAILABLE = 'EXTERNAL_AUTHORIZATION_UNAVAILABLE';
    const CODE_ERP_MODULE_UNSUPPORTED = 'ERP_CUSTOMER_SUPPORT_UNSUPPORTED';

    /**
     * @param array $workspace
     * @param mixed $factorUserId
     * @param array $identity
     * @return array
     */
    public function decideForWorkspace(array $workspace, $factorUserId, array $identity = array())
    {
        $factorUserId = trim((string) $factorUserId);
        if ($factorUserId === '' || !ctype_digit($factorUserId) || (int) $factorUserId <= 0) {
            return $this->result(false, self::CODE_AUTH_REQUIRED, 'Authentication is required for Customer Support.', array(
                'pending_setup' => false,
                'ensure_owner' => false
            ));
        }

        $map = isset($workspace['company_map']) && is_array($workspace['company_map'])
            ? $workspace['company_map']
            : null;
        $ownership = is_array($map) && isset($map['ownership_status'])
            ? (string) $map['ownership_status']
            : '';
        $workspaceModel = new \App\Models\CustomerSupport\SupportWorkspaceModel();
        $factorBrandCode = $workspaceModel->factorBrandCodeFromMap($map);
        $factorBrandId = is_array($map) && isset($map['factor_brand_id'])
            ? (int) $map['factor_brand_id']
            : 0;
        $erpBrandId = is_array($map) && isset($map['erp_brand_id'])
            ? (int) $map['erp_brand_id']
            : 0;
        $workspaceId = isset($workspace['id'])
            ? (int) $workspace['id']
            : 0;
        $orgMode = isset($workspace['organization_mode']) ? (string) $workspace['organization_mode'] : '';
        if ($factorBrandCode === '' && !empty($workspace['brand_id']) && OrganizationId::isFactorBrandCode($workspace['brand_id'])) {
            $factorBrandCode = OrganizationId::normalizeBrand($workspace['brand_id']);
        }
        $verifiedMap = $workspaceModel->isFactorMapVerified($map)
            || ($ownership === 'verified' && $factorBrandCode !== '');
        $legacyIsolated = ($orgMode === 'legacy_unresolved' || $ownership === 'legacy_unresolved');
        $fixtureIsolated = ($orgMode === 'fixture');

        // Fixture / legacy desks are never authorized through is_default or local roles alone.
        if ($fixtureIsolated) {
            return $this->result(false, self::CODE_WORKSPACE_RECONCILIATION, 'Fixture Customer Support workspaces are not authorized for application entry.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'ownership_status' => 'fixture',
                'workspace_id' => $workspaceId,
                'legacy_isolated' => true,
                'path' => 'fixture_denied'
            ));
        }

        // Maps marked verified without a Factor BR… code stay pending — never use is_default to bypass.
        if ($ownership === 'verified' && $factorBrandCode === '' && $factorBrandId > 0 && !$legacyIsolated) {
            return $this->result(false, self::CODE_WORKSPACE_RECONCILIATION, 'This Customer Support workspace requires a verified Factor brand code (BR…) before entry.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'ownership_status' => 'pending_reconciliation',
                'factor_brand_id' => $factorBrandId
            ));
        }

        if ($verifiedMap && $factorBrandCode !== '' && !$legacyIsolated) {
            return $this->decideVerifiedCompany(
                (int) $factorUserId,
                $factorBrandCode,
                $factorBrandId,
                $erpBrandId,
                $map,
                $identity
            );
        }

        return $this->decideHistoricalDesk(
            (int) $factorUserId,
            $workspaceId,
            false,
            $ownership,
            $identity,
            $legacyIsolated
        );
    }

    /**
     * Verified Factor company map: Owner path or Factor module-grant path.
     *
     * @param int $factorUserId
     * @param string $factorBrandCode
     * @param int $factorBrandId
     * @param int $erpBrandId
     * @param array $map
     * @param array $identity
     * @return array
     */
    protected function decideVerifiedCompany($factorUserId, $factorBrandCode, $factorBrandId, $erpBrandId, array $map, array $identity)
    {
        $factorBrandCode = strtoupper(trim((string) $factorBrandCode));
        $client = new FactorModuleAuthHttpClient();

        $identityCheck = $client->lookupIdentity((int) $factorUserId, '');
        if (empty($identityCheck['ok'])) {
            return $this->result(false, self::CODE_PROVIDER_UNAVAILABLE, 'Factor identity verification could not be completed.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'factor_brand_code' => $factorBrandCode,
                'failed_stage' => 'factor_identity_http'
            ));
        }
        if (empty($identityCheck['exists']) || empty($identityCheck['verified'])) {
            return $this->result(false, self::CODE_IDENTITY_UNVERIFIED, 'Factor registration verification is incomplete for this account.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'factor_brand_code' => $factorBrandCode,
                'identity_status' => isset($identityCheck['identity_status']) ? (string) $identityCheck['identity_status'] : ''
            ));
        }

        $owner = $this->verifyFactorBrandOwner((int) $factorUserId, $factorBrandCode, $factorBrandId);
        if (!empty($owner['inconclusive'])) {
            return $this->result(false, self::CODE_PROVIDER_UNAVAILABLE, $owner['message'], array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'factor_brand_code' => $factorBrandCode,
                'factor_brand_id' => $factorBrandId
            ));
        }

        $authorizedBranch = '';
        if (!empty($identity['factor_branch_id'])) {
            $authorizedBranch = OrganizationId::normalizeBranch($identity['factor_branch_id']);
        }
        if (($authorizedBranch === '' || $authorizedBranch === 'all')
            && !empty($map['primary_branch_id'])
            && OrganizationId::isFactorBranchCode($map['primary_branch_id'])
        ) {
            $authorizedBranch = OrganizationId::normalizeBranch($map['primary_branch_id']);
        }
        if ($authorizedBranch === 'all') {
            $authorizedBranch = '';
        }

        if (!empty($owner['is_owner'])) {
            $grant = (new CustomerSupportEntryContextResolver())->moduleGrant((int) $factorUserId, $factorBrandCode, $authorizedBranch);
            // A verified Factor Owner is NOT automatically entitled to Customer Support.
            // The grant is read from Factor access.module_access for the selected branch.
            if (empty($grant['available'])) {
                return $this->result(false, self::CODE_PROVIDER_UNAVAILABLE, 'Factor module access could not be verified for Customer Support.', array(
                    'pending_setup' => false,
                    'ensure_owner' => false,
                    'factor_brand_code' => $factorBrandCode,
                    'failed_stage' => 'factor_module_access'
                ));
            }
            if (empty($grant['allowed'])) {
                return $this->result(false, self::CODE_FACTOR_MODULE_MISSING, 'Brand ownership alone does not grant Customer Support. An active Factor customer_support module grant is required for the authorized branch.', array(
                    'pending_setup' => false,
                    'ensure_owner' => false,
                    'factor_brand_code' => $factorBrandCode,
                    'factor_branch_id' => $authorizedBranch,
                    'path' => 'factor_owner'
                ));
            }

            return $this->result(true, self::CODE_ALLOWED_OWNER, 'Verified Brand Owner entry with active Customer Support module authorization.', array(
                'pending_setup' => false,
                'ensure_owner' => true,
                'path' => 'factor_owner',
                'factor_brand_code' => $factorBrandCode,
                'factor_brand_id' => $factorBrandId,
                'factor_branch_id' => $authorizedBranch,
                'erp_brand_id' => $erpBrandId
            ));
        }

        $membership = $client->checkMembership((int) $factorUserId, $factorBrandCode, $authorizedBranch);
        if (empty($membership['ok'])) {
            return $this->result(false, self::CODE_PROVIDER_UNAVAILABLE, 'Factor membership could not be verified for Customer Support.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'factor_brand_code' => $factorBrandCode
            ));
        }
        if (empty($membership['belongs'])) {
            return $this->result(false, self::CODE_COMPANY_MISMATCH, 'Authenticated user is not a Factor member of this brand.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'factor_brand_code' => $factorBrandCode
            ));
        }

        $grant = (new CustomerSupportEntryContextResolver())->moduleGrant((int) $factorUserId, $factorBrandCode, $authorizedBranch);
        if (empty($grant['available'])) {
            return $this->result(false, self::CODE_PROVIDER_UNAVAILABLE, 'Factor module access could not be verified for Customer Support.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'factor_brand_code' => $factorBrandCode
            ));
        }
        if (empty($grant['allowed'])) {
            return $this->result(false, self::CODE_FACTOR_MODULE_MISSING, 'An active Factor customer_support module grant is required for this company/branch.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'factor_brand_code' => $factorBrandCode,
                'factor_branch_id' => $authorizedBranch,
                'denial_reason' => isset($grant['reason_code']) ? (string) $grant['reason_code'] : ''
            ));
        }

        return $this->result(true, self::CODE_ALLOWED_FACTOR, 'Factor Customer Support module grant authorized entry.', array(
            'pending_setup' => false,
            'ensure_owner' => false,
            'path' => 'factor_grant',
            'factor_brand_code' => $factorBrandCode,
            'factor_brand_id' => $factorBrandId,
            'factor_branch_id' => $authorizedBranch,
            'erp_brand_id' => $erpBrandId,
            'requires_local_roles' => true
        ));
    }

    /**
     * Historical default desk before company-map verification.
     *
     * @param int $factorUserId
     * @param int $supportBrandId
     * @param bool $isDefault
     * @param string $ownership
     * @param array $identity
     * @return array
     */
    protected function decideHistoricalDesk($factorUserId, $supportBrandId, $isDefault, $ownership, array $identity, $legacyIsolated = false)
    {
        // Build 50: unresolved legacy desks are preserved but not enterable for protected
        // internal operations until Factor brand ownership is verified. Local roles alone
        // cannot bypass Factor authorization. Grants for another brand never substitute.
        if ($legacyIsolated || $ownership === 'legacy_unresolved') {
            return $this->result(false, self::CODE_WORKSPACE_RECONCILIATION, 'This historical Customer Support desk remains Factor-unmapped. Protected internal entry is denied until an authoritative Factor brand is verified. Records are preserved offline from canonical workspaces.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'ownership_status' => 'legacy_unresolved',
                'failed_stage' => 'legacy_factor_reconciliation',
                'legacy_isolated' => true,
                'historical_workspace' => true,
                'workspace_id' => (int) $supportBrandId,
                'path' => 'legacy_isolated_denied'
            ));
        }

        if (!$isDefault) {
            return $this->result(false, self::CODE_WORKSPACE_RECONCILIATION, 'This Customer Support workspace requires verified company ownership before entry.', array(
                'pending_setup' => false,
                'ensure_owner' => false,
                'ownership_status' => $ownership,
                'failed_stage' => 'workspace_reconciliation',
                'workspace_id' => (int) $supportBrandId
            ));
        }

        // Non-isolated historical default (should be rare after Build 49/50).
        return $this->result(false, self::CODE_WORKSPACE_RECONCILIATION, 'Customer Support entry requires a verified Factor brand workspace. Historical default desk entry without Factor mapping is closed.', array(
            'pending_setup' => false,
            'ensure_owner' => false,
            'path' => 'historical_desk_closed',
            'historical_workspace' => true,
            'requires_local_roles' => true,
            'ownership_status' => $ownership !== '' ? $ownership : 'pending_reconciliation',
            'workspace_id' => (int) $supportBrandId,
            'failed_stage' => 'historical_desk_closed'
        ));
    }

    /**
     * Only Factor's dedicated current-ownership HTTP decision can identify
     * the current Owner of a canonical BR company. Numeric legacy IDs and
     * membership creator labels are not ownership evidence.
     *
     * @param int $factorUserId
     * @param mixed $factorBrand Canonical BR code
     * @param int $numericBrandId Deprecated; never used as authority
     * @return array
     */
    public function verifyFactorBrandOwner($factorUserId, $factorBrand, $numericBrandId = 0)
    {
        $actor = (int) $factorUserId;
        $brand = OrganizationId::normalizeBrand($factorBrand);
        if ($actor <= 0 || $brand === '') {
            return array(
                'is_owner' => false,
                'inconclusive' => true,
                'message' => 'Current Factor brand ownership requires an authenticated user and canonical BR code.',
                'source' => 'invalid_factor_owner_context'
            );
        }

        $check = (new FactorModuleAuthHttpClient())->currentOwnerCheck($actor, $brand);
        if (!is_array($check)) {
            return array(
                'is_owner' => false,
                'inconclusive' => true,
                'message' => 'Factor current-ownership HTTP verification is unavailable.',
                'source' => 'ownership_http_unavailable'
            );
        }

        return array(
            'is_owner' => !empty($check['is_current_owner']),
            'inconclusive' => false,
            'message' => !empty($check['is_current_owner'])
                ? 'Factor current ownership verified.'
                : 'User is not the current Factor Brand Owner.',
            'source' => 'ownership_http',
            'current_owner_user_id' => isset($check['current_owner_user_id'])
                ? (int) $check['current_owner_user_id'] : 0
        );
    }

    /**
     * After Factor-authorized entry, mark local-role gaps as pending setup.
     *
     * @param array $entry
     * @param bool $hasLocalOperationalRole
     * @return array
     */
    public function applyLocalRoleGate(array $entry, $hasLocalOperationalRole)
    {
        if (empty($entry['allowed'])) {
            return $entry;
        }
        if (empty($entry['requires_local_roles'])) {
            return $entry;
        }
        if ($hasLocalOperationalRole) {
            return $entry;
        }

        $entry['allowed'] = false;
        $entry['pending_setup'] = true;
        $entry['code'] = self::CODE_LOCAL_ROLE_PENDING;
        $entry['message'] = 'Factor Customer Support access is present, but local role and branch configuration is incomplete.';
        return $entry;
    }

    /**
     * @param bool $allowed
     * @param string $code
     * @param string $message
     * @param array $extra
     * @return array
     */
    protected function result($allowed, $code, $message, array $extra = array())
    {
        return array_merge(array(
            'allowed' => (bool) $allowed,
            'pending_setup' => false,
            'ensure_owner' => false,
            'code' => (string) $code,
            'message' => (string) $message
        ), $extra);
    }
}
