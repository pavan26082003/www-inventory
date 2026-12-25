<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * CustomerCompanyModel
 *
 * Tenant-aware model for:
 *
 *     cs_customer_companies
 *
 * Every operation is restricted to the currently
 * resolved Customer Support tenant.
 *
 * PHP 7.4.33 compatible.
 */
class CustomerCompanyModel extends CustomerSupportBaseModel
{
    /**
     * Database table.
     */
    protected $table = 'cs_customer_companies';

    /**
     * Primary key.
     */
    protected $primaryKey = 'id';

    /**
     * Return records as arrays.
     */
    protected $returnType = 'array';

    /**
     * Allowed fields.
     */
    protected $allowedFields = array(
        'factor_brand_id',
        'company_code',
        'name',
        'email',
        'phone',
        'website',
        'address',
        'status',
        'created_by_id',
        'updated_by_id'
    );

    /**
     * Soft delete.
     */
    protected $useSoftDeletes = true;

    protected $deletedField = 'deleted_at';
    /**
     * Constructor.
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Get current brand ID.
     *
     * @return int|null
     */
    public function getCurrentBrandId()
    {
        $brandId =
            BrandContext::current()->getBrandId();

        if (!$brandId) {
            return null;
        }

        return (int) $brandId;
    }

    /**
     * Add tenant filter to a query builder.
     *
     * @param object $builder
     * @return object
     */
    protected function applyTenantFilter($builder)
    {
        $brandId = $this->getCurrentBrandId();
        if (!$brandId) {
            throw new \RuntimeException(
                'No Customer Support brand is currently selected.'
            );
        }

        return $builder->where('workspace_id',
            (int) $brandId
        );
    }

    /**
     * Get all companies belonging to the
     * current Customer Support tenant.
     *
     * @param int|null $limit
     * @param int $offset
     * @return array
     */
    public function getTenantCompanies(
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
     * Get a company by ID within the current tenant.
     *
     * @param int $id
     * @return array|null
     */
    public function getTenantCompanyById($id)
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
     * Find a company by company code
     * within the current tenant.
     *
     * @param string $companyCode
     * @return array|null
     */
    public function findByCompanyCode(
        $companyCode
    ) {
        $companyCode =
            trim((string) $companyCode);

        if ($companyCode === '') {
            return null;
        }

        $builder = $this->builder();

        $this->applyTenantFilter(
            $builder
        );

        $result = $builder
            ->where(
                'company_code',
                $companyCode
            )
            ->get()
            ->getRowArray();

        return $result ?: null;
    }

    /**
     * Create a company inside the current brand.
     *
     * brand_id is determined server-side.
     * The caller cannot override brand_id.
     *
     * @param array $data
     * @return int
     */
    public function createCompany(array $data)
    {
        $brandId =
            $this->getCurrentBrandId();

        $companyCode =
            isset($data['company_code'])
                ? trim(
                    (string) $data['company_code']
                )
                : '';

        $name =
            isset($data['name'])
                ? trim(
                    (string) $data['name']
                )
                : '';

        if ($companyCode === '') {
            throw new \InvalidArgumentException(
                'Company code is required.'
            );
        }

        if ($name === '') {
            throw new \InvalidArgumentException(
                'Company name is required.'
            );
        }

        /*
         * Prevent duplicate company code
         * inside the current tenant.
         */
        $existing =
            $this->findByCompanyCode(
                $companyCode
            );

        if ($existing) {
            throw new \RuntimeException(
                'Company code already exists in the current brand.'
            );
        }

        /*
         * Never accept brand_id from the request.
         */
        $insertData = array(
            'workspace_id' => $this->resolveWorkspaceId($brandId),

            'company_code' => $companyCode,

            'name' => $name,

            'email' =>
                isset($data['email'])
                    ? trim(
                        (string) $data['email']
                    )
                    : null,

            'phone' =>
                isset($data['phone'])
                    ? trim(
                        (string) $data['phone']
                    )
                    : null,

            'website' =>
                isset($data['website'])
                    ? trim(
                        (string) $data['website']
                    )
                    : null,

            'address' =>
                isset($data['address'])
                    ? trim(
                        (string) $data['address']
                    )
                    : null,

            'status' =>
                isset($data['status'])
                    ? trim(
                        (string) $data['status']
                    )
                    : 'Active',

            'created_by_id' =>
                isset($data['created_by_id'])
                    ? $data['created_by_id']
                    : null,

            'updated_by_id' =>
                isset($data['updated_by_id'])
                    ? $data['updated_by_id']
                    : null
        );

        $insertedId =
            $this->insert(
                $insertData,
                true
            );

        if (!$insertedId) {
            throw new \RuntimeException(
                'Unable to create customer company.'
            );
        }

        return (int) $insertedId;
    }

    /**
     * Update a company within the current brand.
     *
     * brand_id cannot be changed through this method.
     *
     * @param int $id
     * @param array $data
     * @return bool
     */
    public function updateCompany(
        $id,
        array $data
    ) {
        $id = (int) $id;

        if ($id <= 0) {
            return false;
        }

        /*
         * Verify ownership before updating.
         */
        $company =
            $this->getTenantCompanyById(
                $id
            );

        if (!$company) {
            return false;
        }

        /*
         * Never allow these fields to be
         * changed through normal update.
         */
        unset(
            $data['id'],
            $data['support_brand_id'],
            $data['created_at'],
            $data['updated_at'],
            $data['deleted_at']
        );

        /*
         * Only allow known editable fields.
         */
        $editableFields = array(
            'company_code',
            'name',
            'email',
            'phone',
            'website',
            'address',
            'status',
            'updated_by_id'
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

        if (isset($updateData['company_code'])) {

            $updateData['company_code'] =
                trim(
                    (string)
                    $updateData['company_code']
                );

            if (
                $updateData['company_code'] === ''
            ) {
                throw new \InvalidArgumentException(
                    'Company code cannot be empty.'
                );
            }

            $existing =
                $this->findByCompanyCode(
                    $updateData['company_code']
                );

            if (
                $existing &&
                (int) $existing['id'] !== $id
            ) {
                throw new \RuntimeException(
                    'Company code already exists in the current tenant.'
                );
            }
        }

        if (isset($updateData['name'])) {

            $updateData['name'] =
                trim(
                    (string)
                    $updateData['name']
                );

            if (
                $updateData['name'] === ''
            ) {
                throw new \InvalidArgumentException(
                    'Company name cannot be empty.'
                );
            }
        }

        if (empty($updateData)) {
            return true;
        }

        /*
         * Explicit tenant filter.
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
     * Soft-delete a company within the current tenant.
     *
     * @param int $id
     * @return bool
     */
    public function deleteCompany($id)
    {
        $id = (int) $id;

        if ($id <= 0) {
            return false;
        }

        $company =
            $this->getTenantCompanyById(
                $id
            );

        if (!$company) {
            return false;
        }

        $dependents = $this->countDependents($id);
        if (
            $dependents['customers'] > 0
            || $dependents['tickets'] > 0
            || $dependents['portal_identities'] > 0
        ) {
            throw new \RuntimeException(
                'This company cannot be deleted while customers, tickets, or portal identities still use it.'
            );
        }

        /*
         * Only delete a record belonging
         * to the current brand.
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
                array(
                    'deleted_at' =>
                        date(
                            'Y-m-d H:i:s'
                        ),
                    'status' => 'Inactive'
                )
            );
    }

    /**
     * Related rows that still use this company inside the support brand.
     *
     * @param int $companyId
     * @return array
     */
    public function countDependents($companyId)
    {
        $companyId = (int) $companyId;
        $brandId = (int) $this->getCurrentBrandId();

        return array(
            'customers' => $this->countRelated('cs_customers', $brandId, $companyId),
            'tickets' => $this->countRelated('cs_tickets', $brandId, $companyId),
            'portal_identities' => $this->countRelated('cs_customer_portal_identities', $brandId, $companyId)
        );
    }

    /**
     * @param string $table
     * @param int $brandId
     * @param int $companyId
     * @return int
     */
    protected function countRelated($table, $brandId, $companyId)
    {
        if ($companyId <= 0 || $brandId <= 0 || !$this->db->tableExists($table)) {
            return 0;
        }

        return (int) $this->db->table($table)
            ->where('workspace_id', $this->resolveWorkspaceId($brandId))
            ->where('customer_company_id', $companyId)
            ->where('deleted_at', null)
            ->countAllResults();
    }

    /**
     * Count companies in current tenant.
     *
     * @return int
     */
    public function countTenantCompanies()
    {
        $builder = $this->builder();

        $this->applyTenantFilter(
            $builder
        );

        return (int)
            $builder->countAllResults();
    }

    /**
     * Check whether a company belongs
     * to the current tenant.
     *
     * @param int $id
     * @return bool
     */
    public function belongsToCurrentTenant(
        $id
    ) {
        return $this->getTenantCompanyById(
            $id
        ) !== null;
    }

    /**
     * Find a customer company by authoritative E-Factor brand ID
     * inside the current support workspace.
     */
    public function findByFactorBrandId($factorBrandId)
    {
        $factorBrandId = (int) $factorBrandId;

        if ($factorBrandId <= 0) {
            return null;
        }

        $builder = $this->builder();

        $this->applyTenantFilter($builder);

        $row = $builder
            ->where('factor_brand_id', $factorBrandId)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    /**
     * Find exactly one active company by name in the current support workspace.
     * Used only as a safe migration/adoption helper for pre-Build-10 data.
     */
    public function findSingleByExactName($name)
    {
        $name = trim((string) $name);

        if ($name === '') {
            return null;
        }

        $builder = $this->builder();
        $this->applyTenantFilter($builder);

        $rows = $builder
            ->where('name', $name)
            ->where('deleted_at', null)
            ->limit(2)
            ->get()
            ->getResultArray();

        return count($rows) === 1
            ? $rows[0]
            : null;
    }

    /**
     * Create, adopt, or refresh the customer-company row that represents an
     * E-Factor brand inside the central support workspace.
     *
     * IMPORTANT: cs_customer_companies.workspace_id remains the SUPPORT brand.
     * factor_brand_id is the OUTSIDE CUSTOMER company's E-Factor brand ID.
     */
    public function syncFromFactorBrand(array $brand, $actorId = null)
    {
        $factorBrandId = isset($brand['id'])
            ? (int) $brand['id']
            : 0;

        $name = isset($brand['name'])
            ? trim((string) $brand['name'])
            : '';

        if ($factorBrandId <= 0 || $name === '') {
            throw new \InvalidArgumentException(
                'Valid E-Factor brand data is required.'
            );
        }

        $supportBrandId = $this->getCurrentBrandId();

        if (!$supportBrandId) {
            throw new \RuntimeException(
                'Customer Support workspace brand is not resolved.'
            );
        }

        $company = $this->findByFactorBrandId($factorBrandId);

        if (!$company) {
            $companyCode = 'EF-BRAND-' . $factorBrandId;
            $company = $this->findByCompanyCode($companyCode);

            if (!$company) {
                $company = $this->findSingleByExactName($name);
            }
        }

        $payload = array(
            'factor_brand_id' => $factorBrandId,
            'name' => $name,
            'email' => isset($brand['contact_email'])
                ? trim((string) $brand['contact_email'])
                : null,
            'website' => isset($brand['website_url'])
                ? trim((string) $brand['website_url'])
                : null,
            'address' => isset($brand['headquarters_location'])
                ? trim((string) $brand['headquarters_location'])
                : null,
            'status' => 'Active',
            'updated_by_id' => $actorId !== null
                ? (string) $actorId
                : null,
            'deleted_at' => null
        );

        if ($company) {
            $updated = $this->builder()
                ->where('id', (int) $company['id'])
                ->where('workspace_id', (int) $supportBrandId)
                ->update($payload);

            if (!$updated) {
                throw new \RuntimeException(
                    'Unable to synchronize customer company.'
                );
            }

            return $this->getTenantCompanyById((int) $company['id']);
        }

        $payload['workspace_id'] = $this->resolveWorkspaceId($supportBrandId);
        $payload['company_code'] = 'EF-BRAND-' . $factorBrandId;
        $payload['created_by_id'] = $actorId !== null
            ? (string) $actorId
            : null;

        $insertedId = $this->insert($payload, true);

        if (!$insertedId) {
            throw new \RuntimeException(
                'Unable to create customer company from E-Factor brand.'
            );
        }

        return $this->getTenantCompanyById((int) $insertedId);
    }

    /**
     * Insert one local company for a verified external factor brand.
     * Does not adopt an unlinked company by name or company code.
     *
     * @param int $factorBrandId
     * @param string $companyName
     * @return int
     */
    public function createVerifiedFactorCompany($factorBrandId, $companyName)
    {
        $factorBrandId = (int) $factorBrandId;
        $companyName = trim((string) $companyName);
        if ($factorBrandId <= 0 || $companyName === '') {
            throw new \InvalidArgumentException('A verified company is required.');
        }
        if (strlen($companyName) > 255) {
            $companyName = substr($companyName, 0, 255);
        }

        $supportBrandId = (int) $this->getCurrentBrandId();
        if ($supportBrandId <= 0) {
            throw new \RuntimeException('Customer Support workspace brand is not resolved.');
        }

        $this->db->transBegin();
        try {
            $rows = $this->db->query(
                'SELECT id, status, deleted_at FROM cs_customer_companies WHERE support_brand_id = ? AND factor_brand_id = ? FOR UPDATE',
                array($supportBrandId, $factorBrandId)
            )->getResultArray();
            $activeId = 0;
            $activeCount = 0;
            foreach ($rows as $row) {
                $deleted = isset($row['deleted_at']) ? trim((string) $row['deleted_at']) : '';
                if ((isset($row['status']) ? (string) $row['status'] : '') === 'Active' && $deleted === '') {
                    $activeCount++;
                    $activeId = (int) $row['id'];
                }
            }
            if ($activeCount > 1) {
                $this->db->transRollback();
                throw new \RuntimeException('CUSTOMER_CONTEXT_AMBIGUOUS');
            }
            if ($activeCount === 1) {
                $this->db->transCommit();
                return $activeId;
            }

            $code = 'CS-FB-' . $factorBrandId;
            $codeRows = $this->db->query(
                'SELECT id FROM cs_customer_companies WHERE support_brand_id = ? AND company_code = ? FOR UPDATE',
                array($supportBrandId, $code)
            )->getResultArray();
            if (count($codeRows) > 0) {
                $this->db->transRollback();
                throw new \RuntimeException('CUSTOMER_CONTEXT_AMBIGUOUS');
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('cs_customer_companies')->insert(array(
                'support_brand_id' => $supportBrandId,
                'factor_brand_id' => $factorBrandId,
                'company_code' => $code,
                'name' => $companyName,
                'status' => 'Active',
                'created_at' => $now,
                'updated_at' => $now
            ));
            $id = (int) $this->db->insertID();
            if ($id <= 0 || $this->db->transStatus() === false) {
                $this->db->transRollback();
                throw new \RuntimeException('Unable to create the verified customer company.');
            }
            $this->db->transCommit();
            return $id;
        } catch (\Throwable $e) {
            if ($this->db->transStatus() !== false) {
                $this->db->transRollback();
            }
            if ($e->getMessage() === 'CUSTOMER_CONTEXT_AMBIGUOUS') {
                throw $e;
            }
            $again = $this->db->table('cs_customer_companies')
                ->where('workspace_id', $supportBrandId)
                ->where('factor_brand_id', $factorBrandId)
                ->where('status', 'Active')
                ->where('deleted_at', null)
                ->get()
                ->getResultArray();
            if (count($again) === 1) {
                return (int) $again[0]['id'];
            }
            throw $e;
        }
    }

}