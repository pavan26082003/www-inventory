<?php

namespace App\Services\finance;

use App\Models\finance\FinanceModuleInboundApiModel;
use App\Models\finance\FinanceRequestsModel;
use Config\Finance_Database;
use RuntimeException;

/**
 * FinanceModuleInboundApiService
 * Shared inbound API handler for procurement, inventory, assets, sales and other modules.
 */
class FinanceModuleInboundApiService
{
    /** @var FinanceModuleInboundApiModel */
    protected $model;

    /** @var FinancePostingRequestEngine */
    protected $postingEngine;

    /** @var FinanceRequestsModel */
    protected $requestsModel;

    /** @var array<string, array> */
    protected $moduleConfigs = array(
        'procurement' => array(
            'label' => 'Procurement',
            'request_types' => array(
                'vendor_invoice_request' => 'procurement_vendor_invoice',
                'purchase_invoice_request' => 'purchase_invoice',
                'vendor_payment_request' => 'vendor_payment',
                'procurement_advance_payment_request' => 'procurement_advance_payment',
            ),
            'payment_request_types' => array('vendor_payment_request', 'procurement_advance_payment_request'),
        ),
        'inventory' => array(
            'label' => 'Inventory',
            'request_types' => array(
                'grn_request' => 'inventory_grn',
                'stock_received_request' => 'stock_received',
                'stock_adjustment_request' => 'inventory_grn',
            ),
            'payment_request_types' => array(),
        ),
        'assets' => array(
            'label' => 'Assets',
            'request_types' => array(
                'asset_purchase_request' => 'asset_purchase_payment',
                'asset_payment_request' => 'asset_purchase_payment',
                'asset_capitalization_request' => 'asset_purchase_payment',
            ),
            'payment_request_types' => array('asset_purchase_request', 'asset_payment_request'),
        ),
        'sales' => array(
            'label' => 'Sales',
            'request_types' => array(
                'sales_invoice_request' => 'sales_invoice',
                'customer_invoice_request' => 'customer_invoice',
                'customer_receipt_request' => 'customer_receipt',
            ),
            'payment_request_types' => array('customer_receipt_request'),
        ),
    );

    public function __construct()
    {
        $this->model = new FinanceModuleInboundApiModel();
        $this->postingEngine = new FinancePostingRequestEngine(Finance_Database::ci());
        $this->requestsModel = new FinanceRequestsModel();
    }

    public function getModuleConfig($moduleKey)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        if (!isset($this->moduleConfigs[$moduleKey])) {
            throw new RuntimeException('Unsupported source module: ' . $moduleKey);
        }
        return $this->moduleConfigs[$moduleKey];
    }

    public function listModules()
    {
        $modules = array();
        foreach ($this->moduleConfigs as $key => $config) {
            $modules[$key] = array(
                'label' => $config['label'],
                'request_types' => array_keys($config['request_types']),
            );
        }
        return $modules;
    }

    public function receiveRequest($moduleKey, $financeCompanyId, $companyCode, array $payload)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        $config = $this->getModuleConfig($moduleKey);
        $financeCompanyId = (int) $financeCompanyId;

        $this->validateEnvelope($moduleKey, $payload, $config);

        $existing = $this->model->findByRequestNo($financeCompanyId, $moduleKey, (string) $payload['request_no']);
        if ($existing) {
            return $this->buildResponse($existing, true);
        }

        $erpBridge = new FinanceModuleErpBridgeService();
        $imported = $erpBridge->stageAndImportModulePayload($financeCompanyId, 0, $moduleKey, $payload);
        $financeRequestId = (int) ($imported['finance_request_id'] ?? 0);
        $financeRequest = $financeRequestId > 0 ? $this->requestsModel->getRequest($financeCompanyId, $financeRequestId) : array();

        $document = isset($payload['document']) && is_array($payload['document']) ? $payload['document'] : array();
        $amountSummary = isset($payload['amount_summary']) && is_array($payload['amount_summary']) ? $payload['amount_summary'] : array();
        $accounting = isset($payload['accounting_instruction']) && is_array($payload['accounting_instruction']) ? $payload['accounting_instruction'] : array();
        $callback = isset($payload['callback']) && is_array($payload['callback']) ? $payload['callback'] : array();

        $requestType = strtolower(trim((string) $payload['request_type']));
        $eventType = $this->resolveEventType($requestType, $accounting, $config);
        $branchId = isset($payload['branch_id']) ? (int) $payload['branch_id'] : 0;
        $documentNo = isset($document['document_no']) ? (string) $document['document_no'] : (string) $payload['request_no'];
        $documentDate = !empty($document['document_date']) ? (string) $document['document_date'] : date('Y-m-d');
        $amount = isset($amountSummary['amount']) ? (float) $amountSummary['amount'] : 0.0;
        $taxAmount = isset($amountSummary['tax_amount']) ? (float) $amountSummary['tax_amount'] : 0.0;
        $totalAmount = isset($amountSummary['total_amount']) ? (float) $amountSummary['total_amount'] : ($amount + $taxAmount);
        $requestedBy = isset($payload['requested_by']) ? (int) $payload['requested_by'] : (isset($document['prepared_by']) ? (int) $document['prepared_by'] : 0);
        $paymentRequired = in_array($requestType, $config['payment_request_types'], true);

        if (empty($financeRequest) && $financeRequestId <= 0) {
            $financeRequest = $this->requestsModel->createRequest($financeCompanyId, $requestedBy > 0 ? $requestedBy : 1, array(
                'source_module' => $moduleKey,
                'request_type' => $requestType,
                'request_scope' => 'external',
                'title' => $config['label'] . ' - ' . $documentNo,
                'description' => isset($payload['description']) ? (string) $payload['description'] : ($config['label'] . ' request received via API.'),
                'amount' => $totalAmount,
                'priority' => !empty($payload['priority']) ? (string) $payload['priority'] : 'normal',
                'status' => 'pending',
                'reference_type' => $moduleKey . '_document',
                'reference_id' => $documentNo,
                'branch_id' => $branchId > 0 ? $branchId : null,
                'payment_required' => $paymentRequired,
                'bank_required' => $paymentRequired,
            ));
        }

        $postingRequestId = null;
        $postingResult = null;

        if (!empty($accounting['posting_required'])) {
            $syncKey = $moduleKey . ':' . $requestType . ':' . (string) $payload['request_no'];
            $event = array(
                'company_id' => $financeCompanyId,
                'branch_id' => $branchId > 0 ? $branchId : null,
                'source_module' => $moduleKey,
                'source_table' => isset($document['source_table']) ? (string) $document['source_table'] : ($moduleKey . '_documents'),
                'source_id' => isset($document['document_id']) ? (int) $document['document_id'] : null,
                'source_ref_no' => $documentNo,
                'event_type' => $eventType,
                'event_date' => $documentDate,
                'amount' => $amount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'party_type' => isset($document['party_type']) ? (string) $document['party_type'] : null,
                'party_id' => isset($document['party_id']) ? (int) $document['party_id'] : null,
                'party_name' => isset($document['party_name']) ? (string) $document['party_name'] : null,
                'requested_by' => $requestedBy > 0 ? $requestedBy : null,
                'sync_key' => $syncKey,
                'payload' => array(
                    'inbound_request_no' => (string) $payload['request_no'],
                    'request_type' => $requestType,
                    'document' => $document,
                    'amount_summary' => $amountSummary,
                    'accounting_instruction' => $accounting,
                    'module_payload' => isset($payload['module_payload']) ? $payload['module_payload'] : array(),
                ),
            );

            if (!empty($payload['lines']) && is_array($payload['lines'])) {
                $event['lines'] = $payload['lines'];
            }

            $postingResult = $this->postingEngine->importStandardFinanceEvent($event, $requestedBy > 0 ? $requestedBy : null);
            if (!empty($postingResult['success'])) {
                $postingRequestId = isset($postingResult['request_id']) ? (int) $postingResult['request_id'] : null;
            }
        }

        $stored = $this->model->saveRequest(array(
            'company_id' => $financeCompanyId,
            'company_code' => $companyCode,
            'source_module' => $moduleKey,
            'brand_id' => isset($payload['brand_id']) ? (int) $payload['brand_id'] : null,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'request_no' => (string) $payload['request_no'],
            'request_type' => $requestType,
            'document_no' => $documentNo,
            'document_date' => $documentDate,
            'event_type' => $eventType,
            'amount' => $amount,
            'tax_amount' => $taxAmount,
            'total_amount' => $totalAmount,
            'currency' => !empty($amountSummary['currency']) ? (string) $amountSummary['currency'] : 'INR',
            'status' => 'received',
            'finance_request_id' => isset($financeRequest['id']) ? (int) $financeRequest['id'] : $financeRequestId,
            'posting_request_id' => $postingRequestId,
            'callback_reference' => isset($callback['callback_reference']) ? (string) $callback['callback_reference'] : null,
            'payload_json' => json_encode($payload),
        ));

        $stored['finance_request'] = $financeRequest;
        $stored['posting_result'] = $postingResult;

        return $this->buildResponse($stored, false);
    }

    public function getRequestStatus($moduleKey, $financeCompanyId, array $query)
    {
        $moduleKey = strtolower(trim((string) $moduleKey));
        $this->getModuleConfig($moduleKey);

        $erpStatus = (new FinanceErpBridgeService())->getIntegrationStatus($moduleKey, (int) $financeCompanyId, $query);
        if (!empty($erpStatus['found'])) {
            return array_merge($erpStatus, array(
                'finance_request_id' => null,
                'posting_request_id' => null,
                'callback_reference' => isset($query['callback_reference']) ? (string) $query['callback_reference'] : '',
                'status' => (string) ($erpStatus['request_status'] ?? 'pending'),
            ));
        }

        $requestNo = isset($query['request_no']) ? trim((string) $query['request_no']) : '';
        $callbackReference = isset($query['callback_reference']) ? trim((string) $query['callback_reference']) : '';

        $row = null;
        if ($requestNo !== '') {
            $row = $this->model->findByRequestNo((int) $financeCompanyId, $moduleKey, $requestNo);
        } elseif ($callbackReference !== '') {
            $row = $this->model->findByCallbackReference((int) $financeCompanyId, $moduleKey, $callbackReference);
        } else {
            throw new RuntimeException('Provide request_no or callback_reference.');
        }

        if (!$row) {
            return array('found' => false, 'source_module' => $moduleKey);
        }

        return array(
            'found' => true,
            'source_module' => $moduleKey,
            'request_no' => (string) $row['request_no'],
            'request_type' => (string) $row['request_type'],
            'document_no' => (string) ($row['document_no'] ?? ''),
            'event_type' => (string) ($row['event_type'] ?? ''),
            'status' => (string) ($row['status'] ?? 'received'),
            'finance_request_id' => !empty($row['finance_request_id']) ? (int) $row['finance_request_id'] : null,
            'posting_request_id' => !empty($row['posting_request_id']) ? (int) $row['posting_request_id'] : null,
            'callback_reference' => (string) ($row['callback_reference'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    protected function resolveEventType($requestType, array $accounting, array $config)
    {
        if (!empty($accounting['event_type'])) {
            return strtolower(trim((string) $accounting['event_type']));
        }

        if (isset($config['request_types'][$requestType])) {
            return (string) $config['request_types'][$requestType];
        }

        throw new RuntimeException('Unable to resolve finance event_type for request_type: ' . $requestType);
    }

    protected function validateEnvelope($moduleKey, array $payload, array $config)
    {
        $required = array('request_type', 'request_no', 'source_module', 'target_module', 'company_id');
        foreach ($required as $field) {
            if (!isset($payload[$field]) || trim((string) $payload[$field]) === '') {
                throw new RuntimeException($field . ' is required.');
            }
        }

        if (strtolower((string) $payload['source_module']) !== $moduleKey) {
            throw new RuntimeException('source_module must be ' . $moduleKey . ' for this endpoint.');
        }
        if (strtolower((string) $payload['target_module']) !== 'finance') {
            throw new RuntimeException('target_module must be finance.');
        }

        $requestType = strtolower(trim((string) $payload['request_type']));
        if (!isset($config['request_types'][$requestType])) {
            throw new RuntimeException('Unsupported request_type for ' . $moduleKey . ': ' . $requestType);
        }

        if (!isset($payload['amount_summary']) || !is_array($payload['amount_summary'])) {
            throw new RuntimeException('amount_summary is required.');
        }
    }

    protected function buildResponse(array $row, $duplicate)
    {
        $financeRequest = isset($row['finance_request']) && is_array($row['finance_request']) ? $row['finance_request'] : array();
        $postingResult = isset($row['posting_result']) && is_array($row['posting_result']) ? $row['posting_result'] : array();

        return array(
            'source_module' => (string) ($row['source_module'] ?? ''),
            'request_no' => (string) ($row['request_no'] ?? ''),
            'request_type' => (string) ($row['request_type'] ?? ''),
            'document_no' => (string) ($row['document_no'] ?? ''),
            'event_type' => (string) ($row['event_type'] ?? ''),
            'duplicate' => (bool) $duplicate,
            'finance_request_id' => !empty($row['finance_request_id']) ? (int) $row['finance_request_id'] : (isset($financeRequest['id']) ? (int) $financeRequest['id'] : null),
            'finance_request_code' => isset($financeRequest['request_code']) ? (string) $financeRequest['request_code'] : null,
            'posting_request_id' => !empty($row['posting_request_id']) ? (int) $row['posting_request_id'] : (isset($postingResult['request_id']) ? (int) $postingResult['request_id'] : null),
            'posting_status' => isset($postingResult['status']) ? (string) $postingResult['status'] : null,
            'callback_reference' => (string) ($row['callback_reference'] ?? ''),
            'status' => (string) ($row['status'] ?? 'received'),
        );
    }
}
