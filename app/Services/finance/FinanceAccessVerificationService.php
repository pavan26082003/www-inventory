<?php

namespace App\Services\finance;

/**
 * Strict Finance entry gate facade over FinanceEntryContextResolver.
 * Identity, membership, and module grants use the in-process Factor services.
 * PHP 7.4.33 compatible.
 */
class FinanceAccessVerificationService
{
    /** @var FinanceEntryContextResolver */
    protected $resolver;

    public function __construct(FinanceEntryContextResolver $resolver = null)
    {
        $this->resolver = $resolver ?: new FinanceEntryContextResolver();
    }

    /**
     * @param int $factorUserId trusted session Factor user id
     * @param string $email
     * @param string $requestedFactorBrand
     * @param string $requestedFactorBranch
     * @param int $requestedLocalCompany unused for Factor authority (kept for call-site compatibility)
     * @param int $requestedLocalBranch unused for Factor authority
     * @param array $financeUser optional local finance_users row
     * @return array
     */
    public function verify(
        $factorUserId,
        $email,
        $requestedFactorBrand,
        $requestedFactorBranch,
        $requestedLocalCompany = 0,
        $requestedLocalBranch = 0,
        array $financeUser = array()
    ) {
        unset($requestedLocalCompany, $requestedLocalBranch);
        return $this->resolver->resolve(
            (int) $factorUserId,
            (string) $email,
            (string) $requestedFactorBrand,
            (string) $requestedFactorBranch,
            $financeUser
        );
    }
}
