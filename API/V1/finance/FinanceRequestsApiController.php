<?php

namespace APIs\V1\finance;

/**
 * FinanceRequestsApiController
 *
 * Finance Requests API with ERP Universal Request Format support.
 * This controller is for Finance-side request inbox/outbox records.
 *
 * Canonical cross-module creation still happens through /APIs/V1/erp/requests.php.
 * Finance can use this controller to mirror/fetch/create its local finance_db records
 * while preserving erp_request_no and correlation_id as global identities.
 */
class FinanceRequestsApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'requests';
    protected $moduleLabel = 'Finance Requests';
    protected $defaultResource = 'requests';

    protected $resources = array(
        'requests' => array('table' => 'finance_requests', 'label' => 'Finance Requests'),
        'module-bridge' => array('table' => 'finance_module_bridge_requests', 'label' => 'Module Bridge Requests'),
        'module-inbound' => array('table' => 'finance_module_inbound_requests', 'label' => 'Module Inbound Requests'),
        'posting-requests' => array('table' => 'finance_module_posting_requests', 'label' => 'Posting Requests'),
        'api-logs' => array('table' => 'finance_api_request_logs', 'label' => 'API Logs'),
        'notifications' => array('table' => 'finance_notifications', 'label' => 'Finance Notifications'),
    );

    public function createUniversal()
    {
        $body = $this->readJsonBody();
        $auth = $this->requireApiTokenIfConfigured($this->sourceModuleFromBody($body), $this->eventKeyFromBody($body, 'finance.universal_request.create'));
        if ($auth !== null) {
            return $auth;
        }
        if (empty($body)) {
            return $this->jsonError('JSON body is required.', 422);
        }
        $validation = $this->validateUniversalRequestEnvelope($body);
        if ($validation !== '') {
            return $this->jsonError($validation, 422);
        }

        $identity = $body['identity'];
        $routing = $body['routing'];
        $tenant = $body['tenant'];
        $status = $body['status'];
        $amount = isset($body['amount_summary']) && is_array($body['amount_summary']) ? $body['amount_summary'] : array();
        $source = isset($body['module_references']['source']) && is_array($body['module_references']['source']) ? $body['module_references']['source'] : array();
        $erpRequestNo = (string) $identity['erp_request_no'];
        $correlationId = (string) $identity['correlation_id'];
        $companyId = isset($tenant['company_id']) ? (int) $tenant['company_id'] : 1;
        $financeRequestId = null;
        $bridgeId = null;

        if ($this->tableExists('finance_requests')) {
            $columns = $this->tableColumns('finance_requests');
            $existing = $this->db->table('finance_requests')
                ->where('company_id', $companyId)
                ->where('request_code', $erpRequestNo)
                ->get()
                ->getRowArray();
            $requestPayload = array(
                'company_id' => $companyId,
                'branch_id' => isset($tenant['branch_id']) ? (int) $tenant['branch_id'] : null,
                'request_code' => $erpRequestNo,
                'source_module' => (string) $routing['source_module'],
                'request_type' => (string) $routing['request_type'],
                'request_scope' => isset($routing['business_object']) ? (string) $routing['business_object'] : 'module_request',
                'title' => strtoupper((string) $routing['source_module']) . ' - ' . str_replace('_', ' ', (string) $routing['request_type']),
                'description' => 'ERP universal request ' . $erpRequestNo . ' / ' . $correlationId,
                'amount' => isset($amount['total_amount']) ? (float) $amount['total_amount'] : 0,
                'payment_required' => isset($status['payment_status']) && (string) $status['payment_status'] !== 'not_required' ? 1 : 0,
                'priority' => isset($body['priority']) ? (string) $body['priority'] : 'normal',
                'status' => isset($status['request_status']) ? (string) $status['request_status'] : 'submitted',
                'bank_payment_status' => isset($status['payment_status']) ? (string) $status['payment_status'] : 'pending',
                'reference_type' => isset($source['reference_type']) ? (string) $source['reference_type'] : null,
                'reference_id' => isset($source['reference_id']) ? (int) $source['reference_id'] : null,
                'requested_by' => isset($body['actor']['requested_by_user_id']) ? (int) $body['actor']['requested_by_user_id'] : null,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            );
            $requestPayload = $this->filterPayloadForTable($requestPayload, $columns, (bool) $existing);
            if ($existing) {
                unset($requestPayload['created_at']);
                $this->db->table('finance_requests')->where('id', (int) $existing['id'])->update($requestPayload);
                $financeRequestId = (int) $existing['id'];
            } else {
                $this->db->table('finance_requests')->insert($requestPayload);
                $financeRequestId = (int) $this->db->insertID();
            }
        }

        if ($this->tableExists('finance_module_bridge_requests')) {
            $columns = $this->tableColumns('finance_module_bridge_requests');
            $existingBridge = $this->db->table('finance_module_bridge_requests')
                ->where('company_id', $companyId)
                ->where('request_no', $erpRequestNo)
                ->get()
                ->getRowArray();
            $bridgePayload = array(
                'company_id' => $companyId,
                'brand_id' => isset($tenant['brand_id']) ? (int) $tenant['brand_id'] : null,
                'branch_id' => isset($tenant['branch_id']) ? (int) $tenant['branch_id'] : null,
                'erp_request_id' => null,
                'source_module' => (string) $routing['source_module'],
                'target_module' => (string) $routing['target_module'],
                'request_key' => (string) $routing['request_key'],
                'reference_type' => isset($source['reference_type']) ? (string) $source['reference_type'] : null,
                'reference_id' => isset($source['reference_id']) ? (int) $source['reference_id'] : null,
                'request_no' => $erpRequestNo,
                'request_type' => (string) $routing['request_type'],
                'finance_request_id' => $financeRequestId,
                'status' => isset($status['request_status']) ? (string) $status['request_status'] : 'submitted',
                'bridge_json' => json_encode(array('identity' => $identity, 'routing' => $routing, 'status' => $status)),
                'payload_json' => json_encode($body),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            );
            $bridgePayload = $this->filterPayloadForTable($bridgePayload, $columns, (bool) $existingBridge);
            if ($existingBridge) {
                unset($bridgePayload['created_at']);
                $this->db->table('finance_module_bridge_requests')->where('id', (int) $existingBridge['id'])->update($bridgePayload);
                $bridgeId = (int) $existingBridge['id'];
            } else {
                $this->db->table('finance_module_bridge_requests')->insert($bridgePayload);
                $bridgeId = (int) $this->db->insertID();
            }
        }

        $response = array(
            'erp_request_no' => $erpRequestNo,
            'correlation_id' => $correlationId,
            'finance_request_id' => $financeRequestId,
            'finance_bridge_id' => $bridgeId,
            'source_module' => (string) $routing['source_module'],
            'target_module' => (string) $routing['target_module'],
            'request_key' => (string) $routing['request_key'],
            'request_type' => (string) $routing['request_type'],
            'status' => isset($status['request_status']) ? (string) $status['request_status'] : 'submitted',
            'message' => 'Universal ERP request mirrored into Finance.',
        );

        $this->logApiRequest('requests.universal.create', 'accepted', 200, 'Universal ERP request mirrored into Finance.', $body, array('success' => true, 'data' => $response), $companyId, (string) $routing['source_module'], $this->idempotencyKeyFromRequest($body), $erpRequestNo);

        return $this->jsonSuccess($response, 'Universal ERP request mirrored into Finance.');
    }

    public function universalContract()
    {
        return $this->jsonSuccess(array(
            'schema_version' => 'erp.universal.request.v1',
            'required_identity' => array('erp_request_no', 'correlation_id'),
            'required_routing' => array('source_module', 'target_module=finance', 'request_key', 'request_type'),
            'required_sections' => array('identity', 'routing', 'module_references', 'tenant', 'status'),
            'allowed_statuses' => array(
                'request_status' => $this->allowedRequestStatuses,
                'approval_status' => $this->allowedApprovalStatuses,
                'fulfillment_status' => $this->allowedFulfillmentStatuses,
                'payment_status' => $this->allowedPaymentStatuses,
                'document_status' => $this->allowedDocumentStatuses,
                'attachment_status' => $this->allowedAttachmentStatuses,
            ),
            'canonical_erp_bridge_endpoint' => 'POST /APIs/V1/erp/requests.php',
        ), 'ERP Universal Request contract for Finance loaded.');
    }
}
