<?php

namespace App\Services\HRMS\Recruitment;

use App\Services\HRMS\HRMSStorageService;

/**
 * Secure storage for HR-prepared LOI PDFs and candidate pre-offer documents.
 * Files stay under private HRMS candidate storage — never a public web directory.
 */
class PreOfferDocumentStorage
{
    /** @var HRMSStorageService */
    private $storage;

    /** @var string[] */
    private $candidateAllowedExtensions = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx');

    /** @var string[] */
    private $candidateAllowedMimes = array(
        'application/pdf',
        'image/jpeg',
        'image/png',
        'image/webp',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'application/octet-stream',
    );

    public function __construct(?HRMSStorageService $storage = null)
    {
        $this->storage = $storage ?: new HRMSStorageService();
    }

    /** @param object $uploadedFile CodeIgniter UploadedFile */
    public function storeLoi($uploadedFile, $brandId, int $applicationId, int $caseId): array
    {
        if (!$uploadedFile || !is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            return array('success'=>false, 'message'=>'Select a valid LOI PDF.');
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            return array('success'=>false, 'message'=>'The uploaded LOI file was already processed.');
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0 || $caseId <= 0) {
            return array('success'=>false, 'message'=>'The LOI storage target is invalid.');
        }

        $originalName = method_exists($uploadedFile, 'getClientName') ? (string)$uploadedFile->getClientName() : 'Letter-of-Intent.pdf';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension !== 'pdf') {
            return array('success'=>false, 'message'=>'LOI must be uploaded as a PDF file.');
        }

        $size = method_exists($uploadedFile, 'getSize') ? (int)$uploadedFile->getSize() : 0;
        if ($size <= 0 || $size > 10 * 1024 * 1024) {
            return array('success'=>false, 'message'=>'LOI PDF must be between 1 byte and 10 MB.');
        }

        $mime = method_exists($uploadedFile, 'getMimeType') ? strtolower((string)$uploadedFile->getMimeType()) : '';
        if ($mime === '' && method_exists($uploadedFile, 'getClientMimeType')) {
            $mime = strtolower((string)$uploadedFile->getClientMimeType());
        }
        if (!in_array($mime, array('application/pdf','application/octet-stream'), true)) {
            return array('success'=>false, 'message'=>'The selected file is not a valid PDF upload.');
        }

        $dirKey = $this->storage->candidateKey($brandId, 'pre-offer/' . $applicationId . '/' . $caseId . '/loi');
        try {
            $targetDir = $this->storage->ensureDirectory($dirKey);
        } catch (\Throwable $e) {
            log_message('error', 'Pre-offer LOI storage directory failed: ' . $e->getMessage());
            return array('success'=>false, 'message'=>'Unable to prepare secure LOI storage.');
        }

        try {
            $storedName = $this->storage->makeStoredFileName($originalName, 'loi', 'pdf');
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (\Throwable $e) {
            log_message('error', 'Pre-offer LOI storage failed: ' . $e->getMessage());
            return array('success'=>false, 'message'=>'Unable to store the LOI securely.');
        }

        $storagePath = str_replace('\\', '/', $dirKey . '/' . $storedName);
        $absolute = $this->resolve($storagePath);
        if ($absolute === '' || !is_file($absolute)) {
            return array('success'=>false, 'message'=>'Unable to verify the stored LOI.');
        }

        $handle = @fopen($absolute, 'rb');
        $signature = $handle ? (string)fread($handle, 5) : '';
        if ($handle) { fclose($handle); }
        if ($signature !== '%PDF-') {
            @unlink($absolute);
            return array('success'=>false, 'message'=>'The uploaded file does not contain a valid PDF signature.');
        }

        return array(
            'success'=>true,
            'storage_path'=>$storagePath,
            'original_name'=>basename(str_replace('\\', '/', $originalName)),
            'mime_type'=>'application/pdf',
            'size_bytes'=>$size,
            'sha256'=>hash_file('sha256', $absolute),
            'uploaded_at'=>date('Y-m-d H:i:s'),
        );
    }

    /**
     * Store a candidate-uploaded pre-offer requirement document (private storage).
     *
     * @param object $uploadedFile CodeIgniter UploadedFile
     * @return array{success:bool,message?:string,storage_path?:string,original_name?:string,mime_type?:string,size_bytes?:int,sha256?:string,uploaded_at?:string}
     */
    public function storeCandidateDocument($uploadedFile, $brandId, int $applicationId, int $caseId, int $documentId, string $documentKey = 'document'): array
    {
        if (!$uploadedFile || !is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            return array('success' => false, 'message' => 'Select a valid document file.');
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            return array('success' => false, 'message' => 'The uploaded file was already processed.');
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0 || $caseId <= 0 || $documentId <= 0) {
            return array('success' => false, 'message' => 'The document storage target is invalid.');
        }

        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : 'document.bin';
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension === '' && method_exists($uploadedFile, 'getExtension')) {
            $extension = strtolower((string) $uploadedFile->getExtension());
        }
        if ($extension === '' || !in_array($extension, $this->candidateAllowedExtensions, true)) {
            return array('success' => false, 'message' => 'Unsupported document type. Use PDF, image, or Word files.');
        }

        $size = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($size <= 0 || $size > 10 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Document must be between 1 byte and 10 MB.');
        }

        $mime = method_exists($uploadedFile, 'getMimeType') ? strtolower((string) $uploadedFile->getMimeType()) : '';
        if ($mime === '' && method_exists($uploadedFile, 'getClientMimeType')) {
            $mime = strtolower((string) $uploadedFile->getClientMimeType());
        }
        if ($mime === '' || !in_array($mime, $this->candidateAllowedMimes, true)) {
            return array('success' => false, 'message' => 'The uploaded file content type is not allowed.');
        }

        $label = preg_replace('/[^a-z0-9_\-]+/i', '_', strtolower(trim($documentKey)));
        if ($label === '' || $label === null) {
            $label = 'document';
        }

        $dirKey = $this->storage->candidateKey(
            $brandId,
            'pre-offer/' . $applicationId . '/' . $caseId . '/docs/' . $documentId
        );
        try {
            $targetDir = $this->storage->ensureDirectory($dirKey);
        } catch (\Throwable $e) {
            log_message('error', 'Pre-offer candidate document directory failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to prepare secure document storage.');
        }

        try {
            $storedName = $this->storage->makeStoredFileName($originalName, $label, $extension);
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (\Throwable $e) {
            log_message('error', 'Pre-offer candidate document storage failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to store the document securely.');
        }

        $storagePath = str_replace('\\', '/', $dirKey . '/' . $storedName);
        $absolute = $this->resolveCandidateDocument($storagePath, $brandId, $applicationId, $caseId, $documentId);
        if ($absolute === '' || !is_file($absolute)) {
            return array('success' => false, 'message' => 'Unable to verify the stored document.');
        }

        if ($extension === 'pdf') {
            $handle = @fopen($absolute, 'rb');
            $signature = $handle ? (string) fread($handle, 5) : '';
            if ($handle) {
                fclose($handle);
            }
            if ($signature !== '%PDF-') {
                @unlink($absolute);
                return array('success' => false, 'message' => 'The uploaded PDF does not contain a valid PDF signature.');
            }
            $mime = 'application/pdf';
        }

        return array(
            'success' => true,
            'storage_path' => $storagePath,
            'original_name' => basename(str_replace('\\', '/', $originalName)),
            'mime_type' => $mime,
            'size_bytes' => $size,
            'sha256' => hash_file('sha256', $absolute),
            'uploaded_at' => date('Y-m-d H:i:s'),
        );
    }

    public function resolve(string $storagePath): string
    {
        $path = ltrim(str_replace('\\', '/', trim($storagePath)), '/');
        if ($path === '' || strpos($path, '..') !== false) {
            return '';
        }
        $expected = '/hrms/recruitment/pre-offer/';
        if (strpos('/' . $path, $expected) === false || strpos($path, 'candidates/') !== 0) {
            return '';
        }
        return $this->storage->resolveExistingFile($path);
    }

    /**
     * Resolve a candidate pre-offer document path with optional ownership checks.
     * When ownership IDs are provided, the path must contain those segments.
     */
    public function resolveCandidateDocument(
        string $storagePath,
        $brandId = 0,
        int $applicationId = 0,
        int $caseId = 0,
        int $documentId = 0
    ): string {
        $path = ltrim(str_replace('\\', '/', trim($storagePath)), '/');
        if ($path === '' || strpos($path, '..') !== false) {
            return '';
        }
        if (strpos($path, 'candidates/') !== 0) {
            return '';
        }
        if (strpos('/' . $path, '/hrms/recruitment/pre-offer/') === false) {
            return '';
        }
        // Candidate docs live under .../pre-offer/{applicationId}/{caseId}/docs/{documentId}/
        if (strpos($path, '/docs/') === false && strpos($path, '/loi/') === false) {
            // Allow legacy paths that still sit under pre-offer but reject clearly foreign keys.
            if (strpos($path, '/pre-offer/') === false) {
                return '';
            }
        }

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '') {
            $brandNeedle = 'candidates/' . $brandId . '/';
            if (strpos($path, $brandNeedle) !== 0 && strpos($path, 'files/' . $brandNeedle) !== 0) {
                return '';
            }
        }
        if ($applicationId > 0 && strpos($path, '/pre-offer/' . $applicationId . '/') === false) {
            return '';
        }
        if ($caseId > 0 && strpos($path, '/' . $caseId . '/') === false) {
            return '';
        }
        if ($documentId > 0 && strpos($path, '/docs/' . $documentId . '/') === false) {
            return '';
        }

        $absolute = $this->storage->resolveExistingFile($path);
        if ($absolute === '' || !is_file($absolute)) {
            return '';
        }

        $normalized = str_replace('\\', '/', $absolute);
        if (stripos($normalized, '/hrms/recruitment/pre-offer/') === false) {
            return '';
        }

        return $absolute;
    }
}
