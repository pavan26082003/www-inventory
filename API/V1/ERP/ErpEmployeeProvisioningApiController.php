<?php

namespace Api\V1\Erp;

use App\Services\Erp\ErpUserProvisioningService;
use CodeIgniter\Controller;

/**
 * CI4 ERP employee provisioning API.
 * PHP 7.4.33 compatible.
 */
class ErpEmployeeProvisioningApiController extends Controller
{
    public function health()
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'ERP Employee Provisioning API is reachable.',
            'data' => array('api' => 'erp_employee_provisioning', 'time' => date('c')),
            'source' => 'erp_api',
        ));
    }

    public function provision()
    {
        $payload = array_merge(
            $this->request->getGet() ?: array(),
            $this->request->getJSON(true) ?: array(),
            $this->request->getPost() ?: array()
        );
        if (!$this->hasServiceKey()) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Unauthorized. Valid ERP service API key is required.',
            ));
        }
        $service = new ErpUserProvisioningService();
        $result = $service->provision($payload);
        return $this->response->setStatusCode((int) ($result['http_status'] ?? 200))->setJSON(array(
            'success' => !empty($result['success']),
            'message' => (string) ($result['message'] ?? ''),
            'data' => isset($result['data']) ? $result['data'] : array(),
            'source' => 'erp_api',
            'timestamp' => date('c'),
        ));
    }

    protected function hasServiceKey()
    {
        $expected = '';
        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $expected = \App\Services\Factor\FactorSharedCredentials::erpModuleApiKey();
        }
        if ($expected === '') {
            $expected = trim((string) (getenv('ERP_MODULE_API_KEY') ?: getenv('ERP_API_KEY') ?: getenv('MAIN_USER_API_KEY') ?: ''));
        }
        if ($expected === '') {
            // Load secrets file once
            $path = WRITEPATH . 'dms-secrets.local.env';
            if (is_file($path)) {
                foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                        continue;
                    }
                    list($k, $v) = explode('=', $line, 2);
                    if (in_array(trim($k), array('ERP_MODULE_API_KEY', 'ERP_API_KEY', 'MAIN_USER_API_KEY'), true) && trim($v) !== '') {
                        $expected = trim($v);
                        break;
                    }
                }
            }
        }
        if ($expected === '') {
            return false;
        }
        $provided = trim((string) ($this->request->getHeaderLine('X-ERP-API-Key')
            ?: $this->request->getHeaderLine('X-Module-API-Key')
            ?: $this->request->getHeaderLine('X-API-Key')));
        return $provided !== '' && hash_equals($expected, $provided);
    }
}
