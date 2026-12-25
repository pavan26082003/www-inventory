<?php

namespace App\Services\Sales;

use Config\Sales_Database;
use CodeIgniter\Database\BaseConnection;

/**
 * Factor brand/branch columns + one-time Artic Fox branch partition.
 * Lives under Services/Sales so servers without app/Database still get scope.
 * PHP 7.4 compatible.
 */
class SalesFactorTenantScopeService
{
    /** @var BaseConnection|null */
    protected $db;

    /** @var array<string,bool> */
    protected static $flags = array();

    protected const CACHE_REV = '20261112a';

    public function __construct($db = null)
    {
        $this->db = $db;
    }

    /**
     * Runtime-safe: ensure factor_* columns only.
     * Historical branch partition is NEVER run from ordinary requests —
     * call ensureArticFoxBranchPartitionBackfill() explicitly (CLI/maintenance) after approval.
     */
    public function ensure(): void
    {
        try {
            $this->db = $this->db ?: Sales_Database::ci();
        } catch (\Throwable $e) {
            return;
        }
        $this->ensureFactorTenantColumns();
    }

    public function ensureFactorTenantColumns(): void
    {
        if ($this->skipIfCached('factor_tenant_cols_v4')) {
            return;
        }
        try {
            $this->db = $this->db ?: Sales_Database::ci();
        } catch (\Throwable $e) {
            return;
        }
        $factorCols = array(
            'factor_brand_id' => '`factor_brand_id` VARCHAR(32) NULL',
            'factor_branch_id' => '`factor_branch_id` VARCHAR(60) NULL',
        );
        $tables = array(
            'sales_leads',
            'sales_deals',
            'crm_opportunities',
            'crm_sales_handoffs',
            'sales_quotes',
            'sales_invoices',
            'sales_orders',
            'sales_accounts',
            'sales_payments',
            'sales_activities',
            'sales_contacts',
            'crm_campaigns',
            'crm_campaign_channels',
            'crm_campaign_tracking_links',
            'crm_field_assignments',
            'crm_communications',
            'crm_follow_ups',
        );
        foreach ($tables as $table) {
            if (!$this->db->tableExists($table)) {
                continue;
            }
            foreach ($factorCols as $name => $ddl) {
                if ($this->db->fieldExists($name, $table)) {
                    continue;
                }
                try {
                    $this->db->query('ALTER TABLE `' . $table . '` ADD COLUMN ' . $ddl);
                } catch (\Throwable $e) {
                }
            }
            try {
                if ($this->db->fieldExists('factor_branch_id', $table)) {
                    $this->db->query(
                        'CREATE INDEX `idx_' . $table . '_factor_branch` ON `' . $table . '` (`company_id`, `factor_branch_id`)'
                    );
                }
            } catch (\Throwable $e) {
            }
        }
        if (method_exists($this->db, 'resetDataCache')) {
            $this->db->resetDataCache();
        }
        $this->markCached('factor_tenant_cols_v4');
    }

    /**
     * One-time Artic Fox partition — maintenance only. Do not call from page/API hot paths.
     * Disabled unless SALES_FACTOR_ALLOW_LEGACY_BACKFILL=1 is set in the environment.
     */
    public function ensureArticFoxBranchPartitionBackfill(): void
    {
        $allow = strtolower(trim((string) (getenv('SALES_FACTOR_ALLOW_LEGACY_BACKFILL') ?: '')));
        if (!in_array($allow, array('1', 'true', 'yes'), true)) {
            return;
        }
        if ($this->skipIfCached('artic_fox_branch_partition_v1')) {
            return;
        }
        try {
            $this->db = $this->db ?: Sales_Database::ci();
        } catch (\Throwable $e) {
            return;
        }
        $factorBrand = 'BR26W3Z5V8AD';
        if (!$this->db->tableExists('sales_tenant_factor_map')) {
            $this->markCached('artic_fox_branch_partition_v1');
            return;
        }
        $map = $this->db->table('sales_tenant_factor_map')
            ->select('company_id')
            ->where('brand_id', $factorBrand)
            ->where('status', 'active')
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->get()
            ->getRowArray();
        $companyId = (int) ($map['company_id'] ?? 0);
        if ($companyId <= 0) {
            $this->markCached('artic_fox_branch_partition_v1');
            return;
        }

        $weights = array(
            'BH26NDX76FG5' => 20,
            'BH26DLHS95Z5' => 20,
            'BH26E6Y2K6KY' => 30,
            'BH268666XV85' => 15,
            'BH2694RPE5FP' => 15,
        );
        $weightTotal = array_sum($weights);
        $tables = array(
            'sales_leads',
            'sales_deals',
            'crm_opportunities',
            'sales_quotes',
            'sales_orders',
            'sales_invoices',
            'sales_accounts',
            'crm_campaigns',
            'crm_campaign_channels',
            'crm_campaign_tracking_links',
            'crm_field_assignments',
            'sales_activities',
            'crm_communications',
            'sales_payments',
            'crm_sales_handoffs',
            'sales_contacts',
        );

        try {
            $this->db->transStart();
            foreach ($tables as $table) {
                if (!$this->db->tableExists($table)) {
                    continue;
                }
                foreach (array(
                    'factor_brand_id' => 'VARCHAR(32) NULL',
                    'factor_branch_id' => 'VARCHAR(60) NULL',
                ) as $col => $ddl) {
                    if ($this->db->fieldExists($col, $table)) {
                        continue;
                    }
                    try {
                        $this->db->query('ALTER TABLE `' . $table . '` ADD COLUMN `' . $col . '` ' . $ddl);
                    } catch (\Throwable $e) {
                    }
                }
                if (!$this->db->fieldExists('factor_branch_id', $table)) {
                    continue;
                }
                $builder = $this->db->table($table)->select('id')->orderBy('id', 'ASC');
                if ($this->db->fieldExists('company_id', $table)) {
                    $builder->where('company_id', $companyId);
                }
                $rows = $builder->get()->getResultArray();
                $n = count($rows);
                if ($n <= 0) {
                    continue;
                }
                $counts = $this->allocateBranchCounts($n, $weights, $weightTotal);
                $queue = array();
                foreach ($counts as $bh => $c) {
                    for ($i = 0; $i < $c; $i++) {
                        $queue[] = $bh;
                    }
                }
                foreach ($rows as $i => $row) {
                    $id = (int) ($row['id'] ?? 0);
                    if ($id <= 0 || !isset($queue[$i])) {
                        continue;
                    }
                    $this->db->table($table)->where('id', $id)->update(array(
                        'factor_brand_id' => $factorBrand,
                        'factor_branch_id' => $queue[$i],
                    ));
                }
            }
            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                log_message('error', 'SalesFactorTenantScopeService: branch partition transaction failed.');
                return;
            }
            $this->markCached('artic_fox_branch_partition_v1');
        } catch (\Throwable $e) {
            log_message('error', 'SalesFactorTenantScopeService: ' . $e->getMessage());
        }
    }

    /**
     * @param array<string,int> $weights
     * @return array<string,int>
     */
    protected function allocateBranchCounts(int $n, array $weights, int $weightTotal): array
    {
        if ($n <= 0 || $weightTotal <= 0) {
            return array();
        }
        $floors = array();
        $fracs = array();
        $sumFloor = 0;
        foreach ($weights as $bh => $w) {
            $exact = $n * ((int) $w) / $weightTotal;
            $floor = (int) floor($exact);
            $floors[$bh] = $floor;
            $fracs[$bh] = $exact - $floor;
            $sumFloor += $floor;
        }
        $left = $n - $sumFloor;
        arsort($fracs, SORT_NUMERIC);
        foreach (array_keys($fracs) as $bh) {
            if ($left <= 0) {
                break;
            }
            $floors[$bh]++;
            $left--;
        }
        return $floors;
    }

    protected function skipIfCached(string $key): bool
    {
        if (!empty(self::$flags[$key])) {
            return true;
        }
        $file = $this->cacheFile($key);
        if ($file !== '' && is_file($file)) {
            self::$flags[$key] = true;
            return true;
        }
        return false;
    }

    protected function markCached(string $key): void
    {
        self::$flags[$key] = true;
        $file = $this->cacheFile($key);
        if ($file === '') {
            return;
        }
        $dir = dirname($file);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($file, (string) time());
    }

    protected function cacheFile(string $key): string
    {
        $base = defined('WRITEPATH') ? WRITEPATH : '';
        if ($base === '' && defined('ROOTPATH')) {
            $base = ROOTPATH . 'writable' . DIRECTORY_SEPARATOR;
        }
        if ($base === '') {
            return '';
        }
        return rtrim((string) $base, '/\\') . DIRECTORY_SEPARATOR . 'cache' . DIRECTORY_SEPARATOR
            . 'sales_factor_scope_' . self::CACHE_REV . '_' . preg_replace('/[^a-z0-9_]+/i', '_', $key) . '.flag';
    }
}
