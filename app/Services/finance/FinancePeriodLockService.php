<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;
use RuntimeException;

/**
 * Fiscal period master and posting-date lock enforcement.
 * PHP 7.4.33 compatible.
 */
class FinancePeriodLockService
{
    /** @var BaseConnection */
    protected $db;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->ensureTable();
    }

    public function assertDatePostable(int $companyId, string $date, string $action = 'post'): void
    {
        $date = substr(trim($date), 0, 10);
        if ($date === '' || strtotime($date) === false) {
            throw new RuntimeException('Invalid voucher date for period check.');
        }

        $period = $this->resolvePeriodForDate($companyId, $date);
        if ($period) {
            $status = strtolower((string) ($period['status'] ?? 'open'));
            if ($status === 'locked') {
                throw new RuntimeException('Financial period ' . ($period['period_key'] ?? $date) . ' is locked. ' . ucfirst($action) . ' is not allowed.');
            }
            if ($status === 'closed') {
                throw new RuntimeException('Financial period ' . ($period['period_key'] ?? $date) . ' is closed. Reopen the period or use an open period date.');
            }
            return;
        }

        // No period row for this date — still block dates that fall inside a fully closed/locked FY.
        $this->assertDateNotInClosedFiscalYear($companyId, $date, $action);
    }

    /**
     * Refuse postings when the date lies within a financial year's overall span and that
     * year has no open periods (all closed and/or locked), even if a monthly period row is missing.
     */
    public function assertDateNotInClosedFiscalYear(int $companyId, string $date, string $action = 'post'): void
    {
        $this->ensureTable();
        $date = substr(trim($date), 0, 10);
        if ($date === '' || !$this->db->tableExists('finance_fiscal_periods')) {
            return;
        }

        $rows = $this->db->table('finance_fiscal_periods')
            ->select('fiscal_year, period_start, period_end, status')
            ->where('company_id', $companyId)
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return;
        }

        $years = array();
        foreach ($rows as $row) {
            $fy = (string) ($row['fiscal_year'] ?? '');
            if ($fy === '') {
                continue;
            }
            if (!isset($years[$fy])) {
                $years[$fy] = array(
                    'start_date' => (string) ($row['period_start'] ?? ''),
                    'end_date' => (string) ($row['period_end'] ?? ''),
                    'open_count' => 0,
                    'closed_count' => 0,
                    'locked_count' => 0,
                );
            }
            $pStart = (string) ($row['period_start'] ?? '');
            $pEnd = (string) ($row['period_end'] ?? '');
            if ($pStart !== '' && ($years[$fy]['start_date'] === '' || $pStart < $years[$fy]['start_date'])) {
                $years[$fy]['start_date'] = $pStart;
            }
            if ($pEnd !== '' && ($years[$fy]['end_date'] === '' || $pEnd > $years[$fy]['end_date'])) {
                $years[$fy]['end_date'] = $pEnd;
            }
            $status = strtolower((string) ($row['status'] ?? 'open'));
            if ($status === 'closed') {
                $years[$fy]['closed_count']++;
            } elseif ($status === 'locked') {
                $years[$fy]['locked_count']++;
            } else {
                $years[$fy]['open_count']++;
            }
        }

        foreach ($years as $fy => $info) {
            if ($info['open_count'] > 0) {
                continue;
            }
            if ($info['closed_count'] <= 0 && $info['locked_count'] <= 0) {
                continue;
            }
            if ($info['start_date'] === '' || $info['end_date'] === '') {
                continue;
            }
            if ($date >= $info['start_date'] && $date <= $info['end_date']) {
                $yearStatus = $info['locked_count'] > 0 ? 'locked' : 'closed';
                throw new RuntimeException(
                    'Financial year ' . $fy . ' is ' . $yearStatus
                    . '. ' . ucfirst($action) . ' is not allowed for date ' . $date . '.'
                );
            }
        }
    }

    public function listPeriods(int $companyId, string $fiscalYear = ''): array
    {
        $this->ensureTable();
        $this->seedPeriodsIfEmpty($companyId);

        $builder = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->orderBy('period_start', 'ASC');

        if ($fiscalYear !== '') {
            $builder->where('fiscal_year', $fiscalYear);
        }

        return $builder->get()->getResultArray();
    }

    public function closePeriod(int $companyId, string $periodKey, int $userId): array
    {
        return $this->setPeriodStatus($companyId, $periodKey, 'closed', $userId);
    }

    public function lockPeriod(int $companyId, string $periodKey, int $userId): array
    {
        return $this->setPeriodStatus($companyId, $periodKey, 'locked', $userId);
    }

    public function reopenPeriod(int $companyId, string $periodKey, int $userId): array
    {
        return $this->setPeriodStatus($companyId, $periodKey, 'open', $userId);
    }

    public function resolvePeriodForDate(int $companyId, string $date): ?array
    {
        $this->ensureTable();
        $date = substr(trim($date), 0, 10);

        $row = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('period_start <=', $date)
            ->where('period_end >=', $date)
            ->get()
            ->getRowArray();

        return is_array($row) && !empty($row) ? $row : null;
    }

    public function fiscalYearForDate(string $date, int $fyStartMonth = 4): string
    {
        $ts = strtotime(substr($date, 0, 10));
        $year = (int) date('Y', $ts);
        $month = (int) date('m', $ts);

        if ($month >= $fyStartMonth) {
            return $year . '-' . ($year + 1);
        }

        return ($year - 1) . '-' . $year;
    }

    /**
     * Canonical FY key: 2026-2027 from "FY 2026-27", "2026-27", "2026-2027".
     */
    public static function canonicalFiscalYear(string $label): string
    {
        $label = strtoupper(trim(str_replace(array('–', '—'), '-', $label)));
        $label = preg_replace('/^FY\s*/', '', $label);
        $label = preg_replace('/\s+/', '', $label);
        if (preg_match('/^(\d{4})-(\d{2})$/', $label, $match)) {
            $start = (int) $match[1];
            return $start . '-' . ($start + 1);
        }
        if (preg_match('/^(\d{4})-(\d{4})$/', $label, $match)) {
            return $match[1] . '-' . $match[2];
        }
        return trim($label);
    }

    /**
     * @return string[]
     */
    public static function fiscalYearAliases(string $label): array
    {
        $raw = trim($label);
        $canonical = self::canonicalFiscalYear($raw);
        $aliases = array($raw, $canonical);
        if (preg_match('/^(\d{4})-(\d{4})$/', $canonical, $match)) {
            $short = $match[1] . '-' . substr($match[2], -2);
            $aliases[] = $short;
            $aliases[] = 'FY ' . $short;
            $aliases[] = 'FY ' . $canonical;
            $aliases[] = 'FY ' . $match[1] . '-' . $match[2];
        }
        $aliases = array_values(array_unique(array_filter(array_map('trim', $aliases))));
        return $aliases;
    }

    /**
     * @return array{from:string,to:string}
     */
    public function dateRangeForFiscalYear(int $companyId, string $label): array
    {
        $label = trim($label);
        if ($label === '' || strtolower($label) === 'all') {
            return array('from' => '', 'to' => '');
        }

        $aliases = self::fiscalYearAliases($label);
        $this->ensureTable();
        if ($this->db->tableExists('finance_fiscal_periods') && !empty($aliases)) {
            $row = $this->db->table('finance_fiscal_periods')
                ->select('MIN(period_start) AS from_date, MAX(period_end) AS to_date', false)
                ->where('company_id', $companyId)
                ->whereIn('fiscal_year', $aliases)
                ->get()
                ->getRowArray();
            if (!empty($row['from_date']) && !empty($row['to_date'])) {
                return array('from' => (string) $row['from_date'], 'to' => (string) $row['to_date']);
            }
        }

        $canonical = self::canonicalFiscalYear($label);
        if (preg_match('/^(\d{4})-(\d{4})$/', $canonical, $match)) {
            return array('from' => $match[1] . '-04-01', 'to' => $match[2] . '-03-31');
        }

        return array('from' => '', 'to' => '');
    }

    /**
     * @param array{from?:string,to?:string} $left
     * @param array{from?:string,to?:string} $right
     * @return array{from:string,to:string}
     */
    public static function intersectDateRanges(array $left, array $right): array
    {
        $froms = array();
        $tos = array();
        foreach (array($left, $right) as $range) {
            $from = trim((string) ($range['from'] ?? ''));
            $to = trim((string) ($range['to'] ?? ''));
            if ($from !== '') {
                $froms[] = $from;
            }
            if ($to !== '') {
                $tos[] = $to;
            }
        }

        return array(
            'from' => empty($froms) ? '' : max($froms),
            'to' => empty($tos) ? '' : min($tos),
        );
    }

    protected function setPeriodStatus(int $companyId, string $periodKey, string $status, int $userId): array
    {
        $this->ensureTable();
        $periodKey = trim($periodKey);
        $status = strtolower(trim($status));

        if (!in_array($status, array('open', 'closed', 'locked'), true)) {
            throw new RuntimeException('Invalid period status.');
        }

        $period = $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->where('period_key', $periodKey)
            ->get()
            ->getRowArray();

        if (!$period) {
            throw new RuntimeException('Fiscal period not found: ' . $periodKey);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('finance_fiscal_periods')
            ->where('id', (int) $period['id'])
            ->update(array(
                'status' => $status,
                'closed_by' => in_array($status, array('closed', 'locked'), true) ? ($userId > 0 ? $userId : null) : null,
                'closed_at' => in_array($status, array('closed', 'locked'), true) ? $now : null,
                'updated_at' => $now,
            ));

        return $this->db->table('finance_fiscal_periods')
            ->where('id', (int) $period['id'])
            ->get()
            ->getRowArray();
    }

    protected function seedPeriodsIfEmpty(int $companyId): void
    {
        $count = (int) $this->db->table('finance_fiscal_periods')
            ->where('company_id', $companyId)
            ->countAllResults();

        if ($count > 0) {
            return;
        }

        $fyStartMonth = 4;
        $baseYear = (int) date('Y');
        if ((int) date('m') < $fyStartMonth) {
            $baseYear--;
        }

        for ($m = 0; $m < 12; $m++) {
            $monthNum = (($fyStartMonth - 1 + $m) % 12) + 1;
            $periodYear = ($monthNum < $fyStartMonth) ? ($baseYear + 1) : $baseYear;
            $start = sprintf('%04d-%02d-01', $periodYear, $monthNum);
            $end = date('Y-m-t', strtotime($start));
            $periodKey = date('Y-m', strtotime($start));
            $fiscalYear = $this->fiscalYearForDate($start, $fyStartMonth);
            $now = date('Y-m-d H:i:s');

            $this->db->table('finance_fiscal_periods')->insert(array(
                'company_id' => $companyId,
                'fiscal_year' => $fiscalYear,
                'period_key' => $periodKey,
                'period_start' => $start,
                'period_end' => $end,
                'status' => 'open',
                'created_at' => $now,
                'updated_at' => $now,
            ));
        }
    }

    protected function ensureTable(): void
    {
        if ($this->db->tableExists('finance_fiscal_periods')) {
            return;
        }

        $this->db->query("CREATE TABLE IF NOT EXISTS finance_fiscal_periods (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            company_id INT UNSIGNED NOT NULL DEFAULT 0,
            fiscal_year VARCHAR(16) NOT NULL,
            period_key VARCHAR(7) NOT NULL,
            period_start DATE NOT NULL,
            period_end DATE NOT NULL,
            status ENUM('open','closed','locked') NOT NULL DEFAULT 'open',
            closed_by INT UNSIGNED NULL,
            closed_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_ffp_company_period (company_id, period_key),
            KEY idx_ffp_status (company_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
}
