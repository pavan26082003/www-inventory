<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AmsVendorQuotationModel;
use CodeIgniter\Controller;

/**
 * Public vendor quotation form (no AMS login).
 */
class AmsPublicQuotationController extends Controller
{
    public function form($token = '')
    {
        $model = new AmsVendorQuotationModel();
        $data = $model->publicQuotationData($token);
        if (!$data) {
            return view('asset_management/public/quotation-expired', array('message' => 'This quotation link is invalid.'));
        }
        if (($data['_portal_state'] ?? '') === 'submitted') {
            return view('asset_management/public/quotation-success', array(
                'data' => $data,
                'already' => true,
            ));
        }
        if (($data['_portal_state'] ?? '') === 'expired') {
            return view('asset_management/public/quotation-expired', array(
                'message' => 'This quotation link has expired. Contact the buyer for a new RFQ.',
            ));
        }

        return view('asset_management/public/quotation-form', array(
            'token' => $token,
            'data' => $data,
        ));
    }

    public function submit($token = '')
    {
        $model = new AmsVendorQuotationModel();
        try {
            $files = $this->request->getFileMultiple('quotation_files');
            if (!is_array($files)) {
                $files = array();
            }
            // Backward-compatible fallback for older forms/clients that still post quotation_file.
            $legacyFile = $this->request->getFile('quotation_file');
            if ($legacyFile && $legacyFile->isValid()) {
                $files[] = $legacyFile;
            }
            $result = $model->submitPublicQuotation($token, $this->request->getPost(), $files);
            $data = $model->publicQuotationData($token);
            return view('asset_management/public/quotation-success', array(
                'data' => $data ?: array(),
                'result' => $result,
                'already' => false,
            ));
        } catch (\Throwable $e) {
            $data = $model->publicQuotationData($token);
            if (!$data || ($data['_portal_state'] ?? '') !== 'open') {
                return view('asset_management/public/quotation-expired', array(
                    'message' => $e->getMessage(),
                ));
            }
            return view('asset_management/public/quotation-form', array(
                'token' => $token,
                'data' => $data,
                'error' => $e->getMessage(),
            ));
        }
    }
}
