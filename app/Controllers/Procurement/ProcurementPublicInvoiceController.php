<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementInvoiceModel;
use CodeIgniter\Controller;

class ProcurementPublicInvoiceController extends Controller
{
    private function model()
    {
        return new ProcurementInvoiceModel();
    }

    public function form($token)
    {
        $context = $this->model()->publicInvoiceContext($token);
        if (empty($context['success'])) {
            return view('procurement/invoice-expired', array('message' => isset($context['message']) ? $context['message'] : 'Invoice upload link is unavailable.'));
        }

        return view('procurement/invoice-public', $context);
    }

    public function submit($token)
    {
        $file = $this->request->getFile('invoice_file');
        $result = $this->model()->submitPublicInvoice($token, $this->request->getPost(), $file);

        if (empty($result['success'])) {
            $context = $this->model()->publicInvoiceContext($token);
            if (empty($context['success'])) {
                return view('procurement/invoice-expired', array('message' => isset($result['message']) ? $result['message'] : 'Invoice upload failed.'));
            }
            $context['error_message'] = isset($result['message']) ? $result['message'] : 'Invoice upload failed.';
            $context['old'] = $this->request->getPost();
            return view('procurement/invoice-public', $context);
        }

        return view('procurement/invoice-success', array('message' => isset($result['message']) ? $result['message'] : 'Invoice submitted successfully.'));
    }
}
