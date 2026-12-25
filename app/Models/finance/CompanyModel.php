<?php

namespace App\Models\Finance;

class CompanyModel
{
    /** @var FinanceStore */
    protected $store;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
    }

    public function store()
    {
        return $this->store;
    }

    public function findByBrand($brandId)
    {
        return $this->store->one(
            'SELECT * FROM fin_companies WHERE brand_id = ? LIMIT 1',
            's',
            array(strtoupper(trim((string) $brandId)))
        );
    }

    public function find($id)
    {
        return $this->store->one('SELECT * FROM fin_companies WHERE id = ? LIMIT 1', 'i', array((int) $id));
    }

    public function insert(array $row)
    {
        $now = $this->store->now();
        $result = $this->store->exec(
            'INSERT INTO fin_companies (
                brand_id, legal_name, display_name, gstin, pan, state_code, email, phone, address,
                currency_code, books_begin, valuation_method, inventory_source, books_status, status, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'sssssssssssssssss',
            array(
                strtoupper(trim((string) $row['brand_id'])),
                (string) ($row['legal_name'] ?? ''),
                (string) ($row['display_name'] ?? ''),
                (string) ($row['gstin'] ?? ''),
                (string) ($row['pan'] ?? ''),
                (string) ($row['state_code'] ?? ''),
                (string) ($row['email'] ?? ''),
                (string) ($row['phone'] ?? ''),
                (string) ($row['address'] ?? ''),
                (string) ($row['currency_code'] ?? 'INR'),
                $row['books_begin'],
                'weighted_average',
                (string) ($row['inventory_source'] ?? 'standalone'),
                'open',
                'active',
                $now,
                $now,
            )
        );
        return (int) $result['id'];
    }

    public function updateProfile($id, array $row)
    {
        $now = $this->store->now();
        $this->store->exec(
            'UPDATE fin_companies SET legal_name = ?, display_name = ?, gstin = ?, pan = ?, state_code = ?, email = ?, phone = ?, address = ?, currency_code = ?, inventory_source = ?, updated_at = ? WHERE id = ?',
            'sssssssssssi',
            array(
                (string) $row['legal_name'],
                (string) $row['display_name'],
                (string) $row['gstin'],
                (string) $row['pan'],
                (string) $row['state_code'],
                (string) $row['email'],
                (string) $row['phone'],
                (string) $row['address'],
                (string) $row['currency_code'],
                (string) $row['inventory_source'],
                $now,
                (int) $id,
            )
        );
    }

    public function years($companyId)
    {
        return $this->store->all(
            'SELECT * FROM fin_financial_years WHERE company_id = ? ORDER BY start_date DESC',
            'i',
            array((int) $companyId)
        );
    }

    public function currentYear($companyId)
    {
        return $this->store->one(
            'SELECT * FROM fin_financial_years WHERE company_id = ? AND is_current = 1 LIMIT 1',
            'i',
            array((int) $companyId)
        );
    }

    public function yearContaining($companyId, $date)
    {
        return $this->store->one(
            'SELECT * FROM fin_financial_years WHERE company_id = ? AND start_date <= ? AND end_date >= ? LIMIT 1',
            'iss',
            array((int) $companyId, (string) $date, (string) $date)
        );
    }

    public function insertYear(array $row)
    {
        $now = $this->store->now();
        $result = $this->store->exec(
            'INSERT INTO fin_financial_years (company_id, label, start_date, end_date, status, is_current, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'issssiss',
            array(
                (int) $row['company_id'],
                (string) $row['label'],
                (string) $row['start_date'],
                (string) $row['end_date'],
                (string) ($row['status'] ?? 'open'),
                (int) ($row['is_current'] ?? 0),
                $now,
                $now,
            )
        );
        return (int) $result['id'];
    }

    public function insertPeriod(array $row)
    {
        $now = $this->store->now();
        $result = $this->store->exec(
            'INSERT INTO fin_periods (company_id, financial_year_id, name, start_date, end_date, lock_status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'iissssss',
            array(
                (int) $row['company_id'],
                (int) $row['financial_year_id'],
                (string) $row['name'],
                (string) $row['start_date'],
                (string) $row['end_date'],
                'open',
                $now,
                $now,
            )
        );
        return (int) $result['id'];
    }

    public function openPeriod($companyId, $date)
    {
        return $this->store->one(
            'SELECT p.*, y.status AS year_status FROM fin_periods p
             INNER JOIN fin_financial_years y ON y.id = p.financial_year_id
             WHERE p.company_id = ? AND p.start_date <= ? AND p.end_date >= ? LIMIT 1',
            'iss',
            array((int) $companyId, (string) $date, (string) $date)
        );
    }

    public function periods($companyId, $yearId)
    {
        return $this->store->all(
            'SELECT * FROM fin_periods WHERE company_id = ? AND financial_year_id = ? ORDER BY start_date ASC',
            'ii',
            array((int) $companyId, (int) $yearId)
        );
    }

    public function lockPeriod($companyId, $periodId, $status)
    {
        $this->store->exec(
            'UPDATE fin_periods SET lock_status = ?, updated_at = ? WHERE company_id = ? AND id = ?',
            'ssii',
            array((string) $status, $this->store->now(), (int) $companyId, (int) $periodId)
        );
    }

    public function setYearStatus($companyId, $yearId, $status, $current)
    {
        if ($current) {
            $this->store->exec(
                'UPDATE fin_financial_years SET is_current = 0, updated_at = ? WHERE company_id = ?',
                'si',
                array($this->store->now(), (int) $companyId)
            );
        }
        $this->store->exec(
            'UPDATE fin_financial_years SET status = ?, is_current = ?, updated_at = ? WHERE company_id = ? AND id = ?',
            'sisii',
            array((string) $status, (int) $current, $this->store->now(), (int) $companyId, (int) $yearId)
        );
    }

    public function rememberBranch($companyId, $branchId, $name, $stateCode)
    {
        $branchId = trim((string) $branchId);
        if ($branchId === '') {
            return 0;
        }
        $existing = $this->store->one(
            'SELECT id FROM fin_branches WHERE company_id = ? AND branch_id = ? LIMIT 1',
            'is',
            array((int) $companyId, $branchId)
        );
        if ($existing) {
            return (int) $existing['id'];
        }
        $now = $this->store->now();
        $result = $this->store->exec(
            'INSERT INTO fin_branches (company_id, branch_id, name, state_code, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            'issssss',
            array((int) $companyId, $branchId, (string) $name, (string) $stateCode, 'active', $now, $now)
        );
        return (int) $result['id'];
    }

    public function branches($companyId)
    {
        return $this->store->all(
            'SELECT * FROM fin_branches WHERE company_id = ? AND status = ? ORDER BY name ASC',
            'is',
            array((int) $companyId, 'active')
        );
    }

    public function audit($companyId, $branchId, $actor, $action, $entityType, $entityId, $message)
    {
        $this->store->exec(
            'INSERT INTO fin_audit_logs (company_id, branch_id, actor_user_id, action, entity_type, entity_id, message, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'isississ',
            array(
                (int) $companyId,
                (string) $branchId,
                (int) $actor,
                (string) $action,
                (string) $entityType,
                (int) $entityId,
                substr((string) $message, 0, 500),
                $this->store->now(),
            )
        );
    }
}
