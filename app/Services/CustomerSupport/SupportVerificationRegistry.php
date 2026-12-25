<?php

namespace App\Services\CustomerSupport;

use Config\CustomerSupportIntegrationModules;
use Config\CustomerSupportOnboarding;

/**
 * Resolves a module verification provider.
 * Finance, CRM, and Sales have no provider until their own backends issue proof.
 * PHP 7.4.33 compatible.
 */
class SupportVerificationRegistry
{
    /**
     * @param string $moduleCode
     * @return SupportVerificationProvider|null
     */
    public function providerFor($moduleCode)
    {
        $moduleCode = CustomerSupportIntegrationModules::normalize($moduleCode);
        if ($moduleCode === 'HRMS' && CustomerSupportOnboarding::hrmsVerifiedOnboardingEnabled()) {
            return new HrmsSupportVerificationProvider();
        }

        return null;
    }
}
