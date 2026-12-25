<?php

namespace App\Services\HRMS;

use Config\HRMS_Storage;

/**
 * Central HRMS storage path builder and resolver.
 *
 * Canonical production layout:
 *   /var/www/html/files/users/{factor_user_id}/hrms/{category}/...
 *
 * Database storage keys are portable relative paths WITHOUT a leading slash, e.g.:
 *   users/117/hrms/employee-master/identity/{uuid}/file.pdf
 *
 * Absolute path = HRMS_Storage::root() + '/' + storageKey
 *
 * Legacy keys that still begin with "files/" are accepted when resolving
 * (files/users/... → users/... under the storage root).
 *
 * Confidential categories should be streamed via authenticated controllers;
 * install .htaccess deny rules under sensitive trees on Apache.
 *
 * PHP 7.4 compatible.
 */
class HRMSStorageService
{
    public const MODE_PUBLIC = 'public';
    public const MODE_PRIVATE = 'private';

    /** Employee-owned category roots under users/{id}/hrms/ */
    public const CAT_EMPLOYEE_MASTER = 'employee-master';
    public const CAT_RECRUITMENT = 'recruitment';
    public const CAT_APPRAISALS = 'appraisals';
    public const CAT_EMPLOYEE_RELATIONS = 'employee-relations';
    public const CAT_EXIT = 'exit';
    public const CAT_ATTENDANCE = 'attendance';
    public const CAT_PERFORMANCE = 'performance';
    public const CAT_OTHER = 'other';
    public const CAT_SETTINGS = 'settings';
    public const CAT_COMPANY_DOCUMENTS = 'company-documents';

    /** @var string|null */
    protected $root;

    public function __construct(?string $root = null)
    {
        $this->root = $root !== null && trim($root) !== ''
            ? rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $root), "\\/")
            : null;
    }

    public function root(): string
    {
        if ($this->root !== null) {
            return $this->root;
        }
        return HRMS_Storage::root();
    }

    /**
     * Build employee-owned relative storage key (no leading slash).
     *
     * @param int    $factorUserId eFactor / factor user id (authoritative)
     * @param string $category    e.g. employee-master, appraisals
     * @param string $subPath     e.g. letters/42 or identity/{uuid}
     */
    public function employeeKey(int $factorUserId, string $category, string $subPath = ''): string
    {
        if ($factorUserId <= 0) {
            throw new \InvalidArgumentException('HRMS storage requires a positive factor_user_id.');
        }
        $category = $this->safeSegment($category);
        if ($category === '') {
            $category = self::CAT_OTHER;
        }
        $base = 'users/' . $factorUserId . '/hrms/' . $category;
        $sub = $this->normalizeRelative($subPath);
        return $sub === '' ? $base : ($base . '/' . $sub);
    }

    /**
     * Brand/company owned key (not under a person directory).
     */
    public function brandKey($brandId, string $category, string $subPath = ''): string
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new \InvalidArgumentException('HRMS brand storage requires a positive brand_id.');
        }
        $category = $this->safeSegment($category);
        if ($category === '') {
            $category = self::CAT_OTHER;
        }
        $base = 'brands/' . $brandId . '/hrms/' . $category;
        $sub = $this->normalizeRelative($subPath);
        return $sub === '' ? $base : ($base . '/' . $sub);
    }

    /**
     * Pre-hire candidate storage (no factor user yet).
     */
    public function candidateKey($brandId, string $subPath = ''): string
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new \InvalidArgumentException('HRMS candidate storage requires a positive brand_id.');
        }
        $base = 'candidates/' . $brandId . '/hrms/recruitment';
        $sub = $this->normalizeRelative($subPath);
        return $sub === '' ? $base : ($base . '/' . $sub);
    }

    /**
     * Public application files under the existing recruitment tree.
     * Company segment is the canonical Factor brand id from the form record.
     * Legacy numeric folders such as hrms/recruitment/1 stay readable and are not written.
     */
    public function recruitmentFormKey($brandId, int $formId, string $documentUuid): string
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $documentUuid = strtolower(trim($documentUuid));
        if ($brandId === '' || preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $brandId) !== 1) {
            throw new \InvalidArgumentException('HRMS recruitment storage requires a canonical brand id.');
        }
        if ($formId <= 0 || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $documentUuid) !== 1) {
            throw new \InvalidArgumentException('HRMS recruitment storage requires a form id and document id.');
        }
        return 'hrms/recruitment/' . $brandId . '/forms/' . $formId . '/' . $documentUuid;
    }

    /**
     * Same web files root recruitment uses: {FCPATH}/files when that directory
     * exists, otherwise the configured HRMS storage root. Local AMPPS and the
     * server both resolve through this, so brand folders stay portable.
     */
    public static function webFilesRoot(): string
    {
        if (defined('FCPATH') && (string) FCPATH !== '') {
            $files = rtrim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, (string) FCPATH), "\\/")
                . DIRECTORY_SEPARATOR . 'files';
            if (is_dir($files) && !is_link($files)) {
                return $files;
            }
        }
        return HRMS_Storage::root();
    }

    public static function webFiles(): self
    {
        return new self(self::webFilesRoot());
    }

    /**
     * Employee documents: files/hrms/employees/{brandId}/documents/{factorUserId}/{uuid}
     */
    public function employeeDocumentKey($brandId, int $factorUserId, string $documentUuid): string
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $documentUuid = strtolower(trim($documentUuid));
        if ($brandId === '' || preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $brandId) !== 1 || $factorUserId <= 0) {
            throw new \InvalidArgumentException('Employee document storage requires a canonical brand id and factor user.');
        }
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $documentUuid) !== 1) {
            throw new \InvalidArgumentException('Employee document storage requires a document id.');
        }
        return 'hrms/employees/' . $brandId . '/documents/' . $factorUserId . '/' . $documentUuid;
    }

    /**
     * Company policy documents: hrms/company-documents/{brandId}/{documentId}/{versionId}/{uuid}
     */
    public function companyDocumentKey($brandId, int $documentId, int $versionId, string $documentUuid): string
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $documentUuid = strtolower(trim($documentUuid));
        if ($brandId === '' || preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $brandId) !== 1) {
            throw new \InvalidArgumentException('Company document storage requires a canonical brand id.');
        }
        if ($documentId <= 0 || $versionId <= 0) {
            throw new \InvalidArgumentException('Company document storage requires document and version ids.');
        }
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $documentUuid) !== 1) {
            throw new \InvalidArgumentException('Company document storage requires a document uuid.');
        }
        return 'hrms/company-documents/' . $brandId . '/' . $documentId . '/' . $versionId . '/' . $documentUuid;
    }

    /**
     * Field work proofs: files/hrms/field-operations/{brandId}/assignments/{assignmentId}/{uuid}
     */
    public function fieldProofKey($brandId, int $assignmentId, string $documentUuid): string
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $documentUuid = strtolower(trim($documentUuid));
        if ($brandId === '' || preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $brandId) !== 1 || $assignmentId <= 0) {
            throw new \InvalidArgumentException('Field proof storage requires a canonical brand id and assignment.');
        }
        if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $documentUuid) !== 1) {
            throw new \InvalidArgumentException('Field proof storage requires a document id.');
        }
        return 'hrms/field-operations/' . $brandId . '/assignments/' . $assignmentId . '/' . $documentUuid;
    }

    public function directAccessShield(): string
    {
        return "<?php http_response_code(403); exit; ?>\n";
    }

    public function shieldStoredFile(string $absolutePath): bool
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

    /**
     * Case-scoped ER evidence when not bound to a single employee folder yet.
     */
    public function caseEvidenceKey($brandId, int $caseId, string $subPath = ''): string
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $caseId <= 0) {
            throw new \InvalidArgumentException('HRMS case evidence storage requires brand_id and case_id.');
        }
        $base = 'brands/' . $brandId . '/hrms/employee-relations/cases/' . $caseId;
        $sub = $this->normalizeRelative($subPath);
        return $sub === '' ? $base : ($base . '/' . $sub);
    }

    /**
     * Resolve absolute filesystem path for a storage key or legacy relative path.
     */
    public function absolutePath(string $storageKey): string
    {
        $key = $this->normalizeStorageKey($storageKey);
        if ($key === '') {
            return '';
        }
        return $this->root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
    }

    /**
     * Resolve an existing file across new root and legacy WRITEPATH / DOCUMENT_ROOT layouts.
     * Returns absolute path or empty string. Does not throw on missing files.
     */
    public function resolveExistingFile(string $storageKeyOrLegacy): string
    {
        $raw = trim(str_replace('\\', '/', $storageKeyOrLegacy));
        $raw = ltrim($raw, '/');
        if ($raw === '' || strpos($raw, '..') !== false) {
            return '';
        }

        $candidates = array();
        try {
            $key = $this->normalizeStorageKey($raw);
            if ($key !== '') {
                $candidates[] = $this->absolutePath($key);
            }
        } catch (\Throwable $e) {
            // continue with legacy candidates
        }

        // Legacy: DOCUMENT_ROOT + files/... (old public layout)
        if (strpos($raw, 'files/') === 0) {
            if (!empty($_SERVER['DOCUMENT_ROOT'])) {
                $candidates[] = rtrim((string) $_SERVER['DOCUMENT_ROOT'], "\\/")
                    . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $raw);
            }
            if (defined('FCPATH')) {
                $candidates[] = rtrim((string) FCPATH, "\\/")
                    . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $raw);
            }
        }

        // Legacy private WRITEPATH relatives (offers, appraisals, onboarding, ER)
        if (defined('WRITEPATH') && WRITEPATH) {
            $candidates[] = rtrim((string) WRITEPATH, "\\/")
                . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $raw);
            // After migration, private keys may live under storage root as private/...
            if (strpos($raw, 'private/') !== 0) {
                $candidates[] = $this->root() . DIRECTORY_SEPARATOR . 'private'
                    . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $raw);
            }
        }

        $rootReal = realpath($this->root());
        $writeReal = (defined('WRITEPATH') && WRITEPATH) ? realpath(WRITEPATH) : false;
        $docReal = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
        $fcReal = defined('FCPATH') ? realpath((string) FCPATH) : false;

        foreach ($candidates as $candidate) {
            if ($candidate === '' || !is_file($candidate)) {
                continue;
            }
            $real = realpath($candidate);
            if ($real === false) {
                continue;
            }
            $ok = false;
            foreach (array($rootReal, $writeReal, $docReal, $fcReal) as $allowedRoot) {
                if ($allowedRoot === false || $allowedRoot === '') {
                    continue;
                }
                $prefix = rtrim(str_replace('\\', '/', $allowedRoot), '/') . '/';
                if (strpos(str_replace('\\', '/', $real), $prefix) === 0) {
                    $ok = true;
                    break;
                }
            }
            if ($ok) {
                return $real;
            }
        }
        return '';
    }

    /**
     * Ensure a subdirectory of the approved root exists and is writable.
     * Does not create the storage root and does not change permissions.
     */
    public function ensureDirectory(string $storageKeyOrDir): string
    {
        $key = $this->normalizeStorageKey($storageKeyOrDir);
        if ($key === '') {
            throw new \RuntimeException('Storage unavailable.');
        }
        $files = new \App\Services\Storage\FileStorageService();
        $absolute = $files->prepareKeyDirectory($this->root(), $key, $files->shouldDenyDirectAccess($key));
        $this->ensureHtaccessDenyIfSensitive($key, $absolute);
        return $absolute;
    }

    /**
     * Directory for a storage key that points at a file (uses parent dir).
     */
    public function ensureParentDirectory(string $storageKey): string
    {
        $key = $this->normalizeStorageKey($storageKey);
        $parent = str_replace('\\', '/', dirname($key));
        if ($parent === '.' || $parent === '') {
            return $this->ensureDirectory('');
        }
        return $this->ensureDirectory($parent);
    }

    /**
     * Public URL path relative to site base (for historically public assets).
     * Returns files/{storageKey} so Apache docroot /var/www/html maps correctly.
     */
    public function publicUrlPath(string $storageKey): string
    {
        $key = $this->normalizeStorageKey($storageKey);
        if ($key === '') {
            return '';
        }
        return 'files/' . $key;
    }

    public function publicUrl(string $storageKey): string
    {
        $path = $this->publicUrlPath($storageKey);
        if ($path === '') {
            return '';
        }
        if (function_exists('base_url')) {
            return rtrim((string) base_url(), '/') . '/' . $path;
        }
        return '/' . $path;
    }

    /**
     * Web path for a profile or logo only when the file exists.
     * Accepts uploads/... and files/users|brands|candidates keys. Missing files return empty.
     */
    public function existingPublicPath(string $path): string
    {
        $relative = $this->toPublicRelative($path);
        if ($relative === '') {
            return '';
        }

        $absolute = '';
        try {
            $absolute = $this->resolveExistingFile($relative);
        } catch (\Throwable $e) {
            $absolute = '';
        }
        if ($absolute === '') {
            $absolute = $this->firstExistingPublicFile($relative);
        }
        if ($absolute === '') {
            return '';
        }

        $web = $this->relativeFromWebRoot($absolute);
        return $web !== '' ? $web : $relative;
    }

    private function toPublicRelative(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        if ($path === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $path)) {
            $urlPath = parse_url($path, PHP_URL_PATH);
            $path = is_string($urlPath) ? $urlPath : '';
        }
        $path = ltrim($path, '/');
        if (strpos($path, 'public/') === 0) {
            $path = substr($path, strlen('public/'));
        }
        if ($path === '' || strpos($path, '..') !== false) {
            return '';
        }
        if (
            strpos($path, 'users/') === 0
            || strpos($path, 'brands/') === 0
            || strpos($path, 'candidates/') === 0
        ) {
            $path = 'files/' . $path;
        }
        if (strpos($path, 'uploads/') !== 0 && strpos($path, 'files/') !== 0) {
            return '';
        }
        return $path;
    }

    private function firstExistingPublicFile(string $relative): string
    {
        $suffix = str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $roots = array();
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $roots[] = rtrim((string) $_SERVER['DOCUMENT_ROOT'], "\\/");
        }
        if (defined('FCPATH')) {
            $roots[] = rtrim((string) FCPATH, "\\/");
        }
        foreach ($roots as $root) {
            if ($root === '') {
                continue;
            }
            $file = $root . DIRECTORY_SEPARATOR . $suffix;
            if (!is_file($file)) {
                continue;
            }
            $real = realpath($file);
            return $real !== false ? $real : $file;
        }
        return '';
    }

    private function relativeFromWebRoot(string $absolute): string
    {
        $absolute = str_replace('\\', '/', $absolute);
        $roots = array();
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $roots[] = rtrim(str_replace('\\', '/', (string) $_SERVER['DOCUMENT_ROOT']), '/');
        }
        if (defined('FCPATH')) {
            $roots[] = rtrim(str_replace('\\', '/', (string) FCPATH), '/');
        }
        foreach ($roots as $root) {
            if ($root !== '' && strpos($absolute, $root . '/') === 0) {
                return ltrim(substr($absolute, strlen($root)), '/');
            }
        }
        $storage = rtrim(str_replace('\\', '/', $this->root()), '/');
        if ($storage !== '' && strpos($absolute, $storage . '/') === 0) {
            return 'files/' . ltrim(substr($absolute, strlen($storage)), '/');
        }
        return '';
    }

    /**
     * Safe stored filename from original client name + optional label.
     */
    public function makeStoredFileName(string $originalName, string $label = 'file', string $extension = ''): string
    {
        $originalName = basename(str_replace('\\', '/', $originalName));
        if ($extension === '') {
            $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        }
        $extension = preg_replace('/[^a-z0-9]/', '', strtolower($extension));
        $label = preg_replace('/[^a-z0-9_\-]+/i', '_', strtolower(trim($label)));
        if ($label === '' || $label === null) {
            $label = 'file';
        }
        $hash = substr(bin2hex(random_bytes(8)), 0, 12);
        $name = $label . '_' . date('YmdHis') . '_' . $hash;
        return $extension !== '' ? ($name . '.' . $extension) : $name;
    }

    /**
     * Normalize legacy and new keys to the canonical form under storage root.
     * - files/users/... → users/...
     * - uploads/hrms/... left as-is under root (legacy bucket)
     */
    public function normalizeStorageKey(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = ltrim($path, '/');
        if ($path === '') {
            return '';
        }
        // Reject traversal
        if (strpos($path, '..') !== false) {
            throw new \InvalidArgumentException('Invalid HRMS storage path.');
        }
        if (strpos($path, 'files/') === 0) {
            $path = substr($path, strlen('files/'));
        }
        return $this->normalizeRelative($path);
    }

    /**
     * Map legacy absolute/relative locations into a preferred new key when known.
     */
    public function mapLegacyKey(string $legacyPath): string
    {
        $path = trim(str_replace('\\', '/', $legacyPath));
        $path = ltrim($path, '/');

        // Already canonical-ish
        if (strpos($path, 'users/') === 0 || strpos($path, 'brands/') === 0 || strpos($path, 'candidates/') === 0) {
            return $this->normalizeStorageKey($path);
        }
        if (strpos($path, 'files/users/') === 0 || strpos($path, 'files/hrms/') === 0 || strpos($path, 'files/brands/') === 0) {
            return $this->normalizeStorageKey($path);
        }

        // Personal docs legacy: files/users/{id}/hrms/personal_docs/...
        if (preg_match('#(?:^|/)files/users/(\d+)/hrms/personal_docs/(.+)$#', $path, $m)
            || preg_match('#(?:^|/)users/(\d+)/hrms/personal_docs/(.+)$#', $path, $m)) {
            return $this->employeeKey((int) $m[1], self::CAT_EMPLOYEE_MASTER, 'employment-documents/' . $m[2]);
        }

        // Appraisal evidence legacy
        if (preg_match('#(?:^|/)files/users/(\d+)/hrms/appraisals/evidence/(.+)$#', $path, $m)
            || preg_match('#(?:^|/)users/(\d+)/hrms/appraisals/evidence/(.+)$#', $path, $m)) {
            return $this->employeeKey((int) $m[1], self::CAT_APPRAISALS, 'evidence/' . $m[2]);
        }

        // Attendance evidence
        if (preg_match('#(?:^|/)files/users/(\d+)/hrms/attendance/evidence/(.+)$#', $path, $m)
            || preg_match('#(?:^|/)users/(\d+)/hrms/attendance/(.+)$#', $path, $m)) {
            return $this->employeeKey((int) $m[1], self::CAT_ATTENDANCE, 'evidence/' . ltrim($m[2], '/'));
        }

        // Private WRITEPATH-style keys kept under storage root private buckets
        if (strpos($path, 'hrms/recruitment/offers/') === 0) {
            return 'private/' . $path;
        }
        if (strpos($path, 'hrms/appraisals/') === 0) {
            return 'private/' . $path;
        }
        if (strpos($path, 'recruitment/onboarding-') === 0) {
            return 'private/' . $path;
        }
        if (strpos($path, 'hr_cases/evidence/') === 0) {
            return 'private/' . $path;
        }
        if (strpos($path, 'uploads/hrms/') === 0) {
            return 'legacy/' . $path;
        }

        return $this->normalizeStorageKey($path);
    }

    protected function normalizeRelative(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = trim($path, '/');
        if ($path === '' || $path === '.') {
            return '';
        }
        if (strpos($path, '..') !== false) {
            throw new \InvalidArgumentException('Invalid HRMS relative path.');
        }
        $parts = array();
        foreach (explode('/', $path) as $part) {
            $part = trim($part);
            if ($part === '' || $part === '.') {
                continue;
            }
            $parts[] = $part;
        }
        return implode('/', $parts);
    }

    protected function safeSegment(string $value): string
    {
        $value = strtolower(trim(str_replace('\\', '/', $value)));
        $value = preg_replace('/[^a-z0-9_\-]+/', '-', $value);
        return trim((string) $value, '-');
    }

    /**
     * Drop an Apache deny-all .htaccess into known confidential trees.
     */
    protected function ensureHtaccessDenyIfSensitive(string $storageKey, string $absoluteDir): void
    {
        $key = str_replace('\\', '/', $storageKey);
        $sensitive = (
            strpos($key, '/employee-relations/') !== false
            || strpos($key, 'employee-relations/') === 0
            || strpos($key, '/appraisals/letters') !== false
            || strpos($key, 'private/') === 0
            || strpos($key, '/exit/') !== false
            || strpos($key, '/identity/') !== false
            || strpos($key, '/recruitment/offer') !== false
            || strpos($key, '/recruitment/forms') !== false
            || preg_match('#^hrms/recruitment/[A-Za-z0-9_-]+/forms(?:/|$)#', $key) === 1
            || strpos($key, '/onboarding') !== false
            || strpos($key, '/attendance/evidence') !== false
            || strpos($key, '/performance/kpis/') !== false
            || strpos($key, '/employee-master/employment-documents') !== false
            || strpos($key, '/personal_docs/') !== false
            || strpos($key, 'payroll/payslips') !== false
            || strpos($key, 'payroll/documents') !== false
            || strpos($key, '/messages/attachments') !== false
            || strpos($key, 'field-operations/') !== false
            || strpos($key, 'recruitment/resumes') !== false
            || strpos($key, 'recruitment/loi') !== false
            || strpos($key, 'recruitment/verification') !== false
            || strpos($key, 'performance/evidence') !== false
            || strpos($key, 'hrms/company-documents/') !== false
            || strpos($key, 'company-documents/') !== false
        );
        if (!$sensitive) {
            return;
        }
        $htaccess = rtrim($absoluteDir, "\\/") . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_file($htaccess)) {
            return;
        }
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }
}
