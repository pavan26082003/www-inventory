<?php

namespace App\Models\CustomerSupport;

use CodeIgniter\Model;
use Config\CustomerSupport_Database;

/**
 * CustomerSupportBaseModel
 *
 * Base model for all Customer Support domain models.
 *
 * Customer Support data is stored in:
 *
 *     customer_support
 *
 * ERP identity/authentication remains in:
 *
 *     erp_db
 *
 * This base model provides one common database connection
 * for all Customer Support models.
 *
 * PHP 7.4+ compatible.
 */
abstract class CustomerSupportBaseModel extends Model
{
    /**
     * ------------------------------------------------------------------
     * Default model configuration
     * ------------------------------------------------------------------
     */

    protected $returnType = 'array';

    protected $useTimestamps = true;

    protected $createdField = 'created_at';

    protected $updatedField = 'updated_at';


    /**
     * ------------------------------------------------------------------
     * Constructor
     * ------------------------------------------------------------------
     *
     * Every Customer Support model extending this class will use
     * CustomerSupport_Database instead of the application's normal
     * ERP database connection.
     */
    public function __construct()
    {
        parent::__construct();

        $this->db = CustomerSupport_Database::ci();
    }


    /**
     * ------------------------------------------------------------------
     * Get Customer Support database connection
     * ------------------------------------------------------------------
     */
    public function customerSupportDb()
    {
        return $this->db;
    }


    /**
     * ------------------------------------------------------------------
     * Get current model table
     * ------------------------------------------------------------------
     */
    public function getModelTable(): string
    {
        return $this->table;
    }

    /**
     * CI Model created_at/updated_at must use the CS clock, not
     * App.php America/Chicago.
     *
     * @param int|null $userData
     * @return mixed
     */
    protected function setDate(?int $userData = null)
    {
        if ($userData === null) {
            return CustomerSupport_Database::now();
        }

        return parent::setDate($userData);
    }


    /**
     * ------------------------------------------------------------------
     * Check whether a record exists
     * ------------------------------------------------------------------
     */
    public function recordExists($id): bool
    {
        if ($id === null || $id === '') {
            return false;
        }

        return $this->builder()
            ->where($this->primaryKey, $id)
            ->countAllResults() > 0;
    }


    /**
     * ------------------------------------------------------------------
     * Get a record by primary key
     * ------------------------------------------------------------------
     */
    public function getRecordById($id): ?array
    {
        if ($id === null || $id === '') {
            return null;
        }

        $result = $this->builder()
            ->where($this->primaryKey, $id)
            ->get()
            ->getRowArray();

        return $result ?: null;
    }


    /**
     * ------------------------------------------------------------------
     * Normalize an ID
     * ------------------------------------------------------------------
     */
    protected function normalizeId($id): ?int
    {
        if ($id === null || $id === '') {
            return null;
        }

        return (int) $id;
    }


    /**
     * ------------------------------------------------------------------
     * Normalize a string
     * ------------------------------------------------------------------
     */
    protected function normalizeString($value): string
    {
        return trim((string) $value);
    }


    /**
     * ------------------------------------------------------------------
     * Current timestamp
     * ------------------------------------------------------------------
     */
    protected function currentTimestamp(): string
    {
        return date('Y-m-d H:i:s');
    }


    /**
     * ------------------------------------------------------------------
     * Get all records
     * ------------------------------------------------------------------
     */
    public function getAllRecords(
        ?int $limit = null,
        int $offset = 0
    ): array {
        $builder = $this->builder();

        if ($limit !== null) {
            $builder->limit(
                $limit,
                $offset
            );
        }

        return $builder
            ->get()
            ->getResultArray();
    }

    /**
     * Active Customer Support workspace id (cs_support_workspaces.id).
     * Preferred org scope after Build 51 — not support_brand_id.
     *
     * @return int
     */
    protected function requireWorkspaceId(): int
    {
        $workspaceId = (int) \App\Services\CustomerSupport\BrandContext::current()->getWorkspaceId();
        if ($workspaceId <= 0) {
            throw new \RuntimeException('No Customer Support workspace is currently selected.');
        }

        return $workspaceId;
    }

    /**
     * Optional current workspace id (0 when inactive).
     *
     * @return int
     */
    protected function currentWorkspaceId(): int
    {
        return (int) \App\Services\CustomerSupport\BrandContext::current()->getWorkspaceId();
    }

    /**
     * Map a legacy support_brand_id (or workspace id) to cs_support_workspaces.id.
     * Used while callers still pass BrandContext::getBrandId().
     *
     * @param mixed $supportBrandOrWorkspaceId
     * @return int
     */
    protected function resolveWorkspaceId($supportBrandOrWorkspaceId): int
    {
        $key = (int) $supportBrandOrWorkspaceId;
        if ($key <= 0) {
            return 0;
        }

        $ctx = \App\Services\CustomerSupport\BrandContext::current();
        $ctxWs = (int) $ctx->getWorkspaceId();
        $ctxBrand = (int) $ctx->getBrandId();
        if ($ctxWs > 0 && ($ctxBrand === $key || $ctxWs === $key)) {
            return $ctxWs;
        }

        static $map = array();
        if (isset($map['sb_' . $key])) {
            return $map['sb_' . $key];
        }
        if (isset($map['ws_' . $key])) {
            return $map['ws_' . $key];
        }

        $byId = $this->db->table('cs_support_workspaces')
            ->select('id')
            ->where('id', $key)
            ->where('deleted_at', null)
            ->get()
            ->getRowArray();
        if ($byId && !empty($byId['id'])) {
            $map['ws_' . $key] = (int) $byId['id'];
            return $map['ws_' . $key];
        }

        // Archive-only fallback for pre–Build 52 numeric desk keys.
        if ($this->db->tableExists('cs_org_legacy_support_brand_archive')) {
            $archived = $this->db->table('cs_org_legacy_support_brand_archive')
                ->select('workspace_id')
                ->where('table_name', 'cs_support_workspaces')
                ->where('support_brand_id', $key)
                ->where('workspace_id IS NOT NULL', null, false)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if ($archived && !empty($archived['workspace_id'])) {
                $map['sb_' . $key] = (int) $archived['workspace_id'];
                return $map['sb_' . $key];
            }
        }

        return 0;
    }

    /**
     * Apply workspace ownership boundary on a query builder.
     *
     * @param object $builder
     * @param string $column Fully-qualified or bare column (default workspace_id)
     * @param mixed  $orgKey Optional legacy support_brand_id / workspace id
     * @return object
     */
    protected function applyWorkspaceScope($builder, string $column = 'workspace_id', $orgKey = null)
    {
        $workspaceId = $orgKey === null
            ? $this->requireWorkspaceId()
            : $this->resolveWorkspaceId($orgKey);
        if ($workspaceId <= 0) {
            throw new \RuntimeException('Unable to resolve Customer Support workspace for query scope.');
        }
        $builder->where($column, $workspaceId);

        return $builder;
    }

    /**
     * Dual-write payload keys for org isolation during Build 51 cutover.
     * After contract DROP of support_brand_id, only workspace_id remains.
     *
     * @param mixed $orgKey Optional legacy key from caller
     * @return array
     */
    protected function orgWriteFields($orgKey = null): array
    {
        $workspaceId = $orgKey === null
            ? $this->requireWorkspaceId()
            : $this->resolveWorkspaceId($orgKey);
        $fields = array('workspace_id' => $workspaceId);

        // support_brand_id retired from active writes (Build 51 contract)

        $brandCode = \App\Services\CustomerSupport\BrandContext::current()->getFactorBrandCode();
        if ($brandCode !== '' && $this->db->fieldExists('brand_id', $this->table)) {
            $fields['brand_id'] = $brandCode;
        }

        return $fields;
    }
}