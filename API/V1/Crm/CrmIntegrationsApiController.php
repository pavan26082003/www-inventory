<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Models\Crm\CrmIntegrationModel;

class CrmIntegrationsApiController extends CrmBaseController
{
    public function index()
    {
        try {
            $model = new CrmIntegrationModel();
            $model->ensureCatalog($this->getSalesContext());
            $items = $model->listRows($this->getSalesContext(), $this->crmFilters());
            return $this->crmJsonSuccess(array('items' => $items, 'total' => count($items)));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function connect($id = 0)
    {
        try {
            $model = new CrmIntegrationModel();
            $payload = $this->crmPayload();
            $ok = $model->updateRow($this->getSalesContext(), (int) $id, array(
                'connected' => 1,
                'account_label' => (string) ($payload['account'] ?? $payload['account_label'] ?? 'Connected account'),
                'last_sync_at' => date('Y-m-d H:i:s'),
                'health' => 'Healthy',
                'leads_received' => (int) ($payload['leads_received'] ?? 0),
            ));
            if (!$ok) {
                return $this->crmJsonError('Integration not found.', 404);
            }
            return $this->crmJsonSuccess($model->findById($this->getSalesContext(), (int) $id), 'Connected.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function disconnect($id = 0)
    {
        try {
            $model = new CrmIntegrationModel();
            $ok = $model->updateRow($this->getSalesContext(), (int) $id, array(
                'connected' => 0,
                'health' => '—',
            ));
            if (!$ok) {
                return $this->crmJsonError('Integration not found.', 404);
            }
            return $this->crmJsonSuccess($model->findById($this->getSalesContext(), (int) $id), 'Disconnected.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
