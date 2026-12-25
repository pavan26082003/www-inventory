<?php
namespace App\Controllers\Procurement;
use App\Models\Procurement\ProcurementIncomingModel;

class ProcurementIncomingController extends ProcurementBaseController
{
    private function model(){ return new ProcurementIncomingModel(); }

    public function accept($integrationId)
    {
        if (!$this->requireProcurementAccess()) return $this->procurementAccessDeniedJson();
        return $this->jsonResult($this->model()->acceptIncoming($this->procurementUser, (int)$integrationId));
    }

    public function reject($integrationId)
    {
        if (!$this->requireProcurementAccess()) return $this->procurementAccessDeniedJson();
        return $this->jsonResult($this->model()->rejectIncoming($this->procurementUser, (int)$integrationId, $this->request->getPost('reason')));
    }
}
