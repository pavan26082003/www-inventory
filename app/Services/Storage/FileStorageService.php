<?php

namespace App\Services\Storage;

use Config\HRMS_Storage;
use Config\Inventory_Storage;

/**
 * Shared file storage for HRMS and Inventory.
 *
 * Writable roots come only from server configuration. Callers pass a
 * server-resolved factor user id and a relative key; they never supply
 * a filesystem root. PHP 7.4 compatible.
 */
class FileStorageService
{
    public const MAX_BYTES = 20971520;

    /**
     * @return string[]
     */
    public function approvedRoots(): array
    {
        $roots = array();
        foreach (array(HRMS_Storage::root(), Inventory_Storage::root()) as $root) {
            $root = $this->normalizeAbsolute((string) $root);
            if ($root === '' || in_array($root, $roots, true)) {
                continue;
            }
            if (is_dir($root)) {
                $roots[] = $root;
            }
        }
        return $roots;
    }

    /**
     * @return string[]
     */
    public function blockedExtensions(): array
    {
        return array(
            'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phar',
            'exe', 'dll', 'js', 'html', 'htm', 'svg', 'shtml',
            'sh', 'bat', 'cmd', 'cgi', 'pl', 'py', 'asp', 'aspx',
        );
    }

    public function relativeKey(int $factorUserId, string $module, string $area, string $subPath = ''): string
    {
        if ($factorUserId <= 0) {
            throw new \InvalidArgumentException('Storage requires a positive factor user id.');
        }
        $module = strtolower(trim($module));
        if ($module !== 'hrms' && $module !== 'inventory') {
            throw new \InvalidArgumentException('Unknown storage module.');
        }
        $area = $this->safeSegment($area);
        if ($area === '') {
            throw new \InvalidArgumentException('Storage area is required.');
        }
        $base = 'users/' . $factorUserId . '/' . $module . '/' . $area;
        $sub = $this->normalizeRelative($subPath);
        return $sub === '' ? $base : ($base . '/' . $sub);
    }

    public function assertRelativeKey(string $key): string
    {
        $key = $this->normalizeRelative($key);
        if ($key === '') {
            throw new \InvalidArgumentException('Invalid storage path.');
        }
        // Factor Brand IDs are alphanumeric (e.g. BR26W3Z5V8AD). Legacy numeric
        // brand folders remain readable for older paths under brands/{id}/hrms.
        $allowed = preg_match('#^users/\d+/(hrms|inventory)(/|$)#', $key) === 1
            || preg_match('#^brands/[A-Za-z0-9_-]+/hrms(/|$)#', $key) === 1
            || preg_match('#^candidates/[A-Za-z0-9_-]+/hrms(/|$)#', $key) === 1
            || preg_match('#^hrms/recruitment/[A-Za-z][A-Za-z0-9_-]{3,59}/forms(/|$)#', $key) === 1
            || preg_match('#^hrms/employees/[A-Za-z][A-Za-z0-9_-]{3,59}/documents/\d+(/|$)#', $key) === 1
            || preg_match('#^hrms/field-operations/[A-Za-z][A-Za-z0-9_-]{3,59}/assignments/\d+(/|$)#', $key) === 1
            || preg_match('#^hrms/company-documents/[A-Za-z][A-Za-z0-9_-]{3,59}/\d+/\d+(/|$)#', $key) === 1
            || preg_match('#^(private|legacy)/#', $key) === 1;
        if (!$allowed) {
            throw new \InvalidArgumentException('Storage path is not on the allowlist.');
        }
        return $key;
    }

    /**
     * Create a subdirectory under an existing approved root.
     * Does not create the root itself and does not change permissions.
     */
    public function prepareKeyDirectory(string $configuredRoot, string $relativeKey, bool $denyDirectAccess = false): string
    {
        $relativeKey = $this->assertRelativeKey($relativeKey);
        $rootReal = $this->guardExistingRoot($configuredRoot);
        $absolute = $rootReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativeKey);
        $absolute = $this->normalizeAbsolute($absolute);
        if (!$this->insideRoot($absolute, $rootReal)) {
            throw new \InvalidArgumentException('Storage path is outside the approved root.');
        }

        if (is_dir($absolute)) {
            $real = realpath($absolute);
            if ($real === false || !$this->insideRoot($real, $rootReal)) {
                throw new \RuntimeException('Storage unavailable.');
            }
            if (!is_writable($real)) {
                $this->log('Directory not writable: ' . $real);
                throw new \RuntimeException('Directory not writable.');
            }
            if ($denyDirectAccess || $this->shouldDenyDirectAccess($relativeKey)) {
                $this->writeDenyHtaccess($real);
            }
            return $this->normalizeAbsolute($real);
        }

        $parent = $absolute;
        while ($parent !== '' && !is_dir($parent)) {
            $next = dirname($parent);
            if ($next === $parent) {
                break;
            }
            $parent = $next;
        }
        $parentReal = $parent !== '' ? realpath($parent) : false;
        if ($parentReal === false || !$this->insideRoot($parentReal, $rootReal) || !is_writable($parentReal)) {
            $this->log('Directory not writable under ' . $rootReal . ' for ' . $relativeKey);
            throw new \RuntimeException('Directory not writable.');
        }
        if (!@mkdir($absolute, 0775, true) && !is_dir($absolute)) {
            $this->log('Unable to create storage directory: ' . $absolute);
            throw new \RuntimeException('Directory not writable.');
        }
        $real = realpath($absolute);
        if ($real === false || !$this->insideRoot($real, $rootReal) || !is_writable($real)) {
            throw new \RuntimeException('Directory not writable.');
        }
        if ($denyDirectAccess || $this->shouldDenyDirectAccess($relativeKey)) {
            $this->writeDenyHtaccess($real);
        }
        return $this->normalizeAbsolute($real);
    }

    public function shouldDenyDirectAccess(string $relativeKey): bool
    {
        $key = strtolower(str_replace('\\', '/', $relativeKey));
        $needles = array(
            'payroll/payslips',
            'payroll/documents',
            'employment-documents',
            'personal_docs',
            'employee-relations',
            'field-operations/',
            'hrms/employees/',
            'hrms/field-operations/',
            'hrms/company-documents/',
            'company-documents/',
            'recruitment/resumes',
            'recruitment/loi',
            'recruitment/verification',
            'recruitment/offer',
            'recruitment/forms',
            'performance/evidence',
            'appraisals/',
            'exit/',
            'messages/attachments',
            '/identity/',
            'onboarding',
            'attendance/evidence',
            'private/',
        );
        foreach ($needles as $needle) {
            if (strpos($key, $needle) !== false) {
                return true;
            }
        }
        if (preg_match('#^users/\d+/inventory/#', $key) === 1 && strpos($key, '/logo/') === false) {
            return true;
        }
        return false;
    }

    /**
     * @param object $file
     * @param string[] $allowedExtensions
     * @return array{extension:string,mime:string,size:int,original_name:string}
     */
    public function inspectUpload($file, array $allowedExtensions, int $maxBytes): array
    {
        if (!is_object($file) || !method_exists($file, 'isValid') || !$file->isValid() || (method_exists($file, 'hasMoved') && $file->hasMoved())) {
            throw new \RuntimeException('Upload failure.');
        }
        $original = method_exists($file, 'getClientName') ? (string) $file->getClientName() : 'file';
        $extension = strtolower((string) (method_exists($file, 'getClientExtension') ? $file->getClientExtension() : pathinfo($original, PATHINFO_EXTENSION)));
        $extension = (string) preg_replace('/[^a-z0-9]/', '', $extension);
        if ($extension === '' || in_array($extension, $this->blockedExtensions(), true) || !in_array($extension, $allowedExtensions, true)) {
            throw new \RuntimeException('Invalid file type.');
        }
        $size = method_exists($file, 'getSize') ? (int) $file->getSize() : 0;
        if ($maxBytes > 0 && $size > $maxBytes) {
            throw new \RuntimeException('File exceeds size limit.');
        }
        $temp = method_exists($file, 'getTempName') ? (string) $file->getTempName() : '';
        $mime = $this->detectMime($temp);
        if ($mime === '' || !$this->mimeMatchesExtension($extension, $mime)) {
            throw new \RuntimeException('Invalid file type.');
        }
        return array(
            'extension' => $extension,
            'mime' => $mime,
            'size' => $size,
            'original_name' => substr(basename(str_replace('\\', '/', $original)), 0, 255),
        );
    }

    public function uniqueStoredName(string $directory, string $extension, string $label = 'file'): string
    {
        $extension = (string) preg_replace('/[^a-z0-9]/', '', strtolower($extension));
        $label = (string) preg_replace('/[^a-z0-9_\-]+/i', '_', strtolower(trim($label)));
        if ($label === '') {
            $label = 'file';
        }
        $directory = rtrim($directory, "\\/");
        do {
            $name = $label . '_' . date('YmdHis') . '_' . substr(bin2hex(random_bytes(8)), 0, 12);
            if ($extension !== '') {
                $name .= '.' . $extension;
            }
        } while (is_file($directory . DIRECTORY_SEPARATOR . $name));
        return $name;
    }

    /**
     * Move an upload without overwriting an existing file.
     *
     * @param object $file
     */
    public function moveUpload($file, string $directory, string $storedName): string
    {
        $storedName = basename(str_replace('\\', '/', $storedName));
        if ($storedName === '' || strpos($storedName, '..') !== false) {
            throw new \RuntimeException('Upload failure.');
        }
        $target = rtrim($directory, "\\/") . DIRECTORY_SEPARATOR . $storedName;
        if (is_file($target)) {
            throw new \RuntimeException('Upload failure.');
        }
        if (!is_object($file) || !method_exists($file, 'move')) {
            throw new \RuntimeException('Upload failure.');
        }
        try {
            $file->move($directory, $storedName, false);
        } catch (\Throwable $e) {
            $this->log('Upload move failed: ' . $e->getMessage());
            throw new \RuntimeException('Upload failure.');
        }
        if (!is_file($target)) {
            throw new \RuntimeException('Upload failure.');
        }
        return $target;
    }

    public function detectMime(string $path): string
    {
        if ($path === '' || !is_file($path)) {
            return '';
        }
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = strtolower((string) finfo_file($finfo, $path));
                finfo_close($finfo);
                if ($mime === 'image/pjpeg') {
                    $mime = 'image/jpeg';
                }
                return $mime;
            }
        }
        return '';
    }

    public function mimeMatchesExtension(string $extension, string $mime): bool
    {
        $extension = strtolower($extension);
        $mime = strtolower(trim($mime));
        $map = array(
            'jpg' => array('image/jpeg'),
            'jpeg' => array('image/jpeg'),
            'png' => array('image/png'),
            'gif' => array('image/gif'),
            'webp' => array('image/webp'),
            'pdf' => array('application/pdf', 'application/x-pdf'),
            'doc' => array('application/msword', 'application/octet-stream'),
            'docx' => array(
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/x-zip-compressed',
                'application/octet-stream',
            ),
            'xls' => array('application/vnd.ms-excel', 'application/octet-stream'),
            'xlsx' => array(
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/zip',
                'application/x-zip-compressed',
                'application/octet-stream',
            ),
            'csv' => array('text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'),
            'txt' => array('text/plain'),
            'zip' => array('application/zip', 'application/x-zip-compressed'),
        );
        if (!isset($map[$extension])) {
            return false;
        }
        return in_array($mime, $map[$extension], true);
    }

    public function writeDenyHtaccess(string $absoluteDir): void
    {
        if ($absoluteDir === '' || !is_dir($absoluteDir) || !is_writable($absoluteDir)) {
            return;
        }
        $htaccess = rtrim($absoluteDir, "\\/") . DIRECTORY_SEPARATOR . '.htaccess';
        if (is_file($htaccess)) {
            return;
        }
        @file_put_contents($htaccess, "Require all denied\nDeny from all\n");
    }

    public function guardExistingRoot(string $configuredRoot): string
    {
        $configuredRoot = $this->normalizeAbsolute($configuredRoot);
        $real = $configuredRoot !== '' ? realpath($configuredRoot) : false;
        if ($real === false || !is_dir($real)) {
            $this->log('Storage root missing: ' . $configuredRoot);
            throw new \RuntimeException('Storage unavailable.');
        }
        $real = $this->normalizeAbsolute($real);
        $approved = false;
        foreach ($this->approvedRoots() as $root) {
            $rootReal = realpath($root);
            if ($rootReal !== false && $this->insideRoot($real, $this->normalizeAbsolute($rootReal))) {
                $approved = true;
                break;
            }
        }
        if (!$approved) {
            throw new \RuntimeException('Storage unavailable.');
        }
        return $real;
    }

    protected function normalizeRelative(string $path): string
    {
        $path = trim(str_replace('\\', '/', $path));
        $path = trim($path, '/');
        if ($path === '' || $path === '.' || strpos($path, "\0") !== false || strpos($path, '..') !== false) {
            if (strpos($path, '..') !== false || strpos($path, "\0") !== false) {
                throw new \InvalidArgumentException('Invalid storage path.');
            }
            return '';
        }
        $parts = array();
        foreach (explode('/', $path) as $part) {
            $part = trim($part);
            if ($part === '' || $part === '.') {
                continue;
            }
            if ($part === '..') {
                throw new \InvalidArgumentException('Invalid storage path.');
            }
            $parts[] = $part;
        }
        return implode('/', $parts);
    }

    protected function safeSegment(string $value): string
    {
        $value = strtolower(trim(str_replace('\\', '/', $value)));
        $value = (string) preg_replace('/[^a-z0-9_\-]+/', '-', $value);
        return trim($value, '-');
    }

    protected function normalizeAbsolute(string $path): string
    {
        $path = trim(str_replace(array('/', '\\'), DIRECTORY_SEPARATOR, $path));
        return rtrim($path, "\\/");
    }

    protected function insideRoot(string $path, string $root): bool
    {
        $path = rtrim(str_replace('\\', '/', $path), '/');
        $root = rtrim(str_replace('\\', '/', $root), '/');
        if (stripos(PHP_OS, 'WIN') === 0) {
            $path = strtolower($path);
            $root = strtolower($root);
        }
        return $path === $root || strpos($path, $root . '/') === 0;
    }

    protected function log(string $message): void
    {
        if (function_exists('log_message')) {
            log_message('error', $message);
        }
    }
}
