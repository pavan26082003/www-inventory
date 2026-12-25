<?php

namespace App\Models\Finance\Masters;

use App\Models\Finance\FinanceStore;

class LedgerModel
{
    /** @var FinanceStore */
    protected $store;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
    }

    public function listAll($companyId, $query = '')
    {
        $sql = 'SELECT l.*, g.name AS group_name, g.system_code AS group_code, g.nature AS group_nature, g.statement AS group_statement
                FROM fin_ledgers l
                INNER JOIN fin_groups g ON g.id = l.group_id
                WHERE l.company_id = ?';
        $types = 'i';
        $params = array((int) $companyId);
        $query = trim((string) $query);
        if ($query !== '') {
            $sql .= ' AND (l.name LIKE ? OR l.code LIKE ? OR l.alias_name LIKE ?)';
            $types .= 'sss';
            $like = '%' . $query . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $sql .= ' ORDER BY l.name ASC';
        return $this->store->all($sql, $types, $params);
    }

    public function find($companyId, $id)
    {
        return $this->store->one(
            'SELECT l.*, g.name AS group_name, g.system_code AS group_code, g.statement AS group_statement
             FROM fin_ledgers l
             INNER JOIN fin_groups g ON g.id = l.group_id
             WHERE l.company_id = ? AND l.id = ? LIMIT 1',
            'ii',
            array((int) $companyId, (int) $id)
        );
    }

    public function findByCode($companyId, $code)
    {
        return $this->store->one(
            'SELECT * FROM fin_ledgers WHERE company_id = ? AND system_code = ? LIMIT 1',
            'is',
            array((int) $companyId, (string) $code)
        );
    }

    public function findByName($companyId, $name)
    {
        return $this->store->one(
            'SELECT * FROM fin_ledgers WHERE company_id = ? AND name = ? LIMIT 1',
            'is',
            array((int) $companyId, (string) $name)
        );
    }

    public function insert(array $row)
    {
        $now = $this->store->now();
        $result = $this->store->exec(
            'INSERT INTO fin_ledgers (
                company_id, group_id, system_code, name, code, alias_name, nature, opening_balance, opening_side,
                bill_wise, credit_period_days, credit_limit, gst_applicable, gstin, tds_applicable, currency_code,
                bank_name, bank_account_no, bank_ifsc, party_type, ledger_kind, cost_centre, is_system, description, status, created_at, updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'iisssssssiisisissssssiissss',
            array(
                (int) $row['company_id'],
                (int) $row['group_id'],
                $row['system_code'],
                (string) $row['name'],
                (string) ($row['code'] ?? ''),
                (string) ($row['alias_name'] ?? ''),
                (string) $row['nature'],
                (string) $row['opening_balance'],
                (string) $row['opening_side'],
                (int) ($row['bill_wise'] ?? 0),
                (int) ($row['credit_period_days'] ?? 0),
                (string) ($row['credit_limit'] ?? '0.00'),
                (int) ($row['gst_applicable'] ?? 0),
                (string) ($row['gstin'] ?? ''),
                (int) ($row['tds_applicable'] ?? 0),
                (string) ($row['currency_code'] ?? 'INR'),
                (string) ($row['bank_name'] ?? ''),
                (string) ($row['bank_account_no'] ?? ''),
                (string) ($row['bank_ifsc'] ?? ''),
                (string) ($row['party_type'] ?? 'none'),
                (string) ($row['ledger_kind'] ?? 'general'),
                (int) ($row['cost_centre'] ?? 0),
                (int) ($row['is_system'] ?? 0),
                (string) ($row['description'] ?? ''),
                (string) ($row['status'] ?? 'active'),
                $now,
                $now,
            )
        );
        return (int) $result['id'];
    }

    public function update($companyId, $id, array $row)
    {
        $now = $this->store->now();
        $this->store->exec(
            'UPDATE fin_ledgers SET
                group_id = ?, name = ?, code = ?, alias_name = ?, nature = ?, opening_balance = ?, opening_side = ?,
                bill_wise = ?, credit_period_days = ?, credit_limit = ?, gst_applicable = ?, gstin = ?, tds_applicable = ?,
                currency_code = ?, bank_name = ?, bank_account_no = ?, bank_ifsc = ?, party_type = ?, ledger_kind = ?,
                cost_centre = ?, description = ?, status = ?, updated_at = ?
             WHERE company_id = ? AND id = ?',
            'issssssiiisisiissssssiisssii',
            array(
                (int) $row['group_id'],
                (string) $row['name'],
                (string) ($row['code'] ?? ''),
                (string) ($row['alias_name'] ?? ''),
                (string) $row['nature'],
                (string) $row['opening_balance'],
                (string) $row['opening_side'],
                (int) ($row['bill_wise'] ?? 0),
                (int) ($row['credit_period_days'] ?? 0),
                (string) ($row['credit_limit'] ?? '0.00'),
                (int) ($row['gst_applicable'] ?? 0),
                (string) ($row['gstin'] ?? ''),
                (int) ($row['tds_applicable'] ?? 0),
                (string) ($row['currency_code'] ?? 'INR'),
                (string) ($row['bank_name'] ?? ''),
                (string) ($row['bank_account_no'] ?? ''),
                (string) ($row['bank_ifsc'] ?? ''),
                (string) ($row['party_type'] ?? 'none'),
                (string) ($row['ledger_kind'] ?? 'general'),
                (int) ($row['cost_centre'] ?? 0),
                (string) ($row['description'] ?? ''),
                (string) $row['status'],
                $now,
                (int) $companyId,
                (int) $id,
            )
        );
    }

    public function postedUsage($companyId, $ledgerId)
    {
        $row = $this->store->one(
            'SELECT COUNT(*) AS c FROM fin_gl_entries WHERE company_id = ? AND ledger_id = ?',
            'ii',
            array((int) $companyId, (int) $ledgerId)
        );
        return (int) ($row['c'] ?? 0);
    }
}
