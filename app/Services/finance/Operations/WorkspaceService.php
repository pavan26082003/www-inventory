<?php

namespace App\Services\Finance\Operations;

use App\Models\Finance\CompanyModel;
use App\Models\Finance\FinanceStore;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Money;

/**
 * Budgets, approvals, timesheets, cost centres, and notifications.
 */
class WorkspaceService
{
    /** @var FinanceStore */
    protected $store;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
    }

    public function budgets(array $context)
    {
        return $this->store->all(
            'SELECT b.*, l.name AS ledger_name FROM fin_budgets b
             LEFT JOIN fin_ledgers l ON l.id = b.ledger_id
             WHERE b.company_id = ? ORDER BY b.name ASC',
            'i',
            array((int) $context['company_id'])
        );
    }

    public function saveBudget(array $context, array $input)
    {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new FinanceException('Budget name is required.');
        }
        $amount = Money::norm($input['amount'] ?? '0');
        if (!Money::isPositive($amount) && Money::cmp($amount, '0') !== 0) {
            throw new FinanceException('Budget amount is not valid.');
        }
        $yearId = (int) ($context['financial_year_id'] ?? 0);
        if ($yearId <= 0) {
            $year = (new CompanyModel($this->store))->currentYear((int) $context['company_id']);
            $yearId = (int) ($year['id'] ?? 0);
        }
        if ($yearId <= 0) {
            throw new FinanceException('Open a financial year before creating a budget.');
        }
        $now = $this->store->now();
        $ledger = !empty($input['ledger_id']) ? (string) (int) $input['ledger_id'] : null;
        $created = $this->store->exec(
            'INSERT INTO fin_budgets (company_id, branch_id, financial_year_id, ledger_id, name, department_name, amount, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'isisssssss',
            array(
                (int) $context['company_id'],
                (string) ($context['active_branch_id'] ?? ''),
                $yearId,
                $ledger,
                substr($name, 0, 160),
                substr(trim((string) ($input['department_name'] ?? '')), 0, 160),
                $amount,
                'active',
                $now,
                $now,
            )
        );
        return $this->store->one('SELECT * FROM fin_budgets WHERE id = ?', 'i', array((int) $created['id']));
    }

    public function approvals(array $context)
    {
        return $this->store->all(
            'SELECT * FROM fin_approvals WHERE company_id = ? ORDER BY id DESC LIMIT 200',
            'i',
            array((int) $context['company_id'])
        );
    }

    public function decideApproval(array $context, $id, $status, $note)
    {
        if (!in_array($status, array('approved', 'rejected'), true)) {
            throw new FinanceException('Choose approved or rejected.');
        }
        $row = $this->store->one(
            'SELECT * FROM fin_approvals WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $context['company_id'], (int) $id)
        );
        if (!$row) {
            throw new FinanceException('Approval was not found.', 404);
        }
        $this->store->exec(
            'UPDATE fin_approvals SET status = ?, decided_by = ?, note = ?, updated_at = ? WHERE id = ? AND company_id = ?',
            'sissii',
            array($status, (int) ($context['user_id'] ?? 0), substr($note, 0, 255), $this->store->now(), (int) $id, (int) $context['company_id'])
        );
        return $this->store->one('SELECT * FROM fin_approvals WHERE id = ?', 'i', array((int) $id));
    }

    public function timesheets(array $context)
    {
        return $this->store->all(
            'SELECT * FROM fin_timesheets WHERE company_id = ? ORDER BY work_date DESC, id DESC LIMIT 200',
            'i',
            array((int) $context['company_id'])
        );
    }

    public function saveTimesheet(array $context, array $input)
    {
        $project = trim((string) ($input['project_name'] ?? ''));
        $date = trim((string) ($input['work_date'] ?? ''));
        if ($project === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new FinanceException('Project name and work date are required.');
        }
        $hours = Money::norm($input['hours'] ?? '0');
        $created = $this->store->exec(
            'INSERT INTO fin_timesheets (company_id, branch_id, project_name, work_date, hours, billable, notes, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            'issssisis',
            array(
                (int) $context['company_id'],
                (string) ($context['active_branch_id'] ?? ''),
                substr($project, 0, 160),
                $date,
                $hours,
                !empty($input['billable']) ? 1 : 0,
                substr(trim((string) ($input['notes'] ?? '')), 0, 255),
                (int) ($context['user_id'] ?? 0),
                $this->store->now(),
            )
        );
        return $this->store->one('SELECT * FROM fin_timesheets WHERE id = ?', 'i', array((int) $created['id']));
    }

    public function costCentres(array $context)
    {
        return $this->store->all(
            'SELECT * FROM fin_cost_centres WHERE company_id = ? ORDER BY name ASC',
            'i',
            array((int) $context['company_id'])
        );
    }

    public function saveCostCentre(array $context, array $input)
    {
        $name = trim((string) ($input['name'] ?? ''));
        if ($name === '') {
            throw new FinanceException('Cost centre name is required.');
        }
        $now = $this->store->now();
        $existing = $this->store->one(
            'SELECT id FROM fin_cost_centres WHERE company_id = ? AND name = ? LIMIT 1',
            'is',
            array((int) $context['company_id'], $name)
        );
        if ($existing) {
            return $this->store->one('SELECT * FROM fin_cost_centres WHERE id = ?', 'i', array((int) $existing['id']));
        }
        $created = $this->store->exec(
            'INSERT INTO fin_cost_centres (company_id, name, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?)',
            'issss',
            array((int) $context['company_id'], substr($name, 0, 160), 'active', $now, $now)
        );
        return $this->store->one('SELECT * FROM fin_cost_centres WHERE id = ?', 'i', array((int) $created['id']));
    }

    public function notifications(array $context)
    {
        return $this->store->all(
            'SELECT * FROM fin_notifications WHERE company_id = ? AND (user_id = 0 OR user_id = ?) ORDER BY id DESC LIMIT 100',
            'ii',
            array((int) $context['company_id'], (int) ($context['user_id'] ?? 0))
        );
    }
}
