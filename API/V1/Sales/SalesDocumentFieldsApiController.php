<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesDocumentFieldService;

class SalesDocumentFieldsApiController extends SalesBaseController
{
    public function index($entity = '')
    {
        try {
            $activeOnly = (string) $this->request->getGet('all') !== '1';
            return $this->salesJsonSuccess((new SalesDocumentFieldService())->listDefinitions($this->getSalesContext(), (string) $entity, $activeOnly));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function save($entity = '')
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesDocumentFieldService())->saveDefinition($this->getSalesContext(), (string) $entity, $this->salesPayload()),
                'Field saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function deactivate($entity = '', $id = 0)
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesDocumentFieldService())->deactivate($this->getSalesContext(), (string) $entity, (int) $id),
                'Field turned off.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
