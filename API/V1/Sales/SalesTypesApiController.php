<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Models\Sales\SalesTypesService;

class SalesTypesApiController extends SalesBaseController
{
    protected function service(): SalesTypesService
    {
        return new SalesTypesService();
    }

    public function bootstrap()
    {
        try {
            $context = $this->getSalesContext();
            $type = $this->request->getGet('sales_type');
            if ($type !== null && $type !== '') {
                $context['sales_type'] = (string) $type;
            }
            return $this->salesJsonSuccess($this->service()->bootstrap($context));
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function dashboard()
    {
        try {
            $context = $this->getSalesContext();
            $type = $this->request->getGet('sales_type');
            $typeId = ($type !== null && $type !== '') ? (string) $type : 'all';
            $context['sales_type'] = $typeId;
            return $this->salesJsonSuccess($this->service()->dashboardFor($typeId, $context));
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function settings()
    {
        try {
            return $this->salesJsonSuccess($this->service()->listSettings($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function saveEnabled()
    {
        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            $map = isset($payload['enabled']) && is_array($payload['enabled']) ? $payload['enabled'] : $payload;
            return $this->salesJsonSuccess(
                $this->service()->saveEnabled($map, $this->getSalesContext()),
                'Sales types updated.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->salesJsonError($e->getMessage(), 403);
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }

    public function saveUserAccess()
    {
        try {
            $payload = $this->request->getJSON(true);
            if (!is_array($payload)) {
                $payload = $this->request->getPost();
            }
            $userId = isset($payload['user_id']) ? (int) $payload['user_id'] : 0;
            $types = isset($payload['types']) && is_array($payload['types']) ? $payload['types'] : array();
            if ($userId <= 0) {
                return $this->salesJsonError('user_id is required.');
            }
            return $this->salesJsonSuccess(
                $this->service()->saveUserAccess($userId, $types, $this->getSalesContext()),
                'User sales-type access updated.'
            );
        } catch (\InvalidArgumentException $e) {
            return $this->salesJsonError($e->getMessage(), 403);
        } catch (\Throwable $e) {
            return $this->salesJsonError($e->getMessage(), 500);
        }
    }
}
