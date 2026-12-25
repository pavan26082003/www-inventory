<?php

namespace App\Services\Factor;

/**
 * Single Factor service API key and independent internal actor signing secret.
 * PHP 7.4 compatible. Do not commit production credential values.
 * Existing configuration sources are retained; no files are created by this class.
 */
class FactorSharedCredentials
{
    const MAIN_USER_API_KEY = 'bfc1575978ba23d45db5797c94ef6f16d74550f58ac4294f5053869352c930c7';
    const DMS_USER_API_KEY = 'dms_4c73c3a228d54fa683c86d6f05d6701ad2de2503a6f7db58';
    const ERP_MODULE_API_KEY = 'local-dev-erp-module-key-change-me';
    const DMS_API_TOKEN = 'local-dev-dms-api-token-change-me';
    const ACTOR_PROOF_SECRET = 'f95221f694de98dbee3abac2d9499ba92685a3cda89db6574e93d8f05c590285';

    public static function mainUserApiKey()
    {
        $key = trim(self::MAIN_USER_API_KEY);
        if ($key !== '') { return $key; }
        $key = self::firstEnv(array('MAIN_USER_API_KEY', 'FACTOR_API_KEY'));
        if ($key !== '') { return $key; }
        return self::existingFileApiKey();
    }

    public static function dmsUserApiKey()
    {
        $key = trim(self::DMS_USER_API_KEY);
        if ($key !== '') { return $key; }
        return self::firstEnv(array('DMS_USER_API_KEY'));
    }

    public static function erpModuleApiKey()
    {
        $key = trim(self::ERP_MODULE_API_KEY);
        if ($key !== '') { return $key; }
        return self::firstEnv(array('ERP_MODULE_API_KEY', 'ERP_API_KEY'));
    }

    public static function dmsApiToken()
    {
        $key = trim(self::DMS_API_TOKEN);
        if ($key !== '') { return $key; }
        return self::firstEnv(array('DMS_API_TOKEN'));
    }

    public static function actorProofSecret()
    {
        $key = trim(self::ACTOR_PROOF_SECRET);
        if ($key !== '') { return $key; }
        // Read a previously configured legacy secret only. Never create or rotate it.
        $path = self::writablePath('factor-actor-proof.secret');
        if (is_file($path) && is_readable($path)) {
            $value = @file_get_contents($path);
            if (is_string($value)) { return trim($value); }
        }
        return '';
    }

    public static function acceptableActorProofSecret($secret)
    {
        if (!is_string($secret) || strlen($secret) < 32 || strlen($secret) > 4096
            || preg_match('/[\x00-\x1F\x7F]/', $secret)) { return false; }
        $label = strtolower($secret);
        foreach (array('change_me', 'changeme', 'change-in-production', 'replace_me', 'replace-me', 'your_secret', 'your-secret', 'your_existing', 'your-existing', 'paste_', 'placeholder', 'example_secret', 'factor-actor-proof') as $placeholder) {
            if (strpos($label, $placeholder) !== false) { return false; }
        }
        // Do not let possession of the service API key mint an arbitrary actor proof.
        $apiKey = self::mainUserApiKey();
        return $apiKey === '' || !hash_equals($apiKey, $secret);
    }

    protected static function env($name)
    {
        $value = getenv($name);
        return is_string($value) ? trim($value) : '';
    }

    private static function firstEnv(array $names)
    {
        foreach ($names as $name) {
            $value = self::env($name);
            if ($value !== '') { return $value; }
        }
        return '';
    }

    private static function writablePath($filename)
    {
        $root = defined('WRITEPATH') ? rtrim(WRITEPATH, '/\\') : dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'writable';
        return $root . DIRECTORY_SEPARATOR . $filename;
    }

    private static function existingFileApiKey()
    {
        $path = self::writablePath('dms-secrets.local.env');
        if (!is_file($path) || !is_readable($path)) { return ''; }
        $lines = @file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) { return ''; }
        $found = array();
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) { continue; }
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            if ($value !== '' && in_array($name, array('MAIN_USER_API_KEY', 'FACTOR_API_KEY'), true)) {
                $found[$name] = $value;
            }
        }
        return $found['MAIN_USER_API_KEY'] ?? $found['FACTOR_API_KEY'] ?? '';
    }
}
