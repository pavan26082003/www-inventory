<?php

namespace App\Services\finance;

use Config\Finance_Database;

/**
 * Finance AP Purchase Order register: local ownership OR procurement mirror.
 * PHP 7.4.33 compatible.
 */
class FinanceApPurchaseOrderService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    /**
     * Ensure finance_ap_purchase_orders exists (additive CREATE IF NOT EXISTS).
     * Also upgrades legacy tables missing ownership / source columns.
     *
     * @return bool
     */
    public function ensureTable()
    {
        try {
            $this->db->query("CREATE TABLE IF NOT EXISTS `finance_ap_purchase_orders` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `company_id` int unsigned NOT NULL,
                `branch_id` int unsigned DEFAULT NULL,
                `po_number` varchar(60) NOT NULL,
                `vendor_id` int unsigned DEFAULT NULL,
                `vendor_name` varchar(180) NOT NULL DEFAULT '',
                `order_date` date DEFAULT NULL,
                `expected_date` date DEFAULT NULL,
                `items_summary` varchar(500) DEFAULT NULL,
                `quantity_total` decimal(15,4) NOT NULL DEFAULT '0.0000',
                `subtotal_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
                `tax_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
                `total_amount` decimal(15,2) NOT NULL DEFAULT '0.00',
                `linked_invoice_no` varchar(60) DEFAULT NULL,
                `approval_status` varchar(40) NOT NULL DEFAULT 'Draft',
                `po_status` varchar(40) NOT NULL DEFAULT 'Draft',
                `priority` varchar(20) NOT NULL DEFAULT 'Normal',
                `notes` text,
                `source_module` varchar(40) NOT NULL DEFAULT 'finance',
                `source_record_id` bigint unsigned DEFAULT NULL,
                `source_reference_no` varchar(80) DEFAULT NULL,
                `erp_request_no` varchar(80) DEFAULT NULL,
                `correlation_id` varchar(80) DEFAULT NULL,
                `ownership_mode` varchar(40) NOT NULL DEFAULT 'finance_local',
                `created_at` datetime DEFAULT NULL,
                `updated_at` datetime DEFAULT NULL,
                `deleted_at` datetime DEFAULT NULL,
                `created_by` int unsigned DEFAULT NULL,
                `updated_by` int unsigned DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_ap_po_company_number` (`company_id`,`po_number`),
                KEY `idx_ap_po_source` (`company_id`,`source_module`,`source_record_id`),
                KEY `idx_ap_po_vendor` (`company_id`,`vendor_name`),
                KEY `idx_ap_po_deleted` (`company_id`,`deleted_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $this->ensureOwnershipColumns();
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'finance_ap_purchase_orders ensure failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Additive ALTER for tables created before hybrid ownership columns existed.
     *
     * @return void
     */
    protected function ensureOwnershipColumns()
    {
        $columns = array(
            'source_module' => "ALTER TABLE `finance_ap_purchase_orders` ADD COLUMN `source_module` varchar(40) NOT NULL DEFAULT 'finance' AFTER `notes`",
            'source_record_id' => "ALTER TABLE `finance_ap_purchase_orders` ADD COLUMN `source_record_id` bigint unsigned DEFAULT NULL AFTER `source_module`",
            'source_reference_no' => "ALTER TABLE `finance_ap_purchase_orders` ADD COLUMN `source_reference_no` varchar(80) DEFAULT NULL AFTER `source_record_id`",
            'erp_request_no' => "ALTER TABLE `finance_ap_purchase_orders` ADD COLUMN `erp_request_no` varchar(80) DEFAULT NULL AFTER `source_reference_no`",
            'correlation_id' => "ALTER TABLE `finance_ap_purchase_orders` ADD COLUMN `correlation_id` varchar(80) DEFAULT NULL AFTER `erp_request_no`",
            'ownership_mode' => "ALTER TABLE `finance_ap_purchase_orders` ADD COLUMN `ownership_mode` varchar(40) NOT NULL DEFAULT 'finance_local' AFTER `correlation_id`",
        );

        foreach ($columns as $name => $sql) {
            if ($this->hasColumn('finance_ap_purchase_orders', $name)) {
                continue;
            }
            try {
                $this->db->query($sql);
            } catch (\Throwable $e) {
                log_message('error', 'finance_ap_purchase_orders column ' . $name . ' add failed: ' . $e->getMessage());
            }
        }

        try {
            if (!$this->hasIndex('finance_ap_purchase_orders', 'idx_ap_po_source')) {
                $this->db->query('ALTER TABLE `finance_ap_purchase_orders` ADD KEY `idx_ap_po_source` (`company_id`,`source_module`,`source_record_id`)');
            }
        } catch (\Throwable $e) {
            // ignore duplicate index races
        }
    }

    /**
     * Pull recently finance-approved / generated Procurement POs into the Finance mirror.
     * Idempotent upsert — does not duplicate by source_record_id / po_number.
     *
     * @param int $companyId finance company id (usually = brand_id)
     * @param int $userId
     * @param int $brandId ERP/Procurement brand override
     * @param int $limit
     * @return array<string,mixed>
     */
    public function backfillRecentApprovedFromProcurement($companyId, $userId = 0, $brandId = 0, $limit = 50)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        $brandId = (int) $brandId > 0 ? (int) $brandId : $companyId;
        $limit = max(1, min(100, (int) $limit));

        if ($companyId <= 0 || $brandId <= 0) {
            return array('success' => false, 'synced' => 0, 'message' => 'Company/brand required.');
        }
        if (!$this->ensureTable()) {
            return array('success' => false, 'synced' => 0, 'message' => 'Unable to ensure PO table.');
        }

        try {
            $procDb = $this->procurementDb();
        } catch (\Throwable $e) {
            return array('success' => false, 'synced' => 0, 'message' => 'Procurement DB unavailable: ' . $e->getMessage());
        }

        if (!$procDb->tableExists('proc_pm_purchase_orders')) {
            return array('success' => false, 'synced' => 0, 'message' => 'Procurement PO table missing.');
        }

        try {
            $builder = $procDb->table('proc_pm_purchase_orders po')
                ->select('po.id, po.brand_id, po.branch_id, po.po_no, po.po_date, po.expected_delivery_date,
                    po.subtotal_amount, po.tax_amount, po.total_amount, po.po_status, po.updated_at,
                    po.vendor_id, v.vendor_name, v.legal_entity_name, fh.finance_status, sr.request_no')
                ->join('proc_vendors v', 'v.id = po.vendor_id', 'left')
                ->join('proc_pm_finance_handoffs fh', 'fh.id = po.finance_handoff_id', 'left')
                ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
                ->where('po.brand_id', $brandId)
                ->groupStart()
                    ->whereIn('fh.finance_status', array('approved', 'manual_approved', 'procurement_approved'))
                    ->orWhereIn('po.po_status', array(
                        'generated',
                        'sent_to_vendor',
                        'vendor_accepted',
                        'accepted',
                        'goods_received',
                        'partially_received',
                        'invoice_requested',
                        'sent_to_finance',
                        'invoice_payment_approved',
                        'invoice_paid',
                        'closed',
                        'completed',
                    ))
                ->groupEnd()
                ->orderBy('po.updated_at', 'DESC')
                ->orderBy('po.id', 'DESC')
                ->limit($limit);

            $rows = $builder->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Procurement PO backfill query failed: ' . $e->getMessage());
            return array('success' => false, 'synced' => 0, 'message' => $e->getMessage());
        }

        $synced = 0;
        $failed = 0;
        $mirrored = array();
        foreach ($rows as $row) {
            $poId = (int) ($row['id'] ?? 0);
            $payload = array(
                'po_id' => $poId,
                'purchase_order_id' => $poId,
                'source_record_id' => $poId,
                'po_number' => (string) ($row['po_no'] ?? ''),
                'vendor_id' => (int) ($row['vendor_id'] ?? 0),
                'vendor_name' => trim((string) ($row['legal_entity_name'] ?? ($row['vendor_name'] ?? 'Vendor'))),
                'order_date' => (string) ($row['po_date'] ?? ''),
                'expected_date' => (string) ($row['expected_delivery_date'] ?? ''),
                'subtotal_amount' => (float) ($row['subtotal_amount'] ?? 0),
                'tax_amount' => (float) ($row['tax_amount'] ?? 0),
                'total_amount' => (float) ($row['total_amount'] ?? 0),
                'branch_id' => (int) ($row['branch_id'] ?? 0),
                'approval_status' => $this->mapFinanceApprovalLabel((string) ($row['finance_status'] ?? '')),
                'po_status' => $this->mapFinancePoStatus((string) ($row['po_status'] ?? '')),
                'priority' => 'Normal',
                'items_summary' => '',
                'quantity_total' => 0,
                'erp_request_no' => (string) ($row['request_no'] ?? ''),
                'notes' => 'Backfilled from Procurement approved/generated PO',
            );
            $lineInfo = $this->lineItemTotals($procDb, $poId);
            $payload['items_summary'] = $lineInfo['summary'];
            $payload['quantity_total'] = $lineInfo['quantity'];

            $result = $this->mirrorFromProcurement($companyId, $userId, $payload);
            if (!empty($result['success'])) {
                $synced++;
                $mirrored[] = array(
                    'po_number' => $payload['po_number'],
                    'action' => (string) ($result['action'] ?? 'upserted'),
                );
            } else {
                $failed++;
            }
        }

        return array(
            'success' => true,
            'synced' => $synced,
            'failed' => $failed,
            'scanned' => count($rows),
            'mirrored' => $mirrored,
            'message' => $synced > 0
                ? ('Mirrored ' . $synced . ' Procurement PO(s) into Finance.')
                : 'No new Procurement POs to mirror.',
        );
    }

    /**
     * @return \CodeIgniter\Database\BaseConnection
     */
    protected function procurementDb()
    {
        $cfg = new \Config\Procurement_Database();
        return \Config\Database::connect($cfg->procurement, false);
    }

    /**
     * @param string $financeStatus
     * @return string
     */
    protected function mapFinanceApprovalLabel($financeStatus)
    {
        $financeStatus = strtolower(trim((string) $financeStatus));
        if (in_array($financeStatus, array('approved', 'manual_approved', 'procurement_approved'), true)) {
            return 'Approved';
        }
        if ($financeStatus === 'rejected') {
            return 'Rejected';
        }
        if ($financeStatus === '' || $financeStatus === 'pending') {
            return 'Approved';
        }
        return 'Pending Approval';
    }

    /**
     * @param string $poStatus
     * @return string
     */
    protected function mapFinancePoStatus($poStatus)
    {
        $poStatus = strtolower(trim((string) $poStatus));
        if (in_array($poStatus, array('invoice_paid', 'closed', 'completed', 'cancelled'), true)) {
            return $poStatus === 'cancelled' ? 'Cancelled' : 'Closed';
        }
        if (in_array($poStatus, array('generated', 'sent_to_vendor', 'vendor_accepted', 'accepted', 'goods_received', 'partially_received', 'invoice_requested', 'sent_to_finance', 'invoice_payment_approved'), true)) {
            return in_array($poStatus, array('generated', 'sent_to_vendor'), true) ? 'Open' : 'Approved';
        }
        return $poStatus !== '' ? ucwords(str_replace('_', ' ', $poStatus)) : 'Open';
    }

    /**
     * @param \CodeIgniter\Database\BaseConnection $procDb
     * @param int $poId
     * @return array{summary:string,quantity:float}
     */
    protected function lineItemTotals($procDb, $poId)
    {
        $out = array('summary' => '', 'quantity' => 0.0);
        $poId = (int) $poId;
        if ($poId <= 0 || !$procDb->tableExists('proc_pm_purchase_order_items')) {
            return $out;
        }
        try {
            $items = $procDb->table('proc_pm_purchase_order_items')
                ->select('item_name, ordered_qty')
                ->where('po_id', $poId)
                ->orderBy('line_no', 'ASC')
                ->get()
                ->getResultArray();
            $names = array();
            $qty = 0.0;
            foreach ($items as $item) {
                $name = trim((string) ($item['item_name'] ?? ''));
                if ($name !== '' && count($names) < 5) {
                    $names[] = $name;
                }
                $qty += (float) ($item['ordered_qty'] ?? 0);
            }
            $out['summary'] = substr(implode(', ', $names), 0, 500);
            $out['quantity'] = round($qty, 4);
        } catch (\Throwable $e) {
            // keep defaults
        }
        return $out;
    }

    /**
     * @param \CodeIgniter\Database\BaseConnection $procDb
     * @param int $poId
     * @return string
     */
    protected function itemsSummary($procDb, $poId)
    {
        return $this->lineItemTotals($procDb, $poId)['summary'];
    }

    /**
     * @param string $table
     * @param string $column
     * @return bool
     */
    protected function hasColumn($table, $column)
    {
        try {
            $fields = $this->db->getFieldNames($table);
            return in_array($column, $fields, true);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param string $table
     * @param string $indexName
     * @return bool
     */
    protected function hasIndex($table, $indexName)
    {
        try {
            $rows = $this->db->query('SHOW INDEX FROM `' . str_replace('`', '', $table) . '`')->getResultArray();
            foreach ($rows as $row) {
                if (strcasecmp((string) ($row['Key_name'] ?? ''), $indexName) === 0) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            return false;
        }
        return false;
    }

    /**
     * Upsert a Procurement-owned PO mirror (read-only in Finance UI).
     * Idempotent on company_id + source_module + source_record_id (fallback: po_number).
     *
     * @param int $companyId
     * @param int $userId
     * @param array $payload
     * @return array<string,mixed>
     */
    public function mirrorFromProcurement($companyId, $userId, array $payload)
    {
        $companyId = (int) $companyId;
        $userId = (int) $userId;
        if ($companyId <= 0) {
            return array('success' => false, 'message' => 'Company required.');
        }
        if (!$this->ensureTable()) {
            return array('success' => false, 'message' => 'Unable to ensure PO table.');
        }

        $sourceRecordId = (int) ($payload['po_id']
            ?? $payload['purchase_order_id']
            ?? $payload['source_record_id']
            ?? $payload['reference_id']
            ?? 0);
        $poNumber = trim((string) ($payload['po_number']
            ?? $payload['purchase_order_no']
            ?? $payload['source_reference_no']
            ?? $payload['reference_no']
            ?? ''));
        if ($poNumber === '' && $sourceRecordId > 0) {
            $poNumber = 'PO-' . $sourceRecordId;
        }
        if ($poNumber === '') {
            return array('success' => false, 'message' => 'PO number required for mirror.');
        }

        $now = date('Y-m-d H:i:s');
        $vendorName = trim((string) ($payload['vendor_name'] ?? $payload['party_name'] ?? $payload['supplier_name'] ?? ''));
        $total = (float) ($payload['total_amount'] ?? $payload['amount'] ?? $payload['po_total_amount'] ?? 0);
        $subtotal = (float) ($payload['subtotal_amount'] ?? $payload['subtotal'] ?? $total);
        $tax = (float) ($payload['tax_amount'] ?? $payload['tax'] ?? 0);
        $approval = trim((string) ($payload['approval_status'] ?? $payload['finance_approval_status'] ?? 'Approved'));
        if ($approval === '') {
            $approval = 'Approved';
        }
        $poStatus = trim((string) ($payload['po_status'] ?? $payload['status'] ?? 'Open'));
        if ($poStatus === '') {
            $poStatus = 'Open';
        }

        $row = array(
            'company_id' => $companyId,
            'branch_id' => (int) ($payload['branch_id'] ?? 0) ?: null,
            'po_number' => $poNumber,
            'vendor_id' => (int) ($payload['vendor_id'] ?? 0) ?: null,
            'vendor_name' => $vendorName !== '' ? $vendorName : 'Vendor',
            'order_date' => $this->safeDate($payload['order_date'] ?? $payload['po_date'] ?? date('Y-m-d')),
            'expected_date' => $this->safeDate($payload['expected_date'] ?? $payload['delivery_date'] ?? null),
            'items_summary' => substr(trim((string) ($payload['items_summary'] ?? $payload['narration'] ?? $payload['description'] ?? '')), 0, 500),
            'quantity_total' => (float) ($payload['quantity_total'] ?? $payload['quantity'] ?? 0),
            'subtotal_amount' => $subtotal,
            'tax_amount' => $tax,
            'total_amount' => $total > 0 ? $total : max(0, $subtotal + $tax),
            'linked_invoice_no' => trim((string) ($payload['linked_invoice_no'] ?? $payload['invoice_number'] ?? '')) ?: null,
            'approval_status' => $approval,
            'po_status' => $poStatus,
            'priority' => trim((string) ($payload['priority'] ?? 'Normal')) ?: 'Normal',
            'notes' => trim((string) ($payload['notes'] ?? 'Mirrored from Procurement PO')),
            'source_module' => 'procurement',
            'source_record_id' => $sourceRecordId > 0 ? $sourceRecordId : null,
            'source_reference_no' => $poNumber,
            'erp_request_no' => trim((string) ($payload['erp_request_no'] ?? $payload['request_no'] ?? $payload['tracking_request_no'] ?? '')) ?: null,
            'correlation_id' => trim((string) ($payload['correlation_id'] ?? $payload['request_key'] ?? '')) ?: null,
            'ownership_mode' => 'procurement_mirror',
            'updated_at' => $now,
            'updated_by' => $userId > 0 ? $userId : null,
        );

        $existing = $this->findExisting($companyId, $sourceRecordId, $poNumber);
        if (!empty($existing['id'])) {
            $this->db->table('finance_ap_purchase_orders')
                ->where('id', (int) $existing['id'])
                ->where('company_id', $companyId)
                ->update($row);
            return array(
                'success' => true,
                'action' => 'updated',
                'id' => (int) $existing['id'],
                'po_number' => $poNumber,
                'ownership_mode' => 'procurement_mirror',
            );
        }

        $row['created_at'] = $now;
        $row['created_by'] = $userId > 0 ? $userId : null;
        $this->db->table('finance_ap_purchase_orders')->insert($row);
        $id = (int) $this->db->insertID();

        return array(
            'success' => true,
            'action' => 'inserted',
            'id' => $id,
            'po_number' => $poNumber,
            'ownership_mode' => 'procurement_mirror',
        );
    }

    /**
     * Mirror from a bridge envelope (procurement PO logistics events).
     *
     * @param int $companyId
     * @param int $userId
     * @param array $bridge
     * @param array $payload
     * @return array<string,mixed>
     */
    public function mirrorFromEnvelope($companyId, $userId, array $bridge, array $payload)
    {
        $merged = array_merge($payload, array(
            'po_id' => (int) ($payload['po_id'] ?? $payload['purchase_order_id'] ?? $bridge['reference_id'] ?? 0),
            'source_record_id' => (int) ($payload['po_id'] ?? $payload['purchase_order_id'] ?? $bridge['reference_id'] ?? 0),
            'erp_request_no' => (string) ($payload['request_no'] ?? $payload['tracking_request_no'] ?? ''),
            'correlation_id' => (string) ($bridge['request_key'] ?? $payload['correlation_id'] ?? ''),
            'branch_id' => (int) ($payload['branch_id'] ?? $bridge['branch_id'] ?? 0),
        ));
        return $this->mirrorFromProcurement($companyId, $userId, $merged);
    }

    /**
     * True when this request should update the Finance PO mirror (even if inbox is skipped).
     *
     * @param string $requestKey
     * @param string $requestType
     * @return bool
     */
    public function isPoMirrorEvent($requestKey, $requestType = '')
    {
        $requestKey = strtolower(trim((string) $requestKey));
        $requestType = strtolower(trim((string) $requestType));
        $keys = array(
            'procurement.purchase_order.vendor_accepted',
            'procurement.po.generated',
            'procurement.finance_approval.approved',
            'procurement.purchase_order.finance_approved',
            'procurement_purchase_order_finance_handoff',
        );
        if (in_array($requestKey, $keys, true)) {
            return true;
        }
        if (strpos($requestKey, 'purchase_order') !== false && strpos($requestKey, 'procurement') !== false) {
            return true;
        }
        $types = array(
            'procurement_purchase_order',
            'purchase_order',
            'po_finance_mirror',
            'procurement_finance_approval',
        );
        return in_array($requestType, $types, true);
    }

    /**
     * @return array|null
     */
    protected function findExisting($companyId, $sourceRecordId, $poNumber)
    {
        if ($sourceRecordId > 0) {
            $row = $this->db->table('finance_ap_purchase_orders')
                ->where('company_id', (int) $companyId)
                ->where('source_module', 'procurement')
                ->where('source_record_id', (int) $sourceRecordId)
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if (!empty($row)) {
                return $row;
            }
        }

        $row = $this->db->table('finance_ap_purchase_orders')
            ->where('company_id', (int) $companyId)
            ->where('po_number', (string) $poNumber)
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    /**
     * @param mixed $value
     * @return string|null
     */
    protected function safeDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return null;
        }
        return date('Y-m-d', $ts);
    }
}
