<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * API Guide runtime settings.
 *
 * Production tester is off by default. Enable only with an explicit
 * environment flag plus a configured production base URL.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuide extends BaseConfig
{
    /**
     * Short-lived tester token lifetime in seconds.
     *
     * @var int
     */
    public $testerTokenTtl = 600;

    /**
     * @var bool
     */
    public $productionTesterEnabled = false;

    /**
     * @var array
     */
    public $environments = array();

    public function __construct()
    {
        parent::__construct();

        $this->testerTokenTtl = $this->envInt(
            'API_GUIDE_TESTER_TOKEN_TTL',
            600
        );

        $this->productionTesterEnabled = $this->envFlag(
            'API_GUIDE_PRODUCTION_TESTER',
            false
        );

        $app = config('App');
        $localBase = '';

        if (is_object($app) && !empty($app->baseURL)) {
            $localBase = rtrim((string) $app->baseURL, '/');
        }

        if ($localBase === '') {
            $localBase = 'http://localhost';
        }

        $this->environments = array(
            'development' => array(
                'label' => 'Development',
                'base_url' => $this->envString(
                    'API_GUIDE_DEVELOPMENT_BASE_URL',
                    $localBase
                ),
                'enabled' => true,
            ),
            'staging' => array(
                'label' => 'Staging',
                'base_url' => $this->envString(
                    'API_GUIDE_STAGING_BASE_URL',
                    ''
                ),
                'enabled' => true,
            ),
            'production' => array(
                'label' => 'Production',
                'base_url' => $this->envString(
                    'API_GUIDE_PRODUCTION_BASE_URL',
                    ''
                ),
                'enabled' => $this->productionTesterEnabled,
            ),
        );
    }

    protected function envString($key, $default)
    {
        $value = getenv($key);

        if ($value === false) {
            return (string) $default;
        }

        $value = trim((string) $value);

        return $value !== '' ? $value : (string) $default;
    }

    protected function envInt($key, $default)
    {
        $value = getenv($key);

        if ($value === false) {
            return (int) $default;
        }

        $validated = filter_var($value, FILTER_VALIDATE_INT);

        return $validated !== false ? (int) $validated : (int) $default;
    }

    protected function envFlag($key, $default)
    {
        $value = getenv($key);

        if ($value === false) {
            return (bool) $default;
        }

        $value = strtolower(trim((string) $value));

        return in_array($value, array('1', 'true', 'yes', 'on'), true);
    }
}
