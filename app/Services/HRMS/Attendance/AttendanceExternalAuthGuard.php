<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

/**
 * Fail-closed gate for the external Face Attendance API.
 * Token identity, permission, HTTPS, and rate limit stay in AttendanceExternalAuthService.
 * Brand and branch authorization stays in AttendanceExternalScopeResolver.
 */
final class AttendanceExternalAuthGuard
{
    /**
     * @param \CodeIgniter\HTTP\RequestInterface $request
     * @return array<string,mixed>
     */
    public function authorize($request, string $permission): array
    {
        $token = (new AttendanceExternalAuthService())->authenticate($request, $permission);
        $context = service('attendanceExternalContext');
        if (is_object($context) && method_exists($context, 'setToken')) {
            $context->setToken($token);
        }
        return (new AttendanceExternalScopeResolver())->resolve($request, $token, $permission);
    }
}
