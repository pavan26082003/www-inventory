<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Optional CRM / website / channel intake. Sales never requires CRM.
 */
class SalesIntegrationService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesLeadService */
    protected $leads;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->leads = new SalesLeadService();
    }

    /**
     * Generic inbound opportunity/inquiry payload.
     * Expected keys: external_reference_id, buyer, requirement, estimated_value, products, assigned_salesperson, notes, source
     */
    public function ingestExternalInquiry(array $context, array $payload, string $idempotencyKey = ''): array
    {
        if ($idempotencyKey !== '' && $this->seen($context, $idempotencyKey)) {
            return $this->seen($context, $idempotencyKey);
        }
        $created = $this->leads->create($context, array(
            'company' => (string) ($payload['buyer'] ?? $payload['company'] ?? ''),
            'contact' => (string) ($payload['contact'] ?? $payload['buyer'] ?? ''),
            'product' => (string) ($payload['requirement'] ?? $payload['products'] ?? ''),
            'budget' => $payload['estimated_value'] ?? 0,
            'source' => (string) ($payload['source'] ?? 'API'),
            'notes' => (string) ($payload['notes'] ?? ''),
        ));
        if ($idempotencyKey !== '') {
            $this->storeIdempotency($context, $idempotencyKey, 'inquiry', (int) $created['numeric_id']);
        }
        if ($this->model->tableExists('sales_integration_outbox')) {
            $this->model->db()->table('sales_integration_outbox')->insert(array(
                'company_id' => max(1, $this->model->companyId($context)),
                'brand_id' => max(1, $this->model->brandId($context)),
                'event_type' => 'inquiry.ingested',
                'payload_json' => json_encode($payload),
                'status' => 'processed',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        return $created;
    }

    protected function seen(array $context, string $key): ?array
    {
        if (!$this->model->tableExists('sales_idempotency')) {
            return null;
        }
        $row = $this->model->db()->table('sales_idempotency')->where('idempotency_key', $key)->get()->getRowArray();
        if (!$row) {
            return null;
        }
        return json_decode((string) $row['response_json'], true) ?: array('replayed' => true);
    }

    protected function storeIdempotency(array $context, string $key, string $entity, int $entityId): void
    {
        if (!$this->model->tableExists('sales_idempotency')) {
            return;
        }
        $this->model->db()->table('sales_idempotency')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'idempotency_key' => $key,
            'entity_type' => $entity,
            'entity_id' => $entityId,
            'response_json' => json_encode(array('entity' => $entity, 'id' => $entityId)),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }
}
