<?php

namespace Api\V1\Erp;

use App\Services\Erp\ErpAccessReconciliationService;
use CodeIgniter\Controller;

/**
 * Brand/module/user access suspension sync (no deletes).
 * PHP 7.4.33 compatible.
 */
class ErpAccessSyncApiController extends Controller
{
    public function health()
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'ERP Access Sync API is reachable.',
            'data' => array('api' => 'erp_access_sync', 'time' => date('c')),
        ));
    }

    public function suspend()
    {
        if (!$this->hasServiceKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $actor = (int) ($payload['actor_user_id'] ?? 0);
        if ($actor <= 0) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'actor_user_id is required for access suspension.',
                'data' => array('denial_reason' => 'access_denied_missing_acting_administrator'),
            ));
        }
        $service = new ErpAccessReconciliationService();
        $result = $service->suspendAccess($payload, (string) ($payload['reason'] ?? 'manual_reconcile'), $actor);
        return $this->response->setStatusCode(!empty($result['success']) ? 200 : 422)->setJSON(array(
            'success' => !empty($result['success']),
            'message' => (string) ($result['message'] ?? ''),
            'data' => isset($result['data']) ? $result['data'] : $result,
            'source' => 'erp_api',
        ));
    }

    public function reconcile()
    {
        if (!$this->hasServiceKey()) {
            return $this->unauthorized();
        }
        $payload = array_merge($this->request->getGet() ?: array(), $this->request->getJSON(true) ?: array(), $this->request->getPost() ?: array());
        $brandId = (string) ($payload['brand_id'] ?? '');
        $moduleKey = (string) ($payload['module_key'] ?? '');
        $actor = (int) ($payload['actor_user_id'] ?? 0);
        $service = new ErpAccessReconciliationService();
        $result = $service->reconcileBrand($brandId, $moduleKey, $actor);
        $code = 200;
        if (empty($result['success'])) {
            $code = !empty($result['blocked']) || !empty($result['pending']) ? 422 : 422;
        }
        return $this->response->setStatusCode($code)->setJSON(array(
            'success' => !empty($result['success']),
            'message' => (string) ($result['message'] ?? ''),
            'data' => isset($result['data']) ? $result['data'] : $result,
            'source' => 'erp_api',
        ));
    }

    protected function unauthorized()
    {
        return $this->response->setStatusCode(401)->setJSON(array(
            'success' => false,
            'message' => 'Unauthorized. Valid ERP service API key is required.',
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
        if ($expected === '' && defined('WRITEPATH') && is_file(WRITEPATH . 'dms-secrets.local.env')) {
            foreach (file(WRITEPATH . 'dms-secrets.local.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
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
        if ($expected === '') {
            return false;
        }
        $provided = trim((string) ($this->request->getHeaderLine('X-ERP-API-Key')
            ?: $this->request->getHeaderLine('X-API-Key')));
        return $provided !== '' && hash_equals($expected, $provided);
    }
}
