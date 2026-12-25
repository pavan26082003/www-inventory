<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\TicketAttachmentModel;

/**
 * TicketAttachmentService
 *
 * Build 06 attachment storage.
 *
 * Current provider:
 *     LOCAL private storage under WRITEPATH.
 *
 * DMS-ready:
 *     cs_ticket_attachments already stores storage_provider,
 *     storage_reference and dms_document_id. A future DMS adapter can
 *     replace the LOCAL storage branch without changing ticket/message data.
 *
 * PHP 7.4.33 compatible.
 */
class TicketAttachmentService
{
    const MAX_FILES_PER_MESSAGE = 5;
    const MAX_FILE_SIZE = 10485760; // 10 MB
    const MAX_TOTAL_SIZE = 26214400; // 25 MB

    protected function maxFiles()
    {
        try {
            $count = (int) (new SettingsService())->get('tickets', 'attachment_max_count', self::MAX_FILES_PER_MESSAGE);
            if ($count >= 1 && $count <= 20) {
                return $count;
            }
        } catch (\Throwable $e) {
        }

        return self::MAX_FILES_PER_MESSAGE;
    }

    protected function maxFileBytes()
    {
        try {
            $mb = (int) (new SettingsService())->get('tickets', 'attachment_max_mb', 10);
            if ($mb >= 1 && $mb <= 50) {
                return $mb * 1048576;
            }
        } catch (\Throwable $e) {
        }

        return self::MAX_FILE_SIZE;
    }

    /**
     * HTTP uploads cannot exceed PHP upload_max_filesize or post_max_size.
     * Email ingestion uses maxFileBytes() and is not capped by those ini values.
     */
    protected function httpMaxFileBytes()
    {
        $limits = array($this->maxFileBytes());
        $upload = $this->phpUploadBytes();
        $post = $this->phpPostBytes();
        if ($upload > 0) {
            $limits[] = $upload;
        }
        if ($post > 0) {
            $limits[] = $post;
        }

        return (int) min($limits);
    }

    /**
     * Effective limits for ticket upload forms and server checks.
     * max_files is per upload/message, not a lifetime ticket total.
     */
    public function policy()
    {
        $configured = $this->maxFileBytes();
        $http = $this->httpMaxFileBytes();

        return array(
            'max_files' => $this->maxFiles(),
            'configured_mb' => (int) ceil($configured / 1048576),
            'http_mb' => (int) ceil($http / 1048576),
            'http_bytes' => $http,
            'total_mb' => (int) ceil($this->maxTotalBytes() / 1048576),
            'php_upload_mb' => $this->phpUploadBytes() > 0 ? (int) floor($this->phpUploadBytes() / 1048576) : 0,
            'php_post_mb' => $this->phpPostBytes() > 0 ? (int) floor($this->phpPostBytes() / 1048576) : 0
        );
    }

    protected function phpUploadBytes()
    {
        return $this->iniSettingBytes('upload_max_filesize');
    }

    protected function phpPostBytes()
    {
        return $this->iniSettingBytes('post_max_size');
    }

    protected function iniSettingBytes($name)
    {
        $raw = ini_get($name);
        if ($raw === false || $raw === '') {
            return 0;
        }

        return $this->iniBytes((string) $raw);
    }

    protected function iniBytes($value)
    {
        $value = trim($value);
        if ($value === '') {
            return 0;
        }
        $unit = strtolower(substr($value, -1));
        $number = (float) $value;
        if ($unit === 'g') {
            return (int) ($number * 1073741824);
        }
        if ($unit === 'm') {
            return (int) ($number * 1048576);
        }
        if ($unit === 'k') {
            return (int) ($number * 1024);
        }

        return (int) $number;
    }

    protected function maxTotalBytes()
    {
        return max(self::MAX_TOTAL_SIZE, $this->maxFileBytes());
    }

    protected function maxFileMbLabel()
    {
        return (int) ceil($this->maxFileBytes() / 1048576);
    }

    /** @var TicketAttachmentModel */
    protected $attachmentModel;

    /**
     * Allowed extension => allowed MIME values.
     */
    protected $allowedTypes = array(
        'jpg' => array('image/jpeg'),
        'jpeg' => array('image/jpeg'),
        'png' => array('image/png'),
        'webp' => array('image/webp'),
        'gif' => array('image/gif'),
        'pdf' => array('application/pdf'),
        'txt' => array('text/plain'),
        'log' => array('text/plain', 'application/octet-stream'),
        'csv' => array(
            'text/plain',
            'text/csv',
            'application/csv',
            'application/vnd.ms-excel'
        )
    );

    public function __construct()
    {
        $this->attachmentModel = new TicketAttachmentModel();
    }

    /**
     * Flatten CodeIgniter UploadedFile arrays.
     */
    public function normalizeFiles($files)
    {
        $normalized = array();

        $this->flattenFiles(
            $files,
            $normalized
        );

        return $normalized;
    }

    /**
     * Recursively flatten upload collections.
     */
    protected function flattenFiles(
        $files,
        array &$normalized
    ) {
        if ($files === null) {
            return;
        }

        if (is_array($files)) {
            foreach ($files as $file) {
                $this->flattenFiles(
                    $file,
                    $normalized
                );
            }

            return;
        }

        if (is_object($files)) {
            $normalized[] = $files;
        }
    }

    /**
     * Validate all files before creating a ticket message.
     *
     * This avoids saving a message first and discovering a predictable
     * file validation error afterwards.
     */
    public function validateFiles($files)
    {
        $files = $this->normalizeFiles($files);

        if (empty($files)) {
            return array();
        }

        /*
         * CodeIgniter may return an UploadedFile object with
         * UPLOAD_ERR_NO_FILE when the file input was left empty.
         * Ignore those placeholders so normal text-only replies continue
         * to work.
         */
        $actualFiles = array();

        foreach ($files as $file) {
            if (!is_object($file)) {
                continue;
            }

            $errorCode =
                method_exists($file, 'getError')
                    ? (int) $file->getError()
                    : 0;

            if (
                defined('UPLOAD_ERR_NO_FILE')
                &&
                $errorCode === UPLOAD_ERR_NO_FILE
            ) {
                continue;
            }

            $actualFiles[] = $file;
        }

        if (empty($actualFiles)) {
            return array();
        }

        $maxFiles = $this->maxFiles();
        if (count($actualFiles) > $maxFiles) {
            throw new \InvalidArgumentException(
                'A maximum of '
                . $maxFiles
                . ' attachments is allowed per message.'
            );
        }

        $totalSize = 0;
        $validated = array();

        foreach ($actualFiles as $file) {
            if (!method_exists($file, 'isValid')) {
                throw new \InvalidArgumentException(
                    'Invalid attachment upload object.'
                );
            }

            if (!$file->isValid()) {
                $error = method_exists($file, 'getErrorString')
                    ? $file->getErrorString()
                    : 'Upload failed.';

                throw new \InvalidArgumentException(
                    'Attachment upload failed: '
                    . $error
                );
            }

            if (
                method_exists($file, 'hasMoved')
                && $file->hasMoved()
            ) {
                throw new \InvalidArgumentException(
                    'The uploaded attachment has already been moved.'
                );
            }

            $size = method_exists($file, 'getSize')
                ? (int) $file->getSize()
                : 0;

            if ($size <= 0) {
                throw new \InvalidArgumentException(
                    'Empty attachments are not allowed.'
                );
            }

            if ($size > $this->httpMaxFileBytes()) {
                throw new \InvalidArgumentException(
                    'Each attachment must be ' . (int) ceil($this->httpMaxFileBytes() / 1048576) . ' MB or smaller.'
                );
            }

            $totalSize += $size;

            if ($totalSize > $this->maxTotalBytes()) {
                throw new \InvalidArgumentException(
                    'Combined attachment size cannot exceed '
                    . (int) ceil($this->maxTotalBytes() / 1048576)
                    . ' MB per message.'
                );
            }

            $originalName = method_exists($file, 'getClientName')
                ? (string) $file->getClientName()
                : 'attachment';

            $extension = strtolower(
                pathinfo(
                    $originalName,
                    PATHINFO_EXTENSION
                )
            );

            if (
                $extension === ''
                || !isset(
                    $this->allowedTypes[$extension]
                )
            ) {
                throw new \InvalidArgumentException(
                    'Unsupported attachment type: '
                    . $originalName
                    . '. Allowed: JPG, JPEG, PNG, WEBP, GIF, PDF, TXT, LOG and CSV.'
                );
            }

            $mimeType = $this->detectMimeType($file);

            if (
                $mimeType === ''
                || !in_array(
                    $mimeType,
                    $this->allowedTypes[$extension],
                    true
                )
            ) {
                throw new \InvalidArgumentException(
                    'The file content does not match the allowed type for '
                    . $originalName
                    . '.'
                );
            }

            $validated[] = array(
                'file' => $file,
                'original_name' => $this->sanitizeOriginalName(
                    $originalName
                ),
                'extension' => $extension,
                'mime_type' => $mimeType,
                'size' => $size
            );
        }

        return $validated;
    }

    /**
     * Store validated files and persist cs_ticket_attachments rows.
     */
    public function storeForMessage(
        $ticketNumber,
        $messageId,
        $files,
        $uploadedById = null
    ) {
        $validated = $this->validateFiles($files);

        if (empty($validated)) {
            return array();
        }

        $ticket = $this->attachmentModel
            ->getTicketByNumber($ticketNumber);

        if (!$ticket) {
            throw new \RuntimeException(
                'Ticket was not found for attachment storage.'
            );
        }

        $message = $this->attachmentModel
            ->getTicketMessage(
                $ticketNumber,
                $messageId
            );

        if (!$message) {
            throw new \RuntimeException(
                'Attachment message was not found.'
            );
        }

        $stored = array();

        try {
            foreach ($validated as $item) {
                $stored[] = $this->storeOne(
                    $ticketNumber,
                    $ticket,
                    $message,
                    $item,
                    $uploadedById
                );
            }

            return $stored;

        } catch (\Throwable $e) {
            /*
             * Remove any files/metadata already stored in this batch.
             */
            foreach ($stored as $storedItem) {
                if (
                    isset($storedItem['absolute_path'])
                    && is_file($storedItem['absolute_path'])
                ) {
                    @unlink($storedItem['absolute_path']);
                }

                if (!empty($storedItem['id'])) {
                    try {
                        $this->attachmentModel
                            ->hardDeleteAttachment(
                                $storedItem['id']
                            );
                    } catch (\Throwable $cleanupError) {
                        log_message(
                            'error',
                            'Customer Support Attachment Cleanup Error: '
                            . $cleanupError->getMessage()
                        );
                    }
                }
            }

            throw $e;
        }
    }

    /**
     * Store one file in private writable storage.
     */
    protected function storeOne(
        $ticketNumber,
        array $ticket,
        array $message,
        array $item,
        $uploadedById
    ) {
        $relativeDirectory =
            'uploads/customer-support/'
            . (int) $ticket['workspace_id']
            . '/tickets/'
            . (int) $ticket['id']
            . '/'
            . date('Y/m');

        $absoluteDirectory =
            rtrim(WRITEPATH, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . str_replace(
                '/',
                DIRECTORY_SEPARATOR,
                $relativeDirectory
            );

        if (!is_dir($absoluteDirectory)) {
            if (
                !@mkdir(
                    $absoluteDirectory,
                    0750,
                    true
                )
                && !is_dir($absoluteDirectory)
            ) {
                throw new \RuntimeException(
                    'Unable to create Customer Support attachment storage directory.'
                );
            }
        }

        $generatedName =
            bin2hex(random_bytes(16))
            . '.'
            . $item['extension'];

        $item['file']->move(
            $absoluteDirectory,
            $generatedName
        );

        $absolutePath =
            $absoluteDirectory
            . DIRECTORY_SEPARATOR
            . $generatedName;

        if (!is_file($absolutePath)) {
            throw new \RuntimeException(
                'Attachment storage failed.'
            );
        }

        $checksum = hash_file(
            'sha256',
            $absolutePath
        );

        if ($checksum === false) {
            @unlink($absolutePath);

            throw new \RuntimeException(
                'Unable to calculate attachment checksum.'
            );
        }

        $storageReference =
            $relativeDirectory
            . '/'
            . $generatedName;

        try {
            $attachmentId = $this->attachmentModel
                ->createAttachment(
                    $ticketNumber,
                    (int) $message['id'],
                    array(
                        'storage_provider' => 'LOCAL',
                        'storage_reference' => $storageReference,
                        'dms_document_id' => null,
                        'original_file_name' => $item['original_name'],
                        'file_name' => $generatedName,
                        'mime_type' => $item['mime_type'],
                        'file_size' => (int) $item['size'],
                        'checksum_sha256' => $checksum,
                        'uploaded_by_id' => $uploadedById
                    )
                );

        } catch (\Throwable $e) {
            @unlink($absolutePath);
            throw $e;
        }

        return array(
            'id' => $attachmentId,
            'message_id' => (int) $message['id'],
            'original_file_name' => $item['original_name'],
            'file_name' => $generatedName,
            'mime_type' => $item['mime_type'],
            'file_size' => (int) $item['size'],
            'storage_provider' => 'LOCAL',
            'storage_reference' => $storageReference,
            'checksum_sha256' => $checksum,
            'absolute_path' => $absolutePath
        );
    }

    /**
     * Store normalized raw email attachments.
     *
     * Each item must contain:
     *   name, mime_type, content
     *
     * This keeps inbound Email attachments inside the exact same private
     * storage + metadata model used by portal/internal uploads.
     */
    public function storeRawForMessage(
        $ticketNumber,
        $messageId,
        array $attachments,
        $uploadedById = null
    ) {
        if (empty($attachments)) {
            return array();
        }

        $maxFiles = $this->maxFiles();
        if (count($attachments) > $maxFiles) {
            throw new \InvalidArgumentException(
                'A maximum of ' . $maxFiles . ' email attachments is allowed per message.'
            );
        }

        $ticket = $this->attachmentModel->getTicketByNumber($ticketNumber);
        if (!$ticket) {
            throw new \RuntimeException('Ticket was not found for email attachment storage.');
        }

        $message = $this->attachmentModel->getTicketMessage($ticketNumber, $messageId);
        if (!$message) {
            throw new \RuntimeException('Email attachment message was not found.');
        }

        $totalSize = 0;
        $stored = array();

        foreach ($attachments as $attachment) {
            $originalName = isset($attachment['name'])
                ? $this->sanitizeOriginalName((string) $attachment['name'])
                : 'attachment';
            $content = isset($attachment['content']) ? (string) $attachment['content'] : '';
            $mimeType = strtolower(trim((string) (isset($attachment['mime_type']) ? $attachment['mime_type'] : 'application/octet-stream')));
            $size = strlen($content);

            if ($size <= 0) {
                continue;
            }

            if ($size > $this->maxFileBytes()) {
                throw new \InvalidArgumentException(
                    'Email attachment ' . $originalName . ' exceeds ' . $this->maxFileMbLabel() . ' MB.'
                );
            }

            $totalSize += $size;
            if ($totalSize > $this->maxTotalBytes()) {
                throw new \InvalidArgumentException(
                    'Combined email attachment size cannot exceed '
                    . (int) ceil($this->maxTotalBytes() / 1048576)
                    . ' MB.'
                );
            }

            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            if ($extension === '' || !isset($this->allowedTypes[$extension])) {
                throw new \InvalidArgumentException(
                    'Unsupported email attachment type: ' . $originalName
                    . '. Allowed: JPG, JPEG, PNG, WEBP, GIF, PDF, TXT, LOG and CSV.'
                );
            }

            if (!in_array($mimeType, $this->allowedTypes[$extension], true)) {
                throw new \InvalidArgumentException('Email attachment MIME type is not allowed for ' . $originalName . '.');
            }

            $relativeDirectory =
                'uploads/customer-support/'
                . (int) $ticket['workspace_id']
                . '/tickets/'
                . (int) $ticket['id']
                . '/'
                . date('Y/m');

            $absoluteDirectory =
                rtrim(WRITEPATH, DIRECTORY_SEPARATOR)
                . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $relativeDirectory);

            if (!is_dir($absoluteDirectory)) {
                if (!@mkdir($absoluteDirectory, 0750, true) && !is_dir($absoluteDirectory)) {
                    throw new \RuntimeException('Unable to create Customer Support email attachment directory.');
                }
            }

            $generatedName = bin2hex(random_bytes(16)) . '.' . $extension;
            $absolutePath = $absoluteDirectory . DIRECTORY_SEPARATOR . $generatedName;

            if (@file_put_contents($absolutePath, $content, LOCK_EX) === false) {
                throw new \RuntimeException('Unable to store email attachment ' . $originalName . '.');
            }

            @chmod($absolutePath, 0640);
            $checksum = hash_file('sha256', $absolutePath);
            if ($checksum === false) {
                @unlink($absolutePath);
                throw new \RuntimeException('Unable to calculate email attachment checksum.');
            }

            try {
                $attachmentId = $this->attachmentModel->createAttachment(
                    $ticketNumber,
                    (int) $message['id'],
                    array(
                        'storage_provider' => 'LOCAL',
                        'storage_reference' => $relativeDirectory . '/' . $generatedName,
                        'dms_document_id' => null,
                        'original_file_name' => $originalName,
                        'file_name' => $generatedName,
                        'mime_type' => $mimeType,
                        'file_size' => $size,
                        'checksum_sha256' => $checksum,
                        'uploaded_by_id' => $uploadedById
                    )
                );
            } catch (\Throwable $e) {
                @unlink($absolutePath);
                throw $e;
            }

            $stored[] = array(
                'id' => $attachmentId,
                'message_id' => (int) $message['id'],
                'original_file_name' => $originalName,
                'file_name' => $generatedName,
                'mime_type' => $mimeType,
                'file_size' => $size,
                'storage_provider' => 'LOCAL',
                'storage_reference' => $relativeDirectory . '/' . $generatedName,
                'checksum_sha256' => $checksum,
                'absolute_path' => $absolutePath
            );
        }

        return $stored;
    }

    /**
     * Get attachment metadata grouped by message ID.
     */
    public function getGroupedForTicket(
        $ticketNumber,
        $includeInternal = true,
        $audience = 'support'
    ) {
        $rows = $this->attachmentModel
            ->getTicketAttachments(
                $ticketNumber
            );

        $grouped = array();

        foreach ($rows as $row) {
            if (
                !$includeInternal
                && !empty($row['is_internal'])
            ) {
                continue;
            }

            $messageId = isset($row['message_id'])
                ? (int) $row['message_id']
                : 0;

            if ($messageId <= 0) {
                continue;
            }

            if (!isset($grouped[$messageId])) {
                $grouped[$messageId] = array();
            }

            $grouped[$messageId][] = $this->mapForView(
                $ticketNumber,
                $row,
                $audience
            );
        }

        return $grouped;
    }

    /**
     * Get one authorized attachment.
     *
     * $includeInternal must be false for customer-facing endpoints.
     */
    public function getAuthorizedAttachment(
        $ticketNumber,
        $attachmentId,
        $includeInternal = true
    ) {
        $row = $this->attachmentModel
            ->getTicketAttachment(
                $ticketNumber,
                $attachmentId
            );

        if (!$row) {
            return null;
        }

        if (
            !$includeInternal
            && !empty($row['is_internal'])
        ) {
            return null;
        }

        $row['absolute_path'] = $this->resolveAbsolutePath(
            $row
        );

        return $row;
    }

    /**
     * Resolve the private LOCAL file path securely.
     */
    public function resolveAbsolutePath(array $attachment)
    {
        if (
            !isset($attachment['storage_provider'])
            || strtoupper(
                (string) $attachment['storage_provider']
            ) !== 'LOCAL'
        ) {
            throw new \RuntimeException(
                'This attachment is not stored by the LOCAL provider.'
            );
        }

        $reference = isset($attachment['storage_reference'])
            ? trim((string) $attachment['storage_reference'])
            : '';

        if ($reference === '') {
            throw new \RuntimeException(
                'Attachment storage reference is missing.'
            );
        }

        $reference = str_replace(
            array('\\', "\0"),
            array('/', ''),
            $reference
        );

        if (
            strpos($reference, '../') !== false
            || strpos($reference, '..\\') !== false
        ) {
            throw new \RuntimeException(
                'Invalid attachment storage reference.'
            );
        }

        $baseDirectory = realpath(
            rtrim(WRITEPATH, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'uploads'
            . DIRECTORY_SEPARATOR
            . 'customer-support'
        );

        if ($baseDirectory === false) {
            throw new \RuntimeException(
                'Customer Support attachment storage is unavailable.'
            );
        }

        $candidate =
            rtrim(WRITEPATH, DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . str_replace(
                '/',
                DIRECTORY_SEPARATOR,
                ltrim($reference, '/')
            );

        $resolved = realpath($candidate);

        if (
            $resolved === false
            || !is_file($resolved)
        ) {
            throw new \RuntimeException(
                'Attachment file was not found.'
            );
        }

        $basePrefix =
            rtrim(
                $baseDirectory,
                DIRECTORY_SEPARATOR
            )
            . DIRECTORY_SEPARATOR;

        if (
            strpos(
                $resolved,
                $basePrefix
            ) !== 0
        ) {
            throw new \RuntimeException(
                'Attachment path is outside Customer Support storage.'
            );
        }

        return $resolved;
    }

    /**
     * Map database metadata for Ticket Detail UI.
     */
    protected function mapForView(
        $ticketNumber,
        array $row,
        $audience = 'support'
    ) {
        $attachmentId = isset($row['id'])
            ? (int) $row['id']
            : 0;

        $mimeType = isset($row['mime_type'])
            ? (string) $row['mime_type']
            : '';

        $routePrefix =
            strtolower(
                trim(
                    (string) $audience
                )
            ) === 'customer'
                ? 'customer-support/portal/tickets/'
                : 'customer-support/tickets/';

        return array(
            'id' => $attachmentId,
            'message_id' => isset($row['message_id'])
                ? (int) $row['message_id']
                : 0,
            'name' => isset($row['original_file_name'])
                ? (string) $row['original_file_name']
                : 'Attachment',
            'mime_type' => $mimeType,
            'file_size' => isset($row['file_size'])
                ? (int) $row['file_size']
                : 0,
            'file_size_label' => $this->formatBytes(
                isset($row['file_size'])
                    ? (int) $row['file_size']
                    : 0
            ),
            'is_image' => strpos(
                strtolower($mimeType),
                'image/'
            ) === 0,
            'is_internal' => !empty($row['is_internal']),
            'view_url' => site_url(
                $routePrefix
                . rawurlencode((string) $ticketNumber)
                . '/attachments/'
                . $attachmentId
                . '/view'
            ),
            'download_url' => site_url(
                $routePrefix
                . rawurlencode((string) $ticketNumber)
                . '/attachments/'
                . $attachmentId
                . '/download'
            )
        );
    }

    /**
     * Detect MIME using server-side fileinfo.
     */
    protected function detectMimeType($file)
    {
        $tempName = method_exists($file, 'getTempName')
            ? (string) $file->getTempName()
            : '';

        if (
            $tempName !== ''
            && is_file($tempName)
            && function_exists('finfo_open')
        ) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);

            if ($finfo) {
                $mime = @finfo_file(
                    $finfo,
                    $tempName
                );

                finfo_close($finfo);

                if (
                    is_string($mime)
                    && $mime !== ''
                ) {
                    return strtolower($mime);
                }
            }
        }

        if (method_exists($file, 'getMimeType')) {
            $mime = (string) $file->getMimeType();

            if ($mime !== '') {
                return strtolower($mime);
            }
        }

        return '';
    }

    /**
     * Keep user-visible file names safe and bounded.
     */
    protected function sanitizeOriginalName($name)
    {
        $name = basename(
            str_replace('\\', '/', (string) $name)
        );

        $name = preg_replace(
            '/[\x00-\x1F\x7F]+/u',
            '',
            $name
        );

        $name = trim((string) $name);

        if ($name === '') {
            $name = 'attachment';
        }

        if (strlen($name) > 255) {
            $extension = pathinfo(
                $name,
                PATHINFO_EXTENSION
            );

            $stem = pathinfo(
                $name,
                PATHINFO_FILENAME
            );

            $suffix = $extension !== ''
                ? '.' . $extension
                : '';

            $name = substr(
                $stem,
                0,
                max(1, 255 - strlen($suffix))
            ) . $suffix;
        }

        return $name;
    }

    /**
     * Human-readable file size.
     */
    protected function formatBytes($bytes)
    {
        $bytes = max(0, (int) $bytes);

        if ($bytes < 1024) {
            return $bytes . ' B';
        }

        if ($bytes < 1048576) {
            return number_format(
                $bytes / 1024,
                1
            ) . ' KB';
        }

        return number_format(
            $bytes / 1048576,
            1
        ) . ' MB';
    }
}
