<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Finance module settings.
 * Inventory valuation is weighted average. Purchase bills debit Purchase Accounts
 * and update the stock register. Stock-in-hand on the balance sheet moves only
 * when an explicit closing-stock journal is posted, so purchases and closing stock
 * are not both counted in profit.
 */
class Finance extends BaseConfig
{
    public $database = 'finance_db';
    public $valuationMethod = 'weighted_average';
    public $currency = 'INR';
    public $assetBase = 'finance_assets/';
}
