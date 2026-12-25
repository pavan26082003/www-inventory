<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * HRMS Finance bridge configuration.
 *
 * The current payroll workflow uses ERP DB as the bridge. HRMS writes the
 * payroll payment request into erp_db and Finance fetches it from there.
 */
class HrmsFinance extends BaseConfig
{
    /**
     * Finance is opt-in. HRMS Payroll must work standalone when Finance is not
     * part of the customer deployment/subscription.
     */
    public bool $enabled = false;

    /**
     * Optional HRMS brand allow-list for Finance payroll handoff.
     * Leave empty to allow every HRMS brand when $enabled is explicitly true.
     */
    public array $enabledHrmsBrandIds = array();

    /** Current bridge mode. Do not use direct finance_db insert for payroll. */
    public string $mode = 'erp_bridge';

    /** Shared callback token. Keep blank in local demo only. */
    public string $callbackToken = '';

    /** Finance response event key expected by HRMS. */
    public string $responseEventKey = 'finance.hrms.payroll_payment.completed';

    /** Request key inserted into erp_requests / erp_module_integration_requests. */
    public string $payrollRequestKey = 'hrms.finance.payroll_payment.requested';

    /** Default currency used by HRMS payroll. */
    public string $currency = 'INR';

    /** Do not require HR approval in the current simplified workflow. */
    public bool $approvalRequired = false;
}
