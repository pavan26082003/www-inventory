<?php

namespace Api\V1\ControlCenter;

use App\Controllers\Security_Controller;
use App\Libraries\ControlCenter\RequestTrace;
use App\Models\ControlCenter\ControlCenterDuplicateException;
use App\Models\ControlCenter\ControlCenterModel;

/**
 * Control Center JSON API (ERP-style /api/v1/control-center/*).
 * Lives under physical folder: API/V1/ControlCenter/
 * PHP 7.4 compatible.
 */
class ControlCenterApiController extends Security_Controller
{
    /** @var ControlCenterModel */
    protected $ccModel;

    public function __construct()
    {
        parent::__construct();
        helper(array('form', 'url', 'control_center'));
        RequestTrace::begin('control_center_api');
        try {
            $this->ccModel = new ControlCenterModel();
            $this->primeSubscriptionPlans();
        } catch (\Throwable $e) {
            log_message('error', 'ControlCenter API bootstrap failed: ' . $e->getMessage());
            // Keep controller constructible so endpoints can return JSON errors instead of HTTP 500.
            $this->ccModel = null;
        }
    }

    /**
     * @return mixed JSON response|null
     */
    protected function requireCcModel()
    {
        if ($this->ccModel instanceof ControlCenterModel) {
            return null;
        }
        return $this->response->setStatusCode(500)->setJSON(array(
            'success' => false,
            'message' => 'Control Center database is unavailable. Check app/Config/Database.php.',
        ));
    }

    /**
     * Production pattern: attach fresh CSRF hash for FormData / serialize posts.
     *
     * @param array $payload
     * @return array
     */
    protected function withCsrfHash(array $payload)
    {
        if (function_exists('csrf_hash') && !isset($payload['csrfHash'])) {
            $payload['csrfHash'] = csrf_hash();
        }
        return $payload;
    }

    /**
     * JSON response helper (always includes csrfHash when available).
     *
     * @param array $payload
     * @param int $status
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function respondJson(array $payload, $status = 200)
    {
        return $this->response->setStatusCode((int) $status)->setJSON($this->withCsrfHash($payload));
    }

    /**
     * Attach request diagnostics to a JSON payload (non-breaking).
     *
     * @param array $payload
     * @param string $route
     * @param int $status
     * @return array
     */
    protected function withTraceMeta(array $payload, $route = '', $status = 200)
    {
        $meta = RequestTrace::meta();
        if ($route !== '') {
            RequestTrace::log($route, $status);
        }
        $meta['route'] = (string) $route;
        $meta['php'] = PHP_VERSION;
        $meta['time'] = date('c');
        if (defined('CC_DEBUG') && CC_DEBUG) {
            $meta['debug'] = true;
            @error_log('[CC-DEBUG] api ' . $route . ' status=' . (int) $status . ' id=' . $meta['request_id']);
            $this->response->setHeader('X-CC-Debug', '1');
        }
        $this->response->setHeader('X-CC-Request-Id', $meta['request_id']);
        $payload['meta'] = $meta;
        return $this->withCsrfHash($payload);
    }

    /**
     * Load saved plans once for this API request. Screens receive this list and do not query it again.
     *
     * @return array
     */
    protected function primeSubscriptionPlans()
    {
        $saved = $this->ccModel->listSubscriptionPlanSettings();
        $plans = control_center_merge_subscription_plans(is_array($saved) ? $saved : array());
        control_center_use_subscription_plans($plans);
        return $plans;
    }

    /**
     * Modules the signed-in user can open. Always the session user.
     * Any signed-in account may call this. Control Center mutations stay limited to super-admin 177 / owners.
     */
    public function my_module_access()
    {
        if (empty($this->login_user->id)) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Sign in is required.',
            ));
        }

        $denied = $this->requireCcModel();
        if ($denied) {
            return $denied;
        }

        try {
            $access = $this->ccModel->listVisibleModuleAccess($this->login_user);
        } catch (\Throwable $e) {
            log_message('error', 'my_module_access: ' . $e->getMessage());
            $access = array('modules' => array(), 'control_center' => true, 'full_access' => false);
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Module access loaded.',
            'data' => array(
                'user_id' => (int) $this->login_user->id,
                'control_center' => !empty($access['control_center']),
                'full_access' => !empty($access['full_access']),
                'modules' => isset($access['modules']) && is_array($access['modules']) ? $access['modules'] : array(),
            ),
        ));
    }

    /**
     * Applications catalogue (tiles) + module-key aliases for the session user.
     * Brand/branch visibility stays on my-brands / my-brand-branches / my-module-access.
     */
    public function my_applications()
    {
        if (empty($this->login_user->id)) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Sign in is required.',
            ));
        }

        $denied = $this->requireCcModel();
        if ($denied) {
            return $denied;
        }

        $userId = (int) $this->login_user->id;
        $appusername = trim((string) ($this->login_user->email ?? ''));
        try {
            if (class_exists('\\App\\Models\\Dashboards_model')) {
                $dash = new \App\Models\Dashboards_model();
                if (method_exists($dash, 'get_appusername')) {
                    $resolved = trim((string) $dash->get_appusername($userId));
                    if ($resolved !== '') {
                        $appusername = $resolved;
                    }
                }
            }
        } catch (\Throwable $e) {
            // keep email fallback — never break Applications catalogue for this
        }

        $applications = array();
        try {
            if (function_exists('control_center_load_applist_applications')) {
                $applications = control_center_load_applist_applications($userId, $appusername);
            }
        } catch (\Throwable $e) {
            log_message('error', 'my_applications catalogue: ' . $e->getMessage());
            $applications = array();
        }
        if (!is_array($applications)) {
            $applications = array();
        }

        $moduleKeyMap = function_exists('control_center_applist_module_key_map')
            ? control_center_applist_module_key_map()
            : array();

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Applications loaded.',
            'data' => array(
                'user_id' => $userId,
                'appusername' => $appusername,
                'applications' => $applications,
                'module_key_map' => is_array($moduleKeyMap) ? $moduleKeyMap : array(),
            ),
        ));
    }

    /**
     * Applications Brand filter — brands from factor_db2.user_module_access for the session user.
     */
    public function my_brands()
    {
        if (empty($this->login_user->id)) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Sign in is required.',
            ));
        }

        $denied = $this->requireCcModel();
        if ($denied) {
            return $denied;
        }

        try {
            $brands = $this->ccModel->listAccessibleBrandsForUser($this->login_user);
        } catch (\Throwable $e) {
            log_message('error', 'my_brands: ' . $e->getMessage());
            $brands = array();
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Brands loaded.',
            'data' => array(
                'user_id' => (int) $this->login_user->id,
                'brands' => is_array($brands) ? $brands : array(),
            ),
        ));
    }

    /**
     * Applications Branch filter — branches from factor_db2.user_module_access for the selected brand.
     */
    public function my_brand_branches()
    {
        if (empty($this->login_user->id)) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Sign in is required.',
            ));
        }

        $denied = $this->requireCcModel();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($this->request->getGet('brand_id'))
            : strtoupper(trim((string) $this->request->getGet('brand_id')));

        if ($brandId === '') {
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Branches loaded.',
                'data' => array(
                    'brand_id' => '',
                    'branches' => array(),
                ),
            ));
        }

        if (!$this->ccModel->userCanAccessBrand($this->login_user, $brandId)) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'Forbidden. You do not have access to this brand.',
            ));
        }

        try {
            $branches = $this->ccModel->listAccessibleBranchesForBrand($this->login_user, $brandId);
        } catch (\Throwable $e) {
            log_message('error', 'my_brand_branches: ' . $e->getMessage());
            $branches = array();
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Branches loaded.',
            'data' => array(
                'user_id' => (int) $this->login_user->id,
                'brand_id' => $brandId,
                'branches' => is_array($branches) ? $branches : array(),
            ),
        ));
    }

    public function health()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        return $this->response->setJSON($this->withTraceMeta(array(
            'success' => true,
            'message' => 'Control Center API is reachable.',
            'data' => array(
                'api' => 'control_center',
                'time' => date('c'),
            ),
        ), 'health'));
    }

    /**
     * Admin-only: run schema extensions + one-time numeric brand_id backfill.
     * Not invoked on normal page GETs.
     */
    public function migrate_schema()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        try {
            $this->ccModel->ensureSchemaExtensions();
            $this->ccModel->ensureSoftwareModules();
            $uma = $this->ccModel->ensureUserModuleAccess();
            $codesBackfilled = $this->ccModel->backfillMissingBrandCodes();
            $backfilled = $this->ccModel->backfillNumericBranchBrandIds();
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Schema migration completed.',
                'data' => array(
                    'user_module_access' => $uma,
                    'brand_codes_backfilled' => (int) $codesBackfilled,
                    'branch_brand_ids_backfilled' => (int) $backfilled,
                ),
            ));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function summary()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        if (control_center_is_admin($this->login_user)) {
            $data = $this->ccModel->getSummaryCounts();
        } else {
            $accessible = $this->ccModel->listWorkspaceBrandsForUser($this->login_user);
            $active = 0;
            foreach ($accessible as $b) {
                if (strtolower((string) ($b['status'] ?? '')) === 'active') {
                    $active++;
                }
            }
            $data = array(
                'brands' => count($accessible),
                'branches' => 0,
                'active_brands' => $active,
            );
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Summary loaded.',
            'data' => $data,
        ));
    }

    public function brands()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $search = trim((string) $this->request->getGet('q'));
        if (control_center_is_admin($this->login_user)) {
            $brands = $this->ccModel->listBrands($search, 0);
        } else {
            $want = array();
            foreach ($this->ccModel->listWorkspaceBrandsForUser($this->login_user) as $row) {
                foreach (array($row['brand_id'] ?? '', $row['brand_code'] ?? '') as $key) {
                    $key = strtoupper(trim((string) $key));
                    if ($key !== '') {
                        $want[$key] = true;
                    }
                }
            }
            $brands = array();
            if ($want) {
                foreach ($this->ccModel->listBrands($search, 0) as $brand) {
                    $id = strtoupper(trim((string) ($brand['id'] ?? '')));
                    $code = strtoupper(trim((string) ($brand['brand_id'] ?? ($brand['brand_code'] ?? ''))));
                    if (($id !== '' && isset($want[$id])) || ($code !== '' && isset($want[$code]))) {
                        $brands[] = $brand;
                    }
                }
            }
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Brands loaded.',
            'data' => array(
                'brands' => $brands,
            ),
        ));
    }

    public function brand($id = 0)
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $id = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($id) : strtoupper(trim((string)$id));
        $brand = $id !== '' ? $this->ccModel->getBrand($id) : array();
        if ($id !== '' && empty($brand['id'])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Brand not found.',
            ));
        }
        if ($id !== '' && !control_center_user_owns_brand($brand, $this->login_user)) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'Forbidden. You can only view your own brands.',
            ));
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Brand loaded.',
            'data' => array('brand' => $brand),
        ));
    }

    public function branches()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getGet('brand_id')) : strtoupper(trim((string)$this->request->getGet('brand_id')));
        $filters = array(
            'owner_user_id' => control_center_owner_scope_user_id($this->login_user),
        );
        if ($brandId !== '') {
            $owned = $this->requireOwnedBrandApi($brandId);
            if ($owned !== true) {
                return $owned;
            }
            $filters['brand_id'] = $brandId;
        }
        $q = trim((string) $this->request->getGet('q'));
        if ($q !== '') {
            $filters['q'] = $q;
        }

        $rows = $this->ccModel->listAllBranches($filters);

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Branches loaded.',
            'data' => array('branches' => $rows),
        ));
    }

    public function branch($id = 0)
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        helper('control_center');
        $id = control_center_normalize_branch_id($id);
        $branch = $id !== '' ? $this->ccModel->getBranch($id) : array();
        if ($id !== '' && empty($branch['id'])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Branch not found.',
            ));
        }
        if ($id !== '') {
            $owned = $this->requireOwnedBrandApi($branch['brand_id'] ?? '');
            if ($owned !== true) {
                return $owned;
            }
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Branch loaded.',
            'data' => array('branch' => $branch),
        ));
    }

    public function preview_branch_code()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getGet('brand_id') ?: $this->request->getPost('brand_id')) : strtoupper(trim((string)($this->request->getGet('brand_id') ?: $this->request->getPost('brand_id'))));
        $owned = $this->requireOwnedBrandApi($brandId);
        if ($owned !== true) {
            return $owned;
        }
        try {
            $code = $this->ccModel->issueBranchCodePreview($brandId);
            return $this->response->setJSON(array(
                'success' => true,
                'brand_id' => $brandId,
                'branch_code' => $code,
                'message' => 'Branch ID ready. It will be assigned only when you save.',
            ));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function check_duplicate()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        helper('control_center');
        $kind = strtolower(trim((string) $this->request->getPost('kind')));
        try {
            if ($kind === 'branch') {
                $brandId = control_center_normalize_brand_id($this->request->getPost('brand_id'));
                $owned = $this->requireOwnedBrandApi($brandId);
                if ($owned !== true) {
                    return $owned;
                }
                $exclude = function_exists('control_center_normalize_branch_pk')
                    ? control_center_normalize_branch_pk($this->request->getPost('id'))
                    : strtoupper(trim((string) $this->request->getPost('id')));
                if ($exclude === 'ALL' || $exclude === '0') {
                    $exclude = '';
                }
                $report = $this->ccModel->branchDuplicateReport(
                    $brandId,
                    (string) $this->request->getPost('branch_name'),
                    (string) $this->request->getPost('branch_code'),
                    $exclude,
                    (string) $this->request->getPost('city')
                );
            } else {
                $exclude = control_center_normalize_brand_id($this->request->getPost('id'));
                $report = $this->ccModel->brandDuplicateReport(
                    (string) $this->request->getPost('name'),
                    (string) $this->request->getPost('legal_name'),
                    $exclude,
                    (string) $this->request->getPost('city')
                );
            }
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }

        if (!$report) {
            return $this->response->setJSON(array(
                'success' => true,
                'duplicate' => false,
            ));
        }

        $payload = $this->duplicatePayload($report);
        $payload['success'] = true;
        return $this->response->setJSON($payload);
    }

    public function save_branch()
    {
        try {
            return $this->saveBranchRequest();
        } catch (ControlCenterDuplicateException $e) {
            return $this->response->setJSON($this->duplicatePayload($e->report, false));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(200)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function saveBranchRequest()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $this->validate_submitted_data(array(
            'id' => 'permit_empty|max_length[60]',
            'brand_id' => 'required|max_length[60]',
            'branch_name' => 'required|min_length[2]|max_length[160]',
            'branch_code' => 'required|min_length[2]|max_length[40]',
            'status' => 'permit_empty|in_list[active,inactive,archived]',
            'email' => 'permit_empty|valid_email|max_length[160]',
            'phone' => 'max_length[50]',
            'address_line1' => 'max_length[255]',
            'city' => 'max_length[120]',
            'state' => 'max_length[120]',
            'country' => 'max_length[120]',
            'postal_code' => 'max_length[30]',
        ));

        helper('control_center');

        // Create posts empty id — must NOT normalize empty → "all" (that caused "Branch was not found").
        $id = function_exists('control_center_normalize_branch_pk')
            ? control_center_normalize_branch_pk($this->request->getPost('id'))
            : strtoupper(trim((string) $this->request->getPost('id')));
        if ($id === 'ALL' || $id === '0') {
            $id = '';
        }
        $brandId = control_center_normalize_brand_id($this->request->getPost('brand_id'));
        if ($id !== '') {
            $existingBranch = $this->ccModel->getBranch($id);
            if (empty($existingBranch['id'])) {
                return $this->respondJson(array('success' => false, 'message' => 'Branch was not found.'));
            }
            $brandId = control_center_normalize_brand_id($existingBranch['brand_id'] ?? $brandId);
        }
        try {
            // Always persist brands.brand_id (BR…), never numeric brands.id.
            $brandId = $this->ccModel->requirePublicBrandCode($brandId);
        } catch (\Throwable $e) {
            return $this->response->setJSON(array('success' => false, 'message' => $e->getMessage()));
        }
        $owned = $this->requireOwnedBrandApi($brandId);
        if ($owned !== true) {
            return $owned;
        }
        $postal = trim((string) ($this->request->getPost('postal_code') ?: $this->request->getPost('pincode')));
        $payload = array(
            'brand_id' => $brandId,
            'branch_name' => (string) $this->request->getPost('branch_name'),
            'branch_code' => (string) $this->request->getPost('branch_code'),
            'email' => $this->request->getPost('email'),
            'phone' => $this->request->getPost('phone'),
            'address_line1' => $this->request->getPost('address_line1'),
            'address_line2' => $this->request->getPost('address_line2'),
            'city' => $this->request->getPost('city'),
            'state' => $this->request->getPost('state'),
            'country' => $this->request->getPost('country') ?: 'India',
            'postal_code' => $postal,
            'timezone' => $this->request->getPost('timezone') ?: 'Asia/Kolkata',
            'is_head_office' => $this->request->getPost('is_head_office') ? 1 : 0,
            'manager_name' => $this->request->getPost('manager_name'),
            'manager_phone' => $this->request->getPost('manager_phone'),
            'manager_email' => $this->request->getPost('manager_email'),
            'latitude' => $this->request->getPost('latitude'),
            'longitude' => $this->request->getPost('longitude'),
            'notes' => $this->request->getPost('notes'),
            'status' => $this->request->getPost('status') ?: 'active',
            'created_by_user_id' => (int) $this->login_user->id,
            'updated_by_user_id' => (int) $this->login_user->id,
        );

        try {
            if ($id !== '') {
                $this->ccModel->updateBranch($id, $payload);
                $msg = 'Branch updated successfully.';
            } else {
                $id = $this->ccModel->createBranch($payload);
                $msg = 'Branch created successfully.';
            }
            $saved = $id !== '' ? $this->ccModel->getBranch($id) : array();
            $savedBrandId = (string) ($saved['brand_id'] ?? $brandId);
            $branchCode = (string) ($saved['branch_code'] ?? $saved['id'] ?? '');
            $mandatoryAfterBrand = (string) $this->request->getPost('mandatory_after_brand') === '1';
            $redirect = get_uri('control-center/branches?brand_id=' . rawurlencode($savedBrandId));
            if ($mandatoryAfterBrand) {
                $redirect = get_uri(
                    'control-center/brand/' . rawurlencode($savedBrandId)
                    . '?tab=branches&selected_branch=' . rawurlencode((string) $id)
                );
            } elseif ($branchCode !== '') {
                $redirect .= '&selected_branch=' . rawurlencode((string) $id);
            }
            return $this->response->setJSON(array(
                'success' => true,
                'message' => $msg,
                'id' => $id,
                'branch_code' => $branchCode,
                'brand_id' => $savedBrandId,
                'selected' => true,
                'redirect' => $redirect,
            ));
        } catch (ControlCenterDuplicateException $e) {
            return $this->response->setJSON($this->duplicatePayload($e->report, false));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function save_brand()
    {
        try {
            return $this->saveBrandRequest();
        } catch (ControlCenterDuplicateException $e) {
            return $this->response->setJSON($this->duplicatePayload($e->report, false));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(200)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function saveBrandRequest()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $this->validate_submitted_data(array(
            'id' => 'permit_empty|is_natural_no_zero',
            'name' => 'required|min_length[2]|max_length[100]',
            'brand_code' => 'max_length[60]',
            'legal_name' => 'required|min_length[2]|max_length[200]',
            'user_id' => 'required|is_natural_no_zero',
            'img_path' => 'max_length[500]',
            'website_url' => 'max_length[255]',
            'industry' => 'max_length[120]',
            'social_media' => 'max_length[255]',
            'server_url' => 'max_length[255]',
            'app_download_links' => 'max_length[255]',
            'server_name' => 'max_length[100]',
            'server_type' => 'max_length[100]',
            'server_creation_date' => 'valid_date[Y-m-d]',
            'server_member_count' => 'integer',
            'server_verification_status' => 'max_length[100]',
            'server_invite_link' => 'max_length[255]',
            'key_products' => 'max_length[255]',
            'headquarters_location' => 'max_length[255]',
            'parent_company' => 'max_length[255]',
            'contact_email' => 'valid_email|max_length[150]',
            'phone' => 'max_length[50]',
            'partnerships' => 'max_length[255]',
            'brand_category' => 'max_length[191]',
            'year_established' => 'integer',
            'gstin' => 'max_length[30]',
            'tax_id' => 'max_length[40]',
            'pan' => 'max_length[20]',
            'aadhaar' => 'max_length[20]',
            'contact_person' => 'max_length[160]',
            'address_line1' => 'max_length[255]',
            'address_line2' => 'max_length[255]',
            'city' => 'max_length[120]',
            'state' => 'max_length[120]',
            'country' => 'max_length[120]',
            'pincode' => 'max_length[30]',
            'timezone' => 'max_length[80]',
            'current_owner_user_id' => 'is_natural_no_zero',
            'legacy_factor_brand_id' => 'permit_empty|is_natural',
            'status' => 'in_list[active,inactive,suspended,archived]',
        ));

        helper('control_center');

        $id = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getPost('id')) : strtoupper(trim((string)$this->request->getPost('id')));
        if ($id !== '') {
            $owned = $this->requireOwnedBrandApi($id);
            if ($owned !== true) {
                return $owned;
            }
        }

        $brandName = trim((string) $this->request->getPost('name'));
        if ($brandName === '') {
            $brandName = trim((string) $this->request->getPost('brand_name'));
        }
        $ownerId = (int) $this->request->getPost('user_id');
        $ownerRows = $this->ccModel->listUsersByIds(array($ownerId));
        if ($ownerId <= 0 || empty($ownerRows[0]['id'])) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => 'Select an owner. Search by name, email, or user id.',
            ));
        }
        $postedUserId = (string) $ownerId;
        $payload = array(
            'name' => $brandName,
            'brand_code' => $this->request->getPost('brand_code'),
            'legal_name' => $this->request->getPost('legal_name'),
            'user_id' => $postedUserId,
            'img_path' => $this->request->getPost('img_path'),
            'website_url' => $this->request->getPost('website_url'),
            'industry' => $this->request->getPost('industry'),
            'social_media' => $this->request->getPost('social_media'),
            'server_url' => $this->request->getPost('server_url'),
            'app_download_links' => $this->request->getPost('app_download_links'),
            'server_name' => $this->request->getPost('server_name'),
            'server_type' => $this->request->getPost('server_type'),
            'server_creation_date' => $this->request->getPost('server_creation_date'),
            'server_member_count' => $this->request->getPost('server_member_count'),
            'server_verification_status' => $this->request->getPost('server_verification_status'),
            'server_invite_link' => $this->request->getPost('server_invite_link'),
            'brand_description' => $this->request->getPost('brand_description'),
            'key_products' => $this->request->getPost('key_products'),
            'headquarters_location' => $this->request->getPost('headquarters_location'),
            'parent_company' => $this->request->getPost('parent_company'),
            'contact_email' => $this->request->getPost('contact_email'),
            'phone' => $this->request->getPost('phone'),
            'partnerships' => $this->request->getPost('partnerships'),
            'brand_category' => $this->request->getPost('brand_category'),
            'year_established' => $this->request->getPost('year_established'),
            'gstin' => $this->request->getPost('gstin'),
            'tax_id' => $this->request->getPost('tax_id'),
            'pan' => $this->request->getPost('pan'),
            'aadhaar' => $this->request->getPost('aadhaar'),
            'contact_person' => $this->request->getPost('contact_person'),
            'notes' => $this->request->getPost('notes'),
            'address_line1' => $this->request->getPost('address_line1'),
            'address_line2' => $this->request->getPost('address_line2'),
            'city' => $this->request->getPost('city'),
            'state' => $this->request->getPost('state'),
            'country' => $this->request->getPost('country') ?: 'India',
            'pincode' => $this->request->getPost('pincode'),
            'timezone' => $this->request->getPost('timezone') ?: 'Asia/Kolkata',
            'current_owner_user_id' => $ownerId,
            'legacy_factor_brand_id' => $this->request->getPost('legacy_factor_brand_id'),
            'status' => $this->request->getPost('status') ?: 'active',
            'updated_by_user_id' => (int) $this->login_user->id,
        );
        if ($id <= 0) {
            $payload['created_by_user_id'] = (int) $this->login_user->id;
        }

        $logoFile = $this->request->getFile('logo');
        if ($logoFile && $logoFile->isValid() && !$logoFile->hasMoved()) {
            if (function_exists('control_center_ensure_upload_dir')) {
                $logoDir = control_center_ensure_upload_dir('brands/logos');
                if ($logoDir === '') {
                    $detail = function_exists('control_center_upload_last_error')
                        ? control_center_upload_last_error()
                        : '';
                    return $this->respondJson(array(
                        'success' => false,
                        'message' => $detail !== ''
                            ? $detail
                            : 'Logo folder is not writable. Create files/ControlCenter/brands/logos under the web root (same place as files/Users for Production), chown to the PHP user, chmod 775.',
                    ));
                }
            }
            $oldLogo = '';
            if ($id !== '') {
                $existingBrand = $this->ccModel->getBrand($id);
                $oldLogo = (string) ($existingBrand['brandlogo'] ?? '');
            }
            $stored = control_center_store_brand_logo(array(
                'name' => $logoFile->getClientName(),
                'type' => $logoFile->getClientMimeType(),
                'tmp_name' => $logoFile->getTempName(),
                'error' => $logoFile->getError(),
                'size' => $logoFile->getSize(),
            ));
            if ($stored === '') {
                $detail = function_exists('control_center_upload_last_error')
                    ? control_center_upload_last_error()
                    : '';
                return $this->respondJson(array(
                    'success' => false,
                    'message' => $detail !== ''
                        ? ('Logo upload failed: ' . $detail)
                        : 'Logo upload failed. Use JPG/PNG/WEBP/GIF (max 12MB) and ensure files/ControlCenter/brands/logos is writable by PHP.',
                ));
            }
            $payload['brandlogo'] = control_center_normalize_logo_path($stored);
            if ($oldLogo !== '' && $oldLogo !== $payload['brandlogo'] && function_exists('control_center_delete_upload')) {
                control_center_delete_upload($oldLogo);
            }
        }

        $docMap = array(
            'gst_doc' => 'gst_doc_path',
        );
        foreach ($docMap as $inputName => $column) {
            $docFile = $this->request->getFile($inputName);
            if (!$docFile || !$docFile->isValid() || $docFile->hasMoved()) {
                continue;
            }
            $type = str_replace('_doc', '', $inputName);
            $stored = control_center_store_brand_document(array(
                'name' => $docFile->getClientName(),
                'type' => $docFile->getClientMimeType(),
                'tmp_name' => $docFile->getTempName(),
                'error' => $docFile->getError(),
                'size' => $docFile->getSize(),
            ), $type);
            if ($stored === '') {
                return $this->response->setJSON(array(
                    'success' => false,
                    'message' => strtoupper($type) . ' proof upload failed. Use PDF or image (max 15MB).',
                ));
            }
            $payload[$column] = $stored;
        }

        try {
            $wasCreate = ($id === '');
            if ($id !== '') {
                $this->ccModel->updateBrand($id, $payload);
                $msg = 'Brand updated successfully.';
            } else {
                $id = $this->ccModel->createBrand($payload);
                $msg = 'Brand created successfully. Create a branch to continue.';
            }
            $saved = $id !== '' ? $this->ccModel->getBrand($id) : array();
            $brandCode = (string) ($saved['brand_id'] ?? $saved['brand_code'] ?? $payload['brand_code'] ?? '');
            $redirectId = $brandCode !== '' ? $brandCode : (string) $id;
            /* require_first_branch only on create — brand show must not force after edit. */
            $redirect = get_uri('control-center/brand/' . rawurlencode($redirectId));
            if ($wasCreate) {
                $redirect .= '?tab=branches&require_first_branch=1';
            }
            return $this->response->setJSON(array(
                'success' => true,
                'message' => $msg,
                'id' => $id,
                'brand_code' => $brandCode,
                'requires_branch' => $wasCreate,
                'branch_form_url' => get_uri('control-center/modal-form-branch'),
                'redirect' => $redirect,
            ));
        } catch (ControlCenterDuplicateException $e) {
            return $this->response->setJSON($this->duplicatePayload($e->report, false));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    /**
     * @param array $report
     * @param bool $success
     * @return array
     */
    private function duplicatePayload(array $report, $success = false)
    {
        helper('control_center');
        $existing = isset($report['existing']) && is_array($report['existing']) ? $report['existing'] : array();
        $admin = function_exists('control_center_is_admin') && control_center_is_admin($this->login_user);
        $visible = array();
        foreach ($existing as $row) {
            if (!is_array($row)) {
                continue;
            }
            $kind = (string) ($row['kind'] ?? 'brand');
            $reveal = !empty($row['reveal']);
            if ($kind === 'brand') {
                $reveal = $admin || (function_exists('control_center_user_owns_brand') && control_center_user_owns_brand($row, $this->login_user));
            }
            if (!$reveal) {
                continue;
            }
            $visible[] = array(
                'id' => (string) ($row['id'] ?? ''),
                'brand_id' => (string) ($row['brand_id'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'code' => (string) ($row['code'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
            );
        }

        $message = (string) ($report['message'] ?? 'This record already exists.');
        if (!$visible && !empty($report['safe_message'])) {
            $message = (string) $report['safe_message'];
        }
        $suggestions = isset($report['suggestions']) && is_array($report['suggestions']) ? array_values($report['suggestions']) : array();

        return array(
            'success' => (bool) $success,
            'duplicate' => true,
            'message' => $message,
            'field' => (string) ($report['field'] ?? ''),
            'suggestions' => $suggestions,
            'existing' => $visible,
        );
    }

    public function set_brand_application()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getPost('brand_id')) : strtoupper(trim((string)$this->request->getPost('brand_id')));
        $moduleKey = trim((string) $this->request->getPost('module_key'));
        $enabled = (int) $this->request->getPost('enabled') === 1;

        try {
            $this->ccModel->setBrandApplicationAccess($brandId, $moduleKey, $enabled);
            $this->ccModel->writeAuditLog(array(
                'brand_id' => $brandId,
                'module_key' => strtolower($moduleKey),
                'user_id' => (int) $this->login_user->id,
                'action_key' => $enabled ? 'control_center.brand_app.enabled' : 'control_center.brand_app.disabled',
                'record_table' => \Config\ControlCenterOrg::table('subscriptions'),
            ));
            return $this->response->setJSON(array(
                'success' => true,
                'message' => $enabled ? 'Application enabled for brand.' : 'Application disabled for brand.',
            ));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function set_branch_application()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getPost('brand_id')) : strtoupper(trim((string)$this->request->getPost('brand_id')));
        $branchId = function_exists('control_center_normalize_branch_id') ? control_center_normalize_branch_id($this->request->getPost('branch_id')) : strtoupper(trim((string)$this->request->getPost('branch_id')));
        $moduleKey = trim((string) $this->request->getPost('module_key'));
        $enabled = (int) $this->request->getPost('enabled') === 1;

        try {
            $this->ccModel->setBranchApplicationAccess($brandId, $branchId, $moduleKey, $enabled);
            $this->ccModel->writeAuditLog(array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'module_key' => strtolower($moduleKey),
                'user_id' => (int) $this->login_user->id,
                'action_key' => $enabled ? 'control_center.branch_app.enabled' : 'control_center.branch_app.disabled',
                'record_table' => \Config\ControlCenterOrg::table('subscriptions'),
            ));
            return $this->response->setJSON(array(
                'success' => true,
                'message' => $enabled ? 'Branch application enabled.' : 'Branch application disabled.',
            ));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function analytics()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $days = (int) $this->request->getGet('days');
        if (!in_array($days, array(7, 14, 30, 60, 90), true)) {
            $days = 30;
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Analytics loaded.',
            'data' => $this->ccModel->getPlatformAnalytics($days),
        ));
    }

    public function subscriptions()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $filters = array(
            'brand_id' => control_center_normalize_brand_id($this->request->getGet('brand_id')),
            'status' => trim((string) $this->request->getGet('status')),
            'module' => trim((string) $this->request->getGet('module')),
            'plan' => trim((string) $this->request->getGet('plan')),
            'scope' => trim((string) $this->request->getGet('scope')),
            'expiring' => trim((string) $this->request->getGet('expiring')),
            'q' => trim((string) $this->request->getGet('q')),
        );

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Subscriptions loaded.',
            'data' => array(
                'subscriptions' => $this->ccModel->listSubscriptions($filters),
                'plans' => function_exists('control_center_subscription_plans')
                    ? control_center_subscription_plans()
                    : array(),
            ),
        ));
    }

    public function save_module()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $this->validate_submitted_data(array(
            'id' => 'permit_empty|is_natural_no_zero',
            'module_key' => 'permit_empty|max_length[80]',
            'module_name' => 'required|min_length[2]|max_length[160]',
            'description' => 'max_length[4000]',
            'route_url' => 'max_length[180]',
            'status' => 'permit_empty|in_list[active,inactive,coming_soon,archived]',
            'access_provisioning' => 'permit_empty|in_list[grant_only,employee_directory]',
            'sort_order' => 'integer',
        ));

        $id = (int) $this->request->getPost('id');
        try {
            $payload = array(
                'id' => $id,
                'module_key' => $this->request->getPost('module_key'),
                'module_name' => $this->request->getPost('module_name'),
                'description' => $this->request->getPost('description'),
                'route_url' => $this->request->getPost('route_url'),
                'status' => $this->request->getPost('status') ?: 'active',
                'access_provisioning' => $this->request->getPost('access_provisioning') ?: 'grant_only',
                'sort_order' => $this->request->getPost('sort_order'),
                'tone' => $this->request->getPost('tone'),
                'category' => $this->request->getPost('category'),
                'pinned' => $this->request->getPost('pinned') ? 1 : 0,
                'is_external' => $this->request->getPost('is_external') ? 1 : 0,
                'launch_url_template' => $this->request->getPost('launch_url_template'),
                'created_by_user_id' => (int) $this->login_user->id,
                'updated_by_user_id' => (int) $this->login_user->id,
            );

            $logoFile = $this->request->getFile('logo');
            if ($logoFile && $logoFile->isValid() && !$logoFile->hasMoved()) {
                if (!function_exists('control_center_store_module_logo')) {
                    helper('control_center');
                }
                if (function_exists('control_center_ensure_upload_dir')) {
                    $logoDir = control_center_ensure_upload_dir('modules/logos');
                    if ($logoDir === '') {
                        $detail = function_exists('control_center_upload_last_error')
                            ? control_center_upload_last_error()
                            : '';
                        return $this->respondJson(array(
                            'success' => false,
                            'message' => $detail !== ''
                                ? $detail
                                : 'Logo folder is not writable. Create files/ControlCenter/modules/logos under the web root (same place as files/Users for Production), chown to the PHP user, chmod 775.',
                        ));
                    }
                }
                $oldLogo = '';
                if ($id > 0) {
                    $existingModule = $this->ccModel->getSoftwareModule($id);
                    if (is_array($existingModule)) {
                        $oldLogo = (string) ($existingModule['logo_path'] ?? '');
                    }
                }
                $stored = control_center_store_module_logo(array(
                    'name' => $logoFile->getClientName(),
                    'type' => $logoFile->getClientMimeType(),
                    'tmp_name' => $logoFile->getTempName(),
                    'error' => $logoFile->getError(),
                    'size' => $logoFile->getSize(),
                ));
                if ($stored === '') {
                    $detail = function_exists('control_center_upload_last_error')
                        ? control_center_upload_last_error()
                        : '';
                    return $this->respondJson(array(
                        'success' => false,
                        'message' => $detail !== ''
                            ? ('Logo upload failed: ' . $detail)
                            : 'Logo upload failed. Use JPG/PNG/WEBP/GIF (max 12MB) and ensure ControlCenter/modules/logos is writable by PHP.',
                    ));
                }
                $payload['logo_path'] = control_center_normalize_logo_path($stored);
                if ($oldLogo !== '' && $oldLogo !== $payload['logo_path'] && function_exists('control_center_delete_upload')) {
                    control_center_delete_upload($oldLogo);
                }
            } elseif ($id > 0) {
                // Keep existing logo on edit when no new file is uploaded.
            } else {
                $payload['logo_path'] = null;
            }

            $savedId = $this->ccModel->saveSoftwareModule($payload);
            return $this->response->setJSON(array(
                'success' => true,
                'message' => $id > 0 ? 'Module updated.' : 'Module created.',
                'id' => $savedId,
                'redirect' => get_uri('control-center/modules'),
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(200)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function delete_module()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $this->validate_submitted_data(array(
            'id' => 'required|is_natural_no_zero',
        ));

        try {
            $this->ccModel->deleteSoftwareModule((int) $this->request->getPost('id'));
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Module deleted.',
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(200)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function delete_brand()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = trim((string) $this->request->getPost('brand_id'));
        if ($brandId === '') {
            $brandId = trim((string) $this->request->getPost('id'));
        }
        $owned = $this->requireOwnedBrandApi($brandId);
        if ($owned !== true) {
            return $owned;
        }

        try {
            $this->ccModel->deleteBrand($brandId, (int) $this->login_user->id);
            return $this->respondJson(array(
                'success' => true,
                'message' => 'Brand deleted.',
                'redirect' => get_uri('control-center/brands'),
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Brand could not be deleted.',
            ));
        }
    }

    public function delete_branch()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $branchId = trim((string) $this->request->getPost('branch_id'));
        if ($branchId === '') {
            $branchId = trim((string) $this->request->getPost('id'));
        }
        $branch = $this->ccModel->getBranch($branchId);
        if (empty($branch['id'])) {
            return $this->respondJson(array(
                'success' => false,
                'message' => 'Branch was not found.',
            ));
        }
        $owned = $this->requireOwnedBrandApi($branch['brand_id'] ?? ($branch['brand_code'] ?? ''));
        if ($owned !== true) {
            return $owned;
        }

        try {
            $this->ccModel->deleteBranch($branchId, (int) $this->login_user->id);
            return $this->respondJson(array(
                'success' => true,
                'message' => 'Branch deleted.',
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Branch could not be deleted.',
            ));
        }
    }

    public function transfer_brand_owner()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $this->validate_submitted_data(array(
            'brand_id' => 'required|max_length[60]',
            'to_user_id' => 'required|is_natural_no_zero',
            'transfer_note' => 'permit_empty|max_length[500]',
        ));

        try {
            $historyId = $this->ccModel->transferBrandOwner(array(
                'brand_id' => $this->request->getPost('brand_id'),
                'to_user_id' => (int) $this->request->getPost('to_user_id'),
                'transfer_note' => $this->request->getPost('transfer_note'),
                'keep_previous_access' => (string) $this->request->getPost('keep_previous_access') === '1',
                'transferred_by_user_id' => (int) $this->login_user->id,
            ));
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Brand ownership transferred.',
                'id' => $historyId,
                'redirect' => get_uri('control-center/ownership'),
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(200)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function save_plan()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $this->validate_submitted_data(array(
            'plan_code' => 'required|max_length[40]',
            'label' => 'required|max_length[80]',
            'duration_days' => 'required|is_natural_no_zero',
        ));

        try {
            $code = $this->ccModel->saveSubscriptionPlanSetting(array(
                'plan_code' => (string) $this->request->getPost('plan_code'),
                'label' => (string) $this->request->getPost('label'),
                'duration_days' => (int) $this->request->getPost('duration_days'),
                'allow_new' => (string) $this->request->getPost('allow_new') === '1',
            ));
            return $this->respondJson(array(
                'success' => true,
                'message' => (string) $this->request->getPost('allow_new') === '1' ? 'Plan added.' : 'Plan updated.',
                'id' => $code,
                'redirect' => get_uri('control-center/subscriptions'),
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function delete_plan()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }
        try {
            $this->ccModel->deleteSubscriptionPlanSetting((string) $this->request->getPost('plan_code'));
            return $this->respondJson(array(
                'success' => true,
                'message' => 'Plan deleted.',
                'redirect' => get_uri('control-center/subscriptions'),
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function role_options()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $moduleKey = strtolower(trim((string) $this->request->getGet('module_key')));
        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($this->request->getGet('brand_id'))
            : trim((string) $this->request->getGet('brand_id'));

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Roles loaded.',
            'data' => array(
                'roles' => $this->ccModel->listErpRolesForModule($moduleKey, $brandId),
            ),
        ));
    }

    public function save_user_modules()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $statusRaw = $this->request->getPost('status');
        $statusById = array();
        if (is_array($statusRaw)) {
            $statusById = $statusRaw;
        }
        $levelRaw = $this->request->getPost('level');
        $levelById = array();
        if (is_array($levelRaw)) {
            $levelById = $levelRaw;
        }
        $moduleRaw = $this->request->getPost('module');
        $moduleById = is_array($moduleRaw) ? $moduleRaw : array();
        $branchRaw = $this->request->getPost('branch');
        $branchById = is_array($branchRaw) ? $branchRaw : array();
        $lookupBrand = trim((string) $this->request->getPost('original_brand_id'));
        if ($lookupBrand === '') {
            $lookupBrand = trim((string) $this->request->getPost('brand_id'));
        }

        $this->validate_submitted_data(array(
            'user_id' => 'required|is_natural_no_zero',
            'brand_id' => 'required|max_length[60]',
            'user_status' => 'required',
        ));

        try {
            $count = $this->ccModel->updateExistingUserAccessStatuses(
                (int) $this->request->getPost('user_id'),
                $lookupBrand,
                $statusById,
                (int) $this->login_user->id,
                (string) $this->request->getPost('user_status'),
                $levelById,
                $moduleById,
                $branchById,
                (string) $this->request->getPost('brand_id')
            );
            return $this->respondJson(array(
                'success' => true,
                'message' => 'User access was updated successfully.',
                'id' => $count,
                'redirect' => get_uri('control-center/roles'),
            ));
        } catch (\Throwable $e) {
            $msg = trim((string) $e->getMessage());
            if ($msg === '') {
                $msg = 'Unable to save user access. Please review the levels and statuses, then try again.';
            }
            return $this->respondJson(array(
                'success' => false,
                'message' => $msg,
            ));
        }
    }

    /**
     * Create application grants in erp_user_module_access (Applications visibility).
     */
    public function create_user_access()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $modulesRaw = $this->request->getPost('modules');
        $modules = array();
        if (is_array($modulesRaw)) {
            $modules = $modulesRaw;
        } elseif (is_string($modulesRaw) && $modulesRaw !== '') {
            $decoded = json_decode($modulesRaw, true);
            $modules = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $modulesRaw);
        }

        $this->validate_submitted_data(array(
            'user_id' => 'required|is_natural_no_zero',
            'brand_id' => 'required|max_length[60]',
            'branch_id' => 'max_length[60]',
            'access_level' => 'required|in_list[owner,admin,manager,operator,viewer,restricted]',
            'access_status' => 'required|in_list[active,inactive,suspended]',
        ));

        try {
            $userId = (int) $this->request->getPost('user_id');
            $brandId = function_exists('control_center_normalize_brand_id')
                ? control_center_normalize_brand_id($this->request->getPost('brand_id'))
                : strtoupper(trim((string) $this->request->getPost('brand_id')));
            $branchId = function_exists('control_center_normalize_branch_id')
                ? control_center_normalize_branch_id($this->request->getPost('branch_id'))
                : strtoupper(trim((string) $this->request->getPost('branch_id')));
            $accessStatus = (string) $this->request->getPost('access_status');
            $accessLevel = (string) $this->request->getPost('access_level');
            $replaceModules = (string) $this->request->getPost('replace_modules') === '1';
            $actorId = (int) $this->login_user->id;

            // Keep factor_db2.access.module_access as one multi-module row for this user+brand+branch.
            $accessModules = $modules;
            if (!$replaceModules && $userId > 0 && $brandId !== '') {
                try {
                    $existingAccess = $this->ccModel->listUserModuleAccess(array(
                        'brand_id' => $brandId,
                        'q' => (string) $userId,
                    ));
                    foreach ($existingAccess as $accessRow) {
                        if ((int) ($accessRow['user_id'] ?? 0) !== $userId) {
                            continue;
                        }
                        $existingKeys = $this->ccModel->decodeModuleAccessMap($accessRow['module_access'] ?? '[]');
                        $accessModules = array_values(array_unique(array_merge($existingKeys, $modules)));
                        break;
                    }
                } catch (\Throwable $ignored) {
                    $accessModules = $modules;
                }
            }
            if (!empty($accessModules)) {
                $this->ccModel->replaceUserBrandAccess(array(
                    'user_id' => $userId,
                    'brand_id' => $brandId,
                    'branch_id' => $branchId,
                    'modules' => $accessModules,
                    'access_status' => $accessStatus,
                ), $actorId);
            }

            $result = $this->ccModel->createErpUserModuleGrants(array(
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'modules' => $modules,
                'module_key' => (string) $this->request->getPost('module_key'),
                'access_level' => $accessLevel,
                'access_status' => $accessStatus,
                // Control Center User Access is independent of Subscriptions.
                'require_subscription' => false,
            ), $actorId);

            $created = (int) ($result['created'] ?? 0);
            $updated = (int) ($result['updated'] ?? 0);
            $message = 'Application access was granted successfully.';
            if ($created > 0 && $updated > 0) {
                $message = $created . ' application' . ($created === 1 ? '' : 's') . ' granted and '
                    . $updated . ' existing grant' . ($updated === 1 ? '' : 's') . ' updated.';
            } elseif ($created > 0) {
                $message = $created . ' application' . ($created === 1 ? '' : 's') . ' granted successfully.';
            } elseif ($updated > 0) {
                $message = $updated . ' existing grant' . ($updated === 1 ? '' : 's') . ' updated successfully.';
            }

            return $this->respondJson(array(
                'success' => true,
                'message' => $message,
                'data' => $result,
                'redirect' => get_uri('control-center/roles'),
            ));
        } catch (\Throwable $e) {
            $msg = trim((string) $e->getMessage());
            if ($msg === '') {
                $msg = 'Unable to grant application access. Please review the form and try again.';
            }
            return $this->respondJson(array(
                'success' => false,
                'message' => $msg,
            ));
        }
    }

    public function save_user_role()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $this->validate_submitted_data(array(
            'id' => 'required|is_natural_no_zero',
            'user_id' => 'required|is_natural_no_zero',
            'brand_id' => 'required|max_length[60]',
            'branch_id' => 'max_length[60]',
            'module_key' => 'required|max_length[80]',
            'role_key' => 'required|max_length[80]',
            'access_status' => 'required|in_list[active,inactive,suspended]',
        ));

        try {
            $existingId = (int) $this->request->getPost('id');
            $existing = $this->ccModel->getUserModuleRole($existingId);
            if (empty($existing['id'])) {
                throw new RuntimeException('No access record exists for this user. Records are created when a module adds the user.');
            }
            $id = $this->ccModel->saveUserModuleRole(array(
                'id' => (int) $this->request->getPost('id'),
                'user_id' => (int) $this->request->getPost('user_id'),
                'brand_id' => (string) $this->request->getPost('brand_id'),
                'branch_id' => (string) $this->request->getPost('branch_id'),
                'module_key' => (string) $this->request->getPost('module_key'),
                'role_key' => (string) $this->request->getPost('role_key'),
                'is_primary' => (string) $this->request->getPost('is_primary') === '1',
                'access_status' => (string) $this->request->getPost('access_status'),
                'permissions_json' => (string) $this->request->getPost('permissions_json'),
            ), (int) $this->login_user->id);
            return $this->respondJson(array(
                'success' => true,
                'message' => 'Role saved.',
                'id' => $id,
                'redirect' => get_uri('control-center/roles'),
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function set_user_role_status()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        try {
            $id = $this->ccModel->setUserModuleRoleStatus(
                (int) $this->request->getPost('id'),
                (string) $this->request->getPost('access_status'),
                (int) $this->login_user->id
            );
            return $this->respondJson(array(
                'success' => true,
                'message' => 'Role updated.',
                'id' => $id,
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function save_subscription()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $deniedModel = $this->requireCcModel();
        if ($deniedModel) {
            return $deniedModel;
        }

        $this->validate_submitted_data(array(
            'id' => 'is_natural',
            'brand_id' => 'required|max_length[60]',
            'branch_id' => 'max_length[60]',
            'module_key' => 'max_length[80]',
            'subscription_status' => 'permit_empty|in_list[active,inactive,suspended,expired,trial]',
            'plan_code' => 'max_length[40]',
            'expires_at' => 'max_length[32]',
        ));

        $modulesRaw = $this->request->getPost('modules');
        if (!is_array($modulesRaw)) {
            $modulesRaw = $this->request->getPost('module_code');
            if (is_string($modulesRaw) && $modulesRaw !== '') {
                $modulesRaw = array($modulesRaw);
            }
        }
        if (!is_array($modulesRaw)) {
            $modulesRaw = array();
        }
        $moduleKey = trim((string) $this->request->getPost('module_key'));
        if ($moduleKey === '') {
            $moduleKey = trim((string) $this->request->getPost('module_code'));
        }
        if ($moduleKey === '' && count($modulesRaw) === 1) {
            $moduleKey = trim((string) $modulesRaw[0]);
        }

        $modulePlanStatus = $this->request->getPost('module_plan_status');
        if (is_string($modulePlanStatus) && trim($modulePlanStatus) !== '') {
            $decodedPlan = json_decode($modulePlanStatus, true);
            $modulePlanStatus = is_array($decodedPlan) ? $decodedPlan : array();
        } elseif (!is_array($modulePlanStatus)) {
            $modulePlanStatus = array();
        }

        $payload = array(
            'id' => (int) $this->request->getPost('id'),
            'brand_id' => function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getPost('brand_id')) : strtoupper(trim((string)$this->request->getPost('brand_id'))),
            'branch_id' => function_exists('control_center_normalize_branch_id') ? control_center_normalize_branch_id($this->request->getPost('branch_id')) : strtoupper(trim((string)$this->request->getPost('branch_id'))),
            'module_key' => $moduleKey,
            'subscription_status' => (string) ($this->request->getPost('subscription_status') ?: 'active'),
            'plan_code' => (string) $this->request->getPost('plan_code'),
            'expires_at' => (string) $this->request->getPost('expires_at'),
            'modules' => $modulesRaw,
        );
        if ($modulePlanStatus) {
            $payload['module_plan_status'] = $modulePlanStatus;
        }

        try {
            $id = $this->ccModel->saveSubscription($payload, (int) $this->login_user->id);
            $row = $this->ccModel->getSubscription($id);
            return $this->respondJson(array(
                'success' => true,
                'message' => $payload['id'] > 0 ? 'Subscription updated.' : 'Subscription created.',
                'id' => $id,
                'data' => array('subscription' => $row),
                'redirect' => get_uri('control-center/subscriptions'),
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function brand_branches()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getGet('brand_id')) : strtoupper(trim((string)$this->request->getGet('brand_id')));
        if ($brandId === '') {
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Branches loaded.',
                'data' => array('branches' => array()),
            ));
        }

        $owned = $this->requireOwnedBrandApi($brandId);
        if ($owned !== true) {
            return $owned;
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Branches loaded.',
            'data' => array('branches' => $this->ccModel->listBranches($brandId)),
        ));
    }

    public function live()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $days = (int) $this->request->getGet('days');
        if (!in_array($days, array(7, 14, 30, 60, 90), true)) {
            $days = 14;
        }

        $filters = array(
            'brand_id' => control_center_normalize_brand_id($this->request->getGet('brand_id')),
            'module' => trim((string) $this->request->getGet('module')),
        );

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Live metrics loaded.',
            'data' => $this->ccModel->getLiveMetrics($days, $filters),
        ));
    }

    public function subscription_action()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $id = (int) $this->request->getPost('id');
        $action = strtolower(trim((string) $this->request->getPost('action')));
        $days = (int) $this->request->getPost('days');
        $planCode = trim((string) $this->request->getPost('plan_code'));
        if ($planCode === '') {
            $planCode = trim((string) $this->request->getPost('plan'));
        }

        try {
            if ($action === 'propagate') {
                $result = $this->ccModel->propagateSubscriptionToBranches($id, (int) $this->login_user->id);
                return $this->response->setJSON(array(
                    'success' => true,
                    'message' => 'Propagated to branches (' . (int) $result['created'] . ' created, ' . (int) $result['updated'] . ' updated).',
                    'data' => $result,
                ));
            }

            $options = array();
            if ($days > 0) {
                $options['days'] = $days;
            }
            if ($planCode !== '') {
                $options['plan_code'] = $planCode;
            }

            $row = $this->ccModel->runSubscriptionAction($id, $action, $options, (int) $this->login_user->id);
            $message = $action === 'delete'
                ? 'Subscription deleted.'
                : ('Subscription ' . $action . ' completed.');
            return $this->response->setJSON(array(
                'success' => true,
                'message' => $message,
                'data' => array('subscription' => $row),
            ));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function bulk_subscription_action()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $action = strtolower(trim((string) $this->request->getPost('action')));
        $days = (int) $this->request->getPost('days');
        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getPost('brand_id')) : strtoupper(trim((string)$this->request->getPost('brand_id')));
        $planCode = trim((string) $this->request->getPost('plan_code'));
        if ($planCode === '') {
            $planCode = trim((string) $this->request->getPost('plan'));
        }

        $idsRaw = $this->request->getPost('ids');
        $ids = array();
        if (is_array($idsRaw)) {
            $ids = $idsRaw;
        } elseif (is_string($idsRaw) && $idsRaw !== '') {
            $ids = preg_split('/\s*,\s*/', $idsRaw);
        }

        $ids = array_values(array_filter(array_map('intval', $ids)));

        if ($action === 'expire_due') {
            $count = $this->ccModel->expireDueSubscriptions((int) $this->login_user->id);
            return $this->response->setJSON(array(
                'success' => true,
                'message' => $count . ' past-due subscription(s) marked expired.',
                'data' => array('expired' => $count),
            ));
        }

        $options = array();
        if ($days > 0) {
            $options['days'] = $days;
        }
        if ($planCode !== '') {
            $options['plan_code'] = $planCode;
        }

        try {
            if ($brandId > 0 && empty($ids)) {
                $result = $this->ccModel->runBrandSubscriptionAction(
                    $brandId,
                    $action,
                    $options,
                    (int) $this->login_user->id
                );
            } else {
                if (empty($ids)) {
                    return $this->response->setJSON(array(
                        'success' => false,
                        'message' => 'Select at least one subscription.',
                    ));
                }
                $result = $this->ccModel->bulkSubscriptionAction(
                    $ids,
                    $action,
                    $options,
                    (int) $this->login_user->id
                );
            }
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }

        return $this->response->setJSON(array(
            'success' => $result['failed'] === 0,
            'message' => $result['ok'] . ' updated' . ($result['failed'] ? (', ' . $result['failed'] . ' failed') : '') . '.',
            'data' => $result,
        ));
    }

    public function access_list()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $filters = array(
            'brand_id' => control_center_normalize_brand_id($this->request->getGet('brand_id')),
            'module' => trim((string) $this->request->getGet('module')),
            'status' => trim((string) $this->request->getGet('status')),
            'access_level' => trim((string) $this->request->getGet('access_level')),
            'q' => trim((string) $this->request->getGet('q')),
        );

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Access list loaded.',
            'data' => array(
                'rows' => $this->ccModel->listBrandAccessSummary($filters),
            ),
        ));
    }

    public function search_users()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $q = trim((string) $this->request->getGet('q'));
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Users loaded.',
            'data' => array(
                'users' => $this->ccModel->searchErpUsers($q, 25),
            ),
        ));
    }

    /**
     * Super-admin only: customise which Control Center modules brand owners can see.
     */
    public function save_owner_nav()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $modulesRaw = $this->request->getPost('modules');
        if (!is_array($modulesRaw)) {
            $modulesRaw = $this->request->getPost('owner_nav_modules');
        }
        if (is_string($modulesRaw) && $modulesRaw !== '') {
            $decoded = json_decode($modulesRaw, true);
            $modulesRaw = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $modulesRaw);
        }
        if (!is_array($modulesRaw)) {
            $modulesRaw = array();
        }

        try {
            $keys = $this->ccModel->saveOwnerNavModuleKeys($modulesRaw, (int) $this->login_user->id);
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Owner UI modules saved.',
                'data' => array('owner_nav_modules' => $keys),
            ));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    /**
     * Existing erp_user_module_access rows for a person (optionally scoped to a brand).
     * Used by Add user access to pre-check modules already granted.
     */
    public function user_module_grants()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $userId = (int) $this->request->getGet('user_id');
        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($this->request->getGet('brand_id'))
            : strtoupper(trim((string) $this->request->getGet('brand_id')));

        if ($userId <= 0) {
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Select a person.',
                'data' => array(
                    'user_id' => 0,
                    'brand_id' => $brandId,
                    'module_keys' => array(),
                    'grants' => array(),
                    'companies' => array(),
                ),
            ));
        }

        $allGrants = $this->ccModel->listUserModuleRoles(array(
            'user_id' => $userId,
        ));

        $companies = array();
        $scopedGrants = array();
        $moduleKeys = array();

        foreach ($allGrants as $row) {
            $status = strtolower(trim((string) ($row['access_status'] ?? '')));
            if ($status === 'removed') {
                continue;
            }

            $mk = strtolower(trim((string) ($row['module_key'] ?? '')));
            if ($mk === '') {
                continue;
            }

            $rowBrand = function_exists('control_center_normalize_brand_id')
                ? control_center_normalize_brand_id($row['brand_id'] ?? '')
                : strtoupper(trim((string) ($row['brand_id'] ?? '')));
            $brandName = trim((string) ($row['brand_name'] ?? ''));
            if ($brandName === '') {
                $brandName = $rowBrand !== '' ? $rowBrand : 'Brand';
            }

            if (!isset($companies[$rowBrand])) {
                $companies[$rowBrand] = array(
                    'brand_id' => $rowBrand,
                    'brand_name' => $brandName,
                    'module_keys' => array(),
                );
            }
            if (!in_array($mk, $companies[$rowBrand]['module_keys'], true)) {
                $companies[$rowBrand]['module_keys'][] = $mk;
            }

            if ($brandId !== '' && $rowBrand !== $brandId) {
                continue;
            }

            $scopedGrants[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'module_key' => $mk,
                'module_name' => trim((string) ($row['module_name'] ?? $mk)),
                'access_level' => strtolower(trim((string) ($row['access_level'] ?? 'viewer'))),
                'access_status' => $status !== '' ? $status : 'inactive',
                'branch_id' => (string) ($row['branch_id'] ?? ''),
                'brand_id' => $rowBrand,
            );

            if (!in_array($mk, $moduleKeys, true)) {
                $moduleKeys[] = $mk;
            }
        }

        // Also surface modules from factor_db2.access for the same person/brand.
        if ($brandId !== '') {
            try {
                foreach ($this->ccModel->listUserModuleAccess(array(
                    'brand_id' => $brandId,
                    'q' => (string) $userId,
                )) as $accessRow) {
                    if ((int) ($accessRow['user_id'] ?? 0) !== $userId) {
                        continue;
                    }
                    foreach ($this->ccModel->decodeModuleAccessMap($accessRow['module_access'] ?? '[]') as $mk) {
                        $mk = strtolower(trim((string) $mk));
                        if ($mk !== '' && !in_array($mk, $moduleKeys, true)) {
                            $moduleKeys[] = $mk;
                        }
                    }
                }
            } catch (\Throwable $ignored) {
                // keep grant-derived keys
            }
        }
        sort($moduleKeys, SORT_STRING);

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'User module grants loaded.',
            'data' => array(
                'user_id' => $userId,
                'brand_id' => $brandId,
                'module_keys' => $moduleKeys,
                'grants' => $scopedGrants,
                'companies' => array_values($companies),
            ),
        ));
    }

    public function save_user_access()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $modulesRaw = $this->request->getPost('modules');
        $modules = array();
        if (is_array($modulesRaw)) {
            $modules = $modulesRaw;
        } elseif (is_string($modulesRaw) && $modulesRaw !== '') {
            $decoded = json_decode($modulesRaw, true);
            $modules = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', $modulesRaw);
        }

        $singleModule = trim((string) $this->request->getPost('module_key'));
        if (empty($modules) && $singleModule !== '') {
            $modules = array($singleModule);
        }

        $brandScope = (string) $this->request->getPost('brand_scope') === '1'
            || (string) $this->request->getPost('replace_modules') === '1';
        try {
            $brandId = $this->ccModel->requirePublicBrandCode($this->request->getPost('brand_id'));
        } catch (\Throwable $e) {
            return $this->respondJson(array('success' => false, 'message' => $e->getMessage()));
        }
        $userId = (int) $this->request->getPost('user_id');

        // Brand/branch/module entitlement: resolve technical owner when no ERP user is posted.
        if ($brandScope && $userId <= 0 && $brandId !== '') {
            $brand = $this->ccModel->getBrand($brandId);
            $ownerCandidates = array(
                (int) ($brand['current_owner_user_id'] ?? 0),
                (int) trim((string) ($brand['user_id'] ?? ''), " \t\n\r\0\x0B'\""),
                (int) ($brand['created_by_user_id'] ?? 0),
                (int) $this->login_user->id,
            );
            foreach ($ownerCandidates as $candidate) {
                if ($candidate > 0) {
                    $userId = $candidate;
                    break;
                }
            }
        }

        $rules = array(
            'id' => 'is_natural',
            'brand_id' => 'required|max_length[60]',
            'branch_id' => 'max_length[60]',
            'access_status' => 'required|in_list[active,inactive,disabled,suspended,removed]',
        );
        if ($brandScope) {
            // Brand/branch entitlement form: status only (no access level).
            $rules['access_level'] = 'permit_empty|in_list[owner,admin,manager,operator,viewer,restricted]';
        } else {
            $rules['user_id'] = 'required|is_natural_no_zero';
            $rules['access_level'] = 'required|in_list[owner,admin,manager,operator,viewer,restricted]';
        }
        $this->validate_submitted_data($rules);

        $accessStatus = strtolower(trim((string) $this->request->getPost('access_status')));
        if ($accessStatus === 'suspended') {
            $accessStatus = 'disabled';
        }
        $accessLevel = strtolower(trim((string) $this->request->getPost('access_level')));
        if ($accessLevel === '') {
            $accessLevel = 'viewer';
        }

        $payload = array(
            'id' => (int) $this->request->getPost('id'),
            'user_id' => $userId,
            'brand_id' => $brandId,
            'branch_id' => function_exists('control_center_normalize_branch_id') ? control_center_normalize_branch_id($this->request->getPost('branch_id')) : strtoupper(trim((string)$this->request->getPost('branch_id'))),
            'module_key' => $singleModule,
            'modules' => $modules,
            'access_level' => $accessLevel,
            'access_status' => $accessStatus,
            'module_levels' => $this->request->getPost('module_levels'),
            'module_permissions' => $this->request->getPost('module_permissions'),
            'permissions' => $this->request->getPost('permissions'),
        );

        try {
            if ((string) $this->request->getPost('replace_modules') === '1') {
                if ($payload['user_id'] <= 0) {
                    return $this->respondJson(array(
                        'success' => false,
                        'message' => 'This brand has no owner to attach module access. Assign an owner first, or use User access to grant a person.',
                    ));
                }
                $id = $this->ccModel->replaceUserBrandAccess($payload, (int) $this->login_user->id);
                return $this->respondJson(array(
                    'success' => true,
                    'message' => 'Access updated.',
                    'id' => $id,
                    'redirect' => get_uri('control-center/access'),
                ));
            }
            if ((int) $payload['id'] > 0 || count($modules) <= 1) {
                if ($singleModule === '' && !empty($modules[0])) {
                    $payload['module_key'] = $modules[0];
                }
                if (empty($payload['module_key'])) {
                    return $this->respondJson(array('success' => false, 'message' => 'Select at least one application module.'));
                }
                $mp = $payload['module_permissions'];
                if (is_string($mp) && $mp !== '') {
                    $decoded = json_decode($mp, true);
                    $mp = is_array($decoded) ? $decoded : array();
                }
                if (is_array($mp) && isset($mp[$payload['module_key']])) {
                    $payload['permissions'] = $mp[$payload['module_key']];
                }
                $id = $this->ccModel->saveUserModuleAccess($payload, (int) $this->login_user->id);
                return $this->respondJson(array(
                    'success' => true,
                    'message' => 'Access saved.',
                    'id' => $id,
                    'redirect' => get_uri('control-center/access'),
                ));
            }
            $result = $this->ccModel->saveUserModuleAccessBulk($payload, (int) $this->login_user->id);
            return $this->respondJson(array(
                'success' => true,
                'message' => $result['count'] . ' module access grant(s) saved.',
                'data' => $result,
                'redirect' => get_uri('control-center/access'),
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function module_permissions()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $module = trim((string) $this->request->getGet('module'));
        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Permissions loaded.',
            'data' => array(
                'permissions' => $this->ccModel->listModulePermissions($module),
            ),
        ));
    }

    public function subscription_users()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($this->request->getGet('brand_id')) : strtoupper(trim((string)$this->request->getGet('brand_id')));
        $module = trim((string) $this->request->getGet('module'));
        $branchId = function_exists('control_center_normalize_branch_id') ? control_center_normalize_branch_id($this->request->getGet('branch_id')) : strtoupper(trim((string)$this->request->getGet('branch_id')));

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Subscription users loaded.',
            'data' => array(
                'users' => $this->ccModel->listSubscriptionUsers($brandId, $module, $branchId, 60),
            ),
        ));
    }

    public function revoke_user_access()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $id = (int) $this->request->getPost('id');
        $moduleKey = trim((string) $this->request->getPost('module_key'));
        try {
            $this->ccModel->revokeUserModuleAccess($id, (int) $this->login_user->id, $moduleKey);
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Access revoked.',
            ));
        } catch (\Throwable $e) {
            return $this->response->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    public function delete_user_access()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        try {
            $removed = $this->ccModel->deleteUserAccessRecord(array(
                'id' => (int) $this->request->getPost('id'),
                'access_id' => (int) $this->request->getPost('access_id'),
                'module_key' => (string) $this->request->getPost('module_key'),
                'user_id' => (int) $this->request->getPost('user_id'),
                'brand_id' => (string) $this->request->getPost('brand_id'),
                'branch_id' => (string) $this->request->getPost('branch_id'),
                'scope' => (string) $this->request->getPost('scope'),
            ), (int) $this->login_user->id);
            return $this->respondJson(array(
                'success' => true,
                'message' => $removed === 1 ? 'Access deleted.' : ($removed . ' access records deleted.'),
                'removed' => $removed,
            ));
        } catch (\Throwable $e) {
            return $this->respondJson(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    /**
     * GET subscription/{id} — one subscription row with plan/module/branch.
     */
    public function subscription($id = 0)
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $id = (int) $id;
        if ($id <= 0) {
            $id = (int) $this->request->getGet('id');
        }
        $row = $id > 0 ? $this->ccModel->getSubscription($id) : array();
        if (empty($row['id'])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Subscription was not found.',
            ));
        }

        $owned = $this->requireOwnedBrandApi($row['brand_id'] ?? '');
        if ($owned !== true) {
            return $owned;
        }

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Subscription loaded.',
            'data' => array('subscription' => $row),
        ));
    }

    /**
     * GET plan/{plan_code} — catalogue plan definition.
     */
    public function plan($planCode = '')
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $planCode = strtolower(trim((string) $planCode));
        if ($planCode === '') {
            $planCode = strtolower(trim((string) $this->request->getGet('plan_code')));
        }
        if ($planCode === 'pro+') {
            $planCode = 'pro_plus';
        }
        if ($planCode === 'free_trial') {
            $planCode = 'free';
        }

        $plans = function_exists('control_center_subscription_plans')
            ? control_center_subscription_plans()
            : array();
        if ($planCode === '' || !isset($plans[$planCode])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Plan was not found.',
                'data' => array('plans' => $plans),
            ));
        }

        $plan = $plans[$planCode];
        $plan['plan_code'] = $planCode;

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Plan loaded.',
            'data' => array(
                'plan' => $plan,
                'plans' => $plans,
            ),
        ));
    }

    /**
     * GET check-module-entitlement — brand entitled to module (+ optional branch)?
     */
    public function check_module_entitlement()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($this->request->getGet('brand_id'))
            : strtoupper(trim((string) $this->request->getGet('brand_id')));
        $branchId = function_exists('control_center_normalize_branch_id')
            ? control_center_normalize_branch_id($this->request->getGet('branch_id'))
            : strtoupper(trim((string) $this->request->getGet('branch_id')));
        $moduleKey = strtolower(trim((string) $this->request->getGet('module_key')));

        if ($brandId === '' || $moduleKey === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'brand_id and module_key are required.',
            ));
        }

        $owned = $this->requireOwnedBrandApi($brandId);
        if ($owned !== true) {
            return $owned;
        }

        $subscription = $this->ccModel->findActiveModuleSubscription($brandId, $moduleKey, $branchId);
        $entitled = !empty($subscription['id']);

        return $this->response->setJSON(array(
            'success' => true,
            'message' => $entitled ? 'Brand is entitled to this module.' : 'Brand is not entitled to this module.',
            'data' => array(
                'entitled' => $entitled,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'module_key' => $moduleKey,
                'subscription' => $subscription,
            ),
        ));
    }

    /**
     * GET validate-manager — may the signed-in owner/admin manage this employee on the brand?
     */
    public function validate_manager()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($this->request->getGet('brand_id'))
            : strtoupper(trim((string) $this->request->getGet('brand_id')));
        $employeeUserId = (int) $this->request->getGet('employee_user_id');
        if ($employeeUserId <= 0) {
            $employeeUserId = (int) $this->request->getGet('user_id');
        }

        $result = $this->ccModel->validateManagerForEmployee($this->login_user, $employeeUserId, $brandId);

        return $this->response->setJSON(array(
            'success' => true,
            'message' => (string) ($result['reason'] ?? ''),
            'data' => $result,
        ));
    }

    /**
     * GET validate-employee-scope — is employee in brand/branch scope?
     */
    public function validate_employee_scope()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($this->request->getGet('brand_id'))
            : strtoupper(trim((string) $this->request->getGet('brand_id')));
        $branchId = function_exists('control_center_normalize_branch_id')
            ? control_center_normalize_branch_id($this->request->getGet('branch_id'))
            : strtoupper(trim((string) $this->request->getGet('branch_id')));
        $userId = (int) $this->request->getGet('user_id');
        if ($userId <= 0) {
            $userId = (int) $this->request->getGet('employee_user_id');
        }

        $owned = $this->requireOwnedBrandApi($brandId);
        if ($owned !== true) {
            return $owned;
        }

        $result = $this->ccModel->validateEmployeeBrandBranchScope($userId, $brandId, $branchId);

        return $this->response->setJSON(array(
            'success' => true,
            'message' => (string) ($result['reason'] ?? ''),
            'data' => $result,
        ));
    }

    /**
     * GET can-grant-access — probe grant / suspend / revoke authority.
     */
    public function can_grant_access()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($this->request->getGet('brand_id'))
            : strtoupper(trim((string) $this->request->getGet('brand_id')));
        $branchId = function_exists('control_center_normalize_branch_id')
            ? control_center_normalize_branch_id($this->request->getGet('branch_id'))
            : strtoupper(trim((string) $this->request->getGet('branch_id')));
        $moduleKey = strtolower(trim((string) $this->request->getGet('module_key')));
        $action = strtolower(trim((string) $this->request->getGet('action')));
        $employeeUserId = (int) $this->request->getGet('employee_user_id');
        if ($employeeUserId <= 0) {
            $employeeUserId = (int) $this->request->getGet('user_id');
        }

        $result = $this->ccModel->canGrantModuleAccess(
            $this->login_user,
            $employeeUserId,
            $brandId,
            $branchId,
            $moduleKey,
            $action
        );

        return $this->response->setJSON(array(
            'success' => true,
            'message' => (string) ($result['reason'] ?? ''),
            'data' => $result,
        ));
    }

    /**
     * GET brand-available-modules — modules from factor_db2.access for brand+branch.
     */
    public function brand_available_modules()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = function_exists('control_center_normalize_brand_id')
            ? control_center_normalize_brand_id($this->request->getGet('brand_id'))
            : strtoupper(trim((string) $this->request->getGet('brand_id')));
        $branchId = function_exists('control_center_normalize_branch_id')
            ? control_center_normalize_branch_id($this->request->getGet('branch_id'))
            : strtoupper(trim((string) $this->request->getGet('branch_id')));
        $keepModule = trim((string) $this->request->getGet('keep_module'));
        $keepModules = $this->request->getGet('keep_modules');
        if (is_string($keepModules) && $keepModules !== '') {
            $keepModule = trim($keepModule . ',' . $keepModules, ',');
        } elseif (is_array($keepModules)) {
            $keepModule = trim($keepModule . ',' . implode(',', $keepModules), ',');
        }

        if ($brandId === '') {
            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Select a brand.',
                'data' => array('modules' => array()),
            ));
        }

        $owned = $this->requireOwnedBrandApi($brandId);
        if ($owned !== true) {
            return $owned;
        }

        $modules = $this->ccModel->listAvailableSubscriptionModules($brandId, $branchId, $keepModule);

        return $this->response->setJSON(array(
            'success' => true,
            'message' => 'Access modules loaded.',
            'data' => array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'modules' => $modules,
                'source' => 'factor_db2.access',
            ),
        ));
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function requireControlCenterApiAccess()
    {
        helper('control_center');
        if (!control_center_is_authorized($this->login_user)) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'Forbidden. Control Center access denied.',
            ));
        }
        $modelDenied = $this->requireCcModel();
        if ($modelDenied) {
            return $modelDenied;
        }

        return null;
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function requireControlCenterAdminApi()
    {
        helper('control_center');
        if (!control_center_is_admin($this->login_user)) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'Forbidden. Admin access required.',
            ));
        }
        return null;
    }

    /**
     * @param int $brandId
     * @return true|\CodeIgniter\HTTP\ResponseInterface
     */
    protected function requireOwnedBrandApi($brandId)
    {
        helper('control_center');
        $brandId = function_exists('control_center_normalize_brand_id') ? control_center_normalize_brand_id($brandId) : strtoupper(trim((string)$brandId));
        if ($brandId === '') {
            return $this->response->setStatusCode(400)->setJSON(array(
                'success' => false,
                'message' => 'Brand is required.',
            ));
        }
        $brand = $this->ccModel->getBrand($brandId);
        if (empty($brand['id'])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Brand was not found.',
            ));
        }
        if (!control_center_user_owns_brand($brand, $this->login_user)) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'Forbidden. You can only manage brands you own.',
            ));
        }
        return true;
    }
}
