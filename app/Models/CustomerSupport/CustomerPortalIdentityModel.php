<?php

namespace App\Models\CustomerSupport;

/**
 * CustomerPortalIdentityModel
 *
 * Explicit portal-access mapping between an authenticated E-Factor user and a
 * Customer Support customer/company. The portal no longer depends on whichever
 * company/brand happens to be selected in the main E-Factor UI.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerPortalIdentityModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_customer_portal_identities';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = array(
        'customer_id',
        'customer_company_id',
        'factor_user_id',
        'factor_brand_id',
        'access_scope',
        'assigned_customer_role',
        'status',
        'last_login_at',
        'created_by_id',
        'updated_by_id'
    );

    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';

    /**
     * Return all active portal accounts linked to one E-Factor user.
     *
     * @param int $brandId
     * @param string $factorUserId
     * @return array
     */
    public function getActiveIdentitiesForUser($brandId, $factorUserId)
    {
        $brandId = (int) $brandId;
        $factorUserId = trim((string) $factorUserId);

        if (
            $brandId <= 0
            || $factorUserId === ''
            || !$this->db->tableExists($this->table)
        ) {
            return array();
        }

        return $this->db->table($this->table . ' i')
            ->select(
                'i.id, i.workspace_id, i.customer_id, '
                . 'i.customer_company_id, i.factor_user_id, '
                . 'i.factor_brand_id, i.access_scope, i.assigned_customer_role, i.status, '
                . 'i.last_login_at, '
                . 'c.name AS customer_name, c.email AS customer_email, '
                . 'c.phone AS customer_phone, c.status AS customer_status, '
                . 'cc.company_code, cc.name AS company_name, '
                . 'cc.email AS company_email, cc.phone AS company_phone, '
                . 'cc.status AS company_status'
            )
            ->join(
                'cs_customers c',
                'c.id = i.customer_id AND c.workspace_id = i.workspace_id',
                'inner'
            )
            ->join(
                'cs_customer_companies cc',
                'cc.id = i.customer_company_id AND cc.workspace_id = i.workspace_id',
                'inner'
            )
            ->where('i.workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('i.factor_user_id', $factorUserId)
            ->where('i.status', 'Active')
            ->where('i.deleted_at', null)
            ->where('c.status', 'Active')
            ->where('c.deleted_at', null)
            ->where('cc.status', 'Active')
            ->where('cc.deleted_at', null)
            ->orderBy('cc.name', 'ASC')
            ->orderBy('i.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * First active portal identity workspace for a Factor user (any desk).
     * Used when the Factor-authorized staff workspace has no portal mappings.
     *
     * @param string $factorUserId
     * @return int
     */
    public function findActivePortalWorkspaceIdForUser($factorUserId)
    {
        $factorUserId = trim((string) $factorUserId);
        if ($factorUserId === '' || !$this->db->tableExists($this->table)) {
            return 0;
        }

        $row = $this->db->table($this->table)
            ->select('workspace_id')
            ->where('factor_user_id', $factorUserId)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->where('workspace_id IS NOT NULL', null, false)
            ->where('workspace_id >', 0)
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        return $row && isset($row['workspace_id']) ? (int) $row['workspace_id'] : 0;
    }

    /**
     * Return one active portal account by mapping ID, restricted to the
     * authenticated E-Factor user.
     */
    public function getActiveIdentityByIdForUser(
        $brandId,
        $factorUserId,
        $identityId
    ) {
        $brandId = (int) $brandId;
        $identityId = (int) $identityId;
        $factorUserId = trim((string) $factorUserId);

        if ($brandId <= 0 || $identityId <= 0 || $factorUserId === '') {
            return null;
        }

        $rows = $this->getActiveIdentitiesForUser(
            $brandId,
            $factorUserId
        );

        foreach ($rows as $row) {
            if ((int) $row['id'] === $identityId) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Active identity for one user and factor brand only when that pair is unique.
     * Several customers under the same factor brand are separate identities.
     * Callers that need every account use getActiveIdentitiesForUser().
     */
    public function findActiveIdentity(
        $brandId,
        $factorUserId,
        $factorBrandId
    ) {
        $brandId = (int) $brandId;
        $factorBrandId = (int) $factorBrandId;
        $factorUserId = trim((string) $factorUserId);

        if (
            $brandId <= 0
            || $factorBrandId <= 0
            || $factorUserId === ''
            || !$this->db->tableExists($this->table)
        ) {
            return null;
        }

        $rows = $this->builder()
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('factor_user_id', $factorUserId)
            ->where('factor_brand_id', $factorBrandId)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->limit(2)
            ->get()
            ->getResultArray();

        return count($rows) === 1 ? $rows[0] : null;
    }

    /**
     * Identity row for one support brand, factor user, and customer,
     * including a soft-deleted row. Does not change the row.
     *
     * @param int $brandId
     * @param string $factorUserId
     * @param int $customerId
     * @return array|null
     */
    public function findLogicalIdentity($brandId, $factorUserId, $customerId)
    {
        $brandId = (int) $brandId;
        $customerId = (int) $customerId;
        $factorUserId = trim((string) $factorUserId);
        if ($brandId <= 0 || $customerId <= 0 || $factorUserId === '' || !$this->db->tableExists($this->table)) {
            return null;
        }

        $row = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('factor_user_id', $factorUserId)
            ->where('customer_id', $customerId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * One identity row by id, including inactive and soft-deleted rows.
     *
     * @param int $identityId
     * @return array|null
     */
    public function findIdentityById($identityId)
    {
        $identityId = (int) $identityId;
        if ($identityId <= 0 || !$this->db->tableExists($this->table)) {
            return null;
        }

        $row = $this->db->table($this->table)
            ->where('id', $identityId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Create or reactivate the identity for one support brand, factor user,
     * and Customer Support customer. Does not move an existing row onto a
     * different customer. Does not record a login.
     */
    public function upsertIdentity(array $data)
    {
        $brandId = 0;
        if (isset($data['workspace_id']) && (int) $data['workspace_id'] > 0) {
            $brandId = (int) $data['workspace_id'];
        } elseif (isset($data['support_brand_id'])) {
            $brandId = (int) $data['support_brand_id'];
        }
        $customerId = isset($data['customer_id'])
            ? (int) $data['customer_id']
            : 0;
        $customerCompanyId = isset($data['customer_company_id'])
            ? (int) $data['customer_company_id']
            : 0;
        $factorUserId = isset($data['factor_user_id'])
            ? trim((string) $data['factor_user_id'])
            : '';
        $factorBrandId = isset($data['factor_brand_id'])
            ? (int) $data['factor_brand_id']
            : 0;
        $scope = strtoupper(trim(
            isset($data['access_scope']) ? (string) $data['access_scope'] : ''
        ));

        if (!in_array($scope, array('OWN', 'BRANCH', 'COMPANY'), true)) {
            throw new \InvalidArgumentException(
                'Portal visibility must be OWN, BRANCH, or COMPANY.'
            );
        }

        if (
            $brandId <= 0
            || $customerId <= 0
            || $customerCompanyId <= 0
            || $factorUserId === ''
            || $factorBrandId <= 0
        ) {
            throw new \InvalidArgumentException(
                'Incomplete customer portal identity mapping.'
            );
        }

        $existing = $this->db->table($this->table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('factor_user_id', $factorUserId)
            ->where('customer_id', $customerId)
            ->get()
            ->getRowArray();

        $now = date('Y-m-d H:i:s');
        $actorId = isset($data['updated_by_id'])
            ? $data['updated_by_id']
            : $factorUserId;

        if ($existing) {
            if (
                (int) $existing['workspace_id'] !== (int) $this->resolveWorkspaceId($brandId)
                || (int) $existing['customer_id'] !== $customerId
                || (string) $existing['factor_user_id'] !== $factorUserId
                || (int) $existing['customer_company_id'] !== $customerCompanyId
                || (int) $existing['factor_brand_id'] !== $factorBrandId
            ) {
                throw new \RuntimeException(
                    'This portal identity cannot be retargeted.'
                );
            }

            $updated = $this->db->table($this->table)
                ->where('id', (int) $existing['id'])
                ->update(array(
                    'access_scope' => $scope,
                    'status' => 'Active',
                    'updated_by_id' => $actorId,
                    'updated_at' => $now,
                    'deleted_at' => null
                ));

            if (!$updated) {
                throw new \RuntimeException(
                    'Unable to update customer portal identity mapping.'
                );
            }

            return (int) $existing['id'];
        }

        $insertedId = $this->insert(array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),
            'customer_id' => $customerId,
            'customer_company_id' => $customerCompanyId,
            'factor_user_id' => $factorUserId,
            'factor_brand_id' => $factorBrandId,
            'access_scope' => $scope,
            'status' => 'Active',
            'created_by_id' => isset($data['created_by_id'])
                ? $data['created_by_id']
                : $factorUserId,
            'updated_by_id' => $actorId
        ), true);

        if (!$insertedId) {
            throw new \RuntimeException(
                'Unable to create customer portal identity mapping.'
            );
        }

        return (int) $insertedId;
    }

    /**
     * Active portal identities for one customer inside the support brand.
     *
     * @param int $brandId
     * @param int $customerId
     * @return array
     */
    public function listForCompany($brandId, $companyId)
    {
        $brandId = (int) $brandId;
        $companyId = (int) $companyId;
        if ($brandId <= 0 || $companyId <= 0 || !$this->db->tableExists($this->table)) {
            return array();
        }

        return $this->db->table($this->table . ' i')
            ->select('i.*, c.name AS customer_name, c.email AS customer_email')
            ->join('cs_customers c', 'c.id = i.customer_id AND c.workspace_id = i.workspace_id', 'left')
            ->where('i.workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('i.customer_company_id', $companyId)
            ->where('i.deleted_at', null)
            ->orderBy('i.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @param int $brandId
     * @param int $identityId
     * @param int $companyId
     * @param string $role CUSTOMER|COMPANY_ADMIN
     * @param string|null $actorId
     * @return bool
     */
    public function updateAssignedRole($brandId, $identityId, $companyId, $role, $actorId = null)
    {
        $role = strtoupper(trim((string) $role));
        if (!in_array($role, array('CUSTOMER', 'COMPANY_ADMIN'), true)) {
            throw new \InvalidArgumentException('Assigned portal role must be customer or company admin.');
        }

        return (bool) $this->db->table($this->table)
            ->where('id', (int) $identityId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('customer_company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->update(array(
                'assigned_customer_role' => $role,
                'updated_by_id' => $actorId,
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }

    public function getIdentitiesForCustomer($brandId, $customerId)
    {
        $brandId = (int) $brandId;
        $customerId = (int) $customerId;
        if ($brandId <= 0 || $customerId <= 0 || !$this->db->tableExists($this->table)) {
            return array();
        }

        return $this->builder()
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('customer_id', $customerId)
            ->where('status', 'Active')
            ->where('deleted_at', null)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Change visibility scope only. Does not alter brand, factor user, customer,
     * company, or factor brand, and does not record a login.
     *
     * @param int $brandId
     * @param int $identityId
     * @param int $customerId
     * @param string $scope
     * @param string|null $actorId
     * @return bool
     */
    public function updateAccessScope($brandId, $identityId, $customerId, $scope, $actorId = null)
    {
        $scope = strtoupper(trim((string) $scope));
        if (!in_array($scope, array('OWN', 'BRANCH', 'COMPANY'), true)) {
            throw new \InvalidArgumentException(
                'Portal visibility must be OWN, BRANCH, or COMPANY.'
            );
        }

        return $this->db->table($this->table)
            ->where('id', (int) $identityId)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('customer_id', (int) $customerId)
            ->where('deleted_at', null)
            ->update(array(
                'access_scope' => $scope,
                'updated_by_id' => $actorId,
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }

    /**
     * Update last-login timestamp for an active mapping.
     */
    public function touchLastLogin($identityId)
    {
        $identityId = (int) $identityId;

        if ($identityId <= 0) {
            return false;
        }

        return $this->builder()
            ->where('id', $identityId)
            ->where('deleted_at', null)
            ->update(
                array(
                    'last_login_at' => date('Y-m-d H:i:s')
                )
            );
    }
}
