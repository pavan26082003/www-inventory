<?php

namespace App\Services\CustomerSupport;

/**
 * Company entry decision from the ERP authorization read API.
 *
 * A pending historical workspace is not treated as authorized.
 * A verified company is opened only when the API reports an active grant.
 * This service does not connect to erp_db.
 *
 * PHP 7.4.33 compatible.
 */
class ErpCompanyEntryService
{
    /**
     * @param array|null $map
     * @param mixed $factorUserId
     * @return array
     */
    public function describe($map, $factorUserId)
    {
        $status = is_array($map) && isset($map['ownership_status'])
            ? (string) $map['ownership_status']
            : '';
        $erpBrandId = is_array($map) && isset($map['erp_brand_id'])
            ? (int) $map['erp_brand_id']
            : 0;
        $factorBrandId = is_array($map) && isset($map['factor_brand_id'])
            ? (int) $map['factor_brand_id']
            : 0;
        $factorUserId = (int) $factorUserId;

        if ($status !== 'verified' || $erpBrandId <= 0) {
            return array(
                'state' => 'legacy_unverified',
                'allowed' => false,
                'historical_workspace' => true,
                'outcome' => 'NOT_CHECKED',
                'user_module_access' => 'NOT_CHECKED',
                'message' => 'ERP company authorization is not complete for this workspace.'
            );
        }

        if ($factorBrandId <= 0 || $factorUserId <= 0) {
            return $this->denied('ERP identity or company mapping is incomplete.');
        }

        $result = (new ErpAuthorizationClient())->check(array(
            'factor_user_id' => $factorUserId,
            'factor_brand_id' => $factorBrandId,
            'source_module' => 'customer_support',
            'factor_branch_id' => null
        ));
        $outcome = isset($result['outcome']) ? (string) $result['outcome'] : 'PROVIDER_UNAVAILABLE';
        $userAccess = isset($result['user_module_access']) ? (string) $result['user_module_access'] : 'NOT_CHECKED';
        if ($outcome === 'AUTHORIZED' && $userAccess === 'AUTHORIZED') {
            return array(
                'state' => 'erp_authorized',
                'allowed' => true,
                'historical_workspace' => false,
                'outcome' => $outcome,
                'user_module_access' => $userAccess,
                'message' => 'ERP customer_support access is active for this company.'
            );
        }

        return $this->denied('ERP did not authorize customer_support for this company.', $outcome, $userAccess);
    }

    /**
     * @param string $message
     * @param string $outcome
     * @param string $userAccess
     * @return array
     */
    protected function denied($message, $outcome = 'NOT_CHECKED', $userAccess = 'NOT_CHECKED')
    {
        return array(
            'state' => 'erp_denied',
            'allowed' => false,
            'historical_workspace' => false,
            'outcome' => $outcome,
            'user_module_access' => $userAccess,
            'message' => $message
        );
    }
}
