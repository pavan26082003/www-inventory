<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Procurement module settings.
 * PHP 7.4.33 compatible.
 */
class Procurement extends BaseConfig
{
    /**
     * Standalone/dev mode: skip main-site login redirect and use the demo ERP user
     * when no session exists. Set false in production.
     */
    public $developmentMode = true;

    public $developmentExternalUserId = 177;

    public $developmentEmail = 'prafulsshah@yahoo.com';

    /**
     * Base path for user-scoped Procurement files:
     * {fileBasePath}/{user_id}/{brand_id}/procrument/...
     * Example: C:\Program Files\Ampps\www\files\users\177\1\procrument\...
     * Override with env PROCUREMENT_FILE_BASE_PATH.
     */
    public $fileBasePath = 'C:\\Program Files\\Ampps\\www\\files\\users';

    /**
     * Pages that have working views under app/Views/procurement/pages/.
     */
    public $workingPages = [
        'dashboard',
        'incoming-requests',
        'sourcing',
        'vendors',
        'vendor-activities',
        'rfq',
        'quotations',
        'finance-handoff',
        'purchase-orders',
        'goods-received',
        'grn-register',
        'vendor-invoices',
        'return-requests',
        'prn-queue',
        'purchase-returns',
        'prn-disputes',
        'advance-payments',
        'settings',
    ];
}
