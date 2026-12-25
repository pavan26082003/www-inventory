<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesTargetService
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
        $this->access->assertCan($context, 'targets.view');
        if (!$this->model->tableExists('sales_targets')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_targets');
        $this->model->applyTenant($builder, $context);
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $catalog = new SalesCatalogService();
        $page['items'] = array_map(function ($row) use ($context, $catalog) {
            $mapped = $catalog->mapTarget($row);
            if (($mapped['achieved'] ?? 0) <= 0) {
                $mapped['achieved'] = $this->computeAchieved($context, $row);
            }
            $target = (float) ($mapped['target'] ?? 0);
            $achieved = (float) ($mapped['achieved'] ?? 0);
            if ((int) ($mapped['owner_user_id'] ?? 0) > 0 && ($mapped['name'] ?? '') === '') {
                $mapped['name'] = $this->personName((int) $mapped['owner_user_id']);
            }
            if (($mapped['name'] ?? '') === '') {
                $mapped['name'] = ucfirst((string) ($mapped['scope'] ?? 'Company'));
            }
            if ($target <= 0) {
                $mapped['remaining'] = null;
                $mapped['achievement_pct'] = null;
                $mapped['status'] = 'Not Set';
                return $mapped;
            }
            $mapped['remaining'] = max(0, $target - $achieved);
            $mapped['achievement_pct'] = round($achieved / $target * 100, 1);
            if ($achieved >= $target) {
                $mapped['status'] = 'Exceeded';
            } elseif ($achieved >= $target * 0.8) {
                $mapped['status'] = 'On Track';
            } else {
                $mapped['status'] = 'Behind';
            }
            return $mapped;
        }, $page['items']);
        return $page;
    }

    protected function computeAchieved(array $context, array $row): float
    {
        $metric = strtolower((string) ($row['metric'] ?? $row['type'] ?? 'revenue'));
        $since = (string) ($row['period_start'] ?? date('Y-m-01'));
        $until = (string) ($row['period_end'] ?? date('Y-m-d'));
        $ownerId = (int) ($row['owner_user_id'] ?? $row['user_id'] ?? 0);
        if (in_array($metric, array('call', 'calls', 'visit', 'visits', 'meeting', 'meetings'), true) && $this->model->tableExists('sales_activities')) {
            $type = $metric === 'meetings' || $metric === 'meeting' ? 'meeting' : (strpos($metric, 'visit') === 0 ? 'visit' : 'call');
            $b = $this->model->db()->table('sales_activities')->where('type', $type);
            $this->model->applyTenant($b, $context);
            if ($ownerId > 0) {
                $b->where('owner_user_id', $ownerId);
            }
            $b->where('created_at >=', $since)->where('created_at <=', $until . ' 23:59:59');
            return (float) $b->countAllResults();
        }
        if ($this->model->tableExists('sales_deals')) {
            $b = $this->model->db()->table('sales_deals')->where('status', 'Won');
            $this->model->applyTenant($b, $context);
            if ($ownerId > 0) {
                $b->where('owner_user_id', $ownerId);
            }
            if ($this->model->db()->fieldExists('won_at', 'sales_deals')) {
                $b->where('won_at >=', $since)->where('won_at <=', $until . ' 23:59:59');
            }
            $col = $this->model->db()->fieldExists('won_amount', 'sales_deals') ? 'won_amount' : 'amount';
            $b->selectSum($col, 'total');
            return (float) ($b->get()->getRowArray()['total'] ?? 0);
        }
        return 0.0;
    }

    protected function personName(int $userId): string
    {
        if ($userId <= 0) {
            return '';
        }
        try {
            $row = \Config\ERP_Database::ci()->table('erp_users')->select('display_name')->where('id', $userId)->get()->getRowArray();
            return trim((string) ($row['display_name'] ?? ''));
        } catch (\Throwable $e) {
            return '';
        }
    }
}
