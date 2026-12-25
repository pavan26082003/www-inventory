<?php

namespace APIs\V1\finance;

/**
 * AssetsApiController
 * Finance API controller for Fixed Assets.
 *
 * Uses FinanceResourceApiController; no API model is required.
 * Accepts standard Finance JSON payloads and ERP Universal request envelopes
 * where source_module/target_module communication is involved.
 */
class AssetsApiController extends FinanceResourceApiController
{
    protected $moduleKey = 'assets';
    protected $moduleLabel = 'Fixed Assets';
    protected $defaultResource = 'register';

    protected $resources = array(
        'register' => array('table' => 'finance_assets_register', 'label' => 'Asset Register'),
        'depreciation' => array('table' => 'finance_assets_depreciation', 'label' => 'Depreciation'),
        'disposals' => array('table' => 'finance_assets_disposals', 'label' => 'Disposals'),
        'transfers' => array('table' => 'finance_assets_transfers', 'label' => 'Transfers'),
        'maintenance' => array('table' => 'finance_assets_maintenance', 'label' => 'Maintenance'),
        'revenue' => array('table' => 'finance_assets_revenue', 'label' => 'Asset Revenue'),
    );
}
