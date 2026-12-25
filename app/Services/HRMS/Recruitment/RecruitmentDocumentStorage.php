<?php

namespace App\Services\HRMS\Recruitment;

use App\Services\HRMS\HRMSStorageService;

/**
 * Shared Recruitment document storage via HRMSStorageService.
 *
 * Public application uploads use the existing recruitment tree:
 *   {FCPATH}/files/hrms/recruitment/{brandId}/forms/{formId}/{uuid}/{file}
 * The company segment is the form record's canonical Factor brand id.
 * Legacy numeric folders (hrms/recruitment/1 and candidates/1) stay readable.
 *
 * Onboarding checklist + signed acknowledgements (confidential, stream-only):
 *   candidates/{brandId}/hrms/recruitment/onboarding/...
 *
 * PHP 7.4 compatible.
 */
class RecruitmentDocumentStorage
{
    /** @var HRMSStorageService */
    protected $storage;

    public function __construct(?HRMSStorageService $storage = null)
    {
        $this->storage = $storage ?: new HRMSStorageService();
    }

    /**
     * Store an onboarding checklist document outside direct public URL access.
     *
     * @param object $uploadedFile CodeIgniter UploadedFile
     */
    public function storeOnboardingFile($uploadedFile, $brandId, int $onboardingId, int $checklistId): array
    {
        if (!$uploadedFile || !is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            return array('success' => false, 'message' => 'Select a valid document file.');
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            return array('success' => false, 'message' => 'The uploaded file was already processed.');
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $onboardingId <= 0 || $checklistId <= 0) {
            return array('success' => false, 'message' => 'The onboarding document target is invalid.');
        }

        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : 'document.bin';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx');
        if (!in_array($extension, $allowedExtensions, true)) {
            return array('success' => false, 'message' => 'Unsupported document type. Use PDF, image, or Word files.');
        }
        $size = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($size <= 0 || $size > 10 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Document must be between 1 byte and 10 MB.');
        }
        $mime = method_exists($uploadedFile, 'getMimeType') ? strtolower((string) $uploadedFile->getMimeType()) : '';
        $allowedMimes = array(
            'application/pdf', 'image/jpeg', 'image/png', 'image/webp',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip', 'application/octet-stream',
        );
        if ($mime === '' || !in_array($mime, $allowedMimes, true)) {
            return array('success' => false, 'message' => 'The uploaded file content type is not allowed.');
        }

        $uuid = $this->uuid();
        $storageKeyDir = $this->storage->candidateKey(
            $brandId,
            'onboarding/documents/' . $onboardingId . '/' . $checklistId . '/' . $uuid
        );
        try {
            $targetDir = $this->storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }

        $storedName = 'document_' . date('YmdHis') . '_' . substr(str_replace('-', '', $this->uuid()), 0, 12) . '.' . $extension;
        try {
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (\Throwable $e) {
            log_message('error', 'Secure onboarding document storage failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to store the onboarding document securely.');
        }
        $relativePath = str_replace('\\', '/', $storageKeyDir . '/' . $storedName);
        $absolutePath = $this->resolveOnboardingFile($relativePath);
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return array('success' => false, 'message' => 'Unable to verify the stored onboarding document.');
        }
        return array(
            'success' => true,
            'storage_path' => $relativePath,
            'original_name' => basename(str_replace('\\', '/', $originalName)),
            'mime_type' => $mime,
            'size_bytes' => $size,
            'sha256' => hash_file('sha256', $absolutePath),
        );
    }

    /**
     * Store a simple HR-managed onboarding upload (joining / HR / asset handover document).
     * These uploads are intentionally not template-driven and are never candidate-facing.
     *
     * @param object $uploadedFile CodeIgniter UploadedFile
     */
    public function storeSimpleOnboardingUpload($uploadedFile, $brandId, int $onboardingId, string $category): array
    {
        if (!$uploadedFile || !is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            return array('success' => false, 'message' => 'Select a valid document file.');
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            return array('success' => false, 'message' => 'The uploaded file was already processed.');
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $onboardingId <= 0) {
            return array('success' => false, 'message' => 'The onboarding upload target is invalid.');
        }

        $category = strtolower(trim($category));
        if (!in_array($category, array('joining_document','asset_handover','other'), true)) {
            $category = 'joining_document';
        }
        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : 'document.bin';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx');
        if (!in_array($extension, $allowedExtensions, true)) {
            return array('success' => false, 'message' => 'Unsupported document type. Use PDF, image, or Word files.');
        }
        $size = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($size <= 0 || $size > 10 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Document must be between 1 byte and 10 MB.');
        }
        $mime = method_exists($uploadedFile, 'getMimeType') ? strtolower((string) $uploadedFile->getMimeType()) : '';
        $allowedMimes = array(
            'application/pdf', 'image/jpeg', 'image/png', 'image/webp',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip', 'application/octet-stream'
        );
        if ($mime === '' || !in_array($mime, $allowedMimes, true)) {
            return array('success' => false, 'message' => 'The uploaded file content type is not allowed.');
        }

        $uuid = $this->uuid();
        $storageKeyDir = $this->storage->candidateKey(
            $brandId,
            'onboarding/uploads/' . $onboardingId . '/' . $category . '/' . $uuid
        );
        try {
            $targetDir = $this->storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
        $storedName = 'document_' . date('YmdHis') . '_' . substr(str_replace('-', '', $this->uuid()), 0, 12) . '.' . $extension;
        try {
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (\Throwable $e) {
            log_message('error', 'Simple onboarding upload storage failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to store the onboarding document securely.');
        }
        $relativePath = str_replace('\\', '/', $storageKeyDir . '/' . $storedName);
        $absolutePath = $this->resolveOnboardingFile($relativePath);
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return array('success' => false, 'message' => 'Unable to verify the stored onboarding document.');
        }
        return array(
            'success' => true,
            'storage_path' => $relativePath,
            'original_name' => basename(str_replace('\\', '/', $originalName)),
            'mime_type' => $mime,
            'size_bytes' => $size,
            'sha256' => hash_file('sha256', $absolutePath),
        );
    }

    /**
     * Store a candidate-signed onboarding acknowledgement (stream-only).
     *
     * @param object $uploadedFile CodeIgniter UploadedFile
     */
    public function storeSignedAcknowledgement($uploadedFile, $brandId, int $onboardingId, int $acknowledgementId): array
    {
        if (!$uploadedFile || !is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            return array('success' => false, 'message' => 'Select a valid signed acknowledgement file.');
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            return array('success' => false, 'message' => 'The signed file was already processed.');
        }
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $onboardingId <= 0 || $acknowledgementId <= 0) {
            return array('success' => false, 'message' => 'The acknowledgement upload target is invalid.');
        }

        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : 'signed_acknowledgement.pdf';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $allowedExtensions = array('pdf', 'jpg', 'jpeg', 'png', 'webp');
        if (!in_array($extension, $allowedExtensions, true)) {
            return array('success' => false, 'message' => 'Use a signed PDF, JPG, PNG, or WebP file.');
        }
        $size = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($size <= 0 || $size > 10 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Signed acknowledgement must be between 1 byte and 10 MB.');
        }
        $mime = method_exists($uploadedFile, 'getMimeType') ? strtolower((string) $uploadedFile->getMimeType()) : '';
        $allowedMimes = array('application/pdf', 'image/jpeg', 'image/png', 'image/webp');
        if ($mime === '' || !in_array($mime, $allowedMimes, true)) {
            return array('success' => false, 'message' => 'The signed file content type is not allowed.');
        }

        $uuid = $this->uuid();
        $storageKeyDir = $this->storage->candidateKey(
            $brandId,
            'onboarding/acknowledgements/' . $onboardingId . '/' . $acknowledgementId . '/' . $uuid
        );
        try {
            $targetDir = $this->storage->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }

        $storedName = 'signed_' . date('YmdHis') . '_' . substr(str_replace('-', '', $this->uuid()), 0, 12) . '.' . $extension;
        try {
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (\Throwable $e) {
            log_message('error', 'Signed onboarding acknowledgement storage failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to store the signed acknowledgement securely.');
        }
        $relativePath = str_replace('\\', '/', $storageKeyDir . '/' . $storedName);
        $absolutePath = $this->resolveSignedAcknowledgement($relativePath);
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return array('success' => false, 'message' => 'Unable to verify the stored signed acknowledgement.');
        }
        return array(
            'success' => true,
            'storage_path' => $relativePath,
            'original_name' => basename(str_replace('\\', '/', $originalName)),
            'mime_type' => $mime,
            'size_bytes' => $size,
            'sha256' => hash_file('sha256', $absolutePath),
        );
    }

    public function resolveSignedAcknowledgement(string $relativePath): string
    {
        return $this->resolveSecureRelativeFile($relativePath, array(
            'candidates/',
            'recruitment/onboarding-signed-acknowledgements/',
            'private/recruitment/onboarding-signed-acknowledgements/',
        ));
    }

    public function deleteSignedAcknowledgement(string $relativePath): bool
    {
        $absolute = $this->resolveSignedAcknowledgement($relativePath);
        return $absolute !== '' && @unlink($absolute);
    }

    public function resolveOnboardingFile(string $relativePath): string
    {
        return $this->resolveSecureRelativeFile($relativePath, array(
            'candidates/',
            'recruitment/onboarding-documents/',
            'private/recruitment/onboarding-documents/',
        ));
    }

    public function deleteOnboardingFile(string $relativePath): bool
    {
        $absolute = $this->resolveOnboardingFile($relativePath);
        return $absolute !== '' && @unlink($absolute);
    }

    public function resolvePublicFormFile(string $relativePath, $brandId): string
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '' || preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $brandId) !== 1) {
            return '';
        }
        $path = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($path === '' || strpos($path, '..') !== false) {
            return '';
        }
        $canonical = 'hrms/recruitment/' . $brandId . '/forms/';
        $sameBrandCandidates = 'candidates/' . $brandId . '/hrms/recruitment/forms/';
        $allowed = false;
        foreach (array($canonical, 'files/' . $canonical, $sameBrandCandidates, 'files/' . $sameBrandCandidates) as $prefix) {
            if (strpos($path, $prefix) === 0) {
                $allowed = true;
                break;
            }
        }
        $legacyNumeric = preg_match('#^(?:files/)?hrms/recruitment/[0-9]+/forms/#', $path) === 1
            || preg_match('#^(?:files/)?candidates/[0-9]+/hrms/recruitment/forms/#', $path) === 1;
        if (!$allowed && $legacyNumeric && $this->legacyPathReferencedByBrand($path, $brandId)) {
            $allowed = true;
        }
        if (!$allowed) {
            return '';
        }
        if (preg_match('#(?:^|/)hrms/recruitment/([A-Za-z][A-Za-z0-9_-]{3,59})/forms/#', $path, $brandMatch) === 1
            && $brandMatch[1] !== $brandId) {
            return '';
        }
        if (preg_match('#(?:^|/)candidates/([A-Za-z][A-Za-z0-9_-]{3,59})/hrms/recruitment/forms/#', $path, $brandMatch) === 1
            && $brandMatch[1] !== $brandId) {
            return '';
        }
        return $this->formStorage()->resolveExistingFile($path);
    }

    /**
     * Bytes an authorized recruitment user may stream.
     * Direct HTTP hits on new uploads execute a 403 shield and never return the document.
     */
    public function readAuthorizedBytes(string $absolutePath): string
    {
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return '';
        }
        $binary = @file_get_contents($absolutePath);
        if (!is_string($binary) || $binary === '') {
            return '';
        }
        $shield = $this->directAccessShield();
        if (strpos($binary, $shield) === 0) {
            $binary = substr($binary, strlen($shield));
        }
        return is_string($binary) ? $binary : '';
    }

    public function deletePublicFormFile(string $relativePath, $brandId): bool
    {
        $absolute = $this->resolvePublicFormFile($relativePath, $brandId);
        if ($absolute === '' || !@unlink($absolute)) {
            return false;
        }
        $this->removeAbandonedUploadDirectory($absolute);
        return true;
    }

    /**
     * @param string[] $allowedPrefixes
     */
    private function resolveSecureRelativeFile(string $relativePath, array $allowedPrefixes): string
    {
        $path = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($path === '' || strpos($path, '..') !== false) {
            return '';
        }
        $ok = false;
        foreach ($allowedPrefixes as $prefix) {
            if (strpos($path, $prefix) === 0) {
                $ok = true;
                break;
            }
        }
        if (!$ok) {
            return '';
        }
        return $this->storage->resolveExistingFile($path);
    }

    /**
     * @param object $uploadedFile CodeIgniter UploadedFile
     * @return array{success:bool,message?:string,original_name?:string,file_name?:string,file_path?:string,mime_type?:string,size_bytes?:int,file_uuid?:string}
     */
    public function storePublicFormFile($uploadedFile, $brandId, int $formId, string $fileLabel = 'resume'): array
    {
        if (!$uploadedFile || !is_object($uploadedFile) || !method_exists($uploadedFile, 'isValid') || !$uploadedFile->isValid()) {
            return array('success' => false, 'message' => 'Invalid uploaded file.');
        }
        if (method_exists($uploadedFile, 'hasMoved') && $uploadedFile->hasMoved()) {
            return array('success' => false, 'message' => 'Uploaded file was already moved.');
        }

        // Factor brand keys are alphanumeric (BR…). Never coerce with max()/int cast —
        // that turns "BR…" into 0 on PHP 7.4 and rejects valid public form uploads.
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $formId = max(0, (int) $formId);
        if ($brandId === '' || $formId <= 0) {
            return array('success' => false, 'message' => 'Invalid recruitment form target.');
        }

        $originalName = method_exists($uploadedFile, 'getClientName') ? (string) $uploadedFile->getClientName() : 'upload.bin';
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension === '' && method_exists($uploadedFile, 'getExtension')) {
            $extension = strtolower((string) $uploadedFile->getExtension());
        }
        $allowed = array('pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx');
        if ($extension === '' || !in_array($extension, $allowed, true)) {
            return array('success' => false, 'message' => 'Unsupported document type. Use PDF, image, or Word files.');
        }

        $size = method_exists($uploadedFile, 'getSize') ? (int) $uploadedFile->getSize() : 0;
        if ($size <= 0 || $size > 10 * 1024 * 1024) {
            return array('success' => false, 'message' => 'Document must be between 1 byte and 10 MB.');
        }

        $label = preg_replace('/[^a-z0-9_\-]+/i', '_', strtolower(trim($fileLabel)));
        if ($label === '' || $label === null) {
            $label = 'document';
        }

        $documentUuid = $this->uuid();
        $fileUuid = $this->uuid();
        $forms = $this->formStorage();
        try {
            $storageKeyDir = $forms->recruitmentFormKey($brandId, $formId, $documentUuid);
        } catch (\InvalidArgumentException $e) {
            return array('success' => false, 'message' => 'Invalid recruitment form target.');
        }
        try {
            $targetDir = $forms->ensureDirectory($storageKeyDir);
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment form storage prepare failed: ' . $e->getMessage());
            return array(
                'success' => false,
                'message' => 'Unable to prepare document storage.',
            );
        }

        $storedName = $label . '_' . date('YmdHis') . '_' . substr(str_replace('-', '', $fileUuid), 0, 10) . '.' . $extension . '.php';
        try {
            $uploadedFile->move($targetDir, $storedName, false);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Unable to store uploaded document.');
        }
        $storedAbsolute = rtrim($targetDir, "\\/") . DIRECTORY_SEPARATOR . $storedName;
        if (!$this->shieldStoredFile($storedAbsolute)) {
            @unlink($storedAbsolute);
            return array('success' => false, 'message' => 'Unable to store uploaded document.');
        }

        $relativePath = str_replace('\\', '/', $forms->publicUrlPath($storageKeyDir . '/' . $storedName));
        $mime = method_exists($uploadedFile, 'getClientMimeType') ? (string) $uploadedFile->getClientMimeType() : '';

        return array(
            'success' => true,
            'original_name' => $originalName,
            'file_name' => $storedName,
            'file_path' => $relativePath,
            'file_url' => $relativePath,
            'mime_type' => $mime !== '' ? $mime : null,
            'size_bytes' => $size,
            'file_uuid' => $fileUuid,
        );
    }

    public function publicUrl(string $relativePath): string
    {
        $path = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($path === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        if (strpos($path, 'files/') !== 0 && (strpos($path, 'users/') === 0 || strpos($path, 'candidates/') === 0 || strpos($path, 'brands/') === 0)) {
            $path = $this->storage->publicUrlPath($path);
        }
        if (function_exists('base_url')) {
            return rtrim((string) base_url(), '/') . '/' . ltrim($path, '/');
        }
        return '/' . ltrim($path, '/');
    }

    public function resolvePublicStorageRoot(): string
    {
        // Parent of files/ so legacy callers joining "files/..." still work.
        return dirname($this->storage->root());
    }

    /**
     * FCPATH/files on both AMPPS and /var/www/html. Falls back to the configured HRMS root.
     */
    private function publicRecruitmentRoot(): string
    {
        if (defined('FCPATH') && (string) FCPATH !== '') {
            $files = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) FCPATH), "\\/")
                . DIRECTORY_SEPARATOR . 'files';
            if (is_dir($files) && !is_link($files)) {
                return $files;
            }
        }
        return $this->storage->root();
    }

    private function formStorage(): HRMSStorageService
    {
        return new HRMSStorageService($this->publicRecruitmentRoot());
    }

    /**
     * Numeric folders such as recruitment/1 are historical storage slots, not Factor brand ids.
     * A company may read one only when its own document or submission row already references it.
     */
    private function legacyPathReferencedByBrand(string $path, string $brandId): bool
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        if ($path === '' || !preg_match('#^[A-Za-z0-9_./-]+$#', $path)) {
            return false;
        }
        $withFiles = strpos($path, 'files/') === 0 ? $path : ('files/' . $path);
        $withoutFiles = strpos($path, 'files/') === 0 ? substr($path, 6) : $path;
        try {
            $db = \Config\HRMS_Database::ci();
            $document = $db->query(
                "SELECT id FROM hrms_documents WHERE brand_id = ? AND file_path IN (?, ?) LIMIT 1",
                array($brandId, $withFiles, $withoutFiles)
            )->getRowArray();
            if (!empty($document)) {
                return true;
            }
            $submission = $db->query(
                "SELECT id FROM hrms_public_form_submissions WHERE brand_id = ? AND submission_json LIKE ? LIMIT 1",
                array($brandId, '%' . $db->escapeLikeString($withFiles) . '%')
            )->getRowArray();
            return !empty($submission);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function removeAbandonedUploadDirectory(string $deletedFile): void
    {
        $dir = dirname($deletedFile);
        $real = realpath($dir);
        $root = realpath($this->publicRecruitmentRoot());
        if ($real === false || $root === false) {
            return;
        }
        $realNorm = str_replace('\\', '/', $real);
        $rootNorm = rtrim(str_replace('\\', '/', $root), '/');
        if (strpos($realNorm, $rootNorm . '/hrms/recruitment/') !== 0) {
            return;
        }
        if (preg_match('#/hrms/recruitment/[A-Za-z][A-Za-z0-9_-]{3,59}/forms/[0-9]+/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$#', $realNorm) !== 1) {
            return;
        }
        $entries = @scandir($real);
        if (!is_array($entries)) {
            return;
        }
        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if ($entry === '.htaccess') {
                @unlink($real . DIRECTORY_SEPARATOR . '.htaccess');
                continue;
            }
            return;
        }
        @rmdir($real);
    }

    private function directAccessShield(): string
    {
        return "<?php http_response_code(403); exit; ?>\n";
    }

    private function shieldStoredFile(string $absolutePath): bool
    {
        if ($absolutePath === '' || !is_file($absolutePath)) {
            return false;
        }
        $raw = @file_get_contents($absolutePath);
        if (!is_string($raw) || $raw === '') {
            return false;
        }
        $shield = $this->directAccessShield();
        if (strpos($raw, $shield) === 0) {
            return true;
        }
        return @file_put_contents($absolutePath, $shield . $raw, LOCK_EX) !== false;
    }

    private function uuid(): string
    {
        try {
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
            $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
            return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
        } catch (\Throwable $e) {
            return sprintf(
                '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
                mt_rand(0, 0xffff), mt_rand(0, 0xffff),
                mt_rand(0, 0xffff),
                mt_rand(0, 0x0fff) | 0x4000,
                mt_rand(0, 0x3fff) | 0x8000,
                mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
            );
        }
    }
}
