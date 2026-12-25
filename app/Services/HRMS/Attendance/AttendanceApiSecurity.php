<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Security;

/**
 * CSRF still protects browser forms. The external attendance routes authenticate
 * with a Bearer token or a device credential, so they do not use the Rise.php
 * cookie exception list.
 */
class AttendanceApiSecurity extends Security
{
    /**
     * Routes load before the CSRF filter. Installing here keeps the bypass inside
     * attendance code, so Rise.php and the shared service config stay unchanged.
     */
    public static function install(): void
    {
        $config = config('Security');
        if (!is_object($config)) {
            $config = config('App');
        }
        \Config\Services::injectMock('security', new self($config));
    }

    /**
     * @param \Config\App|\Config\Security $config
     */
    public function __construct($config)
    {
        parent::__construct($config);
    }

    /**
     * @return $this|false
     */
    public function verify(RequestInterface $request)
    {
        if ($this->isExternalAttendanceApi($request)) {
            return $this;
        }

        return parent::verify($request);
    }

    private function isExternalAttendanceApi(RequestInterface $request): bool
    {
        $path = '';
        if (method_exists($request, 'getUri')) {
            $uri = $request->getUri();
            if (is_object($uri) && method_exists($uri, 'getPath')) {
                $path = (string) $uri->getPath();
            }
        }
        $blob = strtolower(implode("\n", array(
            $path,
            (string) ($_SERVER['REQUEST_URI'] ?? ''),
            (string) ($_SERVER['PATH_INFO'] ?? ''),
            (string) ($_SERVER['ORIG_PATH_INFO'] ?? ''),
            (string) ($_SERVER['REDIRECT_URL'] ?? ''),
        )));

        return strpos($blob, 'api/v1/hrms/attendance/') !== false;
    }
}
