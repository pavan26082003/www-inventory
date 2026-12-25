<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

use DomainException;

/** Duplicate block that carries the audit reference. It does not approve a template. */
class AttendanceFaceDuplicateException extends DomainException
{
    /** @var int */
    public $reviewId = 0;

    /** @var array<int,int> */
    public $conflicts = array();

    /** @var bool */
    public $replacementPreserved = false;
}
