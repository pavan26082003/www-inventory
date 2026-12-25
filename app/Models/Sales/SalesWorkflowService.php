<?php

namespace App\Models\Sales;

use App\Services\Sales\SalesActivityService;
use App\Services\Sales\SalesCatalogService;
use App\Services\Sales\SalesCollectionService;
use App\Services\Sales\SalesCustomerService;
use App\Services\Sales\SalesLeadService;
use App\Services\Sales\SalesOpportunityService;
use App\Services\Sales\SalesOrderService;
use App\Services\Sales\SalesQuotationService;
use App\Services\Sales\SalesReportService;

/**
 * Compatibility facade used by existing SalesCrm API controllers.
 * Business logic lives in App\Services\Sales\*.
 */
class SalesWorkflowService
{
    public function overview(array $context = array()): array
    {
        $catalog = new SalesCatalogService();
        $data = $catalog->bootstrap($context);
        return array(
            'flow' => SalesWorkflowConfig::flowLabels(),
            'kpis' => $data['kpis'] ?? array(),
            'pipeline' => $data['opportunities'] ?? array(),
            'context' => $context,
        );
    }

    public function getTimeline($entityType = '', $entityId = 0): array
    {
        return array(
            'entity' => array('type' => $entityType, 'id' => (int) $entityId),
            'items' => array(),
        );
    }

    public function listLeads(array $context = array()): array
    {
        return (new SalesLeadService())->list($context);
    }

    public function listAccounts(array $context = array()): array
    {
        return (new SalesCustomerService())->list($context);
    }

    public function listOpportunities(array $context = array()): array
    {
        return (new SalesOpportunityService())->list($context);
    }

    public function listFollowUps(array $context = array()): array
    {
        return (new SalesActivityService())->list($context);
    }

    public function listQuotations(array $context = array()): array
    {
        return (new SalesQuotationService())->list($context);
    }

    public function listSalesOrders(array $context = array()): array
    {
        return (new SalesOrderService())->list($context);
    }

    public function listInvoices(array $context = array()): array
    {
        return (new SalesCollectionService())->listInvoices($context);
    }

    public function reportsBundle(array $context = array()): array
    {
        return (new SalesReportService())->bundle($context);
    }

    public function updateLeadStatus($id, $status, array $context = array()): array
    {
        return (new SalesLeadService())->qualify($context, (int) $id, array('status' => $status));
    }

    public function allocateLead($id, $owner, array $context = array()): array
    {
        $toUserId = (int) $owner;
        if ($toUserId <= 0) {
            throw new \InvalidArgumentException('Assignee user id is required.');
        }
        return (new SalesLeadService())->assign($context, (int) $id, $toUserId);
    }

    public function updateLeadTemperature($id, $temp, array $context = array()): array
    {
        return (new SalesLeadService())->qualify($context, (int) $id, array('status' => $temp));
    }

    public function convertLead($id, array $context = array()): array
    {
        return (new SalesLeadService())->convertToOpportunity($context, (int) $id);
    }

    public function updateOpportunityStage($id, $stage, array $context = array()): array
    {
        return (new SalesOpportunityService())->changeStage($context, (int) $id, (string) $stage);
    }

    public function createFollowUp(array $payload, array $context = array()): array
    {
        return (new SalesActivityService())->create($context, $payload);
    }

    public function completeFollowUp($id, array $payload = array(), array $context = array()): array
    {
        return (new SalesActivityService())->complete($context, (int) $id);
    }

    public function reviseQuotation($id, array $payload = array(), array $context = array()): array
    {
        return (new SalesQuotationService())->revise($context, (int) $id, $payload);
    }

    public function acceptQuotation($id, array $context = array()): array
    {
        return (new SalesQuotationService())->accept($context, (int) $id);
    }

    public function requestInventoryFulfillment($id, array $context = array()): array
    {
        return (new SalesOrderService())->handover($context, (int) $id, array('handover_to' => 'warehouse'));
    }

    public function requestFinanceInvoice($id, array $context = array()): array
    {
        return array('id' => (int) $id, 'invoice' => 'requested', 'external' => 'finance');
    }
}
