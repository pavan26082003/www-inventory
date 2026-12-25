<?php

namespace App\Services\HRMS;

use App\Models\HRMS\HrCases\HrCaseModel;
use Throwable;

/**
 * Centralized employee-facing HRMS navigation visibility.
 *
 * Normal employees: permission + governed self-service reason.
 * HR / Admin / operational roles are not decided here — callers must keep
 * their existing permission-driven nav and only apply these probes for
 * self-service-only profiles.
 *
 * PHP 7.4 compatible. No schema changes.
 */
class HrmsEmployeeSelfServiceNavService
{
    /**
     * Exit Management V1 (and its My Exit page) was retired; Exit Management V2 has no employee self-service page yet.
     */
    public function canShowEmployeeExitSelfService($brandId, $userId)
    {
        return false;
    }

    /**
     * Employee Relations for a normal employee (self / self_subject only).
     *
     * Membership in an HR case is NOT sufficient. Requires a governed
     * employee-facing action the actor is allowed to know exists.
     */
    public function canShowEmployeeRelationsSelfService($brandId, $userId)
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $userId = (int) $userId;
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $userId <= 0) {
            return false;
        }
        try {
            return (new HrCaseModel())->employeeHasGovernedSelfServiceReason($brandId, $userId);
        } catch (Throwable $e) {
            // Fail closed: do not surface ER navigation on probe failure.
            return false;
        }
    }
}
