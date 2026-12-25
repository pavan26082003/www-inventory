<?php

namespace Api\V1\finance;

/**
 * ReportsApiController
 * Finance API controller for Financial Reports.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class ReportsApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'reports';
    protected $moduleLabel = 'Financial Reports';
    protected $defaultResource = 'report-rows';

    protected $resources = array(
        'report-rows' => array('table' => 'finance_report_rows', 'label' => 'Report Rows'),
        'report-kpis' => array('table' => 'finance_report_kpis', 'label' => 'Report KPIs'),
        'report-chart-points' => array('table' => 'finance_report_chart_points', 'label' => 'Report Chart Points'),
        'dashboard-kpis' => array('table' => 'finance_dashboard_kpi_snapshots', 'label' => 'Dashboard KPIs'),
        'dashboard-cards' => array('table' => 'finance_dashboard_module_cards', 'label' => 'Dashboard Cards'),
        'dashboard-chart-points' => array('table' => 'finance_dashboard_chart_points', 'label' => 'Dashboard Chart Points'),
        'dashboard-detail-rows' => array('table' => 'finance_dashboard_detail_rows', 'label' => 'Dashboard Detail Rows'),
        'aging-buckets' => array('table' => 'finance_dashboard_aging_buckets', 'label' => 'Aging Buckets'),
        // Live report keys are served by StandaloneAccountingApiController:
        // GET api/v1/finance/standalone/reports/{trial-balance|profit-loss|balance-sheet|general-ledger}
    );
}
