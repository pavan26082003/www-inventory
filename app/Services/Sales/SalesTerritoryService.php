<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesTerritoryService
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

    public function listTerritories(array $context): array
    {
        $this->access->assertCan($context, 'settings.manage');
        return $this->listTable('sales_territories', $context);
    }

    public function listTeams(array $context): array
    {
        $this->access->assertCan($context, 'settings.manage');
        return $this->listTable('sales_teams', $context);
    }

    public function listOrgUnits(array $context): array
    {
        $this->access->assertCan($context, 'settings.manage');
        return $this->listTable('sales_org_units', $context);
    }

    protected function listTable(string $table, array $context): array
    {
        if (!$this->model->tableExists($table)) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table($table);
        $this->model->applyTenant($builder, $context);
        $rows = $builder->orderBy('id', 'ASC')->get()->getResultArray();
        return array('items' => $rows, 'total' => count($rows));
    }
}
