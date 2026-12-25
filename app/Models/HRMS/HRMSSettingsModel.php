<?php

namespace App\Models\HRMS;

use CodeIgniter\Model;
use Config\HRMS_Database;

/**
 * HRMS_SettingsModel
 *
 * Production-ready DB model for HRMS Settings.
 * Saves company settings, admin profile, image paths, preferences, sound settings,
 * and writes audit logs without breaking the main flow.
 *
 * PHP 7.4.33 compatible.
 */
class HRMSSettingsModel extends Model
{
    protected $db;

    private $allowedDateFormats = array(
        'MMM DD, YYYY',
        'DD MMM YYYY',
        'YYYY-MM-DD',
        'DD/MM/YYYY',
        'MM/DD/YYYY',
    );

    private $allowedSoundThemes = array('default', 'soft', 'chime', 'click', 'none');

    private $maxLengths = array(
        'name'        => 150,
        'legal_name'  => 180,
        'email'       => 150,
        'phone'       => 40,
        'website'     => 255,
        'industry'    => 150,
        'size'        => 100,
        'address'     => 2000,
        'timezone'    => 100,
        'date_format' => 50,
        'sound_theme' => 30,
    );

    public function __construct()
    {
        parent::__construct();
        $this->db = HRMS_Database::ci();
    }

    public function getSettingsPayload($brandId, $userId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        $brand = $this->db->table('' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.brands')
            ->where('brand_id', $brandId)
            ->get()
            ->getRowArray();

        $user = $this->resolveUser($brandId, $userId);

        if (!$brand) {
            $brand = $this->emptyBrand($brandId);
        }

        if (!$user) {
            $user = $this->emptyUser($userId);
        }

        $effectiveUserId = (int) ($user['id'] ?? $userId);

        $settings = $this->ensureBrandSettings($brandId, $effectiveUserId);
        $userSettings = $this->ensureUserSettings($effectiveUserId, $brandId);

        return array(
            'company'  => $this->buildCompanyPayload($brand, $settings),
            'admin'    => $this->buildAdminPayload($user, $userSettings, $effectiveUserId),
            'settings' => $this->buildSettingsPayload($settings),
        );
    }

    public function saveCompany($brandId, $userId, array $input)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        $brand = $this->db->table('' . \App\Services\HRMS\Authorization\FactorSchema::name() . '.brands')
            ->where('brand_id', $brandId)
            ->get()
            ->getRowArray();

        if (!$brand) {
            return $this->fail('Company/brand record was not found.');
        }

        $this->ensureBrandSettings($brandId, $userId);
        $old = $this->getSettingsPayload($brandId, $userId);

        $name      = $this->clean($input['name']       ?? '', 'name');
        $legalName = $this->clean($input['legal_name'] ?? '', 'legal_name');
        $email     = $this->clean($input['email']      ?? '', 'email');
        $phone     = $this->clean($input['phone']      ?? '', 'phone');

        if ($name === '') {
            return $this->fail('Company name is required.');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Please enter a valid company email address.');
        }

        $this->db->transBegin();

        $this->db->table('hrms_brand_settings')
            ->where('brand_id', $brandId)
            ->update(array(
                'address'            => $this->clean($input['address']  ?? '', 'address'),
                'updated_by_user_id' => $userId,
                'updated_at'         => $this->now(),
            ));

        if ($this->db->transStatus() === false) {
            return $this->rollbackWithLog('settings.company.save.failed', $brandId);
        }

        $this->db->transCommit();

        $new = $this->getSettingsPayload($brandId, $userId);
        $this->audit($brandId, $userId, 'settings.company.updated', 'hrms_brand_settings', $brandId, $old['company'], $new['company']);

        return $this->ok('Company details saved successfully.', $new);
    }

    public function saveAdminProfile($brandId, $userId, array $input)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        $user = $this->resolveUser($brandId, $userId);
        if (!$user) {
            return $this->fail('Admin user was not found for this company.');
        }

        $effectiveUserId = (int) $user['id'];

        $this->ensureUserSettings($effectiveUserId, $brandId);
        $old = $this->getSettingsPayload($brandId, $effectiveUserId);

        $firstName   = $this->clean($input['first_name']   ?? '', 'name');
        $lastName    = $this->clean($input['last_name']    ?? '', 'name');
        $displayName = $this->clean($input['display_name'] ?? '', 'name');
        $email       = $this->clean($input['work_email']   ?? '', 'email');
        $mobile      = $this->clean($input['mobile']       ?? '', 'phone');

        if ($displayName === '') {
            $displayName = trim($firstName . ' ' . $lastName);
        }

        if ($displayName === '') {
            return $this->fail('Admin display name is required.');
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->fail('Please enter a valid admin email address.');
        }

        $this->db->transBegin();

        $this->db->table('hrms_users')
            ->where('id', $effectiveUserId)
            ->where('brand_id', $brandId)
            ->update(array(
                'first_name'   => $firstName,
                'last_name'    => $lastName,
                'display_name' => $displayName,
                'work_email'   => $email,
                'external_email' => $email,
                'mobile'       => $mobile,
                'updated_at'   => $this->now(),
            ));

        if ($this->db->transStatus() === false) {
            return $this->rollbackWithLog('settings.admin.save.failed', $brandId);
        }

        $this->db->transCommit();

        $new = $this->getSettingsPayload($brandId, $effectiveUserId);
        $this->audit($brandId, $effectiveUserId, 'settings.admin.updated', 'hrms_users', $effectiveUserId, $old['admin'], $new['admin']);

        return $this->ok('Admin profile saved successfully.', $new);
    }

    public function saveGeneral($brandId, $userId, array $input)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        $this->ensureBrandSettings($brandId, $userId);
        $old = $this->getSettingsPayload($brandId, $userId);

        $theme = (($input['theme'] ?? '') === 'dark') ? 'dark' : 'light';
        $languageCode = $this->resolveLanguageCode($input['language_code'] ?? 'en-US');
        $timezone = $this->resolveTimezone($input['timezone'] ?? 'Asia/Kolkata');

        $dateFormat = in_array($input['date_format'] ?? '', $this->allowedDateFormats, true)
            ? $input['date_format']
            : 'MMM DD, YYYY';

        $soundTheme = in_array($input['sound_theme'] ?? '', $this->allowedSoundThemes, true)
            ? $input['sound_theme']
            : 'default';

        $this->db->transBegin();

        $this->db->table('hrms_brand_settings')
            ->where('brand_id', $brandId)
            ->update(array(
                'theme_mode'                   => $theme,
                'language_code'                => $languageCode,
                'language_label'               => $this->languageLabel($languageCode),
                'timezone'                     => $timezone,
                'date_format'                  => $dateFormat,
                'notifications_enabled'        => empty($input['notifications'])        ? 0 : 1,
                'email_notifications_enabled'  => empty($input['email_notifications'])  ? 0 : 1,
                'system_notifications_enabled' => empty($input['system_notifications']) ? 0 : 1,
                'weekly_reports_enabled'       => empty($input['weekly_reports'])       ? 0 : 1,
                'sound_alerts_enabled'         => empty($input['sound_alerts'])         ? 0 : 1,
                'sound_theme'                  => $soundTheme,
                'updated_by_user_id'           => $userId,
                'updated_at'                   => $this->now(),
            ));

        if ($this->db->transStatus() === false) {
            return $this->rollbackWithLog('settings.general.save.failed', $brandId);
        }

        $this->db->transCommit();

        $new = $this->getSettingsPayload($brandId, $userId);
        $this->audit($brandId, $userId, 'settings.general.updated', 'hrms_brand_settings', $brandId, $old['settings'], $new['settings']);

        return $this->ok('General settings saved successfully.', $new);
    }

    public function saveCompanyLogo($brandId, $userId, array $file)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        $this->ensureBrandSettings($brandId, $userId);

        $this->db->transBegin();

        $this->db->table('hrms_brand_settings')
            ->where('brand_id', $brandId)
            ->update(array(
                'logo_path'          => $file['path'],
                'logo_original_name' => $file['original_name'],
                'logo_mime_type'     => $file['mime_type'],
                'logo_size_bytes'    => (int) $file['size_bytes'],
                'updated_by_user_id' => $userId,
                'updated_at'         => $this->now(),
            ));

        if ($this->db->transStatus() === false) {
            return $this->rollbackWithLog('settings.company.logo.save.failed', $brandId);
        }

        $this->db->transCommit();

        $this->audit($brandId, $userId, 'settings.company.logo.updated', 'hrms_brand_settings', $brandId, null, $file);

        return $this->ok('Company logo uploaded successfully.', $this->getSettingsPayload($brandId, $userId));
    }

    public function saveAdminPhoto($brandId, $userId, array $file)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        $user = $this->resolveUser($brandId, $userId);
        if (!$user) {
            return $this->fail('Admin user was not found for this company.');
        }

        $effectiveUserId = (int) $user['id'];

        $this->ensureUserSettings($effectiveUserId, $brandId);

        $this->db->transBegin();

        $this->db->table('hrms_user_settings')
            ->where('user_id', $effectiveUserId)
            ->where('brand_id', $brandId)
            ->update(array(
                'profile_photo_path'          => $file['path'],
                'profile_photo_original_name' => $file['original_name'],
                'profile_photo_mime_type'     => $file['mime_type'],
                'profile_photo_size_bytes'    => (int) $file['size_bytes'],
                'updated_at'                  => $this->now(),
            ));

        if ($this->db->transStatus() === false) {
            return $this->rollbackWithLog('settings.admin.photo.save.failed', $brandId);
        }

        $this->db->transCommit();

        $this->audit($brandId, $effectiveUserId, 'settings.admin.photo.updated', 'hrms_user_settings', $effectiveUserId, null, $file);

        return $this->ok('Admin profile photo uploaded successfully.', $this->getSettingsPayload($brandId, $effectiveUserId));
    }

    private function buildCompanyPayload(array $brand, array $settings)
    {
        $name = $brand['name'] ?? '';
        $letter = strtoupper(substr(trim($name), 0, 1));
        if ($letter === '') {
            $letter = 'C';
        }

        // Prefer Factor / Control Center brandlogo, then HRMS-local settings path.
        $logoPath = $this->resolveCompanyLogoPath(
            (string) ($brand['brandlogo'] ?? ''),
            (string) ($brand['img_path'] ?? ''),
            (string) ($settings['logo_path'] ?? '')
        );

        return array(
            'name'       => $name,
            'legal_name' => $brand['legal_name'] ?? '',
            'brand_code' => $brand['brand_id'] ?? '',
            'email'      => $brand['contact_email'] ?? '',
            'phone'      => $brand['phone'] ?? '',
            'website'    => $settings['website'] ?? '',
            'industry'   => $settings['industry'] ?? '',
            'size'       => $settings['company_size'] ?? '',
            'address'    => $settings['address'] ?? '',
            'logo_text'  => $letter,
            'logo_path'  => $logoPath,
            'logo_url'   => $logoPath !== '' ? (rtrim(base_url(), '/') . '/' . ltrim($logoPath, '/')) : '',
        );
    }

    /**
     * Resolve company logo relative path from Factor brandlogo / img_path / HRMS settings.
     */
    private function resolveCompanyLogoPath(string $brandlogo, string $imgPath, string $settingsPath): string
    {
        foreach (array($brandlogo, $imgPath, $settingsPath) as $raw) {
            $raw = trim(str_replace('\\', '/', $raw));
            if ($raw === '') {
                continue;
            }
            if (preg_match('#^https?://#i', $raw)) {
                $urlPath = parse_url($raw, PHP_URL_PATH);
                $raw = is_string($urlPath) ? ltrim($urlPath, '/') : '';
            }
            $raw = ltrim($raw, '/');
            if ($raw === '' || strpos($raw, '..') !== false) {
                continue;
            }

            $candidates = array();
            $normalized = $this->normalizePublicAssetPath($raw);
            if ($normalized !== '') {
                $candidates[] = $normalized;
            }
            if (stripos($raw, 'ControlCenter/') === 0) {
                $candidates[] = 'files/' . $raw;
                $candidates[] = $raw;
            } elseif (preg_match('/^[A-Za-z0-9._-]+$/', $raw) && preg_match('/\.(png|jpe?g|gif|webp|svg)$/i', $raw)) {
                $candidates[] = 'files/ControlCenter/brands/logos/' . $raw;
                $candidates[] = 'files/brand_logo/' . $raw;
            }

            foreach ($candidates as $candidate) {
                $existing = $this->existingPublicAssetPath($candidate);
                if ($existing !== '') {
                    return $existing;
                }
            }
        }

        return '';
    }

    private function buildAdminPayload(array $user, array $userSettings, $fallbackUserId)
    {
        $displayName = $user['display_name'] ?? '';
        $letter = strtoupper(substr(trim($displayName), 0, 1));
        if ($letter === '') {
            $letter = 'A';
        }

        return array(
            'id'                 => (int) ($user['id'] ?? $fallbackUserId),
            'first_name'         => $user['first_name'] ?? '',
            'last_name'          => $user['last_name'] ?? '',
            'display_name'       => $displayName,
            'work_email'         => $user['work_email'] ?? '',
            'mobile'             => $user['mobile'] ?? '',
            'role_label'         => $this->adminRoleLabel($user['user_type'] ?? 'brand_admin'),
            'photo_text'         => $letter,
            'profile_photo_path' => $this->existingPublicAssetPath($userSettings['profile_photo_path'] ?? ''),
            'profile_photo_url'  => $this->publicAssetUrl($userSettings['profile_photo_path'] ?? ''),
        );
    }

    /**
     * Keep only relative public paths (uploads/... or files/...).
     */
    private function normalizePublicAssetPath($path)
    {
        $path = trim(str_replace('\\', '/', (string) $path));
        if ($path === '') {
            return '';
        }

        if (preg_match('#^https?://#i', $path)) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($urlPath) ? $urlPath : '';
        }

        $path = ltrim($path, '/');
        if (strpos($path, 'public/') === 0) {
            $path = substr($path, strlen('public/'));
        }

        if (strpos($path, 'uploads/') !== 0 && strpos($path, 'files/') !== 0) {
            return '';
        }

        if (strpos($path, '..') !== false) {
            return '';
        }

        return $path;
    }

    private function existingPublicAssetPath($path): string
    {
        try {
            return (new \App\Services\HRMS\HRMSStorageService())->existingPublicPath((string) $path);
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function publicAssetUrl($path)
    {
        $relative = $this->existingPublicAssetPath($path);
        if ($relative === '') {
            return '';
        }

        return rtrim(base_url(), '/') . '/' . $relative;
    }

    private function buildSettingsPayload(array $settings)
    {
        return array(
            'theme'                => $settings['theme_mode'] ?? 'light',
            'language_code'        => $settings['language_code'] ?? 'en-US',
            'language'             => $settings['language_label'] ?? 'English (US)',
            'timezone'             => $settings['timezone'] ?? 'Asia/Kolkata',
            'date_format'          => $settings['date_format'] ?? 'MMM DD, YYYY',
            'notifications'        => (int) ($settings['notifications_enabled'] ?? 1) === 1,
            'email_notifications'  => (int) ($settings['email_notifications_enabled'] ?? 1) === 1,
            'system_notifications' => (int) ($settings['system_notifications_enabled'] ?? 1) === 1,
            'weekly_reports'       => (int) ($settings['weekly_reports_enabled'] ?? 1) === 1,
            'sound_alerts'         => (int) ($settings['sound_alerts_enabled'] ?? 1) === 1,
            'sound_theme'          => $settings['sound_theme'] ?? 'default',
        );
    }

    private function ensureBrandSettings($brandId, $userId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        $row = $this->db->table('hrms_brand_settings')
            ->where('brand_id', $brandId)
            ->get()
            ->getRowArray();

        if ($row) {
            return $row;
        }

        $this->db->table('hrms_brand_settings')->insert(array(
            'brand_id' => $brandId,
            'sound_alerts_enabled' => 1,
            'sound_theme' => 'default',
            'created_by_user_id' => $userId,
            'created_at' => $this->now(),
        ));

        return $this->db->table('hrms_brand_settings')
            ->where('brand_id', $brandId)
            ->get()
            ->getRowArray() ?: array();
    }

    private function ensureUserSettings($userId, $brandId)
    {
        $userId  = (int) $userId;
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);

        $row = $this->db->table('hrms_user_settings')
            ->where('user_id', $userId)
            ->where('brand_id', $brandId)
            ->get()
            ->getRowArray();

        if ($row) {
            return $row;
        }

        $this->db->table('hrms_user_settings')->insert(array(
            'user_id' => $userId,
            'brand_id' => $brandId,
            'created_at' => $this->now(),
        ));

        return $this->db->table('hrms_user_settings')
            ->where('user_id', $userId)
            ->where('brand_id', $brandId)
            ->get()
            ->getRowArray() ?: array();
    }

    /**
     * Folder id for Settings profile photo under files/users/{id}/...
     * Prefer factor_user_id, then external_user_id, then HRMS user id.
     * Does not block when factor_user_id is missing.
     */
    public function resolveSettingsUploadFolderId($brandId, $userId)
    {
        $user = $this->resolveUser($brandId, $userId);
        if (!$user) {
            $fallback = (int) $userId;
            return $fallback > 0 ? $fallback : 0;
        }

        $factorUserId = (int) ($user['factor_user_id'] ?? 0);
        if ($factorUserId > 0) {
            return $factorUserId;
        }

        $externalUserId = (int) ($user['external_user_id'] ?? 0);
        if ($externalUserId > 0) {
            return $externalUserId;
        }

        $hrmsUserId = (int) ($user['id'] ?? 0);
        return $hrmsUserId > 0 ? $hrmsUserId : (int) $userId;
    }

    private function resolveUser($brandId, $userId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId  = (int) $userId;

        if ($userId > 0) {
            $user = $this->db->table('hrms_users')
                ->where('id', $userId)
                ->where('brand_id', $brandId)
                ->get()
                ->getRowArray();

            if ($user) {
                return $user;
            }
        }

        return $this->db->table('hrms_users')
            ->where('brand_id', $brandId)
            ->where('user_type', 'brand_admin')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray() ?: null;
    }

    private function resolveTimezone($tz)
    {
        $tz = (string) $tz;
        return in_array($tz, timezone_identifiers_list(), true) ? $tz : 'Asia/Kolkata';
    }

    private function resolveLanguageCode($code)
    {
        $code = (string) $code;
        $allowed = array('en-US', 'en-IN', 'hi-IN', 'en-GB', 'es-ES', 'fr-FR', 'de-DE');
        return in_array($code, $allowed, true) ? $code : 'en-US';
    }

    private function languageLabel($code)
    {
        $labels = array(
            'en-US' => 'English (US)',
            'en-IN' => 'English (IN)',
            'en-GB' => 'English (UK)',
            'hi-IN' => 'Hindi',
            'es-ES' => 'Español',
            'fr-FR' => 'Français',
            'de-DE' => 'Deutsch',
        );

        return $labels[$code] ?? 'English (US)';
    }

    private function adminRoleLabel($type)
    {
        $labels = array(
            'brand_admin' => 'Company Admin',
            'admin'       => 'Admin',
            'hr'          => 'HR Manager',
            'manager'     => 'Manager',
            'employee'    => 'Employee',
        );

        return $labels[$type] ?? 'Admin';
    }

    private function clean($value, $field)
    {
        $max = $this->maxLengths[$field] ?? 255;
        $value = strip_tags(trim((string) $value));
        return function_exists('mb_substr') ? mb_substr($value, 0, $max) : substr($value, 0, $max);
    }

    private function now()
    {
        return date('Y-m-d H:i:s');
    }

    private function emptyBrand($brandId)
    {
        return array(
            'id' => \App\Services\HRMS\FactorOrganizationKey::id($brandId),
            'brand_name' => '',
            'legal_name' => '',
            'brand_code' => '',
            'email' => '',
            'phone' => '',
        );
    }

    private function emptyUser($userId)
    {
        return array(
            'id' => (int) $userId,
            'first_name' => '',
            'last_name' => '',
            'display_name' => '',
            'work_email' => '',
            'mobile' => '',
            'user_type' => 'brand_admin',
        );
    }

    private function ok($message, array $payload)
    {
        return array('success' => true, 'message' => $message, 'data' => $payload);
    }

    private function fail($message)
    {
        return array('success' => false, 'message' => $message);
    }

    private function rollbackWithLog($context, $brandId)
    {
        $dbError = $this->db->error();

        log_message('error', 'HRMS ' . $context . ' brand=' . \App\Services\HRMS\FactorOrganizationKey::id($brandId) . ' db_error=' . json_encode($dbError));

        $this->db->transRollback();

        $message = 'Unable to save changes. Please try again.';

        if (defined('ENVIRONMENT') && ENVIRONMENT !== 'production' && !empty($dbError['message'])) {
            $message .= ' [DB: ' . $dbError['message'] . ']';
        }

        return $this->fail($message);
    }

    private function audit($brandId, $userId, $actionKey, $table, $recordId, $oldData, $newData)
    {
        try {
            $request = service('request');

            $this->db->table('hrms_audit_logs')->insert(array(
                'brand_id'     => \App\Services\HRMS\FactorOrganizationKey::id($brandId),
                'branch_id'    => null,
                'user_id'      => $userId ?: null,
                'action_key'   => $actionKey,
                'module_key'   => 'settings',
                'record_table' => $table,
                'record_id'    => (int) $recordId,
                'old_data'     => $oldData === null ? null : json_encode($oldData),
                'new_data'     => $newData === null ? null : json_encode($newData),
                'ip_address'   => $request ? $request->getIPAddress() : null,
                'user_agent'   => $request ? (string) $request->getUserAgent() : null,
                'created_at'   => $this->now(),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'HRMS settings audit insert failed: ' . $e->getMessage());
        }
    }
}
