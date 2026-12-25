<?php

namespace App\Models\Sales;

class SalesDashboardModel
{
    public function overview(array $context = array(), array $filters = array()): array
    {
        $service = new \App\Services\Sales\SalesDashboardService();
        $kpis = $service->overview($context, $filters);
        $pipeline = array();
        $activities = array();
        try {
            $oppFilters = array('per_page' => 100);
            if (!empty($filters['type'])) {
                $oppFilters['type'] = $filters['type'];
            }
            $pipeline = (new \App\Services\Sales\SalesOpportunityService())->list($context, $oppFilters);
        } catch (\Throwable $e) {
            $pipeline = array('items' => array());
        }
        try {
            $activities = (new \App\Services\Sales\SalesActivityService())->list($context, array('per_page' => 20));
        } catch (\Throwable $e) {
            $activities = array('items' => array());
        }
        return array(
            'kpis' => $kpis,
            'pipeline' => $pipeline['items'] ?? array(),
            'trend' => array(),
            'deals' => array_slice($pipeline['items'] ?? array(), 0, 5),
            'activities' => $activities['items'] ?? array(),
            'context' => $context,
        );
    }
}
