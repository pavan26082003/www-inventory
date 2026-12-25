<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CustomerCompanyModel;
use App\Models\CustomerSupport\CustomerPortalBranchAccessModel;
use App\Models\CustomerSupport\CustomerPortalIdentityModel;
use Config\CustomerSupport_Database;

/**
 * Internal administration of an existing portal identity's visibility
 * and customer-branch mappings. Does not create identities.
 * Browser requests use the parent E-Factor session and filter path.
 * PHP 7.4.33 compatible.
 */
class CustomerPortalAccessAdminService
{
    /** @var CustomerPortalIdentityModel */
    protected $identities;

    /** @var CustomerPortalBranchAccessModel */
    protected $mappings;

    /** @var CustomerCompanyModel */
    protected $companies;

    /** @var CustomerBranchResolver */
    protected $branches;

    /** @var bool test hook */
    protected $failBeforeCommit = false;

    public function __construct()
    {
        $this->identities = new CustomerPortalIdentityModel();
        $this->mappings = new CustomerPortalBranchAccessModel();
        $this->companies = new CustomerCompanyModel();
        $this->branches = new CustomerBranchResolver();
    }

    /**
     * @param int $brandId
     * @param array $customer
     * @return array
     */
    public function getPageState($brandId, array $customer)
    {
        $customerId = isset($customer['id']) ? (int) $customer['id'] : 0;
        $companyId = isset($customer['customer_company_id']) ? (int) $customer['customer_company_id'] : 0;
        $company = $companyId > 0 ? $this->companies->getTenantCompanyById($companyId) : null;
        $factorBrandId = ($company && isset($company['factor_brand_id'])) ? (int) $company['factor_brand_id'] : 0;
        $branchChoices = array();
        if ($factorBrandId > 0) {
            foreach ($this->branches->findByCustomerBrandId($factorBrandId) as $branch) {
                $name = isset($branch['name']) ? trim((string) $branch['name']) : '';
                $code = isset($branch['branch_code']) ? trim((string) $branch['branch_code']) : '';
                $branchChoices[] = array(
                    'id' => (int) $branch['id'],
                    'label' => ($name !== '' && $code !== '') ? $name . ' (' . $code . ')' : ($name !== '' ? $name : 'Branch / site')
                );
            }
        }

        $rows = $this->identities->getIdentitiesForCustomer((int) $brandId, $customerId);
        $identities = array();
        foreach ($rows as $row) {
            $identityId = (int) $row['id'];
            $mapped = $this->mappings->getActiveBranchIds((int) $brandId, $identityId);
            $identities[] = array(
                'id' => $identityId,
                'factor_user_id' => isset($row['factor_user_id']) ? (string) $row['factor_user_id'] : '',
                'factor_brand_id' => isset($row['factor_brand_id']) ? (int) $row['factor_brand_id'] : 0,
                'customer_company_id' => isset($row['customer_company_id']) ? (int) $row['customer_company_id'] : 0,
                'access_scope' => isset($row['access_scope']) ? (string) $row['access_scope'] : 'OWN',
                'assigned_role' => (isset($row['assigned_customer_role']) && strtoupper((string) $row['assigned_customer_role']) === 'COMPANY_ADMIN') ? 'COMPANY_ADMIN' : 'CUSTOMER',
                'effective_role' => (new CustomerPortalRoleService())->effectiveRole(
                    isset($row['factor_user_id']) ? $row['factor_user_id'] : 0,
                    isset($row['factor_brand_id']) ? $row['factor_brand_id'] : 0,
                    isset($row['assigned_customer_role']) ? $row['assigned_customer_role'] : ''
                ),
                'mapped_branch_ids' => $mapped
            );
        }

        return array(
            'linked' => !empty($identities),
            'company_name' => ($company && isset($company['name'])) ? (string) $company['name'] : '',
            'factor_brand_id' => $factorBrandId,
            'branches' => $branchChoices,
            'identities' => $identities
        );
    }

    /**
     * @param int $brandId
     * @param array $customer
     * @param int $identityId
     * @param string $scope
     * @param array $branchIds
     * @param bool $syncBranches
     * @param string|null $actorId
     * @param string|null $assignedRole CUSTOMER|COMPANY_ADMIN only; COMPANY_OWNER is never stored
     * @return array
     */
    public function save($brandId, array $customer, $identityId, $scope, array $branchIds, $syncBranches, $actorId = null, $assignedRole = null)
    {
        $brandId = (int) $brandId;
        $identityId = (int) $identityId;
        $customerId = isset($customer['id']) ? (int) $customer['id'] : 0;
        $customerCompanyId = isset($customer['customer_company_id']) ? (int) $customer['customer_company_id'] : 0;
        $scope = strtoupper(trim((string) $scope));
        if (!in_array($scope, array('OWN', 'BRANCH', 'COMPANY'), true)) {
            throw new \InvalidArgumentException('Portal visibility is not valid.');
        }

        $roleService = new CustomerPortalRoleService();
        $wantsRoleUpdate = $assignedRole !== null && trim((string) $assignedRole) !== '';
        if ($wantsRoleUpdate) {
            $postedRole = strtoupper(trim((string) $assignedRole));
            if ($postedRole === 'COMPANY_OWNER') {
                throw new \RuntimeException('The company owner is managed in E-Factor and cannot be changed here.');
            }
            $assignedRole = $roleService->normalizeAssignedRole($postedRole);
        }

        $identity = $this->findOwnedIdentity($brandId, $customerId, $identityId);
        $company = $customerCompanyId > 0 ? $this->companies->getTenantCompanyById($customerCompanyId) : null;
        $companyFactorBrandId = ($company && isset($company['factor_brand_id'])) ? (int) $company['factor_brand_id'] : 0;
        $identityFactorBrandId = isset($identity['factor_brand_id']) ? (int) $identity['factor_brand_id'] : 0;
        $identityCompanyId = isset($identity['customer_company_id']) ? (int) $identity['customer_company_id'] : 0;

        if (
            (int) $identity['workspace_id'] !== $brandId
            || (int) $identity['customer_id'] !== $customerId
            || $identityCompanyId !== $customerCompanyId
            || $identityFactorBrandId <= 0
            || $companyFactorBrandId <= 0
            || $identityFactorBrandId !== $companyFactorBrandId
        ) {
            throw new \RuntimeException('This portal identity does not match the customer company.');
        }

        $validatedBranches = $this->validateBranches($branchIds, $companyFactorBrandId);
        $mustSync = ($scope === 'BRANCH') || $syncBranches;
        if ($scope === 'BRANCH' && empty($validatedBranches)) {
            throw new \InvalidArgumentException('Selected branches requires at least one customer branch.');
        }

        $oldScope = isset($identity['access_scope']) ? (string) $identity['access_scope'] : 'OWN';
        $oldBranches = $this->mappings->getActiveBranchIds($brandId, $identityId);
        $db = CustomerSupport_Database::ci();
        $db->transBegin();

        try {
            $updated = $this->identities->updateAccessScope($brandId, $identityId, $customerId, $scope, $actorId);
            if (!$updated) {
                throw new \RuntimeException('Portal visibility could not be saved.');
            }

            if ($wantsRoleUpdate) {
                $this->identities->updateAssignedRole(
                    $brandId,
                    $identityId,
                    $customerCompanyId,
                    $assignedRole,
                    $actorId
                );
            }

            $newBranches = $oldBranches;
            if ($mustSync) {
                $newBranches = $this->mappings->syncBranchAccess($brandId, $identityId, $validatedBranches, $actorId);
            }

            if ($this->failBeforeCommit) {
                throw new \RuntimeException('Portal access save was rolled back.');
            }

            $this->writeAudit($brandId, $identityId, $actorId, $oldScope, $scope, $oldBranches, $newBranches);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Portal access save failed.');
            }
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return array(
            'success' => true,
            'access_scope' => $scope,
            'assigned_role' => $wantsRoleUpdate ? $assignedRole : null,
            'branch_ids' => $mustSync ? $validatedBranches : $oldBranches
        );
    }

    /**
     * Test-only switch. Production callers leave this false.
     *
     * @param bool $fail
     * @return void
     */
    public function setFailBeforeCommit($fail)
    {
        $this->failBeforeCommit = (bool) $fail;
    }

    /**
     * @param int $brandId
     * @param int $customerId
     * @param int $identityId
     * @return array
     */
    protected function findOwnedIdentity($brandId, $customerId, $identityId)
    {
        $rows = $this->identities->getIdentitiesForCustomer($brandId, $customerId);
        foreach ($rows as $row) {
            if ((int) $row['id'] === $identityId) {
                return $row;
            }
        }

        throw new \RuntimeException('Portal identity was not found for this customer.');
    }

    /**
     * @param array $branchIds
     * @param int $factorBrandId
     * @return array
     */
    protected function validateBranches(array $branchIds, $factorBrandId)
    {
        $valid = array();
        foreach ($branchIds as $branchId) {
            $branchId = (int) $branchId;
            if ($branchId <= 0) {
                continue;
            }
            if (!$this->branches->isValidForCustomerBrand($branchId, $factorBrandId)) {
                throw new \InvalidArgumentException('One or more customer branches are not valid for this company.');
            }
            $valid[$branchId] = $branchId;
        }

        return array_values($valid);
    }

    /**
     * @param int $brandId
     * @param int $identityId
     * @param string|null $actorId
     * @param string $oldScope
     * @param string $newScope
     * @param array $oldBranches
     * @param array $newBranches
     * @return void
     */
    protected function writeAudit($brandId, $identityId, $actorId, $oldScope, $newScope, array $oldBranches, array $newBranches)
    {
        $message = 'Portal visibility ' . $oldScope . ' -> ' . $newScope
            . '. Branches ' . $this->idList($oldBranches) . ' -> ' . $this->idList($newBranches) . '.';
        $ok = CustomerSupport_Database::ci()->table('cs_activity_logs')->insert(array(
            'support_brand_id' => (int) $brandId,
            'actor_person_id' => null,
            'object_type' => 'portal_identity',
            'object_id' => (int) $identityId,
            'action_key' => 'portal_access.updated',
            'message' => $message,
            'metadata_json' => json_encode(array('actor' => (string) $actorId)),
            'created_at' => date('Y-m-d H:i:s')
        ));
        if (!$ok) {
            throw new \RuntimeException('Portal access audit could not be saved.');
        }
    }

    /**
     * @param array $ids
     * @return string
     */
    protected function idList(array $ids)
    {
        if (empty($ids)) {
            return 'none';
        }
        $clean = array();
        foreach ($ids as $id) {
            $clean[] = (string) (int) $id;
        }

        return implode(',', $clean);
    }
}
