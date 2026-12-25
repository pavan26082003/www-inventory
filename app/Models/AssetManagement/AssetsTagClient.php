<?php

namespace App\Models\AssetManagement;

use Config\AssetManagement;
use Config\Services;

/** API-only adapter for the existing AssetsTag asset master. */
class AssetsTagClient
{
    protected $config;
    protected $client;

    public function __construct()
    {
        $this->config = new AssetManagement();
        $this->client = Services::curlrequest(array(
            'timeout' => (int) $this->config->assetsTagTimeoutSeconds,
            'verify' => (bool) $this->config->assetsTagVerifyTls,
            'http_errors' => false,
        ));
    }

    protected function request($method, $query = array(), $payload = null)
    {
        $query = is_array($query) ? $query : array();
        if (!isset($query['brand_id']) && is_array($payload) && isset($payload['brand_id'])) {
            $query['brand_id'] = (int) $payload['brand_id'];
        }
        if (!isset($query['brand_id'])) {
            $query['brand_id'] = 0;
        } else {
            $query['brand_id'] = (int) $query['brand_id'];
        }

        $options = array(
            'query' => $query,
            'headers' => array(
                'Accept' => 'application/json',
                'X-API-Key' => (string) ($this->config->assetsTagApiKey ?? ''),
            ),
        );
        if ($payload !== null) {
            if (is_array($payload) && !isset($payload['brand_id']) && (int) $query['brand_id'] > 0) {
                $payload['brand_id'] = (int) $query['brand_id'];
            }
            $options['json'] = $payload;
        }
        try {
            $response = $this->client->request($method, $this->config->assetsTagApiUrl, $options);
            $body = json_decode((string) $response->getBody(), true);
            if ($response->getStatusCode() >= 400 || !is_array($body)) {
                return array(
                    'success' => false,
                    'state' => is_array($body) ? (string) ($body['state'] ?? '') : '',
                    'message' => is_array($body) ? ($body['message'] ?? 'AssetsTag request failed.') : 'Invalid AssetsTag response.',
                    'data' => is_array($body) ? ($body['data'] ?? null) : null,
                );
            }
            return $body;
        } catch (\Throwable $e) {
            log_message('error', 'AssetsTag API unavailable: {message}', array('message' => $e->getMessage()));
            return array('success' => false, 'message' => 'Asset master service is temporarily unavailable.', 'data' => null);
        }
    }

    public function listAssets($filters = array())
    {
        $filters = is_array($filters) ? $filters : array();
        if (!isset($filters['brand_id'])) {
            $filters['brand_id'] = 0;
        }
        return $this->request('GET', array_merge(array('action' => 'list', 'type' => 'assets'), $filters));
    }

    public function getAsset($identity, $brandId = 0)
    {
        $identity = trim((string) $identity);
        if ($identity === '') {
            return array('success' => false, 'message' => 'Asset identity is required.', 'data' => null);
        }

        $exact = $this->request('GET', array('action' => 'get', 'type' => 'assets', 'id' => $identity, 'brand_id' => (int) $brandId));
        if (!empty($exact['success']) && !empty($exact['data'])) {
            return $exact;
        }

        $list = $this->listAssets(array('search' => $identity, 'limit' => 50, 'brand_id' => (int) $brandId));
        if (empty($list['success']) || !is_array($list['data'] ?? null)) {
            return $list;
        }
        foreach ($list['data'] as $asset) {
            foreach (array('assetId', 'assetCode', 'tag192', 'uniqueId', 'assetTagId') as $key) {
                if (isset($asset[$key]) && hash_equals(strtolower(trim((string) $asset[$key])), strtolower($identity))) {
                    return array('success' => true, 'message' => 'Asset found.', 'data' => $asset);
                }
            }
        }
        return array('success' => false, 'message' => 'Asset not found.', 'data' => null);
    }

    public function updateAsset($identity, $payload, $brandId = 0)
    {
        $payload = is_array($payload) ? $payload : array();
        $payload['brand_id'] = (int) $brandId;
        return $this->request('POST', array(
            'action' => 'update',
            'type' => 'assets',
            'id' => (string) $identity,
            'brand_id' => (int) $brandId,
        ), $payload);
    }

    public function createAsset($payload, $brandId = 0)
    {
        $payload = is_array($payload) ? $payload : array();
        $payload['brand_id'] = (int) $brandId;
        return $this->request('POST', array(
            'action' => 'create',
            'type' => 'assets',
            'brand_id' => (int) $brandId,
        ), $payload);
    }

    public function createTransfer($payload, $brandId = 0)
    {
        $payload = is_array($payload) ? $payload : array();
        $payload['brand_id'] = (int) $brandId;
        return $this->request('POST', array(
            'action' => 'create',
            'type' => 'transfers',
            'brand_id' => (int) $brandId,
        ), $payload);
    }

    public function completeTransfer($transferNo, $brandId = 0)
    {
        return $this->request('POST', array(
            'action' => 'completeTransfer',
            'type' => 'transfers',
            'id' => (string) $transferNo,
            'brand_id' => (int) $brandId,
        ), array('brand_id' => (int) $brandId));
    }

    public function createDisposal($payload, $brandId = 0)
    {
        $payload = is_array($payload) ? $payload : array();
        $payload['brand_id'] = (int) $brandId;
        return $this->request('POST', array(
            'action' => 'create',
            'type' => 'disposals',
            'brand_id' => (int) $brandId,
        ), $payload);
    }

    public function completeDisposal($disposalNo, $brandId = 0)
    {
        return $this->request('POST', array(
            'action' => 'completeDisposal',
            'type' => 'disposals',
            'id' => (string) $disposalNo,
            'brand_id' => (int) $brandId,
        ), array('brand_id' => (int) $brandId));
    }

    public function listTransfers($filters = array())
    {
        $filters = is_array($filters) ? $filters : array();
        if (!isset($filters['brand_id'])) {
            $filters['brand_id'] = 0;
        }
        return $this->request('GET', array_merge(array('action' => 'list', 'type' => 'transfers'), $filters));
    }

    public function health($brandId = 0)
    {
        if (trim((string) ($this->config->assetsTagApiUrl ?? '')) === ''
            || trim((string) ($this->config->assetsTagApiKey ?? '')) === ''
            || (int) $brandId <= 0
        ) {
            return array(
                'success' => false,
                'state' => 'configuration_error',
                'message' => 'Asset Master URL, service key, or brand scope is not configured.',
                'data' => null,
            );
        }
        $previous = $this->client;
        $this->client = Services::curlrequest(array(
            'timeout' => max(1, (int) ($this->config->assetsTagHealthTimeoutSeconds ?? 2)),
            'verify' => (bool) $this->config->assetsTagVerifyTls,
            'http_errors' => false,
        ));
        try {
            $result = $this->request('GET', array('action' => 'health', 'brand_id' => (int) $brandId));
        } finally {
            $this->client = $previous;
        }
        if (!empty($result['success'])) {
            $result['state'] = 'available';
        } elseif (($result['state'] ?? '') !== 'configuration_error') {
            $result['state'] = 'unavailable';
        }
        return $result;
    }
}
