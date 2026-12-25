<?php

namespace App\Services\Messaging;

use Config\Messaging\Storage;

/**
 * Server-authoritative validation and naming for Messaging uploads.
 *
 * PHP 7.4 compatible.
 */
class MessagingAttachmentService
{
    public function validateUpload($file): array
    {
        if (!is_object($file)
            || !method_exists($file, 'isValid')
            || !method_exists($file, 'getTempName')) {
            throw new \InvalidArgumentException('The uploaded file is invalid.');
        }

        if (!$file->isValid() || $file->hasMoved()) {
            throw new \InvalidArgumentException('The uploaded file could not be processed.');
        }

        return $this->validatePath(
            (string) $file->getTempName(),
            (string) $file->getClientName(),
            (int) $file->getSize()
        );
    }

    public function validatePath(string $temporaryPath, string $clientName, int $reportedSize = 0): array
    {
        if ($temporaryPath === '' || !is_file($temporaryPath) || !is_readable($temporaryPath)) {
            throw new \InvalidArgumentException('The uploaded file could not be read.');
        }

        $originalName = $this->safeOriginalName($clientName);
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, Storage::ALLOWED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException('File type not allowed: ' . $originalName);
        }

        $actualSize = filesize($temporaryPath);
        $size = $actualSize === false ? $reportedSize : (int) $actualSize;
        if ($size <= 0) {
            throw new \InvalidArgumentException('Empty files cannot be attached.');
        }
        if ($size > Storage::MAX_ATTACHMENT_BYTES) {
            throw new \InvalidArgumentException('File is too large: ' . $originalName);
        }

        $mimeType = $this->detectMimeType($temporaryPath);
        $allowedMimes = isset(Storage::ALLOWED_MIME_TYPES[$extension])
            ? Storage::ALLOWED_MIME_TYPES[$extension]
            : array();
        if ($mimeType === '' || !in_array($mimeType, $allowedMimes, true)) {
            throw new \InvalidArgumentException('File content does not match an allowed type: ' . $originalName);
        }

        if (in_array($extension, Storage::IMAGE_EXTENSIONS, true)) {
            $image = @getimagesize($temporaryPath);
            if (!is_array($image) || empty($image['mime']) || $image['mime'] !== $mimeType) {
                throw new \InvalidArgumentException('The image file is invalid: ' . $originalName);
            }
        }

        if (in_array($extension, array('docx', 'xlsx'), true)
            && !$this->isValidOpenXmlContainer($temporaryPath, $extension)) {
            throw new \InvalidArgumentException('The Office document structure is invalid: ' . $originalName);
        }

        return array(
            'original_name' => $originalName,
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
            'is_image' => in_array($extension, Storage::IMAGE_EXTENSIONS, true) ? 1 : 0,
        );
    }

    public function generateStoredName(string $extension): string
    {
        $extension = strtolower(trim($extension));
        if (!in_array($extension, Storage::ALLOWED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException('Unable to generate an attachment filename.');
        }
        return bin2hex(random_bytes(24)) . '.' . $extension;
    }

    public function isInlineImage(array $attachment): bool
    {
        $extension = strtolower((string) ($attachment['extension'] ?? ''));
        $mimeType = strtolower((string) ($attachment['mime_type'] ?? ''));
        return in_array($extension, Storage::IMAGE_EXTENSIONS, true)
            && in_array($mimeType, array('image/jpeg', 'image/png', 'image/webp'), true);
    }

    private function safeOriginalName(string $clientName): string
    {
        $clientName = str_replace(chr(0), '', $clientName);
        $clientName = basename(str_replace('\\', '/', $clientName));
        $clientName = preg_replace('/[\x00-\x1F\x7F]+/u', '', $clientName);
        $clientName = trim((string) $clientName, " .\t\n\r\0\x0B");
        if ($clientName === '') {
            throw new \InvalidArgumentException('The uploaded filename is invalid.');
        }
        if (mb_strlen($clientName) > Storage::MAX_ORIGINAL_NAME_LENGTH) {
            $extension = (string) pathinfo($clientName, PATHINFO_EXTENSION);
            $base = (string) pathinfo($clientName, PATHINFO_FILENAME);
            $suffix = $extension !== '' ? '.' . $extension : '';
            $clientName = mb_substr($base, 0, Storage::MAX_ORIGINAL_NAME_LENGTH - mb_strlen($suffix)) . $suffix;
        }
        return $clientName;
    }

    private function detectMimeType(string $path): string
    {
        if (class_exists('finfo')) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($path);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($path);
            if (is_string($mime) && $mime !== '') {
                return $mime;
            }
        }
        return '';
    }

    private function isValidOpenXmlContainer(string $path, string $extension): bool
    {
        $requiredEntry = $extension === 'docx' ? 'word/document.xml' : 'xl/workbook.xml';
        if (class_exists('ZipArchive')) {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) {
                return false;
            }
            $valid = $zip->locateName('[Content_Types].xml') !== false
                && $zip->locateName($requiredEntry) !== false;
            $zip->close();
            return $valid;
        }

        // ZIP central-directory entry names remain plain text even when file
        // contents are compressed. This fallback keeps PHP installations
        // without ext-zip functional while still rejecting arbitrary ZIPs.
        $bytes = @file_get_contents($path);
        return is_string($bytes)
            && strpos($bytes, '[Content_Types].xml') !== false
            && strpos($bytes, $requiredEntry) !== false;
    }
}
