<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

class CrmHandoffReportsService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function summary(array $context, array $filters): array
    {
        $rows = $this->handoffRows($context, $filters);
        $counts = array('Pending' => 0, 'Accepted' => 0, 'Rejected' => 0, 'Processing' => 0, 'Completed' => 0, 'Failed' => 0);
        $acceptTimes = array();
        $out = array();
        foreach ($rows as $h) {
            $st = (string) ($h['status'] ?? 'Pending');
            if (!isset($counts[$st])) {
                $counts[$st] = 0;
            }
            $counts[$st]++;
            if (!empty($h['created_at']) && !empty($h['accepted_at'])) {
                $acceptTimes[] = max(0, (strtotime($h['accepted_at']) - strtotime($h['created_at'])) / 3600);
            }
            $ref = trim((string) ($h['sales_record_ref'] ?? ''));
            $out[] = array(
                'id' => (int) $h['id'],
                'handoff_no' => (string) ($h['handoff_no'] ?? ''),
                'opportunity_id' => (int) ($h['opportunity_id'] ?? 0),
                'account_id' => (int) ($h['account_id'] ?? 0),
                'crm_owner_user_id' => (int) ($h['crm_owner_user_id'] ?? 0),
                'sales_owner_user_id' => (int) ($h['sales_owner_user_id'] ?? 0),
                'value' => (float) ($h['final_value'] ?? 0),
                'created_at' => (string) ($h['created_at'] ?? ''),
                'accepted_at' => (string) ($h['accepted_at'] ?? ''),
                'status' => $st,
                'sales_record_ref' => $ref !== '' ? $ref : null,
                'open_in_sales' => $ref !== '' ? '#sales/opportunities/' . rawurlencode($ref) : null,
            );
        }
        $total = count($rows);
        $accepted = ($counts['Accepted'] ?? 0) + ($counts['Completed'] ?? 0);
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array(
                'total_handoffs' => $total,
                'by_status' => $counts,
                'acceptance_rate' => CrmReportFilterHelper::rate($accepted, $total),
                'average_acceptance_hours' => $acceptTimes ? round(array_sum($acceptTimes) / count($acceptTimes), 2) : null,
                'failed_handoffs' => (int) ($counts['Failed'] ?? 0) + (int) ($counts['Rejected'] ?? 0),
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function aging(array $context, array $filters): array
    {
        $rows = $this->handoffRows($context, $filters);
        $buckets = array('< 1 day' => 0, '1–2 days' => 2, '3–5 days' => 5, '6–10 days' => 10, '10+ days' => null);
        // Fix first bucket: days <= 0 means < 1
        $bucketDefs = array('< 1 day' => 0, '1–2 days' => 2, '3–5 days' => 5, '6–10 days' => 10, '10+ days' => null);
        $counts = array_fill_keys(array_keys($bucketDefs), 0);
        $out = array();
        $now = time();
        foreach ($rows as $h) {
            $st = strtolower((string) ($h['status'] ?? ''));
            if (!in_array($st, array('pending', 'processing'), true)) {
                continue;
            }
            $created = strtotime((string) ($h['created_at'] ?? 'now')) ?: $now;
            $days = (int) floor(max(0, ($now - $created) / 86400));
            $bucket = CrmReportFilterHelper::agingBucket($days, $bucketDefs);
            $counts[$bucket]++;
            $out[] = array(
                'handoff_no' => (string) ($h['handoff_no'] ?? ''),
                'status' => (string) ($h['status'] ?? ''),
                'value' => (float) ($h['final_value'] ?? 0),
                'age_days' => $days,
                'aging_bucket' => $bucket,
                'created_at' => (string) ($h['created_at'] ?? ''),
            );
        }
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array('summary' => array('pending_processing' => count($out), 'buckets' => $counts), 'rows' => $page['rows'], 'pagination' => $page['pagination']);
    }

    public function wonToSales(array $context, array $filters): array
    {
        if (!$this->model->tableExists('crm_opportunities')) {
            return array('summary' => array(), 'rows' => array());
        }
        $b = $this->model->db()->table('crm_opportunities');
        $this->model->applyTenant($b, $context);
        $b->groupStart()->where('status', 'Won')->orWhere('stage', 'Won')->groupEnd();
        CrmReportFilterHelper::applyDateRange($b, 'won_at', $filters);
        $opps = $b->orderBy('id', 'DESC')->limit(2000)->get()->getResultArray();

        $crmWon = count($opps);
        $handoffsCreated = 0;
        $handoffsAccepted = 0;
        $deals = 0;
        $out = array();
        foreach ($opps as $o) {
            $h = null;
            if ($this->model->tableExists('crm_sales_handoffs')) {
                $h = $this->model->db()->table('crm_sales_handoffs')->where('opportunity_id', (int) $o['id'])->orderBy('id', 'DESC')->get()->getRowArray();
            }
            $hasH = !empty($h);
            if ($hasH) {
                $handoffsCreated++;
            }
            $acc = $hasH && in_array(strtolower((string) ($h['status'] ?? '')), array('accepted', 'completed', 'processing'), true);
            if ($acc) {
                $handoffsAccepted++;
            }
            $ref = $hasH ? trim((string) ($h['sales_record_ref'] ?? '')) : '';
            if ($ref !== '') {
                $deals++;
            }
            $out[] = array(
                'opportunity' => (string) ($o['opp_no'] ?? $o['id']),
                'name' => (string) ($o['name'] ?? ''),
                'won_value' => (float) ($o['won_value'] ?? $o['expected_value'] ?? 0),
                'handoff_created' => $hasH,
                'handoff_accepted' => $acc,
                'sales_deal' => $ref !== '' ? $ref : null,
                'open_in_sales' => $ref !== '' ? '#sales/opportunities/' . rawurlencode($ref) : null,
            );
        }
        $page = CrmReportFilterHelper::paginate($out, $filters);
        return array(
            'summary' => array(
                'crm_won_count' => $crmWon,
                'handoffs_created' => $handoffsCreated,
                'handoffs_accepted' => $handoffsAccepted,
                'sales_deals_created' => $deals,
                'commercial_customers' => null,
                'commercial_customers_note' => 'Uses Phase 3 customer rule; not inferred from Accepted alone',
                'won_to_handoff_rate' => CrmReportFilterHelper::rate($handoffsCreated, $crmWon),
                'handoff_acceptance_rate' => CrmReportFilterHelper::rate($handoffsAccepted, $handoffsCreated),
                'won_to_sales_deal_rate' => CrmReportFilterHelper::rate($deals, $crmWon),
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    protected function handoffRows(array $context, array $filters): array
    {
        if (!$this->model->tableExists('crm_sales_handoffs')) {
            return array();
        }
        $b = $this->model->db()->table('crm_sales_handoffs');
        $this->model->applyTenant($b, $context);
        CrmReportFilterHelper::applyDateRange($b, 'created_at', $filters);
        if (!empty($filters['status'])) {
            $b->where('status', $filters['status']);
        }
        $b->orderBy('id', 'DESC')->limit(2000);
        return $b->get()->getResultArray();
    }
}
