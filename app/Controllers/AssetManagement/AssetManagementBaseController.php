<?php

namespace App\Controllers\AssetManagement;

use App\Controllers\Security_Controller;
use App\Models\AssetManagement\AssetManagementUserModel;
use Config\AssetManagement;

class AssetManagementBaseController extends Security_Controller
{
    protected $moduleUser = null;
    protected $moduleAccessMessage = '';
    protected $mainUser = array();
    protected $moduleConfig;

    public function __construct()
    {
        $this->moduleConfig = new AssetManagement();
        // Never skip Security_Controller login solely because user_id is in the request.
        // developmentMode may skip login only on an explicitly local development environment.
        $skipLogin = $this->isLocalDevelopmentMode();
        parent::__construct(!$skipLogin);
        helper(array('url', 'form', 'filesystem'));
    }

    /**
     * True only when developmentMode is on AND the environment is clearly local.
     *
     * @return bool
     */
    protected function isLocalDevelopmentMode()
    {
        if (empty($this->moduleConfig->developmentMode)) {
            return false;
        }
        $env = '';
        if (defined('ENVIRONMENT')) {
            $env = strtolower((string) ENVIRONMENT);
        }
        if ($env === '') {
            $ciEnv = getenv('CI_ENVIRONMENT');
            if ($ciEnv === false || $ciEnv === null || $ciEnv === '') {
                $ciEnv = $_ENV['CI_ENVIRONMENT'] ?? $_SERVER['CI_ENVIRONMENT'] ?? '';
            }
            $env = strtolower(trim((string) $ciEnv));
        }
        return $env === 'development';
    }

    /**
     * Read user_id from query string first, then JSON body, then POST.
     * CI4 getVar() ignores query params when Content-Type is application/json.
     *
     * @return int
     */
    protected function resolveExternalUserId()
    {
        $request = service('request');
        $id = (int) ($request->getGet('user_id') ?? 0);
        if ($id <= 0) {
            try {
                $id = (int) ($request->getJsonVar('user_id') ?? 0);
            } catch (\Throwable $e) {
                $id = 0;
            }
        }
        if ($id <= 0) {
            $id = (int) ($request->getPost('user_id') ?? 0);
        }
        return $id;
    }

    /**
     * Request brand_id (query / JSON / POST / session hint only).
     * Access is validated in loadModuleUser via findAllowedUser.
     *
     * @return int
     */
    protected function resolveBrandId()
    {
        $request = service('request');
        $brandId = (int) ($request->getGet('brand_id') ?? 0);
        if ($brandId <= 0) {
            try {
                $brandId = (int) ($request->getJsonVar('brand_id') ?? 0);
            } catch (\Throwable $e) {
                $brandId = 0;
            }
        }
        if ($brandId <= 0) {
            $brandId = (int) ($request->getPost('brand_id') ?? 0);
        }
        if ($brandId <= 0) {
            $brandId = (int) (session()->get('asset_management_brand_id') ?? 0);
        }
        return $brandId;
    }

    /**
     * Authenticated session user id (login_user / session). Never trusts request alone.
     *
     * @return int
     */
    protected function resolveSessionUserId()
    {
        $session = session();
        $id = (int) ($this->login_user->id ?? 0);
        if ($id <= 0) {
            $id = (int) ($session->get('user_id') ?? 0);
        }
        return $id;
    }

    protected function loadModuleUser()
    {
        if ($this->moduleUser !== null) {
            return $this->moduleUser ?: null;
        }

        $session = session();
        $localDev = $this->isLocalDevelopmentMode();
        $sessionId = $this->resolveSessionUserId();
        $requestId = $this->resolveExternalUserId();

        $id = 0;
        if ($sessionId > 0) {
            // Request user_id may only be used when it matches the authenticated session user.
            if ($requestId > 0 && $requestId !== $sessionId) {
                $this->moduleUser = false;
                return null;
            }
            $id = $sessionId;
        } elseif ($localDev) {
            // Local development facility only — never production impersonation.
            $id = $requestId > 0 ? $requestId : (int) $this->moduleConfig->developmentExternalUserId;
        } else {
            // No authenticated session and not local development: reject.
            $this->moduleUser = false;
            return null;
        }

        $requestEmail = trim((string) ($this->request->getGet('appuser') ?? ''));
        if ($requestEmail === '') {
            try {
                $requestEmail = trim((string) ($this->request->getJsonVar('appuser') ?? ''));
            } catch (\Throwable $e) {
                $requestEmail = '';
            }
        }
        if ($requestEmail === '') {
            $requestEmail = trim((string) ($this->request->getPost('appuser') ?? ''));
        }
        $fallbackEmail = trim((string) ($this->login_user->email ?? $session->get('appuser')));
        // Prefer session email; avoid denying valid users when a stale appuser is present.
        $email = $id > 0 ? '' : ($requestEmail !== '' ? $requestEmail : $fallbackEmail);
        if ($id <= 0 && $localDev) {
            $id = (int) $this->moduleConfig->developmentExternalUserId;
            $email = (string) $this->moduleConfig->developmentEmail;
        }

        // brand_id from request is accepted only when Factor validates it.
        $brandId = $this->resolveBrandId();
        $rawBrand = trim((string) ($this->request->getGet('brand_id') ?: $this->request->getGet('brand_code') ?: ''));
        $rawBranch = trim((string) ($this->request->getGet('branch_id') ?: $this->request->getGet('branch_code') ?: ''));
        $factorBrand = ($rawBrand !== '' && !ctype_digit($rawBrand)) ? strtoupper($rawBrand) : '';
        $factorBranch = ($rawBranch !== '' && !ctype_digit($rawBranch)) ? $rawBranch : '';
        $launch = (new \App\Services\Factor\FactorModuleLaunchService())->fill($id, array('asset_management'), $factorBrand, $factorBranch);
        $factorBrand = (string) $launch['brand_id'];
        $factorBranch = (string) $launch['branch_id'];

        $this->mainUser = array('id' => $id, 'email' => $email);
        $gate = (new \App\Services\Erp\ModuleFactorIdentityAccessService(
            new \App\Models\AssetManagement\AssetManagementTenantFactorMapModel(),
            array('asset_management'),
            'AMSERP'
        ))->resolve($id, $email, $factorBrand, $factorBranch, $brandId, 0);

        if (!empty($gate['allowed'])) {
            $this->moduleUser = array(
                'id' => (int) ($gate['user_id'] ?? $id),
                'user_id' => (int) ($gate['user_id'] ?? $id),
                'email' => $email,
                'brand_id' => (string) ($gate['brand_id'] ?? ''),
                'branch_id' => (string) ($gate['branch_id'] ?? ''),
                'access_level' => (string) ($gate['access_level'] ?? 'viewer'),
                'role' => $this->assetEffectiveRole($gate, $id),
                'module_key' => 'asset_management',
                'status' => 'active',
            );
        } else {
            log_message('warning', 'AMSERP Factor identity denied: ' . (string) ($gate['denial_reason'] ?? ''));
            $this->moduleAccessMessage = (string) ($gate['deny_message'] ?? 'Factor asset management access was denied.');
            $this->moduleUser = null;
        }
        if ($this->moduleUser) {
            $session->set('user_id', $id);
            $session->set('asset_management_brand_id', (string) $this->moduleUser['brand_id']);
            $session->set('asset_management_branch_id', (string) $this->moduleUser['branch_id']);
        } else {
            $this->moduleUser = false;
        }
        return $this->moduleUser ?: null;
    }

    /**
     * @param array $gate
     * @param int $userId
     * @return string
     */
    protected function assetEffectiveRole(array $gate, $userId)
    {
        $brandId = (string) ($gate['brand_id'] ?? '');
        $branchId = (string) ($gate['branch_id'] ?? '');
        if ($brandId !== '' && $branchId !== '' && $this->factorBrandOwner((int) $userId, $brandId, $branchId, 'asset_management')) {
            return 'owner';
        }
        $level = strtolower((string) ($gate['access_level'] ?? 'viewer'));
        return $level === 'owner' ? 'admin' : $level;
    }

    protected function factorBrandOwner($userId, $brandId, $branchId, $moduleKey)
    {
        $class = 'App\\Services\\Factor\\FactorModuleAccessService';
        if (!class_exists($class, false)) {
            $file = APPPATH . 'Services/Factor/FactorModuleAccessService.php';
            if (is_file($file)) {
                require_once $file;
            }
        }
        if (!class_exists($class, false)) {
            return false;
        }
        try {
            return (new $class())->ultimateOwner((int) $userId, (string) $brandId, (string) $branchId, (string) $moduleKey);
        } catch (\Throwable $e) {
            log_message('error', 'Factor owner check skipped: ' . $e->getMessage());
            return false;
        }
    }

    protected function requireAccess()
    {
        // Asset request persistence uses the existing shared ERP request tables.
        // Never create or migrate Asset Management request tables from a page request.
        if ($this->loadModuleUser() === null) {
            return false;
        }
        // Release the session lock early on read-only AJAX so shell boot can run
        // page + notification fetches in parallel without file-session blocking.
        if ($this->request->isAJAX() && strtolower((string) $this->request->getMethod()) === 'get') {
            try {
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }
            } catch (\Throwable $e) {
                // Non-fatal: continue with the response even if close is unavailable.
            }
        }
        return true;
    }

    protected function requireRoles($roles)
    {
        if (!$this->requireAccess()) {
            return false;
        }
        return in_array(strtolower((string) ($this->moduleUser['role'] ?? 'viewer')), (array) $roles, true);
    }

    protected function isStaff()
    {
        // operator = Team Lead (staff workspace with team request rights)
        return in_array(strtolower((string) ($this->moduleUser['role'] ?? 'viewer')), array('viewer', 'staff', 'employee', 'operator', 'restricted'), true);
    }

    /** Explicit AMS administrative capability; unknown roles never inherit it. */
    protected function isAdministrator()
    {
        return in_array(
            strtolower((string) ($this->moduleUser['role'] ?? '')),
            array('owner', 'admin', 'manager'),
            true
        );
    }

    protected function payload()
    {
        $json = $this->request->getJSON(true);
        return is_array($json) ? $json : (array) $this->request->getPost();
    }

    protected function ok($data = array(), $message = 'OK', $status = 200)
    {
        return $this->response->setStatusCode($status)->setJSON(array('success' => true, 'message' => $message, 'data' => $data, 'meta' => $this->csrfMeta()));
    }

    protected function fail($message, $status = 422, $errors = array())
    {
        return $this->response->setStatusCode($status)->setJSON(array('success' => false, 'message' => $message, 'data' => null, 'errors' => $errors, 'meta' => $this->csrfMeta()));
    }

    protected function csrfMeta()
    {
        return array('csrf_name' => function_exists('csrf_token') ? csrf_token() : '', 'csrf_hash' => function_exists('csrf_hash') ? csrf_hash() : '');
    }

    protected function deniedJson()
    {
        return $this->fail('Access denied for Asset Management.', 403);
    }

    protected function safe(callable $callback)
    {
        try {
            return $callback();
        } catch (\InvalidArgumentException $e) {
            return $this->fail($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            return $this->fail($e->getMessage(), 409);
        } catch (\Throwable $e) {
            log_message('error', 'Asset Management error: {type} {message} in {file}:{line}', array(
                'type' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ));
            return $this->fail('The operation could not be completed.', 500);
        }
    }
}
