<?php

namespace App\Services\Finance\Setup;

use App\Models\Finance\CompanyModel;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\FinanceException;

/**
 * Tally-style company features. These control voucher behaviour and never rewrite posted history.
 */
class AccountingSetupService
{
    /** @var SettingsStore */
    protected $settings;
    /** @var FinanceStore */
    protected $store;

    public function __construct()
    {
        $this->settings = new SettingsStore();
        $this->store = new FinanceStore();
    }

    public function defaults()
    {
        return array(
            'maintain_accounts' => 1,
            'bill_wise' => 1,
            'cost_centres' => 0,
            'interest' => 0,
            'multi_currency' => 0,
            'inventory' => 1,
            'integrate_inventory' => 1,
            'multiple_godowns' => 0,
            'batch' => 0,
            'alternate_units' => 0,
            'stock_references' => 0,
            'gst' => 1,
            'multiple_gst' => 0,
            'tds' => 0,
            'tcs' => 0,
            'einvoice' => 0,
            'eway' => 0,
            'single_entry' => 1,
            'double_entry' => 1,
            'item_invoice' => 1,
            'accounting_invoice' => 1,
            'bill_allocation' => 1,
            'require_narration' => 0,
            'require_approval' => 1,
            'auto_post' => 0,
            'prevent_negative' => 1,
            'prevent_duplicate' => 1,
            'books_beginning' => '',
            'gstin' => '',
            'gst_state' => '',
            'report_view' => 'detailed',
        );
    }

    public function sections()
    {
        return array(
            array('id' => 'features', 'title' => 'Company & Accounting', 'items' => array(
                array('key' => 'maintain_accounts', 'label' => 'Maintain Accounts', 'locked' => 1),
                array('key' => 'bill_wise', 'label' => 'Enable Bill-wise Entry'),
                array('key' => 'cost_centres', 'label' => 'Enable Cost Centres'),
                array('key' => 'interest', 'label' => 'Enable Interest Calculation'),
                array('key' => 'multi_currency', 'label' => 'Enable Multi-currency'),
            )),
            array('id' => 'inventory', 'title' => 'Inventory', 'items' => array(
                array('key' => 'inventory', 'label' => 'Maintain Inventory'),
                array('key' => 'integrate_inventory', 'label' => 'Integrate Accounts with Inventory'),
                array('key' => 'multiple_godowns', 'label' => 'Enable Multiple Godowns'),
                array('key' => 'batch', 'label' => 'Enable Batch Tracking'),
                array('key' => 'alternate_units', 'label' => 'Enable Alternate Units'),
                array('key' => 'stock_references', 'label' => 'Enable Stock Tracking References'),
            )),
            array('id' => 'taxation', 'title' => 'Taxation', 'items' => array(
                array('key' => 'gst', 'label' => 'Enable GST'),
                array('key' => 'multiple_gst', 'label' => 'Enable Multiple GST Registrations'),
                array('key' => 'tds', 'label' => 'Enable TDS'),
                array('key' => 'tcs', 'label' => 'Enable TCS'),
                array('key' => 'einvoice', 'label' => 'Enable E-Invoicing — integration required', 'operational' => 0),
                array('key' => 'eway', 'label' => 'Enable E-Way Bill — integration required', 'operational' => 0),
            )),
            array('id' => 'vouchers', 'title' => 'Voucher Configuration', 'items' => array(
                array('key' => 'single_entry', 'label' => 'Enable Single Entry Mode'),
                array('key' => 'double_entry', 'label' => 'Enable Debit/Credit Entry Mode'),
                array('key' => 'item_invoice', 'label' => 'Enable Item Invoice Mode'),
                array('key' => 'accounting_invoice', 'label' => 'Enable Accounting Invoice Mode'),
                array('key' => 'bill_allocation', 'label' => 'Enable Bill Allocations'),
                array('key' => 'require_narration', 'label' => 'Require Narration'),
            )),
            array('id' => 'posting', 'title' => 'Posting Controls', 'items' => array(
                array('key' => 'require_approval', 'label' => 'Require Posting Approval'),
                array('key' => 'auto_post', 'label' => 'Auto-post Approved Requests'),
                array('key' => 'prevent_negative', 'label' => 'Prevent Negative Stock'),
                array('key' => 'prevent_duplicate', 'label' => 'Prevent Duplicate Source Transactions'),
            )),
        );
    }

    public function read(array $context)
    {
        $companyId = (int) $context['company_id'];
        $saved = $this->settings->read($companyId, 'accounting', 'features');
        $features = $this->defaults();
        foreach ($features as $key => $value) {
            if (array_key_exists($key, $saved)) {
                $features[$key] = is_numeric($saved[$key]) && $key !== 'books_beginning' && $key !== 'gstin' && $key !== 'gst_state' && $key !== 'report_view'
                    ? (int) $saved[$key]
                    : $saved[$key];
            }
        }
        $features['maintain_accounts'] = 1;
        $features['einvoice'] = 0;
        $features['eway'] = 0;
        $companies = new CompanyModel();
        $company = $companies->find($companyId);
        $year = $companies->currentYear($companyId);
        $types = $this->store->all(
            'SELECT id, name, base_type, prefix, suffix, numbering, next_number, is_system FROM fin_voucher_types WHERE company_id = ? AND status = ? ORDER BY is_system DESC, name ASC',
            'is',
            array($companyId, 'active')
        );
        return array(
            'features' => $features,
            'sections' => $this->sections(),
            'currency' => $company ? (string) $company['currency_code'] : 'INR',
            'financial_year_start' => $year ? (string) $year['start_date'] : '',
            'books_begin' => $company && !empty($company['books_begin']) ? (string) $company['books_begin'] : '',
            'company_gstin' => $company ? (string) $company['gstin'] : '',
            'company_state' => $company ? (string) $company['state_code'] : '',
            'company_name' => $company ? (string) ($company['display_name'] !== '' ? $company['display_name'] : $company['legal_name']) : '',
            'voucher_types' => $types,
        );
    }

    public function save(array $context, array $input)
    {
        $current = $this->read($context);
        $features = $current['features'];
        $incoming = isset($input['features']) && is_array($input['features']) ? $input['features'] : array();
        foreach ($this->defaults() as $key => $default) {
            if (!array_key_exists($key, $incoming)) {
                continue;
            }
            if (in_array($key, array('books_beginning', 'gstin', 'gst_state', 'report_view'), true)) {
                $features[$key] = substr(trim((string) $incoming[$key]), 0, 40);
                continue;
            }
            $features[$key] = !empty($incoming[$key]) ? 1 : 0;
        }
        $features['maintain_accounts'] = 1;
        $features['einvoice'] = 0;
        $features['eway'] = 0;
        $this->settings->write((int) $context['company_id'], (int) ($context['user_id'] ?? 0), 'accounting', 'features', $features);
        return $this->read($context);
    }

    public function enabled(array $context, $key)
    {
        $data = $this->read($context);
        return !empty($data['features'][$key]);
    }

    public function saveNumbering(array $context, array $input)
    {
        $companyId = (int) $context['company_id'];
        $typeId = (int) ($input['voucher_type_id'] ?? 0);
        $type = $this->store->one(
            'SELECT * FROM fin_voucher_types WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array($companyId, $typeId)
        );
        if (!$type) {
            throw new FinanceException('Select a voucher type before changing its numbering.');
        }
        $prefix = substr(trim((string) ($input['prefix'] ?? '')), 0, 20);
        $suffix = substr(trim((string) ($input['suffix'] ?? '')), 0, 20);
        $numbering = (string) ($input['numbering'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
        $next = max(1, (int) ($input['next_number'] ?? 1));
        $now = $this->store->now();
        $this->store->exec(
            'UPDATE fin_voucher_types SET prefix = ?, suffix = ?, numbering = ?, next_number = ?, start_number = ?, updated_at = ? WHERE company_id = ? AND id = ?',
            'sssiissi',
            array($prefix, $suffix, $numbering, $next, $next, $now, $companyId, $typeId)
        );
        $year = (new CompanyModel())->yearContaining($companyId, date('Y-m-d'));
        if ($year) {
            $yearId = (int) $type['fy_reset'] === 1 ? (int) $year['id'] : (int) $year['id'];
            $counter = $this->store->one(
                'SELECT id FROM fin_voucher_counters WHERE voucher_type_id = ? AND financial_year_id = ? AND branch_key = ? LIMIT 1',
                'iis',
                array($typeId, $yearId, '')
            );
            if ($counter) {
                $this->store->exec(
                    'UPDATE fin_voucher_counters SET next_number = ? WHERE id = ?',
                    'ii',
                    array($next, (int) $counter['id'])
                );
            }
        }
        return $this->read($context);
    }
}
