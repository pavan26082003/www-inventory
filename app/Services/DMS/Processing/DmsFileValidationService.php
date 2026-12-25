<?php

namespace App\Services\Dms\Processing;

/**
 * Reusable secure file validation for processing / future API uploads.
 * Does not replace the existing upload endpoint validators.
 * PHP 7.4.33 compatible.
 */
class DmsFileValidationService
{
    /** @var DmsProcessingDb */
    protected $h;

    public function __construct(DmsProcessingDb $helper = null)
    {
        $this->h = $helper ? $helper : new DmsProcessingDb();
    }

    /**
     * @param string $clientName
     * @param string $absolutePath
     * @param array  $options
     * @return array
     */
    public function validateStoredFile($clientName, $absolutePath, array $options = array())
    {
        $clientName = (string) $clientName;
        if ($clientName === '' || preg_match('/[\\\\\\/]|\\.\\./', $clientName)) {
            return $this->fail('INVALID_FILENAME', 'Invalid file name.');
        }
        if (preg_match('/\\.(php|phtml|phar|exe|bat|cmd|sh|js)(\\.|$)/i', $clientName)) {
            return $this->fail('DANGEROUS_FILENAME', 'Blocked dangerous file name pattern.');
        }
        $ext = strtolower(pathinfo($clientName, PATHINFO_EXTENSION));
        $blocked = array('html', 'htm', 'svg', 'xhtml', 'exe', 'bat', 'cmd', 'com', 'scr', 'dll', 'php', 'phtml', 'phar', 'js', 'sh', 'vbs', 'ps1');
        if (in_array($ext, $blocked, true)) {
            return $this->fail('BLOCKED_EXTENSION', 'Blocked file type for security reasons.');
        }
        $allowed = isset($options['allowed_extensions']) && is_array($options['allowed_extensions'])
            ? $options['allowed_extensions']
            : array(
                'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx',
                'png', 'jpg', 'jpeg', 'gif', 'webp',
                'txt', 'csv', 'json', 'xml', 'log',
                'mp4', 'webm', 'mov',
                'mp3', 'wav', 'm4a',
                'zip',
            );
        if ($ext === '' || !in_array($ext, $allowed, true)) {
            return $this->fail('UNSUPPORTED_FORMAT', 'Unsupported file format.');
        }
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return $this->fail('FILE_MISSING', 'Uploaded file is missing.');
        }
        $size = (int) filesize($absolutePath);
        if ($size <= 0) {
            return $this->fail('EMPTY_FILE', 'Uploaded file is empty.');
        }
        $maxMb = isset($options['max_file_size_mb']) ? (int) $options['max_file_size_mb'] : 25;
        if ($maxMb < 1) {
            $maxMb = 1;
        }
        if ($maxMb > 100) {
            $maxMb = 100;
        }
        if ($size > ($maxMb * 1024 * 1024)) {
            return $this->fail('FILE_TOO_LARGE', 'File exceeds maximum allowed size.');
        }

        $mime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = (string) finfo_file($finfo, $absolutePath);
                finfo_close($finfo);
            }
        }

        if (in_array($ext, array('zip', 'docx', 'xlsx', 'pptx'), true) || $mime === 'application/zip') {
            $zipCheck = $this->validateZip($absolutePath);
            if (empty($zipCheck['success'])) {
                return $zipCheck;
            }
        }

        if ($ext === 'pdf') {
            $head = @file_get_contents($absolutePath, false, null, 0, 2048);
            if (!is_string($head) || strpos($head, '%PDF') !== 0) {
                return $this->fail('CORRUPT_FILE', 'PDF file appears corrupt.');
            }
            if (preg_match('/\\/Encrypt\\b/', $head) || $this->pdfLooksEncrypted($absolutePath)) {
                return $this->fail('PASSWORD_PROTECTED_PDF', 'Password-protected PDFs are not allowed.');
            }
        }

        return array(
            'success' => true,
            'extension' => $ext,
            'mime_type' => $mime,
            'file_size' => $size,
            'file_hash' => hash_file('sha256', $absolutePath),
        );
    }

    /**
     * @param string $absolutePath
     * @return array
     */
    protected function validateZip($absolutePath)
    {
        if (!class_exists('ZipArchive')) {
            return array('success' => true);
        }
        $zip = new \ZipArchive();
        if ($zip->open($absolutePath) !== true) {
            return $this->fail('CORRUPT_FILE', 'Archive could not be opened.');
        }
        $maxEntries = (int) $this->h->cfg('zip_max_entries', 200);
        $maxBytes = (int) $this->h->cfg('zip_max_uncompressed_bytes', 104857600);
        $entries = $zip->numFiles;
        if ($entries > $maxEntries) {
            $zip->close();
            return $this->fail('ZIP_TOO_MANY_ENTRIES', 'Archive contains too many entries.');
        }
        $total = 0;
        for ($i = 0; $i < $entries; $i++) {
            $stat = $zip->statIndex($i);
            $name = isset($stat['name']) ? (string) $stat['name'] : '';
            if ($name === '' || strpos($name, '..') !== false || preg_match('#^[/\\\\]#', $name) || preg_match('#^[A-Za-z]:#', $name)) {
                $zip->close();
                return $this->fail('ZIP_TRAVERSAL', 'Archive contains an unsafe entry path.');
            }
            $total += isset($stat['size']) ? (int) $stat['size'] : 0;
            if ($total > $maxBytes) {
                $zip->close();
                return $this->fail('ZIP_TOO_LARGE', 'Archive uncompressed size exceeds the limit.');
            }
        }
        $zip->close();
        return array('success' => true);
    }

    /**
     * @param string $absolutePath
     * @return bool
     */
    protected function pdfLooksEncrypted($absolutePath)
    {
        $chunk = @file_get_contents($absolutePath, false, null, 0, 200000);
        if (!is_string($chunk)) {
            return false;
        }
        return (bool) preg_match('/\\/Encrypt\\s+\\d+/', $chunk);
    }

    /**
     * @param string $code
     * @param string $message
     * @return array
     */
    protected function fail($code, $message)
    {
        return array(
            'success' => false,
            'error_code' => $code,
            'safe_error_message' => $message,
        );
    }
}
