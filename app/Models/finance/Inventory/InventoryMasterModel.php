<?php

namespace App\Models\Finance\Inventory;

use App\Models\Finance\FinanceStore;

/**
 * Stock groups, categories, units and godowns. No stock movements or ledger writes.
 */
class InventoryMasterModel
{
    /** @var FinanceStore */
    protected $store;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
    }

    public function groups($companyId)
    {
        return $this->store->all(
            'SELECT id, name, parent_id, status FROM fin_stock_groups WHERE company_id = ? ORDER BY name ASC',
            'i',
            array((int) $companyId)
        );
    }

    public function findGroup($companyId, $id)
    {
        return $this->store->one(
            'SELECT id, name, parent_id, status FROM fin_stock_groups WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $companyId, (int) $id)
        );
    }

    public function insertGroup($companyId, $name, $parentId, $status, $now)
    {
        return $this->insert(
            'INSERT INTO fin_stock_groups (company_id, name, parent_id, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            'isssss',
            array((int) $companyId, $name, $parentId > 0 ? (string) $parentId : null, $status, $now, $now)
        );
    }

    public function updateGroup($companyId, $id, $name, $parentId, $status, $now)
    {
        return $this->write(
            'UPDATE fin_stock_groups SET name = ?, parent_id = ?, status = ?, updated_at = ? WHERE company_id = ? AND id = ?',
            'ssssii',
            array($name, $parentId > 0 ? (string) $parentId : null, $status, $now, (int) $companyId, (int) $id)
        );
    }

    public function categories($companyId)
    {
        return $this->store->all(
            'SELECT id, name, status FROM fin_stock_categories WHERE company_id = ? ORDER BY name ASC',
            'i',
            array((int) $companyId)
        );
    }

    public function findCategory($companyId, $id)
    {
        return $this->store->one(
            'SELECT id, name, status FROM fin_stock_categories WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $companyId, (int) $id)
        );
    }

    public function insertCategory($companyId, $name, $status, $now)
    {
        return $this->insert(
            'INSERT INTO fin_stock_categories (company_id, name, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
            'issss',
            array((int) $companyId, $name, $status, $now, $now)
        );
    }

    public function updateCategory($companyId, $id, $name, $status, $now)
    {
        return $this->write(
            'UPDATE fin_stock_categories SET name = ?, status = ?, updated_at = ? WHERE company_id = ? AND id = ?',
            'sssii',
            array($name, $status, $now, (int) $companyId, (int) $id)
        );
    }

    public function units($companyId)
    {
        return $this->store->all(
            'SELECT id, name, symbol, decimal_places, status FROM fin_units WHERE company_id = ? ORDER BY name ASC',
            'i',
            array((int) $companyId)
        );
    }

    public function findUnit($companyId, $id)
    {
        return $this->store->one(
            'SELECT id, name, symbol, decimal_places, status FROM fin_units WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $companyId, (int) $id)
        );
    }

    public function insertUnit($companyId, $name, $symbol, $decimals, $status, $now)
    {
        return $this->insert(
            'INSERT INTO fin_units (company_id, name, symbol, decimal_places, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            'ississs',
            array((int) $companyId, $name, $symbol, (int) $decimals, $status, $now, $now)
        );
    }

    public function updateUnit($companyId, $id, $name, $symbol, $decimals, $status, $now)
    {
        return $this->write(
            'UPDATE fin_units SET name = ?, symbol = ?, decimal_places = ?, status = ?, updated_at = ? WHERE company_id = ? AND id = ?',
            'ssissii',
            array($name, $symbol, (int) $decimals, $status, $now, (int) $companyId, (int) $id)
        );
    }

    public function godowns($companyId)
    {
        return $this->store->all(
            'SELECT id, branch_id, name, status FROM fin_godowns WHERE company_id = ? ORDER BY name ASC',
            'i',
            array((int) $companyId)
        );
    }

    public function findGodown($companyId, $id)
    {
        return $this->store->one(
            'SELECT id, branch_id, name, status FROM fin_godowns WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $companyId, (int) $id)
        );
    }

    public function insertGodown($companyId, $branchId, $name, $status, $now)
    {
        return $this->insert(
            'INSERT INTO fin_godowns (company_id, branch_id, name, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
            'isssss',
            array((int) $companyId, $branchId, $name, $status, $now, $now)
        );
    }

    public function updateGodown($companyId, $id, $name, $status, $now)
    {
        return $this->write(
            'UPDATE fin_godowns SET name = ?, status = ?, updated_at = ? WHERE company_id = ? AND id = ?',
            'sssii',
            array($name, $status, $now, (int) $companyId, (int) $id)
        );
    }

    protected function insert($sql, $types, array $params)
    {
        try {
            $result = $this->store->exec($sql, $types, $params);
        } catch (\RuntimeException $e) {
            if (stripos($e->getMessage(), 'Duplicate') !== false) {
                return 0;
            }
            throw $e;
        }
        return (int) $result['id'];
    }

    protected function write($sql, $types, array $params)
    {
        try {
            $this->store->exec($sql, $types, $params);
        } catch (\RuntimeException $e) {
            if (stripos($e->getMessage(), 'Duplicate') !== false) {
                return false;
            }
            throw $e;
        }
        return true;
    }
}
