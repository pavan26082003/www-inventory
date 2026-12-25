<?php

namespace Api\V1\Factor;

use App\Controllers\Security_Controller;
use App\Models\Factor\FactorModuleLaunchModel;
use App\Services\Factor\FactorLocalOwnerSync;
use App\Services\Factor\FactorModuleLaunchService;

/**
 * Applist shortcut check. The signed-in session is the user.
 * Reads Factor through the default CodeIgniter connection.
 * PHP 7.4.33 compatible.
 */
class FactorModuleLaunchApiController extends Security_Controller
{
    public function check()
    {
        helper('control_center');
        $gridId = function_exists('control_center_login_grid_id')
            ? (string) control_center_login_grid_id($this->login_user)
            : '';
        $userId = 0;
        if ($gridId !== '' && function_exists('control_center_user_id_for_grid')) {
            $userId = (int) control_center_user_id_for_grid($gridId);
        }
        if ($userId <= 0) {
            $userId = isset($this->login_user->id) ? (int) $this->login_user->id : 0;
        }
        if ($userId <= 0) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Sign in is required.',
                'data' => array(),
            ));
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = array();
        }
        $posted = $this->request->getPost();
        if (is_array($posted)) {
            $payload = array_merge($posted, $payload);
        }

        $appId = (string) ($payload['app_id'] ?? '');
        $brandId = (string) ($payload['brand_id'] ?? '');
        $branchId = (string) ($payload['branch_id'] ?? '');
        if ($gridId === '') {
            $gridId = null;
        }
        try {
            $resolved = (new \App\Services\Factor\FactorGridIdentity())->resolve($userId, $gridId === null ? '' : (string) $gridId, 0, null, false);
            if (!empty($resolved['ok'])) {
                $gridId = $resolved['grid_id'];
                $session = session();
                if ($session && (int) $session->get('user_id') === $userId) {
                    $session->set('factor_grid_id', $gridId);
                    $session->set('factor_grid_verified', 1);
                }
            }
        } catch (\Throwable $e) {
            $gridId = null;
        }
        $decision = (new FactorModuleLaunchModel())->launch($userId, $appId, $brandId, $branchId);
        $decision['user_id'] = $userId;
        $decision['grid_id'] = $gridId;

        if (!empty($decision['allowed'])) {
            (new FactorModuleLaunchService())->remember(
                $userId,
                $appId,
                (string) $decision['module_key'],
                (string) $decision['brand_id'],
                (string) $decision['branch_id']
            );
            try {
                (new FactorLocalOwnerSync())->reconcile(
                    $userId,
                    (string) $decision['brand_id'],
                    (string) $decision['branch_id'],
                    (string) $decision['module_key']
                );
            } catch (\Throwable $e) {
                log_message('error', 'Local owner sync failed: ' . $e->getMessage());
            }
            $decision['redirect'] = site_url((string) $decision['route']);
        }

        $ok = !empty($decision['allowed']) || !empty($decision['needs_choice']);
        return $this->response->setStatusCode($ok ? 200 : 403)->setJSON(array(
            'success' => $ok,
            'message' => (string) ($decision['message'] ?? ''),
            'data' => $decision,
        ));
    }
}
