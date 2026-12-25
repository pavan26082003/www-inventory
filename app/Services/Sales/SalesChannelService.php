<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesChannelService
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
        $this->access->assertCan($context, 'channel.view');
        if (!$this->model->tableExists('sales_channel_partners')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_channel_partners');
        $this->model->applyTenant($builder, $context);
        $builder->orderBy('id', 'DESC');
        return $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
    }
}
