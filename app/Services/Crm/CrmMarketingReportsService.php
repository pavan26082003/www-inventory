<?php

namespace App\Services\Crm;

/**
 * Marketing reports — reuses Phase 4 analytics definitions (no divergent formulas).
 */
class CrmMarketingReportsService
{
    public function campaignPerformance(array $context, array $filters): array
    {
        $list = (new CrmCampaignService())->list($context, array(
            'page' => 1,
            'per_page' => 200,
            'status' => $filters['status'] ?? '',
            'channel' => $filters['source'] ?? '',
            'owner_user_id' => $filters['owner_user_id'] ?? null,
            'date_from' => $filters['from'] ?? '',
            'date_to' => $filters['to'] ?? '',
            'q' => $filters['q'] ?? '',
        ));
        $rows = $list['items'] ?? array();
        $page = CrmReportFilterHelper::paginate($rows, $filters);
        return array(
            'summary' => array(
                'campaigns' => count($rows),
                'total_leads' => array_sum(array_map(function ($r) { return (int) ($r['leads'] ?? 0); }, $rows)),
                'total_won' => array_sum(array_map(function ($r) { return (int) ($r['won_opportunities'] ?? 0); }, $rows)),
                'note' => 'Metrics use Phase 4 CrmCampaignAnalyticsService definitions',
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function sourcePerformance(array $context, array $filters): array
    {
        $list = (new CrmLeadSourceAnalyticsService())->list($context, $filters);
        $rows = $list['items'] ?? array();
        $page = CrmReportFilterHelper::paginate($rows, $filters);
        return array(
            'summary' => array(
                'sources' => count($rows),
                'note' => 'Metrics use Phase 4 CrmLeadSourceAnalyticsService definitions',
            ),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }

    public function attribution(array $context, array $filters): array
    {
        $view = $filters['attribution_view'] ?? 'last_touch';
        $campList = (new CrmCampaignService())->list($context, array('per_page' => 50, 'page' => 1));
        $analytics = new CrmCampaignAnalyticsService();
        $items = array();
        foreach ($campList['items'] ?? array() as $c) {
            $attr = $analytics->attribution($context, (int) $c['id']);
            foreach ($attr['items'] ?? array() as $row) {
                $items[] = array_merge($row, array(
                    'campaign_id' => (int) $c['id'],
                    'campaign_name' => (string) ($c['name'] ?? ''),
                    'attribution_view' => $view,
                ));
            }
        }
        if (!empty($filters['from']) || !empty($filters['campaign_id'])) {
            // lightweight filter
            if (!empty($filters['campaign_id'])) {
                $cid = (int) $filters['campaign_id'];
                $items = array_values(array_filter($items, function ($r) use ($cid) {
                    return (int) ($r['campaign_id'] ?? 0) === $cid;
                }));
            }
        }
        $page = CrmReportFilterHelper::paginate($items, $filters);
        return array(
            'summary' => array('total' => count($items), 'attribution_view' => $view),
            'rows' => $page['rows'],
            'pagination' => $page['pagination'],
        );
    }
}
