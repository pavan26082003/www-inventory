<?php

namespace App\Models\Crm;

/**
 * Brand-level unattributed enquiry queue (no operational factor_branch_id).
 * PHP 7.4 compatible.
 */
class CrmInboundAttributionQueueModel extends CrmBaseModel
{
    /** @var string */
    protected $table = 'crm_inbound_attribution_queue';

    public function isReady(): bool
    {
        return $this->tableExists($this->table);
    }

    /**
     * Brand isolation only — queue has no factor_branch_id column.
     */
    public function applyBrandTenant($builder, array $context)
    {
        $companyId = $this->companyId($context);
        $brandId = $this->brandId($context);
        if ($companyId > 0 && $this->db->fieldExists('company_id', $this->table)) {
            $builder->where('company_id', $companyId);
        }
        if ($brandId > 0 && $this->db->fieldExists('brand_id', $this->table)) {
            $builder->where('brand_id', $brandId);
        }
        $factorBrand = strtoupper(trim((string) ($context['factor_brand_id'] ?? $context['brand_code'] ?? '')));
        if ($factorBrand === '') {
            $factorBrand = $this->factorBrandId($context);
        }
        if ($factorBrand !== '' && $this->db->fieldExists('factor_brand_id', $this->table)) {
            $builder->where('factor_brand_id', $factorBrand);
        }
        return $builder;
    }

    public function findByIdForBrand(array $context, int $id): ?array
    {
        if ($id <= 0 || !$this->isReady()) {
            return null;
        }
        $b = $this->db->table($this->table);
        $this->applyBrandTenant($b, $context);
        $b->where('id', $id);
        $row = $b->get()->getRowArray();
        return $row ?: null;
    }

    public function findExisting(string $factorBrand, int $connectionId, string $externalEventId): ?array
    {
        if (!$this->isReady() || $factorBrand === '' || $connectionId <= 0 || $externalEventId === '') {
            return null;
        }
        $row = $this->db->table($this->table)
            ->where('factor_brand_id', strtoupper($factorBrand))
            ->where('social_connection_id', $connectionId)
            ->where('external_event_id', mb_substr($externalEventId, 0, 120))
            ->get()->getRowArray();
        return $row ?: null;
    }
}
