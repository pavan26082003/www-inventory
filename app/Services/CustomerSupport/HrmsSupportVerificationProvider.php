<?php

namespace App\Services\CustomerSupport;

/**
 * HRMS proof is the existing single-use support intent.
 * PHP 7.4.33 compatible.
 */
class HrmsSupportVerificationProvider implements SupportVerificationProvider
{
    /**
     * @return string
     */
    public function moduleCode()
    {
        return 'HRMS';
    }

    /**
     * @param array $expected
     * @return array
     */
    public function consume(array $expected)
    {
        return (new HrmsSupportIntentClient())->consume($expected);
    }
}
