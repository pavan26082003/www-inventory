<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use RuntimeException;

/**
 * Encrypt face descriptors at rest.
 *
 * The AES-256 key is a fixed value defined below. It does not depend on any
 * file or folder on the server. Never change it once faces are enrolled:
 * existing enrollments could no longer be decrypted.
 */
final class AttendanceFaceCrypto
{
    private const PREFIX = 'HRMSFACE1:';
    private const KEY_BASE64 = 'WaGq1icHt5sQAj8Y8BDCHOws9OSSGpV/CrsuRicNh4Q=';
    private static ?string $key = null;

    private function key(): string
    {
        if (self::$key !== null) {
            return self::$key;
        }
        if (!extension_loaded('openssl')) {
            throw new RuntimeException('Private biometric encryption is unavailable.');
        }
        $bytes = base64_decode(self::KEY_BASE64, true);
        if ($bytes === false || strlen($bytes) !== 32) {
            throw new RuntimeException('Invalid biometric encryption key.');
        }
        self::$key = $bytes;
        return self::$key;
    }
    private function aad(string $brand, int $attendanceUserId): string
    {
        return 'hrms-attendance-face|' . $brand . '|' . $attendanceUserId;
    }

    public function encrypt(string $json, string $brand, int $attendanceUserId): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $json, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag,
            $this->aad($brand, $attendanceUserId), 16
        );
        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('Unable to encrypt biometric data.');
        }
        return self::PREFIX . base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $stored, string $brand, int $attendanceUserId): string
    {
        if (strncmp($stored, self::PREFIX, strlen(self::PREFIX)) !== 0) {
            // Legacy Attendance records used JSON; read only for brand-scoped duplicate checks.
            return $stored;
        }
        $raw = base64_decode(substr($stored, strlen(self::PREFIX)), true);
        if ($raw === false || strlen($raw) < 29) {
            throw new RuntimeException('Invalid encrypted face record.');
        }
        $json = openssl_decrypt(
            substr($raw, 28), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA,
            substr($raw, 0, 12), substr($raw, 12, 16),
            $this->aad($brand, $attendanceUserId)
        );
        if ($json === false) {
            throw new RuntimeException('Unable to decrypt a face enrollment record.');
        }
        return $json;
    }
}
