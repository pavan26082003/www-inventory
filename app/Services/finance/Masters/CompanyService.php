<?php

namespace App\Services\Finance\Masters;

use App\Models\Finance\CompanyModel;
use App\Models\Finance\FinanceStore;
use App\Models\Finance\Masters\GroupModel;
use App\Models\Finance\Masters\LedgerModel;
use App\Services\Finance\FinanceException;

/**
 * Creates one company books set: year, 28 groups, control ledgers, voucher types, tax rates.
 * Safe to call more than once.
 */
class CompanyService
{
    /** @var FinanceStore */
    protected $store;
    /** @var CompanyModel */
    protected $companies;
    /** @var GroupModel */
    protected $groups;
    /** @var LedgerModel */
    protected $ledgers;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
        $this->companies = new CompanyModel($this->store);
        $this->groups = new GroupModel($this->store);
        $this->ledgers = new LedgerModel($this->store);
    }

    public function ensure($brandId, array $profile = array())
    {
        $brandId = strtoupper(trim((string) $brandId));
        if ($brandId === '') {
            throw new FinanceException('A Factor brand is required before Finance can open.', 403);
        }
        $existing = $this->companies->findByBrand($brandId);
        if ($existing) {
            $companyId = (int) $existing['id'];
        } else {
            $companyId = $this->companies->insert(array(
                'brand_id' => $brandId,
                'legal_name' => (string) ($profile['legal_name'] ?? ($profile['brand_name'] ?? $brandId)),
                'display_name' => (string) ($profile['display_name'] ?? ($profile['brand_name'] ?? $brandId)),
                'gstin' => (string) ($profile['gstin'] ?? ''),
                'state_code' => (string) ($profile['state_code'] ?? ''),
                'books_begin' => $this->financialYearStart(date('Y-m-d')),
            ));
        }
        $this->seedGroups($companyId);
        $this->seedLedgers($companyId);
        $this->seedYear($companyId, (string) ($profile['books_begin'] ?? ''));
        $this->seedVoucherTypes($companyId);
        $this->seedTax($companyId, $profile);
        $this->seedUnits($companyId);
        return $this->companies->find($companyId);
    }

    public function seedGroups($companyId)
    {
        $companyId = (int) $companyId;
        $ids = array();
        foreach (PredefinedGroups::all() as $row) {
            $found = $this->groups->findByCode($companyId, $row['system_code']);
            if ($found) {
                $ids[$row['system_code']] = (int) $found['id'];
                continue;
            }
            $parentId = null;
            if (!empty($row['parent_code'])) {
                if (empty($ids[$row['parent_code']])) {
                    $parent = $this->groups->findByCode($companyId, $row['parent_code']);
                    if (!$parent) {
                        throw new FinanceException('Predefined parent group ' . $row['parent_code'] . ' is missing.');
                    }
                    $ids[$row['parent_code']] = (int) $parent['id'];
                }
                $parentId = $ids[$row['parent_code']];
            }
            $ids[$row['system_code']] = $this->groups->insert(array(
                'company_id' => $companyId,
                'system_code' => $row['system_code'],
                'name' => $row['name'],
                'parent_id' => $parentId,
                'nature' => $row['nature'],
                'statement' => $row['statement'],
                'affects_gross' => $row['affects_gross'],
                'is_system' => 1,
                'is_primary' => $row['is_primary'],
                'sort_order' => $row['sort_order'],
                'description' => '',
                'status' => 'active',
            ));
        }
        return $this->groups->countSystem($companyId);
    }

    public function seedLedgers($companyId)
    {
        $companyId = (int) $companyId;
        $map = array(
            array('CASH', 'Cash', 'CASH_IN_HAND', 'debit', 'cash', 0),
            array('SALES', 'Sales', 'SALES_ACCOUNTS', 'credit', 'income', 0),
            array('PURCHASES', 'Purchases', 'PURCHASE_ACCOUNTS', 'debit', 'expense', 0),
            array('PROFIT_LOSS', 'Profit & Loss A/c', 'CAPITAL_ACCOUNT', 'credit', 'pl', 0),
            array('INPUT_CGST', 'Input CGST', 'DUTIES_TAXES', 'debit', 'tax', 0),
            array('INPUT_SGST', 'Input SGST', 'DUTIES_TAXES', 'debit', 'tax', 0),
            array('INPUT_IGST', 'Input IGST', 'DUTIES_TAXES', 'debit', 'tax', 0),
            array('OUTPUT_CGST', 'Output CGST', 'DUTIES_TAXES', 'credit', 'tax', 0),
            array('OUTPUT_SGST', 'Output SGST', 'DUTIES_TAXES', 'credit', 'tax', 0),
            array('OUTPUT_IGST', 'Output IGST', 'DUTIES_TAXES', 'credit', 'tax', 0),
            array('ROUNDOFF', 'Round Off', 'INDIRECT_EXPENSES', 'debit', 'expense', 0),
        );
        foreach ($map as $row) {
            if ($this->ledgers->findByCode($companyId, $row[0])) {
                continue;
            }
            if ($this->ledgers->findByName($companyId, $row[1])) {
                continue;
            }
            $group = $this->groups->findByCode($companyId, $row[2]);
            if (!$group) {
                throw new FinanceException('Control ledger group ' . $row[2] . ' is missing.');
            }
            $this->ledgers->insert(array(
                'company_id' => $companyId,
                'group_id' => (int) $group['id'],
                'system_code' => $row[0],
                'name' => $row[1],
                'nature' => $row[3],
                'opening_balance' => '0.00',
                'opening_side' => $row[3] === 'credit' ? 'credit' : 'debit',
                'ledger_kind' => $row[4],
                'is_system' => 1,
                'currency_code' => 'INR',
            ));
        }
    }

    public function applyTemplate($companyId)
    {
        $companyId = (int) $companyId;
        $created = 0;
        foreach (LedgerTemplate::factorEnovations() as $row) {
            if ($this->ledgers->findByName($companyId, $row[0])) {
                continue;
            }
            $group = $this->groups->findByCode($companyId, $row[1]);
            if (!$group) {
                continue;
            }
            $nature = (string) $group['nature'];
            $this->ledgers->insert(array(
                'company_id' => $companyId,
                'group_id' => (int) $group['id'],
                'system_code' => null,
                'name' => $row[0],
                'nature' => $nature,
                'opening_balance' => '0.00',
                'opening_side' => $nature === 'credit' ? 'credit' : 'debit',
                'ledger_kind' => $row[2],
                'is_system' => 0,
            ));
            $created++;
        }
        return $created;
    }

    public function seedYear($companyId, $booksBegin = '')
    {
        $companyId = (int) $companyId;
        if ($this->companies->currentYear($companyId)) {
            return (int) $this->companies->currentYear($companyId)['id'];
        }
        $start = $booksBegin !== '' ? $this->financialYearStart($booksBegin) : $this->financialYearStart(date('Y-m-d'));
        $end = date('Y-m-d', strtotime($start . ' +1 year -1 day'));
        $label = 'FY ' . date('Y', strtotime($start)) . '-' . date('y', strtotime($end));
        $yearId = $this->companies->insertYear(array(
            'company_id' => $companyId,
            'label' => $label,
            'start_date' => $start,
            'end_date' => $end,
            'status' => 'open',
            'is_current' => 1,
        ));
        $cursor = $start;
        for ($i = 0; $i < 12; $i++) {
            $monthEnd = date('Y-m-t', strtotime($cursor));
            if ($monthEnd > $end) {
                $monthEnd = $end;
            }
            $this->companies->insertPeriod(array(
                'company_id' => $companyId,
                'financial_year_id' => $yearId,
                'name' => date('M Y', strtotime($cursor)),
                'start_date' => $cursor,
                'end_date' => $monthEnd,
            ));
            $cursor = date('Y-m-d', strtotime($monthEnd . ' +1 day'));
        }
        return $yearId;
    }

    public function seedVoucherTypes($companyId)
    {
        $companyId = (int) $companyId;
        $rows = array(
            array('PAYMENT', 'Payment', 'PMT', 'payment', 'accounting'),
            array('RECEIPT', 'Receipt', 'RCT', 'receipt', 'accounting'),
            array('CONTRA', 'Contra', 'CTR', 'contra', 'accounting'),
            array('JOURNAL', 'Journal', 'JRN', 'journal', 'accounting'),
            array('SALES', 'Sales', 'SAL', 'sales', 'item,accounting'),
            array('PURCHASE', 'Purchase', 'PUR', 'purchase', 'item,accounting'),
            array('CREDIT_NOTE', 'Credit Note', 'CN', 'credit_note', 'item,accounting'),
            array('DEBIT_NOTE', 'Debit Note', 'DN', 'debit_note', 'item,accounting'),
        );
        foreach ($rows as $row) {
            $found = $this->store->one(
                'SELECT id FROM fin_voucher_types WHERE company_id = ? AND system_code = ? LIMIT 1',
                'is',
                array($companyId, $row[0])
            );
            if ($found) {
                continue;
            }
            $now = $this->store->now();
            $this->store->exec(
                'INSERT INTO fin_voucher_types (
                    company_id, system_code, name, abbreviation, base_type, numbering, prefix, suffix,
                    start_number, next_number, fy_reset, branch_specific, requires_approval, entry_modes, is_system, status, created_at, updated_at
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, 1, 1, 0, 0, ?, 1, ?, ?, ?)',
                'isssssssssss',
                array($companyId, $row[0], $row[1], $row[2], $row[3], 'auto', $row[2] . '-', '', $row[4], 'active', $now, $now)
            );
        }
    }

    public function seedTax($companyId, array $profile)
    {
        $companyId = (int) $companyId;
        $gstin = trim((string) ($profile['gstin'] ?? ''));
        if ($gstin !== '') {
            $exists = $this->store->one(
                'SELECT id FROM fin_tax_registrations WHERE company_id = ? AND gstin = ? LIMIT 1',
                'is',
                array($companyId, $gstin)
            );
            if (!$exists) {
                $now = $this->store->now();
                $this->store->exec(
                    'INSERT INTO fin_tax_registrations (company_id, gstin, state_code, legal_name, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    'issssss',
                    array($companyId, $gstin, (string) ($profile['state_code'] ?? ''), (string) ($profile['legal_name'] ?? ''), 'active', $now, $now)
                );
            }
        }
        $slabs = array(
            array('GST 0%', '0', '0', '0'),
            array('GST 5%', '2.5', '2.5', '5'),
            array('GST 12%', '6', '6', '12'),
            array('GST 18%', '9', '9', '18'),
            array('GST 28%', '14', '14', '28'),
        );
        foreach ($slabs as $slab) {
            $found = $this->store->one(
                'SELECT id FROM fin_tax_rates WHERE company_id = ? AND name = ? LIMIT 1',
                'is',
                array($companyId, $slab[0])
            );
            if ($found) {
                continue;
            }
            $now = $this->store->now();
            $this->store->exec(
                'INSERT INTO fin_tax_rates (company_id, name, hsn, cgst_percent, sgst_percent, igst_percent, cess_percent, effective_from, effective_to, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?)',
                'issssssssss',
                array($companyId, $slab[0], '', $slab[1], $slab[2], $slab[3], '0', '2017-07-01', 'active', $now, $now)
            );
        }
    }

    public function seedUnits($companyId)
    {
        $found = $this->store->one('SELECT id FROM fin_units WHERE company_id = ? AND name = ? LIMIT 1', 'is', array((int) $companyId, 'Nos'));
        if ($found) {
            return;
        }
        $now = $this->store->now();
        $this->store->exec(
            'INSERT INTO fin_units (company_id, name, symbol, decimal_places, status, created_at, updated_at) VALUES (?, ?, ?, 0, ?, ?, ?)',
            'isssss',
            array((int) $companyId, 'Nos', 'Nos', 'active', $now, $now)
        );
    }

    public function financialYearStart($date)
    {
        $ts = strtotime((string) $date);
        if ($ts === false) {
            $ts = time();
        }
        $year = (int) date('Y', $ts);
        $month = (int) date('n', $ts);
        if ($month < 4) {
            $year--;
        }
        return sprintf('%04d-04-01', $year);
    }
}
