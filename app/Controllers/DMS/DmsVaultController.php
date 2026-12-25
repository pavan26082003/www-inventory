<?php

namespace App\Controllers\Dms;

use App\Services\Dms\DmsV1ApiClient;

/**
 * Thin legacy facade for confidential vault.
 * All data work is proxied to /api/v1/dms/vault/* (API/V1/dms).
 * PHP 7.4 compatible.
 */
class DmsVaultController extends DmsBaseController
{
    /** @var DmsV1ApiClient|null */
    protected $v1;

    protected function v1()
    {
        if (!$this->v1) {
            $this->v1 = new DmsV1ApiClient();
        }
        return $this->v1;
    }

    protected function proxyV1($method, $path, array $query = array(), $body = null)
    {
        $result = $this->v1()->request($method, $path, $query, $body);
        $status = (int) ($result['status'] ?? 500);
        if ($status < 100) {
            $status = !empty($result['success']) ? 200 : 500;
        }
        $payload = $result['raw'];
        if (!is_array($payload) || $payload === array()) {
            $payload = array(
                'success' => !empty($result['success']),
                'message' => (string) ($result['message'] ?? 'DMS V1 API error'),
                'data' => $result['data'],
            );
            if (!empty($result['errors'])) {
                $payload['errors'] = $result['errors'];
            }
        }
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    public function status()
    {
        return $this->proxyV1('GET', 'vault/status');
    }

    public function setPin()
    {
        return $this->proxyV1('POST', 'vault/set-pin', array(), $this->collectPayload());
    }

    public function verify()
    {
        return $this->proxyV1('POST', 'vault/verify', array(), $this->collectPayload());
    }

    public function lock()
    {
        return $this->proxyV1('POST', 'vault/lock', array(), array());
    }

    public function confidentialDocuments()
    {
        return $this->proxyV1('GET', 'vault/confidential-documents');
    }

    public function addCandidates()
    {
        $q = trim((string) $this->request->getGet('q'));
        $query = array();
        if ($q !== '') {
            $query['q'] = $q;
        }
        return $this->proxyV1('GET', 'vault/add-candidates', $query);
    }

    public function addDocuments()
    {
        return $this->proxyV1('POST', 'vault/add-documents', array(), $this->collectPayload());
    }

    public function removeDocuments()
    {
        return $this->proxyV1('POST', 'vault/remove-documents', array(), $this->collectPayload());
    }
}
