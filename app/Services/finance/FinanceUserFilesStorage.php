<?php

namespace App\Services\finance;

/**
 * Finance document storage under the shared per-user vault:
 *   files/users/{external_user_id}/finance/{category}/{uuid}/filename
 *
 * Matches the HRMS pattern (files/users/{id}/hrms/...).
 */
class FinanceUserFilesStorage
{
    public const MODULE = 'finance';

    /**
     * Build relative dir only (no mkdir). Use ensureDocumentDirectory when writing files.
     *
     * @param int         $externalUserId Main website / Factor user id (e.g. 177)
     * @param string      $category       e.g. voucher_imports, receipts, bank_statements
     * @param string|null $documentUuid   Optional folder id; generated when empty
     * @return array{relative_dir:string,document_uuid:string,external_user_id:int,category:string}
     */
    public function buildRelativeDirectory(int $externalUserId, string $category, ?string $documentUuid = null): array
    {
        $externalUserId = max(0, $externalUserId);
        if ($externalUserId <= 0) {
            $externalUserId = (int) (getenv('FINANCE_SYSTEM_USER_ID') ?: 177);
        }

        $category = $this->sanitizeSegment($category);
        $documentUuid = trim((string) $documentUuid);
        if ($documentUuid === '') {
            $documentUuid = $this->generateUuid();
        }

        $relativeDir = 'files/users/' . $externalUserId . '/' . self::MODULE . '/' . $category . '/' . $documentUuid . '/';

        return array(
            'relative_dir' => $relativeDir,
            'document_uuid' => $documentUuid,
            'external_user_id' => $externalUserId,
            'category' => $category,
        );
    }

    /**
     * @param int         $externalUserId Main website / Factor user id (e.g. 177)
     * @param string      $category       e.g. voucher_imports, receipts, bank_statements
     * @param string|null $documentUuid   Optional folder id; generated when empty
     * @return array{relative_dir:string,absolute_dir:string,document_uuid:string}
     */
    public function ensureDocumentDirectory(int $externalUserId, string $category, ?string $documentUuid = null): array
    {
        $meta = $this->buildRelativeDirectory($externalUserId, $category, $documentUuid);
        $absoluteDir = $this->absoluteFromRelative($meta['relative_dir']);

        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
            throw new \RuntimeException('Unable to create Finance document storage folder: ' . $meta['relative_dir']);
        }

        return array(
            'relative_dir' => $meta['relative_dir'],
            'absolute_dir' => $absoluteDir,
            'document_uuid' => $meta['document_uuid'],
        );
    }

    /**
     * Move an uploaded file into the Finance user vault.
     *
     * @param object $uploadedFile CodeIgniter UploadedFile
     * @param int    $externalUserId
     * @param string $category
     * @param string $storedName    Final filename (must already be safe)
     * @return array{relative_path:string,absolute_path:string,stored_name:string,document_uuid:string}
     */
    public function storeUploadedFile($uploadedFile, int $externalUserId, string $category, string $storedName): array
    {
        $dir = $this->ensureDocumentDirectory($externalUserId, $category);
        $storedName = $this->sanitizeFileName($storedName);

        if (!is_object($uploadedFile) || !method_exists($uploadedFile, 'move')) {
            throw new \InvalidArgumentException('Invalid uploaded file.');
        }

        $uploadedFile->move($dir['absolute_dir'], $storedName, true);

        $absolutePath = rtrim($dir['absolute_dir'], DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $storedName;
        $relativePath = str_replace('\\', '/', $dir['relative_dir'] . $storedName);

        return array(
            'relative_path' => $relativePath,
            'absolute_path' => $absolutePath,
            'stored_name' => $storedName,
            'document_uuid' => $dir['document_uuid'],
        );
    }

    /**
     * Build a relative receipt path (metadata / callback use; may not exist on disk yet).
     * Uses a stable per-receipt folder so the same receipt_no maps to the same path.
     */
    public function buildReceiptRelativePath(int $externalUserId, string $receiptNo): string
    {
        $receiptNo = $this->sanitizeFileName(trim($receiptNo));
        if ($receiptNo === '') {
            $receiptNo = 'receipt_' . date('YmdHis');
        }
        if (strtolower(pathinfo($receiptNo, PATHINFO_EXTENSION)) !== 'pdf') {
            $receiptNo .= '.pdf';
        }

        $folderKey = strtolower(pathinfo($receiptNo, PATHINFO_FILENAME));
        $folderKey = $this->sanitizeSegment($folderKey !== '' ? $folderKey : 'receipt');
        $dir = $this->buildRelativeDirectory($externalUserId, 'receipts', $folderKey);

        return str_replace('\\', '/', $dir['relative_dir'] . $receiptNo);
    }

    /**
     * Resolve a stored relative path to an absolute filesystem path.
     * Supports new files/users/... paths and legacy writable/uploads/finance/... paths.
     */
    public function resolveAbsolutePath(string $relativePath): string
    {
        $relativePath = str_replace('\\', '/', trim($relativePath));
        $relativePath = ltrim($relativePath, '/');

        if ($relativePath === '' || strpos($relativePath, '..') !== false) {
            return '';
        }

        // New vault (public web root)
        if (strpos($relativePath, 'files/users/') === 0) {
            $absolute = $this->absoluteFromRelative($relativePath);
            return is_file($absolute) ? $absolute : '';
        }

        // Legacy writable uploads
        if (strpos($relativePath, 'uploads/finance/') === 0) {
            $writeRoot = defined('WRITEPATH') ? \WRITEPATH : (rtrim(getcwd(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR);
            $absolute = rtrim($writeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
            return is_file($absolute) ? $absolute : '';
        }

        // Fallback: try FCPATH then WRITEPATH
        $fc = $this->absoluteFromRelative($relativePath);
        if (is_file($fc)) {
            return $fc;
        }

        $writeRoot = defined('WRITEPATH') ? \WRITEPATH : (rtrim(getcwd(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'writable' . DIRECTORY_SEPARATOR);
        $wp = rtrim($writeRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        return is_file($wp) ? $wp : '';
    }

    public function sanitizeSegment(string $segment): string
    {
        $segment = strtolower(trim($segment));
        $segment = preg_replace('/[^a-z0-9_-]+/', '-', $segment);
        $segment = trim((string) $segment, '-');

        return $segment !== '' ? $segment : 'general';
    }

    public function sanitizeFileName(string $fileName): string
    {
        $fileName = trim(str_replace('\\', '/', $fileName));
        $fileName = basename($fileName);
        $fileName = preg_replace('/[^A-Za-z0-9._-]+/', '_', $fileName);
        $fileName = trim((string) $fileName, '._');

        return $fileName !== '' ? $fileName : ('file_' . date('YmdHis'));
    }

    protected function absoluteFromRelative(string $relativePath): string
    {
        $relativePath = str_replace('\\', '/', ltrim($relativePath, '/'));
        $root = defined('FCPATH') ? \FCPATH : (rtrim(getcwd(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);

        return rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);
    }

    protected function generateUuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
