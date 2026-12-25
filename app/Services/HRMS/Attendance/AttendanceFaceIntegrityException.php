<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use DomainException;

/** A stored template could not be checked. It is not treated as a clear duplicate result. */
class AttendanceFaceIntegrityException extends DomainException
{
    /** @var array<int,array<string,mixed>> */
    public $failures = array();
}
