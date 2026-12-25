<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementPurchaseOrderModel;
use CodeIgniter\Controller;

class ProcurementPublicPoController extends Controller
{
    private function model()
    {
        return new ProcurementPurchaseOrderModel();
    }

    public function portal($token)
    {
        $context = $this->model()->publicPoContext($token);
        if (empty($context['success'])) {
            return view('procurement/po-expired', array(
                'message' => isset($context['message']) ? $context['message'] : 'Purchase order link is unavailable.',
            ));
        }

        $context['submit_url'] = site_url('procurement/po/vendor/portal/' . rawurlencode((string) $token));
        $context['reject_url'] = site_url('procurement/po/vendor/reject/' . rawurlencode((string) $token));
        $context['error_message'] = '';
        $context['old'] = array();

        try {
            $monitor = new \App\Services\procurement\ProcurementDeliveryMonitorService();
            $case = $monitor->findCaseByPoToken($token);
            $context['delivery_case'] = $case;
            $context['delivery_workflow_enabled'] = !empty($case) || (
                !empty($context['po']['brand_id']) && $monitor->isEnabled((int) $context['po']['brand_id'])
            );
        } catch (\Throwable $e) {
            $context['delivery_case'] = null;
            $context['delivery_workflow_enabled'] = false;
        }

        return view('procurement/po-public', $context);
    }

    public function submit($token)
    {
        $action = strtolower(trim((string) $this->request->getPost('portal_action')));
        if ($action === 'delay_response') {
            return $this->submitDelayResponse($token);
        }

        $file = $this->request->getFile('invoice_file');
        $result = $this->model()->submitVendorPoPortal($token, $this->request->getPost(), $file);

        if (!empty($result['success']) && strtolower(trim((string) $this->request->getPost('decision'))) === 'reject') {
            return view('procurement/po-success', array(
                'title' => 'Purchase Order Rejected',
                'message' => isset($result['message']) ? $result['message'] : 'Purchase order rejected.',
                'po_no' => isset($result['data']['po_no']) ? $result['data']['po_no'] : '',
                'tone' => 'reject',
            ));
        }

        if (empty($result['success'])) {
            $context = $this->model()->publicPoContext($token);
            if (empty($context['success'])) {
                return view('procurement/po-expired', array(
                    'message' => isset($result['message']) ? $result['message'] : 'Purchase order submission failed.',
                ));
            }

            $context['submit_url'] = site_url('procurement/po/vendor/portal/' . rawurlencode((string) $token));
            $context['reject_url'] = site_url('procurement/po/vendor/reject/' . rawurlencode((string) $token));
            $context['error_message'] = isset($result['message']) ? $result['message'] : 'Unable to submit purchase order response.';
            $context['old'] = $this->request->getPost();
            return view('procurement/po-public', $context);
        }

        return view('procurement/po-success', array(
            'title' => 'Purchase Order Accepted',
            'message' => isset($result['message']) ? $result['message'] : 'Purchase order accepted and invoice submitted.',
            'po_no' => isset($result['data']['po_no']) ? $result['data']['po_no'] : '',
            'invoice_no' => isset($result['data']['invoice_no']) ? $result['data']['invoice_no'] : '',
            'tone' => 'accept',
        ));
    }

    private function submitDelayResponse($token)
    {
        $monitor = new \App\Services\procurement\ProcurementDeliveryMonitorService();
        $case = $monitor->findCaseByPoToken($token);
        if (empty($case)) {
            // Ensure case exists if flag on and PO accepted
            $context = $this->model()->publicPoContext($token);
            if (!empty($context['success']) && !empty($context['po']['id'])) {
                $monitor->openCaseForPo((int) $context['po']['id'], array());
                $case = $monitor->findCaseByPoToken($token);
            }
        }
        if (empty($case)) {
            return view('procurement/po-expired', array(
                'message' => 'Delivery monitoring is not available for this purchase order.',
            ));
        }

        $result = $monitor->recordVendorResponse(
            (int) $case['brand_id'],
            (int) $case['id'],
            $this->request->getPost(),
            array('recorded_source' => 'vendor_portal')
        );

        if (empty($result['success'])) {
            $context = $this->model()->publicPoContext($token);
            $context['submit_url'] = site_url('procurement/po/vendor/portal/' . rawurlencode((string) $token));
            $context['reject_url'] = site_url('procurement/po/vendor/reject/' . rawurlencode((string) $token));
            $context['error_message'] = isset($result['message']) ? $result['message'] : 'Unable to save delay response.';
            $context['old'] = $this->request->getPost();
            $context['delivery_case'] = $case;
            return view('procurement/po-public', $context);
        }

        return view('procurement/po-success', array(
            'title' => 'Delivery Update Received',
            'message' => isset($result['message']) ? $result['message'] : 'Thank you. Your delivery update was recorded.',
            'po_no' => '',
            'tone' => 'accept',
        ));
    }
}
