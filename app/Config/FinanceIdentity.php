<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Finance identity configuration.
 *
 * User identity (name, email, phone, factor role hints) comes from the
 * Universal Main User API (factor_db). Finance stores local cache rows,
 * role assignments and permission grants only in finance_db.
 *
 * PHP 7.4.33 compatible.
 */
class FinanceIdentity extends BaseConfig
{
    /** @var string */
    public $source = 'main_user_api';

    /**
     * Universal Main User API endpoint.
     * @var string
     */
    public $userApiUrl = '';

    /**
     * Central Identity lookup / status / auth-success API.
     * @var string
     */
    public $identityApiUrl = '';

    /**
     * Central employee invitation API.
     * @var string
     */
    public $invitationApiUrl = '';

    /**
     * Official Android application download URL used in invitation emails.
     * @var string
     */
    public $apkDownloadUrl = 'https://efactor.tech/scanme/IoEautoApp.apk';

    /**
     * Server-side key accepted by MainAPI's/users.php for action=user and action=users.
     * Must match API/V1/MainAPI's/config.php api_key.
     * @var string
     */
    public $userApiKey = 'bfc1575978ba23d45db5797c94ef6f16d74550f58ac4294f5053869352c930c7';

    /** @var int */
    public $requestTimeoutSeconds = 15;

    /** @var bool */
    public $verifySsl = false;

    /**
     * Finance must not open factor_db. Keep this false so identity always
     * comes from the Factor APIs (URL + X-API-Key), never MySQL credentials.
     * @var bool
     */
    public $allowDirectDatabaseFallback = false;

    /** @var string[] */
    public $databaseFallbacks = array('factor_db', 'factor_db2');

    /** @var string[] */
    public $userTableCandidates = array('users', 'erp_users', 'app_users', 'user_details', 'factor_users', 'efactor_users');

    public function __construct()
    {
        parent::__construct();
        // The built-in $userApiKey stays here. FactorSharedCredentials::mainUserApiKey()
        // loads this config when no env or file key is set, so calling it from this
        // constructor re-enters until the PHP stack overflows and Apache resets the connection.

        $apiUrl = getenv('MAIN_USER_API_URL');
        if ($apiUrl !== false && trim((string) $apiUrl) !== '') {
            $this->userApiUrl = trim((string) $apiUrl);
        }

        $identityUrl = getenv('IDENTITY_API_URL');
        if ($identityUrl !== false && trim((string) $identityUrl) !== '') {
            $this->identityApiUrl = trim((string) $identityUrl);
        }

        $invitationUrl = getenv('INVITATION_API_URL');
        if ($invitationUrl !== false && trim((string) $invitationUrl) !== '') {
            $this->invitationApiUrl = trim((string) $invitationUrl);
        }

        $apkUrl = getenv('EFACTOR_APK_URL');
        if ($apkUrl !== false && trim((string) $apkUrl) !== '') {
            $this->apkDownloadUrl = trim((string) $apkUrl);
        }

        $apiKey = getenv('MAIN_USER_API_KEY');
        if ($apiKey !== false && trim((string) $apiKey) !== '') {
            $this->userApiKey = trim((string) $apiKey);
        }

        $timeout = getenv('MAIN_USER_API_TIMEOUT');
        if ($timeout !== false && (int) $timeout > 0) {
            $this->requestTimeoutSeconds = max(1, (int) $timeout);
        }

        $verifySsl = getenv('MAIN_USER_API_VERIFY_SSL');
        if ($verifySsl !== false && trim((string) $verifySsl) !== '') {
            $this->verifySsl = filter_var($verifySsl, FILTER_VALIDATE_BOOLEAN);
        }

        $allowFallback = getenv('FINANCE_ALLOW_DIRECT_FACTOR_DB_FALLBACK');
        if ($allowFallback !== false && trim((string) $allowFallback) !== '') {
            $this->allowDirectDatabaseFallback = filter_var($allowFallback, FILTER_VALIDATE_BOOLEAN);
        }

        $this->applyLiveApiHost();
    }

    private function applyLiveApiHost()
    {
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string) $_SERVER['HTTP_HOST'])) : '';
        if ($host === '') {
            $host = 'localhost';
        }
        $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
        if (!empty($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
            $https = true;
        }
        $base = ($https ? 'https' : 'http') . '://' . $host;
        // Prefer Factor-owned endpoints; MainAPI's shims remain for legacy clients.
        $apiBase = $base . '/API/V1/Factor/';
        $legacyBase = $base . '/API/V1/MainAPI%27s/';

        if ($this->userApiUrl === '' || strpos($this->userApiUrl, 'localhost') !== false || strpos($this->userApiUrl, 'MainAPI') !== false) {
            $this->userApiUrl = is_file(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'API' . DIRECTORY_SEPARATOR . 'V1' . DIRECTORY_SEPARATOR . 'Factor' . DIRECTORY_SEPARATOR . 'users.php')
                ? ($apiBase . 'users.php')
                : ($legacyBase . 'users.php');
        }
        if ($this->identityApiUrl === '' || strpos($this->identityApiUrl, 'localhost') !== false || strpos($this->identityApiUrl, 'MainAPI') !== false) {
            $this->identityApiUrl = $apiBase . 'identity.php';
        }
        if ($this->invitationApiUrl === '' || strpos($this->invitationApiUrl, 'localhost') !== false || strpos($this->invitationApiUrl, 'MainAPI') !== false) {
            $this->invitationApiUrl = $apiBase . 'invitations.php';
        }
    }
}
