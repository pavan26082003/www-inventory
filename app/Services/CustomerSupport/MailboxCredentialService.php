<?php

namespace App\Services\CustomerSupport;

/**
 * Authenticated encryption for support mailbox SMTP/IMAP secrets.
 *
 * Uses AES-256-GCM via OpenSSL (PHP 7.4 compatible).
 * Key is never stored in the database.
 *
 * Uses App encryption_key derived with a fixed mailbox salt.
 * Does not read CUSTOMER_SUPPORT_MAIL_CREDENTIAL_KEY from the environment.
 *
 * Secrets must never be logged or returned to the browser.
 */
class MailboxCredentialService
{
    const CIPHER = 'aes-256-gcm';
    const SALT = '|customer-support-mailbox-credentials-v1|';

    /**
     * @param string $plaintext
     * @return string base64 payload
     */
    public function encrypt($plaintext)
    {
        $plaintext = (string) $plaintext;
        if ($plaintext === '') {
            return '';
        }

        if (!function_exists('openssl_encrypt')) {
            throw new \RuntimeException('OpenSSL is required to store mailbox credentials securely.');
        }

        $key = $this->encryptionKey();
        $iv = random_bytes(12);
        $tag = '';
        $cipherText = openssl_encrypt($plaintext, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
        if ($cipherText === false || $tag === '') {
            throw new \RuntimeException('Unable to encrypt mailbox credential.');
        }

        return base64_encode($iv . $tag . $cipherText);
    }

    /**
     * @param string $payload
     * @return string
     */
    public function decrypt($payload)
    {
        $payload = trim((string) $payload);
        if ($payload === '') {
            return '';
        }

        if (!function_exists('openssl_decrypt')) {
            throw new \RuntimeException('OpenSSL is required to read mailbox credentials.');
        }

        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < 29) {
            return '';
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipherText = substr($raw, 28);
        $plain = openssl_decrypt($cipherText, self::CIPHER, $this->encryptionKey(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            return '';
        }

        return (string) $plain;
    }

    /**
     * @return bool
     */
    public function isAvailable()
    {
        return function_exists('openssl_encrypt')
            && function_exists('openssl_decrypt')
            && in_array(self::CIPHER, openssl_get_cipher_methods(), true);
    }

    /**
     * @return string binary 32-byte key
     */
    protected function encryptionKey()
    {
        $appKey = '';
        try {
            if (function_exists('config')) {
                $app = config('App');
                if (is_object($app) && isset($app->encryption_key)) {
                    $appKey = (string) $app->encryption_key;
                }
            }
        } catch (\Throwable $ignore) {
            $appKey = '';
        }

        if ($appKey === '') {
            $appFile = '';
            if (defined('APPPATH')) {
                $appFile = rtrim((string) APPPATH, '/\\') . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'App.php';
            }
            if ($appFile === '' || !is_file($appFile)) {
                $appFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'Config' . DIRECTORY_SEPARATOR . 'App.php';
            }
            if (is_file($appFile)) {
                $contents = @file_get_contents($appFile);
                if (is_string($contents)
                    && preg_match('/\$encryption_key\s*=\s*[\'"]([^\'"]+)[\'"]/', $contents, $m)
                ) {
                    $appKey = (string) $m[1];
                }
            }
        }

        if ($appKey === '') {
            throw new \RuntimeException(
                'Mailbox credential encryption key is missing. Configure App encryption_key.'
            );
        }

        return hash('sha256', $appKey . self::SALT, true);
    }
}
