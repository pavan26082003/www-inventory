<?php

namespace Api\V1\Procurement;

use App\Controllers\Procurement\ProcurementBaseController;
use App\Models\Procurement\ProcurementReturnModel;

class ReturnsController extends ProcurementBaseController
{
    public function incoming()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $model = new ProcurementReturnModel();

        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'incoming' => $model->incomingReturnRequests($brandId),
                'queue' => $model->purchaseReturns($brandId)
            )
        ));
    }
}
