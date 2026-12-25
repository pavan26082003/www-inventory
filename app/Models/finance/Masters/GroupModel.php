<?php

namespace App\Models\Finance\Masters;

use App\Models\Finance\FinanceStore;

class GroupModel
{
    /** @var FinanceStore */
    protected $store;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
    }

    public function listAll($companyId)
    {
        return $this->store->all(
            'SELECT g.*, p.name AS parent_name, p.system_code AS parent_code
             FROM fin_groups g
             LEFT JOIN fin_groups p ON p.id = g.parent_id
             WHERE g.company_id = ?
             ORDER BY g.sort_order ASC, g.name ASC',
            'i',
            array((int) $companyId)
        );
    }

    public function find($companyId, $id)
    {
        return $this->store->one(
            'SELECT * FROM fin_groups WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $companyId, (int) $id)
        );
    }

    public function findByCode($companyId, $code)
    {
        return $this->store->one(
            'SELECT * FROM fin_groups WHERE company_id = ? AND system_code = ? LIMIT 1',
            'is',
            array((int) $companyId, (string) $code)
        );
    }

    public function countSystem($companyId)
    {
        $row = $this->store->one(
            'SELECT COUNT(*) AS c FROM fin_groups WHERE company_id = ? AND is_system = 1',
            'i',
            array((int) $companyId)
        );
        return (int) ($row['c'] ?? 0);
    }

    public function insert(array $row)
    {
        $now = $this->store->now();
        $result = $this->store->exec(
            'INSERT INTO fin_groups (company_id, system_code, name, parent_id, nature, statement, affects_gross, is_system, is_primary, sort_order, description, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'isssssiiiissss',
            array(
                (int) $row['company_id'],
                $row['system_code'],
                (string) $row['name'],
                $row['parent_id'] === null ? null : (string) (int) $row['parent_id'],
                (string) $row['nature'],
                (string) $row['statement'],
                (int) $row['affects_gross'],
                (int) $row['is_system'],
                (int) $row['is_primary'],
                (int) $row['sort_order'],
                (string) ($row['description'] ?? ''),
                (string) ($row['status'] ?? 'active'),
                $now,
                $now,
            )
        );
        return (int) $result['id'];
    }

    public function updateCustom($companyId, $id, array $row)
    {
        $now = $this->store->now();
        $this->store->exec(
            'UPDATE fin_groups
             SET name = ?, parent_id = ?, nature = ?, statement = ?, affects_gross = ?, description = ?, status = ?, updated_at = ?
             WHERE company_id = ? AND id = ? AND is_system = 0',
            'ssssisssii',
            array(
                (string) $row['name'],
                $row['parent_id'] === null ? null : (string) (int) $row['parent_id'],
                (string) $row['nature'],
                (string) $row['statement'],
                (int) $row['affects_gross'],
                (string) ($row['description'] ?? ''),
                (string) $row['status'],
                $now,
                (int) $companyId,
                (int) $id,
            )
        );
    }

    public function childCount($companyId, $id)
    {
        $row = $this->store->one(
            'SELECT COUNT(*) AS c FROM fin_groups WHERE company_id = ? AND parent_id = ?',
            'ii',
            array((int) $companyId, (int) $id)
        );
        return (int) ($row['c'] ?? 0);
    }
}
