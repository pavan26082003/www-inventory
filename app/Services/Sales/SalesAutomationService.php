<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesAutomationService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function dueRules(array $context): array
    {
        if (!$this->model->tableExists('sales_automation_rules')) {
            return array();
        }
        $builder = $this->model->db()->table('sales_automation_rules')->where('is_active', 1);
        $this->model->applyTenant($builder, $context);
        return $builder->get()->getResultArray();
    }
}
