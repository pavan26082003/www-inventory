<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmTimelineModel;
use App\Services\Sales\SalesLeadService;

class CrmTimelineService
{
    /** @var CrmTimelineModel */
    protected $model;

    public function __construct()
    {
        $this->model = new CrmTimelineModel();
    }

    public function add(array $context, string $entityType, int $entityId, string $eventType, string $description, array $meta = array()): int
    {
        return $this->model->add($context, $entityType, $entityId, $eventType, $description, $meta);
    }

    public function list(array $context, string $entityType, int $entityId): array
    {
        $rows = $this->model->forEntity($context, $entityType, $entityId, 150);
        return array_map(function ($r) {
            return array(
                'id' => (int) ($r['id'] ?? 0),
                'when' => (string) ($r['created_at'] ?? ''),
                'event' => (string) ($r['event_type'] ?? ''),
                'detail' => (string) ($r['description'] ?? ''),
                'actor' => (string) ($r['actor_name'] ?? ''),
                'meta' => json_decode((string) ($r['meta_json'] ?? ''), true) ?: array(),
            );
        }, $rows);
    }

    /**
     * Resolve public or numeric entity refs to a DB primary key.
     * Lead: numeric id or lead_no (e.g. L-2026-0606). Opportunity: numeric or opp_no.
     *
     * @param int|string $ref
     */
    public function resolveEntityId(array $context, string $entityType, $ref): int
    {
        $raw = trim((string) $ref);
        if ($raw === '' || $entityType === '') {
            return 0;
        }

        if ($entityType === 'lead') {
            $row = (new SalesLeadService())->findByRef($context, $raw);
            return $row ? (int) $row['id'] : 0;
        }

        if ($entityType === 'opportunity' || $entityType === 'crm_opportunity') {
            $row = (new CrmOpportunityService())->resolve($context, $raw);
            return $row ? (int) $row['id'] : 0;
        }

        if ($entityType === 'handoff') {
            if (is_numeric($raw) && strpos($raw, '-') === false) {
                return (int) $raw;
            }
            if ($this->model->tableExists('crm_sales_handoffs')) {
                $b = $this->model->db()->table('crm_sales_handoffs');
                $this->model->applyTenant($b, $context);
                $b->where('handoff_no', $raw);
                $row = $b->get()->getRowArray();
                return $row ? (int) $row['id'] : 0;
            }
            return 0;
        }

        if ($entityType === 'account') {
            if (is_numeric($raw) && strpos($raw, '-') === false) {
                return (int) $raw;
            }
            if ($this->model->tableExists('sales_accounts')) {
                $b = $this->model->db()->table('sales_accounts');
                $this->model->applyTenant($b, $context);
                $b->groupStart()->where('account_no', $raw)->orWhere('id', (int) $raw)->groupEnd();
                $row = $b->get()->getRowArray();
                return $row ? (int) $row['id'] : 0;
            }
            return 0;
        }

        if (is_numeric($raw) && strpos($raw, '-') === false) {
            return (int) $raw;
        }
        return 0;
    }
}
