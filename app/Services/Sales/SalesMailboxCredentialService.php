<?php

namespace App\Services\Sales;

/**
 * AES-256-GCM mailbox secrets. Never returned to the browser.
 */
class SalesMailboxCredentialService
{
    const CIPHER = 'aes-256-gcm';
    const SALT = '|sales-mailbox-credentials-v1|';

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
        return $plain === false ? '' : (string) $plain;
    }

    public function isAvailable()
    {
        return function_exists('openssl_encrypt')
            && function_exists('openssl_decrypt')
            && in_array(self::CIPHER, openssl_get_cipher_methods(), true);
    }

    protected function encryptionKey()
    {
        $raw = getenv('SALES_MAIL_CREDENTIAL_KEY');
        if (($raw === false || $raw === '') && isset($_ENV['SALES_MAIL_CREDENTIAL_KEY'])) {
            $raw = $_ENV['SALES_MAIL_CREDENTIAL_KEY'];
        }
        if (!is_string($raw) || trim($raw) === '') {
            $appKey = '';
            try {
                if (function_exists('config')) {
                    $app = config('App');
                    if (is_object($app) && isset($app->encryption_key)) {
                        $appKey = (string) $app->encryption_key;
                    }
                }
            } catch (\Throwable $e) {
            }
            if ($appKey === '') {
                throw new \RuntimeException('Mailbox credential encryption key is missing.');
            }
            $raw = $appKey . self::SALT;
        }
        return hash('sha256', (string) $raw, true);
    }
}
