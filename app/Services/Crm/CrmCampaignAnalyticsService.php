<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmCampaignModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesLeadService;

/**
 * Centralized campaign metric aggregation (Phase 4).
 * Pipeline vs CRM Won vs Sales Deal values are labeled separately — never confuse Won with Revenue.
 */
class CrmCampaignAnalyticsService
{
    /** @var CrmCampaignModel */
    protected $model;

    /** @var array */
    protected $repairingInstagram = array();

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmCampaignSchema();
        $this->model = new CrmCampaignModel();
    }

    public function enrichListRow(array $context, array $row): array
    {
        $id = (int) ($row['id'] ?? 0);
        $m = $this->computeMetrics($context, $id);
        $spend = (float) ($row['actual_spend'] ?? 0);
        $dto = $this->toBaseDto($row);
        return array_merge($dto, array(
            'leads' => $m['leads'],
            'qualified_leads' => $m['qualified_leads'],
            'crm_opportunities' => $m['crm_opportunities'],
            'won_opportunities' => $m['won_opportunities'],
            'pipeline_value' => $m['pipeline_value'],
            'won_crm_value' => $m['won_crm_value'],
            'sales_deal_value' => $m['sales_deal_value'],
            'confirmed_sales_value' => $m['confirmed_sales_value'],
            'cpl' => $m['cpl'],
            'conversion_pct' => $m['lead_to_won_rate'],
            'roi_pct' => $m['roi_pct'],
            'crm_won_return_ratio' => $m['crm_won_return_ratio'],
        ));
    }

    public function summary(array $context, int $campaignId): array
    {
        $row = $this->model->findById($context, $campaignId);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        $row = $this->repairInstagramIfNeeded($context, $row);
        $m = $this->computeMetrics($context, $campaignId);
        $dto = $this->toBaseDto($row);
        $dto['metrics'] = $m;
        $dto['kpis'] = array(
            'leads' => $m['leads'],
            'qualified' => $m['qualified_leads'],
            'crm_opportunities' => $m['crm_opportunities'],
            'won' => $m['won_opportunities'],
            'pipeline_value' => $m['pipeline_value'],
            'won_crm_value' => $m['won_crm_value'],
            'sales_deal_value' => $m['sales_deal_value'],
            'confirmed_sales_value' => $m['confirmed_sales_value'],
            'confirmed_sales_available' => $m['confirmed_sales_available'],
            'cpl' => $m['cpl'],
            'lead_to_qualified_rate' => $m['lead_to_qualified_rate'],
            'qualified_to_opportunity_rate' => $m['qualified_to_opportunity_rate'],
            'opportunity_to_won_rate' => $m['opportunity_to_won_rate'],
            'lead_to_won_rate' => $m['lead_to_won_rate'],
            'roi_pct' => $m['roi_pct'],
            'crm_won_return_ratio' => $m['crm_won_return_ratio'],
        );
        return $dto;
    }

    public function leads(array $context, int $campaignId, array $filters = array()): array
    {
        $this->assertCampaign($context, $campaignId);
        if (!$this->model->tableExists('sales_leads') || !$this->model->db()->fieldExists('campaign_id', 'sales_leads')) {
            return array('items' => array(), 'total' => 0);
        }
        $b = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($b, $context);
        $b->where('campaign_id', $campaignId);
        if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
            $b->groupStart()->where('origin_module', 'crm')->orWhere('origin_module', '')->orWhere('origin_module IS NULL', null, false)->groupEnd();
        }
        if (!empty($filters['status'])) {
            $b->where('status', $filters['status']);
        }
        if (!empty($filters['owner_user_id'])) {
            $b->where('owner_user_id', (int) $filters['owner_user_id']);
        }
        if (!empty($filters['date_from'])) {
            $b->where('created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $b->where('created_at <=', $filters['date_to'] . ' 23:59:59');
        }
        $b->orderBy('id', 'DESC')->limit(200);
        $rows = $b->get()->getResultArray();
        $leadSvc = new SalesLeadService();
        $items = array();
        foreach ($rows as $row) {
            $dto = $leadSvc->enrichCrmLeadDto($context, $leadSvc->toInquiry($row), false);
            $oppId = (int) ($row['crm_opportunity_id'] ?? 0);
            $opp = null;
            $handoff = null;
            if ($oppId > 0 && $this->model->tableExists('crm_opportunities')) {
                $opp = $this->model->db()->table('crm_opportunities')->where('id', $oppId)->get()->getRowArray();
            }
            if ($opp && $this->model->tableExists('crm_sales_handoffs')) {
                $handoff = $this->model->db()->table('crm_sales_handoffs')
                    ->where('opportunity_id', (int) $opp['id'])->orderBy('id', 'DESC')->get()->getRowArray();
            }
            $won = $opp && (strcasecmp((string) ($opp['status'] ?? ''), 'Won') === 0 || strcasecmp((string) ($opp['stage'] ?? ''), 'Won') === 0);
            $salesRef = $handoff ? trim((string) ($handoff['sales_record_ref'] ?? '')) : '';
            $items[] = array_merge($dto, array(
                'qualified' => $this->isQualifiedLead($row),
                'crm_opportunity' => $opp ? array(
                    'id' => (string) ($opp['opp_no'] ?? $opp['id']),
                    'numeric_id' => (int) $opp['id'],
                    'stage' => (string) ($opp['stage'] ?? ''),
                    'status' => (string) ($opp['status'] ?? ''),
                    'value' => (float) ($opp['expected_value'] ?? $opp['won_value'] ?? 0),
                ) : null,
                'won' => $won,
                'handoff_status' => $handoff ? (string) ($handoff['status'] ?? '') : null,
                'sales_record_ref' => $salesRef !== '' ? $salesRef : null,
                'open_in_sales' => $salesRef !== '' ? '#sales/opportunities/' . rawurlencode($salesRef) : null,
            ));
        }
        if (!empty($filters['qualified'])) {
            $want = strtolower((string) $filters['qualified']);
            $items = array_values(array_filter($items, function ($i) use ($want) {
                $q = !empty($i['qualified']);
                if ($want === 'yes' || $want === '1' || $want === 'true') {
                    return $q;
                }
                if ($want === 'no' || $want === '0' || $want === 'false') {
                    return !$q;
                }
                return true;
            }));
        }
        if (!empty($filters['won'])) {
            $want = strtolower((string) $filters['won']);
            $items = array_values(array_filter($items, function ($i) use ($want) {
                $w = !empty($i['won']);
                if ($want === 'yes' || $want === '1') {
                    return $w;
                }
                if ($want === 'no' || $want === '0') {
                    return !$w;
                }
                return true;
            }));
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function funnel(array $context, int $campaignId): array
    {
        $m = $this->computeMetrics($context, $campaignId);
        return array(
            'stages' => array(
                array('key' => 'leads', 'label' => 'Leads', 'count' => $m['leads']),
                array('key' => 'qualified', 'label' => 'Qualified Leads', 'count' => $m['qualified_leads']),
                array('key' => 'opportunities', 'label' => 'CRM Opportunities', 'count' => $m['crm_opportunities']),
                array('key' => 'won', 'label' => 'Won CRM Opportunities', 'count' => $m['won_opportunities']),
                array('key' => 'handoffs_accepted', 'label' => 'Accepted Sales Handoffs', 'count' => $m['accepted_handoffs']),
            ),
            'rates' => array(
                'lead_to_qualified_rate' => $m['lead_to_qualified_rate'],
                'qualified_to_opportunity_rate' => $m['qualified_to_opportunity_rate'],
                'opportunity_to_won_rate' => $m['opportunity_to_won_rate'],
                'lead_to_won_rate' => $m['lead_to_won_rate'],
            ),
            'sales_stage' => array(
                'accepted_handoffs' => $m['accepted_handoffs'],
                'sales_deal_value' => $m['sales_deal_value'],
                'confirmed_sales_value' => $m['confirmed_sales_value'],
                'confirmed_sales_available' => $m['confirmed_sales_available'],
            ),
        );
    }

    public function revenue(array $context, int $campaignId): array
    {
        $m = $this->computeMetrics($context, $campaignId);
        $opps = $this->opportunityRows($context, $campaignId);
        $byProduct = array();
        $byTerritory = array();
        $pipeline = array();
        $won = array();
        $handoffs = array();
        $sales = array();
        foreach ($opps as $o) {
            $val = (float) ($o['expected_value'] ?? 0);
            $wonVal = (float) ($o['won_value'] ?? $val);
            $isWon = strcasecmp((string) ($o['status'] ?? ''), 'Won') === 0 || strcasecmp((string) ($o['stage'] ?? ''), 'Won') === 0;
            $isLost = strcasecmp((string) ($o['status'] ?? ''), 'Lost') === 0;
            $product = (string) ($o['product'] ?? '—');
            $terr = (string) ($o['territory'] ?? '—');
            if (!$isWon && !$isLost) {
                $pipeline[] = array(
                    'id' => (string) ($o['opp_no'] ?? $o['id']),
                    'name' => (string) ($o['name'] ?? ''),
                    'stage' => (string) ($o['stage'] ?? ''),
                    'value' => $val,
                );
                $byProduct[$product] = ($byProduct[$product] ?? 0) + $val;
                $byTerritory[$terr] = ($byTerritory[$terr] ?? 0) + $val;
            }
            if ($isWon) {
                $won[] = array(
                    'id' => (string) ($o['opp_no'] ?? $o['id']),
                    'name' => (string) ($o['name'] ?? ''),
                    'value' => $wonVal,
                );
            }
            if ($this->model->tableExists('crm_sales_handoffs')) {
                $h = $this->model->db()->table('crm_sales_handoffs')
                    ->where('opportunity_id', (int) $o['id'])->orderBy('id', 'DESC')->get()->getRowArray();
                if ($h) {
                    $ref = trim((string) ($h['sales_record_ref'] ?? ''));
                    $handoffs[] = array(
                        'handoff_no' => (string) ($h['handoff_no'] ?? ''),
                        'status' => (string) ($h['status'] ?? ''),
                        'final_value' => (float) ($h['final_value'] ?? 0),
                        'sales_record_ref' => $ref !== '' ? $ref : null,
                        'open_in_sales' => $ref !== '' ? '#sales/opportunities/' . rawurlencode($ref) : null,
                    );
                    if ($ref !== '' && $this->model->tableExists('sales_deals')) {
                        $deal = $this->model->db()->table('sales_deals')->where('deal_no', $ref)->get()->getRowArray();
                        if ($deal) {
                            $sales[] = array(
                                'id' => (string) ($deal['deal_no'] ?? ''),
                                'name' => (string) ($deal['name'] ?? ''),
                                'amount' => (float) ($deal['amount'] ?? 0),
                                'status' => (string) ($deal['status'] ?? ''),
                            );
                        }
                    }
                }
            }
        }
        return array(
            'labels' => array(
                'pipeline_value' => 'Open Pipeline',
                'expected_pipeline_value' => 'Expected Pipeline',
                'won_crm_value' => 'CRM Won Value',
                'accepted_handoff_value' => 'Accepted Handoff Value',
                'sales_deal_value' => 'Sales Deal Value',
                'confirmed_sales_value' => 'Confirmed Revenue',
            ),
            'totals' => array(
                'pipeline_value' => $m['pipeline_value'],
                'expected_pipeline_value' => $m['expected_pipeline_value'],
                'won_crm_value' => $m['won_crm_value'],
                'accepted_handoff_value' => $m['accepted_handoff_value'],
                'sales_deal_value' => $m['sales_deal_value'],
                'confirmed_sales_value' => $m['confirmed_sales_value'],
                'confirmed_sales_available' => $m['confirmed_sales_available'],
                'confirmed_sales_note' => $m['confirmed_sales_available']
                    ? null
                    : 'Not available from current Sales integration',
            ),
            'pipeline_by_opportunity' => $pipeline,
            'won_crm_opportunities' => $won,
            'linked_handoffs' => $handoffs,
            'linked_sales_records' => $sales,
            'value_by_product' => $this->mapToPairs($byProduct),
            'value_by_territory' => $this->mapToPairs($byTerritory),
        );
    }

    public function attribution(array $context, int $campaignId): array
    {
        $this->assertCampaign($context, $campaignId);
        $leadList = $this->leads($context, $campaignId, array());
        $attr = new CrmAttributionService();
        $items = array();
        foreach ($leadList['items'] as $lead) {
            $leadId = (int) ($lead['numeric_id'] ?? 0);
            $touches = $attr->summaryForLead($context, $leadId);
            $items[] = array(
                'lead_id' => $lead['id'] ?? null,
                'lead_name' => $lead['contact'] ?? null,
                'company' => $lead['company'] ?? null,
                'first_source' => $touches['first_source'] ?? ($lead['source'] ?? null),
                'first_campaign' => $touches['first_campaign'] ?? null,
                'last_source' => $touches['last_source'] ?? ($lead['source'] ?? null),
                'last_campaign' => $touches['last_campaign'] ?? null,
                'crm_opportunity' => $lead['crm_opportunity']['id'] ?? null,
                'opportunity_value' => $lead['crm_opportunity']['value'] ?? null,
                'won' => !empty($lead['won']),
                'handoff_status' => $lead['handoff_status'] ?? null,
                'sales_value' => null,
                'sales_record_ref' => $lead['sales_record_ref'] ?? null,
            );
        }
        return array('items' => $items, 'total' => count($items), 'mode' => 'first_touch_last_touch');
    }

    public function performance(array $context, int $campaignId): array
    {
        return array('metrics' => $this->computeMetrics($context, $campaignId));
    }

    public function computeMetrics(array $context, int $campaignId): array
    {
        $row = $this->assertCampaign($context, $campaignId);
        $spend = (float) ($row['actual_spend'] ?? 0);

        $leads = 0;
        $qualified = 0;
        $scoreSum = 0;
        $leadIds = array();
        if ($this->model->tableExists('sales_leads') && $this->model->db()->fieldExists('campaign_id', 'sales_leads')) {
            $b = $this->model->db()->table('sales_leads');
            $this->model->applyTenant($b, $context);
            $b->where('campaign_id', $campaignId);
            $rows = $b->get()->getResultArray();
            $leads = count($rows);
            foreach ($rows as $r) {
                $leadIds[] = (int) $r['id'];
                if ($this->isQualifiedLead($r)) {
                    $qualified++;
                }
                $scoreSum += (int) ($r['score'] ?? 0);
            }
        }

        $opps = $this->opportunityRows($context, $campaignId);
        $oppCount = count($opps);
        $wonCount = 0;
        $pipeline = 0.0;
        $expected = 0.0;
        $wonValue = 0.0;
        $cycleDays = array();
        $acceptedHandoffs = 0;
        $acceptedHandoffValue = 0.0;
        $salesDealValue = 0.0;
        $seenDeals = array();

        foreach ($opps as $o) {
            $isWon = strcasecmp((string) ($o['status'] ?? ''), 'Won') === 0 || strcasecmp((string) ($o['stage'] ?? ''), 'Won') === 0;
            $isLost = strcasecmp((string) ($o['status'] ?? ''), 'Lost') === 0;
            $val = (float) ($o['expected_value'] ?? 0);
            $wv = (float) ($o['won_value'] ?? $val);
            $prob = max(0, min(100, (int) ($o['probability'] ?? 0)));
            if ($isWon) {
                $wonCount++;
                $wonValue += $wv;
                if (!empty($o['created_at']) && !empty($o['won_at'])) {
                    $cycleDays[] = max(0, (strtotime($o['won_at']) - strtotime($o['created_at'])) / 86400);
                }
            } elseif (!$isLost) {
                $pipeline += $val;
                $expected += $val * ($prob / 100);
            }
            if ($this->model->tableExists('crm_sales_handoffs')) {
                $h = $this->model->db()->table('crm_sales_handoffs')
                    ->where('opportunity_id', (int) $o['id'])->orderBy('id', 'DESC')->get()->getRowArray();
                if ($h && in_array(strtolower((string) ($h['status'] ?? '')), array('accepted', 'completed', 'processing'), true)) {
                    $acceptedHandoffs++;
                    $acceptedHandoffValue += (float) ($h['final_value'] ?? 0);
                    $dealId = (int) ($h['sales_record_id'] ?? 0);
                    $ref = trim((string) ($h['sales_record_ref'] ?? ''));
                    $key = $dealId > 0 ? 'id:' . $dealId : ($ref !== '' ? 'ref:' . $ref : '');
                    if ($key !== '' && !isset($seenDeals[$key]) && $this->model->tableExists('sales_deals')) {
                        $seenDeals[$key] = true;
                        $db = $this->model->db()->table('sales_deals');
                        if ($dealId > 0) {
                            $db->where('id', $dealId);
                        } else {
                            $db->where('deal_no', $ref);
                        }
                        $deal = $db->get()->getRowArray();
                        if ($deal) {
                            $salesDealValue += (float) ($deal['amount'] ?? 0);
                        }
                    }
                }
            }
        }

        $confirmedAvailable = false;
        $confirmedValue = null;
        // Invoice/payment rollup not reliably wired for campaign scope in this phase
        $avgScore = $leads ? round($scoreSum / $leads, 1) : 0;
        $avgOpp = $oppCount ? round(($pipeline + $wonValue) / $oppCount, 2) : 0;
        $avgCycle = $cycleDays ? round(array_sum($cycleDays) / count($cycleDays), 1) : null;

        $rate = function ($num, $den) {
            if ($den <= 0) {
                return 0.0;
            }
            return round(($num / $den) * 100, 2);
        };
        $cost = function ($spend, $den) {
            if ($den <= 0) {
                return null;
            }
            return round($spend / $den, 2);
        };

        $roi = null;
        if ($spend > 0 && $confirmedAvailable && $confirmedValue !== null) {
            $roi = round((($confirmedValue - $spend) / $spend) * 100, 2);
        }
        $crmWonReturn = ($spend > 0) ? round((($wonValue - $spend) / $spend) * 100, 2) : null;
        $pipelineReturn = ($spend > 0) ? round((($pipeline - $spend) / $spend) * 100, 2) : null;

        return array(
            'leads' => $leads,
            'qualified_leads' => $qualified,
            'crm_opportunities' => $oppCount,
            'won_opportunities' => $wonCount,
            'accepted_handoffs' => $acceptedHandoffs,
            'pipeline_value' => round($pipeline, 2),
            'expected_pipeline_value' => round($expected, 2),
            'won_crm_value' => round($wonValue, 2),
            'accepted_handoff_value' => round($acceptedHandoffValue, 2),
            'sales_deal_value' => round($salesDealValue, 2),
            'confirmed_sales_value' => $confirmedValue,
            'confirmed_sales_available' => $confirmedAvailable,
            'actual_spend' => $spend,
            'budget' => (float) ($row['budget'] ?? 0),
            'cpl' => $cost($spend, $leads),
            'cost_per_qualified' => $cost($spend, $qualified),
            'cost_per_opportunity' => $cost($spend, $oppCount),
            'cost_per_won' => $cost($spend, $wonCount),
            'lead_to_qualified_rate' => $rate($qualified, $leads),
            'qualified_to_opportunity_rate' => $rate($oppCount, $qualified),
            'opportunity_to_won_rate' => $rate($wonCount, $oppCount),
            'lead_to_won_rate' => $rate($wonCount, $leads),
            'average_lead_score' => $avgScore,
            'average_opportunity_value' => $avgOpp,
            'average_crm_cycle_days' => $avgCycle,
            'roi_pct' => $roi,
            'crm_won_return_ratio' => $crmWonReturn,
            'pipeline_return_ratio' => $pipelineReturn,
        );
    }

    protected function opportunityRows(array $context, int $campaignId): array
    {
        if (!$this->model->tableExists('crm_opportunities')) {
            return array();
        }
        $byId = array();
        if ($this->model->db()->fieldExists('campaign_id', 'crm_opportunities')) {
            $b = $this->model->db()->table('crm_opportunities');
            $this->model->applyTenant($b, $context);
            $b->where('campaign_id', $campaignId);
            foreach ($b->get()->getResultArray() as $r) {
                $byId[(int) $r['id']] = $r;
            }
        }
        if ($this->model->tableExists('sales_leads') && $this->model->db()->fieldExists('campaign_id', 'sales_leads')) {
            $leadIds = array();
            $lb = $this->model->db()->table('sales_leads')->select('id');
            $this->model->applyTenant($lb, $context);
            $lb->where('campaign_id', $campaignId);
            foreach ($lb->get()->getResultArray() as $r) {
                $leadIds[] = (int) $r['id'];
            }
            if ($leadIds) {
                $ob = $this->model->db()->table('crm_opportunities');
                $this->model->applyTenant($ob, $context);
                $ob->whereIn('lead_id', $leadIds);
                foreach ($ob->get()->getResultArray() as $r) {
                    $byId[(int) $r['id']] = $r;
                }
            }
        }
        return array_values($byId);
    }

    protected function assertCampaign(array $context, int $campaignId): array
    {
        $row = $this->model->findById($context, $campaignId);
        if (!$row) {
            throw new \InvalidArgumentException('Campaign not found.');
        }
        return $row;
    }

    protected function isQualifiedLead(array $row): bool
    {
        $st = strtolower((string) ($row['status'] ?? ''));
        $qs = strtolower((string) ($row['qualification_status'] ?? ''));
        return strpos($st, 'qualif') !== false
            || strpos($qs, 'qualif') !== false
            || strpos($st, 'convert') !== false
            || !empty($row['crm_opportunity_id']);
    }

    protected function toBaseDto(array $row): array
    {
        $workflow = array();
        if (!empty($row['meta_json'])) {
            $decoded = json_decode((string) $row['meta_json'], true);
            if (is_array($decoded)) {
                $workflow = $decoded;
            }
        }
        $counts = $this->deliveryCounts((int) ($row['id'] ?? 0));
        $rawStatus = (string) ($row['status'] ?? 'Draft');
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'campaign_no' => (string) ($row['campaign_no'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'campaign_type' => (string) ($row['campaign_type'] ?? ''),
            'channel' => (string) ($row['channel'] ?? ''),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'owner' => (string) ($row['owner_name'] ?? ''),
            'created_by' => (string) ($row['owner_name'] ?? ''),
            'start_date' => (string) ($row['start_date'] ?? ''),
            'end_date' => (string) ($row['end_date'] ?? ''),
            'budget' => (float) ($row['budget'] ?? 0),
            'actual_spend' => (float) ($row['actual_spend'] ?? 0),
            'currency' => (string) ($row['currency'] ?? 'INR'),
            'target_audience' => (string) ($row['target_audience'] ?? ''),
            'target_industry' => (string) ($row['target_industry'] ?? ''),
            'territory' => (string) ($row['territory'] ?? ''),
            'product_group' => (string) ($row['product_group'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'utm_source' => (string) ($row['utm_source'] ?? ''),
            'utm_medium' => (string) ($row['utm_medium'] ?? ''),
            'utm_campaign' => (string) ($row['utm_campaign'] ?? ''),
            'external_ref' => (string) ($row['external_ref'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
            'tags' => is_array($workflow['tags'] ?? null) ? implode(', ', $workflow['tags']) : (string) ($workflow['tags'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
            'scheduled_at' => (string) ($row['scheduled_at'] ?? ''),
            'status_code' => $rawStatus,
            'status' => $this->displayStatus($rawStatus),
            'workflow' => $workflow,
            'audience_label' => (string) ($row['target_audience'] ?? ''),
            'last_error' => $this->instagramErrorText((string) ($row['channel'] ?? ''), (string) ($workflow['last_error'] ?? '')),
            'recipients' => $counts['recipients'],
            'sent' => $counts['sent'],
            'delivered' => $counts['delivered'],
            'read' => $counts['opened'],
            'replied' => $counts['replied'],
            'failed' => $counts['failed'],
            'pending' => $counts['pending'],
        );
    }

    protected function instagramErrorText(string $channel, string $error): string
    {
        if (strtolower($channel) !== 'instagram') {
            return $error;
        }
        if (stripos($error, 'mailbox') !== false) {
            return 'Instagram is connected. This campaign does not email your contact list. Open the campaign to finish Instagram delivery, or add a public HTTPS image to publish one post. Commenters on the connected account become CRM leads.';
        }
        return $error;
    }

    protected function repairInstagramIfNeeded(array $context, array $row): array
    {
        $id = (int) ($row['id'] ?? 0);
        if ($id <= 0 || strtolower((string) ($row['channel'] ?? '')) !== 'instagram' || !empty($this->repairingInstagram[$id])) {
            return $row;
        }
        $workflow = array();
        if (!empty($row['meta_json'])) {
            $decoded = json_decode((string) $row['meta_json'], true);
            if (is_array($decoded)) {
                $workflow = $decoded;
            }
        }
        $err = (string) ($workflow['last_error'] ?? '');
        $counts = $this->deliveryCounts((int) ($row['id'] ?? 0));
        $looksLikeEmailBlast = stripos($err, 'mailbox') !== false
            || ((int) ($counts['failed'] ?? 0) > 1 && (int) ($counts['sent'] ?? 0) === 0);
        if (!$looksLikeEmailBlast) {
            return $row;
        }
        $this->repairingInstagram[$id] = true;
        try {
            (new \App\Services\Crm\Campaigns\CampaignDispatchService())->retryFailed($context, $id);
        } catch (\Throwable $e) {
            $this->repairingInstagram[$id] = false;
            return $row;
        }
        $this->repairingInstagram[$id] = false;
        $fresh = $this->model->findById($context, $id);
        return $fresh ?: $row;
    }

    protected function displayStatus(string $status): string
    {
        if ($status === 'Active' || strcasecmp($status, 'Running') === 0) {
            return 'Running';
        }
        return $status !== '' ? $status : 'Draft';
    }

    protected function deliveryCounts(int $campaignId): array
    {
        $empty = array(
            'recipients' => 0, 'sent' => 0, 'delivered' => 0,
            'opened' => 0, 'replied' => 0, 'failed' => 0, 'pending' => 0,
        );
        if ($campaignId <= 0 || !$this->model->tableExists('crm_campaign_recipients')) {
            return $empty;
        }
        $rows = $this->model->db()->table('crm_campaign_recipients')
            ->select('status, COUNT(*) AS c')
            ->where('campaign_id', $campaignId)
            ->groupBy('status')
            ->get()->getResultArray();
        foreach ($rows as $row) {
            $n = (int) ($row['c'] ?? 0);
            $st = strtolower((string) ($row['status'] ?? ''));
            $empty['recipients'] += $n;
            if ($st === 'sent') {
                $empty['sent'] += $n;
            } elseif ($st === 'delivered') {
                $empty['sent'] += $n;
                $empty['delivered'] += $n;
            } elseif ($st === 'read' || $st === 'opened') {
                $empty['sent'] += $n;
                $empty['delivered'] += $n;
                $empty['opened'] += $n;
            } elseif ($st === 'replied') {
                $empty['sent'] += $n;
                $empty['delivered'] += $n;
                $empty['opened'] += $n;
                $empty['replied'] += $n;
            } elseif ($st === 'failed') {
                $empty['failed'] += $n;
            } elseif ($st === 'pending') {
                $empty['pending'] += $n;
            }
        }
        return $empty;
    }

    protected function mapToPairs(array $map): array
    {
        $out = array();
        foreach ($map as $k => $v) {
            $out[] = array('key' => $k, 'value' => round((float) $v, 2));
        }
        return $out;
    }
}
