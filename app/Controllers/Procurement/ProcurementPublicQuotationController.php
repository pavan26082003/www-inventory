<?php

namespace App\Controllers\Procurement;

use CodeIgniter\Controller;
use App\Models\Procurement\ProcurementQuotationModel;

class ProcurementPublicQuotationController extends Controller
{
    private function model()
    {
        return new ProcurementQuotationModel();
    }

    public function form($token)
    {
        $token = trim((string) $token);

        if ($token === '') {
            return view('procurement/quotation-expired');
        }

        $data = $this->model()->publicQuotationData($token);

        if (empty($data)) {
            return view('procurement/quotation-expired');
        }

        return view('procurement/quotation-public', array(
            'quote_data' => $data,
            'token' => $token
        ));
    }

    public function submit($token)
    {
        $token = trim((string) $token);

        if ($token === '') {
            return view('procurement/quotation-expired');
        }

        $input = array(
            'submit_method' => 'form',
            'quotation_no' => $this->request->getPost('quotation_no'),
            'valid_until' => $this->request->getPost('valid_until'),
            'delivery_days' => $this->request->getPost('delivery_days'),
            'quality_grade' => $this->request->getPost('quality_grade'),
            'warranty_months' => $this->request->getPost('warranty_months'),
            'payment_terms' => $this->request->getPost('payment_terms'),
            'return_policy' => $this->request->getPost('return_policy'),
            'tax_amount' => $this->request->getPost('tax_amount'),
            'notes' => $this->request->getPost('notes'),
            'items' => $this->request->getPost('items')
        );

        $result = $this->model()->submitPublicQuotation($token, $input, null);

        if (!empty($result['success'])) {
            return view('procurement/quotation-success', array(
                'result' => $result
            ));
        }

        return redirect()->back()->withInput()->with(
            'error',
            isset($result['message']) ? $result['message'] : 'Unable to submit quotation.'
        );
    }
}