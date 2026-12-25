<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

/**
 * Reads the offline event HMAC key from private server configuration.
 * Legacy operator-created key files remain supported when no config entry exists.
 * Keys never enter the request authentication context or response.
 */
final class AttendanceOfflineSigningKeyStore
{
    public static function path(): string
    {
        return rtrim(str_replace('\\', '/', FCPATH), '/') . '/files/attendance/_private/offline-signing.php';
    }

    public static function load(string $keyId): string
    {
        if (!preg_match('/^[A-Za-z0-9._:-]{3,80}$/D', $keyId)) {
            return '';
        }
        // The caller has already authenticated and resolved the token's key ID.
        // A configured entry takes precedence; malformed entries fail closed.
        $config = config(\Config\AttendanceExternalApi::class);
        if ($config instanceof \Config\AttendanceExternalApi && isset($config->offlineSigningKeys)) {
            $keys = $config->offlineSigningKeys;
            if (!is_array($keys)) {
                return '';
            }
            if (array_key_exists($keyId, $keys)) {
                return self::decodeHex($keys[$keyId]);
            }
        }
        $path = self::path();
        if (!is_file($path) || is_link($path)) {
            return '';
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if (!is_array($lines)) {
            return '';
        }
        foreach ($lines as $line) {
            $line = trim((string) $line);
            if ($line === '' || $line[0] === '#' || $line[0] === '<') {
                continue;
            }
            $parts = preg_split('/\s+/', $line);
            if (!is_array($parts) || count($parts) < 2) {
                continue;
            }
            if (!hash_equals($keyId, (string) $parts[0])) {
                continue;
            }
            return self::decodeHex($parts[1]);
        }
        return '';
    }

    /** Decode a 32–64 byte HMAC secret represented as hexadecimal. */
    private static function decodeHex($value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $hex = strtolower($value);
        if (!preg_match('/^[a-f0-9]{64,128}$/D', $hex) || (strlen($hex) % 2) !== 0) {
            return '';
        }
        $binary = hex2bin($hex);
        return is_string($binary) ? $binary : '';
    }
}
