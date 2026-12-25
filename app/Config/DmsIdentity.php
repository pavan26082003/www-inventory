<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * DMS identity configuration.
 *
 * The company website / Universal Main User API is the authoritative source for
 * user identity and login status. DMS stores only a local profile cache, role
 * assignments and permission overrides in dms_db. Website passwords are never
 * copied to DMS.
 *
 * PHP 7.4.33 compatible.
 */
class DmsIdentity extends BaseConfig
{
    /** @var string */
    public $source = 'main_user_api';

    /**
     * DMS user proxy endpoint. This endpoint consumes the Universal Main User API.
     * @var string
     */
    public $userApiUrl = 'http://localhost/API/V1/dms/users.php';

    /**
     * Server-side key accepted by /API/V1/dms/users.php for user/users/verify.
     * Keep this key outside browser JavaScript.
     * @var string
     */
    public $userApiKey = '';

    /** @var int */
    public $requestTimeoutSeconds = 15;

    /** @var bool */
    public $verifySsl = false;

    /**
     * Cache a successfully resolved API identity for a short period to avoid one
     * HTTP request for every DMS AJAX call. A new verified bridge always bypasses
     * a stale cached identity.
     * @var int
     */
    public $identityCacheTtlSeconds = 60;

    /**
     * Disabled by default. Enable only as a temporary emergency fallback when the
     * Main User API is unavailable and direct factor_db access is intentionally
     * allowed on that installation.
     * @var bool
     */
    public $allowDirectDatabaseFallback = false;

    // Optional direct-database fallback settings.
    /** @var string */
    public $database = 'factor_db2';

    /** @var string[] */
    public $databaseFallbacks = array('factor_db2', 'factor_db');

    /** @var string[] */
    public $userTableCandidates = array('users', 'app_users', 'user_details', 'factor_users', 'efactor_users');

    /** @var bool */
    public $autoProvisionDmsUser = true;

    /** @var bool */
    public $autoProvisionEmployeeRole = true;

    public function __construct()
    {
        parent::__construct();

        $apiUrl = getenv('DMS_MAIN_USER_API_URL');
        if ($apiUrl !== false && trim((string) $apiUrl) !== '') {
            $this->userApiUrl = trim((string) $apiUrl);
        }

        if (class_exists('\\App\\Services\\Factor\\FactorSharedCredentials')) {
            $this->userApiKey = \App\Services\Factor\FactorSharedCredentials::dmsUserApiKey();
        } else {
            $apiKey = getenv('DMS_USER_API_KEY');
            $this->userApiKey = ($apiKey !== false) ? trim((string) $apiKey) : '';
        }

        $timeout = getenv('DMS_USER_API_TIMEOUT');
        if ($timeout !== false && (int) $timeout > 0) {
            $this->requestTimeoutSeconds = max(1, (int) $timeout);
        }

        $verifySsl = getenv('DMS_USER_API_VERIFY_SSL');
        if ($verifySsl !== false && trim((string) $verifySsl) !== '') {
            $this->verifySsl = filter_var($verifySsl, FILTER_VALIDATE_BOOLEAN);
        }

        $cacheTtl = getenv('DMS_IDENTITY_CACHE_TTL');
        if ($cacheTtl !== false && (int) $cacheTtl >= 0) {
            $this->identityCacheTtlSeconds = max(0, (int) $cacheTtl);
        }

        $allowFallback = getenv('DMS_ALLOW_DIRECT_FACTOR_DB_FALLBACK');
        if ($allowFallback !== false && trim((string) $allowFallback) !== '') {
            $this->allowDirectDatabaseFallback = filter_var($allowFallback, FILTER_VALIDATE_BOOLEAN);
        }

        $database = getenv('FACTOR_DB_DATABASE');
        if ($database !== false && trim((string) $database) !== '') {
            $this->database = trim((string) $database);
        }

        $table = getenv('DMS_FACTOR_USER_TABLE');
        if ($table !== false && trim((string) $table) !== '') {
            array_unshift($this->userTableCandidates, trim((string) $table));
            $this->userTableCandidates = array_values(array_unique($this->userTableCandidates));
        }
    }
}
