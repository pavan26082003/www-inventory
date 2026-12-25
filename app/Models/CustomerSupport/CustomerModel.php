<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * CustomerModel
 *
 * Tenant-aware model for:
 *
 *     cs_customers
 *
 * PHP 7.4.33 compatible.
 */
class CustomerModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_customers';

    protected $primaryKey = 'id';

    protected $returnType = 'array';

    protected $allowedFields = array(
        'customer_company_id',
        'customer_code',
        'name',
        'email',
        'phone',
        'status'
    );

    protected $useSoftDeletes = true;

    protected $deletedField = 'deleted_at';
    /**
     * @var CustomerCompanyModel
     */
    protected $companyModel;

    public function __construct()
    {
        parent::__construct();
        $this->companyModel =
            new CustomerCompanyModel();
    }

    /**
     * Get current brand.
     */
    public function getCurrentBrandId()
    {
        $brandId =
            BrandContext::current()->getBrandId();

        return $brandId
            ? (int) $brandId
            : null;
    }

    /**
     * Apply tenant filter.
     */
    protected function applyTenantFilter($builder)
    {
        $brandId = $this->getCurrentBrandId();
        if (!$brandId) {
            throw new \RuntimeException(
                'No Customer Support brand is currently selected.'
            );
        }

        $builder->where('workspace_id',
            (int) $brandId
        );

        return $builder;
    }

    /**
     * Verify customer company belongs
     * to the current tenant.
     */
    protected function validateCompany(
        $customerCompanyId
    ) {
        if (
            $customerCompanyId === null ||
            $customerCompanyId === '' ||
            (int) $customerCompanyId <= 0
        ) {
            return null;
        }

        $company =
            $this->companyModel
                ->getTenantCompanyById(
                    (int) $customerCompanyId
                );

        if (!$company) {
            throw new \InvalidArgumentException(
                'The selected customer company does not belong to the current tenant.'
            );
        }

        return $company;
    }

    /**
     * Get all customers for current tenant.
     */
    public function getTenantCustomers(
        $limit = null,
        $offset = 0
    ) {
        $builder = $this->builder();

        $this->applyTenantFilter(
            $builder
        );

        if ($limit !== null) {
            $builder->limit(
                (int) $limit,
                (int) $offset
            );
        }

        return $builder
            ->orderBy(
                'name',
                'ASC'
            )
            ->get()
            ->getResultArray();
    }

    /**
     * Get customer by ID inside current tenant.
     */
    public function getTenantCustomerById($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return null;
        }

        $builder = $this->builder();

        $this->applyTenantFilter(
            $builder
        );

        $result = $builder
            ->where(
                'id',
                $id
            )
            ->get()
            ->getRowArray();

        return $result ?: null;
    }

    /**
     * Find customer by customer code
     * inside current tenant.
     */
    public function findByCustomerCode(
        $customerCode
    ) {
        $customerCode =
            trim((string) $customerCode);

        if ($customerCode === '') {
            return null;
        }

        $builder = $this->builder();

        $this->applyTenantFilter(
            $builder
        );

        $result = $builder
            ->where(
                'customer_code',
                $customerCode
            )
            ->get()
            ->getRowArray();

        return $result ?: null;
    }

    /**
     * Find customer by email
     * inside current tenant.
     */
    public function findByEmail($email)
    {
        $email =
            trim((string) $email);

        if ($email === '') {
            return null;
        }

        $builder = $this->builder();

        $this->applyTenantFilter(
            $builder
        );

        $result = $builder
            ->where(
                'email',
                $email
            )
            ->get()
            ->getRowArray();

        return $result ?: null;
    }

    /**
     * Active, non-deleted customers in the current support brand
     * that share this sender email.
     *
     * @return array
     */
    public function findActiveCustomersByEmail($email)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '') {
            return array();
        }

        $builder = $this->builder();
        $this->applyTenantFilter($builder);

        return $builder
            ->where('deleted_at', null)
            ->where('status', 'Active')
            ->where(
                'LOWER(TRIM(email)) = ' . $this->db->escape($email),
                null,
                false
            )
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * Create customer.
     *
     * brand_id is always determined server-side.
     */
    public function createCustomer(
        array $data
    ) {
        $brandId =
            $this->getCurrentBrandId();

        $customerCode =
            isset($data['customer_code'])
                ? trim(
                    (string)
                    $data['customer_code']
                )
                : '';

        $name =
            isset($data['name'])
                ? trim(
                    (string)
                    $data['name']
                )
                : '';

        if ($customerCode === '') {
            throw new \InvalidArgumentException(
                'Customer code is required.'
            );
        }

        if ($name === '') {
            throw new \InvalidArgumentException(
                'Customer name is required.'
            );
        }

        /*
         * Company is optional, but when supplied
         * it MUST belong to this tenant.
         */
        $companyId = null;

        if (
            isset($data['customer_company_id']) &&
            $data['customer_company_id'] !== ''
        ) {
            $companyId =
                (int) $data['customer_company_id'];

            $this->validateCompany(
                $companyId
            );
        }

        /*
         * Customer code must be unique
         * inside current tenant.
         */
        $existing =
            $this->findByCustomerCode(
                $customerCode
            );

        if ($existing) {
            throw new \RuntimeException(
                'Customer code already exists in the current tenant.'
            );
        }

        /*
         * Optional email uniqueness.
         */
        $email =
            isset($data['email'])
                ? trim(
                    (string) $data['email']
                )
                : null;

        if ($email !== null && $email !== '') {

            $existingEmail =
                $this->findByEmail(
                    $email
                );

            if ($existingEmail) {
                throw new \RuntimeException(
                    'Customer email already exists in the current tenant.'
                );
            }
        }

        $insertData = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),

            'customer_company_id' =>
                $companyId,

            'customer_code' =>
                $customerCode,

            'name' =>
                $name,

            'email' =>
                $email !== ''
                    ? $email
                    : null,

            'phone' =>
                isset($data['phone'])
                    ? trim(
                        (string)
                        $data['phone']
                    )
                    : null,

            'status' =>
                isset($data['status'])
                    ? trim(
                        (string)
                        $data['status']
                    )
                    : 'Active'
        );

        $customerId =
            $this->insert(
                $insertData,
                true
            );

        if (!$customerId) {
            throw new \RuntimeException(
                'Unable to create customer.'
            );
        }

        return (int) $customerId;
    }

    /**
     * Update customer.
     */
    public function updateCustomer(
        $id,
        array $data
    ) {
        $id = (int) $id;

        if ($id <= 0) {
            return false;
        }

        /*
         * Verify customer belongs to current brand.
         */
        $customer =
            $this->getTenantCustomerById(
                $id
            );

        if (!$customer) {
            return false;
        }

        /*
         * Never allow tenant or brand
         * to be changed.
         */
        unset(
            $data['id'],
            $data['support_brand_id'],
            $data['created_at'],
            $data['updated_at'],
            $data['deleted_at']
        );

        $editableFields = array(
            'customer_company_id',
            'customer_code',
            'name',
            'email',
            'phone',
            'status'
        );

        $updateData = array();

        foreach ($editableFields as $field) {

            if (array_key_exists(
                $field,
                $data
            )) {
                $updateData[$field] =
                    $data[$field];
            }
        }

        /*
         * Validate company tenant ownership.
         */
        if (
            array_key_exists(
                'customer_company_id',
                $updateData
            )
        ) {
            if (
                $updateData[
                    'customer_company_id'
                ] === '' ||
                $updateData[
                    'customer_company_id'
                ] === null
            ) {
                $updateData[
                    'customer_company_id'
                ] = null;
            } else {
                $updateData[
                    'customer_company_id'
                ] = (int)
                    $updateData[
                        'customer_company_id'
                    ];

                $this->validateCompany(
                    $updateData[
                        'customer_company_id'
                    ]
                );
            }
        }

        /*
         * Validate customer code.
         */
        if (
            array_key_exists(
                'customer_code',
                $updateData
            )
        ) {
            $updateData['customer_code'] =
                trim(
                    (string)
                    $updateData['customer_code']
                );

            if (
                $updateData['customer_code'] === ''
            ) {
                throw new \InvalidArgumentException(
                    'Customer code cannot be empty.'
                );
            }

            $existing =
                $this->findByCustomerCode(
                    $updateData[
                        'customer_code'
                    ]
                );

            if (
                $existing &&
                (int) $existing['id'] !== $id
            ) {
                throw new \RuntimeException(
                    'Customer code already exists in the current tenant.'
                );
            }
        }

        /*
         * Validate name.
         */
        if (
            array_key_exists(
                'name',
                $updateData
            )
        ) {
            $updateData['name'] =
                trim(
                    (string)
                    $updateData['name']
                );

            if (
                $updateData['name'] === ''
            ) {
                throw new \InvalidArgumentException(
                    'Customer name cannot be empty.'
                );
            }
        }

        /*
         * Validate email uniqueness.
         */
        if (
            array_key_exists(
                'email',
                $updateData
            )
        ) {
            $updateData['email'] =
                trim(
                    (string)
                    $updateData['email']
                );

            if (
                $updateData['email'] === ''
            ) {
                $updateData['email'] = null;
            } else {

                $existingEmail =
                    $this->findByEmail(
                        $updateData['email']
                    );

                if (
                    $existingEmail &&
                    (int)
                    $existingEmail['id'] !== $id
                ) {
                    throw new \RuntimeException(
                        'Customer email already exists in the current tenant.'
                    );
                }
            }
        }

        if (empty($updateData)) {
            return true;
        }

        /*
         * Explicit tenant condition.
         */
        return $this->builder()
            ->where(
                'id',
                $id
            )
            ->where('workspace_id',
                (int) $this->getCurrentBrandId()
            )
            ->update(
                $updateData
            );
    }

    /**
     * Soft-delete customer.
     */
    public function deleteCustomer($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return false;
        }

        return $this->builder()
            ->where(
                'id',
                $id
            )
            ->where('workspace_id',
                (int) $this->getCurrentBrandId()
            )
            ->update(
                array(
                    'status' => 'Inactive',
                    'deleted_at' =>
                        date(
                            'Y-m-d H:i:s'
                        )
                )
            );
    }

    /**
     * Count current tenant customers.
     */
    public function countTenantCustomers()
    {
        $builder = $this->builder();

        $this->applyTenantFilter(
            $builder
        );

        return (int)
            $builder->countAllResults();
    }

    /**
     * Check whether customer belongs
     * to current tenant.
     */
    public function belongsToCurrentTenant(
        $id
    ) {
        return $this->getTenantCustomerById(
            $id
        ) !== null;
    }

    /**
     * Find a customer by email inside one customer company.
     */
    public function findByEmailAndCompany($email, $customerCompanyId)
    {
        $email = trim((string) $email);
        $customerCompanyId = (int) $customerCompanyId;

        if ($email === '' || $customerCompanyId <= 0) {
            return null;
        }

        $builder = $this->builder();
        $this->applyTenantFilter($builder);

        $row = $builder
            ->where('customer_company_id', $customerCompanyId)
            ->where('email', $email)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Provision or refresh a Customer Support customer/contact for an
     * authenticated E-Factor customer identity.
     *
     * The permanent E-Factor identity mapping itself is stored in
     * cs_customer_portal_identities. This method only manages the customer row.
     */
    public function provisionPortalCustomer(
        $factorUserId,
        $customerCompanyId,
        array $identity
    ) {
        $factorUserId = trim((string) $factorUserId);
        $customerCompanyId = (int) $customerCompanyId;

        if ($factorUserId === '' || $customerCompanyId <= 0) {
            throw new \InvalidArgumentException(
                'Valid customer identity and company are required.'
            );
        }

        $this->validateCompany($customerCompanyId);

        $name = isset($identity['display_name'])
            ? trim((string) $identity['display_name'])
            : '';

        $email = isset($identity['email'])
            ? trim((string) $identity['email'])
            : '';

        $phone = isset($identity['phone'])
            ? trim((string) $identity['phone'])
            : '';

        if ($name === '') {
            $name = $email !== ''
                ? $email
                : 'E-Factor Customer';
        }

        $customerCode = 'EFU-'
            . strtoupper(
                substr(
                    sha1($factorUserId . ':' . $customerCompanyId),
                    0,
                    16
                )
            );

        $customer = $this->findByCustomerCode($customerCode);

        if (!$customer && $email !== '') {
            $customer = $this->findByEmailAndCompany(
                $email,
                $customerCompanyId
            );
        }

        $payload = array(
            'customer_company_id' => $customerCompanyId,
            'customer_code' => $customerCode,
            'name' => $name,
            'email' => $email !== '' ? $email : null,
            'phone' => $phone !== '' ? $phone : null,
            'status' => 'Active',
            'deleted_at' => null
        );

        if ($customer) {
            $updated = $this->builder()
                ->where('id', (int) $customer['id'])
                ->where('workspace_id', (int) $this->getCurrentBrandId())
                ->update($payload);

            if (!$updated) {
                throw new \RuntimeException(
                    'Unable to synchronize customer portal contact.'
                );
            }

            return $this->getTenantCustomerById((int) $customer['id']);
        }

        $payload['workspace_id'] = $this->requireWorkspaceId();

        $insertedId = $this->insert($payload, true);

        if (!$insertedId) {
            throw new \RuntimeException(
                'Unable to create customer portal contact.'
            );
        }

        return $this->getTenantCustomerById((int) $insertedId);
    }

    /**
     * Header search limited to the current Customer Support brand.
     *
     * @param int $brandId
     * @param string $term
     * @param int $limit
     * @return array
     */
    public function searchHeaderCustomers($brandId, $term, $limit = 8)
    {
        $db = \Config\CustomerSupport_Database::ci();

        return $db->table('cs_customers')
            ->select('id, customer_code, name, email')
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
                ->like('name', $term)
                ->orLike('email', $term)
                ->orLike('customer_code', $term)
            ->groupEnd()
            ->orderBy('name', 'ASC')
            ->limit((int) $limit)
            ->get()
            ->getResultArray();
    }

}