<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsSettingsModel;

/**
 * Dedicated Settings controller.
 *
 * Settings is the single place for DMS permissions/access configuration.
 * Editing permissions is intentionally admin-only; non-admin users may view
 * settings only if their role has settings view access.
 * PHP 7.4.33 compatible.
 */
class DmsSettingsController extends DmsBaseController
{
    /** @var DmsSettingsModel */
    protected $settingsModel;

    protected function settingsModel()
    {
        if (!$this->settingsModel) {
            $this->settingsModel = new DmsSettingsModel();
        }
        return $this->settingsModel;
    }

    public function index()
    {
        $denied = $this->requireDmsPermission('dms.settings.view', 'settings_view');
        if ($denied !== null) { return $denied; }

        $ctx = $this->userContext();
        $role = strtolower((string) ($ctx['role_key'] ?? $ctx['role'] ?? ''));
        $isAdmin = $this->isDmsAdminRole($role) || !empty($ctx['is_admin']);

        $settingsData = $this->settingsModel()->getPageData($this->collectFilters());
        $viewData = array(
            'page_slug' => 'settings',
            'page_title' => 'Settings',
            'module_group' => 'Settings',
            'user_context' => $ctx,
            'is_dms_admin' => $isAdmin,
            'can_manage_permissions' => $isAdmin,
            'settings_page_data' => $settingsData,
            'ocr_runtime' => class_exists('\\Config\\DmsProcessing')
                ? \Config\DmsProcessing::runtimeStatus()
                : array(),
        );
        $viewData['demo'] = $this->dmsUiDataService()->mergeControllerPageData(
            $this->contextualDemoData(),
            $viewData,
            $ctx
        );
        return $this->renderPagePartial('dms/pages/settings', $viewData);
    }

    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.view', 'settings_data');
            if ($denied !== null) { return $denied; }
            $data = $this->settingsModel()->getPageData($this->collectFilters());
            $ctx = $this->userContext();
            $data['user_context'] = $ctx;
            $data['is_dms_admin'] = $this->isDmsAdminRole(strtolower((string) ($ctx['role'] ?? '')));
            $data['can_manage_permissions'] = $data['is_dms_admin'];
            return $this->jsonSuccess($data, 200, 'Settings data loaded.');
        });
    }

    public function stats()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.view', 'settings_stats');
            if ($denied !== null) { return $denied; }
            $data = $this->settingsModel()->getStatsOnly($this->collectFilters());
            return $this->jsonSuccess($data, 200, 'Settings stats loaded.');
        });
    }

    /**
     * Lightweight OCR/runtime status for Settings → OCR (does not require Processing Monitor).
     */
    public function ocrRuntime()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.settings.view', 'settings_ocr_runtime');
            if ($denied !== null) { return $denied; }
            $runtime = class_exists('\\Config\\DmsProcessing')
                ? \Config\DmsProcessing::runtimeStatus()
                : array(
                    'ocr_enabled' => false,
                    'ocr_ready' => false,
                    'install_hint' => 'Processing config not available.',
                );
            return $this->jsonSuccess(array('runtime' => $runtime), 200, 'OCR runtime loaded.');
        });
    }

    protected function collectFilters()
    {
        return array(
            'search' => trim((string) $this->request->getGet('search')),
            'scope' => trim((string) $this->request->getGet('scope')),
            'status' => trim((string) $this->request->getGet('status')),
        );
    }
}
