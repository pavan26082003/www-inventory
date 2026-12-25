<?php

namespace App\Controllers\Procurement;

use App\Controllers\Security_Controller;
use App\Models\Procurement\ProcurementUserModel;
use Config\Procurement as ProcurementModule;

/**
 * Procurement base controller.
 * Bridges main website login to ERP procurement module access.
 * PHP 7.4.33 compatible.
 */
class ProcurementBaseController extends Security_Controller
{
    protected $mainUser = array();
    protected $procurementUser = null;
    protected $procurementAccessMessage = '';

    /** @var ProcurementModule|null */
    protected $procurementConfig = null;

    public function __construct()
    {
        $this->procurementConfig = new ProcurementModule();
        parent::__construct(!$this->isProcurementDevelopmentMode());
        helper(array('url', 'form'));
    }

    protected function ensureMainUser()
    {
        if (!empty($this->mainUser)) {
            return $this->mainUser;
        }

        $this->mainUser = $this->getMainWebsiteUser();
        return $this->mainUser;
    }

    protected function isProcurementDevelopmentMode()
    {
        return !empty($this->procurementConfig->developmentMode);
    }

    protected function procurementDevelopmentExternalUserId()
    {
        return (int) ($this->procurementConfig->developmentExternalUserId ?? 177);
    }

    protected function procurementDevelopmentEmail()
    {
        return trim((string) ($this->procurementConfig->developmentEmail ?? ''));
    }

    protected function getMainWebsiteUser()
    {
        $session = session();
        $userId = $this->requestInt('user_id');
        $email = $this->requestString('appuser');
        $requestBrandId = $this->requestInt('brand_id');

        if ($userId <= 0 && isset($this->login_user) && !empty($this->login_user->id)) {
            $userId = (int) $this->login_user->id;
        }

        if ($email === '' && isset($this->login_user)) {
            foreach (array('email', 'work_email') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $email = trim((string) $this->login_user->{$property});
                    break;
                }
            }
        }

        // When URL switches user/brand, wipe leftover session identity from another brand.
        try {
            $sessionUserId = $session->has('user_id') ? (int) $session->get('user_id') : 0;
            $sessionBrandId = $session->has('procurement_brand_id')
                ? (int) $session->get('procurement_brand_id')
                : ($session->has('brand_id') ? (int) $session->get('brand_id') : 0);
            if ($userId > 0 && $sessionUserId > 0 && $userId !== $sessionUserId) {
                $session->remove('procurement_brand_id');
                $session->remove('brand_id');
            }
            if ($requestBrandId > 0 && $sessionBrandId > 0 && $requestBrandId !== $sessionBrandId) {
                $session->set('procurement_brand_id', $requestBrandId);
                $session->set('brand_id', $requestBrandId);
            }
        } catch (\Throwable $e) {
        }

        if ($userId > 0) {
            $session->set('user_id', $userId);
        }
        if ($email !== '') {
            $session->set('appuser', $email);
            $session->set('email', $email);
        }
        if ($userId <= 0 && $session->has('user_id')) {
            $userId = (int) $session->get('user_id');
        }
        if ($email === '') {
            if ($session->has('appuser')) {
                $email = trim((string) $session->get('appuser'));
            } elseif ($session->has('email')) {
                $email = trim((string) $session->get('email'));
            } elseif ($session->has('user_email')) {
                $email = trim((string) $session->get('user_email'));
            }
        }

        if ($userId <= 0 && $this->isProcurementDevelopmentMode()) {
            $userId = $this->procurementDevelopmentExternalUserId();
            if ($email === '') {
                $email = $this->procurementDevelopmentEmail();
            }
            $session->set('user_id', $userId);
            if ($email !== '') {
                $session->set('appuser', $email);
                $session->set('email', $email);
            }
        }

        return array('id' => $userId, 'email' => $email);
    }

    /**
     * Read a single integer from GET/POST (arrays from duplicate query keys become 0).
     */
    protected function requestInt($key)
    {
        $value = $this->request->getGet($key);
        if ($value === null || $value === '') {
            $value = $this->request->getPost($key);
        }
        if (is_array($value)) {
            $value = reset($value);
        }
        return (int) $value;
    }

    /**
     * Read a single string from GET/POST (never pass arrays into DB escape).
     */
    protected function requestString($key)
    {
        $value = $this->request->getGet($key);
        if ($value === null || $value === '') {
            $value = $this->request->getPost($key);
        }
        if (is_array($value)) {
            $value = reset($value);
        }
        return trim((string) $value);
    }

    protected function loadProcurementUser()
    {
        if (!empty($this->procurementUser)) {
            return $this->procurementUser;
        }

        $this->ensureMainUser();

        $mainUserId = isset($this->mainUser['id']) ? (int) $this->mainUser['id'] : 0;
        $email = isset($this->mainUser['email']) ? trim((string) $this->mainUser['email']) : '';

        if ($mainUserId <= 0) {
            $this->procurementUser = null;
            return null;
        }

        $preferredBrandId = $this->requestInt('brand_id');
        if ($preferredBrandId <= 0) {
            try {
                $preferredBrandId = (int) $this->request->getVar('brand_id');
            } catch (\Throwable $e) {
                $preferredBrandId = 0;
            }
        }
        if ($preferredBrandId <= 0) {
            try {
                $session = session();
                if ($session->has('procurement_brand_id')) {
                    $preferredBrandId = (int) $session->get('procurement_brand_id');
                } elseif ($session->has('brand_id')) {
                    $preferredBrandId = (int) $session->get('brand_id');
                }
            } catch (\Throwable $e) {
            }
        }

        try {
            $rawBrand = trim((string) ($this->request->getGet('brand_id') ?: $this->request->getGet('brand_code') ?: ''));
            $rawBranch = trim((string) ($this->request->getGet('branch_id') ?: $this->request->getGet('branch_code') ?: ''));
            $factorBrand = ($rawBrand !== '' && !ctype_digit($rawBrand)) ? strtoupper($rawBrand) : '';
            $factorBranch = ($rawBranch !== '' && !ctype_digit($rawBranch)) ? $rawBranch : '';
            $launch = (new \App\Services\Factor\FactorModuleLaunchService())->fill($mainUserId, array('procurement'), $factorBrand, $factorBranch);
            $factorBrand = (string) $launch['brand_id'];
            $factorBranch = (string) $launch['branch_id'];
            $gate = (new \App\Services\Erp\ModuleFactorIdentityAccessService(
                new \App\Models\Procurement\ProcurementTenantFactorMapModel(),
                array('procurement'),
                'Procurement'
            ))->resolve($mainUserId, $email, $factorBrand, $factorBranch, $preferredBrandId, 0);

            if (!empty($gate['allowed'])) {
                $this->procurementUser = array(
                    'id' => (int) ($gate['user_id'] ?? $mainUserId),
                    'user_id' => (int) ($gate['user_id'] ?? $mainUserId),
                    'email' => $email,
                    'brand_id' => (string) ($gate['brand_id'] ?? ''),
                    'branch_id' => (string) ($gate['branch_id'] ?? ''),
                    'access_level' => (string) ($gate['access_level'] ?? 'viewer'),
                    'role' => $this->procurementEffectiveRole($gate, $mainUserId),
                    'module_key' => 'procurement',
                    'status' => 'active',
                );
            } else {
                // Never fall back to a numeric local company scope after a
                // Factor or ERP denial.  It can cross a brand boundary.
                log_message('warning', 'Procurement Factor identity denied: ' . (string) ($gate['denial_reason'] ?? ''));
                $this->procurementAccessMessage = (string) ($gate['deny_message'] ?? 'Factor procurement access was denied.');
                $this->procurementUser = null;
            }
        } catch (\Throwable $e) {
            log_message('error', 'ProcurementBaseController::loadProcurementUser failed: ' . $e->getMessage());
            $this->procurementUser = null;
        }

        if (!empty($this->procurementUser) && trim((string) ($this->procurementUser['brand_id'] ?? '')) !== '') {
            try {
                session()->set('procurement_brand_id', (string) $this->procurementUser['brand_id']);
            } catch (\Throwable $e) {
            }
        }

        return $this->procurementUser;
    }

    /**
     * Current Factor brand owner keeps the protected owner role.
     * A grant level named owner does not, unless Factor also says current owner.
     *
     * @param array $gate
     * @param int $userId
     * @return string
     */
    protected function procurementEffectiveRole(array $gate, $userId)
    {
        $brandId = (string) ($gate['brand_id'] ?? '');
        $branchId = (string) ($gate['branch_id'] ?? '');
        if ($brandId !== '' && $branchId !== '' && $this->factorBrandOwner((int) $userId, $brandId, $branchId, 'procurement')) {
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

    /**
     * Ensure brand_id (and auth params) appear in the browser URL on full page loads.
     */
    protected function maybeRedirectWithBrandContext($activePage = 'dashboard')
    {
        if ($this->request->isAJAX()) {
            return null;
        }

        $this->ensureMainUser();
        if (empty($this->procurementUser)) {
            return null;
        }

        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        if ($brandId <= 0) {
            return null;
        }

        $query = $this->request->getGet();
        if (!is_array($query)) {
            $query = array();
        }
        // Drop double-encoded whole-query keys (e.g. "user_id=9104&appuser=...&brand_id=4").
        foreach (array_keys($query) as $key) {
            $keyStr = (string) $key;
            if ($keyStr === '' || strpos($keyStr, '=') !== false || strpos($keyStr, '&') !== false) {
                unset($query[$key]);
            }
        }

        $mainUserId = isset($this->mainUser['id']) ? (int) $this->mainUser['id'] : 0;
        $email = isset($this->mainUser['email']) ? trim((string) $this->mainUser['email']) : '';

        $expected = array();
        if ($mainUserId > 0) {
            $expected['user_id'] = $mainUserId;
        }
        if ($email !== '') {
            $expected['appuser'] = $email;
        }
        $expected['brand_id'] = $brandId;

        $needsRedirect = false;
        foreach ($expected as $key => $value) {
            $current = isset($query[$key]) ? trim((string) $query[$key]) : '';
            if ($current === '' || (string) $current !== (string) $value) {
                $needsRedirect = true;
                break;
            }
        }

        if (!$needsRedirect) {
            return null;
        }

        $targetQuery = array_merge($query, $expected);
        $activePage = trim((string) $activePage);
        if ($activePage === '' || $activePage === 'dashboard') {
            $targetPath = site_url('procurement/admin');
        } else {
            $targetPath = site_url('procurement/admin/page/' . rawurlencode($activePage));
        }

        return redirect()->to($targetPath . '?' . http_build_query($targetQuery));
    }

    protected function requireProcurementAccess()
    {
        return !empty($this->loadProcurementUser());
    }

    protected function procurementView($viewPath, $data = array())
    {
        $this->ensureMainUser();
        $defaultData = array(
            'main_user' => $this->mainUser,
            'procurement_user' => $this->procurementUser
        );
        return view($viewPath, array_merge($defaultData, $data));
    }

    protected function procurementAccessDeniedView()
    {
        $this->ensureMainUser();
        return view('procurement/pages/access-denied-mini', array(
            'main_user' => $this->mainUser,
            'message' => (string) ($this->procurementAccessMessage ?? ''),
        ));
    }

    protected function procurementAccessDeniedJson()
    {
        return $this->response->setStatusCode(403)->setJSON(array(
            'success' => false,
            'message' => 'Access denied. You are not allowed to use Procurement.'
        ));
    }

    protected function jsonResult($result)
    {
        if (!is_array($result)) {
            $result = array('success' => false, 'message' => 'Invalid server response.');
        }
        return $this->response->setJSON($result);
    }

    protected function postArray($key)
    {
        $value = $this->request->getPost($key);
        return is_array($value) ? $value : array();
    }
}
