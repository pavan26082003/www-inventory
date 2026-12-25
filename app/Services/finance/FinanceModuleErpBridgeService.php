<?php

namespace App\Services\finance;

use App\Models\finance\FinanceModuleBridgeModel;
use App\Models\finance\FinanceRequestsModel;
use RuntimeException;

/**
 * Unified ERP bridge for procurement, inventory, assets, payroll and other modules.
 * Inbound: pull pending rows from erp_db into finance_requests.
 * Outbound: write approve/reject/posting/bank-status back to erp_db, and push
 * Asset Management procurement finance-link status when source_module is asset_management.
 */
class FinanceModuleErpBridgeService
{
  /** @var FinanceModuleBridgeModel */
  protected $bridgeModel;

  /** @var FinanceRequestsModel */
  protected $requestsModel;

  /** @var FinanceErpBridgeService */
  protected $erpBridge;

  /** @var array<string, array> */
  protected $moduleRules = array(
    'procurement' => array(
      'label' => 'Procurement',
      'payment_request_types' => array('vendor_payment_request', 'procurement_advance_payment_request', 'vendor_invoice_request'),
      'default_reference_type' => 'proc_module_document',
    ),
    'inventory' => array(
      'label' => 'Inventory',
      'payment_request_types' => array(),
      'default_reference_type' => 'inventory_document',
    ),
    'assets' => array(
      'label' => 'Assets',
      'payment_request_types' => array('asset_purchase_request', 'asset_payment_request'),
      'default_reference_type' => 'asset_document',
    ),
    'asset_management' => array(
      'label' => 'Asset Management',
      'payment_request_types' => array(
        'asset_purchase_request',
        'asset_payment_request',
        'digital_finance_approval',
        'procurement_advance_payment_request',
        'procurement_refund',
        'vendor_payment_request',
        'lifecycle_payment_request',
        'repair_payment_request',
        'renewal_payment_request',
      ),
      'default_reference_type' => 'ams_finance_handoff',
    ),
    'hrms' => array(
      'label' => 'Payroll',
      'payment_request_types' => array('payroll_payment_request', 'payroll_payment'),
      'default_reference_type' => 'hrms_payroll_run',
    ),
    'payroll' => array(
      'label' => 'Payroll',
      'payment_request_types' => array('payroll_payment_request', 'payroll_payment'),
      'default_reference_type' => 'hrms_payroll_run',
    ),
    'ems' => array(
      'label' => 'EMS Payroll',
      'payment_request_types' => array('payroll_payment_request', 'payroll_payment'),
      'default_reference_type' => 'ems_payroll_run',
    ),
  );

  public function __construct()
  {
    $this->bridgeModel = new FinanceModuleBridgeModel();
    $this->requestsModel = new FinanceRequestsModel();
    $this->erpBridge = new FinanceErpBridgeService();
  }

  public function isBridgeEnvelope(array $body)
  {
    return isset($body['bridge']) && is_array($body['bridge'])
      && isset($body['payload']) && is_array($body['payload']);
  }

  public function syncPendingFromErp($financeCompanyId, $userId = 0)
  {
    $financeCompanyId = (int) $financeCompanyId;
    $userId = (int) $userId;
    if (!$this->erpBridge->isAvailable()) {
      return array('synced' => 0, 'skipped' => 0, 'scope_fixed' => 0, 'errors' => array());
    }

    // Item Master identity sync (inventory.item.*) → finance_item_accounting_mappings
    $itemSync = array('processed' => 0, 'failed' => 0);
    try {
      $itemConsumer = new FinanceItemMirConsumerService();
      $itemSync = $itemConsumer->consumePending($financeCompanyId, 100);
    } catch (\Throwable $e) {
      log_message('error', 'Finance item MIR sync failed: ' . $e->getMessage());
    }

    $pending = $this->erpBridge->listPendingFinanceIntegrationRequests($financeCompanyId);
    $erpRequests = $this->erpBridge->listPendingErpFinanceRequests($financeCompanyId);
    $synced = 0;
    $skipped = 0;
    $errors = array();
    $seenErpIds = array();

    foreach ($pending as $integration) {
      $requestKey = strtolower(trim((string) ($integration['request_key'] ?? '')));
      if (strpos($requestKey, 'inventory.item.') === 0) {
        // Handled by FinanceItemMirConsumerService above.
        $skipped++;
        continue;
      }

      $erpRequestId = (int) ($integration['request_id'] ?? 0);
      if ($erpRequestId > 0) {
        $seenErpIds[$erpRequestId] = true;
      }

      $referenceType = trim((string) ($integration['reference_type'] ?? ''));
      $referenceId = (int) ($integration['reference_id'] ?? 0);
      $sourceModule = $this->normalizeModuleKey((string) ($integration['source_module'] ?? ''));

      // Finance-only classifier: skip logistics / non-money MIR without disturbing source modules.
      $envelopePreview = $this->erpBridge->buildEnvelopeFromIntegrationRow($integration);
      if (is_array($envelopePreview) && $this->isBridgeEnvelope($envelopePreview)) {
        $router = new FinanceRequestTypeRouterService();
        $class = $router->classify(
          isset($envelopePreview['bridge']) && is_array($envelopePreview['bridge']) ? $envelopePreview['bridge'] : array(),
          isset($envelopePreview['payload']) && is_array($envelopePreview['payload']) ? $envelopePreview['payload'] : array()
        );
        if (empty($class['create_finance_request'])) {
          // Still mirror Procurement PO commitment into Finance AP when applicable.
          try {
            $poMirror = new FinanceApPurchaseOrderService();
            $reqKey = strtolower(trim((string) (
              (isset($envelopePreview['bridge']['request_key']) ? $envelopePreview['bridge']['request_key'] : '')
            )));
            $reqType = strtolower(trim((string) (
              (isset($envelopePreview['payload']['request_type']) ? $envelopePreview['payload']['request_type'] : ($class['request_type'] ?? ''))
            )));
            if ($poMirror->isPoMirrorEvent($reqKey, $reqType)) {
              $bridgeArr = isset($envelopePreview['bridge']) && is_array($envelopePreview['bridge']) ? $envelopePreview['bridge'] : array();
              $payloadArr = isset($envelopePreview['payload']) && is_array($envelopePreview['payload']) ? $envelopePreview['payload'] : array();
              $poMirror->mirrorFromEnvelope($financeCompanyId, $userId, $bridgeArr, $payloadArr);
            }
          } catch (\Throwable $mirrorErr) {
            log_message('error', 'Finance PO mirror during MIR skip failed: ' . $mirrorErr->getMessage());
          }

          try {
            $mir = new \App\Models\ERP\ERPModuleIntegrationModel();
            $mir->markProcessed((int) ($integration['id'] ?? 0), array(
              'ok' => true,
              'skipped' => true,
              'workflow' => (string) ($class['workflow'] ?? 'skip_inbox'),
              'reason' => (string) ($class['reason'] ?? 'Not a Finance inbox request.'),
            ), 'completed');
          } catch (\Throwable $e) {
            log_message('warning', 'Finance skip-mark MIR failed: ' . $e->getMessage());
          }
          $skipped++;
          continue;
        }
      }

      $existing = $this->bridgeModel->findByHandoff($financeCompanyId, $sourceModule, $referenceType, $referenceId);
      if ($existing && !empty($existing['finance_request_id'])) {
        $skipped++;
        continue;
      }

      $envelope = $envelopePreview;
      if (!$envelope) {
        $skipped++;
        continue;
      }

      try {
        $this->importEnvelope($financeCompanyId, $userId, $envelope);
        $synced++;
        try {
          $mir = new \App\Models\ERP\ERPModuleIntegrationModel();
          $mir->markProcessed((int) ($integration['id'] ?? 0), array(
            'ok' => true,
            'imported' => true,
            'source_module' => $sourceModule,
            'workflow' => (string) (($envelope['payload']['finance_workflow']['workflow'] ?? '') ?: 'imported'),
          ), 'completed');
        } catch (\Throwable $markErr) {
          log_message('warning', 'Finance MIR mark-processed after import failed: ' . $markErr->getMessage());
        }
      } catch (\Throwable $e) {
        $errors[] = array(
          'erp_request_id' => $erpRequestId,
          'source_module' => $sourceModule,
          'message' => $e->getMessage(),
        );
        log_message('error', 'ERP module handoff sync failed: ' . $e->getMessage());
      }
    }

    foreach ($erpRequests as $erpRequest) {
      $erpRequestId = (int) ($erpRequest['id'] ?? 0);
      if ($erpRequestId <= 0 || isset($seenErpIds[$erpRequestId])) {
        continue;
      }

      $existing = $this->bridgeModel->findByErpRequestId($financeCompanyId, $erpRequestId);
      if ($existing && !empty($existing['finance_request_id'])) {
        $skipped++;
        continue;
      }

      $envelope = $this->erpBridge->buildEnvelopeFromErpRequestRow($erpRequest);
      if (!$envelope) {
        $skipped++;
        continue;
      }

      try {
        $this->importEnvelope($financeCompanyId, $userId, $envelope);
        $synced++;
      } catch (\Throwable $e) {
        $errors[] = array(
          'erp_request_id' => $erpRequestId,
          'message' => $e->getMessage(),
        );
        log_message('error', 'ERP request sync failed: ' . $e->getMessage());
      }
    }

    $scopeFixed = $this->requestsModel->fixErpImportedRequestScopes($financeCompanyId);

    return array(
      'synced' => $synced,
      'skipped' => $skipped,
      'scope_fixed' => $scopeFixed,
      'errors' => $errors,
    );
  }

  /**
   * Stage module payload in erp_db, then import into Finance inbox.
   */
  public function stageAndImportModulePayload($financeCompanyId, $userId, $moduleKey, array $payload)
  {
    $envelope = $this->erpBridge->buildEnvelopeFromModulePayload($moduleKey, $payload);
    $envelope = $this->erpBridge->createInboundIntegration($financeCompanyId, $envelope);
    return $this->importEnvelope($financeCompanyId, $userId, $envelope);
  }

  public function importEnvelope($financeCompanyId, $userId, array $body)
  {
    $financeCompanyId = (int) $financeCompanyId;
    $userId = (int) $userId;
    if ($financeCompanyId <= 0) {
      throw new RuntimeException('Finance company_id is required.');
    }
    if (!$this->isBridgeEnvelope($body)) {
      throw new RuntimeException('bridge and payload objects are required.');
    }

    $bridge = $body['bridge'];
    $payload = $body['payload'];

    $handoffId = (int) ($payload['handoff_id'] ?? ($bridge['reference_id'] ?? ($bridge['request_id'] ?? 0)));
    if ($handoffId > 0) {
      if (empty($payload['handoff_id'])) {
        $payload['handoff_id'] = $handoffId;
      }
      if (empty($bridge['reference_id'])) {
        $bridge['reference_id'] = $handoffId;
      }
    }

    $this->validateEnvelope($bridge, $payload);

    $sourceModule = $this->normalizeModuleKey((string) ($bridge['source_module'] ?? ($payload['source_module'] ?? '')));
    $referenceType = trim((string) ($bridge['reference_type'] ?? $this->defaultReferenceType($sourceModule)));
    $referenceId = (int) ($bridge['reference_id'] ?? ($payload['handoff_id'] ?? 0));
    $requestNo = trim((string) ($payload['tracking_request_no'] ?? ($payload['request_no'] ?? ($payload['handoff_no'] ?? ''))));
    $requestKey = strtolower(trim((string) ($bridge['request_key'] ?? '')));

    // Always preserve shared erp_requests.id on the payload (canonical link).
    $erpRequestId = (int) ($bridge['request_id'] ?? ($payload['original_erp_request_id'] ?? ($payload['erp_request_id'] ?? 0)));
    if ($erpRequestId > 0) {
      $bridge['request_id'] = $erpRequestId;
      $payload['original_erp_request_id'] = $erpRequestId;
      $payload['erp_request_id'] = $erpRequestId;
    }

    $router = new FinanceRequestTypeRouterService();
    $class = $router->classify($bridge, $payload);
    $payload['finance_workflow'] = $class;
    $payload['finance_workflow_key'] = (string) ($class['workflow'] ?? '');

    if (empty($class['create_finance_request'])) {
      // Logistics skip: still mirror Procurement PO into Finance AP for commitment tracking.
      $mirrorResult = null;
      try {
        $poMirror = new FinanceApPurchaseOrderService();
        $reqKey = strtolower(trim((string) ($bridge['request_key'] ?? '')));
        $reqType = strtolower(trim((string) ($payload['request_type'] ?? $class['request_type'] ?? '')));
        if ($poMirror->isPoMirrorEvent($reqKey, $reqType)) {
          $mirrorResult = $poMirror->mirrorFromEnvelope($financeCompanyId, $userId, $bridge, $payload);
        }
      } catch (\Throwable $mirrorErr) {
        log_message('error', 'Finance PO mirror (skip_inbox) failed: ' . $mirrorErr->getMessage());
        $mirrorResult = array('success' => false, 'message' => $mirrorErr->getMessage());
      }

      return array(
        'received' => false,
        'skipped' => true,
        'duplicate' => false,
        'workflow' => (string) ($class['workflow'] ?? 'skip_inbox'),
        'reason' => (string) ($class['reason'] ?? 'Not a Finance inbox request.'),
        'erp_request_id' => $erpRequestId,
        'source_module' => $sourceModule,
        'po_mirror' => $mirrorResult,
      );
    }

    // Finance-owned vendor return settlement intake (refund entitlement register).
    // Additive: still creates the Finance request below so existing inbox UI keeps working.
    if ((string) ($class['workflow'] ?? '') === FinanceRequestTypeRouterService::WORKFLOW_CREDIT_REFUND
        || stripos($requestKey, 'vendor_return_settlement') !== false
        || stripos((string) ($payload['request_type'] ?? ''), 'vendor_return_settlement') !== false) {
      try {
        $settlementService = new FinanceVendorSettlementService();
        $intakePayload = array_merge($payload, array(
          'settlement_id' => (int) ($payload['finance_settlement_id'] ?? $payload['settlement_id'] ?? 0),
          'erp_request_id' => $erpRequestId,
          'mir_id' => (int) ($bridge['mir_id'] ?? $bridge['id'] ?? 0),
          'source_reference_type' => $referenceType !== '' ? $referenceType : 'procurement_vendor_return',
          'source_reference_id' => (int) ($payload['procurement_return_id'] ?? $referenceId),
          'source_return_no' => (string) ($payload['return_no'] ?? $payload['prn_no'] ?? $requestNo),
          'vendor_id' => (int) ($payload['vendor_id'] ?? 0),
          'vendor_name' => (string) ($payload['vendor_name'] ?? $payload['party_name'] ?? ''),
          'amount' => (float) ($payload['amount'] ?? $payload['refund_amount'] ?? $payload['credit_note_amount'] ?? 0),
          'currency_code' => (string) ($payload['currency_code'] ?? $payload['currency'] ?? 'INR'),
        ));
        $intakeResult = $settlementService->intakeSettlementRequest($financeCompanyId, $userId, $intakePayload);
        $payload['vendor_refund_intake'] = $intakeResult;
        if (!empty($intakeResult['refund']['id'])) {
          $payload['finance_refund_id'] = (int) $intakeResult['refund']['id'];
        }
      } catch (\Throwable $e) {
        log_message('error', 'Finance vendor refund intake failed: ' . $e->getMessage());
        $payload['vendor_refund_intake'] = array(
          'success' => false,
          'status' => 'retry_pending',
          'message' => $e->getMessage(),
        );
      }
    }

    // Finance-owned three-way match only when classifier says match_pay.
    if (!empty($class['run_three_way_match'])) {
      $matchInput = array_merge($payload, array(
        'brand_id' => (int) ($payload['brand_id'] ?? $financeCompanyId),
        'company_id' => $financeCompanyId,
        'po_id' => (int) ($payload['po_id'] ?? ($payload['purchase_order_id'] ?? 0)),
        'total_amount' => (float) ($payload['total_amount'] ?? ($payload['amount'] ?? 0)),
        'invoice_type' => (string) ($payload['invoice_type'] ?? 'final'),
      ));
      try {
        $matcher = new FinanceThreeWayMatchService();
        $matchResult = $matcher->match($matchInput);
        $payload['three_way_match'] = $matchResult;
        $payload['line_snapshots'] = $matchResult['snapshots'] ?? array();
        if (empty($matchResult['ok'])) {
          $payload['finance_hold_reason'] = (string) ($matchResult['message'] ?? 'Three-way match failed.');
          $payload['match_status'] = (string) ($matchResult['match_status'] ?? 'mismatch');
        } else {
          $payload['match_status'] = (string) ($matchResult['match_status'] ?? 'matched');
        }
      } catch (\Throwable $e) {
        log_message('error', 'Finance three-way match failed: ' . $e->getMessage());
        if (\Config\ErpIntegration::apiOnly()) {
          throw new RuntimeException('Three-way match unavailable (api-only): ' . $e->getMessage());
        }
      }
    }

    $existing = $this->bridgeModel->findByHandoff($financeCompanyId, $sourceModule, $referenceType, $referenceId);
    if ($existing && !empty($existing['finance_request_id'])) {
      $this->ingestAmsDisposalIfNeeded($financeCompanyId, $userId, $sourceModule, $referenceType, $referenceId, $payload, $existing, $erpRequestId);
      return $this->buildReceiveResponse($existing, $body, true);
    }

    $requestType = strtolower(trim((string) ($class['request_type'] ?? ($payload['request_type'] ?? 'general'))));
    if ($requestType !== '') {
      $payload['request_type'] = $requestType;
    }
    $workflowKey = strtolower(trim((string) ($class['workflow'] ?? '')));
    $amountSummary = isset($payload['amount_summary']) && is_array($payload['amount_summary']) ? $payload['amount_summary'] : array();
    $commercials = isset($payload['commercials']) && is_array($payload['commercials']) ? $payload['commercials'] : array();
    $amount = (float) ($payload['amount']
      ?? ($amountSummary['total_amount'] ?? ($amountSummary['amount'] ?? ($commercials['total_amount'] ?? 0))));
    $workflowLabel = trim((string) ($class['label'] ?? ''));
    $title = trim((string) ($payload['request_title'] ?? ''));
    if ($title === '') {
      $title = ($workflowLabel !== '' ? $workflowLabel : $this->moduleLabel($sourceModule))
        . ($requestNo !== '' ? ' - ' . $requestNo : ' Request');
    }
    $description = trim((string) ($payload['description'] ?? ($this->moduleLabel($sourceModule) . ' request from ERP bridge.')));
    if (!empty($class['reason'])) {
      $description = trim($description . ' [' . $class['reason'] . ']');
    }
    // Help Review show what this request is about (quotation / PO / vendor).
    $contextBits = array();
    if (!empty($payload['quotation_no'])) {
      $contextBits[] = 'Quotation ' . trim((string) $payload['quotation_no']);
    }
    if (!empty($payload['po_no'])) {
      $contextBits[] = 'PO ' . trim((string) $payload['po_no']);
    }
    if (!empty($payload['invoice_no'])) {
      $contextBits[] = 'Invoice ' . trim((string) $payload['invoice_no']);
    }
    if (!empty($payload['vendor_name'])) {
      $contextBits[] = 'Vendor ' . trim((string) $payload['vendor_name']);
    }
    if (!empty($contextBits)) {
      $description = trim(implode(' | ', $contextBits) . ($description !== '' ? ' — ' . $description : ''));
    }
    $partyName = trim((string) ($payload['vendor_name'] ?? ($payload['party_name'] ?? ($payload['beneficiary_name'] ?? ''))));

    // Workflow flags are authoritative for approve_only / post_only — never OR into payment.
    $isApproveOnly = ($workflowKey === FinanceRequestTypeRouterService::WORKFLOW_APPROVE_ONLY)
      || $requestType === 'procurement_finance_approval';
    if ($isApproveOnly) {
      $paymentRequired = false;
      $bankRequired = false;
    } else {
      $paymentRequired = !empty($class['payment_required']) || $this->isPaymentRequest($sourceModule, $requestType, $payload);
      $bankRequired = !empty($class['bank_required']) || $paymentRequired;
    }
    $status = !empty($payload['finance_hold_reason']) ? 'pending' : 'pending';

    $financeRequest = $this->requestsModel->createRequest($financeCompanyId, $userId > 0 ? $userId : 1, array(
      'source_module' => $sourceModule,
      'request_type' => $requestType,
      'request_scope' => ($paymentRequired || $bankRequired) ? 'external' : 'internal',
      'title' => $title,
      'description' => $description,
      'amount' => $amount,
      'priority' => !empty($payload['priority']) ? (string) $payload['priority'] : 'normal',
      'status' => $status,
      'payment_required' => $paymentRequired,
      'bank_required' => $bankRequired,
      'reference_type' => $referenceType,
      'reference_id' => (string) $referenceId,
      'branch_id' => isset($payload['branch_id']) ? (int) $payload['branch_id'] : null,
      'beneficiary_name' => $partyName !== '' ? $partyName : null,
    ));

    $stored = $this->bridgeModel->saveRow(array(
      'company_id' => $financeCompanyId,
      'brand_id' => isset($payload['brand_id']) ? (int) $payload['brand_id'] : null,
      'branch_id' => isset($payload['branch_id']) ? (int) $payload['branch_id'] : null,
      'erp_request_id' => $erpRequestId,
      'source_module' => $sourceModule,
      'target_module' => 'finance',
      'request_key' => trim((string) ($bridge['request_key'] ?? $this->erpBridge->buildRequestedKey($sourceModule, $requestType))),
      'reference_type' => $referenceType,
      'reference_id' => $referenceId,
      'request_no' => $requestNo,
      'handoff_id' => (int) ($payload['handoff_id'] ?? $referenceId),
      'handoff_no' => trim((string) ($payload['handoff_no'] ?? $requestNo)),
      'request_type' => $requestType,
      'finance_request_id' => isset($financeRequest['id']) ? (int) $financeRequest['id'] : null,
      'status' => 'pending',
      'callback_url' => null,
      'bridge_json' => json_encode($bridge),
      'payload_json' => json_encode($payload),
    ));

    $stored['finance_request'] = $financeRequest;
    $stored['finance_workflow'] = $class;

    // Commitment mirror for Procurement finance-approval handoffs (approve_only inbox path).
    $mirrorResult = null;
    try {
      $poMirror = new FinanceApPurchaseOrderService();
      $reqKey = strtolower(trim((string) ($bridge['request_key'] ?? '')));
      $reqType = strtolower(trim((string) ($requestType !== '' ? $requestType : ($class['request_type'] ?? ''))));
      if ($poMirror->isPoMirrorEvent($reqKey, $reqType)) {
        $mirrorResult = $poMirror->mirrorFromEnvelope($financeCompanyId, $userId, $bridge, $payload);
      }
    } catch (\Throwable $mirrorErr) {
      log_message('error', 'Finance PO mirror (inbox create) failed: ' . $mirrorErr->getMessage());
      $mirrorResult = array('success' => false, 'message' => $mirrorErr->getMessage());
    }
    if ($mirrorResult !== null) {
      $stored['po_mirror'] = $mirrorResult;
    }

    // Persist AMS payment receipt PDF into Finance Assets / request documents.
    try {
      if ($sourceModule === 'asset_management' || $sourceModule === 'assets') {
        $receiptStore = $this->storeAmsPaymentReceiptDocument(
          $financeCompanyId,
          $userId > 0 ? $userId : 1,
          $financeRequest,
          $payload
        );
        if (is_array($receiptStore)) {
          $stored['payment_receipt_document'] = $receiptStore;
          if (!empty($receiptStore['success']) && !empty($stored['id'])) {
            $payload['payment_receipt_finance_path'] = (string) ($receiptStore['local_file_path'] ?? ($payload['payment_receipt_finance_path'] ?? ''));
            $payload['payment_receipt_dms_document_id'] = (int) ($receiptStore['dms_document_id'] ?? ($payload['payment_receipt_dms_document_id'] ?? 0));
            $payload['payment_receipt_dms_document_no'] = (string) ($receiptStore['document_no'] ?? ($payload['payment_receipt_dms_document_no'] ?? ''));
            $payload['has_payment_receipt'] = 1;
            $this->bridgeModel->updateRow((int) $stored['id'], array(
              'payload_json' => json_encode($payload),
            ));
          }
        }
      }
    } catch (\Throwable $receiptErr) {
      log_message('error', 'Finance AMS receipt store failed: ' . $receiptErr->getMessage());
      $stored['payment_receipt_document'] = array(
        'success' => false,
        'message' => $receiptErr->getMessage(),
      );
    }

    $this->ingestAmsDisposalIfNeeded(
      $financeCompanyId,
      $userId,
      $sourceModule,
      $referenceType,
      $referenceId,
      $payload,
      $stored,
      $erpRequestId
    );

    return $this->buildReceiveResponse($stored, $body, false);
  }

  public function notifyModuleDecision($companyId, array $financeRequest, $status, $userId = 0, $note = '')
  {
    $companyId = (int) $companyId;
    $financeRequestId = (int) ($financeRequest['id'] ?? 0);
    if ($financeRequestId <= 0) {
      return array('sent' => false, 'skipped' => true, 'reason' => 'Missing finance request id.');
    }

    $bridgeRow = $this->bridgeModel->findByFinanceRequestId($companyId, $financeRequestId);
    if (!$bridgeRow) {
      return array('sent' => false, 'skipped' => true, 'reason' => 'ERP bridge record not found for this finance request.');
    }

    $normalized = $this->normalizeDecisionStatus($status);
    if ($normalized === '') {
      return array('sent' => false, 'skipped' => true, 'reason' => 'Decision status does not trigger ERP write-back.');
    }

    $alreadyClosed = in_array((string) ($bridgeRow['status'] ?? ''), array('accepted', 'rejected'), true);
    $erpResult = array('updated' => false, 'skipped' => true, 'reason' => 'ERP already updated for this request.');
    if (!$alreadyClosed) {
      $erpResult = $this->erpBridge->recordFinanceDecision(
        $bridgeRow,
        $financeRequest,
        $normalized,
        (int) $userId,
        (string) $note
      );
    }

    // Typed MIR callback for vendor invoices — always includes erp_request_id (no source-module workflow change).
    $callbackMir = array();
    $refType = strtolower(trim((string) ($bridgeRow['reference_type'] ?? '')));
    if ($refType === 'proc_pm_vendor_invoice' && (int) ($bridgeRow['reference_id'] ?? 0) > 0) {
      try {
        $callbackMir = (new FinanceVendorCallbackMirService())->publishInvoiceDecision(array(
          'brand_id' => (int) ($bridgeRow['brand_id'] ?? $companyId),
          'company_id' => $companyId,
          'invoice_id' => (int) $bridgeRow['reference_id'],
          'decision' => $normalized,
          'erp_request_id' => (int) ($bridgeRow['erp_request_id'] ?? 0),
          'match_status' => '',
          'note' => (string) $note,
          'user_id' => (int) $userId,
        ));
      } catch (\Throwable $e) {
        log_message('error', 'Finance vendor invoice decision MIR failed: ' . $e->getMessage());
      }
    }

    // Push Finance decision into AMS local tables. Disposal write-back only after
    // the disposal journal exists; procurement decisions stay on the PO path.
    $amsLocal = array();
    $sourceModule = $this->normalizeModuleKey((string) ($bridgeRow['source_module'] ?? ''));
    $reqType = strtolower(trim((string) ($bridgeRow['request_type'] ?? ($financeRequest['request_type'] ?? ''))));
    $reqKey = strtolower(trim((string) ($bridgeRow['request_key'] ?? '')));
    $isAmsDisposal = $sourceModule === 'asset_management'
      && (strpos($refType, 'disposal') !== false
        || strpos($reqType, 'disposal') !== false
        || strpos($reqKey, 'disposal') !== false);
    if ($sourceModule === 'asset_management' && (int) ($bridgeRow['erp_request_id'] ?? 0) > 0) {
      try {
        if ($isAmsDisposal) {
          $amsLocal = $this->writeBackAmsDisposalDecision($companyId, $bridgeRow, $financeRequest, $normalized, $userId, $note);
        } else {
          $amsLocal = (new \App\Models\AssetManagement\AmsProcurementModel())->applyRemoteFinanceDecision(
            (int) $bridgeRow['erp_request_id'],
            $normalized,
            (string) $note,
            (int) ($bridgeRow['reference_id'] ?? 0)
          );
        }
      } catch (\Throwable $e) {
        log_message('error', 'Finance→AMS decision write-back failed: ' . $e->getMessage());
        $amsLocal = array('updated' => false, 'error' => $e->getMessage());
      }
    }

    $result = array(
      'sent' => !empty($erpResult['updated']) || $alreadyClosed,
      'skipped' => empty($erpResult['updated']) && !$alreadyClosed,
      'success' => !empty($erpResult['updated']) || $alreadyClosed || !empty($amsLocal['updated']),
      'via' => 'erp_db',
      'source_module' => (string) ($bridgeRow['source_module'] ?? ''),
      'erp_request_id' => (int) ($bridgeRow['erp_request_id'] ?? 0),
      'erp_bridge' => $erpResult,
      'callback_mir' => $callbackMir,
      'ams_local' => $amsLocal,
      'reason' => !empty($erpResult['reason']) ? (string) $erpResult['reason'] : '',
    );

    if (!$alreadyClosed) {
      $bridgeStatus = $normalized === 'approved' ? 'accepted' : 'rejected';
      $this->bridgeModel->updateRow((int) $bridgeRow['id'], array(
        'status' => $bridgeStatus,
        'callback_status' => (!empty($erpResult['updated']) || !empty($amsLocal['updated'])) ? 'sent' : 'failed',
        'callback_response_json' => json_encode($result),
        'callback_sent_at' => date('Y-m-d H:i:s'),
      ));
    } elseif (!empty($amsLocal['updated'])) {
      $this->bridgeModel->updateRow((int) $bridgeRow['id'], array(
        'callback_status' => 'sent',
        'callback_response_json' => json_encode($result),
        'callback_sent_at' => date('Y-m-d H:i:s'),
      ));
    }

    // Keep Finance AP PO mirror in sync when Finance approves/rejects a Procurement PO handoff.
    try {
      $reqKey = strtolower(trim((string) ($bridgeRow['request_key'] ?? '')));
      $reqType = strtolower(trim((string) ($bridgeRow['request_type'] ?? '')));
      $poMirror = new FinanceApPurchaseOrderService();
      if ($poMirror->isPoMirrorEvent($reqKey, $reqType)) {
        $payloadJson = json_decode((string) ($bridgeRow['payload_json'] ?? ''), true);
        $bridgeJson = json_decode((string) ($bridgeRow['bridge_json'] ?? ''), true);
        if (!is_array($payloadJson)) {
          $payloadJson = array();
        }
        if (!is_array($bridgeJson)) {
          $bridgeJson = array(
            'request_key' => $reqKey,
            'source_module' => (string) ($bridgeRow['source_module'] ?? 'procurement'),
            'reference_type' => (string) ($bridgeRow['reference_type'] ?? ''),
            'reference_id' => (int) ($bridgeRow['reference_id'] ?? 0),
          );
        }
        $payloadJson['approval_status'] = $normalized === 'approved' ? 'Approved' : 'Rejected';
        $payloadJson['po_status'] = $normalized === 'approved' ? 'Approved' : 'Cancelled';
        $payloadJson['finance_decision'] = $normalized;
        $result['po_mirror'] = $poMirror->mirrorFromEnvelope($companyId, $userId, $bridgeJson, $payloadJson);
      }
    } catch (\Throwable $mirrorErr) {
      log_message('error', 'Finance PO mirror (decision) failed: ' . $mirrorErr->getMessage());
      $result['po_mirror'] = array('success' => false, 'message' => $mirrorErr->getMessage());
    }

    return $result;
  }

  public function getBridgeStatus($companyId, $sourceModule, array $query)
  {
    $companyId = (int) $companyId;
    $sourceModule = $this->normalizeModuleKey($sourceModule);
    $erpStatus = $this->erpBridge->getIntegrationStatus($sourceModule, $companyId, $query);
    if (!empty($erpStatus['found'])) {
      return $erpStatus;
    }

    $handoffId = isset($query['handoff_id']) ? (int) $query['handoff_id'] : 0;
    $requestNo = isset($query['request_no']) ? trim((string) $query['request_no']) : '';
    $referenceType = isset($query['reference_type']) ? trim((string) $query['reference_type']) : '';

    $row = null;
    if ($handoffId > 0) {
      $row = $this->bridgeModel->findByHandoff($companyId, $sourceModule, $referenceType !== '' ? $referenceType : $this->defaultReferenceType($sourceModule), $handoffId);
    } elseif ($requestNo !== '') {
      $row = $this->bridgeModel->findByRequestNo($companyId, $sourceModule, $requestNo);
    } else {
      throw new RuntimeException('Provide handoff_id, request_no, or callback_reference.');
    }

    if (!$row) {
      return array('found' => false, 'source_module' => $sourceModule);
    }

    return array(
      'found' => true,
      'source_module' => $sourceModule,
      'handoff_id' => (int) ($row['handoff_id'] ?? 0),
      'handoff_no' => (string) ($row['handoff_no'] ?? ''),
      'request_no' => (string) ($row['request_no'] ?? ''),
      'erp_request_id' => (int) ($row['erp_request_id'] ?? 0),
      'finance_request_id' => !empty($row['finance_request_id']) ? (int) $row['finance_request_id'] : null,
      'status' => (string) ($row['status'] ?? 'pending'),
      'via' => 'finance_db',
      'updated_at' => (string) ($row['updated_at'] ?? ''),
    );
  }

  protected function validateEnvelope(array $bridge, array $payload)
  {
    if (strtolower((string) ($bridge['target_module'] ?? ($payload['target_module'] ?? ''))) !== 'finance') {
      throw new RuntimeException('bridge.target_module must be finance.');
    }

    $sourceModule = $this->normalizeModuleKey((string) ($bridge['source_module'] ?? ($payload['source_module'] ?? '')));
    if ($sourceModule === '' || !isset($this->moduleRules[$sourceModule])) {
      throw new RuntimeException('Unsupported bridge.source_module: ' . $sourceModule);
    }

    $requestType = strtolower(trim((string) ($payload['request_type'] ?? '')));
    if ($requestType === '') {
      throw new RuntimeException('payload.request_type is required.');
    }

    $handoffId = (int) ($payload['handoff_id'] ?? ($bridge['reference_id'] ?? ($bridge['request_id'] ?? 0)));
    if ($handoffId <= 0) {
      throw new RuntimeException('payload.handoff_id or bridge.reference_id is required.');
    }
  }

  protected function buildReceiveResponse(array $stored, array $body, $duplicate)
  {
    $bridge = isset($body['bridge']) && is_array($body['bridge']) ? $body['bridge'] : array();
    $financeRequest = isset($stored['finance_request']) && is_array($stored['finance_request']) ? $stored['finance_request'] : array();

    return array(
      'duplicate' => (bool) $duplicate,
      'bridge' => array(
        'request_id' => (int) ($stored['erp_request_id'] ?? ($bridge['request_id'] ?? 0)),
        'source_module' => (string) ($stored['source_module'] ?? ''),
        'target_module' => 'finance',
        'request_key' => (string) ($stored['request_key'] ?? ($bridge['request_key'] ?? '')),
        'reference_type' => (string) ($stored['reference_type'] ?? ($bridge['reference_type'] ?? '')),
        'reference_id' => (int) ($stored['reference_id'] ?? ($bridge['reference_id'] ?? 0)),
        'request_status' => $duplicate ? (string) ($stored['status'] ?? 'pending') : 'received',
      ),
      'finance_request_id' => !empty($stored['finance_request_id']) ? (int) $stored['finance_request_id'] : (isset($financeRequest['id']) ? (int) $financeRequest['id'] : null),
      'finance_request_code' => isset($financeRequest['request_code']) ? (string) $financeRequest['request_code'] : null,
      'handoff_id' => (int) ($stored['handoff_id'] ?? 0),
      'handoff_no' => (string) ($stored['handoff_no'] ?? ''),
      'request_no' => (string) ($stored['request_no'] ?? ''),
      'erp_request_id' => (int) ($stored['erp_request_id'] ?? 0),
      'finance_workflow' => isset($stored['finance_workflow']) ? $stored['finance_workflow'] : null,
    );
  }

  protected function storeAmsPaymentReceiptDocument($financeCompanyId, $userId, array $financeRequest, array $payload)
  {
    $financeCompanyId = (int) $financeCompanyId;
    $userId = (int) $userId;
    $hasReceipt = !empty($payload['has_payment_receipt'])
      || !empty($payload['payment_receipt_base64'])
      || !empty($payload['payment_receipt_path'])
      || !empty($payload['payment_receipt_finance_path'])
      || !empty($payload['payment_receipt_dms_document_id']);
    if (!$hasReceipt) {
      return array('success' => false, 'skipped' => true, 'message' => 'No payment receipt on AMS handoff.');
    }

    // Already stored in DMS — nothing more to do for Assets docs.
    if (!empty($payload['payment_receipt_dms_document_id']) && (int) $payload['payment_receipt_dms_document_id'] > 0) {
      return array(
        'success' => true,
        'already_stored' => true,
        'dms_document_id' => (int) $payload['payment_receipt_dms_document_id'],
        'document_no' => (string) ($payload['payment_receipt_dms_document_no'] ?? ''),
        'local_file_path' => (string) ($payload['payment_receipt_finance_path'] ?? ''),
        'document_storage' => (string) ($payload['payment_receipt_document_storage'] ?? 'dms'),
      );
    }

    $name = trim((string) ($payload['payment_receipt_name'] ?? 'payment-receipt.pdf'));
    if ($name === '') {
      $name = 'payment-receipt.pdf';
    }
    $extension = strtolower((string) pathinfo($name, PATHINFO_EXTENSION));
    if ($extension === '') {
      $extension = 'pdf';
    }

    $input = array(
      'company_id' => $financeCompanyId,
      'brand_id' => $financeCompanyId,
      'branch_id' => (int) ($payload['branch_id'] ?? ($financeRequest['branch_id'] ?? 0)),
      'source_module' => 'FINANCE',
      'document_type' => 'Payment Receipt',
      'title' => 'Payment Receipt — ' . trim((string) (
        $payload['asset_id']
          ?? $payload['operational_request_no']
          ?? ($financeRequest['request_code'] ?? 'AMS')
      )),
      'file_name' => $name,
      'file_extension' => $extension,
      'generated_by' => $userId > 0 ? $userId : 1,
      'actor_user_id' => $userId > 0 ? $userId : 1,
      'classification' => 'Internal',
    );

    if (!empty($payload['payment_receipt_base64'])) {
      $input['base64_file'] = (string) $payload['payment_receipt_base64'];
    } elseif (!empty($payload['payment_receipt_finance_path'])) {
      $finPath = (string) $payload['payment_receipt_finance_path'];
      $abs = $this->resolveLocalWritablePath($finPath);
      if ($abs) {
        $input['file_path'] = $abs;
      }
    } elseif (!empty($payload['payment_receipt_path'])) {
      $amsAbs = \App\Libraries\AssetManagement\AmsFileStorage::absolutePath((string) $payload['payment_receipt_path']);
      if ($amsAbs) {
        $input['file_path'] = $amsAbs;
      }
    }

    if (empty($input['base64_file']) && empty($input['file_path']) && empty($input['binary'])) {
      return array('success' => false, 'message' => 'Receipt file bytes were not available on the Finance request.');
    }

    $router = new \App\Services\Dms\ModuleDocumentStorageRouter();
    $assetId = trim((string) ($payload['asset_id'] ?? ''));
    $result = null;

    if ($assetId !== '') {
      $result = $router->storeDocument(array_merge($input, array(
        'source_record_type' => 'Asset',
        'source_record_id' => $assetId,
        'source_record_number' => $assetId,
        'idempotency_key' => 'fin-ams-receipt-asset-' . $financeCompanyId . '-' . $assetId . '-' . md5($name . (string) ($payload['operational_request_no'] ?? '')),
      )));
    }

    $financeRequestId = (int) ($financeRequest['id'] ?? 0);
    if ($financeRequestId > 0) {
      $reqResult = $router->storeDocument(array_merge($input, array(
        'source_record_type' => 'Finance Request',
        'source_record_id' => (string) $financeRequestId,
        'source_record_number' => (string) ($financeRequest['request_code'] ?? ('FR-' . $financeRequestId)),
        'idempotency_key' => 'fin-ams-receipt-req-' . $financeCompanyId . '-' . $financeRequestId . '-' . md5($name),
      )));
      if (empty($result['success']) && !empty($reqResult['success'])) {
        $result = $reqResult;
      } elseif (!empty($reqResult['success']) && is_array($result)) {
        $result['finance_request_document'] = $reqResult;
      }
    }

    return is_array($result) ? $result : array('success' => false, 'message' => 'Unable to store payment receipt.');
  }

  protected function resolveLocalWritablePath($relativeOrAbsolute)
  {
    $path = trim((string) $relativeOrAbsolute);
    if ($path === '') {
      return null;
    }
    if (is_file($path)) {
      return realpath($path) ?: $path;
    }
    $candidates = array(
      rtrim(WRITEPATH, '\\/') . '/' . ltrim($path, '/\\'),
      rtrim(ROOTPATH, '\\/') . '/' . ltrim($path, '/\\'),
      rtrim(FCPATH, '\\/') . '/' . ltrim($path, '/\\'),
    );
    foreach ($candidates as $candidate) {
      if (is_file($candidate)) {
        return realpath($candidate) ?: $candidate;
      }
    }
    return null;
  }

  protected function normalizeDecisionStatus($status)
  {
    $status = strtolower(trim((string) $status));
    if ($status === 'approved') {
      return 'approved';
    }
    if ($status === 'rejected') {
      return 'rejected';
    }
    return '';
  }

  protected function normalizeModuleKey($moduleKey)
  {
    $moduleKey = strtolower(trim((string) $moduleKey));
    if ($moduleKey === 'payroll') {
      return 'hrms';
    }
    if ($moduleKey === 'ems') {
      return 'ems';
    }
    // Legacy AMS aliases used in older erp_requests / finance_requests rows.
    if (in_array($moduleKey, array(
      'assets',
      'ams',
      'amserp',
      'asset_managment_system',
      'asset_management_system',
      'asset-management',
    ), true)) {
      return 'asset_management';
    }
    return $moduleKey;
  }

  protected function ingestAmsDisposalIfNeeded($financeCompanyId, $userId, $sourceModule, $referenceType, $referenceId, array $payload, array $stored, $erpRequestId)
  {
    $sourceModule = $this->normalizeModuleKey((string) $sourceModule);
    $referenceType = strtolower(trim((string) $referenceType));
    $requestType = strtolower(trim((string) ($payload['request_type'] ?? ($stored['request_type'] ?? ''))));
    if ($sourceModule !== 'asset_management') {
      return;
    }
    if (strpos($referenceType, 'disposal') === false && strpos($requestType, 'disposal') === false) {
      $handoff = isset($payload['ams_finance_handoff']) && is_array($payload['ams_finance_handoff']) ? $payload['ams_finance_handoff'] : array();
      if (strtolower((string) ($handoff['source'] ?? '')) !== 'disposal') {
        return;
      }
    }
    try {
      $ingest = array_merge($payload, array(
        'company_id' => (int) $financeCompanyId,
        'branch_id' => (int) ($payload['branch_id'] ?? ($stored['branch_id'] ?? 0)),
        'finance_request_id' => (int) ($stored['finance_request_id'] ?? 0),
        'erp_request_id' => (int) $erpRequestId,
        'source_reference_id' => (int) $referenceId,
        'handoff_id' => (int) ($payload['handoff_id'] ?? $referenceId),
        'request_type' => $requestType !== '' ? $requestType : 'asset_disposal_finance_handoff',
      ));
      $result = (new FinanceAssetLifecycleService())->ingestAmsDisposalHandoff((int) $financeCompanyId, $ingest, (int) $userId);
      if (!empty($stored['id']) && is_array($result)) {
        $payload['finance_disposal_ingest'] = $result;
        $this->bridgeModel->updateRow((int) $stored['id'], array(
          'payload_json' => json_encode($payload),
        ));
      }
    } catch (\Throwable $e) {
      log_message('error', 'Finance AMS disposal ingest failed: ' . $e->getMessage());
    }
  }

  protected function writeBackAmsDisposalDecision($companyId, array $bridgeRow, array $financeRequest, $status, $userId, $note)
  {
    $erpRequestId = (int) ($bridgeRow['erp_request_id'] ?? 0);
    $ticketId = (int) ($bridgeRow['reference_id'] ?? ($bridgeRow['handoff_id'] ?? 0));
    $normalized = strtolower(trim((string) $status));
    if ($normalized === 'rejected') {
      return (new \App\Models\AssetManagement\AssetDisposalModel())->applyRemoteFinancePosting(array(
        'brand_id' => (int) ($bridgeRow['brand_id'] ?? $companyId),
        'company_id' => (int) $companyId,
        'ams_disposal_id' => $ticketId,
        'erp_request_id' => $erpRequestId,
        'decision' => 'rejected',
        'user_id' => (int) $userId,
        'note' => (string) $note,
      ));
    }

    $life = new FinanceAssetLifecycleService();
    $posted = $life->findPostedDisposalForErp((int) $companyId, $erpRequestId, $ticketId);
    if (!$posted) {
      return array(
        'updated' => false,
        'skipped' => true,
        'reason' => 'Inbox approval recorded. AMS remains Finance Pending until the disposal journal is posted.',
      );
    }
    return (new \App\Models\AssetManagement\AssetDisposalModel())->applyRemoteFinancePosting(array(
      'brand_id' => (int) ($bridgeRow['brand_id'] ?? $companyId),
      'company_id' => (int) $companyId,
      'ams_disposal_id' => (int) ($posted['ams_disposal_id'] ?? $ticketId),
      'erp_request_id' => $erpRequestId,
      'voucher_id' => (int) ($posted['voucher_id'] ?? 0),
      'voucher_no' => (string) ($posted['voucher_no'] ?? ''),
      'posting_date' => (string) ($posted['posting_date'] ?? ($posted['disposal_date'] ?? date('Y-m-d'))),
      'proceeds' => (float) ($posted['net_proceeds'] ?? ($posted['proceeds'] ?? 0)),
      'gain_loss' => (float) ($posted['gain_loss'] ?? 0),
      'user_id' => (int) $userId,
      'decision' => 'posted',
    ));
  }

  protected function moduleLabel($moduleKey)
  {
    $moduleKey = $this->normalizeModuleKey($moduleKey);
    return isset($this->moduleRules[$moduleKey]['label']) ? (string) $this->moduleRules[$moduleKey]['label'] : ucfirst($moduleKey);
  }

  protected function defaultReferenceType($moduleKey)
  {
    $moduleKey = $this->normalizeModuleKey($moduleKey);
    return isset($this->moduleRules[$moduleKey]['default_reference_type'])
      ? (string) $this->moduleRules[$moduleKey]['default_reference_type']
      : ($moduleKey . '_document');
  }

  protected function isPaymentRequest($moduleKey, $requestType, array $payload)
  {
    if (!empty($payload['payment_required']) || !empty($payload['bank_required'])) {
      return true;
    }
    if (!empty($payload['accounting_instruction']['payment_required'])) {
      return true;
    }

    $moduleKey = $this->normalizeModuleKey($moduleKey);
    $requestType = strtolower(trim((string) $requestType));
    $types = isset($this->moduleRules[$moduleKey]['payment_request_types'])
      ? $this->moduleRules[$moduleKey]['payment_request_types']
      : array();

    return in_array($requestType, $types, true);
  }
}
