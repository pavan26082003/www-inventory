<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\Services\DashboardService;
use App\Models\Sales\Services\DealService;
use App\Models\Sales\Services\FollowUpService;
use App\Models\Sales\Services\InvoiceService;
use App\Models\Sales\Services\LeadService;
use App\Models\Sales\Services\NeedAssessmentService;
use App\Models\Sales\Services\NurtureService;
use App\Models\Sales\Services\PaymentService;
use App\Models\Sales\Services\PipelineEngine;
use App\Models\Sales\Services\QuoteService;
use App\Models\Sales\Services\ReportService;
use App\Models\Sales\Services\SalesContextService;
use App\Models\Sales\Services\SalesDomainException;
use App\Models\Sales\Services\SalesOrderService;
use App\Models\Sales\Services\SalesTypeService;
use App\Models\Sales\Services\VisitService;
use Config\Sales_Database;

/**
 * Enterprise Sales CRM API — DB-backed, sales-type aware.
 */
class SalesEnterpriseApiController extends SalesBaseController
{
    protected function enterpriseContext()
    {
        $base = $this->getSalesContext();
        $reqType = $this->request->getGet('sales_type_id');
        if ($reqType === null) {
            $reqType = $this->request->getHeaderLine('X-Sales-Type-Id');
        }
        if ($reqType === '') {
            $reqType = null;
        }
        return (new SalesContextService())->resolve($base, $reqType);
    }

    protected function ok($data, string $message = 'Success.')
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => array(),
        ));
    }

    protected function fail(\Throwable $e)
    {
        $code = 500;
        $error = array('code' => 'SERVER_ERROR', 'message' => $e->getMessage(), 'fields' => array());
        if ($e instanceof SalesDomainException) {
            $code = $e->getCode() >= 400 ? (int) $e->getCode() : 422;
            $error = array(
                'code' => $e->getErrorCode(),
                'message' => $e->getMessage(),
                'fields' => $e->getFields(),
            );
        }
        return $this->response->setStatusCode($code)->setJSON(array(
            'success' => false,
            'error' => $error,
        ));
    }

    public function install()
    {
        try {
            $seed = $this->request->getGet('seed') !== '0';
            $result = (new SalesCrmSchemaInstaller())->install($seed);
            return $this->ok($result, 'Sales CRM schema installed.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function context()
    {
        try {
            return $this->ok($this->enterpriseContext());
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function setSalesType()
    {
        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            $id = $payload['sales_type_id'] ?? null;
            $ctx = (new SalesContextService())->setSalesType($this->getSalesContext(), $id);
            return $this->ok($ctx, 'Sales Type updated.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function dashboard()
    {
        try {
            $ctx = $this->enterpriseContext();
            $filters = array(
                'scope' => $this->request->getGet('scope'),
                'from' => $this->request->getGet('from'),
                'to' => $this->request->getGet('to'),
                'owner_id' => $this->request->getGet('owner_id'),
            );
            return $this->ok((new DashboardService())->get($ctx, $filters));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function leads()
    {
        try {
            $ctx = $this->enterpriseContext();
            $filters = $this->request->getGet() ?: array();
            return $this->ok((new LeadService())->list($ctx, $filters));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function createLead()
    {
        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            return $this->ok((new LeadService())->create($payload ?: array(), $this->enterpriseContext()), 'Lead created.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function leadDetail($id)
    {
        try {
            return $this->ok((new LeadService())->detail((int) $id, $this->enterpriseContext()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function assignLead($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            $to = (int) ($payload['owner_user_id'] ?? 0);
            return $this->ok((new LeadService())->assign((int) $id, $to, $this->enterpriseContext(), (string) ($payload['reason'] ?? '')), 'Lead assigned.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function leadTemperature($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new LeadService())->setTemperature((int) $id, (string) ($payload['temperature'] ?? ''), $this->enterpriseContext(), (string) ($payload['reason'] ?? '')), 'Temperature updated.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function convertLead($id)
    {
        try {
            return $this->ok((new LeadService())->convert((int) $id, $this->enterpriseContext()), 'Lead converted.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function transitionLead($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            $stageId = (int) ($payload['stage_id'] ?? 0);
            return $this->ok((new PipelineEngine())->transitionLead((int) $id, $stageId, $this->enterpriseContext(), (string) ($payload['reason'] ?? '')), 'Stage updated.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function needAssessment($id)
    {
        try {
            return $this->ok((new NeedAssessmentService())->getCompletion((int) $id));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveNeedAssessment($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new NeedAssessmentService())->save((int) $id, $payload, $this->enterpriseContext()), 'Need assessment saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function leadFollowUps($id)
    {
        try {
            return $this->ok((new FollowUpService())->listForLead((int) $id, $this->enterpriseContext()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function createLeadFollowUp($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new FollowUpService())->create((int) $id, $payload, $this->enterpriseContext()), 'Follow-up scheduled.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function followUpPolicy($id)
    {
        try {
            return $this->ok((new FollowUpService())->policyForLead((int) $id, $this->enterpriseContext()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function completeFollowUp($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new FollowUpService())->complete((int) $id, $payload, $this->enterpriseContext()), 'Follow-up completed.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function nurturing()
    {
        try {
            return $this->ok((new NurtureService())->listQueue($this->enterpriseContext(), $this->request->getGet() ?: array()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function moveToNurturing($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new NurtureService())->moveLeadToNurturing((int) $id, $this->enterpriseContext(), (string) ($payload['reason'] ?? 'Manual')), 'Moved to nurturing.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function reactivateNurture($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new NurtureService())->reactivate((int) $id, $payload, $this->enterpriseContext()), 'Lead reactivated.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function quotes()
    {
        try {
            return $this->ok((new QuoteService())->list($this->enterpriseContext(), $this->request->getGet() ?: array()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function createQuote()
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new QuoteService())->create($payload, $this->enterpriseContext()), 'Quote created.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function acceptQuote($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new QuoteService())->accept((int) $id, $payload, $this->enterpriseContext()), 'Quote accepted.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function convertQuoteToOrder($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new SalesOrderService())->createFromAcceptedQuote((int) $id, $payload, $this->enterpriseContext()), 'Sales order created.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function deals()
    {
        try {
            return $this->ok((new DealService())->list($this->enterpriseContext(), $this->request->getGet() ?: array()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function createDeal()
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new DealService())->create($payload, $this->enterpriseContext()), 'Deal created.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function transitionDeal($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new DealService())->transition((int) $id, (int) ($payload['stage_id'] ?? 0), $this->enterpriseContext(), (string) ($payload['reason'] ?? '')), 'Deal stage updated.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function closeWonDeal($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new DealService())->closeWon((int) $id, $payload, $this->enterpriseContext()), 'Deal won.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function closeLostDeal($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new DealService())->closeLost((int) $id, $payload, $this->enterpriseContext()), 'Deal lost.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function orders()
    {
        try {
            return $this->ok((new SalesOrderService())->list($this->enterpriseContext(), $this->request->getGet() ?: array()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function invoices()
    {
        try {
            return $this->ok((new InvoiceService())->listInvoices($this->enterpriseContext(), $this->request->getGet() ?: array()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function issueInvoiceFromOrder($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new InvoiceService())->issueFromOrder((int) $id, $payload, $this->enterpriseContext()), 'Invoice issued.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function payments()
    {
        try {
            return $this->ok((new PaymentService())->listPayments($this->enterpriseContext(), $this->request->getGet() ?: array()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function recordPayment()
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new PaymentService())->record($payload, $this->enterpriseContext()), 'Payment recorded.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function visits()
    {
        try {
            return $this->ok((new VisitService())->listVisits($this->enterpriseContext(), $this->request->getGet() ?: array()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function scheduleVisit()
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new VisitService())->schedule($payload, $this->enterpriseContext()), 'Visit scheduled.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function checkIn()
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new VisitService())->checkIn($payload, $this->enterpriseContext()), 'Checked in.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function checkOut($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new VisitService())->checkOut((int) $id, $payload, $this->enterpriseContext()), 'Checked out.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function report($type = 'leads')
    {
        try {
            $ctx = $this->enterpriseContext();
            $filters = $this->request->getGet() ?: array();
            $svc = new ReportService();
            $type = $type === 'checkins' ? 'checkin' : ($type === 'checkouts' ? 'checkout' : $type);
            if ($this->request->getGet('export') === 'csv') {
                $file = $svc->exportCsv($type, $ctx, $filters);
                return $this->response
                    ->setHeader('Content-Type', $file['mime'] ?? 'text/csv; charset=utf-8')
                    ->setHeader('Content-Disposition', 'attachment; filename="' . ($file['filename'] ?? ('sales_' . $type . '.csv')) . '"')
                    ->setBody($file['content'] ?? '');
            }
            return $this->ok($svc->run($type, $ctx, $filters));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function pipeline($salesTypeId)
    {
        try {
            $ctx = $this->enterpriseContext();
            (new \App\Models\Sales\Services\SalesPermissionService())->assertSalesTypeAccess($ctx, (int) $salesTypeId);
            $engine = new PipelineEngine();
            $pipe = $engine->getDefaultPipeline((int) $salesTypeId);
            $stages = $pipe ? $engine->getStages((int) $pipe['id']) : array();
            return $this->ok(array('pipeline' => $pipe, 'stages' => $stages));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function health()
    {
        try {
            $db = Sales_Database::ci();
            $ready = $db->tableExists('sales_types') && $db->tableExists('sales_leads');
            $types = $ready ? (int) $db->table('sales_types')->countAllResults() : 0;
            $leads = $ready ? (int) $db->table('sales_leads')->countAllResults() : 0;
            return $this->ok(array(
                'ready' => $ready,
                'database' => 'sales_crm_db',
                'sales_types' => $types,
                'sales_leads' => $leads,
                'engine' => 'enterprise',
            ));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function salesTypes()
    {
        try {
            $includeInactive = $this->request->getGet('include_inactive') !== '0';
            return $this->ok((new SalesTypeService())->listTypes($this->enterpriseContext(), $includeInactive));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function salesTypeDetail($id)
    {
        try {
            return $this->ok((new SalesTypeService())->get((int) $id, $this->enterpriseContext()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function updateSalesType($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            return $this->ok((new SalesTypeService())->update((int) $id, $payload, $this->enterpriseContext()), 'Sales type updated.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function setSalesTypesEnabled()
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            $enabled = isset($payload['enabled']) && is_array($payload['enabled']) ? $payload['enabled'] : $payload;
            return $this->ok((new SalesTypeService())->setActiveFlags($enabled, $this->enterpriseContext()), 'Sales types saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveSalesTypeAssignments($id)
    {
        try {
            $payload = $this->request->getJSON(true) ?: array();
            $assignments = isset($payload['assignments']) && is_array($payload['assignments']) ? $payload['assignments'] : array();
            return $this->ok((new SalesTypeService())->saveAssignments((int) $id, $assignments, $this->enterpriseContext()), 'Assignments saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function dealAllowedTransitions($id)
    {
        try {
            $ctx = $this->enterpriseContext();
            $deal = (new DealService())->get((int) $id, $ctx);
            $stages = (new PipelineEngine())->getAllowedTransitions($deal);
            return $this->ok(array('deal' => $deal, 'allowed' => $stages));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}
