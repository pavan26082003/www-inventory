<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

class CrmOpportunityReportsService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function pipeline(array $context, array $filters): array
    {
        $rows = $this->oppRows($context, $filters, false);
        $open = array();
        $pipeline = 0.0;
        $expected = 0.0;
        $wonValue = 0.0;
        $lostValue = 0.0;
        $won = 0;
        $lost = 0;
        foreach ($rows as $o) {
            $val = (float) ($o['expected_value'] ?? 0);
            $prob = max(0, min(100, (int) ($o['probability'] ?? 0)));
            $isWon = $this->isWon($o);
            $isLost = $this->isLost($o);
            if ($isWon) {
                $won++;
                $wonValue += (float) ($o['won_value'] ?? $val);
                continue;
            }
            if ($isLost) {
                $lost++;
                $lostValue += $val;
                continue;
            }
            $pipeline += $val;
            $expected += $val * $prob / 100;
            $age = $this->ageDays($o['created_at'] ?? null);
            $open[] = array(
                'id' => (string) ($o['opp_no'] ?? $o['id']),
                'numeric_id' => (int) $o['id'],
                'name' => (string) ($o['name'] ?? ''),
                'account' => (string) ($o['account_name'] ?? ''),
                'contact' => (string) ($o['contact_name'] ?? ''),
                'stage' => (string) ($o['stage'] ?? ''),
                'value' => $val,
                'probability' => $prob,
                'expected_value' => round($val * $prob / 100, 2),
                'expected_close' => (string) ($o['expected_close'] ?? ''),
                'owner' => (string) ($o['owner_name'] ?? $o['owner_user_id'] ?? ''),
                'territory' => (string) ($o['territory'] ?? ''),
                'product' => (string) ($o['product'] ?? ''),
                'source' => (string) ($o['source'] ?? ''),
                'campaign' => (string) ($o['campaign'] ?? ''),
                'age_days' => $age,
            );
        }
        $open = CrmReportFilterHelper::sortRows($open, $filters['sort'] ?: 'expected_close', $filters['dir'] ?: 'asc', array('expected_close', 'value', 'age_days', 'stage', 'name'));
        $page = CrmReportFilterHelper::paginate($open, $filters);
        $n = count($open);
        return array(
            'summary' => array(
                'open_opportunities' => $n,
                'pipeline_value' => round($pipeline, 2),
                'expected_pipeline_value' => round($expected, 2),
                'won_value' => round($wonValue, 2),
                'lost_value' => round($lostValue, 2),
                'average_opportunity_value' => $n ? round($pipeline / $n, 2) : 0,
                'average_probability' => $n ? round(array_sum(array_column($open, 'probability')) / $n, 1) : 0,
                'labels' => array(
                    'pipeline_value' => 'Open Pipeline',
                    'expected_pipeline_value' => 'Expected Pipeline',
                    'won_value' => 'CRM Won Value',
                ),
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
            'charts' => array(
                'by_stage' => $this->countBy($open, 'stage', 'value'),
            ),
        );
    }

    public function aging(array $context, array $filters): array
    {
        // Build open rows without pagination so aging buckets cover the full set (cap via oppRows limit).
        $raw = $this->oppRows($context, $filters, false);
        $open = array();
        foreach ($raw as $o) {
            if ($this->isWon($o) || $this->isLost($o)) {
                continue;
            }
            $val = (float) ($o['expected_value'] ?? 0);
            $prob = max(0, min(100, (int) ($o['probability'] ?? 0)));
            $open[] = array(
                'id' => (string) ($o['opp_no'] ?? $o['id']),
                'name' => (string) ($o['name'] ?? ''),
                'account' => (string) ($o['account_name'] ?? ''),
                'stage' => (string) ($o['stage'] ?? ''),
                'owner' => (string) ($o['owner_name'] ?? $o['owner_user_id'] ?? ''),
                'value' => $val,
                'probability' => $prob,
                'expected_close' => (string) ($o['expected_close'] ?? ''),
                'age_days' => $this->ageDays($o['created_at'] ?? null),
            );
        }
        $buckets = array(
            '0–7 days' => 7, '8–14 days' => 14, '15–30 days' => 30,
            '31–60 days' => 60, '61–90 days' => 90, '90+ days' => null,
        );
        $counts = array_fill_keys(array_keys($buckets), 0);
        $rows = array();
        foreach ($open as $r) {
            $bucket = CrmReportFilterHelper::agingBucket((int) ($r['age_days'] ?? 0), $buckets);
            $counts[$bucket]++;
            $r['aging_bucket'] = $bucket;
            $r['overdue_close'] = !empty($r['expected_close']) && strtotime($r['expected_close']) < strtotime('today');
            $rows[] = $r;
        }
        $rows = CrmReportFilterHelper::sortRows($rows, 'age_days', 'desc', array('age_days', 'value'));
        $page = CrmReportFilterHelper::paginate($rows, $filters);
        return array(
            'summary' => array('total_open' => count($rows), 'buckets' => $counts),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function winLoss(array $context, array $filters): array
    {
        $rows = $this->oppRows($context, $filters, true);
        $out = array();
        $won = 0;
        $lost = 0;
        $wonVal = 0.0;
        $lostVal = 0.0;
        foreach ($rows as $o) {
            $isWon = $this->isWon($o);
            $isLost = $this->isLost($o);
            if (!$isWon && !$isLost) {
                continue;
            }
            $val = (float) ($isWon ? ($o['won_value'] ?? $o['expected_value'] ?? 0) : ($o['expected_value'] ?? 0));
            if ($isWon) {
                $won++;
                $wonVal += $val;
            } else {
                $lost++;
                $lostVal += $val;
            }
            $out[] = array(
                'id' => (string) ($o['opp_no'] ?? $o['id']),
                'name' => (string) ($o['name'] ?? ''),
                'account' => (string) ($o['account_name'] ?? ''),
                'owner' => (string) ($o['owner_name'] ?? $o['owner_user_id'] ?? ''),
                'product' => (string) ($o['product'] ?? ''),
                'territory' => (string) ($o['territory'] ?? ''),
                'source' => (string) ($o['source'] ?? ''),
                'campaign' => (string) ($o['campaign'] ?? ''),
                'final_value' => $val,
                'close_date' => (string) ($o['won_at'] ?? $o['lost_at'] ?? ''),
                'outcome' => $isWon ? 'Won' : 'Lost',
                'lost_reason' => (string) ($o['lost_reason'] ?? ''),
                'competitor' => (string) ($o['lost_competitor'] ?? $o['competitors'] ?? ''),
            );
        }
        $closed = $won + $lost;
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array(
                'won_opportunities' => $won,
                'lost_opportunities' => $lost,
                'win_rate' => CrmReportFilterHelper::rate($won, $closed),
                'won_value' => round($wonVal, 2),
                'lost_value' => round($lostVal, 2),
                'average_won_value' => $won ? round($wonVal / $won, 2) : 0,
                'average_lost_value' => $lost ? round($lostVal / $lost, 2) : 0,
                'labels' => array('won_value' => 'CRM Won Value'),
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function salesCycle(array $context, array $filters): array
    {
        $rows = $this->oppRows($context, $filters, true);
        $leadToOpp = array();
        $oppToWon = array();
        $wonToAccept = array();
        $out = array();
        foreach ($rows as $o) {
            if (!$this->isWon($o) && !$this->isLost($o)) {
                continue;
            }
            $leadId = (int) ($o['lead_id'] ?? 0);
            $leadCreated = null;
            if ($leadId > 0) {
                $lead = $this->model->db()->table('sales_leads')->where('id', $leadId)->get()->getRowArray();
                $leadCreated = !empty($lead['created_at']) ? strtotime($lead['created_at']) : null;
            }
            $oppCreated = !empty($o['created_at']) ? strtotime($o['created_at']) : null;
            $wonAt = !empty($o['won_at']) ? strtotime($o['won_at']) : null;
            $acceptedAt = null;
            if ($this->model->tableExists('crm_sales_handoffs')) {
                $h = $this->model->db()->table('crm_sales_handoffs')->where('opportunity_id', (int) $o['id'])->orderBy('id', 'DESC')->get()->getRowArray();
                if ($h && !empty($h['accepted_at'])) {
                    $acceptedAt = strtotime($h['accepted_at']);
                }
            }
            // Durations in days
            $dLeadOpp = ($leadCreated && $oppCreated) ? max(0, ($oppCreated - $leadCreated) / 86400) : null;
            $dOppWon = ($oppCreated && $wonAt) ? max(0, ($wonAt - $oppCreated) / 86400) : null;
            $dWonAcc = ($wonAt && $acceptedAt) ? max(0, ($acceptedAt - $wonAt) / 86400) : null;
            if ($dLeadOpp !== null) {
                $leadToOpp[] = $dLeadOpp;
            }
            if ($dOppWon !== null) {
                $oppToWon[] = $dOppWon;
            }
            if ($dWonAcc !== null) {
                $wonToAccept[] = $dWonAcc;
            }
            $out[] = array(
                'id' => (string) ($o['opp_no'] ?? $o['id']),
                'name' => (string) ($o['name'] ?? ''),
                'lead_to_opportunity_days' => $dLeadOpp !== null ? round($dLeadOpp, 1) : null,
                'opportunity_to_won_days' => $dOppWon !== null ? round($dOppWon, 1) : null,
                'won_to_sales_acceptance_days' => $dWonAcc !== null ? round($dWonAcc, 1) : null,
            );
        }
        $avg = function ($arr) {
            return $arr ? round(array_sum($arr) / count($arr), 1) : null;
        };
        return array(
            'summary' => array(
                // Lead created → opportunity created
                'average_lead_to_opportunity_days' => $avg($leadToOpp),
                // Opportunity created → won_at
                'average_opportunity_to_won_days' => $avg($oppToWon),
                // Won → handoff accepted_at
                'average_won_to_sales_acceptance_days' => $avg($wonToAccept),
                'average_qualification_to_opportunity_days' => null,
                'note' => 'Qualification→Opportunity omitted without consistent qualification timestamps',
            ),
            'rows' => array_slice($out, 0, (int) ($filters['per_page'] ?? 50)),
            'pagination' => array('page' => 1, 'per_page' => (int) ($filters['per_page'] ?? 50), 'total' => count($out), 'total_pages' => 1),
        );
    }

    public function ownerPerformance(array $context, array $filters): array
    {
        $leads = (new CrmLeadReportsService())->conversion($context, array_merge($filters, array('group_by' => 'owner')));
        $map = array();
        foreach ($leads['rows'] as $r) {
            $map[$r['group']] = array(
                'owner' => $r['group'],
                'assigned_leads' => $r['leads'],
                'qualified_leads' => $r['qualified'],
                'opportunities' => $r['opportunities'],
                'won' => $r['won'],
                'lost' => 0,
                'pipeline_value' => 0.0,
                'won_value' => 0.0,
                'win_rate' => 0.0,
                'activities_completed' => 0,
                'overdue_activities' => 0,
            );
        }
        foreach ($this->oppRows($context, $filters, true) as $o) {
            $owner = (string) ($o['owner_user_id'] ?? 'Unassigned') ?: 'Unassigned';
            if (!isset($map[$owner])) {
                $map[$owner] = array(
                    'owner' => $owner, 'assigned_leads' => 0, 'qualified_leads' => 0, 'opportunities' => 0,
                    'won' => 0, 'lost' => 0, 'pipeline_value' => 0.0, 'won_value' => 0.0, 'win_rate' => 0.0,
                    'activities_completed' => 0, 'overdue_activities' => 0,
                );
            }
            $val = (float) ($o['expected_value'] ?? 0);
            if ($this->isWon($o)) {
                $map[$owner]['won']++;
                $map[$owner]['won_value'] += (float) ($o['won_value'] ?? $val);
            } elseif ($this->isLost($o)) {
                $map[$owner]['lost']++;
            } else {
                $map[$owner]['pipeline_value'] += $val;
            }
        }
        $out = array();
        foreach ($map as $row) {
            $closed = $row['won'] + $row['lost'];
            $row['win_rate'] = CrmReportFilterHelper::rate($row['won'], $closed);
            $row['pipeline_value'] = round($row['pipeline_value'], 2);
            $row['won_value'] = round($row['won_value'], 2);
            $out[] = $row;
        }
        usort($out, function ($a, $b) { return $b['won_value'] <=> $a['won_value']; });
        return array(
            'summary' => array('owners' => count($out)),
            'rows' => $out,
            'charts' => array(),
        );
    }

    public function stageConversion(array $context, array $filters): array
    {
        $rows = $this->oppRows($context, $filters, true);
        $counts = array();
        foreach ($rows as $o) {
            $st = (string) ($o['stage'] ?? 'Unknown');
            $counts[$st] = ($counts[$st] ?? 0) + 1;
        }
        $out = array();
        $total = count($rows);
        foreach ($counts as $st => $c) {
            $out[] = array(
                'stage' => $st,
                'count' => $c,
                'pct' => CrmReportFilterHelper::rate($c, $total),
                'entered_count' => null,
                'exited_count' => null,
                'average_time_in_stage' => null,
                'note' => 'Historical enter/exit requires stage transition timeline; showing current-stage distribution',
            );
        }
        return array('summary' => array('total' => $total), 'rows' => $out, 'charts' => array('stages' => array_map(function ($r) {
            return array('stage' => $r['stage'], 'value' => $r['count']);
        }, $out)));
    }

    protected function oppRows(array $context, array $filters, bool $includeClosed): array
    {
        if (!$this->model->tableExists('crm_opportunities')) {
            return array();
        }
        $b = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($b, $context);
        $dateCol = !empty($filters['date_by']) && $filters['date_by'] === 'won_at' ? 'won_at' : 'created_at';
        CrmReportFilterHelper::applyDateRange($b, $dateCol, $filters);
        if (!empty($filters['owner_user_id'])) {
            $b->where('owner_user_id', (int) $filters['owner_user_id']);
        }
        if (!empty($filters['territory'])) {
            $b->where('territory', $filters['territory']);
        }
        if (!empty($filters['source'])) {
            $b->where('source', $filters['source']);
        }
        if (!empty($filters['campaign_id']) && $this->model->db()->fieldExists('campaign_id', 'crm_opportunities')) {
            $b->where('campaign_id', (int) $filters['campaign_id']);
        }
        if (!empty($filters['product'])) {
            $b->like('product', $filters['product']);
        }
        if (!empty($filters['stage'])) {
            $b->where('stage', $filters['stage']);
        }
        if (!empty($filters['status'])) {
            $b->where('status', $filters['status']);
        }
        $b->orderBy('id', 'DESC')->limit(5000);
        return $b->get()->getResultArray();
    }

    protected function isWon(array $o): bool
    {
        return strcasecmp((string) ($o['status'] ?? ''), 'Won') === 0 || strcasecmp((string) ($o['stage'] ?? ''), 'Won') === 0;
    }

    protected function isLost(array $o): bool
    {
        return strcasecmp((string) ($o['status'] ?? ''), 'Lost') === 0 || strcasecmp((string) ($o['stage'] ?? ''), 'Lost') === 0;
    }

    protected function ageDays($createdAt): int
    {
        $ts = strtotime((string) $createdAt);
        if (!$ts) {
            return 0;
        }
        return (int) floor(max(0, (time() - $ts) / 86400));
    }

    protected function countBy(array $rows, string $field, string $sumField = null): array
    {
        $map = array();
        foreach ($rows as $r) {
            $k = (string) ($r[$field] ?? '—');
            if (!isset($map[$k])) {
                $map[$k] = 0;
            }
            $map[$k] += $sumField ? (float) ($r[$sumField] ?? 0) : 1;
        }
        $out = array();
        foreach ($map as $k => $v) {
            $out[] = array('stage' => $k, 'value' => $v);
        }
        return $out;
    }
}
