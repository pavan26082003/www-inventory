<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

/**
 * Request-scoped token identity. CodeIgniter creates one shared instance per
 * PHP request and discards it when the request ends.
 */
final class AttendanceExternalRequestContext
{
    /** @var array<string,mixed>|null */
    private $token = null;

    /** @param array<string,mixed> $token */
    public function setToken(array $token): void
    {
        $this->token = $token;
    }

    /** @return array<string,mixed>|null */
    public function token(): ?array
    {
        return $this->token;
    }
}
