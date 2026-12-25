<?php

namespace App\Services\finance;

use CodeIgniter\Database\BaseConnection;
use Config\Finance_Database;

/**
 * Canonical asset lifecycle between Finance vouchers/register and Asset Management.
 *
 * One physical asset = one AMS Asset ID. Finance stores the accounting view.
 * PHP 7.4.33 compatible.
 */
class FinanceAssetLifecycleService
{
    /** @var BaseConnection */
    protected $db;

    public function __construct(BaseConnection $db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->ensureLifecycleColumns();
    }

    public function ensureLifecycleColumns(): void
    {
        $this->ensureTableColumns('finance_assets_register', array(
            'ams_asset_id' => 'VARCHAR(80) NULL DEFAULT NULL',
            'ams_registration_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'source_voucher_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'source_voucher_no' => 'VARCHAR(64) NULL DEFAULT NULL',
            'capitalization_date' => 'DATE NULL DEFAULT NULL',
            'depreciation_method' => 'VARCHAR(80) NULL DEFAULT NULL',
            'depreciation_rate' => 'DECIMAL(12,4) NULL DEFAULT NULL',
            'useful_life_months' => 'INT UNSIGNED NULL DEFAULT NULL',
            'salvage_value' => 'DECIMAL(18,2) NULL DEFAULT 0',
            'accumulated_depreciation' => 'DECIMAL(18,2) NULL DEFAULT 0',
            'serial_no' => 'VARCHAR(120) NULL DEFAULT NULL',
            'custodian_name' => 'VARCHAR(160) NULL DEFAULT NULL',
            'ams_link_status' => 'VARCHAR(40) NULL DEFAULT NULL',
        ));
        $this->ensureTableColumns('finance_assets_depreciation', array(
            'ams_asset_id' => 'VARCHAR(80) NULL DEFAULT NULL',
            'register_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'finance_voucher_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'finance_voucher_no' => 'VARCHAR(64) NULL DEFAULT NULL',
        ));
        $this->ensureTableColumns('finance_assets_disposals', array(
            'ams_asset_id' => 'VARCHAR(80) NULL DEFAULT NULL',
            'ams_disposal_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'ams_disposal_no' => 'VARCHAR(64) NULL DEFAULT NULL',
            'register_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'category' => 'VARCHAR(120) NULL DEFAULT NULL',
            'disposal_method' => 'VARCHAR(80) NULL DEFAULT NULL',
            'original_cost' => 'DECIMAL(18,2) NULL DEFAULT 0',
            'accumulated_depreciation' => 'DECIMAL(18,2) NULL DEFAULT 0',
            'net_book_value' => 'DECIMAL(18,2) NULL DEFAULT 0',
            'proceeds' => 'DECIMAL(18,2) NULL DEFAULT 0',
            'disposal_expenses' => 'DECIMAL(18,2) NULL DEFAULT 0',
            'net_proceeds' => 'DECIMAL(18,2) NULL DEFAULT 0',
            'buyer_name' => 'VARCHAR(160) NULL DEFAULT NULL',
            'location_name' => 'VARCHAR(160) NULL DEFAULT NULL',
            'finance_request_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'erp_request_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'posting_date' => 'DATE NULL DEFAULT NULL',
            'voucher_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'voucher_no' => 'VARCHAR(64) NULL DEFAULT NULL',
            'gl_posting_status' => 'VARCHAR(40) NULL DEFAULT NULL',
        ));
        $this->ensureTableColumns('finance_assets_revenue', array(
            'ams_asset_id' => 'VARCHAR(80) NULL DEFAULT NULL',
            'ams_disposal_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'register_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'source_voucher_id' => 'INT UNSIGNED NULL DEFAULT NULL',
            'source_voucher_no' => 'VARCHAR(64) NULL DEFAULT NULL',
        ));
        $this->ensureTableColumns('finance_assets_maintenance', array(
            'ams_asset_id' => 'VARCHAR(80) NULL DEFAULT NULL',
            'ams_ticket_id' => 'INT UNSIGNED NULL DEFAULT NULL',
        ));
        $this->ensureTableColumns('finance_assets_transfers', array(
            'ams_asset_id' => 'VARCHAR(80) NULL DEFAULT NULL',
            'ams_ticket_id' => 'INT UNSIGNED NULL DEFAULT NULL',
        ));
    }

    /**
     * Posted capital voucher → create/link AMS asset → Finance register (idempotent).
     */
    public function syncCapitalPurchaseFromVoucher(array $voucher, array $lines = array(), $userId = null): array
    {
        $companyId = (int) ($voucher['company_id'] ?? 0);
        $voucherId = (int) ($voucher['id'] ?? 0);
        if ($companyId <= 0 || $voucherId <= 0) {
            return array('success' => false, 'skipped' => true, 'message' => 'Missing voucher context.');
        }
        if (strtolower((string) ($voucher['status'] ?? '')) !== 'posted') {
            return array('success' => true, 'skipped' => true, 'message' => 'Voucher is not posted.');
        }
        if (!$this->db->tableExists('finance_assets_register')) {
            return array('success' => false, 'skipped' => true, 'message' => 'Asset register table missing.');
        }

        $capital = $this->extractCapitalAmount($voucher, $lines);
        if ($capital['amount'] <= 0) {
            return array('success' => true, 'skipped' => true, 'message' => 'No capital/fixed-asset debit on this voucher.');
        }

        $existing = $this->findRegisterBySourceVoucher($companyId, $voucherId);
        if ($existing) {
            return array(
                'success' => true,
                'skipped' => true,
                'duplicate' => true,
                'register_id' => (int) $existing['id'],
                'ams_asset_id' => (string) ($existing['ams_asset_id'] ?? $existing['asset_code'] ?? ''),
                'message' => 'Asset already capitalized from this voucher.',
            );
        }

        $voucherNo = (string) ($voucher['voucher_no'] ?? ('VCH-' . $voucherId));
        $assetName = $capital['name'] !== '' ? $capital['name'] : ('Capital asset from ' . $voucherNo);
        $category = $capital['category'] !== '' ? $capital['category'] : 'Plant & Machinery';
        $purchaseDate = (string) ($voucher['voucher_date'] ?? date('Y-m-d'));
        $cost = $capital['amount'];
        $branchId = (int) ($voucher['branch_id'] ?? 0);

        $ams = $this->createOrLinkAmsAsset(array(
            'company_id' => $companyId,
            'branch_id' => $branchId,
            'user_id' => (int) $userId,
            'asset_name' => $assetName,
            'category' => $category,
            'location_name' => (string) ($voucher['cost_centre'] ?? ''),
            'source_voucher_id' => $voucherId,
            'source_voucher_no' => $voucherNo,
            'notes' => 'Capitalized from posted Finance voucher ' . $voucherNo,
        ));

        $assetCode = (string) ($ams['display_asset_id'] ?? '');
        if ($assetCode === '') {
            $assetCode = 'FIN-' . $voucherNo;
        }

        $row = $this->filterColumns('finance_assets_register', array(
            'company_id' => $companyId,
            'branch_id' => $branchId > 0 ? $branchId : null,
            'asset_code' => $assetCode,
            'ams_asset_id' => $assetCode,
            'ams_registration_id' => (int) ($ams['registration_id'] ?? 0) ?: null,
            'asset_name' => $assetName,
            'category' => $category,
            'location_name' => (string) ($ams['location_name'] ?? ''),
            'purchase_date' => $purchaseDate,
            'capitalization_date' => $purchaseDate,
            'cost' => $cost,
            'book_value' => $cost,
            'accumulated_depreciation' => 0,
            'depreciation_method' => 'Straight Line',
            'source_voucher_id' => $voucherId,
            'source_voucher_no' => $voucherNo,
            'voucher_id' => $voucherId,
            'voucher_no' => $voucherNo,
            'gl_posting_status' => 'Posted',
            'ams_link_status' => !empty($ams['registration_id']) ? 'linked' : 'pending',
            'status' => 'Active',
            'created_by_user_id' => (int) $userId > 0 ? (int) $userId : null,
            'updated_by_user_id' => (int) $userId > 0 ? (int) $userId : null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        $this->db->table('finance_assets_register')->insert($row);
        $registerId = (int) $this->db->insertID();

        return array(
            'success' => true,
            'register_id' => $registerId,
            'ams_asset_id' => $assetCode,
            'ams_registration_id' => (int) ($ams['registration_id'] ?? 0),
            'cost' => $cost,
            'ams' => $ams,
            'message' => 'Asset ' . $assetCode . ' linked from voucher ' . $voucherNo . '.',
        );
    }

    /**
     * AMS disposal Finance Pending → Finance disposal register (idempotent).
     */
    public function ingestAmsDisposalHandoff(int $companyId, array $payload, $userId = 0): array
    {
        $companyId = (int) $companyId;
        if ($companyId <= 0 || !$this->db->tableExists('finance_assets_disposals')) {
            return array('success' => false, 'skipped' => true, 'message' => 'Disposal table missing.');
        }

        $handoff = isset($payload['ams_finance_handoff']) && is_array($payload['ams_finance_handoff'])
            ? $payload['ams_finance_handoff']
            : $payload;
        $source = strtolower((string) ($handoff['source'] ?? $payload['source'] ?? ''));
        $requestType = strtolower((string) ($payload['request_type'] ?? ''));
        $isDisposal = $source === 'disposal'
            || strpos($requestType, 'disposal') !== false
            || !empty($handoff['disposal_method'])
            || !empty($payload['disposal_method']);
        if (!$isDisposal) {
            return array('success' => true, 'skipped' => true, 'message' => 'Not an AMS disposal handoff.');
        }

        $amsDisposalId = 0;
        foreach (array(
            $payload['handoff_id'] ?? 0,
            $payload['source_reference_id'] ?? 0,
            $handoff['source_id'] ?? 0,
            $payload['reference_id'] ?? 0,
            $handoff['ticket_id'] ?? 0,
        ) as $candidate) {
            if ((int) $candidate > 0) {
                $amsDisposalId = (int) $candidate;
                break;
            }
        }
        $erpRequestId = (int) ($payload['erp_request_id'] ?? ($payload['original_erp_request_id'] ?? 0));
        $financeRequestId = (int) ($payload['finance_request_id'] ?? 0);
        $amsAssetId = trim((string) ($handoff['asset_id'] ?? ($payload['asset_id'] ?? '')));
        $disposalNo = trim((string) ($handoff['operational_request_no'] ?? ($payload['request_no'] ?? '')));
        if ($disposalNo === '' && $amsDisposalId > 0) {
            $disposalNo = 'DSP-' . $amsDisposalId;
        }

        $existing = $this->findDisposalByAms($companyId, $amsDisposalId, $erpRequestId, $disposalNo);
        $register = $amsAssetId !== '' ? $this->findRegisterByAmsAsset($companyId, $amsAssetId) : null;

        $originalCost = $this->money($register['cost'] ?? 0);
        $bookValue = $this->money($register['book_value'] ?? ($handoff['book_value'] ?? 0));
        $accum = $this->money($register['accumulated_depreciation'] ?? max(0, $originalCost - $bookValue));
        if ($originalCost <= 0 && $bookValue > 0) {
            $originalCost = $bookValue + $accum;
        }
        $proceeds = $this->money($handoff['disposal_amount'] ?? ($payload['amount'] ?? 0));
        $expenses = $this->money($handoff['disposal_expense'] ?? 0);
        $netProceeds = round($proceeds - $expenses, 2);
        $nbv = $bookValue > 0 ? $bookValue : round(max(0, $originalCost - $accum), 2);
        $gainLoss = round($netProceeds - $nbv, 2);
        $method = $this->normalizeDisposalMethod((string) ($handoff['disposal_method'] ?? ($payload['disposal_method'] ?? 'other')));

        $row = $this->filterColumns('finance_assets_disposals', array(
            'company_id' => $companyId,
            'branch_id' => (int) ($payload['branch_id'] ?? ($register['branch_id'] ?? 0)) ?: null,
            'disposal_no' => $disposalNo !== '' ? $disposalNo : ('FDSP-' . date('YmdHis')),
            'ams_disposal_id' => $amsDisposalId > 0 ? $amsDisposalId : null,
            'ams_disposal_no' => $disposalNo,
            'ams_asset_id' => $amsAssetId !== '' ? $amsAssetId : (string) ($register['ams_asset_id'] ?? $register['asset_code'] ?? ''),
            'register_id' => $register ? (int) $register['id'] : null,
            'asset_name' => (string) ($handoff['asset_name'] ?? ($payload['asset_name'] ?? ($register['asset_name'] ?? 'Asset'))),
            'category' => (string) ($register['category'] ?? ''),
            'disposal_method' => $method,
            'disposal_date' => (string) ($handoff['completion_date'] ?? date('Y-m-d')),
            'original_cost' => $originalCost,
            'accumulated_depreciation' => $accum,
            'net_book_value' => $nbv,
            'book_value' => $nbv,
            'sale_value' => $proceeds,
            'proceeds' => $proceeds,
            'disposal_expenses' => $expenses,
            'net_proceeds' => $netProceeds,
            'gain_loss' => $gainLoss,
            'buyer_name' => (string) ($handoff['vendor'] ?? ($payload['vendor'] ?? '')),
            'location_name' => (string) ($register['location_name'] ?? ''),
            'finance_request_id' => $financeRequestId > 0 ? $financeRequestId : null,
            'erp_request_id' => $erpRequestId > 0 ? $erpRequestId : null,
            'status' => 'Finance Pending',
            'updated_by_user_id' => (int) $userId > 0 ? (int) $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        if ($existing) {
            $status = strtolower((string) ($existing['status'] ?? ''));
            if (in_array($status, array('posted', 'disposed'), true)) {
                return array(
                    'success' => true,
                    'skipped' => true,
                    'duplicate' => true,
                    'disposal_id' => (int) $existing['id'],
                    'message' => 'Disposal already posted; not overwritten.',
                );
            }
            $this->db->table('finance_assets_disposals')->where('id', (int) $existing['id'])->update($row);
            return array(
                'success' => true,
                'disposal_id' => (int) $existing['id'],
                'updated' => true,
                'gain_loss' => $gainLoss,
                'message' => 'Finance disposal updated from AMS handoff.',
            );
        }

        $row['created_by_user_id'] = (int) $userId > 0 ? (int) $userId : null;
        $row['created_at'] = date('Y-m-d H:i:s');
        $this->db->table('finance_assets_disposals')->insert($row);

        return array(
            'success' => true,
            'disposal_id' => (int) $this->db->insertID(),
            'gain_loss' => $gainLoss,
            'status' => 'Finance Pending',
            'message' => 'AMS disposal received in Finance as Finance Pending.',
        );
    }

    /**
     * Recalculate disposal accounting values from the linked register. Never trusts typed gain/loss.
     */
    public function hydrateDisposalAccounting(array $row, array $register = array()): array
    {
        $original = $this->money($row['original_cost'] ?? ($register['cost'] ?? 0));
        $book = $this->money($row['net_book_value'] ?? ($row['book_value'] ?? ($register['book_value'] ?? 0)));
        $accum = $this->money($row['accumulated_depreciation'] ?? ($register['accumulated_depreciation'] ?? 0));
        if ($accum <= 0 && $original > 0 && $book >= 0) {
            $accum = round(max(0, $original - $book), 2);
        }
        if ($book <= 0 && $original > 0) {
            $book = round(max(0, $original - $accum), 2);
        }
        $proceeds = $this->money($row['proceeds'] ?? ($row['sale_value'] ?? 0));
        $expenses = $this->money($row['disposal_expenses'] ?? 0);
        $netProceeds = round($proceeds - $expenses, 2);
        $row['original_cost'] = $original;
        $row['accumulated_depreciation'] = $accum;
        $row['net_book_value'] = $book;
        $row['book_value'] = $book;
        $row['proceeds'] = $proceeds;
        $row['sale_value'] = $proceeds;
        $row['disposal_expenses'] = $expenses;
        $row['net_proceeds'] = $netProceeds;
        $row['gain_loss'] = round($netProceeds - $book, 2);
        return $row;
    }

    /**
     * After Finance posts the disposal journal: mark register, write linked revenue, confirm AMS.
     */
    public function afterDisposalPosted(int $companyId, array $disposal, array $glResult, $userId = 0): array
    {
        $companyId = (int) $companyId;
        $id = (int) ($disposal['id'] ?? 0);
        $voucherId = (int) ($glResult['voucher_id'] ?? ($disposal['voucher_id'] ?? 0));
        $voucherNo = (string) ($glResult['voucher_no'] ?? ($disposal['voucher_no'] ?? ''));
        $postingDate = (string) ($disposal['posting_date'] ?? ($disposal['disposal_date'] ?? date('Y-m-d')));
        $hydrated = $this->hydrateDisposalAccounting($disposal);

        if ($id > 0 && $this->db->tableExists('finance_assets_disposals')) {
            $this->db->table('finance_assets_disposals')->where('id', $id)->where('company_id', $companyId)->update($this->filterColumns('finance_assets_disposals', array(
                'status' => 'Posted',
                'posting_date' => $postingDate,
                'voucher_id' => $voucherId > 0 ? $voucherId : null,
                'voucher_no' => $voucherNo !== '' ? $voucherNo : null,
                'gain_loss' => $hydrated['gain_loss'],
                'net_proceeds' => $hydrated['net_proceeds'],
                'net_book_value' => $hydrated['net_book_value'],
                'updated_at' => date('Y-m-d H:i:s'),
            )));
        }

        $registerId = (int) ($hydrated['register_id'] ?? 0);
        if ($registerId > 0 && $this->db->tableExists('finance_assets_register')) {
            $this->db->table('finance_assets_register')->where('id', $registerId)->where('company_id', $companyId)->update($this->filterColumns('finance_assets_register', array(
                'status' => 'Disposed',
                'book_value' => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            )));
        }

        $this->upsertLinkedDisposalRevenue($companyId, $hydrated, $voucherId, $voucherNo, $userId);

        $ams = $this->confirmAmsDisposal(array(
            'ams_disposal_id' => (int) ($hydrated['ams_disposal_id'] ?? 0),
            'erp_request_id' => (int) ($hydrated['erp_request_id'] ?? 0),
            'brand_id' => $companyId,
            'voucher_id' => $voucherId,
            'voucher_no' => $voucherNo,
            'posting_date' => $postingDate,
            'proceeds' => $hydrated['net_proceeds'],
            'gain_loss' => $hydrated['gain_loss'],
            'user_id' => (int) $userId,
        ));

        if ($id > 0 && !empty($ams['completed'])) {
            $this->db->table('finance_assets_disposals')->where('id', $id)->update(array(
                'status' => 'Disposed',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }

        return array(
            'success' => true,
            'voucher_id' => $voucherId,
            'voucher_no' => $voucherNo,
            'gain_loss' => $hydrated['gain_loss'],
            'ams' => $ams,
        );
    }

    public function applyDepreciationToRegister(int $companyId, array $depRow): void
    {
        $companyId = (int) $companyId;
        if ($companyId <= 0 || !$this->db->tableExists('finance_assets_register')) {
            return;
        }
        $status = strtolower((string) ($depRow['status'] ?? ''));
        if (!in_array($status, array('posted', 'approved'), true)) {
            return;
        }
        $registerId = (int) ($depRow['register_id'] ?? 0);
        $amsAssetId = trim((string) ($depRow['ams_asset_id'] ?? ''));
        $register = null;
        if ($registerId > 0) {
            $register = $this->db->table('finance_assets_register')->where('id', $registerId)->where('company_id', $companyId)->get()->getRowArray();
        }
        if (!$register && $amsAssetId !== '') {
            $register = $this->findRegisterByAmsAsset($companyId, $amsAssetId);
        }
        if (!$register && trim((string) ($depRow['asset_name'] ?? '')) !== '') {
            $register = $this->db->table('finance_assets_register')
                ->where('company_id', $companyId)
                ->where('asset_name', (string) $depRow['asset_name'])
                ->where('deleted_at', null)
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();
        }
        if (!$register) {
            return;
        }
        if (in_array(strtolower((string) ($register['status'] ?? '')), array('disposed', 'retired'), true)) {
            return;
        }
        $after = $this->money($depRow['book_value_after_dep'] ?? -1);
        $amount = $this->money($depRow['depreciation_amount'] ?? 0);
        $book = $after >= 0 ? $after : round(max(0, $this->money($register['book_value'] ?? 0) - $amount), 2);
        $accum = $this->money($depRow['accumulated_depreciation'] ?? 0);
        if ($accum <= 0) {
            $accum = round($this->money($register['cost'] ?? 0) - $book, 2);
        }
        $this->db->table('finance_assets_register')->where('id', (int) $register['id'])->update($this->filterColumns('finance_assets_register', array(
            'book_value' => $book,
            'accumulated_depreciation' => $accum,
            'updated_at' => date('Y-m-d H:i:s'),
        )));
    }

    /**
     * Posted Finance disposal records for a fiscal year (India FY Apr–Mar by default).
     */
    public function annualDisposalReport(int $companyId, $fiscalYear = '', array $filters = array()): array
    {
        $companyId = (int) $companyId;
        $range = $this->fiscalYearRange((string) $fiscalYear);
        $periodFrom = trim((string) ($filters['period_from'] ?? ($filters['from_date'] ?? '')));
        $periodTo = trim((string) ($filters['period_to'] ?? ($filters['to_date'] ?? '')));
        if ($periodFrom !== '' && $periodFrom > $range['from']) {
            $range['from'] = $periodFrom;
        }
        if ($periodTo !== '' && $periodTo < $range['to']) {
            $range['to'] = $periodTo;
        }
        $empty = array(
            'fiscal_year' => $range['label'],
            'from_date' => $range['from'],
            'to_date' => $range['to'],
            'assets_disposed' => 0,
            'original_cost' => 0,
            'accumulated_depreciation' => 0,
            'net_book_value' => 0,
            'gross_proceeds' => 0,
            'disposal_expenses' => 0,
            'net_proceeds' => 0,
            'total_gain' => 0,
            'total_loss' => 0,
            'net_gain_loss' => 0,
            'by_month' => array(),
            'by_category' => array(),
            'by_branch' => array(),
            'by_location' => array(),
            'by_method' => array(),
            'by_result' => array(),
            'by_asset' => array(),
            'rows' => array(),
        );
        if ($companyId <= 0 || !$this->db->tableExists('finance_assets_disposals')) {
            return $empty;
        }

        $builder = $this->db->table('finance_assets_disposals')
            ->where('company_id', $companyId)
            ->whereIn('status', array('Posted', 'Disposed', 'posted', 'disposed'));
        if ($this->db->fieldExists('deleted_at', 'finance_assets_disposals')) {
            $builder->where('deleted_at', null);
        }
        $dateCol = $this->db->fieldExists('posting_date', 'finance_assets_disposals') ? 'posting_date' : 'disposal_date';
        $builder->groupStart()
            ->where($dateCol . ' >=', $range['from'])
            ->where($dateCol . ' <=', $range['to'])
            ->orGroupStart()
                ->where($dateCol, null)
                ->where('disposal_date >=', $range['from'])
                ->where('disposal_date <=', $range['to'])
            ->groupEnd()
            ->groupEnd();

        $branchId = (int) ($filters['branch_id'] ?? 0);
        if ($branchId > 0) {
            $builder->where('branch_id', $branchId);
        }
        $category = trim((string) ($filters['category'] ?? 'all'));
        if ($category !== '' && $category !== 'all') {
            $builder->where('category', $category);
        }
        $method = trim((string) ($filters['disposal_method'] ?? 'all'));
        if ($method !== '' && $method !== 'all') {
            $builder->where('disposal_method', $method);
        }

        $rows = $builder->orderBy('disposal_date', 'ASC')->get()->getResultArray();
        $summary = $empty;
        $summary['rows'] = array();

        foreach ($rows as $row) {
            $register = array();
            $registerId = (int) ($row['register_id'] ?? 0);
            $amsAssetId = trim((string) ($row['ams_asset_id'] ?? ''));
            if ($registerId > 0 && $this->db->tableExists('finance_assets_register')) {
                $register = $this->db->table('finance_assets_register')->where('id', $registerId)->where('company_id', $companyId)->get()->getRowArray() ?: array();
            }
            if (!$register && $amsAssetId !== '') {
                $found = $this->findRegisterByAmsAsset($companyId, $amsAssetId);
                $register = $found ?: array();
            }
            if ($this->money($row['original_cost'] ?? 0) <= 0 && $this->money($register['cost'] ?? 0) > 0) {
                $row['original_cost'] = $register['cost'];
            }
            if ($this->money($row['net_book_value'] ?? ($row['book_value'] ?? 0)) <= 0 && $this->money($register['book_value'] ?? 0) > 0) {
                $row['net_book_value'] = $register['book_value'];
                $row['book_value'] = $register['book_value'];
            }
            if ($this->money($row['accumulated_depreciation'] ?? 0) <= 0 && $this->money($register['accumulated_depreciation'] ?? 0) > 0) {
                $row['accumulated_depreciation'] = $register['accumulated_depreciation'];
            }
            $row = $this->hydrateDisposalAccounting($row, $register);
            $gain = $row['gain_loss'] >= 0 ? $row['gain_loss'] : 0;
            $loss = $row['gain_loss'] < 0 ? abs($row['gain_loss']) : 0;
            $summary['assets_disposed']++;
            $summary['original_cost'] += $row['original_cost'];
            $summary['accumulated_depreciation'] += $row['accumulated_depreciation'];
            $summary['net_book_value'] += $row['net_book_value'];
            $summary['gross_proceeds'] += $row['proceeds'];
            $summary['disposal_expenses'] += $row['disposal_expenses'];
            $summary['net_proceeds'] += $row['net_proceeds'];
            $summary['total_gain'] += $gain;
            $summary['total_loss'] += $loss;
            $monthKey = substr((string) ($row['disposal_date'] ?? $range['from']), 0, 7);
            $this->bumpGroup($summary['by_month'], $monthKey, $row);
            $this->bumpGroup($summary['by_category'], (string) ($row['category'] ?? 'Uncategorised'), $row);
            $this->bumpGroup($summary['by_branch'], (string) ($row['branch_id'] ?? '0'), $row);
            $this->bumpGroup($summary['by_location'], (string) ($row['location_name'] ?? 'Unspecified'), $row);
            $this->bumpGroup($summary['by_method'], (string) ($row['disposal_method'] ?? 'other'), $row);
            $this->bumpGroup($summary['by_result'], $row['gain_loss'] >= 0 ? 'Gain' : 'Loss', $row);
            $this->bumpGroup($summary['by_asset'], (string) ($row['ams_asset_id'] ?? $row['asset_name'] ?? 'Asset'), $row);
            $summary['rows'][] = $row;
        }

        $summary['original_cost'] = round($summary['original_cost'], 2);
        $summary['accumulated_depreciation'] = round($summary['accumulated_depreciation'], 2);
        $summary['net_book_value'] = round($summary['net_book_value'], 2);
        $summary['gross_proceeds'] = round($summary['gross_proceeds'], 2);
        $summary['disposal_expenses'] = round($summary['disposal_expenses'], 2);
        $summary['net_proceeds'] = round($summary['net_proceeds'], 2);
        $summary['total_gain'] = round($summary['total_gain'], 2);
        $summary['total_loss'] = round($summary['total_loss'], 2);
        $summary['net_gain_loss'] = round($summary['total_gain'] - $summary['total_loss'], 2);
        return $summary;
    }

    public function fiscalYearRange($label = ''): array
    {
        $label = trim((string) $label);
        $startYear = 0;
        if (preg_match('/(\d{4})\s*[-–\/]\s*(\d{2,4})/', $label, $m)) {
            $startYear = (int) $m[1];
        } elseif (preg_match('/(\d{4})/', $label, $m)) {
            $y = (int) $m[1];
            $startYear = ((int) date('n') >= 4) ? $y : $y - 1;
            if ($y === (int) date('Y') || $y === (int) date('Y') - 1) {
                $startYear = ((int) date('n') >= 4) ? (int) date('Y') : (int) date('Y') - 1;
            }
        }
        if ($startYear <= 0) {
            $startYear = ((int) date('n') >= 4) ? (int) date('Y') : (int) date('Y') - 1;
        }
        $endYear = $startYear + 1;
        return array(
            'label' => 'FY ' . $startYear . '–' . substr((string) $endYear, -2),
            'from' => $startYear . '-04-01',
            'to' => $endYear . '-03-31',
        );
    }

    public function fiscalYearOptions($count = 6): array
    {
        $count = max(1, min(12, (int) $count));
        $startYear = ((int) date('n') >= 4) ? (int) date('Y') : (int) date('Y') - 1;
        $out = array();
        for ($i = 0; $i < $count; $i++) {
            $y = $startYear - $i;
            $range = $this->fiscalYearRange('FY ' . $y . '-' . substr((string) ($y + 1), -2));
            $out[] = array(
                'value' => $range['label'],
                'label' => $range['label'],
            );
        }
        return $out;
    }

    public function buildDisposalJournalLines(array $row): array
    {
        $row = $this->hydrateDisposalAccounting($row);
        $cost = $row['original_cost'];
        $accum = $row['accumulated_depreciation'];
        $proceeds = $row['proceeds'];
        $expenses = $row['disposal_expenses'];
        $gainLoss = $row['gain_loss'];
        $lines = array();
        if ($accum > 0) {
            $lines[] = array('account_code' => 'DEP001', 'account_name' => 'Accumulated Depreciation', 'debit' => $accum, 'credit' => 0, 'line_narration' => 'Remove accumulated depreciation');
        }
        if ($proceeds > 0) {
            $lines[] = array('account_code' => 'BANK001', 'account_name' => 'Main Bank Account', 'debit' => $proceeds, 'credit' => 0, 'line_narration' => 'Disposal proceeds');
        }
        if ($gainLoss < 0) {
            $lines[] = array('account_code' => 'EXP001', 'account_name' => 'Office Expenses', 'debit' => abs($gainLoss), 'credit' => 0, 'line_narration' => 'Loss on asset disposal');
        }
        if ($expenses > 0) {
            $lines[] = array('account_code' => 'EXP001', 'account_name' => 'Office Expenses', 'debit' => $expenses, 'credit' => 0, 'line_narration' => 'Disposal expenses');
        }
        if ($cost > 0) {
            $lines[] = array('account_code' => 'FA001', 'account_name' => 'Fixed Assets', 'debit' => 0, 'credit' => $cost, 'line_narration' => 'Remove original asset cost');
        }
        if ($gainLoss > 0) {
            $lines[] = array('account_code' => '4001', 'account_name' => 'Sales Revenue', 'debit' => 0, 'credit' => $gainLoss, 'line_narration' => 'Gain on asset disposal');
        }
        return $lines;
    }

    protected function upsertLinkedDisposalRevenue(int $companyId, array $disposal, $voucherId, $voucherNo, $userId): void
    {
        if (!$this->db->tableExists('finance_assets_revenue')) {
            return;
        }
        $proceeds = $this->money($disposal['proceeds'] ?? 0);
        if ($proceeds <= 0) {
            return;
        }
        $disposalId = (int) ($disposal['ams_disposal_id'] ?? 0);
        $existing = null;
        if ($disposalId > 0 && $this->db->fieldExists('ams_disposal_id', 'finance_assets_revenue')) {
            $existing = $this->db->table('finance_assets_revenue')
                ->where('company_id', $companyId)
                ->where('ams_disposal_id', $disposalId)
                ->where('deleted_at', null)
                ->get()->getRowArray();
        }
        if (!$existing && $voucherId > 0 && $this->db->fieldExists('source_voucher_id', 'finance_assets_revenue')) {
            $existing = $this->db->table('finance_assets_revenue')
                ->where('company_id', $companyId)
                ->where('source_voucher_id', (int) $voucherId)
                ->where('deleted_at', null)
                ->get()->getRowArray();
        }
        $row = $this->filterColumns('finance_assets_revenue', array(
            'company_id' => $companyId,
            'revenue_no' => 'REV-DSP-' . (string) ($disposal['disposal_no'] ?? $disposalId ?: time()),
            'revenue_date' => (string) ($disposal['disposal_date'] ?? date('Y-m-d')),
            'asset_name' => (string) ($disposal['asset_name'] ?? ''),
            'ams_asset_id' => (string) ($disposal['ams_asset_id'] ?? ''),
            'ams_disposal_id' => $disposalId > 0 ? $disposalId : null,
            'register_id' => (int) ($disposal['register_id'] ?? 0) ?: null,
            'revenue_source' => 'Sale/Disposal Income',
            'gross_revenue' => $proceeds,
            'direct_cost' => $this->money($disposal['disposal_expenses'] ?? 0),
            'net_revenue' => $this->money($disposal['net_proceeds'] ?? $proceeds),
            'source_voucher_id' => (int) $voucherId > 0 ? (int) $voucherId : null,
            'source_voucher_no' => (string) $voucherNo,
            'voucher_id' => (int) $voucherId > 0 ? (int) $voucherId : null,
            'voucher_no' => (string) $voucherNo,
            'status' => 'Posted',
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        if ($existing) {
            $this->db->table('finance_assets_revenue')->where('id', (int) $existing['id'])->update($row);
            return;
        }
        $row['created_at'] = date('Y-m-d H:i:s');
        $row['created_by_user_id'] = (int) $userId > 0 ? (int) $userId : null;
        $this->db->table('finance_assets_revenue')->insert($row);
    }

    protected function confirmAmsDisposal(array $payload): array
    {
        try {
            if (!class_exists('\\App\\Models\\AssetManagement\\AssetDisposalModel')) {
                return array('updated' => false, 'skipped' => true, 'reason' => 'AMS disposal model not available.');
            }
            $model = new \App\Models\AssetManagement\AssetDisposalModel();
            if (!method_exists($model, 'applyRemoteFinancePosting')) {
                return array('updated' => false, 'skipped' => true, 'reason' => 'AMS write-back method missing.');
            }
            return $model->applyRemoteFinancePosting($payload);
        } catch (\Throwable $e) {
            log_message('error', 'Finance→AMS disposal confirmation failed: ' . $e->getMessage());
            return array('updated' => false, 'error' => $e->getMessage());
        }
    }

    protected function createOrLinkAmsAsset(array $data): array
    {
        $out = array(
            'display_asset_id' => '',
            'registration_id' => 0,
            'location_name' => (string) ($data['location_name'] ?? ''),
            'linked_existing' => false,
        );
        try {
            if (!class_exists('\\App\\Models\\AssetManagement\\AssetRegistryModel')) {
                return $out;
            }
            $brandId = (int) ($data['company_id'] ?? 0);
            $user = array(
                'id' => (int) ($data['user_id'] ?? 0),
                'brand_id' => $brandId,
                'full_name' => 'Finance',
                'role' => 'admin',
            );
            $registry = new \App\Models\AssetManagement\AssetRegistryModel();
            $sourceRef = 'finance_voucher:' . (int) ($data['source_voucher_id'] ?? 0);

            $existing = $this->findAmsBySourceReference($registry, $brandId, $sourceRef, (string) ($data['source_voucher_no'] ?? ''));
            if ($existing) {
                $out['display_asset_id'] = (string) ($existing['display_asset_id'] ?? '');
                $out['registration_id'] = (int) ($existing['id'] ?? 0);
                $out['location_name'] = (string) ($existing['location_name'] ?? $out['location_name']);
                $out['linked_existing'] = true;
                return $out;
            }

            $created = $registry->registerPhysicalManual($user, array(
                'asset_name' => (string) $data['asset_name'],
                'category' => (string) $data['category'],
                'asset_type' => (string) $data['category'],
                'location_name' => (string) ($data['location_name'] ?? ''),
                'branch_id' => (int) ($data['branch_id'] ?? 0),
                'source' => 'finance_voucher',
                'source_reference' => $sourceRef,
                'notes' => (string) ($data['notes'] ?? ''),
            ));
            if (is_array($created)) {
                $out['display_asset_id'] = (string) ($created['display_asset_id'] ?? ($created['asset_id'] ?? ''));
                $out['registration_id'] = (int) ($created['id'] ?? ($created['registration_id'] ?? 0));
                $out['location_name'] = (string) ($created['location_name'] ?? $out['location_name']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Finance capital voucher AMS register failed: ' . $e->getMessage());
            $out['error'] = $e->getMessage();
        }
        return $out;
    }

    protected function findAmsBySourceReference($registry, $brandId, $sourceRef, $voucherNo)
    {
        try {
            $db = $registry->db ?? null;
            if (!$db || !$db->tableExists('amserp_asset_registrations')) {
                return null;
            }
            $row = $db->table('amserp_asset_registrations')
                ->where('brand_id', (int) $brandId)
                ->where('deleted', 0)
                ->groupStart()
                    ->where('source_reference', $sourceRef)
                    ->orWhere('source_reference', $voucherNo)
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();
            return $row ?: null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function extractCapitalAmount(array $voucher, array $lines): array
    {
        $amount = 0.0;
        $name = '';
        $category = '';
        $text = strtolower(implode(' ', array(
            (string) ($voucher['narration'] ?? ''),
            (string) ($voucher['source_module'] ?? ''),
            (string) ($voucher['source_type'] ?? ''),
            (string) ($voucher['voucher_type'] ?? ''),
        )));
        $voucherLooksCapital = strpos($text, 'asset_purchase') !== false
            || strpos($text, 'capital') !== false
            || strpos($text, 'fixed asset') !== false
            || strpos($text, 'ppe') !== false;

        foreach ($lines as $line) {
            $debit = $this->money($line['debit'] ?? 0);
            if ($debit <= 0) {
                continue;
            }
            if (!$this->isCapitalAssetAccount($line) && !$voucherLooksCapital) {
                continue;
            }
            if (!$this->isCapitalAssetAccount($line) && $voucherLooksCapital) {
                $acc = strtolower((string) ($line['account_name'] ?? '') . ' ' . (string) ($line['account_type'] ?? ''));
                if (strpos($acc, 'payable') !== false || strpos($acc, 'gst') !== false || strpos($acc, 'tax') !== false || strpos($acc, 'bank') !== false || strpos($acc, 'cash') !== false) {
                    continue;
                }
                if (strpos($acc, 'expense') !== false && strpos($acc, 'asset') === false) {
                    continue;
                }
            }
            $amount += $debit;
            if ($name === '') {
                $name = trim((string) ($line['description'] ?? ($line['line_narration'] ?? ($line['account_name'] ?? ''))));
            }
            if ($category === '') {
                $category = $this->categoryFromAccount((string) ($line['account_name'] ?? ''));
            }
        }

        if ($amount <= 0 && $voucherLooksCapital) {
            foreach ($lines as $line) {
                $debit = $this->money($line['debit'] ?? 0);
                if ($debit > 0 && $this->isCapitalAssetAccount($line)) {
                    $amount += $debit;
                }
            }
        }

        return array('amount' => round($amount, 2), 'name' => $name, 'category' => $category);
    }

    protected function isCapitalAssetAccount(array $line): bool
    {
        $hay = strtolower(trim(implode(' ', array(
            (string) ($line['account_name'] ?? ''),
            (string) ($line['account_code'] ?? ''),
            (string) ($line['account_type'] ?? ''),
        ))));
        if ($hay === '') {
            return false;
        }
        $block = array('payable', 'receivable', 'depreciation', 'expense', 'gst', 'tax', 'bank', 'cash', 'revenue', 'income', 'salary');
        foreach ($block as $b) {
            if (strpos($hay, $b) !== false && strpos($hay, 'fixed asset') === false) {
                return false;
            }
        }
        $needles = array('fixed asset', 'plant', 'machinery', 'furniture', 'vehicle', 'computer', 'ppe', 'capital work', 'building', 'equipment', 'intangible', 'cwip', 'fa001');
        foreach ($needles as $n) {
            if (strpos($hay, $n) !== false) {
                return true;
            }
        }
        return (string) ($line['account_type'] ?? '') === 'asset' && strpos($hay, 'asset') !== false;
    }

    protected function categoryFromAccount($accountName): string
    {
        $hay = strtolower((string) $accountName);
        if (strpos($hay, 'vehicle') !== false || strpos($hay, 'motor') !== false) {
            return 'Vehicles';
        }
        if (strpos($hay, 'computer') !== false || strpos($hay, 'it ') !== false || strpos($hay, 'laptop') !== false) {
            return 'IT Equipment';
        }
        if (strpos($hay, 'furniture') !== false) {
            return 'Furniture';
        }
        if (strpos($hay, 'building') !== false) {
            return 'Buildings';
        }
        return 'Plant & Machinery';
    }

    protected function normalizeDisposalMethod($method): string
    {
        $method = strtolower(trim(str_replace(array('-', ' '), '_', (string) $method)));
        $map = array(
            'sell' => 'Sale',
            'sale' => 'Sale',
            'scrap' => 'Scrap',
            'write_off' => 'Write-off',
            'writeoff' => 'Write-off',
            'donate' => 'Donation',
            'donation' => 'Donation',
            'return_to_vendor' => 'Return/other',
            'return' => 'Return/other',
            'recycle' => 'Return/other',
            'other' => 'Return/other',
        );
        return $map[$method] ?? (ucfirst(str_replace('_', ' ', $method)) ?: 'Return/other');
    }

    protected function findRegisterBySourceVoucher($companyId, $voucherId)
    {
        if (!$this->db->fieldExists('source_voucher_id', 'finance_assets_register')) {
            return null;
        }
        return $this->db->table('finance_assets_register')
            ->where('company_id', (int) $companyId)
            ->where('source_voucher_id', (int) $voucherId)
            ->where('deleted_at', null)
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
    }

    public function findRegisterByAmsAsset($companyId, $amsAssetId)
    {
        $amsAssetId = trim((string) $amsAssetId);
        if ($amsAssetId === '') {
            return null;
        }
        $builder = $this->db->table('finance_assets_register')->where('company_id', (int) $companyId)->where('deleted_at', null);
        $builder->groupStart();
        if ($this->db->fieldExists('ams_asset_id', 'finance_assets_register')) {
            $builder->where('ams_asset_id', $amsAssetId);
        }
        $builder->orWhere('asset_code', $amsAssetId);
        $builder->groupEnd();
        return $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
    }

    protected function findDisposalByAms($companyId, $amsDisposalId, $erpRequestId, $disposalNo)
    {
        $builder = $this->db->table('finance_assets_disposals')->where('company_id', (int) $companyId)->where('deleted_at', null);
        $builder->groupStart();
        $any = false;
        if ($amsDisposalId > 0 && $this->db->fieldExists('ams_disposal_id', 'finance_assets_disposals')) {
            $builder->where('ams_disposal_id', (int) $amsDisposalId);
            $any = true;
        }
        if ($erpRequestId > 0 && $this->db->fieldExists('erp_request_id', 'finance_assets_disposals')) {
            if ($any) {
                $builder->orWhere('erp_request_id', (int) $erpRequestId);
            } else {
                $builder->where('erp_request_id', (int) $erpRequestId);
                $any = true;
            }
        }
        if ($disposalNo !== '') {
            if ($any) {
                $builder->orWhere('disposal_no', $disposalNo);
            } else {
                $builder->where('disposal_no', $disposalNo);
                $any = true;
            }
        }
        $builder->groupEnd();
        if (!$any) {
            return null;
        }
        return $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
    }

    public function findPostedDisposalForErp($companyId, $erpRequestId, $amsDisposalId = 0)
    {
        if (!$this->db->tableExists('finance_assets_disposals')) {
            return null;
        }
        $builder = $this->db->table('finance_assets_disposals')
            ->where('company_id', (int) $companyId)
            ->where('deleted_at', null)
            ->whereIn('status', array('Posted', 'Disposed', 'posted', 'disposed'));
        $builder->groupStart();
        $any = false;
        if ((int) $amsDisposalId > 0 && $this->db->fieldExists('ams_disposal_id', 'finance_assets_disposals')) {
            $builder->where('ams_disposal_id', (int) $amsDisposalId);
            $any = true;
        }
        if ((int) $erpRequestId > 0 && $this->db->fieldExists('erp_request_id', 'finance_assets_disposals')) {
            if ($any) {
                $builder->orWhere('erp_request_id', (int) $erpRequestId);
            } else {
                $builder->where('erp_request_id', (int) $erpRequestId);
                $any = true;
            }
        }
        $builder->groupEnd();
        if (!$any) {
            return null;
        }
        return $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
    }

    protected function bumpGroup(array &$bucket, $key, array $row): void
    {
        $key = (string) $key;
        if (!isset($bucket[$key])) {
            $bucket[$key] = array(
                'key' => $key,
                'count' => 0,
                'original_cost' => 0,
                'net_book_value' => 0,
                'net_proceeds' => 0,
                'gain_loss' => 0,
            );
        }
        $bucket[$key]['count']++;
        $bucket[$key]['original_cost'] = round($bucket[$key]['original_cost'] + $this->money($row['original_cost'] ?? 0), 2);
        $bucket[$key]['net_book_value'] = round($bucket[$key]['net_book_value'] + $this->money($row['net_book_value'] ?? 0), 2);
        $bucket[$key]['net_proceeds'] = round($bucket[$key]['net_proceeds'] + $this->money($row['net_proceeds'] ?? 0), 2);
        $bucket[$key]['gain_loss'] = round($bucket[$key]['gain_loss'] + $this->money($row['gain_loss'] ?? 0), 2);
    }

    protected function ensureTableColumns($table, array $columns): void
    {
        if (!$this->db->tableExists($table)) {
            return;
        }
        foreach ($columns as $name => $definition) {
            if (!$this->db->fieldExists($name, $table)) {
                try {
                    $this->db->query('ALTER TABLE `' . $table . '` ADD COLUMN `' . $name . '` ' . $definition);
                } catch (\Throwable $e) {
                    log_message('error', 'Finance asset lifecycle column ' . $table . '.' . $name . ' failed: ' . $e->getMessage());
                }
            }
        }
    }

    protected function filterColumns($table, array $data): array
    {
        if (!$this->db->tableExists($table)) {
            return array();
        }
        $fields = $this->db->getFieldNames($table);
        $out = array();
        foreach ($data as $key => $value) {
            if (in_array($key, $fields, true)) {
                $out[$key] = $value;
            }
        }
        return $out;
    }

    protected function money($value): float
    {
        return round((float) preg_replace('/[^0-9.\-]/', '', (string) $value), 2);
    }
}
