<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesIncentiveService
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

    public function list(array $context): array
    {
        $this->access->assertCan($context, 'incentives.view');
        if (!$this->model->tableExists('sales_incentive_plans')) {
            return array('items' => array(), 'total' => 0);
        }
        $rows = $this->model->db()->table('sales_incentive_plans');
        $this->model->applyTenant($rows, $context);
        $items = $rows->orderBy('id', 'DESC')->get()->getResultArray();
        return array('items' => $items, 'total' => count($items));
    }
}
