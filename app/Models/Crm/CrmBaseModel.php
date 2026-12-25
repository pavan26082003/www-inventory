<?php

namespace App\Models\Crm;

use App\Models\Sales\SalesBaseModel;

/**
 * CRM models share sales_db and tenant scoping.
 * PHP 7.4 compatible.
 */
class CrmBaseModel extends SalesBaseModel
{
    /** @var string */
    protected $table = '';

    public function tableName(): string
    {
        return $this->table;
    }

    public function applyCrmTenant($builder, array $context)
    {
        return $this->applyTenant($builder, $context);
    }

    public function listRows(array $context, array $filters = array(), int $limit = 100): array
    {
        if ($this->table === '' || !$this->tableExists($this->table)) {
            return array();
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        if (!empty($filters['status']) && $this->db->fieldExists('status', $this->table)) {
            $builder->where('status', $filters['status']);
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $likeCols = array();
            foreach (array('name', 'campaign_no', 'thread_no', 'contact_name', 'code', 'provider', 'title', 'label', 'display_name') as $col) {
                if ($this->db->fieldExists($col, $this->table)) {
                    $likeCols[] = $col;
                }
            }
            if ($likeCols) {
                $builder->groupStart();
                foreach ($likeCols as $i => $col) {
                    if ($i === 0) {
                        $builder->like($col, $q);
                    } else {
                        $builder->orLike($col, $q);
                    }
                }
                $builder->groupEnd();
            }
        }
        $builder->orderBy('id', 'DESC');
        $builder->limit(max(1, min(500, $limit)));
        return $builder->get()->getResultArray();
    }

    public function findById(array $context, int $id): ?array
    {
        if ($id <= 0 || $this->table === '' || !$this->tableExists($this->table)) {
            return null;
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('id', $id);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function insertRow(array $context, array $data): int
    {
        if ($this->table === '' || !$this->tableExists($this->table)) {
            throw new \RuntimeException('CRM table not installed: ' . $this->table);
        }
        try {
            (new \App\Services\Sales\SalesFactorTenantScopeService($this->db))->ensure();
        } catch (\Throwable $e) {
        }
        $data['company_id'] = $this->companyId($context);
        $data['brand_id'] = $this->brandId($context);
        // Strip client ownership; stamp via Phase 3 ownership resolver.
        unset($data['factor_brand_id'], $data['factor_branch_id']);
        $stampOpts = array();
        if (!empty($context['_ownership_parent']) && is_array($context['_ownership_parent'])) {
            $stampOpts['parent'] = $context['_ownership_parent'];
        }
        if (!empty($context['_ownership_payload']) && is_array($context['_ownership_payload'])) {
            $stampOpts['payload'] = $context['_ownership_payload'];
        }
        if (!empty($context['_shared_brand_record'])) {
            $stampOpts['shared'] = true;
        }
        $data = $this->stampFactorScope($data, $context, $this->table, $stampOpts);
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        // Drop factor_* keys when the table has not been migrated yet (stampFactorScope fails closed for operational).
        if (!$this->db->fieldExists('factor_brand_id', $this->table)) {
            unset($data['factor_brand_id']);
        }
        if (!$this->db->fieldExists('factor_branch_id', $this->table)) {
            unset($data['factor_branch_id']);
        }
        $this->db->table($this->table)->insert($data);
        return (int) $this->db->insertID();
    }

    public function updateRow(array $context, int $id, array $data): bool
    {
        if ($id <= 0 || $this->table === '' || !$this->tableExists($this->table)) {
            return false;
        }
        // Edits must not retarget brand/branch via another tab's scope.
        $data = (new \App\Services\Sales\SalesFactorOwnershipService())->stripOwnershipFromUpdate($data);
        $data['updated_at'] = date('Y-m-d H:i:s');
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        $builder->where('id', $id);
        return (bool) $builder->update($data);
    }
}
