<?php

namespace Config;

/**
 * Temporary Clear Payroll Run switch (PHP 7.4 compatible).
 * Set ENABLED to false to hide the button and reject the action.
 * There is no simulated-payment or month allow-list.
 */
final class HRMS_PayrollClearRun
{
    public const ENABLED = false;

    public static function enabled(): bool
    {
        return self::ENABLED === true;
    }
}
