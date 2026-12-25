<?php

namespace App\Services\Crm;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Crm\CrmSourceModel;
use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesLeadService;

/**
 * Lead Source analytics — live aggregates from sales_leads + CRM opps + handoffs.
 */
class CrmLeadSourceAnalyticsService
{
    /** @var CrmSourceModel */
    protected $sources;
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmCampaignSchema();
        $this->sources = new CrmSourceModel();
        $this->model = new SalesBaseModel();
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->sources->ensureDefaults($context);
        $catalog = $this->sources->listRows($context, array(), 100);
        $items = array();
        foreach ($catalog as $src) {
            if (isset($filters['status'])) {
                $active = !empty($src['is_active']);
                if ($filters['status'] === 'active' && !$active) {
                    continue;
                }
                if ($filters['status'] === 'inactive' && $active) {
                    continue;
                }
            }
            $items[] = $this->metricsForSource($context, $src, $filters);
        }
        // Also include free-text sources present on leads but missing from catalog
        $seen = array();
        foreach ($items as $i) {
            $seen[strtolower($i['name'])] = true;
            $seen[strtolower($i['code'])] = true;
        }
        if ($this->model->tableExists('sales_leads')) {
            $b = $this->model->db()->table('sales_leads')->select('source');
            $this->model->applyTenant($b, $context);
            $b->where('source IS NOT NULL', null, false)->where('source !=', '');
            if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
                $b->groupStart()->where('origin_module', 'crm')->orWhere('origin_module', '')->orWhere('origin_module IS NULL', null, false)->groupEnd();
            }
            $b->groupBy('source');
            foreach ($b->get()->getResultArray() as $r) {
                $name = trim((string) ($r['source'] ?? ''));
                if ($name === '' || isset($seen[strtolower($name)])) {
                    continue;
                }
                $pseudo = array('id' => 0, 'code' => strtolower(preg_replace('/\s+/', '_', $name)), 'name' => $name, 'channel_group' => '', 'is_active' => 1);
                $items[] = $this->metricsForSource($context, $pseudo, $filters, true);
                $seen[strtolower($name)] = true;
            }
        }
        usort($items, function ($a, $b) {
            return ($b['leads'] ?? 0) <=> ($a['leads'] ?? 0);
        });
        return array('items' => $items, 'total' => count($items));
    }

    public function get(array $context, $id, array $filters = array()): array
    {
        $src = $this->resolveSource($context, $id);
        if (!$src) {
            throw new \InvalidArgumentException('Lead source not found.');
        }
        $m = $this->metricsForSource($context, $src, $filters);
        $m['overview'] = $m;
        return $m;
    }

    public function leads(array $context, $id, array $filters = array()): array
    {
        $src = $this->resolveSource($context, $id);
        if (!$src) {
            throw new \InvalidArgumentException('Lead source not found.');
        }
        $rows = $this->leadRows($context, $src, $filters);
        $svc = new SalesLeadService();
        $items = array();
        foreach ($rows as $row) {
            $items[] = $svc->enrichCrmLeadDto($context, $svc->toInquiry($row), false);
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function campaigns(array $context, $id, array $filters = array()): array
    {
        $src = $this->resolveSource($context, $id);
        if (!$src) {
            throw new \InvalidArgumentException('Lead source not found.');
        }
        $channel = (string) ($src['name'] ?? '');
        $items = array();
        if ($this->model->tableExists('crm_campaigns')) {
            $b = $this->model->db()->table('crm_campaigns');
            $this->model->applyTenant($b, $context);
            $b->where('deleted_at IS NULL', null, false);
            $b->groupStart()
                ->where('channel', $channel)
                ->orWhere('utm_source', $src['code'] ?? '')
                ->groupEnd();
            $b->orderBy('id', 'DESC')->limit(50);
            $analytics = new CrmCampaignAnalyticsService();
            foreach ($b->get()->getResultArray() as $row) {
                $items[] = $analytics->enrichListRow($context, $row);
            }
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function conversion(array $context, $id, array $filters = array()): array
    {
        $src = $this->resolveSource($context, $id);
        $m = $this->metricsForSource($context, $src, $filters);
        return array(
            'stages' => array(
                array('key' => 'leads', 'label' => 'Leads', 'count' => $m['leads']),
                array('key' => 'qualified', 'label' => 'Qualified', 'count' => $m['qualified']),
                array('key' => 'opportunities', 'label' => 'CRM Opportunities', 'count' => $m['crm_opportunities']),
                array('key' => 'won', 'label' => 'Won', 'count' => $m['won']),
            ),
            'rates' => array(
                'lead_to_qualified_rate' => $m['lead_to_qualified_rate'],
                'lead_to_won_rate' => $m['lead_to_won_rate'],
            ),
        );
    }

    public function value(array $context, $id, array $filters = array()): array
    {
        $src = $this->resolveSource($context, $id);
        $m = $this->metricsForSource($context, $src, $filters);
        return array(
            'pipeline_value' => $m['pipeline_value'],
            'won_crm_value' => $m['won_crm_value'],
            'sales_deal_value' => $m['sales_deal_value'],
            'confirmed_sales_value' => $m['confirmed_sales_value'],
            'confirmed_sales_available' => false,
            'confirmed_sales_note' => 'Not available from current Sales integration',
            'labels' => array(
                'pipeline_value' => 'Open Pipeline',
                'won_crm_value' => 'CRM Won Value',
                'sales_deal_value' => 'Sales Deal Value',
                'confirmed_sales_value' => 'Confirmed Revenue',
            ),
        );
    }

    public function trend(array $context, $id, array $filters = array()): array
    {
        $src = $this->resolveSource($context, $id);
        $rows = $this->leadRows($context, $src, $filters);
        $granularity = 'week';
        if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            $days = (strtotime($filters['date_to']) - strtotime($filters['date_from'])) / 86400;
            $granularity = $days > 120 ? 'month' : 'week';
        }
        $buckets = array();
        foreach ($rows as $r) {
            $ts = strtotime((string) ($r['created_at'] ?? 'now'));
            $key = $granularity === 'month' ? date('Y-m', $ts) : date('o-\WW', $ts);
            if (!isset($buckets[$key])) {
                $buckets[$key] = array('period' => $key, 'leads' => 0, 'qualified' => 0, 'opportunities' => 0, 'won' => 0, 'value' => 0);
            }
            $buckets[$key]['leads']++;
            if ($this->isQualified($r)) {
                $buckets[$key]['qualified']++;
            }
            $oppId = (int) ($r['crm_opportunity_id'] ?? 0);
            if ($oppId > 0 && $this->model->tableExists('crm_opportunities')) {
                $buckets[$key]['opportunities']++;
                $o = $this->model->db()->table('crm_opportunities')->where('id', $oppId)->get()->getRowArray();
                if ($o && (strcasecmp((string) ($o['status'] ?? ''), 'Won') === 0 || strcasecmp((string) ($o['stage'] ?? ''), 'Won') === 0)) {
                    $buckets[$key]['won']++;
                    $buckets[$key]['value'] += (float) ($o['won_value'] ?? $o['expected_value'] ?? 0);
                }
            }
        }
        ksort($buckets);
        return array('granularity' => $granularity, 'points' => array_values($buckets));
    }

    protected function metricsForSource(array $context, array $src, array $filters = array(), bool $byNameOnly = false): array
    {
        $rows = $this->leadRows($context, $src, $filters, $byNameOnly);
        $leads = count($rows);
        $qualified = 0;
        $scoreSum = 0;
        $oppIds = array();
        foreach ($rows as $r) {
            if ($this->isQualified($r)) {
                $qualified++;
            }
            $scoreSum += (int) ($r['score'] ?? 0);
            if (!empty($r['crm_opportunity_id'])) {
                $oppIds[(int) $r['crm_opportunity_id']] = true;
            }
        }
        $oppCount = 0;
        $won = 0;
        $pipeline = 0.0;
        $wonValue = 0.0;
        $salesDealValue = 0.0;
        $seenDeals = array();
        $cycle = array();
        if ($oppIds && $this->model->tableExists('crm_opportunities')) {
            $ob = $this->model->db()->table('crm_opportunities')->whereIn('id', array_keys($oppIds));
            foreach ($ob->get()->getResultArray() as $o) {
                $oppCount++;
                $isWon = strcasecmp((string) ($o['status'] ?? ''), 'Won') === 0 || strcasecmp((string) ($o['stage'] ?? ''), 'Won') === 0;
                $isLost = strcasecmp((string) ($o['status'] ?? ''), 'Lost') === 0;
                $val = (float) ($o['expected_value'] ?? 0);
                if ($isWon) {
                    $won++;
                    $wonValue += (float) ($o['won_value'] ?? $val);
                    if (!empty($o['created_at']) && !empty($o['won_at'])) {
                        $cycle[] = max(0, (strtotime($o['won_at']) - strtotime($o['created_at'])) / 86400);
                    }
                } elseif (!$isLost) {
                    $pipeline += $val;
                }
                if ($this->model->tableExists('crm_sales_handoffs')) {
                    $h = $this->model->db()->table('crm_sales_handoffs')->where('opportunity_id', (int) $o['id'])->orderBy('id', 'DESC')->get()->getRowArray();
                    if ($h && !empty($h['sales_record_id']) && $this->model->tableExists('sales_deals')) {
                        $did = (int) $h['sales_record_id'];
                        if (!isset($seenDeals[$did])) {
                            $seenDeals[$did] = true;
                            $d = $this->model->db()->table('sales_deals')->where('id', $did)->get()->getRowArray();
                            if ($d) {
                                $salesDealValue += (float) ($d['amount'] ?? 0);
                            }
                        }
                    }
                }
            }
        }
        $rate = function ($n, $d) {
            return $d > 0 ? round(($n / $d) * 100, 2) : 0.0;
        };
        return array(
            'id' => (int) ($src['id'] ?? 0),
            'code' => (string) ($src['code'] ?? ''),
            'name' => (string) ($src['name'] ?? ''),
            'channel_group' => (string) ($src['channel_group'] ?? ''),
            'status' => !empty($src['is_active']) ? 'Active' : 'Inactive',
            'leads' => $leads,
            'qualified' => $qualified,
            'crm_opportunities' => $oppCount,
            'won' => $won,
            'lead_to_qualified_rate' => $rate($qualified, $leads),
            'lead_to_won_rate' => $rate($won, $leads),
            'pipeline_value' => round($pipeline, 2),
            'won_crm_value' => round($wonValue, 2),
            'sales_deal_value' => round($salesDealValue, 2),
            'confirmed_sales_value' => null,
            'average_lead_score' => $leads ? round($scoreSum / $leads, 1) : 0,
            'average_opportunity_value' => $oppCount ? round(($pipeline + $wonValue) / $oppCount, 2) : 0,
            'average_crm_cycle_days' => $cycle ? round(array_sum($cycle) / count($cycle), 1) : null,
            'cpl' => null,
            'cac' => null,
        );
    }

    protected function leadRows(array $context, array $src, array $filters = array(), bool $byNameOnly = false): array
    {
        if (!$this->model->tableExists('sales_leads')) {
            return array();
        }
        $b = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($b, $context);
        if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
            $b->groupStart()->where('origin_module', 'crm')->orWhere('origin_module', '')->orWhere('origin_module IS NULL', null, false)->groupEnd();
        }
        $sid = (int) ($src['id'] ?? 0);
        $name = (string) ($src['name'] ?? '');
        $b->groupStart();
        if ($sid > 0 && $this->model->db()->fieldExists('source_id', 'sales_leads') && !$byNameOnly) {
            $b->where('source_id', $sid);
            if ($name !== '') {
                $b->orWhere('source', $name);
            }
        } else {
            $b->where('source', $name);
        }
        $b->groupEnd();
        if (!empty($filters['date_from'])) {
            $b->where('created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (!empty($filters['date_to'])) {
            $b->where('created_at <=', $filters['date_to'] . ' 23:59:59');
        }
        if (!empty($filters['owner_user_id'])) {
            $b->where('owner_user_id', (int) $filters['owner_user_id']);
        }
        if (!empty($filters['territory'])) {
            $b->where('territory', $filters['territory']);
        }
        if (!empty($filters['campaign_id']) && $this->model->db()->fieldExists('campaign_id', 'sales_leads')) {
            $b->where('campaign_id', (int) $filters['campaign_id']);
        }
        $b->orderBy('id', 'DESC')->limit(500);
        return $b->get()->getResultArray();
    }

    protected function resolveSource(array $context, $id): ?array
    {
        $this->sources->ensureDefaults($context);
        $raw = trim((string) $id);
        if ($raw === '') {
            return null;
        }
        if (is_numeric($raw) && strpos($raw, '-') === false) {
            $row = $this->sources->findById($context, (int) $raw);
            if ($row) {
                return $row;
            }
        }
        $b = $this->model->db()->table('crm_lead_sources');
        $this->model->applyTenant($b, $context);
        $b->groupStart()->where('code', $raw)->orWhere('name', $raw)->groupEnd();
        $row = $b->get()->getRowArray();
        if ($row) {
            return $row;
        }
        // Pseudo source by free-text name
        return array('id' => 0, 'code' => strtolower(preg_replace('/\s+/', '_', $raw)), 'name' => $raw, 'channel_group' => '', 'is_active' => 1);
    }

    protected function isQualified(array $row): bool
    {
        $st = strtolower((string) ($row['status'] ?? ''));
        $qs = strtolower((string) ($row['qualification_status'] ?? ''));
        return strpos($st, 'qualif') !== false || strpos($qs, 'qualif') !== false || strpos($st, 'convert') !== false || !empty($row['crm_opportunity_id']);
    }
}
