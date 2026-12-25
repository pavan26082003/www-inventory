<?php

namespace App\Models\Home;

use App\Models\Crm\CrmDashboardModel;
use App\Models\Crm\CrmSalesHandoffModel;

/**
 * Unified Home dashboard — single merged KPI set across CRM + Sales.
 * PHP 7.4 compatible.
 *
 * Home is only exposed when both modules are entitled. Each side is loaded
 * defensively so a CRM or Sales schema gap never blanks the whole page.
 */
class HomeDashboardModel extends HomeBaseModel
{
    protected $table = 'home_dashboard_widgets';

    public function overview(array $context): array
    {
        $crmOverview = array('kpis' => array(), 'sources' => array(), 'recent_leads' => array());
        try {
            $crmOverview = (new CrmDashboardModel($this->db))->overview($context);
        } catch (\Throwable $e) {
            log_message('error', 'Home CRM overview failed: ' . $e->getMessage());
        }

        $salesKpis = array();
        try {
            $salesKpis = (new \App\Services\Sales\SalesDashboardService())->overview($context);
        } catch (\Throwable $e) {
            log_message('error', 'Home Sales overview failed: ' . $e->getMessage());
            $salesKpis = array();
        }

        $ck = $crmOverview['kpis'] ?? array();
        $leadsGenerated = (int) ($ck['leads_generated'] ?? 0);
        $qualified = (int) ($ck['qualified_leads'] ?? 0);
        $sent = (int) ($ck['sent_to_sales'] ?? 0);
        if ($sent <= 0) {
            $sent = $this->countHandoffs($context);
        }
        $qualPct = (float) ($ck['qualification_pct'] ?? 0);
        $openPipeline = (float) ($salesKpis['open_pipeline'] ?? $salesKpis['pipeline_value'] ?? 0);
        $weighted = (float) ($salesKpis['weighted_pipeline'] ?? 0);
        $wonRevenue = (float) ($salesKpis['won_revenue'] ?? $salesKpis['sales_achieved'] ?? 0);
        $winRate = (float) ($salesKpis['win_rate'] ?? 0);
        $outstanding = (float) ($salesKpis['outstanding_invoices'] ?? $salesKpis['outstanding'] ?? 0);
        $target = (float) ($salesKpis['sales_target'] ?? 0);
        $achieved = (float) ($salesKpis['sales_achieved'] ?? $wonRevenue);
        $achPct = $target > 0 ? round(($achieved / $target) * 100, 1) : 0;
        $pendingQuotes = (int) ($salesKpis['pending_quotations'] ?? 0);
        $openOpps = (int) ($salesKpis['open_opportunities'] ?? 0);
        $wonOpps = (int) ($salesKpis['won_opportunities'] ?? 0);
        $handoffsPending = (int) ($salesKpis['crm_handoffs_pending'] ?? 0);

        $mergedKpis = array(
            array('key' => 'leads_generated', 'label' => 'Leads Generated', 'value' => $leadsGenerated, 'href' => '#crm/leads'),
            array('key' => 'qualified', 'label' => 'Qualified', 'value' => $qualified, 'href' => '#crm/leads'),
            array('key' => 'sent_to_sales', 'label' => 'Handed to Sales', 'value' => $sent, 'href' => '#crm/opportunities'),
            array('key' => 'lead_conversion', 'label' => 'Lead → Qualify %', 'value' => $qualPct, 'suffix' => '%', 'href' => '#crm/reports/crm-conversion'),
            array('key' => 'handoffs_pending', 'label' => 'Handoffs Pending', 'value' => $handoffsPending, 'href' => '#crm/opportunities'),
            array('key' => 'open_pipeline', 'label' => 'Open Pipeline', 'value' => $openPipeline, 'money' => true, 'href' => '#sales/pipeline'),
            array('key' => 'weighted_pipeline', 'label' => 'Weighted Pipeline', 'value' => $weighted, 'money' => true, 'href' => '#sales/pipeline'),
            array('key' => 'won_revenue', 'label' => 'Actual Won Revenue', 'value' => $wonRevenue, 'money' => true, 'href' => '#sales/opportunities?view=won'),
            array('key' => 'win_rate', 'label' => 'Win Rate', 'value' => $winRate, 'suffix' => '%', 'href' => '#sales/reports/sales-wonlost'),
            array('key' => 'pending_quotes', 'label' => 'Pending Quotes', 'value' => $pendingQuotes, 'href' => '#sales/quotations'),
            array('key' => 'target_achievement', 'label' => 'Target Achievement', 'value' => $achPct, 'suffix' => '%', 'href' => '#sales/targets'),
            array('key' => 'outstanding', 'label' => 'Outstanding', 'value' => $outstanding, 'money' => true, 'href' => '#sales/invoices'),
        );

        $journey = array(
            array('stage' => 'Leads', 'value' => $leadsGenerated),
            array('stage' => 'Qualified', 'value' => $qualified),
            array('stage' => 'Handed to Sales', 'value' => $sent),
            array('stage' => 'Open Opportunities', 'value' => $openOpps),
            array('stage' => 'Won Deals', 'value' => $wonOpps),
        );

        $this->ensureDefaultWidgets($context);

        return array(
            'module' => 'home',
            'layout' => 'unified',
            'title' => 'Home Dashboard',
            'subtitle' => 'Lead generation through revenue in one view',
            'kpis' => $mergedKpis,
            'journey_funnel' => $journey,
            'pipeline_by_stage' => $salesKpis['pipeline_by_stage'] ?? array(),
            'target' => array(
                'target' => $target,
                'achieved' => $achieved,
                'remaining' => max(0, $target - $achieved),
                'pct' => $achPct,
            ),
            'sources' => $this->normalizeSources($crmOverview['sources'] ?? ($crmOverview['top_lead_sources'] ?? array())),
            'recent_leads' => $crmOverview['recent_leads'] ?? array(),
            'hot_opportunities' => $this->hotOpportunities($context),
            'sales_kpis' => $salesKpis,
            'crm_kpis' => $ck,
            'note' => 'Qualified leads are not revenue. Only Won deals count toward sales.',
            'role_workspace' => $salesKpis['role_workspace'] ?? ($crmOverview['role_workspace'] ?? array()),
        );
    }

    protected function countHandoffs(array $context): int
    {
        try {
            $model = new CrmSalesHandoffModel($this->db);
            if (!$model->tableExists('crm_sales_handoffs')) {
                return 0;
            }
            $builder = $this->db->table('crm_sales_handoffs');
            $this->applyTenant($builder, $context);
            return (int) $builder->countAllResults();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function normalizeSources(array $sources): array
    {
        $out = array();
        foreach ($sources as $s) {
            if (!is_array($s)) {
                continue;
            }
            $out[] = array(
                'name' => (string) ($s['name'] ?? $s['source'] ?? '—'),
                'v' => (float) ($s['v'] ?? $s['leads'] ?? $s['count'] ?? 0),
                'leads' => (int) ($s['leads'] ?? $s['v'] ?? $s['count'] ?? 0),
                'id' => $s['id'] ?? null,
                'code' => $s['code'] ?? null,
            );
        }
        return $out;
    }

    protected function hotOpportunities(array $context): array
    {
        try {
            if (!$this->tableExists('sales_deals')) {
                return array();
            }
            $builder = $this->db->table('sales_deals');
            $this->applyTenant($builder, $context);
            $access = new \App\Services\Sales\SalesAccessService();
            $access->scopeOwnRecords($builder, $context);
            $builder->whereNotIn('status', array('Won', 'Lost', 'Cancelled', 'Closed Lost', 'Closed Won'));
            if ($this->db->fieldExists('deleted_at', 'sales_deals')) {
                $builder->where('deleted_at', null);
            }
            $builder->orderBy('amount', 'DESC')->limit(6);
            $rows = $builder->get()->getResultArray();
            $out = array();
            foreach ($rows as $r) {
                $out[] = array(
                    'id' => (string) ($r['deal_no'] ?? $r['id'] ?? ''),
                    'numeric_id' => (int) ($r['id'] ?? 0),
                    'name' => (string) ($r['name'] ?? $r['title'] ?? $r['deal_no'] ?? 'Deal'),
                    'company' => (string) ($r['account_name'] ?? $r['customer_name'] ?? ''),
                    'stage' => (string) ($r['stage'] ?? $r['status'] ?? ''),
                    'amount' => (float) ($r['amount'] ?? 0),
                );
            }
            return $out;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function listDefaultWidgets(): array
    {
        return array(
            array('widget_key' => 'unified_overview', 'title' => 'Business Overview', 'module_key' => 'home', 'sort_order' => 1),
        );
    }

    public function ensureDefaultWidgets(array $context): void
    {
        if (!$this->tableExists($this->table)) {
            return;
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        if ($builder->countAllResults() > 0) {
            return;
        }
        foreach ($this->listDefaultWidgets() as $w) {
            try {
                $w['company_id'] = $this->companyId($context);
                $w['brand_id'] = $this->brandId($context);
                $w['is_visible'] = 1;
                $w['created_at'] = date('Y-m-d H:i:s');
                $this->db->table($this->table)->insert($w);
            } catch (\Throwable $e) {
            }
        }
    }
}
