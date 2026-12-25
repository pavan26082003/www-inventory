<?php

namespace App\Services\Crm\Social;

/**
 * Encrypts provider secrets. Plain tokens are never returned to the browser.
 */
class SocialTokenVault
{
    /** Original key material. Kept only so tokens saved before a server key was set can still be read. */
    const LEGACY_SOURCE = 'crm_social_token_key_change_in_production';

    public function encrypt(string $plain): string
    {
        $plain = trim($plain);
        if ($plain === '' || !function_exists('openssl_encrypt')) {
            return '';
        }
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($plain, 'AES-256-CBC', $this->key(), OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            return '';
        }
        return base64_encode($iv . $cipher);
    }

    /**
     * True when no server key is set and tokens still use the original built-in key.
     * Existing tokens stay readable. New tokens use the server key once it is set.
     */
    public function usesLegacyKey(): bool
    {
        return $this->configuredSource() === '';
    }

    /**
     * Rewrite one stored token with the server key after that key is configured.
     * Returns the original value when the server key is not set, so nothing becomes unreadable.
     */
    public function protect(string $stored): string
    {
        $plain = $this->decrypt($stored);
        if ($plain === '' || $this->usesLegacyKey()) {
            return $stored;
        }
        $fresh = $this->encrypt($plain);
        return $fresh !== '' ? $fresh : $stored;
    }

    protected function key(): string
    {
        $source = $this->configuredSource();
        if ($source === '') {
            $source = self::LEGACY_SOURCE;
        }
        return hash('sha256', $source, true);
    }

    public function decrypt(string $stored): string
    {
        $stored = trim($stored);
        if ($stored === '' || !function_exists('openssl_decrypt')) {
            return '';
        }
        $plain = $this->decryptWith($stored, $this->key());
        if ($plain !== '' || $this->usesLegacyKey()) {
            return $plain;
        }
        return $this->decryptWith($stored, hash('sha256', self::LEGACY_SOURCE, true));
    }

    protected function decryptWith(string $stored, string $key): string
    {
        $raw = base64_decode($stored, true);
        if ($raw === false || strlen($raw) < 17) {
            return '';
        }
        $plain = openssl_decrypt(substr($raw, 16), 'AES-256-CBC', $key, OPENSSL_RAW_DATA, substr($raw, 0, 16));
        return $plain === false ? '' : (string) $plain;
    }

    protected function configuredSource(): string
    {
        $source = getenv('encryption.key');
        if ($source === false || trim((string) $source) === '') {
            $source = getenv('CI_ENCRYPTION_KEY');
        }
        return trim((string) $source);
    }
}
