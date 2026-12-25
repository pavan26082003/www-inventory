<?php

namespace App\Models\AssetManagement;

/**
 * Brand/branch module capability checks for Asset Management.
 *
 * Finance availability is subscription-based (erp_company_module_subscriptions).
 * It is NOT inferred from whether a Finance database or PHP module exists on disk.
 *
 * States:
 * - available   → Finance owns Finance decisions; AMS must not approve/reject/complete them
 * - unavailable → Brand has no Finance access; AMS may fallback on the same erp_requests row
 * - unknown     → Integration status error; no fallback and no silent "unavailable" claim
 */
class AmsModuleCapabilities
{
    /** @var array<string,array> */
    protected static $financeCache = array();

    /** @var array<string,array> */
    protected static $hrmsCache = array();

    /** @var array<string,array> */
    protected static $assetMasterCache = array();

    /**
     * Authoritative Finance capability for a brand/branch.
     *
     * @param int $brandId
     * @param int $branchId
     * @return array{
     *   state:string,
     *   available:bool,
     *   unavailable:bool,
     *   unknown:bool,
     *   can_dispatch:bool,
     *   ams_fallback_ok:bool,
     *   mode:?string,
     *   source:string,
     *   module_code:?string,
     *   subscription_status:?string,
     *   message:string
     * }
     */
    public static function financeCapability($brandId, $branchId = 0)
    {
        $brandId = (int) $brandId;
        $branchId = (int) $branchId;
        $cacheKey = $brandId . ':' . $branchId;
        if (array_key_exists($cacheKey, self::$financeCache)) {
            return self::$financeCache[$cacheKey];
        }

        if ($brandId <= 0) {
            $cap = self::capabilityResult('unknown', array(
                'source' => 'invalid_brand',
                'message' => 'Could not verify Finance subscription: brand context is missing. Retry after signing in again.',
            ));
            self::$financeCache[$cacheKey] = $cap;
            return $cap;
        }

        try {
            $cap = self::detectFinanceCapability($brandId, $branchId);
        } catch (\Throwable $e) {
            $cap = self::capabilityResult('unknown', array(
                'source' => 'erp_unreachable',
                'message' => 'Could not verify Finance subscription. Retry shortly. Asset Management will not make Finance decisions until connectivity is confirmed.',
            ));
        }

        self::$financeCache[$cacheKey] = $cap;
        return $cap;
    }

    /**
     * Backward-compatible boolean: true only when Finance is confirmed available.
     * Unknown does NOT count as available (fail-closed for AMS fallback decisions).
     *
     * @param int $brandId
     * @param int $branchId
     * @return bool
     */
    public static function brandHasFinance($brandId, $branchId = 0)
    {
        $cap = self::financeCapability($brandId, $branchId);
        return !empty($cap['available']);
    }

    /**
     * @param array $user module user with brand_id / branch_id
     * @return bool
     */
    public static function userHasFinance(array $user)
    {
        return self::brandHasFinance(
            (int) ($user['brand_id'] ?? 0),
            (int) ($user['branch_id'] ?? 0)
        );
    }

    /**
     * @param array $user
     * @return array
     */
    public static function userFinanceCapability(array $user)
    {
        return self::financeCapability(
            (int) ($user['brand_id'] ?? 0),
            (int) ($user['branch_id'] ?? 0)
        );
    }

    /**
     * @param int $brandId
     * @param int $branchId
     * @return array
     */
    public static function hrmsCapability($brandId, $branchId = 0)
    {
        $brandId = (int) $brandId;
        $branchId = (int) $branchId;
        $cacheKey = $brandId . ':' . $branchId;
        if (array_key_exists($cacheKey, self::$hrmsCache)) {
            return self::$hrmsCache[$cacheKey];
        }

        if ($brandId <= 0) {
            $cap = self::capabilityResult('unknown', array(
                'source' => 'invalid_brand',
                'message' => 'Could not verify HRMS subscription: brand context is missing.',
            ));
            self::$hrmsCache[$cacheKey] = $cap;
            return $cap;
        }

        try {
            $cap = self::detectModuleCapability($brandId, $branchId, array('HRMS'), array('internal_erp', 'external_api'));
        } catch (\Throwable $e) {
            $cap = self::capabilityResult('unknown', array(
                'source' => 'erp_unreachable',
                'message' => 'Could not verify HRMS subscription. Retry shortly.',
            ));
        }

        self::$hrmsCache[$cacheKey] = $cap;
        return $cap;
    }

    /**
     * Server-side guard before ANY AMS mutation of a Finance decision on erp_requests.
     *
     * @param int|array $brandOrUser
     * @param int $branchId
     * @return array capability
     * @throws \DomainException
     */
    public static function assertAmsMayDecideFinance($brandOrUser, $branchId = 0)
    {
        if (is_array($brandOrUser)) {
            $cap = self::userFinanceCapability($brandOrUser);
        } else {
            $cap = self::financeCapability((int) $brandOrUser, (int) $branchId);
        }

        if (!empty($cap['available'])) {
            throw new \DomainException(
                'This Finance request must be handled by the Finance module.'
            );
        }
        if (!empty($cap['unknown'])) {
            throw new \DomainException(
                $cap['message'] !== ''
                    ? $cap['message']
                    : 'Finance integration status could not be verified. Retry before recording a Finance decision in Asset Management.'
            );
        }
        if (empty($cap['ams_fallback_ok'])) {
            throw new \DomainException(
                'Asset Management cannot record a Finance decision for this brand right now.'
            );
        }

        return $cap;
    }

    /**
     * Whether AMS UI/API may expose fallback Finance actions.
     *
     * @param array $cap
     * @return bool
     */
    public static function amsFallbackOk(array $cap)
    {
        return !empty($cap['ams_fallback_ok']);
    }

    /**
     * @param int $brandId
     * @param int $branchId
     * @return array
     */
    protected static function detectFinanceCapability($brandId, $branchId)
    {
        return self::detectModuleCapability(
            $brandId,
            $branchId,
            array('FINANCE', 'EXTERNAL_FINANCE'),
            array('internal_erp', 'external_api'),
            array(
                'EXTERNAL_FINANCE' => array('external_api'),
            )
        );
    }

    /**
     * @param int $brandId
     * @param int $branchId
     * @param string[] $moduleCodes
     * @param string[] $defaultConnectedModes
     * @param array<string,string[]> $perCodeModes
     * @return array
     */
    protected static function detectModuleCapability(
        $brandId,
        $branchId,
        array $moduleCodes,
        array $defaultConnectedModes,
        array $perCodeModes = array()
    ) {
        $erp = AmsErpConnection::connect();

        try {
            $erp->table('erp_company_module_subscriptions')->limit(1)->get();
        } catch (\Throwable $e) {
            return self::capabilityResult('unknown', array(
                'source' => 'erp_subscription_table_unavailable',
                'message' => 'Could not verify module subscription. The ERP subscription registry is unavailable. Retry shortly.',
            ));
        }

        foreach ($moduleCodes as $code) {
            $row = $erp->table('erp_company_module_subscriptions')
                ->where('brand_id', $brandId)
                ->where('module_code', $code)
                ->groupStart()
                    ->where('branch_id', $branchId)
                    ->orWhere('branch_id', 0)
                ->groupEnd()
                ->orderBy('branch_id', 'DESC')
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();

            if (!self::isActiveSubscription($row)) {
                continue;
            }

            $mode = strtolower((string) ($row['integration_mode'] ?? 'manual'));
            $allowedModes = isset($perCodeModes[$code]) ? $perCodeModes[$code] : $defaultConnectedModes;
            if (!in_array($mode, $allowedModes, true)) {
                continue;
            }

            return self::capabilityResult('available', array(
                'mode' => $mode,
                'source' => 'erp_subscription',
                'module_code' => $code,
                'subscription_status' => (string) ($row['subscription_status'] ?? 'active'),
                'message' => 'Module is connected for this brand.',
            ));
        }

        return self::capabilityResult('unavailable', array(
            'source' => 'erp_subscription',
            'message' => 'Module is not enabled for this brand.',
        ));
    }

    /**
     * @param string $state available|unavailable|unknown
     * @param array $extra
     * @return array
     */
    protected static function capabilityResult($state, array $extra = array())
    {
        $state = strtolower((string) $state);
        if (!in_array($state, array('available', 'unavailable', 'unknown'), true)) {
            $state = 'unknown';
        }

        $available = $state === 'available';
        $unavailable = $state === 'unavailable';
        $unknown = $state === 'unknown';

        return array_merge(array(
            'state' => $state,
            'available' => $available,
            'unavailable' => $unavailable,
            'unknown' => $unknown,
            'can_dispatch' => $available,
            'ams_fallback_ok' => $unavailable,
            'mode' => null,
            'source' => 'unknown',
            'module_code' => null,
            'subscription_status' => null,
            'message' => '',
        ), $extra, array(
            'state' => $state,
            'available' => $available,
            'unavailable' => $unavailable,
            'unknown' => $unknown,
            'can_dispatch' => $available,
            'ams_fallback_ok' => $unavailable,
        ));
    }

    /**
     * @param array|null $row
     * @return bool
     */
    protected static function isActiveSubscription($row)
    {
        if (empty($row) || !is_array($row)) {
            return false;
        }
        $status = strtolower((string) ($row['subscription_status'] ?? 'inactive'));
        if (!in_array($status, array('active', 'trial'), true)) {
            return false;
        }
        $expiresAt = $row['expires_at'] ?? null;
        if ($expiresAt && strtotime((string) $expiresAt) !== false
            && strtotime((string) $expiresAt) < strtotime(date('Y-m-d 00:00:00'))
        ) {
            return false;
        }
        return true;
    }

    /**
     * Pick Finance vs AMS-local wording.
     *
     * @param bool|array $hasFinanceOrCap
     * @param string $withFinance
     * @param string $withoutFinance
     * @return string
     */
    public static function copy($hasFinanceOrCap, $withFinance, $withoutFinance)
    {
        $has = is_array($hasFinanceOrCap)
            ? !empty($hasFinanceOrCap['available'])
            : (bool) $hasFinanceOrCap;
        return $has ? (string) $withFinance : (string) $withoutFinance;
    }

    /**
     * Standard action / handoff labels used across Maintenance, Repairs, Renewals.
     *
     * @param bool|array $hasFinanceOrCap
     * @return array{send:string,send_receipt:string,upload_and_send:string,column:string,pending_kpi:string,handoff_pending:string,recorded:string,ready:string,confirm:string,approved:string}
     */
    public static function labels($hasFinanceOrCap)
    {
        $hasFinance = is_array($hasFinanceOrCap)
            ? !empty($hasFinanceOrCap['available'])
            : (bool) $hasFinanceOrCap;
        return array(
            'send' => self::copy($hasFinance, 'Send to Finance', 'Record payment evidence'),
            'send_receipt' => self::copy($hasFinance, 'Send Receipt to Finance', 'Record payment evidence'),
            'upload_and_send' => self::copy(
                $hasFinance,
                'Upload Receipt and Send to Finance',
                'Upload Receipt and Record Evidence'
            ),
            'column' => self::copy($hasFinance, 'Finance', 'Payment'),
            'pending_kpi' => self::copy($hasFinance, 'Finance pending', 'Payment evidence pending'),
            'handoff_pending' => self::copy($hasFinance, 'Finance Handoff Pending', 'Payment Evidence Pending'),
            'recorded' => self::copy($hasFinance, 'Sent to Finance', 'Payment Recorded'),
            'ready' => self::copy($hasFinance, 'Ready to Send', 'Ready to Record'),
            'confirm' => self::copy($hasFinance, 'Confirm Finance', 'Approve in Asset Management'),
            'approved' => self::copy($hasFinance, 'Finance Approved', 'Approved in Asset Management'),
            'accounting_required' => self::copy($hasFinance, 'Waiting for Finance', 'Accounting Confirmation Required'),
            'accounting_confirm' => self::copy($hasFinance, 'Confirm Finance', 'Confirm in Asset Management'),
            'accounting_confirmed' => self::copy($hasFinance, 'Finance Confirmed', 'Accounting Confirmed'),
        );
    }

    /**
     * User-facing approval label that never claims "Finance approved" for AMS fallback.
     *
     * @param string $status
     * @param array|null $meta
     * @param bool|array $hasFinanceOrCap
     * @return string
     */
    public static function approvalDisplayLabel($status, $meta = null, $hasFinanceOrCap = true)
    {
        $s = strtolower(trim((string) $status));
        $meta = is_array($meta) ? $meta : array();
        $fallback = !empty($meta['fallback_handled'])
            || !empty($meta['ams_self_confirmed'])
            || ((string) ($meta['handler_module'] ?? '') === 'asset_management');

        if ($fallback && in_array($s, array('approved', 'completed', 'finance_approved', 'payment_completed'), true)) {
            return 'Approved in Asset Management';
        }

        $labels = self::labels($hasFinanceOrCap);
        if (in_array($s, array('approved', 'finance_approved'), true)) {
            return $labels['approved'];
        }
        return self::financeStatusLabel($s, $hasFinanceOrCap);
    }

    /**
     * Finance-link chip labels (operational finance_status field).
     *
     * @param string $status
     * @param bool|array $hasFinanceOrCap
     * @return string
     */
    public static function financeStatusLabel($status, $hasFinanceOrCap = true)
    {
        $s = strtolower(trim((string) $status));
        $labels = self::labels($hasFinanceOrCap);
        $map = array(
            '' => 'Not Required',
            'not_required' => 'Not Required',
            'none' => 'Not Required',
            'not_started' => 'Not Started',
            'receipt_pending' => 'Payment Evidence Required',
            'documents_pending' => 'Payment Evidence Required',
            'ready_to_send' => $labels['ready'],
            'pending' => 'Awaiting Finance',
            'sent' => $labels['recorded'],
            'department_approved' => $labels['recorded'],
            'approved' => $labels['approved'],
            'acknowledged' => 'Acknowledged',
            'payment_completed' => 'Payment Completed',
            'rejected' => 'Rejected',
            'correction_required' => 'Correction Required',
            'finance_pending' => 'Finance Pending',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
        );
        return isset($map[$s]) ? $map[$s] : ucwords(str_replace('_', ' ', $s !== '' ? $s : 'not_required'));
    }

    /**
     * Disposal / incident accounting chip — never "Waiting for Finance" when Finance is unavailable.
     *
     * @param string $status
     * @param bool|array $hasFinanceOrCap
     * @return string
     */
    public static function accountingStatusLabel($status, $hasFinanceOrCap = true)
    {
        $s = strtolower(trim((string) $status));
        $labels = self::labels($hasFinanceOrCap);
        $has = is_array($hasFinanceOrCap)
            ? !empty($hasFinanceOrCap['available'])
            : (bool) $hasFinanceOrCap;
        if (in_array($s, array('pending', 'sent', 'finance_pending', 'not_sent', 'awaiting_finance', 'ready_to_send'), true)) {
            return $has ? 'Waiting for Finance' : $labels['accounting_required'];
        }
        if (in_array($s, array('confirmed', 'approved', 'completed', 'acknowledged'), true)) {
            return $has ? $labels['accounting_confirmed'] : $labels['accounting_confirmed'];
        }
        return self::financeStatusLabel($s, $hasFinanceOrCap);
    }

    /**
     * Fulfillment values that mean Finance/AMS accounting is done.
     *
     * @return string[]
     */
    public static function financeConfirmedFulfillments()
    {
        return array(
            'approved', 'acknowledged', 'paid', 'payment_completed', 'refund_completed',
            'completed', 'settled', 'writeoff_completed', 'accounting_completed',
            'sale_recorded', 'employee_recovery_completed', 'insurance_claim_completed',
            'vendor_compensation_completed', 'repair_expense_completed', 'loss_recognized',
        );
    }

    /**
     * Map incident finance treatment onto the ERP fulfillment result.
     * Never default every fallback to write-off.
     *
     * @param string $treatment
     * @return string
     */
    public static function incidentFulfillmentForTreatment($treatment)
    {
        $treatment = strtolower(trim((string) $treatment));
        $map = array(
            'repair_expense' => 'repair_expense_completed',
            'replacement_expense' => 'payment_completed',
            'employee_recovery' => 'employee_recovery_completed',
            'insurance_claim' => 'insurance_claim_completed',
            'vendor_compensation' => 'vendor_compensation_completed',
            'refund' => 'refund_completed',
            'write_off' => 'writeoff_completed',
            'loss_recognition' => 'loss_recognized',
        );
        return isset($map[$treatment]) ? $map[$treatment] : 'accounting_completed';
    }

    /**
     * Map disposal execution onto the ERP fulfillment result.
     *
     * @param array $execution
     * @return string
     */
    public static function disposalFulfillmentForExecution(array $execution)
    {
        $method = strtolower(trim((string) ($execution['final_disposal_method'] ?? $execution['disposal_method'] ?? '')));
        $amountType = strtolower(trim((string) ($execution['amount_type'] ?? 'none')));
        if ($method === 'sell' || $amountType === 'sale') {
            return 'sale_recorded';
        }
        if ($amountType === 'refund' || $method === 'return_to_vendor') {
            return 'refund_completed';
        }
        if ($amountType === 'expense') {
            return 'payment_completed';
        }
        if ($method === 'write_off' || $method === 'donate' || !empty($execution['accounting_write_off'])) {
            return 'writeoff_completed';
        }
        return 'accounting_completed';
    }

    /**
     * Integration health rows for Settings.
     *
     * @param int $brandId
     * @param int $branchId
     * @return array{finance:array,hrms:array,asset_master:array}
     */
    public static function integrationHealth($brandId, $branchId = 0)
    {
        $finance = self::financeCapability($brandId, $branchId);
        $hrms = self::hrmsCapability($brandId, $branchId);
        $cacheKey = (string) ((int) $brandId);
        if (!isset(self::$assetMasterCache[$cacheKey])) {
            $health = (new AssetsTagClient())->health((int) $brandId);
            $state = (string) ($health['state'] ?? (!empty($health['success']) ? 'available' : 'unavailable'));
            self::$assetMasterCache[$cacheKey] = array(
                'label' => 'Asset Master / AssetsTag',
                'state' => $state,
                'status_label' => $state === 'available'
                    ? 'Connected'
                    : ($state === 'configuration_error' ? 'Configuration error' : 'Unavailable'),
                'message' => (string) ($health['message'] ?? 'Physical asset identity lookup and lifecycle synchronization.'),
            );
        }
        $assetMaster = self::$assetMasterCache[$cacheKey];

        return array(
            'finance' => array(
                'label' => 'Finance',
                'state' => $finance['state'],
                'status_label' => $finance['available']
                    ? 'Connected'
                    : ($finance['unavailable'] ? 'Not subscribed' : 'Error'),
                'message' => $finance['message'],
            ),
            'hrms' => array(
                'label' => 'HRMS',
                'state' => $hrms['state'],
                'status_label' => $hrms['available']
                    ? 'Connected'
                    : ($hrms['unavailable'] ? 'Not subscribed' : 'Error'),
                'message' => $hrms['message'],
            ),
            'asset_master' => $assetMaster,
        );
    }

    /** Clear in-process caches (tests / long-running workers). */
    public static function clearCache()
    {
        self::$financeCache = array();
        self::$hrmsCache = array();
        self::$assetMasterCache = array();
    }
}
