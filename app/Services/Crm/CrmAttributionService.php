<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmCampaignModel;
use App\Models\Crm\CrmSourceModel;
use App\Models\Sales\SalesBaseModel;

/**
 * First-touch / Last-touch attribution (Phase 4) — no multi-touch engine.
 */
class CrmAttributionService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmCampaignSchema();
        $this->model = new SalesBaseModel();
    }

    /**
     * Record an attribution touch when campaign/source is set on a lead.
     */
    public function recordTouch(array $context, int $leadId, array $payload = array()): ?int
    {
        if ($leadId <= 0 || !$this->model->tableExists('crm_attribution_touches')) {
            return null;
        }
        $campaignId = (int) ($payload['campaign_id'] ?? 0) ?: null;
        $sourceId = (int) ($payload['source_id'] ?? 0) ?: null;
        $sourceName = trim((string) ($payload['source_name'] ?? $payload['source'] ?? ''));
        if (!$campaignId && !$sourceId && $sourceName === '') {
            return null;
        }
        $touchType = trim((string) ($payload['touch_type'] ?? 'manual'));
        if ($touchType === '') {
            $touchType = 'manual';
        }
        $data = array(
            'company_id' => $this->model->companyId($context),
            'brand_id' => $this->model->brandId($context),
            'lead_id' => $leadId,
            'campaign_id' => $campaignId,
            'source_id' => $sourceId,
            'source_name' => $sourceName !== '' ? $sourceName : null,
            'touch_type' => $touchType,
            'touched_at' => $payload['touched_at'] ?? date('Y-m-d H:i:s'),
            'metadata_json' => !empty($payload['meta']) ? json_encode($payload['meta']) : null,
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        $this->model->db()->table('crm_attribution_touches')->insert($data);
        return (int) $this->model->db()->insertID();
    }

    public function summaryForLead(array $context, int $leadId): array
    {
        $first = null;
        $last = null;
        if ($leadId > 0 && $this->model->tableExists('crm_attribution_touches')) {
            $b = $this->model->db()->table('crm_attribution_touches');
            $this->model->applyTenant($b, $context);
            $b->where('lead_id', $leadId)->orderBy('touched_at', 'ASC')->orderBy('id', 'ASC');
            $rows = $b->get()->getResultArray();
            if ($rows) {
                $first = $rows[0];
                $last = $rows[count($rows) - 1];
            }
        }
        // Fallback to lead row if no touch history
        if (!$first && $this->model->tableExists('sales_leads')) {
            $lead = $this->model->db()->table('sales_leads')->where('id', $leadId)->get()->getRowArray();
            if ($lead) {
                $first = $last = array(
                    'campaign_id' => $lead['campaign_id'] ?? null,
                    'source_id' => $lead['source_id'] ?? null,
                    'source_name' => $lead['source'] ?? null,
                );
            }
        }
        return array(
            'first_source' => $this->sourceLabel($context, $first),
            'first_campaign' => $this->campaignLabel($context, $first),
            'last_source' => $this->sourceLabel($context, $last),
            'last_campaign' => $this->campaignLabel($context, $last),
            'first_touch_at' => $first['touched_at'] ?? null,
            'last_touch_at' => $last['touched_at'] ?? null,
        );
    }

    protected function sourceLabel(array $context, ?array $touch): ?string
    {
        if (!$touch) {
            return null;
        }
        if (!empty($touch['source_name'])) {
            return (string) $touch['source_name'];
        }
        $sid = (int) ($touch['source_id'] ?? 0);
        if ($sid > 0 && $this->model->tableExists('crm_lead_sources')) {
            $s = $this->model->db()->table('crm_lead_sources')->where('id', $sid)->get()->getRowArray();
            if ($s) {
                return (string) ($s['name'] ?? $s['code'] ?? $sid);
            }
        }
        return null;
    }

    protected function campaignLabel(array $context, ?array $touch): ?string
    {
        if (!$touch) {
            return null;
        }
        $cid = (int) ($touch['campaign_id'] ?? 0);
        if ($cid <= 0) {
            return null;
        }
        $c = (new CrmCampaignModel())->findById($context, $cid);
        return $c ? (string) ($c['name'] ?? $c['campaign_no'] ?? $cid) : (string) $cid;
    }
}
