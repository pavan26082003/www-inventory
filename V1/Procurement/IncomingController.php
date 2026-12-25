<?php

namespace Api\V1\Procurement;

use App\Controllers\Procurement\ProcurementBaseController;
use App\Models\Procurement\ProcurementIncomingModel;

class IncomingController extends ProcurementBaseController
{
    public function index()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $user = $this->loadProcurementUser();
        $brandId = (int) ($user['brand_id'] ?? 0);

        $requestedBrandId = (int) $this->request->getGet('brand_id');
        if ($requestedBrandId > 0) {
            $brandId = $requestedBrandId;
        }

        $model = new ProcurementIncomingModel();

        return $this->response->setJSON(array(
            'success' => true,
            'data' => $model->incomingRequests($brandId)
        ));
    }
}
