<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

class CrmLeadReportsService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function funnel(array $context, array $filters): array
    {
        $rows = $this->leadRows($context, $filters);
        $stages = array('New', 'Assigned', 'Contacted', 'Needs Assessment', 'Demo Scheduled', 'Demo Completed', 'Qualified', 'Unqualified', 'Converted');
        $counts = array_fill_keys($stages, 0);
        $values = array_fill_keys($stages, 0.0);
        $other = 0;
        foreach ($rows as $r) {
            $st = $this->normalizeStage((string) ($r['status'] ?? 'New'));
            if (!isset($counts[$st])) {
                $other++;
                $st = 'New';
            }
            $counts[$st]++;
            $values[$st] += (float) ($r['estimated_value'] ?? 0);
        }
        $total = count($rows);
        $stageRows = array();
        foreach ($stages as $st) {
            $stageRows[] = array(
                'stage' => $st,
                'lead_count' => $counts[$st],
                'pct_of_total' => CrmReportFilterHelper::rate($counts[$st], $total),
                'average_days_in_stage' => null,
                'average_days_in_stage_note' => 'Unavailable without stage-history timestamps',
                'estimated_value' => round($values[$st], 2),
            );
        }
        $qualified = $counts['Qualified'] + $counts['Converted'];
        $converted = $counts['Converted'];
        $unqualified = $counts['Unqualified'];
        return array(
            'summary' => array(
                'total_leads' => $total,
                'qualified' => $qualified,
                'converted' => $converted,
                'unqualified' => $unqualified,
                'lead_to_qualified_rate' => CrmReportFilterHelper::rate($qualified, $total),
                'lead_to_converted_rate' => CrmReportFilterHelper::rate($converted, $total),
            ),
            'rows' => $stageRows,
            'charts' => array(
                'funnel' => array_map(function ($r) {
                    return array('stage' => $r['stage'], 'value' => $r['lead_count']);
                }, $stageRows),
            ),
        );
    }

    public function aging(array $context, array $filters): array
    {
        $rows = $this->leadRows($context, $filters);
        $buckets = array(
            '0–1 days' => 1,
            '2–3 days' => 3,
            '4–7 days' => 7,
            '8–14 days' => 14,
            '15–30 days' => 30,
            '31–60 days' => 60,
            '60+ days' => null,
        );
        $out = array();
        $bucketCounts = array_fill_keys(array_keys($buckets), 0);
        $now = time();
        foreach ($rows as $r) {
            $created = strtotime((string) ($r['created_at'] ?? 'now')) ?: $now;
            $days = (int) floor(max(0, ($now - $created) / 86400));
            $bucket = CrmReportFilterHelper::agingBucket($days, $buckets);
            $bucketCounts[$bucket] = ($bucketCounts[$bucket] ?? 0) + 1;
            $out[] = array(
                'lead_id' => (string) ($r['lead_no'] ?? $r['id']),
                'numeric_id' => (int) $r['id'],
                'company' => (string) ($r['company_name'] ?? ''),
                'contact' => (string) ($r['name'] ?? ''),
                'stage' => (string) ($r['status'] ?? ''),
                'owner_user_id' => (int) ($r['owner_user_id'] ?? 0),
                'source' => (string) ($r['source'] ?? ''),
                'campaign_id' => (int) ($r['campaign_id'] ?? 0) ?: null,
                'campaign' => (string) ($r['campaign'] ?? ''),
                'score' => (int) ($r['score'] ?? 0),
                'age_days' => $days,
                'aging_bucket' => $bucket,
                'last_contact' => (string) ($r['last_contacted_at'] ?? $r['updated_at'] ?? ''),
                'next_follow_up' => (string) ($r['next_follow_up_at'] ?? ''),
            );
        }
        $out = CrmReportFilterHelper::sortRows($out, $filters['sort'] ?: 'age_days', $filters['dir'] ?: 'desc', array('age_days', 'score', 'company', 'stage'));
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array('total' => count($out), 'buckets' => $bucketCounts),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
            'charts' => array('aging' => array_map(function ($k, $v) {
                return array('stage' => $k, 'value' => $v);
            }, array_keys($bucketCounts), array_values($bucketCounts))),
        );
    }

    public function conversion(array $context, array $filters): array
    {
        $rows = $this->leadRows($context, $filters);
        $groupBy = $filters['group_by'] ?: 'owner';
        $allowed = array('owner', 'source', 'campaign', 'territory', 'product');
        if (!in_array($groupBy, $allowed, true)) {
            $groupBy = 'owner';
        }
        $groups = array();
        $oppMap = $this->oppByLead($context);
        foreach ($rows as $r) {
            $key = $this->groupKey($r, $groupBy);
            if (!isset($groups[$key])) {
                $groups[$key] = array(
                    'group' => $key,
                    'group_by' => $groupBy,
                    'leads' => 0,
                    'qualified' => 0,
                    'opportunities' => 0,
                    'won' => 0,
                    'unqualified' => 0,
                );
            }
            $groups[$key]['leads']++;
            $st = strtolower((string) ($r['status'] ?? ''));
            $qs = strtolower((string) ($r['qualification_status'] ?? ''));
            if (strpos($st, 'qualif') !== false || strpos($qs, 'qualif') !== false || strpos($st, 'convert') !== false || !empty($r['crm_opportunity_id'])) {
                $groups[$key]['qualified']++;
            }
            if (strpos($st, 'unqual') !== false) {
                $groups[$key]['unqualified']++;
            }
            $lid = (int) $r['id'];
            if (isset($oppMap[$lid])) {
                $groups[$key]['opportunities']++;
                if (!empty($oppMap[$lid]['won'])) {
                    $groups[$key]['won']++;
                }
            }
        }
        $out = array();
        foreach ($groups as $g) {
            $g['lead_to_qualified_rate'] = CrmReportFilterHelper::rate($g['qualified'], $g['leads']);
            $g['lead_to_opportunity_rate'] = CrmReportFilterHelper::rate($g['opportunities'], $g['leads']);
            $g['lead_to_won_rate'] = CrmReportFilterHelper::rate($g['won'], $g['leads']);
            $out[] = $g;
        }
        usort($out, function ($a, $b) { return $b['leads'] <=> $a['leads']; });
        $totL = array_sum(array_column($out, 'leads'));
        $totQ = array_sum(array_column($out, 'qualified'));
        $totO = array_sum(array_column($out, 'opportunities'));
        $totW = array_sum(array_column($out, 'won'));
        $totU = array_sum(array_column($out, 'unqualified'));
        return array(
            'summary' => array(
                'total_leads' => $totL,
                'qualified' => $totQ,
                'converted_to_opportunity' => $totO,
                'won_opportunities' => $totW,
                'unqualified' => $totU,
                'conversion_pct' => CrmReportFilterHelper::rate($totO, $totL),
                'lead_to_won_rate' => CrmReportFilterHelper::rate($totW, $totL),
                'group_by' => $groupBy,
            ),
            'rows' => $out,
            'charts' => array('conversion' => array_map(function ($r) {
                return array('stage' => $r['group'], 'value' => $r['leads']);
            }, array_slice($out, 0, 12))),
        );
    }

    public function responseTime(array $context, array $filters): array
    {
        $rows = $this->leadRows($context, $filters);
        $out = array();
        $times = array();
        $within = 0;
        $outside = 0;
        $never = 0;
        $slaHours = 24;
        foreach ($rows as $r) {
            $leadId = (int) $r['id'];
            $created = strtotime((string) ($r['created_at'] ?? '')) ?: null;
            $first = $this->firstActivityAt($context, $leadId);
            $hours = null;
            if ($created && $first) {
                $hours = max(0, ($first - $created) / 3600);
                $times[] = $hours;
                if ($hours <= $slaHours) {
                    $within++;
                } else {
                    $outside++;
                }
            } else {
                $never++;
            }
            $out[] = array(
                'lead_id' => (string) ($r['lead_no'] ?? $leadId),
                'company' => (string) ($r['company_name'] ?? ''),
                'owner_user_id' => (int) ($r['owner_user_id'] ?? 0),
                'source' => (string) ($r['source'] ?? ''),
                'campaign' => (string) ($r['campaign'] ?? ''),
                'created_at' => (string) ($r['created_at'] ?? ''),
                'first_activity_at' => $first ? date('Y-m-d H:i:s', $first) : null,
                'first_response_hours' => $hours !== null ? round($hours, 2) : null,
            );
        }
        sort($times);
        $avg = $times ? round(array_sum($times) / count($times), 2) : null;
        $med = null;
        if ($times) {
            $mid = (int) floor(count($times) / 2);
            $med = count($times) % 2 ? $times[$mid] : round(($times[$mid - 1] + $times[$mid]) / 2, 2);
        }
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array(
                'average_first_response_hours' => $avg,
                'median_first_response_hours' => $med,
                'contacted_within_sla' => $within,
                'outside_sla' => $outside,
                'never_contacted' => $never,
                'sla_hours' => $slaHours,
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function qualification(array $context, array $filters): array
    {
        $rows = $this->leadRows($context, $filters);
        $out = array();
        $qualified = 0;
        $unqualified = 0;
        $needs = 0;
        $scoreSum = 0;
        $scoreN = 0;
        foreach ($rows as $r) {
            $leadId = (int) $r['id'];
            $q = null;
            if ($this->model->tableExists('crm_qualifications')) {
                $q = $this->model->db()->table('crm_qualifications')->where('lead_id', $leadId)->orderBy('id', 'DESC')->get()->getRowArray();
            }
            $status = (string) ($q['status'] ?? $r['qualification_status'] ?? 'Pending');
            $score = (int) ($q['score_pct'] ?? $r['score'] ?? 0);
            if (stripos($status, 'qualif') !== false && stripos($status, 'unqual') === false) {
                $qualified++;
            } elseif (stripos($status, 'unqual') !== false) {
                $unqualified++;
            } else {
                $needs++;
            }
            if ($score > 0) {
                $scoreSum += $score;
                $scoreN++;
            }
            $criteria = json_decode((string) ($q['criteria_json'] ?? '{}'), true) ?: array();
            $out[] = array(
                'lead_id' => (string) ($r['lead_no'] ?? $leadId),
                'company' => (string) ($r['company_name'] ?? ''),
                'owner_user_id' => (int) ($r['owner_user_id'] ?? 0),
                'score' => $score,
                'qualification_result' => $status,
                'budget_confirmed' => !empty($criteria['budget']),
                'authority' => !empty($criteria['decision_maker']),
                'timeline' => !empty($criteria['timeline']),
                'fit' => !empty($criteria['fit']),
                'qualified_at' => (string) ($q['qualified_at'] ?? ''),
                'unqualified_reason' => (string) ($r['lost_notes'] ?? ''),
            );
        }
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array(
                'qualified' => $qualified,
                'unqualified' => $unqualified,
                'needs_more_information' => $needs,
                'average_qualification_score' => $scoreN ? round($scoreSum / $scoreN, 1) : 0,
                'average_time_to_qualify' => null,
                'average_time_to_qualify_note' => 'Requires consistent qualified_at coverage',
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function unqualified(array $context, array $filters): array
    {
        $filters['status'] = $filters['status'] ?: 'Unqualified';
        $rows = $this->leadRows($context, $filters);
        $out = array();
        $reasons = array();
        foreach ($rows as $r) {
            $st = strtolower((string) ($r['status'] ?? ''));
            $qs = strtolower((string) ($r['qualification_status'] ?? ''));
            if (strpos($st, 'unqual') === false && strpos($qs, 'unqual') === false && strpos($st, 'lost') === false) {
                continue;
            }
            $reason = trim((string) ($r['lost_notes'] ?? 'Unspecified'));
            $reasons[$reason] = ($reasons[$reason] ?? 0) + 1;
            $out[] = array(
                'lead_id' => (string) ($r['lead_no'] ?? $r['id']),
                'company' => (string) ($r['company_name'] ?? ''),
                'owner_user_id' => (int) ($r['owner_user_id'] ?? 0),
                'source' => (string) ($r['source'] ?? ''),
                'reason' => $reason,
                'status' => (string) ($r['status'] ?? ''),
            );
        }
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array('total' => count($out), 'reasons' => $reasons),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    protected function leadRows(array $context, array $filters): array
    {
        if (!$this->model->tableExists('sales_leads')) {
            return array();
        }
        $b = $this->model->db()->table('sales_leads');
        $this->model->applyTenant($b, $context);
        if ($this->model->db()->fieldExists('origin_module', 'sales_leads')) {
            $b->groupStart()->where('origin_module', 'crm')->orWhere('origin_module', '')->orWhere('origin_module IS NULL', null, false)->groupEnd();
        }
        CrmReportFilterHelper::applyDateRange($b, 'created_at', $filters);
        if (!empty($filters['owner_user_id'])) {
            $b->where('owner_user_id', (int) $filters['owner_user_id']);
        }
        if (!empty($filters['territory'])) {
            $b->where('territory', $filters['territory']);
        }
        if (!empty($filters['source'])) {
            $b->where('source', $filters['source']);
        }
        if (!empty($filters['campaign_id']) && $this->model->db()->fieldExists('campaign_id', 'sales_leads')) {
            $b->where('campaign_id', (int) $filters['campaign_id']);
        }
        if (!empty($filters['product'])) {
            $b->like('product_interest', $filters['product']);
        }
        if (!empty($filters['status'])) {
            $b->like('status', $filters['status']);
        }
        if (!empty($filters['q'])) {
            $q = $filters['q'];
            $b->groupStart()->like('lead_no', $q)->orLike('company_name', $q)->orLike('name', $q)->groupEnd();
        }
        $b->orderBy('id', 'DESC')->limit(5000);
        return $b->get()->getResultArray();
    }

    protected function normalizeStage(string $status): string
    {
        $s = trim($status);
        if (preg_match('/need\s*assessment/i', $s)) {
            return 'Needs Assessment';
        }
        $map = array(
            'new' => 'New', 'assigned' => 'Assigned', 'contacted' => 'Contacted',
            'demo scheduled' => 'Demo Scheduled', 'demo completed' => 'Demo Completed',
            'qualified' => 'Qualified', 'final qualified' => 'Qualified',
            'unqualified' => 'Unqualified', 'converted' => 'Converted',
        );
        $key = strtolower($s);
        return $map[$key] ?? $s;
    }

    protected function groupKey(array $r, string $groupBy): string
    {
        switch ($groupBy) {
            case 'source':
                return (string) ($r['source'] ?? 'Unknown') ?: 'Unknown';
            case 'campaign':
                return (string) ($r['campaign'] ?? ($r['campaign_id'] ?? 'None')) ?: 'None';
            case 'territory':
                return (string) ($r['territory'] ?? 'Unknown') ?: 'Unknown';
            case 'product':
                return (string) ($r['product_interest'] ?? 'Unknown') ?: 'Unknown';
            case 'owner':
            default:
                return (string) ($r['owner_user_id'] ?? 'Unassigned') ?: 'Unassigned';
        }
    }

    protected function oppByLead(array $context): array
    {
        $map = array();
        if (!$this->model->tableExists('crm_opportunities')) {
            return $map;
        }
        $b = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($b, $context);
        $b->where('lead_id IS NOT NULL', null, false)->limit(5000);
        foreach ($b->get()->getResultArray() as $o) {
            $lid = (int) ($o['lead_id'] ?? 0);
            if ($lid <= 0) {
                continue;
            }
            $won = strcasecmp((string) ($o['status'] ?? ''), 'Won') === 0 || strcasecmp((string) ($o['stage'] ?? ''), 'Won') === 0;
            $map[$lid] = array('id' => (int) $o['id'], 'won' => $won);
        }
        return $map;
    }

    protected function firstActivityAt(array $context, int $leadId): ?int
    {
        if ($leadId <= 0) {
            return null;
        }
        if ($this->model->tableExists('crm_timeline_events')) {
            $b = $this->model->db()->table('crm_timeline_events');
            $this->model->applyTenant($b, $context);
            $b->where('entity_type', 'lead')->where('entity_id', $leadId)
                ->groupStart()
                ->where('event_type', 'activity')
                ->orLike('event_type', 'contact')
                ->orLike('description', 'Call')
                ->groupEnd()
                ->orderBy('created_at', 'ASC')->limit(1);
            $row = $b->get()->getRowArray();
            if ($row && !empty($row['created_at'])) {
                return strtotime($row['created_at']) ?: null;
            }
        }
        if ($this->model->tableExists('sales_activities')) {
            $b = $this->model->db()->table('sales_activities');
            $this->model->applyTenant($b, $context);
            $b->where('related_entity_type', 'lead')->where('related_entity_id', $leadId)
                ->orderBy('created_at', 'ASC')->limit(1);
            $row = $b->get()->getRowArray();
            if ($row) {
                $ts = $row['start_at'] ?? $row['created_at'] ?? null;
                return $ts ? (strtotime($ts) ?: null) : null;
            }
        }
        return null;
    }
}
