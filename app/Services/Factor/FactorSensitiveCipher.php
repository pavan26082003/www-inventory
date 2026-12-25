<?php

namespace App\Services\Factor;

/** AES-256-CBC helper for Factor-owned secrets. PHP 7.4.33. Never log plaintext. */
class FactorSensitiveCipher
{
    public static function encrypt($plain)
    {
        $plain = trim((string) $plain);
        if ($plain === '' || !function_exists('openssl_encrypt')) {
            return null;
        }
        $keySource = self::key();
        if ($keySource === null) {
            return null;
        }
        try {
            $key = hash('sha256', $keySource, true);
            $iv = random_bytes(16);
            $cipher = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            if ($cipher === false) {
                return null;
            }
            return $iv . $cipher;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Decrypt Factor-owned ciphertext. Returns null on failure.
     * Callers must never log the plaintext.
     *
     * @param string|null $blob
     * @return string|null
     */
    public static function decrypt($blob)
    {
        if (!is_string($blob) || $blob === '' || !function_exists('openssl_decrypt')) {
            return null;
        }
        $keySource = self::key();
        if ($keySource === null || strlen($blob) <= 16) {
            return null;
        }
        try {
            $key = hash('sha256', $keySource, true);
            $iv = substr($blob, 0, 16);
            $cipher = substr($blob, 16);
            $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            if ($plain === false) {
                return null;
            }
            return (string) $plain;
        } catch (\Throwable $e) {
            return null;
        }
    }

    private static function key()
    {
        $candidates = array(
            getenv('FACTOR_SENSITIVE_KEY'),
            getenv('HRMS_BANK_ENCRYPTION_KEY'),
            getenv('encryption.key'),
        );
        try {
            if (class_exists('\\Config\\Encryption')) {
                $encryption = new \Config\Encryption();
                if (isset($encryption->key)) {
                    $candidates[] = $encryption->key;
                }
            }
            if (class_exists('\\Config\\App')) {
                $app = new \Config\App();
                if (isset($app->encryption_key)) {
                    $candidates[] = $app->encryption_key;
                }
            }
        } catch (\Throwable $e) {
        }
        foreach ($candidates as $candidate) {
            if (!is_string($candidate)) {
                continue;
            }
            $candidate = trim($candidate);
            if (strlen($candidate) < 15) {
                continue;
            }
            $label = strtolower($candidate);
            if (strpos($label, 'change_me') !== false || strpos($label, 'change-in-production') !== false) {
                continue;
            }
            return $candidate;
        }
        if (class_exists(__NAMESPACE__ . '\\FactorSharedCredentials')) {
            $shared = FactorSharedCredentials::mainUserApiKey();
            if (is_string($shared) && strlen(trim($shared)) >= 15) {
                return trim($shared);
            }
            $proof = FactorSharedCredentials::actorProofSecret();
            if (is_string($proof) && strlen(trim($proof)) >= 15) {
                return trim($proof);
            }
        }
        return null;
    }
}
