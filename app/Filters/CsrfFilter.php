<?php

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

/**
 * Browser-session CSRF stays on for ordinary form posts.
 * External attendance APIs authenticate with a Bearer token, so they are not
 * subject to the session cookie. A rejected CSRF check on an API client
 * returns JSON. The framework otherwise answers those clients with an empty 403.
 * PHP 7.4 compatible.
 */
class CsrfFilter extends CSRF
{
    /**
     * @param mixed $arguments
     * @return mixed
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        if (is_object($request) && method_exists($request, 'isCLI') && $request->isCLI()) {
            return null;
        }
        if ($this->isExternalAttendanceApi($request)) {
            return null;
        }
        try {
            service('security')->verify($request);
        } catch (SecurityException $e) {
            if ($this->wantsJsonFailure($request)) {
                return service('response')->setStatusCode(403)->setJSON(array(
                    'success' => false,
                    'message' => 'Request verification failed.',
                    'error_code' => 'CSRF_REJECTED',
                    'data' => array(),
                ));
            }
            if (service('security')->shouldRedirect() && is_object($request) && method_exists($request, 'isAJAX') && !$request->isAJAX()) {
                return redirect()->back()->with('error', $e->getMessage());
            }
            throw $e;
        }
        return null;
    }

    /** @param \CodeIgniter\HTTP\RequestInterface $request */
    private function isExternalAttendanceApi($request): bool
    {
        foreach ($this->paths($request) as $path) {
            if ($path === 'api/v1/hrms/attendance' || strpos($path, 'api/v1/hrms/attendance/') === 0) {
                return true;
            }
        }
        return false;
    }

    /** @param \CodeIgniter\HTTP\RequestInterface $request */
    private function wantsJsonFailure($request): bool
    {
        foreach ($this->paths($request) as $path) {
            if ($path === 'api' || strpos($path, 'api/') === 0) {
                return true;
            }
        }
        $accept = '';
        if (is_object($request) && method_exists($request, 'getHeaderLine')) {
            $accept = strtolower((string) $request->getHeaderLine('Accept'));
        }
        if ($accept === '' && !empty($_SERVER['HTTP_ACCEPT'])) {
            $accept = strtolower((string) $_SERVER['HTTP_ACCEPT']);
        }
        return $accept !== '' && strpos($accept, 'text/html') === false;
    }

    /**
     * @param \CodeIgniter\HTTP\RequestInterface $request
     * @return array<int,string>
     */
    private function paths($request): array
    {
        $raw = array();
        if (is_object($request) && method_exists($request, 'getUri')) {
            $raw[] = (string) $request->getUri()->getPath();
        }
        foreach (array('REQUEST_URI', 'PATH_INFO', 'ORIG_PATH_INFO', 'REDIRECT_URL') as $key) {
            if (!empty($_SERVER[$key])) {
                $raw[] = (string) $_SERVER[$key];
            }
        }
        $paths = array();
        foreach ($raw as $value) {
            $parsed = parse_url($value, PHP_URL_PATH);
            $path = strtolower(trim(is_string($parsed) ? $parsed : ''));
            $path = trim($path, '/');
            if (strpos($path, 'index.php/') === 0) {
                $path = substr($path, strlen('index.php/'));
            } elseif ($path === 'index.php') {
                $path = '';
            }
            if ($path !== '') {
                $paths[$path] = $path;
            }
        }
        return array_values($paths);
    }
}
