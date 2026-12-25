<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceRequestsModel;
use App\Services\finance\FinanceModuleErpBridgeService;
use App\Services\finance\FinanceProcurementBridgeService;
use App\Services\finance\FinancePostingRequestEngine;

/**
 * FinanceRequestsController
 * Central request inbox for Finance.
 * Receives requests from Inventory, Procurement, Payroll and manual finance actions.
 * PHP 7.4.33 compatible.
 */
class FinanceRequestsController extends Finance_BaseController
{
    protected $requestsModel;

    public function __construct()
    {
        parent::__construct();
        $this->requestsModel = new FinanceRequestsModel();
    }

    public function index()
    {
        $viewFile = APPPATH . 'Views' . DIRECTORY_SEPARATOR . 'finance' . DIRECTORY_SEPARATOR . 'pages' . DIRECTORY_SEPARATOR . 'requests.php';

        if (!is_file($viewFile)) {
            return $this->response
                ->setStatusCode(404)
                ->setBody(
                    '<div style="padding:24px;font-family:Arial;background:#fff3f3;border:1px solid #f3b5b5;border-radius:14px;color:#8a1f1f;">
                        <h2 style="margin:0 0 8px;">Finance requests view file not found</h2>
                        <p style="margin:0 0 10px;">Please place the file here:</p>
                        <code>app/Views/finance/pages/requests.php</code>
                    </div>'
                );
        }

        return view('finance/pages/requests', array(
            'endpoints' => array(
                'data' => site_url('finance/requests/data'),
                'show' => site_url('finance/requests/show'),
                'save' => site_url('finance/requests/save'),
                'incoming' => site_url('finance/requests/incoming'),
                'status' => site_url('finance/requests/status'),
                'notifications' => site_url('finance/requests/notifications'),
                'dismiss' => site_url('finance/requests/notifications/dismiss')
            )
        ));
    }

    public function show($id = null)
    {
        $denied = $this->guardRequests('view');
        if ($denied !== null) {
            return $denied;
        }

        try {
            $companyId = $this->getCompanyId();
            $row = $this->requestsModel->getRequestReviewDetail($companyId, (int) $id);
            if (!$row) {
                return $this->response->setStatusCode(404)->setJSON(array(
                    'status' => false,
                    'message' => 'Request not found.',
                ));
            }

            return $this->response->setJSON(array(
                'status' => true,
                'data' => array('row' => $row),
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    /**
     * Stream the AMS/Finance payment receipt attached to a Finance request.
     */
    public function downloadReceipt($id = null)
    {
        $denied = $this->guardRequests('view');
        if ($denied !== null) {
            return $denied;
        }

        try {
            $companyId = $this->getCompanyId();
            $file = $this->requestsModel->resolvePaymentReceiptFile($companyId, (int) $id);
            if (!$file || empty($file['absolute_path']) || !is_file($file['absolute_path'])) {
                return $this->response->setStatusCode(404)->setJSON(array(
                    'status' => false,
                    'message' => 'Payment receipt file not found.',
                ));
            }

            $name = (string) ($file['file_name'] ?? 'payment-receipt.pdf');
            $mime = (string) ($file['mime'] ?? 'application/pdf');
            return $this->response
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . str_replace('"', '', $name) . '"')
                ->setBody(file_get_contents($file['absolute_path']));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function data()
    {
        $denied = $this->guardRequests('view');
        if ($denied !== null) {
            return $denied;
        }

        try {
            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();

            $sync = (new FinanceModuleErpBridgeService())->syncPendingFromErp($companyId, $userId);
            $payrollSync = $this->requestsModel->syncErpFinanceTargetPayrollRequests($companyId, $userId);

            $filters = array(
                'scope' => (string) $this->request->getGet('scope'),
                'status' => (string) $this->request->getGet('status'),
                'source' => (string) $this->request->getGet('source'),
                'search' => (string) $this->request->getGet('search')
            );

            $rows = $this->requestsModel->getRequests($companyId, $filters);
            $stats = method_exists($this->requestsModel, 'getStats')
                ? $this->requestsModel->getStats($companyId, $filters)
                : $this->requestsModel->getStatsFromRows($rows);

            return $this->response->setJSON(array(
                'status' => true,
                'data' => array(
                    'rows' => $rows,
                    'stats' => $stats,
                    'erp_sync' => $sync,
                    'payroll_request_sync' => $payrollSync,
                )
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function syncErp()
    {
        $denied = $this->guardRequests('view');
        if ($denied !== null) {
            return $denied;
        }

        try {
            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();
            $sync = (new FinanceModuleErpBridgeService())->syncPendingFromErp($companyId, $userId);

            return $this->response->setJSON(array(
                'status' => true,
                'message' => 'ERP module requests synced.',
                'data' => $sync,
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function notifications()
    {
        $denied = $this->guardRequests('view');
        if ($denied !== null) {
            return $denied;
        }

        try {
            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();

            (new FinanceModuleErpBridgeService())->syncPendingFromErp($companyId, $userId);
            $this->requestsModel->syncErpFinanceTargetPayrollRequests($companyId, $userId);

            return $this->response->setJSON(array(
                'status' => true,
                'data' => $this->requestsModel->getNotifications($companyId, $userId)
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function save()
    {
        $denied = $this->guardRequests('create');
        if ($denied !== null) {
            return $denied;
        }

        try {
            $payload = $this->getPayload();
            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();

            $payload['source_module'] = isset($payload['source_module']) && trim((string) $payload['source_module']) !== ''
                ? trim((string) $payload['source_module'])
                : 'finance';

            $row = $this->requestsModel->createRequest($companyId, $userId, $payload);

            return $this->response->setJSON(array(
                'status' => true,
                'message' => 'Finance request created successfully.',
                'data' => $row
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    /**
     * API endpoint for other modules.
     * Inventory / Procurement / Payroll can POST JSON here.
     */
    public function incoming()
    {
        $denied = $this->guardRequests('create');
        if ($denied !== null) {
            return $denied;
        }

        try {
            $payload = $this->getPayload();
            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();

            $bridgeService = new FinanceModuleErpBridgeService();
            if ($bridgeService->isBridgeEnvelope($payload)) {
                $data = (new FinanceProcurementBridgeService())->receiveHandoff($companyId, $userId, $payload);
                return $this->response->setJSON(array(
                    'status' => true,
                    'message' => !empty($data['duplicate'])
                        ? 'Procurement finance handoff already received.'
                        : 'Procurement finance handoff received.',
                    'data' => $data
                ));
            }

            $row = $this->requestsModel->createRequest($companyId, $userId, $payload);

            return $this->response->setJSON(array(
                'status' => true,
                'message' => 'Incoming finance request received.',
                'data' => array(
                    'request_id' => isset($row['id']) ? (int) $row['id'] : 0,
                    'request_code' => isset($row['request_code']) ? $row['request_code'] : ''
                )
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function updateStatus($id = null)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        try {
            $payload = $this->getPayload();
            $status = isset($payload['status']) ? (string) $payload['status'] : '';

            $denied = $this->requireFinanceRequestStatusPermission($status);
            if ($denied !== null) {
                return $denied;
            }

            $id = (int) $id;
            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();
            $note = isset($payload['note']) ? (string) $payload['note'] : '';

            $row = $this->requestsModel->updateStatus($companyId, $userId, $id, $status, $note);

            $responseData = array('row' => $row);
            $requestType = is_array($row) ? strtolower(trim((string) ($row['request_type'] ?? ''))) : '';
            $isApproveOnly = (
                $requestType === 'procurement_finance_approval'
                || strpos($requestType, 'finance_approval') !== false
                || strpos($requestType, 'purchase_approval') !== false
            );

            if (is_array($row) && in_array($status, array('approved', 'completed'), true) && !$isApproveOnly) {
                $voucherDraft = (new FinancePostingRequestEngine())->ensureDraftVoucherForFinanceRequestRow($companyId, $row, $userId);
                if (empty($voucherDraft['skipped'])) {
                    $responseData['voucher_draft'] = $voucherDraft;
                }
            } elseif ($isApproveOnly && in_array($status, array('approved', 'completed', 'rejected'), true)) {
                $responseData['approve_only'] = true;
                $responseData['voucher_draft'] = array(
                    'success' => true,
                    'skipped' => true,
                    'message' => 'Approve-only request — Procurement notified; no voucher/bank payment.',
                );
            }

            $action = isset($payload['action']) ? strtolower(trim((string) $payload['action'])) : '';
            if ($action === 'send_to_bank') {
                $responseData['bank_flow_deferred'] = true;
                $responseData['bank_flow_message'] = 'Post the voucher first; bank payment queue is created after voucher posting.';
            }

            $bridgeCallback = (new FinanceModuleErpBridgeService())->notifyModuleDecision(
                $companyId,
                is_array($row) ? $row : array(),
                $status,
                $userId,
                $note
            );
            if (!empty($bridgeCallback['sent']) && empty($bridgeCallback['skipped'])) {
                $responseData['erp_bridge'] = $bridgeCallback;
            }

            $bridgeMessage = '';
            if (!empty($bridgeCallback['sent']) && !empty($bridgeCallback['success'])) {
                $bridgeMessage = ' ERP updated.';
            } elseif (!empty($bridgeCallback['sent']) && empty($bridgeCallback['success'])) {
                $bridgeMessage = ' ERP update failed.';
            }

            $message = 'Request status updated.';
            if (!empty($responseData['voucher_draft']['success'])) {
                $message = !empty($responseData['voucher_draft']['duplicate'])
                    ? 'Request approved. Existing voucher draft is linked.'
                    : 'Request approved and voucher draft created.';
            } elseif (!empty($responseData['voucher_draft']) && empty($responseData['voucher_draft']['success'])) {
                $message = 'Request status updated, but voucher draft was not created: ' . (string) ($responseData['voucher_draft']['message'] ?? 'Unknown error');
            } elseif (!empty($responseData['bank_payment']['created'])) {
                $message = 'Post the voucher first; bank queue is created after voucher posting.';
            }

            return $this->response->setJSON(array(
                'status' => true,
                'success' => true,
                'message' => $message . $bridgeMessage,
                'data' => $responseData
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    public function dismissNotification($id = null)
    {
        $denied = $this->guardRequests('view');
        if ($denied !== null) {
            return $denied;
        }

        try {
            $notificationId = (int) $id;
            $companyId = $this->getCompanyId();
            $userId = $this->getUserId();

            $this->requestsModel->dismissNotification($companyId, $userId, $notificationId);

            return $this->response->setJSON(array(
                'status' => true,
                'message' => 'Notification dismissed.'
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'status' => false,
                'message' => $e->getMessage()
            ));
        }
    }

    private function guardRequests(string $action)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        return $this->requireFinancePermission('requests', $action);
    }

    private function getPayload()
    {
        $payload = $this->request->getJSON(true);

        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }

        if (!is_array($payload)) {
            $payload = array();
        }

        return $payload;
    }

    private function getCompanyId()
    {
        $context = $this->getFinanceContext();
        $companyId = (int) ($context['company_id'] ?? 0);

        if ($companyId <= 0) {
            $session = session();
            $companyId = (int) ($session->get('finance_company_id') ?: ($session->get('company_id') ?: 1));
        }

        return $companyId > 0 ? $companyId : 1;
    }

    private function getUserId()
    {
        $context = $this->getFinanceContext();
        $userId = (int) ($context['finance_user_id'] ?? 0);

        if ($userId <= 0) {
            $session = session();
            $userId = (int) ($session->get('finance_user_id') ?: ($session->get('user_id') ?: 0));
        }

        return $userId;
    }
}
