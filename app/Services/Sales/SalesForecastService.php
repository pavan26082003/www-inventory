<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesForecastService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'forecasts.view');
        $dash = new SalesDashboardService();
        $period = $dash->resolvePeriod($filters);
        $overview = $dash->overview($context, $filters);
        $pipeline = (float) ($overview['pipeline_value'] ?? 0);
        $weighted = (float) ($overview['expected_value'] ?? 0);
        $won = (float) ($overview['sales_achieved'] ?? 0);
        $target = (float) ($overview['sales_target'] ?? 0);
        $commit = round($weighted * 0.85, 2);
        $bestCase = round($pipeline * 0.95, 2);
        return array(
            'items' => array(array(
                'period' => $period['label'],
                'pipeline' => $pipeline,
                'weighted' => $weighted,
                'best_case' => $bestCase,
                'commit' => $commit,
                'closed_won' => $won,
                'target' => $target,
                'gap' => max(0, $target - $won),
            )),
            'total' => 1,
            'period' => $period,
        );
    }
}
