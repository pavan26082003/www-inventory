<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AmsProcurementModel;
use CodeIgniter\Controller;

/**
 * Public vendor PO portal (accept / reject) — no AMS login.
 */
class AmsPublicPoController extends Controller
{
    protected function model()
    {
        return new AmsProcurementModel();
    }

    public function portal($token = '')
    {
        $data = $this->model()->publicPoData($token);
        if (!$data) {
            return view('asset_management/public/po-expired', array(
                'message' => 'This purchase order link is invalid.',
            ));
        }
        if (($data['_portal_state'] ?? '') === 'accepted') {
            return view('asset_management/public/po-success', array(
                'title' => 'Purchase Order Accepted',
                'message' => 'You have already accepted this purchase order.',
                'po_no' => $data['po_no'] ?? '',
                'tone' => 'accept',
            ));
        }
        if (($data['_portal_state'] ?? '') === 'rejected') {
            return view('asset_management/public/po-success', array(
                'title' => 'Purchase Order Rejected',
                'message' => 'You have already rejected this purchase order.',
                'po_no' => $data['po_no'] ?? '',
                'tone' => 'reject',
            ));
        }
        if (($data['_portal_state'] ?? '') === 'expired') {
            return view('asset_management/public/po-expired', array(
                'message' => 'This purchase order link is no longer available.',
            ));
        }

        return view('asset_management/public/po-portal', array(
            'token' => $token,
            'data' => $data,
            'error' => '',
        ));
    }

    public function submit($token = '')
    {
        try {
            $files = array(
                'acknowledgement_file' => $this->request->getFile('acknowledgement_file'),
                'invoice_file' => $this->request->getFile('invoice_file'),
            );
            $result = $this->model()->submitVendorPoResponse($token, $this->request->getPost(), $files);
            $decision = strtolower(trim((string) ($this->request->getPost('decision') ?? '')));
            return view('asset_management/public/po-success', array(
                'title' => $decision === 'reject' ? 'Purchase Order Rejected' : 'Purchase Order Accepted',
                'message' => $result['message'] ?? 'Response recorded.',
                'po_no' => $result['po_no'] ?? '',
                'invoice_no' => $result['invoice_no'] ?? '',
                'tone' => $decision === 'reject' ? 'reject' : 'accept',
            ));
        } catch (\Throwable $e) {
            $data = $this->model()->publicPoData($token);
            if (!$data || ($data['_portal_state'] ?? '') !== 'open') {
                return view('asset_management/public/po-expired', array(
                    'message' => $e->getMessage(),
                ));
            }
            return view('asset_management/public/po-portal', array(
                'token' => $token,
                'data' => $data,
                'error' => $e->getMessage(),
            ));
        }
    }

    public function print($token = '')
    {
        $html = $this->model()->printablePoHtmlByToken($token);
        if ($html === '') {
            return view('asset_management/public/po-expired', array(
                'message' => 'Printable purchase order is unavailable.',
            ));
        }
        return $this->response->setHeader('Content-Type', 'text/html; charset=UTF-8')->setBody($html);
    }

}
