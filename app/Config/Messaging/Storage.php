<?php

namespace Config\Messaging;

/**
 * Central Messaging attachment storage.
 *
 * Canonical path:
 *   /var/www/html/files/users/{factor_user_id}/messaging/...
 *
 * PHP 7.4 compatible.
 */
final class Storage
{
    public const DEFAULT_ROOT = '/var/www/html/files';
    public const MAX_ATTACHMENTS = 8;
    public const MAX_ATTACHMENT_BYTES = 15728640; // 15 MB

    public const ALLOWED_EXTENSIONS = array(
        'jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt'
    );

    /**
     * MIME values are detected from the temporary file on the server. Office
     * Open XML files are ZIP containers, so application/zip is intentionally
     * accepted only when the filename extension is docx/xlsx.
     */
    public const ALLOWED_MIME_TYPES = array(
        'jpg' => array('image/jpeg'),
        'jpeg' => array('image/jpeg'),
        'png' => array('image/png'),
        'webp' => array('image/webp'),
        'pdf' => array('application/pdf'),
        'doc' => array('application/msword', 'application/x-ole-storage', 'application/CDFV2'),
        'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'),
        'xls' => array('application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2'),
        'xlsx' => array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'),
        'csv' => array('text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'),
        'txt' => array('text/plain'),
    );

    public const IMAGE_EXTENSIONS = array('jpg', 'jpeg', 'png', 'webp');
    public const MAX_ORIGINAL_NAME_LENGTH = 180;

    private function __construct()
    {
    }

    public static function root(): string
    {
        $value = getenv('MESSAGING_STORAGE_ROOT');
        if ($value !== false && trim((string) $value) !== '') {
            return rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, trim((string) $value)), '\\/');
        }

        if (is_dir(self::DEFAULT_ROOT) || @mkdir(self::DEFAULT_ROOT, 0775, true)) {
            return self::DEFAULT_ROOT;
        }

        if (defined('FCPATH')) {
            return rtrim((string) FCPATH, '\\/') . DIRECTORY_SEPARATOR . 'files';
        }

        return self::DEFAULT_ROOT;
    }
}
