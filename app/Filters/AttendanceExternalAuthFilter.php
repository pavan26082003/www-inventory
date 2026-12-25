<?php

namespace App\Filters;

use App\Services\HRMS\Attendance\AttendanceExternalAuthException;
use App\Services\HRMS\Attendance\AttendanceExternalAuthGuard;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Bearer authentication for /api/v1/hrms/attendance external routes.
 * Does not apply to browser admin routes or device-key routes.
 */
class AttendanceExternalAuthFilter implements FilterInterface
{
    /**
     * @param mixed $arguments
     * @return mixed
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $permission = '';
        if (is_array($arguments) && isset($arguments[0])) {
            $permission = (string) $arguments[0];
        }
        try {
            (new AttendanceExternalAuthGuard())->authorize($request, $permission);
            return null;
        } catch (AttendanceExternalAuthException $e) {
            return service('response')
                ->setStatusCode($e->statusCode())
                ->setJSON($e->payload());
        }
    }

    /**
     * @param mixed $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
