<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\ProcurementQuotationModel;
use App\Models\Procurement\ProcurementFinanceModel;

class ProcurementQuotationController extends ProcurementBaseController
{
    private function model()
    {
        return new ProcurementQuotationModel();
    }

    public function recommend()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult(
            $this->model()->refreshComparison((int) $this->request->getPost('sourcing_request_id'))
        );
    }

    public function autoChoose()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult(
            $this->model()->autoChooseBestQuotation(
                $this->procurementUser,
                (int) $this->request->getPost('sourcing_request_id')
            )
        );
    }

    public function choose()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        return $this->jsonResult($this->model()->chooseQuotation($this->procurementUser, array(
            'quotation_id' => $this->request->getPost('quotation_id'),
            'selection_note' => $this->request->getPost('selection_note')
        )));
    }

    public function awardLines()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $awards = $this->request->getPost('awards');
        if (is_string($awards)) {
            $decoded = json_decode($awards, true);
            if (is_array($decoded)) {
                $awards = $decoded;
            }
        }

        return $this->jsonResult($this->model()->awardQuotationLines($this->procurementUser, array(
            'sourcing_request_id' => $this->request->getPost('sourcing_request_id'),
            'selection_note' => $this->request->getPost('selection_note'),
            'awards' => $awards
        )));
    }

    public function sendToFinance()
    {
        return $this->handleSendToFinance();
    }

    public function sendFinance()
    {
        return $this->handleSendToFinance();
    }

    public function send_to_finance()
    {
        return $this->handleSendToFinance();
    }

    private function handleSendToFinance()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        try {
            $finance = new ProcurementFinanceModel();
            $sourcingRequestId = (int) $this->request->getPost('sourcing_request_id');
            $quotationId = (int) $this->request->getPost('quotation_id');

            if ($sourcingRequestId > 0) {
                return $this->jsonResult(
                    $finance->sendAwardedToFinance($this->procurementUser, $sourcingRequestId)
                );
            }

            return $this->jsonResult(
                $finance->sendToFinance($this->procurementUser, $quotationId)
            );
        } catch (\Throwable $e) {
            return $this->jsonResult(array(
                'success' => false,
                'message' => 'Unable to send selected quotation to Finance. Please verify the finance handoff tables and try again.'
            ));
        }
    }
}
