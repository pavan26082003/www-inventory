<?php

namespace App\Controllers\finance;

use App\Services\finance\FinanceExternalApiSyncEngine;

/**
 * FinanceExternalSyncController
 *
 * Finance-side test/controller endpoints for External API Sync Engine.
 * API/V1 module data controllers will be created later.
 * PHP 7.4.33 compatible.
 */
class FinanceExternalSyncController extends Finance_BaseController
{
    public function status()
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $permissionCheck = $this->requireFinancePermission('accounting-controls', 'view');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $engine = new FinanceExternalApiSyncEngine();
        $companyId = $this->resolveCompanyId();

        return $this->response->setJSON($engine->status($companyId));
    }

    public function demoImport($moduleKey = 'procurement')
    {
        $engine = new FinanceExternalApiSyncEngine();
        $companyId = $this->resolveCompanyId();

        return $this->response->setJSON($engine->importDemoEvent($companyId, $moduleKey));
    }

    public function syncSource($sourceId)
    {
        $engine = new FinanceExternalApiSyncEngine();
        $companyId = $this->resolveCompanyId();

        return $this->response->setJSON($engine->syncConfiguredSource((int)$sourceId, $companyId));
    }

    public function syncUrl()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $moduleKey = isset($payload['module_key']) ? (string)$payload['module_key'] : (string)($this->request->getGet('module_key') ?: '');
        $apiUrl = isset($payload['api_url']) ? (string)$payload['api_url'] : (string)($this->request->getGet('api_url') ?: '');
        $companyId = isset($payload['company_id']) ? (int)$payload['company_id'] : $this->resolveCompanyId();

        $options = array(
            'method' => isset($payload['method']) ? (string)$payload['method'] : 'GET',
            'params' => isset($payload['params']) && is_array($payload['params']) ? $payload['params'] : array(),
            'headers' => isset($payload['headers']) && is_array($payload['headers']) ? $payload['headers'] : array(),
            'body' => isset($payload['body']) && is_array($payload['body']) ? $payload['body'] : null,
            'timeout' => isset($payload['timeout']) ? (int)$payload['timeout'] : 20,
        );

        $engine = new FinanceExternalApiSyncEngine();
        return $this->response->setJSON($engine->syncUrl($moduleKey, $apiUrl, $companyId, $options));
    }

    public function importJson()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Invalid JSON payload.',
            ));
        }

        $moduleKey = isset($payload['module']) ? (string)$payload['module'] : (string)($payload['module_key'] ?? '');
        if ($moduleKey === '' && isset($payload['data']['module'])) {
            $moduleKey = (string)$payload['data']['module'];
        }

        $companyId = isset($payload['company_id']) ? (int)$payload['company_id'] : $this->resolveCompanyId();
        $apiSourceUrl = isset($payload['api_source_url']) ? (string)$payload['api_source_url'] : 'manual-json://finance-external-api-sync';

        $engine = new FinanceExternalApiSyncEngine();
        return $this->response->setJSON($engine->importApiResponse($moduleKey, $payload, $apiSourceUrl, array(
            'company_id' => $companyId,
            'log_run' => true,
        )));
    }

    protected function resolveCompanyId()
    {
        $companyId = 0;

        $getCompany = $this->request->getGet('company_id');
        $postCompany = $this->request->getPost('company_id');

        if ($getCompany !== null && $getCompany !== '') {
            $companyId = (int)$getCompany;
        } elseif ($postCompany !== null && $postCompany !== '') {
            $companyId = (int)$postCompany;
        }

        if ($companyId <= 0 && method_exists($this, 'getFinanceContext')) {
            try {
                $context = $this->getFinanceContext();
                if (is_array($context)) {
                    if (!empty($context['company_id'])) {
                        $companyId = (int)$context['company_id'];
                    } elseif (!empty($context['company']['id'])) {
                        $companyId = (int)$context['company']['id'];
                    }
                }
            } catch (\Throwable $e) {
                $companyId = 0;
            }
        }

        return $companyId > 0 ? $companyId : 1;
    }
}
