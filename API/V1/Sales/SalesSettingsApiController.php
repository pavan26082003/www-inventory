<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Models\Sales\SalesBaseModel;
use App\Services\Sales\SalesFactorApiClient;
use App\Services\Sales\SalesSettingsService;

class SalesSettingsApiController extends SalesBaseController
{
    public function show()
    {
        try {
            return $this->salesJsonSuccess((new SalesSettingsService())->getBundle($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function brandProfile()
    {
        try {
            $context = $this->getSalesContext();
            $brandId = (new SalesBaseModel())->factorBrandId($context);
            $userId = (int) ($context['user_id'] ?? 0);
            $result = (new SalesFactorApiClient())->brandProfile($userId, $brandId);
            if (empty($result['ok'])) {
                return $this->salesJsonError((string) ($result['message'] ?? 'Factor brand is not available.'), 403);
            }
            return $this->salesJsonSuccess($result['brand'], 'Factor brand loaded.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function save()
    {
        try {
            return $this->salesJsonSuccess(
                (new SalesSettingsService())->save($this->getSalesContext(), $this->salesPayload()),
                'Sales settings saved.'
            );
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }
}
