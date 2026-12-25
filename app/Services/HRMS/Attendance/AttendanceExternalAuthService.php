<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use App\Services\HRMS\Authorization\FactorBranchId;
use App\Services\HRMS\FactorOrganizationKey;
use Config\AttendanceExternalApi;
use RuntimeException;

/**
 * Static Bearer authentication for external Attendance APIs.
 * The credential is an application grant, not an HRMS user session.
 */
final class AttendanceExternalAuthService
{
    /**
     * Identifies the external application and checks one endpoint permission.
     * Company and branch are not part of this result.
     *
     * @param \CodeIgniter\HTTP\RequestInterface $request
     * @return array<string,mixed>
     */
    public function authenticate($request, string $permission): array
    {
        $config = config(AttendanceExternalApi::class);
        if (!$config instanceof AttendanceExternalApi || empty($config->enabled)) {
            throw new AttendanceExternalAuthException('External Attendance API is disabled.', 403, 'EXTERNAL_API_DISABLED');
        }
        $this->assertHttps($request, !empty($config->requireHttps));

        $header = $this->authorizationHeader($request);
        if ($header === '') {
            throw new AttendanceExternalAuthException('API access token is required.', 401, 'MISSING_API_TOKEN');
        }
        if (!preg_match('/^Bearer\s+(\S+)\s*$/i', $header, $match)) {
            throw new AttendanceExternalAuthException('Authorization must be a Bearer token.', 401, 'MALFORMED_API_TOKEN');
        }
        $token = (string) $match[1];
        if (strlen($token) < 40 || strlen($token) > 200) {
            throw new AttendanceExternalAuthException('Invalid API access token.', 401, 'INVALID_API_TOKEN');
        }

        $presented = hash('sha256', $token);
        $matched = null;
        $disabled = false;
        foreach ((array) $config->tokens as $row) {
            if (!is_array($row)) {
                continue;
            }
            $known = strtolower(trim((string) ($row['token_sha256'] ?? '')));
            if (strlen($known) !== 64 || !hash_equals($known, $presented)) {
                continue;
            }
            if (empty($row['enabled'])) {
                $disabled = true;
                break;
            }
            $matched = $row;
            break;
        }
        if ($disabled) {
            throw new AttendanceExternalAuthException('API access token is disabled.', 403, 'API_TOKEN_DISABLED');
        }
        if ($matched === null) {
            throw new AttendanceExternalAuthException('Invalid API access token.', 401, 'INVALID_API_TOKEN');
        }

        $permissions = array();
        foreach ((array) ($matched['permissions'] ?? array()) as $name) {
            $permissions[] = (string) $name;
        }
        if ($permission === '' || !in_array($permission, $permissions, true)) {
            throw new AttendanceExternalAuthException('This API token cannot call that operation.', 403, 'PERMISSION_DENIED');
        }

        if ($permission === 'attendance.punch.bulk') {
            $offline = (isset($config->offlineBulk) && is_array($config->offlineBulk)) ? $config->offlineBulk : array();
            $limit = (int) ($matched['offline_rate_limit_per_minute'] ?? ($offline['rate_limit_per_minute'] ?? 10));
            $this->assertRateLimit((string) ($matched['id'] ?? 'token'), 'offline', max(1, $limit));
        } else {
            $biometric = in_array($permission, array(
                'face.enroll',
                'face.images.read',
                'face.revoke',
                'face.verify',
                'attendance.punch',
                'employees.photo.read',
            ), true);
            $limit = (int) ($biometric ? ($matched['biometric_rate_limit_per_minute'] ?? 20) : ($matched['rate_limit_per_minute'] ?? 60));
            $this->assertRateLimit((string) ($matched['id'] ?? 'token'), $biometric ? 'biometric' : 'standard', max(1, $limit));
        }

        return array(
            'id' => (string) ($matched['id'] ?? ''),
            'permissions' => $permissions,
            'punch_device_uid' => trim((string) ($matched['punch_device_uid'] ?? '')),
            'offline_signing_key_id' => trim((string) ($matched['offline_signing_key_id'] ?? '')),
            // Only an explicit server-side token setting can select platform access.
            'company_access_mode' => (string) ($matched['company_access_mode'] ?? 'restricted'),
            'company_grants' => $this->companyGrants($matched),
        );
    }

    /**
     * Explicit brand to branch grants. An empty result is not company-wide access.
     *
     * @param array<string,mixed> $row
     * @return array<string,array<int,string>>
     */
    private function companyGrants(array $row): array
    {
        $source = $row['company_grants'] ?? null;
        if (!is_array($source)) {
            return array();
        }
        $grants = array();
        foreach ($source as $brand => $branches) {
            if (!is_string($brand) && !is_int($brand)) {
                continue;
            }
            $brandId = FactorOrganizationKey::id($brand);
            if ($brandId === '' || !preg_match('/^[A-Za-z][A-Za-z0-9_-]{3,59}$/', $brandId)) {
                continue;
            }
            if (!is_array($branches)) {
                continue;
            }
            $clean = array();
            foreach ($branches as $branch) {
                $branchId = FactorBranchId::normalize($branch);
                if ($branchId === '') {
                    continue;
                }
                $clean[$branchId] = $branchId;
            }
            if ($clean) {
                $grants[$brandId] = array_values($clean);
            }
        }
        return $grants;
    }

    /** @param \CodeIgniter\HTTP\RequestInterface $request */
    public function authorizationHeader($request): string
    {
        $header = '';
        if (is_object($request) && method_exists($request, 'getHeaderLine')) {
            $header = trim((string) $request->getHeaderLine('Authorization'));
        }
        if ($header === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $header = trim((string) $_SERVER['HTTP_AUTHORIZATION']);
        }
        if ($header === '' && !empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $header = trim((string) $_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
        }
        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (is_array($headers)) {
                foreach ($headers as $name => $value) {
                    if (strcasecmp((string) $name, 'Authorization') === 0) {
                        $header = trim((string) $value);
                        break;
                    }
                }
            }
        }
        return $header;
    }

    /** @param \CodeIgniter\HTTP\RequestInterface $request */
    private function assertHttps($request, bool $required): void
    {
        if (!$required) {
            return;
        }
        $host = '';
        if (is_object($request) && method_exists($request, 'getServer')) {
            $host = strtolower((string) $request->getServer('HTTP_HOST'));
        }
        if ($host === '' && !empty($_SERVER['HTTP_HOST'])) {
            $host = strtolower((string) $_SERVER['HTTP_HOST']);
        }
        $hostOnly = (string) preg_replace('/:\d+$/', '', $host);
        $local = in_array($hostOnly, array('localhost', '127.0.0.1', '::1'), true)
            || substr($hostOnly, -6) === '.local'
            || substr($hostOnly, -4) === '.test';
        if ($local) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        if (!$https) {
            throw new AttendanceExternalAuthException('External Attendance APIs require HTTPS.', 403, 'HTTPS_REQUIRED');
        }
    }

    private function assertRateLimit(string $tokenId, string $bucket, int $limit): void
    {
        $safeId = preg_replace('/[^A-Za-z0-9._-]/', '', $tokenId);
        if (!is_string($safeId) || $safeId === '') {
            $safeId = 'token';
        }
        $dir = $this->rateCounterDirectory();
        $minute = (string) (int) floor(time() / 60);
        $name = substr(hash('sha256', $safeId . '|' . $bucket), 0, 32) . '-' . $minute . '.php';
        $path = $dir . DIRECTORY_SEPARATOR . $name;
        $handle = @fopen($path, 'c+');
        if ($handle === false) {
            throw new AttendanceExternalAuthException('External Attendance API is temporarily unavailable.', 503, 'RATE_LIMIT_UNAVAILABLE');
        }
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('rate lock');
            }
            $count = $this->readCounter($handle) + 1;
            if ($count > $limit) {
                throw new AttendanceExternalAuthException('API rate limit exceeded. Try again shortly.', 429, 'RATE_LIMITED');
            }
            $payload = $this->counterPrefix() . (string) $count;
            ftruncate($handle, 0);
            rewind($handle);
            $written = fwrite($handle, $payload);
            fflush($handle);
            if ($written !== strlen($payload)) {
                throw new RuntimeException('rate write');
            }
        } catch (AttendanceExternalAuthException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new AttendanceExternalAuthException('External Attendance API is temporarily unavailable.', 503, 'RATE_LIMIT_UNAVAILABLE');
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * Direct HTTP execution returns 403 and does not print the counter.
     * This still applies when Apache is not reading .htaccess files.
     */
    private function counterPrefix(): string
    {
        return "<?php http_response_code(403); exit; ?>\n";
    }

    /** @param resource $handle */
    private function readCounter($handle): int
    {
        rewind($handle);
        $raw = stream_get_contents($handle);
        if (!is_string($raw) || $raw === '') {
            return 0;
        }
        $prefix = $this->counterPrefix();
        if (strpos($raw, $prefix) === 0) {
            $raw = substr($raw, strlen($prefix));
        }
        return (int) $raw;
    }

    /**
     * Counters live beside the existing attendance files, not in writable/.
     * Only files/attendance/_private is created. Face images are not moved.
     */
    private function rateCounterDirectory(): string
    {
        $attendance = rtrim(str_replace('\\', '/', FCPATH), '/') . '/files/attendance';
        $private = $attendance . '/_private';
        $dir = $private . '/rate';
        if (is_link($attendance) || is_link($private) || is_link($dir)) {
            throw new AttendanceExternalAuthException('External Attendance API is temporarily unavailable.', 503, 'RATE_LIMIT_UNAVAILABLE');
        }
        if (!is_dir($dir)) {
            $umask = umask(0);
            try {
                $created = @mkdir($dir, 0750, true);
            } finally {
                umask($umask);
            }
            if (!$created && !is_dir($dir)) {
                throw new AttendanceExternalAuthException('External Attendance API is temporarily unavailable.', 503, 'RATE_LIMIT_UNAVAILABLE');
            }
        }
        $this->installPrivateDenyFile($private);
        if (!is_writable($dir)) {
            $this->repairPrivateDirectory($private);
            $this->repairPrivateDirectory($dir);
            clearstatcache(true, $dir);
        }
        if (!is_dir($dir) || is_link($dir) || !is_writable($dir)) {
            throw new AttendanceExternalAuthException('External Attendance API is temporarily unavailable.', 503, 'RATE_LIMIT_UNAVAILABLE');
        }
        return $dir;
    }

    private function installPrivateDenyFile(string $private): void
    {
        $path = $private . '/.htaccess';
        if (is_file($path)) {
            return;
        }
        $rules = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
            . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n"
            . "Options -Indexes\n";
        @file_put_contents($path, $rules);
    }

    private function repairPrivateDirectory(string $dir): void
    {
        $root = rtrim(str_replace('\\', '/', FCPATH), '/') . '/files/attendance/_private';
        $normalized = str_replace('\\', '/', $dir);
        if (strpos($normalized, $root) !== 0 || !is_dir($dir) || is_link($dir)) {
            return;
        }
        @chmod($dir, 0750);
    }
}

final class AttendanceExternalAuthException extends RuntimeException
{
    /** @var int */
    private $statusCode;

    /** @var string */
    private $errorCode;

    /** @var array<string,mixed> */
    private $data;

    /**
     * @param array<string,mixed> $data
     */
    public function __construct(string $message, int $statusCode, string $errorCode, array $data = array())
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->errorCode = $errorCode;
        $this->data = $data;
    }

    public function statusCode(): int
    {
        return $this->statusCode;
    }

    /** @return array<string,mixed> */
    public function payload(): array
    {
        return array(
            'success' => false,
            'message' => $this->getMessage(),
            'error_code' => $this->errorCode,
            'data' => $this->data,
        );
    }
}
