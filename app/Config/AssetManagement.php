<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/** Asset Management module configuration. PHP 7.4 compatible. */
class AssetManagement extends BaseConfig
{
    public $developmentMode = false;
    public $developmentExternalUserId = 177;
    public $developmentEmail = '';

    /** Existing AssetsTag API (standalone router under www/API/AssetsTag). */
    public $assetsTagApiUrl = 'http://localhost/API/AssetsTag/index.php';
    public $assetsTagTimeoutSeconds = 8;
    public $assetsTagHealthTimeoutSeconds = 2;
    public $assetsTagVerifyTls = true;
    /**
     * Must come from env AMS_ASSETSTAG_API_KEY (or ASSETSTAG_API_KEY).
     * Do not hard-code secrets here.
     */
    public $assetsTagApiKey = '';
    public $allowLegacyUnscopedAssetsTag = false;

    /** Prefer CI route; standalone entry kept for external integrations. */
    public $apiEntryPath = 'api/v1/asset-management';

    public $moduleKey = 'asset_management';
    public $maxUploadBytes = 10485760;
    public $allowedUploadExtensions = array(
        'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'svg',
        'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'
    );

    /**
     * Upload root relative to project www (ROOTPATH):
     * files/Users/{userId}/assets/{category}/{entityId}/
     */
    public $uploadRelativeRoot = 'files/Users';
    public $uploadAssetsFolder = 'assets';

    public $workingPages = array(
        'dashboard',
        // Staff self-service
        'request-assets', 'team-requests', 'my-assets', 'transfer-request', 'return-request',
        'renewal-and-repairs', 'damage-loss', 'exit-clearance', 'settings',
        // Admin — Requests & Custody
        'asset-requests', 'finance-requests', 'procurement',
        'asset-registration', 'assignments', 'tracking',
        // Admin — Operations
        'transfers', 'returns-recovery', 'renewal-and-repairs', 'maintenance',
        'incidents', 'disposal', 'exit-clearance',
        // Admin — Governance
        'audits', 'settings',
        // Legacy aliases / bookmarks
        'repairs', 'renewals', 'maintenance-repair', 'admin-repairs',
    );

    /** Pages available to staff only (hidden from admin nav and access). Empty = none. */
    public $staffOnlyPages = array();

    public $staffPages = array(
        'dashboard',
        'request-assets', 'team-requests', 'my-assets', 'transfer-request', 'return-request',
        'renewal-and-repairs', 'damage-loss', 'exit-clearance', 'settings',
        'repairs',
    );

    public function __construct()
    {
        parent::__construct();

        $envUrl = getenv('AMS_ASSETSTAG_API_URL');
        if (is_string($envUrl) && trim($envUrl) !== '') {
            $this->assetsTagApiUrl = trim($envUrl);
        }
        // assetsTagApiKey must come from env — never commit secrets into this file.
        $envKey = getenv('AMS_ASSETSTAG_API_KEY');
        if (!is_string($envKey) || $envKey === '') {
            $envKey = getenv('ASSETSTAG_API_KEY');
        }
        if (is_string($envKey) && $envKey !== '') {
            $this->assetsTagApiKey = $envKey;
        }
    }
}
