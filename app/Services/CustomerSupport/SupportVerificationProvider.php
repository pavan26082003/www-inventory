<?php

namespace App\Services\CustomerSupport;

/**
 * Module-owned proof that a ticket requester may act for one customer company.
 * Customer Support does not query the source module database.
 * PHP 7.4.33 compatible.
 */
interface SupportVerificationProvider
{
    /**
     * @return string
     */
    public function moduleCode();

    /**
     * @param array $expected
     * @return array
     */
    public function consume(array $expected);
}
