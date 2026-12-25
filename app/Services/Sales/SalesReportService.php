<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesReportService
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

    public function bundle(array $context): array
    {
        $this->access->assertCan($context, 'reports.view');
        $leads = new SalesLeadService();
        $orders = new SalesOrderService();
        $opps = new SalesOpportunityService();
        $quotes = new SalesQuotationService();
        $collections = new SalesCollectionService();
        $dashboard = new SalesDashboardService();
        return array(
            'lead_report' => $leads->list($context, array('per_page' => 200))['items'],
            'order_report' => $orders->list($context, array('per_page' => 200))['items'],
            'pipeline' => $opps->list($context, array('per_page' => 200))['items'],
            'quotations' => $quotes->list($context, array('per_page' => 200))['items'],
            'collections' => $collections->listInvoices($context, array('per_page' => 200))['items'],
            'performance' => $dashboard->overview($context),
        );
    }

    public function named(array $context, string $type): array
    {
        $bundle = $this->bundle($context);
        $map = array(
            'leads' => 'lead_report',
            'inquiries' => 'lead_report',
            'orders' => 'order_report',
            'pipeline' => 'pipeline',
            'quotations' => 'quotations',
            'collections' => 'collections',
            'performance' => 'performance',
            'opportunity' => 'pipeline',
            'won-lost' => 'pipeline',
            'quote-conv' => 'quotations',
            'invoice' => 'collections',
            'outstanding' => 'collections',
            'payment' => 'collections',
            'target' => 'performance',
            'forecast' => 'performance',
            'salesperson' => 'performance',
        );
        $key = $map[$type] ?? null;
        if ($key === null) {
            // Allow UI slug passthrough for known bundle keys
            $key = isset($bundle[$type]) ? $type : 'pipeline';
        }
        $data = $bundle[$key] ?? array();
        if ($type === 'won-lost' && is_array($data)) {
            $data = array_values(array_filter($data, function ($row) {
                $stage = (string) ($row['stage'] ?? ($row['status'] ?? ''));
                return in_array($stage, array('Won', 'Lost'), true);
            }));
        }
        if ($type === 'outstanding' && is_array($data)) {
            $data = array_values(array_filter($data, function ($row) {
                return (float) ($row['outstanding'] ?? ($row['balance_amount'] ?? 0)) > 0;
            }));
        }
        return is_array($data) ? $data : array($data);
    }
}
