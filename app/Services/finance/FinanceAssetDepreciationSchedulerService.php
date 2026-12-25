<?php

namespace App\Services\finance;

use Config\Finance_Database;
use CodeIgniter\Database\BaseConnection;

/**
 * Monthly asset depreciation scheduler — creates depreciation rows and posts to GL.
 * PHP 7.4.33 compatible.
 */
class FinanceAssetDepreciationSchedulerService
{
    /** @var BaseConnection */
    protected $db;

    /** @var FinanceSubLedgerPostingService */
    protected $posting;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->posting = new FinanceSubLedgerPostingService($this->db);
    }

    public function runMonthly(int $companyId, int $userId = 0, string $periodEnd = ''): array
    {
        $companyId = (int) $companyId;
        if ($companyId <= 0) {
            return array('success' => false, 'message' => 'Invalid company.');
        }

        if ($periodEnd === '') {
            $periodEnd = date('Y-m-t');
        }

        if (!$this->db->tableExists('finance_assets_register') || !$this->db->tableExists('finance_assets_depreciation')) {
            return array('success' => false, 'message' => 'Asset tables not found.');
        }

        (new FinanceAssetLifecycleService($this->db))->ensureLifecycleColumns();

        $assets = $this->db->table('finance_assets_register')
            ->where('company_id', $companyId)
            ->where('deleted_at', null)
            ->whereIn('status', array('Active', 'In Use'))
            ->get()
            ->getResultArray();

        $created = 0;
        $posted = 0;
        $skipped = 0;
        $details = array();

        foreach ($assets as $asset) {
            $assetId = (int) ($asset['id'] ?? 0);
            $bookValue = round((float) ($asset['book_value'] ?? ($asset['cost'] ?? 0)), 2);
            if ($assetId <= 0 || $bookValue <= 0) {
                $skipped++;
                continue;
            }

            $periodName = date('M Y', strtotime($periodEnd));
            $assetName = (string) ($asset['asset_name'] ?? '');
            $amsAssetId = trim((string) ($asset['ams_asset_id'] ?? ($asset['asset_code'] ?? '')));
            $existingQ = $this->db->table('finance_assets_depreciation')
                ->where('company_id', $companyId)
                ->where('period_name', $periodName)
                ->where('deleted_at', null)
                ->groupStart();
            if ($amsAssetId !== '') {
                $existingQ->where('ams_asset_id', $amsAssetId);
            }
            if ($assetId > 0) {
                if ($amsAssetId !== '') {
                    $existingQ->orWhere('register_id', $assetId);
                } else {
                    $existingQ->where('register_id', $assetId);
                }
            }
            if ($assetName !== '') {
                $existingQ->orWhere('asset_name', $assetName);
            }
            $existing = $existingQ->groupEnd()->countAllResults();

            if ($existing > 0) {
                $skipped++;
                continue;
            }

            $monthlyDep = $this->estimateMonthlyDepreciation($asset);
            if ($monthlyDep <= 0) {
                $skipped++;
                continue;
            }

            $accum = round((float) ($asset['accumulated_depreciation'] ?? 0), 2);
            if ($accum <= 0) {
                $accum = round((float) ($asset['cost'] ?? 0) - $bookValue, 2);
            }
            $depNo = 'DEP-' . date('Ym', strtotime($periodEnd)) . '-' . str_pad((string) $assetId, 4, '0', STR_PAD_LEFT);
            $row = array(
                'company_id' => $companyId,
                'asset_name' => $assetName,
                'ams_asset_id' => $amsAssetId !== '' ? $amsAssetId : null,
                'register_id' => $assetId,
                'dep_no' => $depNo,
                'method_name' => (string) ($asset['depreciation_method'] ?? 'Straight Line'),
                'period_name' => $periodName,
                'posting_date' => $periodEnd,
                'depreciation_amount' => $monthlyDep,
                'accumulated_depreciation' => round($accum + $monthlyDep, 2),
                'book_value_after_dep' => round(max(0, $bookValue - $monthlyDep), 2),
                'status' => 'Posted',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            );
            $row = $this->filterExistingColumns('finance_assets_depreciation', $row);

            $this->db->table('finance_assets_depreciation')->insert($row);
            $depId = (int) $this->db->insertID();
            $created++;

            $postResult = $this->posting->afterModuleSave(
                $companyId,
                $userId,
                'assets',
                'depreciation',
                'finance_assets_depreciation',
                $depId,
                array_merge($row, array('id' => $depId))
            );

            if (!empty($postResult['posted']) || !empty($postResult['queued'])) {
                $posted++;
            }

            $life = new FinanceAssetLifecycleService($this->db);
            $life->applyDepreciationToRegister($companyId, array_merge($row, array(
                'id' => $depId,
                'voucher_id' => (int) ($postResult['voucher_id'] ?? 0),
                'voucher_no' => (string) ($postResult['voucher_no'] ?? ''),
            )));

            if (!empty($postResult['voucher_id'])) {
                $this->db->table('finance_assets_depreciation')->where('id', $depId)->update($this->filterExistingColumns('finance_assets_depreciation', array(
                    'finance_voucher_id' => (int) $postResult['voucher_id'],
                    'finance_voucher_no' => (string) ($postResult['voucher_no'] ?? ''),
                    'voucher_id' => (int) $postResult['voucher_id'],
                    'voucher_no' => (string) ($postResult['voucher_no'] ?? ''),
                    'updated_at' => date('Y-m-d H:i:s'),
                )));
            }

            $details[] = array(
                'asset_id' => $amsAssetId !== '' ? $amsAssetId : $assetId,
                'register_id' => $assetId,
                'depreciation_id' => $depId,
                'dep_no' => $depNo,
                'amount' => $monthlyDep,
                'gl_posting' => $postResult,
            );
        }

        return array(
            'success' => true,
            'company_id' => $companyId,
            'period_end' => $periodEnd,
            'assets_scanned' => count($assets),
            'depreciation_created' => $created,
            'gl_posted_or_queued' => $posted,
            'skipped' => $skipped,
            'details' => $details,
            'message' => 'Monthly depreciation run completed. Created ' . $created . ' journal(s), posted/queued ' . $posted . '.',
        );
    }

    protected function estimateMonthlyDepreciation(array $asset): float
    {
        $cost = round((float) ($asset['cost'] ?? 0), 2);
        $book = round((float) ($asset['book_value'] ?? $cost), 2);
        $salvage = round((float) ($asset['salvage_value'] ?? 0), 2);
        if ($cost <= 0 || $book <= 0) {
            return 0.0;
        }

        $rate = round((float) ($asset['depreciation_rate'] ?? 0), 4);
        $method = strtolower((string) ($asset['depreciation_method'] ?? ''));
        if ($rate > 0) {
            $base = (strpos($method, 'written') !== false || strpos($method, 'wdv') !== false) ? $book : $cost;
            $annual = round($base * ($rate / 100), 2);
            return round(min($annual / 12, max(0, $book - $salvage)), 2);
        }

        $lifeMonths = (int) ($asset['useful_life_months'] ?? 0);
        if ($lifeMonths <= 0) {
            $lifeMonths = 60;
            $category = strtolower((string) ($asset['category'] ?? ''));
            if (strpos($category, 'building') !== false) {
                $lifeMonths = 240;
            } elseif (strpos($category, 'vehicle') !== false) {
                $lifeMonths = 84;
            } elseif (strpos($category, 'it') !== false) {
                $lifeMonths = 36;
            }
        }

        $depreciable = max(0, $cost - $salvage);
        $monthly = round($depreciable / max(1, $lifeMonths), 2);
        return round(min($monthly, max(0, $book - $salvage)), 2);
    }

    protected function filterExistingColumns($table, array $row)
    {
        $out = array();
        foreach ($row as $key => $value) {
            if ($this->db->fieldExists((string) $key, (string) $table)) {
                $out[$key] = $value;
            }
        }
        return $out;
    }
}
