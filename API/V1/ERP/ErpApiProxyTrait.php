<?php

namespace Api\V1\Erp;

/**
 * Shared proxy to physical ERP PHP endpoints under /API/V1/Erp/.
 * PHP 7.4.33 compatible.
 */
trait ErpApiProxyTrait
{
    protected function erpProxy(string $script, array $extra = array())
    {
        $payload = array_merge(
            $this->request->getGet() ?: array(),
            $this->request->getJSON(true) ?: array(),
            $this->request->getPost() ?: array(),
            $extra
        );

        $base = rtrim((string) base_url(), '/');
        $url = $base . '/API/V1/Erp/' . ltrim($script, '/');
        $apiKey = trim((string) ($this->request->getHeaderLine('X-ERP-API-Key')
            ?: $this->request->getHeaderLine('X-API-Key')));
        if ($apiKey === '' && class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $apiKey = \App\Services\Factor\FactorSharedCredentials::erpModuleApiKey();
            if ($apiKey === '') {
                $apiKey = \App\Services\Factor\FactorSharedCredentials::mainUserApiKey();
            }
        }
        if ($apiKey === '') {
            $apiKey = trim((string) (getenv('ERP_MODULE_API_KEY') ?: getenv('MAIN_USER_API_KEY') ?: ''));
        }

        if (!function_exists('curl_init')) {
            return $this->response->setStatusCode(502)->setJSON(array('success' => false, 'message' => 'cURL unavailable.'));
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => array(
                'Accept: application/json',
                'Content-Type: application/json',
                'X-API-Key: ' . $apiKey,
                'X-ERP-API-Key: ' . $apiKey,
                'Cookie: ' . (string) ($this->request->getHeaderLine('Cookie') ?: ''),
            ),
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => false,
        ));
        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            return $this->response->setStatusCode(502)->setJSON(array(
                'success' => false,
                'message' => 'ERP API proxy failed.',
                'raw' => substr((string) $raw, 0, 300),
            ));
        }
        return $this->response->setStatusCode($status > 0 ? $status : 200)->setJSON($decoded);
    }
}
