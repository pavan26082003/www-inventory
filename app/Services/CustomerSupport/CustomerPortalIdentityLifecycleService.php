<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerPortalIdentityModel;
use Config\CustomerSupport_Database;

/**
 * Revokes Customer Support portal access by marking an identity Inactive.
 *
 * deleted_at, linkage, scope, last login, and branch mappings stay unchanged.
 * Phase 3B linking remains the restore path. PHP 7.4.33 compatible.
 */
class CustomerPortalIdentityLifecycleService
{
    /** @var CustomerPortalIdentityModel */
    protected $identities;

    /** @var bool */
    protected $failBeforeCommit = false;

    public function __construct()
    {
        $this->identities = new CustomerPortalIdentityModel();
    }

    /**
     * @param bool $fail
     * @return void
     */
    public function setFailBeforeCommit($fail)
    {
        $this->failBeforeCommit = (bool) $fail;
    }

    /**
     * @param int $brandId
     * @param array $customer
     * @param int $identityId
     * @param string|null $actorId
     * @return array
     */
    public function deactivate($brandId, array $customer, $identityId, $actorId = null)
    {
        $brandId = (int) $brandId;
        $identityId = (int) $identityId;
        $customerId = isset($customer['id']) ? (int) $customer['id'] : 0;
        $customerBrandId = isset($customer['workspace_id']) ? (int) $customer['workspace_id'] : 0;
        $customerCompanyId = isset($customer['customer_company_id']) ? (int) $customer['customer_company_id'] : 0;

        if ($brandId <= 0 || $customerId <= 0 || $customerBrandId !== $brandId || $identityId <= 0) {
            throw new \RuntimeException('This portal identity does not belong to this customer.');
        }

        $identity = $this->identities->findIdentityById($identityId);
        if (!$identity || !empty($identity['deleted_at'])) {
            throw new \RuntimeException('This portal identity cannot be deactivated.');
        }

        if (
            (int) $identity['workspace_id'] !== $brandId
            || (int) $identity['customer_id'] !== $customerId
            || (int) $identity['customer_company_id'] !== $customerCompanyId
        ) {
            throw new \RuntimeException('This portal identity does not belong to this customer.');
        }

        $ownerRole = (new CustomerPortalRoleService())->effectiveRole(
            isset($identity['factor_user_id']) ? $identity['factor_user_id'] : 0,
            isset($identity['factor_brand_id']) ? $identity['factor_brand_id'] : 0,
            isset($identity['assigned_customer_role']) ? $identity['assigned_customer_role'] : ''
        );
        if ($ownerRole === 'COMPANY_OWNER') {
            throw new \RuntimeException('The company owner is managed in E-Factor and cannot be changed here.');
        }

        $status = isset($identity['status']) ? (string) $identity['status'] : '';
        if (strcasecmp($status, 'Inactive') === 0) {
            return array(
                'success' => true,
                'already_inactive' => true,
                'identity_id' => $identityId
            );
        }
        if (strcasecmp($status, 'Active') !== 0) {
            throw new \RuntimeException('This portal identity cannot be deactivated.');
        }

        $previousScope = isset($identity['access_scope']) ? (string) $identity['access_scope'] : 'OWN';
        $factorUserId = isset($identity['factor_user_id']) ? (string) $identity['factor_user_id'] : '';
        $db = CustomerSupport_Database::ci();
        $db->transBegin();

        try {
            $updated = $db->table('cs_customer_portal_identities')
                ->where('id', $identityId)
                ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
                ->where('customer_id', $customerId)
                ->where('status', 'Active')
                ->where('deleted_at', null)
                ->update(array(
                    'status' => 'Inactive',
                    'updated_by_id' => $actorId,
                    'updated_at' => date('Y-m-d H:i:s')
                ));
            if (!$updated) {
                throw new \RuntimeException('Portal access could not be deactivated.');
            }
            if ($this->failBeforeCommit) {
                throw new \RuntimeException('Portal access deactivation was rolled back.');
            }
            $this->writeAudit($brandId, $identityId, $customerId, $factorUserId, $previousScope, $actorId);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Portal access could not be deactivated.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return array(
            'success' => true,
            'already_inactive' => false,
            'identity_id' => $identityId
        );
    }

    /**
     * @param int $brandId
     * @param int $identityId
     * @param int $customerId
     * @param string $factorUserId
     * @param string $previousScope
     * @param string|null $actorId
     * @return void
     */
    protected function writeAudit($brandId, $identityId, $customerId, $factorUserId, $previousScope, $actorId)
    {
        $ok = CustomerSupport_Database::ci()->table('cs_activity_logs')->insert(array(
            'support_brand_id' => (int) $brandId,
            'actor_person_id' => null,
            'object_type' => 'customer_portal_identity',
            'object_id' => (int) $identityId,
            'action_key' => 'portal_identity.deactivated',
            'message' => 'Portal identity deactivated. Customer ' . (int) $customerId
                . '. Factor user ' . $factorUserId
                . '. Previous scope ' . $previousScope . '.',
            'metadata_json' => json_encode(array('actor' => (string) $actorId)),
            'created_at' => date('Y-m-d H:i:s')
        ));
        if (!$ok) {
            throw new \RuntimeException('Portal identity audit could not be saved.');
        }
    }
}
