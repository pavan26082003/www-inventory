<?php

namespace App\Services\Sales;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

/**
 * Per-user Sales/CRM dashboard layouts. PHP 7.4. No tenant_id.
 */
class SalesWorkspaceLayoutService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        try {
            (new SalesCrmSchemaInstaller($this->model->db()))->ensureWorkspaceDashboardsSchema();
        } catch (\Throwable $e) {
        }
    }

    public function catalog(string $module): array
    {
        if ($module === 'crm') {
            return array_merge($this->kpiCatalog('crm'), array(
                array('id' => 'source', 'label' => 'Leads by source', 'span' => 2),
                array('id' => 'funnel', 'label' => 'Lead funnel', 'span' => 2),
                array('id' => 'trend', 'label' => 'Lead trend', 'span' => 2),
                array('id' => 'owners', 'label' => 'Owner performance', 'span' => 2),
                array('id' => 'recent', 'label' => 'Recent leads', 'span' => 2),
                array('id' => 'activities', 'label' => 'Upcoming activities', 'span' => 2),
            ));
        }
        return array_merge($this->kpiCatalog('sales'), array(
            array('id' => 'todays_work', 'label' => "Today's work", 'span' => 4),
            array('id' => 'target', 'label' => 'Sales target', 'span' => 2),
            array('id' => 'pipeline', 'label' => 'Pipeline by stage', 'span' => 2),
            array('id' => 'attention', 'label' => 'Attention required', 'span' => 4),
            array('id' => 'collections', 'label' => 'Collections snapshot', 'span' => 2),
            array('id' => 'quotes', 'label' => 'Quotations snapshot', 'span' => 2),
        ));
    }

    public function kpiCatalog(string $module): array
    {
        if ($module === 'crm') {
            $labels = array(
                'total_leads' => 'Total leads',
                'new_leads' => 'New leads',
                'qualified' => 'Qualified leads',
                'open_opps' => 'Open opportunities',
                'pipeline' => 'CRM pipeline',
                'sales_ready' => 'Sales ready',
                'handed' => 'Handed to sales',
                'weighted' => 'Weighted pipeline',
                'won_rev' => 'Won revenue',
                'lost_rev' => 'Lost revenue',
                'conversion' => 'Lead conversion %',
                'followups' => 'Follow-ups due',
                'overdue_fu' => 'Overdue follow-ups',
                'closing' => 'Closing this month',
            );
        } else {
            $labels = array(
                'open_inquiries' => 'Open inquiries',
                'open_deals' => 'Open deals',
                'pipeline_value' => 'Pipeline value',
                'expected_value' => 'Expected value',
                'open_quotations' => 'Open quotations',
                'quotes_awaiting' => 'Quotes awaiting response',
                'orders_period' => 'Orders in period',
                'order_value_period' => 'Order value in period',
                'outstanding' => 'Outstanding invoices',
                'collected_period' => 'Collected in period',
                'won_deals' => 'Won deals',
                'lost_deals' => 'Lost deals',
                'win_rate' => 'Win rate',
                'avg_cycle' => 'Avg sales cycle',
                'crm_handoffs' => 'CRM handoffs pending',
                'sales_target' => 'Sales target',
            );
        }
        $out = array();
        foreach ($labels as $id => $label) {
            $out[] = array('id' => 'kpi:' . $id, 'label' => $label, 'span' => 1, 'kind' => 'kpi');
        }
        return $out;
    }

    public function defaultLayout(string $module): array
    {
        $widgets = array();
        foreach ($this->kpiCatalog($module) as $item) {
            $widgets[] = array('id' => $item['id'], 'span' => 1);
        }
        if ($module === 'crm') {
            $widgets[] = array('id' => 'source', 'span' => 2);
            $widgets[] = array('id' => 'funnel', 'span' => 2);
            $widgets[] = array('id' => 'trend', 'span' => 2);
            $widgets[] = array('id' => 'owners', 'span' => 2);
            $widgets[] = array('id' => 'recent', 'span' => 2);
            $widgets[] = array('id' => 'activities', 'span' => 2);
        } else {
            $widgets[] = array('id' => 'todays_work', 'span' => 4);
            $widgets[] = array('id' => 'target', 'span' => 2);
            $widgets[] = array('id' => 'pipeline', 'span' => 2);
            $widgets[] = array('id' => 'attention', 'span' => 4);
        }
        return array('widgets' => $widgets);
    }

    public function get(array $context, string $module): array
    {
        $module = $this->normModule($module);
        $layout = $this->defaultLayout($module);
        $db = $this->model->db();
        if ($db && $this->model->tableExists('sales_workspace_layouts')) {
            $row = $this->scope($db->table('sales_workspace_layouts'), $context)
                ->where('module', $module)
                ->where('user_id', $this->model->userId($context))
                ->get()
                ->getRowArray();
            if ($row && !empty($row['layout_json'])) {
                $decoded = json_decode((string) $row['layout_json'], true);
                $widgets = (is_array($decoded) && isset($decoded['widgets']) && is_array($decoded['widgets']))
                    ? $decoded['widgets']
                    : array();
                if ($widgets) {
                    $layout = array('widgets' => $this->sanitizeWidgets($module, $this->expandLegacyKpis($module, $widgets)));
                }
            }
        }
        $reports = array();
        try {
            $reports = (new SalesSavedReportService())->list($context, $module);
        } catch (\Throwable $e) {
            $reports = array('items' => array());
        }
        return array(
            'module' => $module,
            'layout' => $layout,
            'defaults' => $this->defaultLayout($module),
            'catalog' => $this->catalog($module),
            'saved_reports' => $reports['items'] ?? array(),
        );
    }

    public function save(array $context, string $module, array $payload): array
    {
        $module = $this->normModule($module);
        $widgets = $payload['widgets'] ?? (($payload['layout']['widgets'] ?? array()));
        if (!is_array($widgets)) {
            $widgets = array();
        }
        $layout = array('widgets' => $this->sanitizeWidgets($module, $widgets));
        $db = $this->model->db();
        if (!$db || !$this->model->tableExists('sales_workspace_layouts')) {
            throw new \RuntimeException('Dashboard layout table is not available.');
        }
        $now = date('Y-m-d H:i:s');
        $userId = $this->model->userId($context);
        $companyId = max(1, $this->model->companyId($context));
        $brandId = max(1, $this->model->brandId($context));
        $existing = $this->scope($db->table('sales_workspace_layouts'), $context)
            ->where('module', $module)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();
        $json = json_encode($layout);
        if ($existing) {
            $db->table('sales_workspace_layouts')->where('id', (int) $existing['id'])->update(array(
                'layout_json' => $json,
                'updated_at' => $now,
            ));
        } else {
            $db->table('sales_workspace_layouts')->insert(array(
                'company_id' => $companyId,
                'brand_id' => $brandId,
                'user_id' => $userId,
                'module' => $module,
                'layout_json' => $json,
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
        return $this->get($context, $module);
    }

    public function reset(array $context, string $module): array
    {
        return $this->save($context, $module, $this->defaultLayout($this->normModule($module)));
    }

    public function pinReport(array $context, string $module, int $reportId, string $name = '', string $reportKey = ''): array
    {
        $module = $this->normModule($module);
        $pack = $this->get($context, $module);
        $widgets = (isset($pack['layout']['widgets']) && is_array($pack['layout']['widgets']))
            ? $pack['layout']['widgets']
            : array();
        $wid = 'report:' . max(0, $reportId);
        if ($reportKey !== '') {
            $wid = 'report:' . preg_replace('/[^a-z0-9_\-]+/i', '', $reportKey);
        }
        foreach ($widgets as $w) {
            if (($w['id'] ?? '') === $wid) {
                return $pack;
            }
        }
        $widgets[] = array(
            'id' => $wid,
            'span' => 2,
            'report_id' => $reportId,
            'report_key' => $reportKey,
            'name' => $name !== '' ? $name : ($reportKey !== '' ? $reportKey : ('Report #' . $reportId)),
        );
        return $this->save($context, $module, array('widgets' => $widgets));
    }

    protected function sanitizeWidgets(string $module, array $widgets): array
    {
        $allowed = array();
        foreach ($this->catalog($module) as $item) {
            $allowed[$item['id']] = $item;
        }
        $out = array();
        $seen = array();
        foreach ($widgets as $w) {
            if (!is_array($w)) {
                continue;
            }
            $id = trim((string) ($w['id'] ?? ''));
            if ($id === '' || isset($seen[$id])) {
                continue;
            }
            $isReport = (bool) preg_match('/^report:[a-z0-9_\-]+$/i', $id);
            if (!$isReport && !isset($allowed[$id])) {
                continue;
            }
            $span = (int) ($w['span'] ?? ($allowed[$id]['span'] ?? 1));
            if ($span !== 1 && $span !== 2 && $span !== 4) {
                $span = (int) ($allowed[$id]['span'] ?? 1);
            }
            if (strpos($id, 'kpi:') === 0) {
                $span = 1;
            }
            if ($isReport) {
                $span = 4;
            }
            $row = array('id' => $id, 'span' => $span);
            if ($isReport) {
                $row['report_id'] = (int) ($w['report_id'] ?? 0);
                $row['report_key'] = trim((string) ($w['report_key'] ?? substr($id, 7)));
                $row['name'] = trim((string) ($w['name'] ?? ''));
            }
            $out[] = $row;
            $seen[$id] = true;
            if (count($out) >= 40) {
                break;
            }
        }
        if (!$out) {
            return $this->defaultLayout($module)['widgets'];
        }
        return $out;
    }

    protected function expandLegacyKpis(string $module, array $widgets): array
    {
        $out = array();
        foreach ($widgets as $w) {
            if (!is_array($w)) {
                continue;
            }
            if (($w['id'] ?? '') !== 'kpis') {
                $out[] = $w;
                continue;
            }
            foreach ($this->kpiCatalog($module) as $item) {
                $out[] = array('id' => $item['id'], 'span' => 1);
            }
        }
        return $out;
    }

    protected function normModule(string $module): string
    {
        return strtolower(trim($module)) === 'crm' ? 'crm' : 'sales';
    }

    protected function scope($builder, array $context)
    {
        return $this->model->applyTenant($builder, $context);
    }
}
