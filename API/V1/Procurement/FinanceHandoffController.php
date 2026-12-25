<?php

namespace Api\V1\Procurement;

use App\Controllers\Procurement\ProcurementBaseController;
use App\Models\Procurement\ProcurementFinanceModel;

class FinanceHandoffController extends ProcurementBaseController
{
    public function index()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $model = new ProcurementFinanceModel();

        return $this->response->setJSON(array(
            'success' => true,
            'data' => $model->financeHandoffs($brandId)
        ));
    }

    public function create()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $model = new ProcurementFinanceModel();

        return $this->jsonResult(
            $model->sendToFinance($this->procurementUser, (int) $this->request->getPost('quotation_id'))
        );
    }
}
