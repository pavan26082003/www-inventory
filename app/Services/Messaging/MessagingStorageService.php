<?php

namespace App\Services\Messaging;

use Config\Messaging\Storage;

/**
 * Factor-user-owned storage for Messaging attachments.
 *
 * Canonical storage key:
 *   users/{factor_user_id}/messaging/conversations/{conversation_id}/file.ext
 *
 * PHP 7.4 compatible.
 */
class MessagingStorageService
{
    public function userConversationKey(int $factorUserId, int $conversationId): string
    {
        if ($factorUserId <= 0 || $conversationId <= 0) {
            throw new \InvalidArgumentException('Messaging storage requires factor_user_id and conversation_id.');
        }

        return 'users/' . $factorUserId
            . '/messaging/conversations/' . $conversationId;
    }

    public function root(): string
    {
        return Storage::root();
    }

    public function absolutePath(string $storageKey): string
    {
        $key = $this->normalizeKey($storageKey);
        if ($key === '') {
            return '';
        }
        return rtrim($this->root(), '\\/') . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $key);
    }

    public function ensureDirectory(string $storageKey): string
    {
        $absolute = $this->absolutePath($storageKey);
        if ($absolute === '') {
            throw new \RuntimeException('Unable to resolve Messaging storage directory.');
        }
        if (!is_dir($absolute) && !@mkdir($absolute, 0775, true) && !is_dir($absolute)) {
            throw new \RuntimeException('Unable to create Messaging storage directory.');
        }
        if (!is_writable($absolute)) {
            throw new \RuntimeException('Messaging storage directory is not writable.');
        }
        $this->protectMessagingDirectory($storageKey);
        return $absolute;
    }

    public function storageKey(string $storageKey): string
    {
        return $this->normalizeKey($storageKey);
    }

    /** @deprecated New metadata stores a private storage key, not a public URL. */
    public function publicUrlPath(string $storageKey): string
    {
        return $this->storageKey($storageKey);
    }

    public function resolveExistingFile(string $storageKeyOrLegacy): string
    {
        $raw = trim(str_replace('\\', '/', $storageKeyOrLegacy));
        $raw = ltrim($raw, '/');
        if ($raw === '' || strpos($raw, '..') !== false) {
            return '';
        }

        if (strpos($raw, 'files/') === 0) {
            $raw = substr($raw, 6);
        }

        $candidate = $this->absolutePath($raw);
        if ($candidate !== '' && is_file($candidate)) {
            $real = realpath($candidate);
            $root = realpath($this->root());
            if ($real !== false && $root !== false) {
                $realNorm = str_replace('\\', '/', $real);
                $rootNorm = rtrim(str_replace('\\', '/', $root), '/') . '/';
                if (strpos($realNorm, $rootNorm) === 0) {
                    return $real;
                }
            }
        }

        // Legacy public files path fallback during HRMS migration.
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $legacyRoot = rtrim((string) $_SERVER['DOCUMENT_ROOT'], '\\/')
                . DIRECTORY_SEPARATOR . 'files';
            $legacy = $legacyRoot . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $raw);
            if (is_file($legacy)) {
                $legacyReal = realpath($legacy);
                $legacyRootReal = realpath($legacyRoot);
                if ($legacyReal !== false && $legacyRootReal !== false) {
                    $legacyNorm = str_replace('\\', '/', $legacyReal);
                    $legacyRootNorm = rtrim(str_replace('\\', '/', $legacyRootReal), '/') . '/';
                    if (strpos($legacyNorm, $legacyRootNorm) === 0) {
                        return $legacyReal;
                    }
                }
            }
        }

        return '';
    }

    /** Delete one contained Messaging file; never accepts paths outside root. */
    public function deleteFile(string $storageKeyOrLegacy): bool
    {
        $absolute = $this->resolveExistingFile($storageKeyOrLegacy);
        if ($absolute === '') {
            return false;
        }
        return @unlink($absolute);
    }

    /**
     * Apache protection for files stored below a public document root. The
     * application endpoint remains the only supported delivery mechanism.
     */
    private function protectMessagingDirectory(string $storageKey): void
    {
        $key = $this->normalizeKey($storageKey);
        if (!preg_match('#^users/([0-9]+)/messaging(?:/|$)#', $key, $matches)) {
            throw new \RuntimeException('Invalid Messaging storage ownership path.');
        }

        $messagingKey = 'users/' . (int) $matches[1] . '/messaging';
        $messagingDir = $this->absolutePath($messagingKey);
        if ($messagingDir === '' || (!is_dir($messagingDir) && !@mkdir($messagingDir, 0775, true))) {
            throw new \RuntimeException('Unable to protect Messaging storage directory.');
        }

        $guardPath = $messagingDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($guardPath)) {
            $guard = "Options -Indexes\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\nDeny from all\n</IfModule>\n";
            if (@file_put_contents($guardPath, $guard, LOCK_EX) === false) {
                throw new \RuntimeException('Unable to protect Messaging storage directory.');
            }
        }
    }

    private function normalizeKey(string $value): string
    {
        $value = trim(str_replace('\\', '/', $value));
        $value = ltrim($value, '/');
        if (strpos($value, 'files/') === 0) {
            $value = substr($value, 6);
        }
        if ($value === '' || strpos($value, '..') !== false) {
            return '';
        }

        $segments = array();
        foreach (explode('/', $value) as $segment) {
            $segment = preg_replace('/[^A-Za-z0-9._-]+/', '_', trim($segment));
            if ($segment !== '' && $segment !== '.' && $segment !== '..') {
                $segments[] = $segment;
            }
        }
        return implode('/', $segments);
    }
}
