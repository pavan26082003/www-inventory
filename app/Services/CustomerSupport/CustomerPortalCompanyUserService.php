<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerPortalBranchAccessModel;
use App\Models\CustomerSupport\CustomerPortalIdentityModel;

/**
 * Company Users administration inside the customer portal.
 * Authorization uses the actor portal context, never posted company ids.
 * PHP 7.4.33 compatible.
 */
class CustomerPortalCompanyUserService
{
    /** @var CustomerPortalRoleService */
    protected $roles;

    /** @var CustomerPortalIdentityModel */
    protected $identities;

    /** @var CustomerPortalBranchAccessModel */
    protected $branches;

    public function __construct()
    {
        $this->roles = new CustomerPortalRoleService();
        $this->identities = new CustomerPortalIdentityModel();
        $this->branches = new CustomerPortalBranchAccessModel();
    }

    /**
     * @param array $actor
     * @return array
     */
    public function page(array $actor)
    {
        $decision = $this->roles->decide(
            isset($actor['effective_role']) ? $actor['effective_role'] : '',
            'CUSTOMER',
            'view_users',
            true,
            false
        );
        if (empty($decision['ok'])) {
            throw new \RuntimeException($decision['message']);
        }

        $brandId = (int) $actor['workspace_id'];
        $companyId = (int) $actor['customer_company_id'];
        $rows = $this->identities->listForCompany($brandId, $companyId);
        $users = array();
        foreach ($rows as $row) {
            $users[] = $this->present($brandId, $row);
        }

        return array(
            'actor_role' => (string) $actor['effective_role'],
            'users' => $users,
        );
    }

    /**
     * @param array $actor
     * @param int $targetId
     * @param string $action
     * @param array $payload
     * @return array
     */
    public function apply(array $actor, $targetId, $action, array $payload)
    {
        $brandId = (int) $actor['workspace_id'];
        $companyId = (int) $actor['customer_company_id'];
        $target = $this->identities->findIdentityById((int) $targetId);
        if (
            !$target
            || (int) $target['workspace_id'] !== $brandId
            || (int) $target['customer_company_id'] !== $companyId
            || !empty($target['deleted_at'])
        ) {
            throw new \RuntimeException('Portal users from another company cannot be managed.');
        }

        $targetRole = $this->roles->effectiveRole(
            $target['factor_user_id'],
            $target['factor_brand_id'],
            isset($target['assigned_customer_role']) ? $target['assigned_customer_role'] : ''
        );
        $decision = $this->roles->decide(
            isset($actor['effective_role']) ? $actor['effective_role'] : '',
            $targetRole,
            $action,
            true,
            (int) $actor['identity_mapping_id'] === (int) $target['id']
        );
        if (empty($decision['ok'])) {
            throw new \RuntimeException($decision['message']);
        }

        $old = '';
        $new = '';
        if ($action === 'set_scope') {
            $old = (string) $target['access_scope'];
            $new = (new CustomerPortalAccessService())->normalizeScope(isset($payload['access_scope']) ? $payload['access_scope'] : '');
            $this->identities->updateAccessScope($brandId, (int) $target['id'], (int) $target['customer_id'], $new, (string) $actor['identity_mapping_id']);
        } elseif ($action === 'set_branches') {
            $ids = isset($payload['branch_ids']) && is_array($payload['branch_ids']) ? $payload['branch_ids'] : array();
            $old = implode(',', $this->branches->getActiveBranchIds($brandId, (int) $target['id']));
            $saved = $this->branches->syncBranchAccess($brandId, (int) $target['id'], $ids, (string) $actor['identity_mapping_id']);
            $new = implode(',', $saved);
        } elseif ($action === 'activate' || $action === 'deactivate') {
            $old = (string) $target['status'];
            $new = $action === 'activate' ? 'Active' : 'Inactive';
            $this->identities->customerSupportDb()->table('cs_customer_portal_identities')
                ->where('id', (int) $target['id'])
                ->where('workspace_id', \App\Services\CustomerSupport\BrandContext::current()->resolveWorkspaceIdFor($brandId))
                ->where('customer_company_id', $companyId)
                ->update(array('status' => $new, 'updated_at' => date('Y-m-d H:i:s')));
        } elseif ($action === 'promote_admin' || $action === 'demote_admin') {
            $old = $this->roles->normalizeAssignedRole(isset($target['assigned_customer_role']) ? $target['assigned_customer_role'] : '');
            $new = $action === 'promote_admin' ? 'COMPANY_ADMIN' : 'CUSTOMER';
            $this->identities->updateAssignedRole($brandId, (int) $target['id'], $companyId, $new, (string) $actor['identity_mapping_id']);
        } else {
            throw new \RuntimeException('This company-user change is not allowed.');
        }

        $this->log($brandId, $companyId, (int) $actor['identity_mapping_id'], (int) $target['id'], $action, $old, $new);

        return array('ok' => true, 'action' => $action);
    }

    /**
     * @param int $brandId
     * @param array $row
     * @return array
     */
    protected function present($brandId, array $row)
    {
        $assigned = isset($row['assigned_customer_role']) ? (string) $row['assigned_customer_role'] : '';
        $effective = $this->roles->effectiveRole($row['factor_user_id'], $row['factor_brand_id'], $assigned);
        $name = trim((string) (isset($row['customer_name']) ? $row['customer_name'] : ''));
        if ($name === '') {
            $name = 'Portal user ' . (int) $row['id'];
        }

        return array(
            'id' => (int) $row['id'],
            'name' => $name,
            'email' => isset($row['customer_email']) ? (string) $row['customer_email'] : '',
            'effective_role' => $effective,
            'assigned_role' => $assigned === 'COMPANY_ADMIN' ? 'COMPANY_ADMIN' : 'CUSTOMER',
            'access_scope' => isset($row['access_scope']) ? (string) $row['access_scope'] : 'OWN',
            'branch_access' => implode(', ', $this->branches->getActiveBranchIds($brandId, (int) $row['id'])),
            'status' => isset($row['status']) ? (string) $row['status'] : '',
        );
    }

    /**
     * @param int $brandId
     * @param int $companyId
     * @param int $actorId
     * @param int $targetId
     * @param string $action
     * @param string $old
     * @param string $new
     * @return void
     */
    protected function log($brandId, $companyId, $actorId, $targetId, $action, $old, $new)
    {
        $labels = array(
            'activate' => 'portal user activated',
            'deactivate' => 'portal user deactivated',
            'set_scope' => 'scope changed',
            'set_branches' => 'branch access changed',
            'promote_admin' => 'promoted to Company Admin',
            'demote_admin' => 'demoted to Customer',
        );
        $this->identities->customerSupportDb()->table('cs_customer_portal_role_events')->insert(array(
            'support_brand_id' => (int) $brandId,
            'customer_company_id' => (int) $companyId,
            'actor_portal_identity_id' => (int) $actorId,
            'target_portal_identity_id' => (int) $targetId,
            'action' => isset($labels[$action]) ? $labels[$action] : $action,
            'old_value' => substr((string) $old, 0, 255),
            'new_value' => substr((string) $new, 0, 255),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }
}
