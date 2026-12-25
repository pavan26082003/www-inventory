<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;

use App\Models\HRMS\HRMSSettingsModel;
use Config\HRMS_Database;

/**
 * HRMS_SettingsController
 *
 * DB-driven settings controller using Config\HRMS_Database.
 * - Displays existing company details from hrms_db
 * - Displays logged-in mapped HRMS admin profile
 * - Company details/logo are editable only by brand_admin/system/admin role
 * - Any mapped active HRMS user can update own administrator profile and preferences
 * - No create/delete UI or endpoints
 *
 * PHP 7.4.33 compatible.
 */
class HRMSSettingsApiController extends HRMSBaseController
{
    protected $settingsModel;
    protected $maxUploadBytes = 2097152; // 2 MB

    protected $allowedImageTypes = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    );

    public function __construct()
    {
        // added this for role and permission //start
        parent::__construct();
        // end
        $this->settingsModel = new HRMSSettingsModel();
    }

    public function settings()
    {
        // added this for role and permission //start
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireHrmsPermission('settings', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $context = $this->currentHrmsContext();

            if (empty($context['brand_id'])) {
                return $this->renderHrmsPartial('settings', array(
                    'company' => array(),
                    'admin' => array(),
                    'settings' => array(),
                    'can_update_settings' => false,
                    'settings_error' => 'No existing brand found in HRMS database. Run the demo seed SQL once.',
                ));
            }

            $userId = !empty($context['user_id']) ? (int) $context['user_id'] : 0;

            $data = $this->settingsModel->getSettingsPayload($context['brand_id'], $userId);
            $data['can_update_company'] = $this->canUpdateCompanySettings($context);
            $data['can_update_profile'] = $this->canUpdateProfileSettings($context);
            $data['can_update_preferences'] = $this->canUpdatePreferenceSettings($context);
            $data['can_update_settings'] = $data['can_update_company']; // Backward compatibility for older views.
            $data['settings_context'] = $context;
            $data['can_manage_erp_branches'] = !empty($context['erp_can_access']) && in_array((string) ($context['erp_access_level'] ?? ''), array('owner', 'admin'), true);

            if (empty($context['user_id'])) {
                $data['settings_error'] = 'Logged-in website user is not mapped to an active HRMS user.';
            }

            return $this->renderHrmsPartial('settings', $data);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS settings page failed: ' . $e->getMessage());

            return $this->renderHrmsPartial('settings', array(
                'company' => array(),
                'admin' => array(),
                'settings' => array(),
                'can_update_settings' => false,
                'settings_error' => $this->safeErrorMessage('Unable to load settings.', $e),
            ));
        }
    }

    public function settings_data()
    {
        // added this for role and permission //start
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('settings', 'view');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $context = $this->requireHrmsContext(true);

            if (!$context['success']) {
                return $this->jsonFail($context['message'], 422);
            }

            $payload = $this->settingsModel->getSettingsPayload($context['brand_id'], (int) $context['user_id']);
            $payload['can_update_company'] = $this->canUpdateCompanySettings($context);
            $payload['can_update_profile'] = $this->canUpdateProfileSettings($context);
            $payload['can_update_preferences'] = $this->canUpdatePreferenceSettings($context);
            $payload['can_update_settings'] = $payload['can_update_company'];
            $payload['settings_context'] = $context;

            return $this->jsonOk($payload, 'Settings loaded successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS settings_data failed: ' . $e->getMessage());
            return $this->jsonFail($this->safeErrorMessage('Unable to load settings.', $e), 500);
        }
    }

    public function save_company()
    {
        // added this for role and permission //start
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('settings', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $context = $this->requireCompanySettingsContext();
            if (!$context['success']) {
                return $this->jsonFail($context['message'], $context['status']);
            }

            $brandId = $context['brand_id'];
            $userId = (int) $context['user_id'];

            $result = $this->settingsModel->saveCompany($brandId, $userId, $this->request->getPost());
            if (empty($result['success'])) {
                return $this->jsonFail(isset($result['message']) ? $result['message'] : 'Unable to save company details.', 422);
            }

            $file = $this->request->getFile('logo');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $upload = $this->storeBrandLogoViaControlCenter($file, $brandId);
                if (empty($upload['success'])) {
                    return $this->jsonFail(isset($upload['message']) ? $upload['message'] : 'Unable to upload logo.', 422);
                }

                $result = $this->settingsModel->saveCompanyLogo($brandId, $userId, $upload['file']);
                if (empty($result['success'])) {
                    return $this->jsonFail(isset($result['message']) ? $result['message'] : 'Unable to save logo.', 422);
                }
            }

            return $this->jsonOk(
                isset($result['data']) ? $result['data'] : $this->settingsModel->getSettingsPayload($brandId, $userId),
                isset($result['message']) ? $result['message'] : 'Company details saved successfully.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save_company failed: ' . $e->getMessage());
            return $this->jsonFail($this->safeErrorMessage('Unable to save company details.', $e), 500);
        }
    }

    public function save_admin()
    {
        // added this for role and permission //start
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('settings', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $context = $this->requireProfileSettingsContext();
            if (!$context['success']) {
                return $this->jsonFail($context['message'], $context['status']);
            }

            $brandId = $context['brand_id'];
            $userId = (int) $context['user_id'];

            $result = $this->settingsModel->saveAdminProfile($brandId, $userId, $this->request->getPost());
            if (empty($result['success'])) {
                return $this->jsonFail(isset($result['message']) ? $result['message'] : 'Unable to save admin profile.', 422);
            }

            $file = $this->request->getFile('profile_photo');
            if ($file && $file->isValid() && !$file->hasMoved()) {
                $folderId = (int) $this->settingsModel->resolveSettingsUploadFolderId($brandId, $userId);
                if ($folderId <= 0) {
                    $folderId = $userId > 0 ? $userId : 0;
                }
                $upload = $this->storeImageFile(
                    $file,
                    'users/' . $folderId . '/hrms/settings/profile-photo',
                    'profile'
                );
                if (empty($upload['success'])) {
                    return $this->jsonFail(isset($upload['message']) ? $upload['message'] : 'Unable to upload profile photo.', 422);
                }

                $result = $this->settingsModel->saveAdminPhoto($brandId, $userId, $upload['file']);
                if (empty($result['success'])) {
                    return $this->jsonFail(isset($result['message']) ? $result['message'] : 'Unable to save profile photo.', 422);
                }
            }

            return $this->jsonOk(
                isset($result['data']) ? $result['data'] : $this->settingsModel->getSettingsPayload($brandId, $userId),
                isset($result['message']) ? $result['message'] : 'Admin profile saved successfully.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save_admin failed: ' . $e->getMessage());
            return $this->jsonFail($this->safeErrorMessage('Unable to save admin profile.', $e), 500);
        }
    }

    public function save_general()
    {
        // added this for role and permission //start
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('settings', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $context = $this->requirePreferenceSettingsContext();
            if (!$context['success']) {
                return $this->jsonFail($context['message'], $context['status']);
            }

            $input = $this->request->getJSON(true);
            if (!is_array($input)) {
                $input = $this->request->getPost();
            }

            $brandId = $context['brand_id'];
            $userId = (int) $context['user_id'];

            $result = $this->settingsModel->saveGeneral($brandId, $userId, (array) $input);
            if (empty($result['success'])) {
                return $this->jsonFail(isset($result['message']) ? $result['message'] : 'Unable to save general settings.', 422);
            }

            return $this->jsonOk(
                isset($result['data']) ? $result['data'] : $this->settingsModel->getSettingsPayload($brandId, $userId),
                isset($result['message']) ? $result['message'] : 'General settings saved successfully.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS save_general failed: ' . $e->getMessage());
            return $this->jsonFail($this->safeErrorMessage('Unable to save general settings.', $e), 500);
        }
    }

    public function upload_logo()
    {
        // added this for role and permission //start
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('settings', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $context = $this->requireCompanySettingsContext();
            if (!$context['success']) {
                return $this->jsonFail($context['message'], $context['status']);
            }

            $brandId = $context['brand_id'];
            $userId = (int) $context['user_id'];
            $file = $this->request->getFile('logo');

            if (!$file || !$file->isValid()) {
                return $this->jsonFail('Please select a valid company logo.', 422);
            }

            $upload = $this->storeBrandLogoViaControlCenter($file, $brandId);
            if (empty($upload['success'])) {
                return $this->jsonFail(isset($upload['message']) ? $upload['message'] : 'Unable to upload logo.', 422);
            }

            $result = $this->settingsModel->saveCompanyLogo($brandId, $userId, $upload['file']);
            if (empty($result['success'])) {
                return $this->jsonFail(isset($result['message']) ? $result['message'] : 'Unable to save logo.', 422);
            }

            return $this->jsonOk($result['data'], isset($result['message']) ? $result['message'] : 'Logo uploaded successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS upload_logo failed: ' . $e->getMessage());
            return $this->jsonFail($this->safeErrorMessage('Unable to upload logo.', $e), 500);
        }
    }

    public function upload_admin_photo()
    {
        // added this for role and permission //start
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        $permissionError = $this->requireHrmsPermission('settings', 'manage');
        if ($permissionError) {
            return $permissionError;
        }
        // end

        try {
            $context = $this->requireProfileSettingsContext();
            if (!$context['success']) {
                return $this->jsonFail($context['message'], $context['status']);
            }

            $brandId = $context['brand_id'];
            $userId = (int) $context['user_id'];
            $file = $this->request->getFile('profile_photo');

            if (!$file || !$file->isValid()) {
                return $this->jsonFail('Please select a valid profile photo.', 422);
            }

            $folderId = (int) $this->settingsModel->resolveSettingsUploadFolderId($brandId, $userId);
            if ($folderId <= 0) {
                $folderId = $userId > 0 ? $userId : 0;
            }
            $upload = $this->storeImageFile(
                $file,
                'users/' . $folderId . '/hrms/settings/profile-photo',
                'profile'
            );
            if (empty($upload['success'])) {
                return $this->jsonFail(isset($upload['message']) ? $upload['message'] : 'Unable to upload profile photo.', 422);
            }

            $result = $this->settingsModel->saveAdminPhoto($brandId, $userId, $upload['file']);
            if (empty($result['success'])) {
                return $this->jsonFail(isset($result['message']) ? $result['message'] : 'Unable to save profile photo.', 422);
            }

            return $this->jsonOk($result['data'], isset($result['message']) ? $result['message'] : 'Profile photo uploaded successfully.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS upload_admin_photo failed: ' . $e->getMessage());
            return $this->jsonFail($this->safeErrorMessage('Unable to upload profile photo.', $e), 500);
        }
    }

    public function debug_settings_db()
    {
        try {
            $db = HRMS_Database::ci();
            $factorDb = \Config\Database::connect();
            $context = $this->currentHrmsContext();

            return $this->response->setJSON(array(
                'connected_database' => $db->database,
                'brand_count_seen_by_codeigniter' => (int) ($factorDb->query("SELECT COUNT(*) AS total FROM brands WHERE brand_id IS NOT NULL AND brand_id <> ''")->getRowArray()['total'] ?? 0),
                'first_brand_seen_by_codeigniter' => $factorDb->query("SELECT brand_id, name FROM brands WHERE brand_id IS NOT NULL AND brand_id <> '' ORDER BY id ASC LIMIT 1")->getRowArray(),
                'mapped_user_seen_by_codeigniter' => !empty($context['user_id']) ? $db->table('hrms_users')->where('id', (int) $context['user_id'])->get()->getRowArray() : null,
                'resolved_settings_context' => $context,
                'can_update_company' => $this->canUpdateCompanySettings($context),
                'can_update_profile' => $this->canUpdateProfileSettings($context),
                'can_update_preferences' => $this->canUpdatePreferenceSettings($context),
                'can_update_settings' => $this->canUpdateCompanySettings($context),
                'session_user_id' => session()->get('user_id'),
                'session_brand_id' => session()->get('brand_id'),
                'login_user_id' => isset($this->login_user->id) ? $this->login_user->id : null,
                'login_user_email' => isset($this->login_user->email) ? $this->login_user->email : null,
            ));
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    private function requireHrmsContext($allowReadOnly = false)
    {
        $context = $this->currentHrmsContext();

        if (empty($context['brand_id'])) {
            return array('success' => false, 'status' => 422, 'message' => 'Company/brand not found in HRMS database.');
        }

        if (empty($context['user_id']) && !$allowReadOnly) {
            return array('success' => false, 'status' => 422, 'message' => 'Logged-in user is not mapped to an HRMS admin user.');
        }

        return array(
            'success' => true,
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id']),
            'user_id' => (int) $context['user_id'],
            'user_type' => isset($context['user_type']) ? $context['user_type'] : '',
            'role_keys' => isset($context['role_keys']) ? $context['role_keys'] : array(),
            'external_user_id' => isset($context['external_user_id']) ? (int) $context['external_user_id'] : 0,
            'erp_user_id' => isset($context['erp_user_id']) ? (int) $context['erp_user_id'] : 0,
            'erp_can_access' => !empty($context['erp_can_access']) ? 1 : 0,
            'erp_access_level' => isset($context['erp_access_level']) ? (string) $context['erp_access_level'] : '',
            'strict_access_ready' => !empty($context['strict_access_ready']) ? 1 : 0,
        );
    }

    private function requireCompanySettingsContext()
    {
        $context = $this->requireHrmsContext(false);
        if (!$context['success']) {
            return $context;
        }

        if (!$this->canUpdateCompanySettings($context)) {
            return array(
                'success' => false,
                'status' => 403,
                'message' => 'Unable to edit company details. Only brand admin users can update company profile and logo.',
            );
        }

        return $context;
    }

    private function requireProfileSettingsContext()
    {
        $context = $this->requireHrmsContext(false);
        if (!$context['success']) {
            return $context;
        }

        if (!$this->canUpdateProfileSettings($context)) {
            return array(
                'success' => false,
                'status' => 403,
                'message' => 'Unable to update profile. Logged-in user is not mapped to an active HRMS user.',
            );
        }

        return $context;
    }

    private function requirePreferenceSettingsContext()
    {
        $context = $this->requireHrmsContext(false);
        if (!$context['success']) {
            return $context;
        }

        if (!$this->canUpdatePreferenceSettings($context)) {
            return array(
                'success' => false,
                'status' => 403,
                'message' => 'Unable to update preferences. Logged-in user is not mapped to an active HRMS user.',
            );
        }

        return $context;
    }

    /**
     * Backward-compatible alias. Company settings remain admin-only.
     */
    private function requireAdminContext()
    {
        return $this->requireCompanySettingsContext();
    }

    private function currentHrmsContext()
    {
        $context = $this->getHrmsContext();

        return array(
            'user_id' => (int) ($context['user_id'] ?? 0),
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? ''),
            'user_type' => (string) ($context['user_type'] ?? ''),
            'role_keys' => is_array($context['role_keys'] ?? null) ? $context['role_keys'] : array(),
            'external_user_id' => (int) ($context['external_user_id'] ?? 0),
            'erp_user_id' => (int) ($context['erp_user_id'] ?? 0),
            'erp_can_access' => !empty($context['erp_can_access']) ? 1 : 0,
            'erp_access_level' => (string) ($context['erp_access_level'] ?? ''),
            'erp_context' => is_array($context['erp_context'] ?? null) ? $context['erp_context'] : array(),
            'strict_access_ready' => !empty($context['erp_can_access']) && !empty($context['user_id']) && !empty($context['brand_id']),
        );
    }

    private function activeUserBaseQuery($db)
    {
        $builder = $db->table('hrms_users')->select('id, brand_id, user_type');

        if ($this->tableHasColumn('hrms_users', 'status')) {
            $builder->where('status', 'active');
        }

        return $builder;
    }

    private function currentMainUserId()
    {
        if (isset($this->login_user) && isset($this->login_user->id) && (int) $this->login_user->id > 0) {
            return (int) $this->login_user->id;
        }

        foreach (array('user_id', 'login_user_id', 'id') as $key) {
            if (session()->get($key)) {
                return (int) session()->get($key);
            }
        }

        return 0;
    }

    private function currentLoginEmail()
    {
        if (isset($this->login_user)) {
            foreach (array('email', 'work_email', 'external_email') as $property) {
                if (isset($this->login_user->{$property}) && trim((string) $this->login_user->{$property}) !== '') {
                    return trim((string) $this->login_user->{$property});
                }
            }
        }

        foreach (array('email', 'user_email', 'login_email') as $key) {
            if (session()->get($key)) {
                return trim((string) session()->get($key));
            }
        }

        return '';
    }

    private function candidateBrandId()
    {
        if (isset($this->login_user)) {
            foreach (array('brand_id', 'company_id') as $property) {
                if (isset($this->login_user->{$property}) && (int) $this->login_user->{$property} > 0) {
                    return (int) $this->login_user->{$property};
                }
            }
        }

        foreach (array('brand_id', 'company_id', 'hrms_brand_id') as $key) {
            if (session()->get($key)) {
                return (int) session()->get($key);
            }
        }

        return 0;
    }

    private function canUpdateCompanySettings($context)
    {
        if (!$this->hasHrmsPermission('settings.manage')) {
            return false;
        }

        return $this->isHrmsBrandAdminContext(is_array($context) ? $context : array());
    }

    private function canUpdateProfileSettings($context)
    {
        // added this for role and permission //start
        return !empty($context['brand_id']) && !empty($context['user_id']) && $this->hasHrmsPermission('settings.manage');
        // end
    }

    private function canUpdatePreferenceSettings($context)
    {
        // added this for role and permission //start
        return !empty($context['brand_id']) && !empty($context['user_id']) && $this->hasHrmsPermission('settings.manage');
        // end
    }

    /**
     * Backward-compatible alias. Older code uses this for company-level edit access.
     */
    private function canUpdateSettings($context)
    {
        return $this->canUpdateCompanySettings($context);
    }

    private function roleKeysForUser($userId, $brandId)
    {
        if (!$this->tableHasColumn('hrms_user_roles', 'role_id') || !$this->tableHasColumn('hrms_roles', 'role_key')) {
            return array();
        }

        try {
            $db = HRMS_Database::ci();
            $rows = $db->table('hrms_user_roles ur')
                ->select('r.role_key')
                ->join('hrms_roles r', 'r.id = ur.role_id', 'inner')
                ->where('ur.user_id', (int) $userId)
                ->where('ur.brand_id', \App\Services\HRMS\FactorOrganizationKey::id($brandId))
                ->where('ur.status', 'active')
                ->where('r.status', 'active')
                ->get()
                ->getResultArray();

            $keys = array();
            foreach ($rows as $row) {
                if (!empty($row['role_key'])) {
                    $keys[] = (string) $row['role_key'];
                }
            }

            return array_values(array_unique($keys));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS roleKeysForUser failed: ' . $e->getMessage());
            return array();
        }
    }

    private function brandExists($brandId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '') {
            return false;
        }

        $db = \Config\Database::connect();
        $row = $db->query(
            "SELECT brand_id FROM brands WHERE brand_id = ? AND status = 'active' LIMIT 1",
            array($brandId)
        )->getRowArray();

        return !empty($row['brand_id']);
    }

    private function tableHasColumn($table, $column)
    {
        static $cache = array();
        $key = $table . '.' . $column;

        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        try {
            $db = HRMS_Database::ci();
            $fields = $db->getFieldNames($table);
            $cache[$key] = in_array($column, $fields, true);
        } catch (\Throwable $e) {
            $cache[$key] = false;
        }

        return $cache[$key];
    }

    /**
     * Store company logo under files/ControlCenter/brands/logos (same as Control Center)
     * and sync Factor brands.brandlogo so HRMS shell resolves the same path.
     *
     * @param \CodeIgniter\HTTP\Files\UploadedFile $file
     * @param string $brandId
     * @return array{success:bool,message?:string,file?:array}
     */
    private function storeBrandLogoViaControlCenter($file, $brandId): array
    {
        if (!$file || !$file->isValid()) {
            return $this->uploadError('Please select a valid image file.');
        }

        helper('control_center');

        if (!function_exists('control_center_store_brand_logo')) {
            return $this->uploadError('Brand logo storage helper is unavailable.');
        }

        if (function_exists('control_center_ensure_upload_dir')) {
            $logoDir = control_center_ensure_upload_dir('brands/logos');
            if ($logoDir === '') {
                $detail = function_exists('control_center_upload_last_error')
                    ? control_center_upload_last_error()
                    : '';
                return $this->uploadError(
                    $detail !== ''
                        ? $detail
                        : 'Logo folder is not writable. Create files/ControlCenter/brands/logos under the web root.'
                );
            }
        }

        $oldLogo = '';
        $brandKey = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        try {
            $profile = (new \App\Services\HRMS\Authorization\FactorApiV1Client())
                ->brandProfile($this->getHrmsFactorUserId(), $brandKey);
            $oldLogo = trim((string) ($profile['logo_path'] ?? ''));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS brand logo Factor read failed: ' . $e->getMessage());
        }

        $originalName = (string) $file->getClientName();
        $sizeBytes = (int) $file->getSize();
        $mime = method_exists($file, 'getClientMimeType')
            ? (string) $file->getClientMimeType()
            : (string) $file->getMimeType();
        $tmpName = $file->getTempName();
        $imageInfo = @getimagesize($tmpName);
        if (is_array($imageInfo) && !empty($imageInfo['mime'])) {
            $mime = (string) $imageInfo['mime'];
        }
        if ($mime === '') {
            $mime = 'image/png';
        }

        $stored = control_center_store_brand_logo(array(
            'name' => $originalName,
            'type' => $mime,
            'tmp_name' => $tmpName,
            'error' => $file->getError(),
            'size' => $sizeBytes,
        ));

        if ($stored === '') {
            $detail = function_exists('control_center_upload_last_error')
                ? control_center_upload_last_error()
                : '';
            return $this->uploadError(
                $detail !== ''
                    ? ('Logo upload failed: ' . $detail)
                    : 'Logo upload failed. Use JPG/PNG/WEBP/GIF and ensure files/ControlCenter/brands/logos is writable.'
            );
        }

        $path = function_exists('control_center_normalize_logo_path')
            ? control_center_normalize_logo_path($stored)
            : $stored;
        if ($path === '') {
            $path = $stored;
        }

        if ($oldLogo !== '' && $oldLogo !== $path && function_exists('control_center_delete_upload')) {
            control_center_delete_upload($oldLogo);
        }

        $this->syncFactorBrandLogoPath($brandId, $path);

        return array(
            'success' => true,
            'file' => array(
                'path' => $path,
                'original_name' => $originalName,
                'mime_type' => $mime,
                'size_bytes' => $sizeBytes,
            ),
        );
    }

    /**
     * Keep Factor brands.brandlogo in sync with Control Center / HRMS logo uploads.
     */
    private function syncFactorBrandLogoPath($brandId, string $path): void
    {
        $brandKey = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $path = trim(str_replace('\\', '/', $path));
        if ($brandKey === '' || $path === '' || strpos($path, '..') !== false) {
            return;
        }

        try {
            $saved = (new \App\Services\HRMS\Authorization\FactorApiV1Client())
                ->saveBrandLogo($this->getHrmsFactorUserId(), $brandKey, $path);
            if (!$saved) {
                log_message('error', 'HRMS Factor brandlogo sync was not accepted.');
            }
        } catch (\Throwable $e) {
            log_message('error', 'HRMS Factor brandlogo sync failed: ' . $e->getMessage());
        }
    }

    private function storeImageFile($file, $relativeFolder, $prefix)
    {
        if (!$file || !$file->isValid()) {
            return $this->uploadError('Please select a valid image file.');
        }

        if ($file->getSize() <= 0 || $file->getSize() > $this->maxUploadBytes) {
            return $this->uploadError('Image must be less than 2 MB.');
        }

        $imageInfo = @getimagesize($file->getTempName());
        if ($imageInfo === false || empty($imageInfo['mime'])) {
            return $this->uploadError('Uploaded file is not a valid image.');
        }

        $mime = $imageInfo['mime'];
        if (!isset($this->allowedImageTypes[$mime])) {
            return $this->uploadError('Only JPG, PNG, and WEBP images are allowed.');
        }

        $width = isset($imageInfo[0]) ? (int) $imageInfo[0] : 0;
        $height = isset($imageInfo[1]) ? (int) $imageInfo[1] : 0;

        if ($width < 80 || $height < 80) {
            return $this->uploadError('Image is too small. Minimum size is 80x80 pixels.');
        }

        if ($width > 4000 || $height > 4000) {
            return $this->uploadError('Image is too large. Maximum size is 4000x4000 pixels.');
        }

        $relativeFolder = trim(str_replace('\\', '/', (string) $relativeFolder), '/');
        $relativeFolder = preg_replace('#/+#', '/', $relativeFolder);
        if ($relativeFolder === '' || strpos($relativeFolder, '..') !== false) {
            return $this->uploadError('Invalid upload folder.');
        }
        // Accept legacy files/... callers and normalize to storage keys.
        if (strpos($relativeFolder, 'files/') === 0) {
            $relativeFolder = substr($relativeFolder, strlen('files/'));
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) $prefix);
        $safePrefix = $safePrefix !== '' ? $safePrefix : 'image';

        $storage = new \App\Services\HRMS\HRMSStorageService();
        try {
            $absoluteFolder = $storage->ensureDirectory($relativeFolder);
        } catch (\Throwable $e) {
            return $this->uploadError($e->getMessage());
        }

        $extension = $this->allowedImageTypes[$mime];
        $fileName = $safePrefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(8)) . '.' . $extension;

        try {
            $file->move($absoluteFolder, $fileName, true);
        } catch (\Throwable $e) {
            log_message('error', 'HRMS image upload move failed: ' . $e->getMessage() . ' folder=' . $absoluteFolder);
            return $this->uploadError('Unable to upload image file: ' . $e->getMessage());
        }

        $relativePath = $storage->publicUrlPath($relativeFolder . '/' . $fileName);

        return array(
            'success' => true,
            'file' => array(
                'path' => $relativePath,
                'original_name' => $file->getClientName(),
                'mime_type' => $mime,
                'size_bytes' => (int) $file->getSize(),
            ),
        );
    }

    /**
     * Parent of HRMS storage root (DOCUMENT_ROOT-equivalent) for legacy path joins.
     */
    private function publicUploadRoot(): string
    {
        return rtrim(str_replace('\\', '/', dirname((new \App\Services\HRMS\HRMSStorageService())->root())), '/') . '/';
    }

    /**
     * Create and verify a writable upload directory under the public root.
     */
    private function ensureUploadDirectory(string $absoluteFolder): array
    {
        $folder = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $absoluteFolder), DIRECTORY_SEPARATOR);

        if (!is_dir($folder)) {
            if (!@mkdir($folder, 0775, true) && !is_dir($folder)) {
                log_message('error', 'HRMS settings upload mkdir failed. absolute=' . $folder);
                return array(
                    'success' => false,
                    'message' => 'Unable to create HRMS storage directory: ' . $folder,
                );
            }
        }

        if (!is_dir($folder) || !is_writable($folder)) {
            log_message('error', 'HRMS settings upload directory not writable. absolute=' . $folder);
            return array(
                'success' => false,
                'message' => 'HRMS storage directory is not writable: ' . $folder,
            );
        }

        return array('success' => true);
    }

    private function uploadError($message)
    {
        return array('success' => false, 'message' => $message);
    }

    private function jsonOk($data = null, $message = 'OK')
    {
        $payload = array('success' => true, 'message' => $message);
        if ($data !== null) {
            $payload['data'] = $data;
        }
        $this->attachCsrf($payload);
        return $this->response->setJSON($payload);
    }

    private function jsonFail($message, $status = 422)
    {
        $payload = array('success' => false, 'message' => $message);
        $this->attachCsrf($payload);
        return $this->response->setStatusCode((int) $status)->setJSON($payload);
    }

    private function attachCsrf(&$payload)
    {
        if (function_exists('csrf_token') && function_exists('csrf_hash')) {
            $payload['csrf_name'] = csrf_token();
            $payload['csrf_hash'] = csrf_hash();
            $payload['csrf'] = array('name' => csrf_token(), 'hash' => csrf_hash());
        }
    }

    private function safeErrorMessage($fallback, \Throwable $e)
    {
        if (defined('ENVIRONMENT') && ENVIRONMENT !== 'production') {
            return $fallback . ' ' . $e->getMessage();
        }
        return $fallback;
    }
}
