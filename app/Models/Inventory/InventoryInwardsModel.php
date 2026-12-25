<?php
namespace App\Models\Inventory;

use RuntimeException;

/** Inwards V2. The receipt stores expected/observed quantities; StockControl owns stock accounting. */
class InventoryInwardsModel extends InventoryStockControlModel
{
    private function scope(array $context): array
    {
        $brand = trim((string) ($context['canonical_brand_id'] ?? ''));
        $branch = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $stockBrand = $this->scopeBrand($context);
        $user = (int) ($context['user_id'] ?? 0);
        if ($brand === '' || $branch === '' || $this->brandMissing($stockBrand) || $user <= 0 || empty($context['can_access'])) {
            throw new RuntimeException('Verified Factor Inventory company/branch access is required.');
        }
        return array($brand, $branch, $stockBrand, $user);
    }

    private function isManager(array $context): bool
    {
        $p = (array) ($context['permissions'] ?? array());
        return in_array('inventory.*', $p, true) || in_array('inventory.inwards.manage', $p, true);
    }

    /** Operators can inspect an available receipt, but cannot modify it until a successful claim. */
    private function row(array $context, int $id): array
    {
        list($brand, $branch, $stockBrand, $user) = $this->scope($context);
        $row = $this->fetchOne('SELECT * FROM inventory_inward_receipts WHERE id=? AND brand_id=? AND branch_id=? LIMIT 1', array($id, $brand, $branch));
        if (!$row) throw new RuntimeException('Inward not found within your authorized branch.');
        $mine = (int) ($row['assigned_user_id'] ?? 0) === $user;
        $available = empty($row['assigned_user_id']) && (string) ($row['work_state'] ?? '') === 'available'
            && in_array((string) $row['status'], array('draft','receiving'), true);
        if (!$this->isManager($context) && !$mine && !$available) {
            throw new RuntimeException('This receipt is assigned to another operator or is no longer available.');
        }
        return $row;
    }

    private function assertReceivingOwner(array $context, array $receipt): void
    {
        $permissions = (array) ($context['permissions'] ?? array());
        if (in_array('inventory.*', $permissions, true) || in_array('inventory.inwards.manage', $permissions, true)) {
            throw new RuntimeException('Managers review receiving. An operator claims, records, and submits the receipt.');
        }
        list($brand, $branch, $stockBrand, $user) = $this->scope($context);
        if ((int) ($receipt['assigned_user_id'] ?? 0) !== $user
            || !in_array((string) ($receipt['work_state'] ?? ''), array('in_progress','needs_correction'), true)) {
            throw new RuntimeException('Claim this task first. Only its current operator may record receiving until it is submitted.');
        }
    }

    private function assertEligibleOperator(array $context): void
    {
        list($brand, $branch, $stockBrand, $user) = $this->scope($context);
        $permissions = (array) ($context['permissions'] ?? array());
        if (in_array('inventory.*', $permissions, true) || in_array('inventory.inwards.manage', $permissions, true)) {
            throw new RuntimeException('Managers review receiving. An operator claims, records, and submits the receipt.');
        }
        if (!in_array('inventory.inwards.execute', $permissions, true)) {
            throw new RuntimeException('Inwards execution permission is required to claim receiving work.');
        }
        if (!$this->fetchOne(
            "SELECT e.id FROM inventory_employees e WHERE e.brand_id=? AND e.branch_id=? AND e.factor_user_id=? AND e.access_status='active' AND e.status='active'
                AND EXISTS (SELECT 1 FROM inventory_employee_roles er WHERE er.employee_id=e.id AND er.brand_id=e.brand_id AND er.branch_id=e.branch_id
                 AND er.status='active' AND er.role_key IN ('inventory_operator','inwards_employee','store_keeper','inv_operator')) LIMIT 1",
            array($brand, $branch, $user))) {
            throw new RuntimeException('Only an active, Factor-linked Inventory operator in this branch may claim this task.');
        }
    }

    private function taskEvent(array $context, int $receiptId, string $action, string $from, string $to, ?int $fromUser, ?int $toUser, string $reason = ''): void
    {
        list($brand, $branch, $stockBrand, $actor) = $this->scope($context);
        if (!$this->insertRow('inventory_inward_task_events', array(
            'brand_id'=>$brand, 'branch_id'=>$branch, 'receipt_id'=>$receiptId,
            'action'=>$action, 'from_state'=>$from, 'to_state'=>$to,
            'from_user_id'=>$fromUser, 'to_user_id'=>$toUser,
            'actor_user_id'=>$actor, 'reason'=>substr($reason, 0, 500), 'created_at'=>$this->now()
        ))) throw new RuntimeException('Could not record the receiving task audit event.');
    }

    private function withLock(int $id, callable $fn)
    {
        $key = 'inventory-inwards-' . $id;
        $locked = $this->fetchOne('SELECT GET_LOCK(?, 8) AS acquired', array($key));
        if ((int) ($locked['acquired'] ?? 0) !== 1) throw new RuntimeException('This receipt is being updated by another user. Please retry.');
        try { return $fn(); }
        finally { $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($key)); }
    }

    /**
     * Posting runs are immutable snapshots. Each partial receipt posts only the
     * accepted quantity that has not already reached the stock ledger.
     * Pending runs are retried with their original key instead of re-posting.
     */
    private function postingRuns(array $context, int $receiptId): array
    {
        list($brand, $branch) = $this->scope($context);
        return $this->fetchAll(
            'SELECT * FROM inventory_inward_posting_runs WHERE receipt_id=? AND brand_id=? AND branch_id=? ORDER BY id ASC',
            array($receiptId, $brand, $branch)
        );
    }

    private function postedQuantities(array $runs): array
    {
        $totals = array();
        foreach ($runs as $run) {
            if ((string) $run['status'] !== 'posted') continue;
            $items = json_decode((string) $run['items_json'], true);
            if (!is_array($items)) throw new RuntimeException('Receipt posting history is invalid. Contact Inventory administrator.');
            foreach ($items as $item) {
                $lineId = (int) ($item['line_id'] ?? 0);
                $qty = (float) ($item['quantity'] ?? 0);
                if ($lineId <= 0 || $qty <= 0) throw new RuntimeException('Receipt posting history contains invalid quantities.');
                $totals[$lineId] = ($totals[$lineId] ?? 0.0) + $qty;
            }
        }
        return $totals;
    }

    private function pendingRun(array $runs): array
    {
        foreach ($runs as $run) {
            if ((string) $run['status'] === 'pending') return $run;
        }
        return array();
    }

    /**
     * A posted receipt is not posted again. If an older PHP 7.4 write stored a
     * blank ledger branch while the voucher kept the canonical branch, copy
     * that branch onto the existing ledger and balance rows. Quantities stay
     * unchanged, and a balance that already uses the canonical branch is left
     * alone so two balances are never merged.
     *
     * @param array<string,mixed> $receipt
     */
    private function alignReceiptLedgerBranches(array $context, array $receipt): void
    {
        list($brand, $branch) = $this->scope($context);
        $ids = array();
        $voucherId = (int) ($receipt['stock_voucher_id'] ?? 0);
        if ($voucherId > 0) {
            $ids[$voucherId] = $voucherId;
        }
        $receiptId = (int) ($receipt['id'] ?? 0);
        if ($receiptId > 0) {
            foreach ($this->postingRuns($context, $receiptId) as $run) {
                $runVoucherId = (int) ($run['stock_voucher_id'] ?? 0);
                if ($runVoucherId > 0 && (string) ($run['status'] ?? '') === 'posted') {
                    $ids[$runVoucherId] = $runVoucherId;
                }
            }
            $linked = $this->fetchAll(
                "SELECT id FROM inventory_stock_vouchers
                 WHERE brand_id = ? AND reference_type = 'inventory_inward' AND reference_id = ?
                   AND voucher_type = 'stock_in' AND status = 'posted'",
                array($brand, $receiptId)
            );
            foreach ($linked as $voucher) {
                $linkedId = (int) ($voucher['id'] ?? 0);
                if ($linkedId > 0) {
                    $ids[$linkedId] = $linkedId;
                }
            }
        }
        foreach ($ids as $id) {
            $this->alignPostedStockBranch($brand, $branch, $id);
        }
    }

    private function assertLedgerCoversPostedRuns(array $context, int $receiptId, string $brand, string $branch): void
    {
        $branch = \App\Services\ERP\FactorBranchId::normalize($branch);
        if ($branch === '') {
            throw new RuntimeException('Stock confirmation requires a canonical branch id.');
        }
        foreach ($this->postingRuns($context, $receiptId) as $run) {
            if ((string) ($run['status'] ?? '') !== 'posted') {
                continue;
            }
            $voucherId = (int) ($run['stock_voucher_id'] ?? 0);
            if ($voucherId <= 0) {
                throw new RuntimeException('A posted receiving run has no stock voucher. No additional stock was posted.');
            }
            $expected = $this->fetchOne(
                "SELECT COALESCE(SUM(quantity), 0) AS qty
                 FROM inventory_stock_voucher_items
                 WHERE voucher_id = ?",
                array($voucherId)
            );
            $sum = $this->fetchOne(
                "SELECT COALESCE(SUM(quantity_in), 0) AS qty
                 FROM inventory_stock_ledger
                 WHERE brand_id = ? AND voucher_id = ? AND branch_id = ?
                   AND reference_type = 'inventory_inward' AND reference_id = ?",
                array($brand, $voucherId, $branch, $receiptId)
            );
            if ((float) ($expected['qty'] ?? 0) <= 0.00001
                || (float) ($sum['qty'] ?? 0) + 0.00001 < (float) ($expected['qty'] ?? 0)) {
                throw new RuntimeException('Accepted stock is not yet visible on this branch ledger. The receipt was not marked completed.');
            }
        }
    }

    private function alignPostedStockBranch(string $brand, string $branch, int $voucherId): void
    {
        $branch = \App\Services\ERP\FactorBranchId::normalize($branch);
        if ($branch === '' || $voucherId <= 0) {
            return;
        }
        $voucher = $this->fetchOne(
            "SELECT id, branch_id FROM inventory_stock_vouchers
             WHERE id = ? AND brand_id = ? AND voucher_type = 'stock_in' AND status = 'posted' LIMIT 1",
            array($voucherId, $brand)
        );
        if (!$voucher) {
            return;
        }
        $voucherBranch = \App\Services\ERP\FactorBranchId::normalize($voucher['branch_id'] ?? '');
        if ($voucherBranch === '' || $voucherBranch !== $branch) {
            return;
        }
        $ledgerRows = $this->fetchAll(
            "SELECT id, warehouse_id, location_id, item_id, batch_id, serial_id
             FROM inventory_stock_ledger
             WHERE voucher_id = ? AND brand_id = ? AND (branch_id IS NULL OR TRIM(branch_id) = '')",
            array($voucherId, $brand)
        );
        foreach ($ledgerRows as $row) {
            $updated = $this->updateRows('inventory_stock_ledger', array('branch_id' => $voucherBranch), array(
                'id' => (int) $row['id'],
                'brand_id' => $brand,
            ));
            if (!$updated) {
                throw new RuntimeException('Existing stock ledger branch could not be aligned.');
            }
            $this->claimNullBalance($brand, $voucherBranch, $row);
        }
    }

    /**
     * @param array<string,mixed> $row
     */
    private function claimNullBalance(string $brand, string $branch, array $row): void
    {
        $warehouseId = (int) ($row['warehouse_id'] ?? 0);
        $locationId = (int) ($row['location_id'] ?? 0);
        $itemId = (int) ($row['item_id'] ?? 0);
        $batchId = (int) ($row['batch_id'] ?? 0);
        $serialId = (int) ($row['serial_id'] ?? 0);
        if ($warehouseId <= 0 || $itemId <= 0) {
            return;
        }
        $existing = $this->fetchOne(
            "SELECT id FROM inventory_stock_balances
             WHERE brand_id = ? AND branch_id = ? AND warehouse_id = ? AND item_id = ?
               AND COALESCE(location_id, 0) = ? AND COALESCE(batch_id, 0) = ? AND COALESCE(serial_id, 0) = ?
               AND status = 'active' LIMIT 1",
            array($brand, $branch, $warehouseId, $itemId, $locationId, $batchId, $serialId)
        );
        if ($existing) {
            return;
        }
        $blank = $this->fetchAll(
            "SELECT id FROM inventory_stock_balances
             WHERE brand_id = ? AND warehouse_id = ? AND item_id = ?
               AND COALESCE(location_id, 0) = ? AND COALESCE(batch_id, 0) = ? AND COALESCE(serial_id, 0) = ?
               AND (branch_id IS NULL OR TRIM(branch_id) = '') AND status = 'active'",
            array($brand, $warehouseId, $itemId, $locationId, $batchId, $serialId)
        );
        if (count($blank) !== 1) {
            return;
        }
        $updated = $this->updateRows('inventory_stock_balances', array(
            'branch_id' => $branch,
            'updated_at' => $this->now(),
        ), array('id' => (int) $blank[0]['id'], 'brand_id' => $brand));
        if (!$updated) {
            throw new RuntimeException('Existing stock balance branch could not be aligned.');
        }
    }

    /** Legacy single-post receipts may need one-time status recovery after a timeout. */
    private function legacyVoucher(array $context, int $receiptId, array $runs): array
    {
        if ($runs) return array();
        return $this->fetchOne(
            "SELECT id, voucher_no, posted_by_user_id, posted_at FROM inventory_stock_vouchers WHERE brand_id=? AND reference_type='inventory_inward' AND reference_id=? AND voucher_type='stock_in' AND status='posted' ORDER BY id DESC LIMIT 1",
            array($this->scopeBrand($context), $receiptId)
        );
    }

    private function assertEditablePostingState(array $context, int $receiptId, array $runs): void
    {
        if ($this->pendingRun($runs)) {
            throw new RuntimeException('Receipt confirmation needs synchronization. Ask an Inwards Manager to retry Confirm Receipt before editing.');
        }
        if ($this->legacyVoucher($context, $receiptId, $runs)) {
            throw new RuntimeException('Stock was posted by the earlier receiving workflow. Retry Confirm Receipt to finish status synchronization; changes are blocked.');
        }
    }


    private function identitySchemaReady(): bool
    {
        try {
            $row = $this->fetchOne("SHOW COLUMNS FROM inventory_inward_receipt_lines LIKE 'scan_identifier_id'");
            return !empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function requireIdentitySchema(): void
    {
        if (!$this->identitySchemaReady()) {
            throw new RuntimeException('Apply the Inwards barcode/QR Phase 2 SQL migration before using scan receiving.');
        }
    }

    private function batchSchemaReady(): bool
    {
        try {
            $row = $this->fetchOne("SHOW TABLES LIKE 'inventory_inward_batch_captures'");
            return !empty($row);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function requireBatchSchema(): void
    {
        if (!$this->batchSchemaReady()) {
            throw new RuntimeException('Apply the Inwards Batch/Lot Phase 3 SQL migration before receiving batch-tracked stock.');
        }
    }

    private function postedBatchCaptureQuantities(array $runs): array
    {
        $totals = array();
        foreach ($runs as $run) {
            if ((string) ($run['status'] ?? '') !== 'posted') continue;
            $items = json_decode((string) ($run['items_json'] ?? ''), true);
            if (!is_array($items)) continue;
            foreach ($items as $item) {
                $captureId = (int) ($item['batch_capture_id'] ?? 0);
                if ($captureId <= 0) continue;
                $totals[$captureId] = ($totals[$captureId] ?? 0.0) + (float) ($item['quantity'] ?? 0);
            }
        }
        return $totals;
    }

    private function batchCaptures(string $stockBrand, string $brand, int $receiptId, int $lineId, int $itemId, array $runs = array()): array
    {
        if (!$this->batchSchemaReady()) return array();
        $rows = $this->fetchAll(
            "SELECT c.*, b.batch_no, b.manufacturing_date, b.expiry_date, b.warranty_months, b.status AS batch_status,
                    loc.location_code, loc.location_name,
                    x.id AS identifier_id_resolved, x.identifier_kind, x.identifier_value, x.verification_state, x.status AS identifier_status
             FROM inventory_inward_batch_captures c
             INNER JOIN inventory_batches b ON b.brand_id=? AND b.id=c.batch_id AND b.item_id=c.item_id
             LEFT JOIN inventory_warehouse_locations loc ON loc.brand_id=? AND loc.id=c.location_id
             LEFT JOIN inventory_identifiers x ON x.brand_id=? AND x.entity_type='batch' AND x.entity_id=b.id AND x.status='active' AND x.is_primary=1
             WHERE c.brand_id=? AND c.receipt_id=? AND c.line_id=? AND c.item_id=?
             ORDER BY c.id ASC",
            array($stockBrand, $stockBrand, $stockBrand, $brand, $receiptId, $lineId, $itemId)
        );
        $posted = $this->postedBatchCaptureQuantities($runs);
        foreach ($rows as &$row) {
            $row['posted_qty'] = (float) ($posted[(int) $row['id']] ?? 0.0);
            $row['pending_qty'] = max(0.0, (float) $row['quantity'] - (float) $row['posted_qty']);
        }
        unset($row);
        return $rows;
    }

    private function normalizeDate($value, string $label): ?string
    {
        $value = trim((string) $value);
        if ($value === '') return null;
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            throw new RuntimeException($label . ' must use YYYY-MM-DD.');
        }
        $time = strtotime($value . ' 00:00:00');
        if ($time === false || date('Y-m-d', $time) !== $value) {
            throw new RuntimeException($label . ' is invalid.');
        }
        return $value;
    }

    private function normalizeScan(string $value): string
    {
        $value = preg_replace('/\s+/', '', trim($value));
        return strtoupper((string) $value);
    }

    private function itemIdentifier(string $brandId, int $itemId): array
    {
        return $this->fetchOne(
            "SELECT id, identifier_kind, identifier_value, normalized_value, status, verification_state, is_primary
             FROM inventory_identifiers
             WHERE brand_id=? AND entity_type='item' AND entity_id=? AND status='active'
               AND identifier_kind IN ('barcode','qr')
             ORDER BY verification_state='verified' DESC, is_primary DESC, id DESC LIMIT 1",
            array($brandId, $itemId)
        );
    }

    private function serialCaptures(string $brandId, int $receiptId, int $lineId, int $itemId): array
    {
        return $this->fetchAll(
            "SELECT s.id AS serial_id, s.serial_no, s.current_status, s.warehouse_id, s.location_id, s.batch_id,
                    b.batch_no,
                    x.id AS identifier_id, x.identifier_kind, x.identifier_value, x.verification_state,
                    x.status AS identifier_status, x.assigned_at
             FROM inventory_serial_numbers s
             LEFT JOIN inventory_batches b ON b.brand_id=s.brand_id AND b.id=s.batch_id
             INNER JOIN inventory_identifiers x
               ON x.brand_id=s.brand_id AND x.entity_type='serial' AND x.entity_id=s.id
             WHERE s.brand_id=? AND s.item_id=? AND s.reference_type='inventory_inward' AND s.reference_id=?
               AND x.source_reference_table='inventory_inward_receipt_lines' AND x.source_reference_id=?
               AND x.status<>'retired' AND s.current_status<>'archived'
             ORDER BY s.id ASC",
            array($brandId, $itemId, $receiptId, $lineId)
        );
    }

    private function pendingSerialCaptures(string $brandId, int $receiptId, int $lineId, int $itemId): array
    {
        $rows = $this->serialCaptures($brandId, $receiptId, $lineId, $itemId);
        return array_values(array_filter($rows, function(array $row): bool {
            return (string) ($row['current_status'] ?? '') === 'receiving_pending_putaway';
        }));
    }

    private function generateSerialCode(string $brandId, array $item): string
    {
        $prefix = strtoupper((string) preg_replace('/[^A-Z0-9]+/i', '', (string) ($item['item_code'] ?? 'ITEM')));
        if ($prefix === '') $prefix = 'ITEM';
        $prefix = substr($prefix, 0, 24);
        for ($i = 0; $i < 12; $i++) {
            $value = $prefix . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $exists = $this->fetchOne(
                "SELECT id FROM inventory_serial_numbers WHERE brand_id=? AND serial_no=? LIMIT 1",
                array($brandId, $value)
            );
            if (!$exists) return $value;
        }
        throw new RuntimeException('Could not generate a unique serial code. Please retry.');
    }

    private function discardPendingSerialsForReceipt(string $brandId, int $receiptId): void
    {
        $serials = $this->fetchAll(
            "SELECT id FROM inventory_serial_numbers
             WHERE brand_id=? AND reference_type='inventory_inward' AND reference_id=?
               AND current_status='receiving_pending_putaway'",
            array($brandId, $receiptId)
        );
        foreach ($serials as $serial) {
            $serialId = (int) ($serial['id'] ?? 0);
            if ($serialId <= 0) continue;
            $ids = $this->fetchAll(
                "SELECT id FROM inventory_identifiers WHERE brand_id=? AND entity_type='serial' AND entity_id=?",
                array($brandId, $serialId)
            );
            foreach ($ids as $identifier) {
                $identifierId = (int) ($identifier['id'] ?? 0);
                if ($identifierId > 0) {
                    $this->executeStatement('DELETE FROM inventory_identifier_events WHERE brand_id=? AND identifier_id=?', array($brandId, $identifierId));
                    $this->executeStatement('DELETE FROM inventory_identifiers WHERE brand_id=? AND id=?', array($brandId, $identifierId));
                }
            }
            $this->executeStatement(
                "DELETE FROM inventory_serial_numbers
                 WHERE brand_id=? AND id=? AND current_status='receiving_pending_putaway'
                   AND reference_type='inventory_inward' AND reference_id=?",
                array($brandId, $serialId, $receiptId)
            );
        }
    }

    public function scanIdentity(array $context, array $payload): array
    {
        $this->requireIdentitySchema();
        $receiptId = (int) ($payload['receipt_id'] ?? 0);
        $lineId = (int) ($payload['line_id'] ?? 0);
        if ($receiptId <= 0 || $lineId <= 0) throw new RuntimeException('Receipt line is required.');

        return $this->withLock($receiptId, function() use ($context, $payload, $receiptId, $lineId) {
            $receipt = $this->row($context, $receiptId);
            $this->assertReceivingOwner($context, $receipt);
            if (!in_array($receipt['status'], array('draft','receiving'), true)) {
                throw new RuntimeException('This receipt is no longer editable.');
            }
            $runs = $this->postingRuns($context, $receiptId);
            $this->assertEditablePostingState($context, $receiptId, $runs);
            list($brand, $branch, $stockBrand, $user) = $this->scope($context);

            $line = $this->fetchOne(
                "SELECT l.*, i.item_code, i.item_name, i.item_type, i.batch_tracking_enabled, i.serial_tracking_enabled, i.expiry_tracking_enabled, i.warranty_tracking_enabled
                 FROM inventory_inward_receipt_lines l
                 INNER JOIN inventory_items i ON i.id=l.item_id AND i.brand_id=?
                 WHERE l.id=? AND l.receipt_id=? AND l.brand_id=? LIMIT 1",
                array($stockBrand, $lineId, $receiptId, $brand)
            );
            if (!$line) throw new RuntimeException('Receipt item line not found.');

            $isSerial = (int) ($line['serial_tracking_enabled'] ?? 0) === 1;
            $isBatch = (int) ($line['batch_tracking_enabled'] ?? 0) === 1;
            if ($isSerial || $isBatch) throw new RuntimeException('Legacy serial/batch receiving is retired. Reclassify this item for normal quantity receiving.');
            $serialBatchId = 0;
            if ($isBatch && !$isSerial) {
                throw new RuntimeException('Use the Batch / Lot capture panel to receive this item.');
            }
            if ($isBatch && $isSerial) {
                $this->requireBatchSchema();
                $batchCaptureId = (int) ($payload['batch_capture_id'] ?? 0);
                if ($batchCaptureId <= 0) throw new RuntimeException('Select the Batch/Lot for this unique unit before scanning it.');
                $batchCapture = $this->fetchOne(
                    "SELECT c.batch_id FROM inventory_inward_batch_captures c
                     WHERE c.id=? AND c.brand_id=? AND c.receipt_id=? AND c.line_id=? AND c.item_id=? LIMIT 1",
                    array($batchCaptureId, $brand, $receiptId, $lineId, (int) $line['item_id'])
                );
                if (!$batchCapture) throw new RuntimeException('The selected Batch/Lot is not valid for this receipt item.');
                $serialBatchId = (int) $batchCapture['batch_id'];
            }

            $kind = strtolower(trim((string) ($payload['identifier_kind'] ?? 'barcode')));
            if (!in_array($kind, array('barcode','qr'), true)) $kind = 'barcode';
            $generate = !empty($payload['generate']);
            $value = trim((string) ($payload['value'] ?? ''));

            if ($isSerial) {
                $expected = (float) ($line['expected_qty'] ?? 0);
                if (abs($expected - round($expected)) > 0.00001) {
                    throw new RuntimeException('Unique-unit receiving requires a whole-number expected quantity.');
                }
                $captures = $this->serialCaptures($stockBrand, $receiptId, $lineId, (int) $line['item_id']);
                if (count($captures) >= (int) round($expected)) {
                    throw new RuntimeException('All expected unique units have already been captured for this line.');
                }

                if ($generate) {
                    $value = $this->generateSerialCode($stockBrand, $line);
                }
                if ($value === '' || strlen($value) > 180) {
                    throw new RuntimeException('Scan a code up to 180 characters, or use Generate Code.');
                }
                $normalized = $this->normalizeScan($value);
                if ($normalized === '') throw new RuntimeException('Scanned code is invalid.');

                $existingIdentifier = $this->fetchOne(
                    "SELECT x.*, s.item_id AS serial_item_id, s.batch_id AS serial_batch_id, s.current_status, s.reference_type, s.reference_id
                     FROM inventory_identifiers x
                     LEFT JOIN inventory_serial_numbers s ON s.brand_id=x.brand_id AND x.entity_type='serial' AND s.id=x.entity_id
                     WHERE x.brand_id=? AND x.normalized_value=? ORDER BY x.id DESC LIMIT 1",
                    array($stockBrand, $normalized)
                );
                $existingSerial = $this->fetchOne(
                    "SELECT id, item_id, current_status FROM inventory_serial_numbers WHERE brand_id=? AND serial_no=? LIMIT 1",
                    array($stockBrand, $value)
                );
                if ($existingSerial && !$existingIdentifier) {
                    throw new RuntimeException('This serial number already exists in Inventory.');
                }

                if ($existingIdentifier) {
                    $sameLine = (string) ($existingIdentifier['entity_type'] ?? '') === 'serial'
                        && (int) ($existingIdentifier['serial_item_id'] ?? 0) === (int) $line['item_id']
                        && (string) ($existingIdentifier['reference_type'] ?? '') === 'inventory_inward'
                        && (int) ($existingIdentifier['reference_id'] ?? 0) === $receiptId
                        && (string) ($existingIdentifier['source_reference_table'] ?? '') === 'inventory_inward_receipt_lines'
                        && (int) ($existingIdentifier['source_reference_id'] ?? 0) === $lineId;
                    if ($sameLine) {
                        if ($serialBatchId > 0 && (int) ($existingIdentifier['serial_batch_id'] ?? 0) !== $serialBatchId) {
                            throw new RuntimeException('This unit code is already captured under another Batch/Lot on this receipt.');
                        }
                        return $this->show($context, $receiptId);
                    }
                    throw new RuntimeException('This code is already assigned elsewhere in Inventory.');
                }

                $serialId = $this->insertRow('inventory_serial_numbers', array(
                    'brand_id'=>$stockBrand,
                    'item_id'=>(int) $line['item_id'],
                    'batch_id'=>$serialBatchId > 0 ? $serialBatchId : null,
                    'serial_no'=>$value,
                    'warehouse_id'=>null,
                    'location_id'=>null,
                    'current_status'=>'receiving_pending_putaway',
                    'source_module'=>'inventory',
                    'reference_type'=>'inventory_inward',
                    'reference_id'=>$receiptId,
                    'created_by_user_id'=>$user,
                    'created_at'=>$this->now(),
                    'updated_at'=>$this->now(),
                ));
                if ($serialId <= 0) throw new RuntimeException('Could not stage the scanned serial.');

                try {
                    $identifierModel = new InventoryIdentifierModel();
                    $saved = $identifierModel->saveLifecycleIdentifier($context, array(
                        'identifier_kind'=>$kind,
                        'identifier_value'=>$value,
                        'entity_type'=>'serial',
                        'entity_id'=>$serialId,
                        'status'=>'active',
                        'verification_state'=>'verified',
                        'assignment_source'=>$generate ? 'generated' : 'device',
                        'is_primary'=>1,
                        'notes'=>'Captured during Inwards receipt ' . (string) $receipt['receipt_no'],
                    ));
                    $identifierId = (int) ($saved['id'] ?? 0);
                    if ($identifierId <= 0) throw new RuntimeException('Could not save the scanned identifier.');
                    $this->updateRows('inventory_identifiers', array(
                        'source_reference_table'=>'inventory_inward_receipt_lines',
                        'source_reference_id'=>$lineId,
                        'updated_by_user_id'=>$user,
                        'updated_at'=>$this->now(),
                    ), array('brand_id'=>$stockBrand, 'id'=>$identifierId));
                } catch (\Throwable $e) {
                    $this->executeStatement(
                        "DELETE FROM inventory_serial_numbers WHERE brand_id=? AND id=? AND current_status='receiving_pending_putaway'",
                        array($stockBrand, $serialId)
                    );
                    throw $e;
                }
                return $this->show($context, $receiptId);
            }

            if ($value === '') throw new RuntimeException('Scan the item Barcode/QR before entering the quantity.');
            $normalized = $this->normalizeScan($value);
            $identifier = $this->fetchOne(
                "SELECT id, identifier_kind, identifier_value, entity_type, entity_id, status, verification_state
                 FROM inventory_identifiers
                 WHERE brand_id=? AND normalized_value=? ORDER BY status='active' DESC, verification_state='verified' DESC, id DESC LIMIT 1",
                array($stockBrand, $normalized)
            );
            if (!$identifier || (string) $identifier['entity_type'] !== 'item' || (int) $identifier['entity_id'] !== (int) $line['item_id']) {
                throw new RuntimeException('The scanned code does not belong to this expected item.');
            }
            if ((string) $identifier['status'] !== 'active') {
                throw new RuntimeException('This item code is inactive. Ask a manager to resolve the code assignment.');
            }
            // Scanning the printed/physical item code during an owned receiving task verifies it.
            // A scan remains OPTIONAL for shared-code quantity receiving.
            $codes = new InventoryIdentifierModel();
            if ((string) ($identifier['verification_state'] ?? '') !== 'verified') {
                $codes->verify($context, array('id'=>(int)$identifier['id'], 'verification_state'=>'verified'));
            }
            $codes->resolveExact($context, array('value'=>$value, 'branch_id'=>$branch));

            $this->updateRows('inventory_inward_receipt_lines', array(
                'scan_identifier_id'=>(int) $identifier['id'],
                'scan_verified_at'=>$this->now(),
                'updated_at'=>$this->now(),
            ), array('id'=>$lineId, 'receipt_id'=>$receiptId, 'brand_id'=>$brand));
            return $this->show($context, $receiptId);
        });
    }

    public function saveBatchCapture(array $context, array $payload): array
    {
        throw new RuntimeException('Legacy Batch/Lot receiving is retired. Use quantity-based receiving.');

        $this->requireBatchSchema();
        $receiptId = (int) ($payload['receipt_id'] ?? 0);
        $lineId = (int) ($payload['line_id'] ?? 0);
        if ($receiptId <= 0 || $lineId <= 0) throw new RuntimeException('Receipt item line is required.');

        return $this->withLock($receiptId, function() use ($context, $payload, $receiptId, $lineId) {
            $receipt = $this->row($context, $receiptId);
            $this->assertReceivingOwner($context, $receipt);
            if (!in_array($receipt['status'], array('draft','receiving'), true)) throw new RuntimeException('This receipt is no longer editable.');
            $runs = $this->postingRuns($context, $receiptId);
            $this->assertEditablePostingState($context, $receiptId, $runs);
            list($brand, $branch, $stockBrand, $user) = $this->scope($context);

            $line = $this->fetchOne(
                "SELECT l.*, i.item_code, i.item_name, i.batch_tracking_enabled, i.serial_tracking_enabled,
                        i.expiry_tracking_enabled, i.warranty_tracking_enabled
                 FROM inventory_inward_receipt_lines l
                 INNER JOIN inventory_items i ON i.id=l.item_id AND i.brand_id=?
                 WHERE l.id=? AND l.receipt_id=? AND l.brand_id=? LIMIT 1",
                array($stockBrand, $lineId, $receiptId, $brand)
            );
            if (!$line || (int) ($line['batch_tracking_enabled'] ?? 0) !== 1) {
                throw new RuntimeException('This receipt line is not Batch/Lot tracked.');
            }

            $batchNo = trim((string) ($payload['batch_no'] ?? ''));
            if ($batchNo === '' || strlen($batchNo) > 140) throw new RuntimeException('Batch/Lot number is required (maximum 140 characters).');
            $manufacturingDate = $this->normalizeDate($payload['manufacturing_date'] ?? null, 'Manufacturing date');
            $expiryDate = $this->normalizeDate($payload['expiry_date'] ?? null, 'Expiry date');
            if ($manufacturingDate && $expiryDate && $manufacturingDate > $expiryDate) {
                throw new RuntimeException('Expiry date cannot be earlier than the manufacturing date.');
            }
            if ((int) ($line['expiry_tracking_enabled'] ?? 0) === 1 && !$expiryDate) {
                throw new RuntimeException('Expiry date is required for this item.');
            }
            if ($expiryDate && $expiryDate < date('Y-m-d')) {
                throw new RuntimeException('Expired Batch/Lot stock cannot be posted into available storage.');
            }
            $warrantyMonths = trim((string) ($payload['warranty_months'] ?? ''));
            $warrantyMonths = $warrantyMonths === '' ? null : (int) $warrantyMonths;
            if ($warrantyMonths !== null && ($warrantyMonths < 0 || $warrantyMonths > 600)) {
                throw new RuntimeException('Warranty months must be between 0 and 600.');
            }
            if ((int) ($line['warranty_tracking_enabled'] ?? 0) === 1 && ($warrantyMonths === null || $warrantyMonths <= 0)) {
                throw new RuntimeException('Warranty months are required for this item.');
            }

            $isSerial = (int) ($line['serial_tracking_enabled'] ?? 0) === 1;
            $quantity = (float) ($payload['quantity'] ?? 0);
            $locationId = (int) ($payload['location_id'] ?? 0);
            if (!$isSerial) {
                if (!is_finite($quantity) || $quantity <= 0) throw new RuntimeException('Enter a positive Batch/Lot quantity.');
                if ($locationId <= 0) throw new RuntimeException('Choose the putaway location for this Batch/Lot.');
            } else {
                $quantity = 0.0;
            }
            if ($locationId > 0 && !$this->fetchOne(
                "SELECT id FROM inventory_warehouse_locations
                 WHERE id=? AND brand_id=? AND branch_id=? AND warehouse_id=? AND status='active'
                   AND is_stock_holding=1 AND is_quarantine=0 AND is_qc_hold=0 AND is_receiving_staging=0 AND is_outbound_staging=0
                   AND LOWER(COALESCE(location_type,'')) NOT IN ('staging','quarantine','receiving_staging','outbound_staging') LIMIT 1",
                array($locationId, $stockBrand, $branch, (int) $receipt['warehouse_id'])
            )) {
                throw new RuntimeException('Choose an authorized stock-holding location in the receiving warehouse.');
            }

            $this->beginTransaction();
            try {
                $batch = $this->fetchOne(
                    "SELECT * FROM inventory_batches WHERE brand_id=? AND item_id=? AND batch_no=? LIMIT 1 FOR UPDATE",
                    array($stockBrand, (int) $line['item_id'], $batchNo)
                );
                if ($batch) {
                    if (in_array((string) ($batch['status'] ?? ''), array('archived','blocked','expired'), true) || (!empty($batch['expiry_date']) && (string)$batch['expiry_date'] < date('Y-m-d'))) {
                        throw new RuntimeException('This Batch/Lot is not active for receiving.');
                    }
                    foreach (array('manufacturing_date'=>$manufacturingDate,'expiry_date'=>$expiryDate) as $field=>$incoming) {
                        $existing = trim((string) ($batch[$field] ?? ''));
                        if ($incoming && $existing !== '' && $existing !== $incoming) {
                            throw new RuntimeException('The existing Batch/Lot has a different ' . str_replace('_', ' ', $field) . '.');
                        }
                    }
                    if ($warrantyMonths !== null && $batch['warranty_months'] !== null && (int) $batch['warranty_months'] !== $warrantyMonths) {
                        throw new RuntimeException('The existing Batch/Lot has a different warranty period.');
                    }
                    $batchId = (int) $batch['id'];
                    $updates = array('updated_at'=>$this->now());
                    if (!$batch['manufacturing_date'] && $manufacturingDate) $updates['manufacturing_date'] = $manufacturingDate;
                    if (!$batch['expiry_date'] && $expiryDate) $updates['expiry_date'] = $expiryDate;
                    if ($batch['warranty_months'] === null && $warrantyMonths !== null) $updates['warranty_months'] = $warrantyMonths;
                    $this->updateRows('inventory_batches', $updates, array('brand_id'=>$stockBrand,'id'=>$batchId));
                } else {
                    $batchId = $this->insertRow('inventory_batches', array(
                        'brand_id'=>$stockBrand,
                        'item_id'=>(int) $line['item_id'],
                        'batch_no'=>$batchNo,
                        'manufacturing_date'=>$manufacturingDate,
                        'expiry_date'=>$expiryDate,
                        'warranty_months'=>$warrantyMonths,
                        'supplier_reference'=>(string) ($receipt['source_reference'] ?? ''),
                        'status'=>'active',
                        'created_by_user_id'=>$user,
                        'created_at'=>$this->now(),
                        'updated_at'=>$this->now(),
                    ));
                    if ($batchId <= 0) throw new RuntimeException('Could not create the Batch/Lot identity.');
                }

                $identifierId = null;
                $identifierValue = trim((string) ($payload['identifier_value'] ?? ''));
                $generateCode = !empty($payload['generate']);
                if ($identifierValue !== '' || $generateCode) {
                    $kind = strtolower(trim((string) ($payload['identifier_kind'] ?? 'barcode')));
                    if (!in_array($kind, array('barcode','qr'), true)) $kind = 'barcode';
                    $identifierModel = new InventoryIdentifierModel();
                    $saved = $identifierModel->saveLifecycleIdentifier($context, array(
                        'identifier_kind'=>$kind,
                        'identifier_value'=>$identifierValue,
                        'entity_type'=>'batch',
                        'entity_id'=>$batchId,
                        'status'=>'active',
                        'verification_state'=>'verified',
                        'assignment_source'=>$generateCode ? 'generated' : 'device',
                        'is_primary'=>1,
                        'notes'=>'Captured during Inwards receipt ' . (string) $receipt['receipt_no'],
                    ));
                    $identifierId = (int) ($saved['id'] ?? 0) ?: null;
                    if ($identifierId) {
                        $this->updateRows('inventory_identifiers', array(
                            'source_reference_table'=>'inventory_inward_receipt_lines',
                            'source_reference_id'=>$lineId,
                            'updated_by_user_id'=>$user,
                            'updated_at'=>$this->now(),
                        ), array('brand_id'=>$stockBrand, 'id'=>$identifierId));
                    }
                }

                $existingCapture = $this->fetchOne(
                    "SELECT * FROM inventory_inward_batch_captures
                     WHERE brand_id=? AND receipt_id=? AND line_id=? AND batch_id=? LIMIT 1 FOR UPDATE",
                    array($brand, $receiptId, $lineId, $batchId)
                );
                $posted = $this->postedBatchCaptureQuantities($runs);
                $postedQty = $existingCapture ? (float) ($posted[(int) $existingCapture['id']] ?? 0.0) : 0.0;
                if (!$isSerial && $quantity + 0.00001 < $postedQty) {
                    throw new RuntimeException('Batch/Lot quantity cannot be reduced below stock already posted.');
                }

                if (!$isSerial) {
                    $captures = $this->batchCaptures($stockBrand, $brand, $receiptId, $lineId, (int) $line['item_id'], $runs);
                    $otherQty = 0.0;
                    foreach ($captures as $capture) {
                        if (!$existingCapture || (int) $capture['id'] !== (int) $existingCapture['id']) $otherQty += (float) $capture['quantity'];
                    }
                    if ($otherQty + $quantity + (float) ($line['rejected_qty'] ?? 0) > (float) $line['expected_qty'] + 0.00001) {
                        throw new RuntimeException('Batch/Lot quantities plus rejected quantity cannot exceed the expected quantity.');
                    }
                }

                $data = array(
                    'identifier_id'=>$identifierId ?: ($existingCapture['identifier_id'] ?? null),
                    'location_id'=>$locationId ?: null,
                    'quantity'=>$quantity,
                    'notes'=>substr(trim((string) ($payload['notes'] ?? '')), 0, 500) ?: null,
                    'updated_at'=>$this->now(),
                );
                if ($existingCapture) {
                    $this->updateRows('inventory_inward_batch_captures', $data, array('id'=>(int) $existingCapture['id'], 'brand_id'=>$brand));
                } else {
                    $captureId = $this->insertRow('inventory_inward_batch_captures', array_merge($data, array(
                        'brand_id'=>$brand,
                        'branch_id'=>$branch,
                        'receipt_id'=>$receiptId,
                        'line_id'=>$lineId,
                        'item_id'=>(int) $line['item_id'],
                        'batch_id'=>$batchId,
                        'created_by_user_id'=>$user,
                        'created_at'=>$this->now(),
                    )));
                    if ($captureId <= 0) throw new RuntimeException('Could not stage the Batch/Lot receipt.');
                }
                $this->commit();
            } catch (\Throwable $e) {
                $this->rollback();
                throw $e;
            }
            return $this->show($context, $receiptId);
        });
    }

    public function removeBatchCapture(array $context, array $payload): array
    {
        $this->requireBatchSchema();
        $receiptId = (int) ($payload['receipt_id'] ?? 0);
        $lineId = (int) ($payload['line_id'] ?? 0);
        $captureId = (int) ($payload['capture_id'] ?? 0);
        if ($receiptId <= 0 || $lineId <= 0 || $captureId <= 0) throw new RuntimeException('Batch/Lot capture is required.');

        return $this->withLock($receiptId, function() use ($context, $receiptId, $lineId, $captureId) {
            $receipt = $this->row($context, $receiptId);
            $this->assertReceivingOwner($context, $receipt);
            if (!in_array($receipt['status'], array('draft','receiving'), true)) throw new RuntimeException('This receipt is no longer editable.');
            $runs = $this->postingRuns($context, $receiptId);
            $this->assertEditablePostingState($context, $receiptId, $runs);
            list($brand, $branch, $stockBrand) = $this->scope($context);
            $capture = $this->fetchOne(
                "SELECT * FROM inventory_inward_batch_captures WHERE id=? AND brand_id=? AND receipt_id=? AND line_id=? LIMIT 1",
                array($captureId, $brand, $receiptId, $lineId)
            );
            if (!$capture) throw new RuntimeException('Batch/Lot capture was not found.');
            $posted = $this->postedBatchCaptureQuantities($runs);
            if ((float) ($posted[$captureId] ?? 0) > 0.00001) {
                throw new RuntimeException('A Batch/Lot that already posted stock cannot be removed. Use an audited stock correction instead.');
            }
            $serial = $this->fetchOne(
                "SELECT id, current_status FROM inventory_serial_numbers WHERE brand_id=? AND item_id=? AND batch_id=?
                   AND reference_type='inventory_inward' AND reference_id=? AND current_status<>'archived' LIMIT 1",
                array($stockBrand, (int) $capture['item_id'], (int) $capture['batch_id'], $receiptId)
            );
            if ($serial) throw new RuntimeException('This Batch/Lot already has serial identities captured for this receipt and cannot be removed.');
            $this->executeStatement('DELETE FROM inventory_inward_batch_captures WHERE id=? AND brand_id=?', array($captureId, $brand));
            return $this->show($context, $receiptId);
        });
    }

    public function removeSerialIdentity(array $context, array $payload): array
    {
        throw new RuntimeException('Serial identity workflows are retired.');

        $receiptId = (int) ($payload['receipt_id'] ?? 0);
        $lineId = (int) ($payload['line_id'] ?? 0);
        $serialId = (int) ($payload['serial_id'] ?? 0);
        if ($receiptId <= 0 || $lineId <= 0 || $serialId <= 0) throw new RuntimeException('Pending serial capture is required.');

        return $this->withLock($receiptId, function() use ($context, $receiptId, $lineId, $serialId) {
            $receipt = $this->row($context, $receiptId);
            $this->assertReceivingOwner($context, $receipt);
            if (!in_array($receipt['status'], array('draft','receiving'), true)) throw new RuntimeException('This receipt is no longer editable.');
            $runs = $this->postingRuns($context, $receiptId);
            $this->assertEditablePostingState($context, $receiptId, $runs);
            list($brand, $branch, $stockBrand) = $this->scope($context);

            $serial = $this->fetchOne(
                "SELECT s.id
                 FROM inventory_serial_numbers s
                 INNER JOIN inventory_identifiers x ON x.brand_id=s.brand_id AND x.entity_type='serial' AND x.entity_id=s.id
                 WHERE s.brand_id=? AND s.id=? AND s.reference_type='inventory_inward' AND s.reference_id=?
                   AND s.current_status='receiving_pending_putaway'
                   AND x.source_reference_table='inventory_inward_receipt_lines' AND x.source_reference_id=?
                 LIMIT 1",
                array($stockBrand, $serialId, $receiptId, $lineId)
            );
            if (!$serial) throw new RuntimeException('Only unposted serial captures from this receipt can be removed.');

            $this->beginTransaction();
            try {
                $ids = $this->fetchAll(
                    "SELECT id FROM inventory_identifiers WHERE brand_id=? AND entity_type='serial' AND entity_id=?",
                    array($stockBrand, $serialId)
                );
                foreach ($ids as $identifier) {
                    $identifierId = (int) ($identifier['id'] ?? 0);
                    if ($identifierId > 0) {
                        $this->executeStatement('DELETE FROM inventory_identifier_events WHERE brand_id=? AND identifier_id=?', array($stockBrand, $identifierId));
                        $this->executeStatement('DELETE FROM inventory_identifiers WHERE brand_id=? AND id=?', array($stockBrand, $identifierId));
                    }
                }
                $this->executeStatement(
                    "DELETE FROM inventory_serial_numbers
                     WHERE brand_id=? AND id=? AND current_status='receiving_pending_putaway'
                       AND reference_type='inventory_inward' AND reference_id=?",
                    array($stockBrand, $serialId, $receiptId)
                );
                $this->commit();
            } catch (\Throwable $e) {
                $this->rollback();
                throw $e;
            }
            return $this->show($context, $receiptId);
        });
    }

    public function overview(array $context): array
    {
        list($brand, $branch) = $this->scope($context);
        $manager = $this->isManager($context);
        $where = 'r.brand_id=? AND r.branch_id=?';
        $params = array($brand, $branch);
        if (!$manager) {
            $where .= " AND (r.assigned_user_id=? OR (r.assigned_user_id IS NULL AND r.work_state='available' AND r.status IN ('draft','receiving')))";
            $params[] = (int) $context['user_id'];
        }
        // Never truncate the operator's pending queue behind recent completed history.
        // The history preview remains limited; a full historical search needs pagination later.
        $baseSelect = 'SELECT r.*, w.warehouse_name, (SELECT COUNT(*) FROM inventory_inward_receipt_lines l WHERE l.receipt_id=r.id) AS line_count, '
            . '(SELECT COALESCE(SUM(l.accepted_qty),0) FROM inventory_inward_receipt_lines l WHERE l.receipt_id=r.id) AS accepted_total, '
            . "(SELECT COUNT(*) FROM inventory_inward_rejected_goods g WHERE g.receipt_id=r.id AND g.brand_id=r.brand_id AND g.branch_id=r.branch_id AND g.disposition NOT IN ('returned','disposed','recovered')) AS unresolved_rejected_count "
            . 'FROM inventory_inward_receipts r LEFT JOIN inventory_warehouses w ON w.id=r.warehouse_id AND w.brand_id=? WHERE ';
        $bind = array_merge(array($this->scopeBrand($context)), $params);
        $activeRows = $this->fetchAll($baseSelect . $where . " AND r.status IN ('draft','receiving') ORDER BY r.id DESC", $bind);
        $recentHistory = $this->fetchAll($baseSelect . $where . " AND r.status IN ('posted','cancelled') ORDER BY r.id DESC LIMIT 200", $bind);
        // Open damaged-goods custody records remain in Exceptions even after a receipt is posted.
        $pendingDispositions = $manager ? $this->fetchAll(
            $baseSelect . $where . " AND r.status='posted' AND EXISTS (
               SELECT 1 FROM inventory_inward_rejected_goods g WHERE g.brand_id=r.brand_id AND g.branch_id=r.branch_id
                 AND g.receipt_id=r.id AND g.disposition NOT IN ('returned','disposed','recovered')) ORDER BY r.id DESC", $bind
        ) : array();
        $deduped = array();
        foreach (array_merge($activeRows, $recentHistory, $pendingDispositions) as $receiptRow) $deduped[(int)$receiptRow['id']] = $receiptRow;
        $rows = array_values($deduped);
        $counts = array('draft'=>0,'receiving'=>0,'posted'=>0,'cancelled'=>0,'exceptions'=>0,
            'available'=>0,'my_tasks'=>0,'submitted'=>0,'review'=>0,'needs_correction'=>0);
        foreach ($rows as $r) {
            if (isset($counts[$r['status']])) ++$counts[$r['status']];
            if ((in_array($r['status'], array('draft','receiving'), true) && (int) $r['has_discrepancy'] === 1)
                || (int)($r['unresolved_rejected_count'] ?? 0) > 0) ++$counts['exceptions'];
            $work = (string) ($r['work_state'] ?? '');
            if ($work==='available' && empty($r['assigned_user_id'])) ++$counts['available'];
            if ((int)($r['assigned_user_id']??0)===(int)($context['user_id']??0) && in_array($work,array('in_progress','needs_correction'),true)) ++$counts['my_tasks'];
            if ($work==='submitted') {++$counts['submitted'];++$counts['review'];}
            if ($work==='needs_correction') ++$counts['needs_correction'];
        }
        $employees = array();
        if ($manager) {
            $employees = $this->fetchAll(
                "SELECT e.factor_user_id AS user_id, e.employee_code, e.first_name, e.last_name
                 FROM inventory_employees e WHERE e.brand_id=? AND e.branch_id=? AND e.status='active' AND e.access_status='active'
                  AND e.factor_user_id IS NOT NULL AND EXISTS (SELECT 1 FROM inventory_employee_roles er WHERE er.employee_id=e.id
                     AND er.brand_id=e.brand_id AND er.branch_id=e.branch_id AND er.status='active'
                     AND er.role_key IN ('inventory_operator','inwards_employee','store_keeper','inv_operator'))
                 ORDER BY e.first_name,e.last_name LIMIT 200",
                array($brand, $branch)
            );
        }
        return array('rows'=>$rows,'counts'=>$counts,'employees'=>$employees,'manager'=>$manager);
    }

    public function show(array $context, int $id): array
    {
        $r = $this->row($context, $id);
        $identityReady = $this->identitySchemaReady();
        $lines = $this->fetchAll('SELECT l.*, i.item_code, i.item_name, i.batch_tracking_enabled, i.serial_tracking_enabled, i.expiry_tracking_enabled, i.warranty_tracking_enabled, loc.location_name, loc.location_code '
            . 'FROM inventory_inward_receipt_lines l JOIN inventory_items i ON i.id=l.item_id AND i.brand_id=? '
            . 'LEFT JOIN inventory_warehouse_locations loc ON loc.id=l.location_id AND loc.brand_id=i.brand_id '
            . 'WHERE l.receipt_id=? AND l.brand_id=? ORDER BY l.id',
            array($this->scopeBrand($context), $id, $r['brand_id']));
        $runs = $this->postingRuns($context, $id);
        $posted = $this->postedQuantities($runs);
        if (!$runs && $r['status'] === 'posted' && (int) ($r['stock_voucher_id'] ?? 0) > 0) {
            foreach ($lines as $historicLine) $posted[(int) $historicLine['id']] = (float) $historicLine['accepted_qty'];
            $runs[] = array('sequence_no'=>1, 'status'=>'posted', 'stock_voucher_no'=>$r['stock_voucher_no'],
                'posted_at'=>$r['posted_at'], 'items_json'=>'[]');
        }

        $stockBrand = $this->scopeBrand($context);
        foreach ($lines as &$line) {
            $lineId = (int) $line['id'];
            $itemId = (int) $line['item_id'];
            $line['rejected_goods'] = $this->rejectedRows($context, $id, $lineId);
            $line['posted_accepted_qty'] = (float) ($posted[$lineId] ?? 0.0);
            $line['remaining_expected_qty'] = max(0.0, (float) $line['expected_qty'] - (float) $line['received_qty']);
            $line['identity_schema_ready'] = $identityReady ? 1 : 0;
            $line['item_identifier'] = $this->itemIdentifier($stockBrand, $itemId);
            $line['serial_captures'] = $this->serialCaptures($stockBrand, $id, $lineId, $itemId);
            $line['serial_capture_count'] = count($line['serial_captures']);
            $line['pending_serial_count'] = count(array_filter($line['serial_captures'], function(array $row): bool {
                return (string) ($row['current_status'] ?? '') === 'receiving_pending_putaway';
            }));
            $line['batch_schema_ready'] = $this->batchSchemaReady() ? 1 : 0;
            $line['batch_captures'] = $this->batchCaptures($stockBrand, (string) $r['brand_id'], $id, $lineId, $itemId, $runs);
            $line['batch_capture_qty'] = 0.0;
            $line['pending_batch_qty'] = 0.0;
            foreach ($line['batch_captures'] as $capture) {
                $line['batch_capture_qty'] += (float) ($capture['quantity'] ?? 0);
                $line['pending_batch_qty'] += (float) ($capture['pending_qty'] ?? 0);
            }

            if ((int) ($line['serial_tracking_enabled'] ?? 0) === 1 && (int) ($line['batch_tracking_enabled'] ?? 0) === 1) {
                $line['scan_mode'] = 'batch_unique';
            } elseif ((int) ($line['serial_tracking_enabled'] ?? 0) === 1) {
                $line['scan_mode'] = 'unique';
            } elseif ((int) ($line['batch_tracking_enabled'] ?? 0) === 1) {
                $line['scan_mode'] = 'batch';
            } elseif (!empty($line['item_identifier'])) {
                $line['scan_mode'] = 'shared';
            } else {
                $line['scan_mode'] = 'none';
            }

            $line['scan_verified'] = 0;
            if ($identityReady && !empty($line['scan_identifier_id'])) {
                $verified = $this->fetchOne(
                    "SELECT id, identifier_kind, identifier_value, entity_type, entity_id, status, verification_state
                     FROM inventory_identifiers WHERE brand_id=? AND id=? LIMIT 1",
                    array($stockBrand, (int) $line['scan_identifier_id'])
                );
                if ($verified
                    && (string) $verified['entity_type'] === 'item'
                    && (int) $verified['entity_id'] === $itemId
                    && (string) $verified['status'] === 'active'
                    && (string) $verified['verification_state'] === 'verified') {
                    $line['scan_verified'] = 1;
                    $line['scan_verified_identifier'] = $verified;
                }
            }
        }
        unset($line);
        $events = $this->fetchAll(
            'SELECT action, from_state, to_state, from_user_id, to_user_id, actor_user_id, reason, created_at '
            . 'FROM inventory_inward_task_events WHERE receipt_id=? AND brand_id=? AND branch_id=? ORDER BY id DESC LIMIT 30',
            array($id,$r['brand_id'],$r['branch_id'])
        );
        $holding = $this->fetchAll(
            "SELECT id, warehouse_id, location_code, location_name, is_quarantine, is_qc_hold
             FROM inventory_warehouse_locations WHERE brand_id=? AND branch_id=? AND warehouse_id=?
              AND status='active' AND is_stock_holding=1 AND is_pickable=0 AND location_type<>'repair_hold'
              AND (is_quarantine=1 OR is_qc_hold=1 OR LOWER(COALESCE(location_type,'')) IN ('quarantine','qc_hold'))
             ORDER BY is_quarantine DESC, (location_code=CONCAT('SYS-QUAR-',warehouse_id)) DESC, location_name ASC",
            array($stockBrand, (string)$r['branch_id'], (int)$r['warehouse_id'])
        );
        return array('rejected_locations'=>$holding,'receipt'=>$r,'lines'=>$lines,'postings'=>$runs,'task_events'=>$events,
            'manager'=>$this->isManager($context),'viewer_user_id'=>(int)($context['user_id']??0),'identity_schema_ready'=>$identityReady?1:0,'batch_schema_ready'=>$this->batchSchemaReady()?1:0);
    }


    /** Rejected goods are physical holding records, never stock balances. */
    private function rejectedRows(array $context, int $receiptId, int $lineId = 0): array
    {
        list($brand, $branch, $stockBrand) = $this->scope($context);
        $sql = "SELECT g.*, loc.location_code, loc.location_name, c.recovered_qty AS recovery_accepted_qty, c.remaining_qty AS recovery_remaining_qty, c.status AS recovery_status, c.active_qty AS recovery_active_qty, c.repair_pass_qty AS recovery_repair_pass_qty FROM inventory_inward_rejected_goods g
                LEFT JOIN inventory_warehouse_locations loc ON loc.id=g.holding_location_id AND loc.brand_id=?
                LEFT JOIN inventory_damage_cases c ON c.brand_id=g.brand_id AND c.branch_id=g.branch_id AND c.source_type='inward_reject' AND c.capture_key=CONCAT('inward-reject-',g.id)
                WHERE g.receipt_id=? AND g.brand_id=? AND g.branch_id=?";
        $args = array($stockBrand, $receiptId, $brand, $branch);
        if ($lineId > 0) { $sql .= ' AND g.line_id=?'; $args[] = $lineId; }
        return $this->fetchAll($sql . ' ORDER BY g.id ASC', $args);
    }

    private function rejectedTotal(array $context, int $receiptId, int $lineId): float
    {
        $sum = 0.0;
        foreach ($this->rejectedRows($context, $receiptId, $lineId) as $row) $sum += (float) $row['quantity'];
        return round($sum, 4);
    }

    private function qtyText(float $qty): string
    {
        $text = rtrim(rtrim(number_format($qty, 4, '.', ''), '0'), '.');
        return $text === '' ? '0' : $text;
    }

    private function assertHoldingLocation(array $context, array $receipt, int $locationId): void
    {
        list($brand, $branch, $stockBrand) = $this->scope($context);
        if ($locationId <= 0 || !$this->fetchOne(
            "SELECT id FROM inventory_warehouse_locations
             WHERE id=? AND brand_id=? AND branch_id=? AND warehouse_id=? AND status='active'
               AND is_stock_holding=1 AND is_pickable=0 AND location_type<>'repair_hold'
               AND (is_quarantine=1 OR is_qc_hold=1 OR LOWER(COALESCE(location_type,'')) IN ('quarantine','qc_hold')) LIMIT 1",
            array($locationId, $stockBrand, $branch, (int)$receipt['warehouse_id'])
        )) throw new RuntimeException('Select an active, non-pickable quarantine or QC-hold location in the receiving warehouse.');
    }

    private function rejectedLine(array $context, array $receipt, int $lineId): array
    {
        list($brand, $branch) = $this->scope($context);
        $line = $this->fetchOne('SELECT * FROM inventory_inward_receipt_lines WHERE id=? AND receipt_id=? AND brand_id=? AND branch_id=? LIMIT 1',
            array($lineId, (int)$receipt['id'], $brand, $branch));
        if (!$line) throw new RuntimeException('The rejected item is not on this receipt.');
        return $line;
    }

    private function refreshReceiptDiscrepancy(string $brand, int $receiptId): void
    {
        if (!$this->executeStatement(
            'UPDATE inventory_inward_receipts SET status=?, has_discrepancy=(SELECT CASE WHEN COUNT(*)>0 THEN 1 ELSE 0 END FROM inventory_inward_receipt_lines WHERE receipt_id=? AND (rejected_qty>0 OR (received_qty>0 AND received_qty<expected_qty))), updated_at=? WHERE id=? AND brand_id=?',
            array('receiving', $receiptId, $this->now(), $receiptId, $brand)
        )) throw new RuntimeException('Could not save the receiving discrepancy status.');
    }

    private function rejectionAudit(array $context, int $receiptId, int $goodsId, string $action, string $details): void
    {
        list($brand, $branch, $stockBrand, $user) = $this->scope($context);
        if (!$this->insertRow('inventory_inward_rejected_events', array(
            'brand_id'=>$brand, 'branch_id'=>$branch, 'receipt_id'=>$receiptId,
            'rejected_goods_id'=>$goodsId, 'action'=>$action, 'details'=>$details,
            'actor_user_id'=>$user, 'created_at'=>$this->now()
        ))) throw new RuntimeException('Unable to save the rejected-goods audit event.');
    }

    private function assertRejectedReady(array $context, int $receiptId, bool $requireManagerDisposition): void
    {
        list($brand, $branch, $stockBrand) = $this->scope($context);
        $lines = $this->fetchAll(
            'SELECT l.id, l.rejected_qty, i.item_code FROM inventory_inward_receipt_lines l
             LEFT JOIN inventory_items i ON i.id=l.item_id AND i.brand_id=?
             WHERE l.receipt_id=? AND l.brand_id=? AND l.branch_id=?',
            array($stockBrand, $receiptId, $brand, $branch)
        );
        foreach ($lines as $line) {
            $saved = round((float) $line['rejected_qty'], 4);
            $label = trim((string) ($line['item_code'] ?? ''));
            if ($label === '') $label = 'line ' . (int) $line['id'];
            $rows = $this->rejectedRows($context, $receiptId, (int)$line['id']);
            $captured = 0.0;
            foreach ($rows as $row) {
                $captured += (float)$row['quantity'];
                if ((int)($row['holding_location_id'] ?? 0) <= 0 || empty($row['placed_at']) || empty($row['placed_by_user_id']))
                    throw new RuntimeException('Confirm physical placement for every documented damaged quantity on ' . $label . ' before submitting or approving.');
                if (trim((string)($row['reason_note'] ?? '')) === '' || (string)($row['reason_code'] ?? '') === 'legacy_unverified')
                    throw new RuntimeException('Complete the damage reason for ' . $label . ' before submission.');
                if ($requireManagerDisposition && (string)$row['disposition'] === 'pending_review')
                    throw new RuntimeException('Manager disposition is required for each damaged-goods record on ' . $label . ' before approval.');
            }
            $captured = round($captured, 4);
            $pending = round($saved - $captured, 4);
            if ($pending > 0.00001) {
                throw new RuntimeException($label . ' still has ' . $this->qtyText($pending) . ' rejected units without damage documentation. Saved rejected quantity is ' . $this->qtyText($saved) . '; documented quantity is ' . $this->qtyText($captured) . '.');
            }
            if ($captured - $saved > 0.00001) {
                throw new RuntimeException('Documented damaged quantity for ' . $label . ' exceeds the saved rejected quantity of ' . $this->qtyText($saved) . '.');
            }
        }
    }

    public function addRejectedGoods(array $context, array $payload): array
    {
        $receiptId=(int)($payload['receipt_id']??0);
        return $this->withLock($receiptId, function() use($context,$payload,$receiptId) {
            $r=$this->row($context,$receiptId); $this->assertReceivingOwner($context,$r);
            if (!in_array((string)$r['status'],array('draft','receiving'),true)) throw new RuntimeException('Receiving is closed.');
            $this->assertEditablePostingState($context,$receiptId,$this->postingRuns($context,$receiptId));
            $line=$this->rejectedLine($context,$r,(int)($payload['line_id']??0));
            $qty=(float)($payload['quantity']??0);
            $reason=(string)($payload['reason_code']??'');
            $notes=trim((string)($payload['reason_note']??''));
            $location=(int)($payload['holding_location_id']??0);
            $key=trim((string)($payload['capture_key']??''));
            if (!is_finite($qty)||$qty<=0||$qty>999999999 || round($qty,4)<=0)
                throw new RuntimeException('Enter a valid positive damaged/rejected quantity.');
            if (!in_array($reason,array('damaged','quality_failure','wrong_item','packaging_damage','other'),true))
                throw new RuntimeException('Select a valid rejected-goods reason.');
            if ($notes===''||strlen($notes)>500) throw new RuntimeException('Describe the rejected-goods condition (up to 500 characters).');
            if ($key===''||strlen($key)>64||!preg_match('/^[a-zA-Z0-9_-]+$/',$key))
                throw new RuntimeException('Invalid capture request identifier.');
            $this->assertHoldingLocation($context,$r,$location);
            list($brand,$branch,$stockBrand,$user)=$this->scope($context);
            $existing=$this->fetchOne('SELECT id FROM inventory_inward_rejected_goods WHERE brand_id=? AND receipt_id=? AND capture_key=? LIMIT 1',array($brand,$receiptId,$key));
            if ($existing) return $this->show($context,$receiptId); // Same client retry never creates a duplicate.
            $saved=round((float)$line['rejected_qty'],4);
            $documented=$this->rejectedTotal($context,$receiptId,(int)$line['id']);
            $remaining=round($saved-$documented,4);
            if ($saved<=0.00001)
                throw new RuntimeException('Save a rejected quantity on this line before recording damaged goods.');
            if (round($qty,4)>$remaining+0.00001)
                throw new RuntimeException('Only '.$this->qtyText(max(0,$remaining)).' remains to document against the saved rejected quantity of '.$this->qtyText($saved).'.');
            $this->beginTransaction();
            try {
                $id=$this->insertRow('inventory_inward_rejected_goods',array(
                    'brand_id'=>$brand,'branch_id'=>$branch,'receipt_id'=>$receiptId,'line_id'=>(int)$line['id'],
                    'item_id'=>(int)$line['item_id'],'capture_key'=>$key,'quantity'=>round($qty,4),
                    'reason_code'=>$reason,'reason_note'=>$notes,'holding_location_id'=>$location,
                    'disposition'=>'pending_review','created_by_user_id'=>$user,
                    'created_at'=>$this->now(),'updated_at'=>$this->now()
                ));
                if (!$id) throw new RuntimeException('Could not record damaged goods.');
                $this->rejectionAudit($context,$receiptId,(int)$id,'record', 'Qty '.round($qty,4).' / '.$reason.' / location '.$location);
                $this->commit();
            } catch(\Throwable $e) {$this->rollback();throw $e;}
            return $this->show($context,$receiptId);
        });
    }

    public function updateRejectedGoods(array $context, array $payload): array
    {
        $receiptId=(int)($payload['receipt_id']??0);
        return $this->withLock($receiptId,function()use($context,$payload,$receiptId) {
            $r=$this->row($context,$receiptId);$this->assertReceivingOwner($context,$r);
            $this->assertEditablePostingState($context,$receiptId,$this->postingRuns($context,$receiptId));
            list($brand,$branch)=$this->scope($context);
            $id=(int)($payload['goods_id']??0);
            $g=$this->fetchOne('SELECT * FROM inventory_inward_rejected_goods WHERE id=? AND receipt_id=? AND brand_id=? AND branch_id=? LIMIT 1',array($id,$receiptId,$brand,$branch));
            if(!$g || !empty($g['placed_at']) || (string)$g['disposition']!=='pending_review')
                throw new RuntimeException('Only unplaced, undecided damaged-goods entries can be edited.');
            $reason=(string)($payload['reason_code']??'');$notes=trim((string)($payload['reason_note']??''));$loc=(int)($payload['holding_location_id']??0);
            if(!in_array($reason,array('damaged','quality_failure','wrong_item','packaging_damage','other'),true)||$notes===''||strlen($notes)>500)
                throw new RuntimeException('Select a valid reason and provide details.');
            $this->assertHoldingLocation($context,$r,$loc);
            $this->beginTransaction();
            try{
                $this->updateRows('inventory_inward_rejected_goods',array('reason_code'=>$reason,'reason_note'=>$notes,'holding_location_id'=>$loc,'updated_at'=>$this->now()),array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                $this->executeStatement('UPDATE inventory_inward_receipt_lines SET updated_at=? WHERE id=? AND receipt_id=? AND brand_id=?',
                    array($this->now(),(int)$g['line_id'],$receiptId,$brand));
                $this->rejectionAudit($context,$receiptId,$id,'edit','Updated reason and holding location');
                $this->commit();
            }catch(\Throwable $e){$this->rollback();throw $e;}
            return $this->show($context,$receiptId);
        });
    }

    public function removeRejectedGoods(array $context, array $payload): array
    {
        $receiptId=(int)($payload['receipt_id']??0);
        return $this->withLock($receiptId,function()use($context,$payload,$receiptId) {
            $r=$this->row($context,$receiptId);$this->assertReceivingOwner($context,$r);
            $this->assertEditablePostingState($context,$receiptId,$this->postingRuns($context,$receiptId));
            list($brand,$branch)=$this->scope($context);
            $id=(int)($payload['goods_id']??0);
            $g=$this->fetchOne('SELECT * FROM inventory_inward_rejected_goods WHERE id=? AND receipt_id=? AND brand_id=? AND branch_id=? LIMIT 1',array($id,$receiptId,$brand,$branch));
            if(!$g || !empty($g['placed_at']) || (string)$g['disposition']!=='pending_review')
                throw new RuntimeException('Only unplaced, undecided damaged-goods entries can be removed.');
            $this->beginTransaction();
            try{
                $this->rejectionAudit($context,$receiptId,$id,'remove','Removed unplaced qty '.(string)$g['quantity']);
                $this->executeStatement('DELETE FROM inventory_inward_rejected_goods WHERE id=? AND brand_id=? AND branch_id=?',array($id,$brand,$branch));
                $this->commit();
            }catch(\Throwable $e){$this->rollback();throw $e;}
            return $this->show($context,$receiptId);
        });
    }

    public function confirmRejectedPlacement(array $context, array $payload): array
    {
        $receiptId=(int)($payload['receipt_id']??0);
        return $this->withLock($receiptId,function()use($context,$payload,$receiptId) {
            $r=$this->row($context,$receiptId);$this->assertReceivingOwner($context,$r);
            list($brand,$branch,$stockBrand,$user)=$this->scope($context);
            $id=(int)($payload['goods_id']??0);
            $g=$this->fetchOne('SELECT * FROM inventory_inward_rejected_goods WHERE id=? AND receipt_id=? AND brand_id=? AND branch_id=? LIMIT 1',array($id,$receiptId,$brand,$branch));
            if(!$g)throw new RuntimeException('Rejected-goods record not found.');
            if(!empty($g['placed_at']))return $this->show($context,$receiptId);
            if((string)$g['disposition']!=='pending_review')throw new RuntimeException('Placement must be confirmed before manager disposition.');
            $this->assertHoldingLocation($context,$r,(int)($g['holding_location_id']??0));
            $this->beginTransaction();
            try{
                if (!$this->updateRows('inventory_inward_rejected_goods',array('placed_by_user_id'=>$user,'placed_at'=>$this->now(),'updated_at'=>$this->now()),array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch))) throw new RuntimeException('Could not save physical placement. Please retry.');
                $this->executeStatement('UPDATE inventory_inward_receipt_lines SET updated_at=? WHERE id=? AND receipt_id=? AND brand_id=?',
                    array($this->now(),(int)$g['line_id'],$receiptId,$brand));
                $this->rejectionAudit($context,$receiptId,$id,'placed','Physical holding location '.(string)$g['holding_location_id'].' confirmed');
                $this->commit();
            }catch(\Throwable $e){$this->rollback();throw $e;}
            return $this->show($context,$receiptId);
        });
    }

    public function decideRejectedGoods(array $context, array $payload): array
    {
        if(!$this->isManager($context))throw new RuntimeException('Only Inwards Managers can decide the handling of damaged goods.');
        $receiptId=(int)($payload['receipt_id']??0);
        return $this->withLock($receiptId,function()use($context,$payload,$receiptId) {
            $r=$this->row($context,$receiptId);
            list($brand,$branch,$stockBrand,$user)=$this->scope($context);
            $id=(int)($payload['goods_id']??0);$decision=(string)($payload['disposition']??'');
            $note=trim((string)($payload['note']??''));
            if(!in_array($decision,array('hold','return_pending','dispose_pending'),true))throw new RuntimeException('Choose Hold, Return to Supplier, or Dispose (pending).');
            if(strlen($note)>500 || ($decision!=='hold' && $note===''))throw new RuntimeException('Provide a reason for return/disposal (up to 500 characters).');
            $g=$this->fetchOne('SELECT * FROM inventory_inward_rejected_goods WHERE id=? AND receipt_id=? AND brand_id=? AND branch_id=? LIMIT 1',array($id,$receiptId,$brand,$branch));
            if(!$g||empty($g['placed_at'])|| (int)($g['holding_location_id']??0)<=0)throw new RuntimeException('Physical placement must be confirmed before disposition.');
            if(in_array((string)$g['disposition'],array('returned','disposed','recovery_active','recovered'),true))throw new RuntimeException('This damage record is resolved or managed in Damage & Recovery.');
            if ((string)$r['work_state'] !== 'submitted'
                && ((string)$g['disposition'] === 'pending_review' || (string)$r['status'] === 'cancelled')) {
                throw new RuntimeException('Manager disposition is first required during review; an existing hold may be updated later.');
            }
            $this->assertHoldingLocation($context,$r,(int)$g['holding_location_id']);
            $this->beginTransaction();
            try{
                $this->updateRows('inventory_inward_rejected_goods',array('disposition'=>$decision,'disposition_note'=>$note,'decided_by_user_id'=>$user,'decided_at'=>$this->now(),'updated_at'=>$this->now()),array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                $this->rejectionAudit($context,$receiptId,$id,'disposition',$decision.' / '.$note);
                $this->commit();
            }catch(\Throwable $e){$this->rollback();throw $e;}
            return $this->show($context,$receiptId);
        });
    }

    public function resolveRejectedGoods(array $context, array $payload): array
    {
        if(!$this->isManager($context))throw new RuntimeException('Only Inwards Managers can close a rejected-goods disposition.');
        $receiptId=(int)($payload['receipt_id']??0);
        return $this->withLock($receiptId,function()use($context,$payload,$receiptId) {
            $r=$this->row($context,$receiptId);
            if(!in_array((string)$r['work_state'],array('ready_to_post','completed','available','in_progress','needs_correction'),true))
                throw new RuntimeException('Approve receiving before confirming the physical removal of rejected goods.');
            list($brand,$branch,$stockBrand,$user)=$this->scope($context);
            $id=(int)($payload['goods_id']??0);$note=trim((string)($payload['note']??''));
            if($note===''||strlen($note)>500)throw new RuntimeException('Record a return/disposal reference or evidence note.');
            $g=$this->fetchOne('SELECT * FROM inventory_inward_rejected_goods WHERE id=? AND receipt_id=? AND brand_id=? AND branch_id=? LIMIT 1',array($id,$receiptId,$brand,$branch));
            if(!$g || !in_array((string)$g['disposition'],array('return_pending','dispose_pending'),true))throw new RuntimeException('Only approved pending returns or disposals can be finalized.');
            $result=$g['disposition']==='return_pending'?'returned':'disposed';
            $this->beginTransaction();
            try{
                $this->updateRows('inventory_inward_rejected_goods',array('disposition'=>$result,'resolution_note'=>$note,'resolved_by_user_id'=>$user,'resolved_at'=>$this->now(),'updated_at'=>$this->now()),array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                $this->rejectionAudit($context,$receiptId,$id,'resolution',$result.' / '.$note);
                $this->commit();
            }catch(\Throwable $e){$this->rollback();throw $e;}
            return $this->show($context,$receiptId);
        });
    }

    /** V2 initial intake accepts authorized manual expected receipts. External source contracts are separate phases. */
    public function create(array $context, array $payload): array
    {
        if (!$this->isManager($context)) throw new RuntimeException('Only Inventory Inwards Managers can prepare expected receipts.');
        list($brand, $branch, $stockBrand, $user) = $this->scope($context);
        $warehouse = (int) ($payload['warehouse_id'] ?? 0);
        $reference = trim((string) ($payload['reference'] ?? ''));
        $sourceType = 'manual';
        $items = (array) ($payload['items'] ?? array());
        if ($warehouse <= 0 || $reference === '' || strlen($reference) > 150) throw new RuntimeException('Warehouse and a reference (up to 150 characters) are required.');
        if (!$items || count($items) > 50) throw new RuntimeException('Include between 1 and 50 expected item lines.');
        if (!$this->fetchOne("SELECT id FROM inventory_warehouses WHERE id=? AND brand_id=? AND branch_id=? AND status='active' LIMIT 1", array($warehouse,$stockBrand,$branch))) {
            throw new RuntimeException('Choose an active warehouse within your current Factor branch.');
        }
        $lines = array(); $seen = array();
        foreach ($items as $entry) {
            $id = (int) ($entry['item_id'] ?? 0); $qty = (float) ($entry['expected_qty'] ?? 0);
            if ($id <= 0 || !is_finite($qty) || $qty <= 0 || $qty > 999999999) throw new RuntimeException('Each expected item must have a valid positive quantity.');
            if (isset($seen[$id])) throw new RuntimeException('Merge repeated items into one expected line.');
            $seen[$id] = true;
            $item = $this->fetchOne("SELECT id, is_stockable, item_type FROM inventory_items WHERE id=? AND brand_id=? AND status='active' LIMIT 1", array($id,$stockBrand));
            if (!$item || (int) $item['is_stockable'] !== 1 || $item['item_type'] === 'service_item') throw new RuntimeException('Only active stockable items may be received.');
            $lines[] = array('item_id'=>$id,'expected_qty'=>$qty);
        }
        $this->beginTransaction();
        try {
            $now = $this->now();
            $id = $this->insertRow('inventory_inward_receipts', array('brand_id'=>$brand,'branch_id'=>$branch,'receipt_no'=>'PENDING-'.bin2hex(random_bytes(6)),
                'source_type'=>$sourceType,'source_reference'=>$reference,'warehouse_id'=>$warehouse,'status'=>'draft','work_state'=>'available','assigned_user_id'=>null,
                'created_by_user_id'=>$user,'created_at'=>$now,'updated_at'=>$now));
            if (!$id) throw new RuntimeException('Could not create expected receipt. Apply Inwards SQL first.');
            $this->updateRows('inventory_inward_receipts', array('receipt_no'=>'INW-'.str_pad((string)$id,6,'0',STR_PAD_LEFT)),array('id'=>$id));
            foreach ($lines as $line) {
                if (!$this->insertRow('inventory_inward_receipt_lines', array('brand_id'=>$brand,'branch_id'=>$branch,'receipt_id'=>$id,'item_id'=>$line['item_id'],
                    'expected_qty'=>$line['expected_qty'],'created_at'=>$now,'updated_at'=>$now))) throw new RuntimeException('Could not create receipt item.');
            }
            $this->taskEvent($context, $id, 'create', '', 'available', null, null);
            $this->commit(); return $this->show($context, $id);
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
    }

    public function claim(array $context, int $id): array
    {
        $this->assertEligibleOperator($context);
        return $this->withLock($id, function() use ($context, $id) {
            $receipt = $this->row($context, $id);
            list($brand, $branch, $stockBrand, $user) = $this->scope($context);
            if ((int) ($receipt['assigned_user_id'] ?? 0) === $user
                && (string) ($receipt['work_state'] ?? '') === 'in_progress') return $this->show($context, $id);
            if (!empty($receipt['assigned_user_id']) || (string) ($receipt['work_state'] ?? '') !== 'available'
                || !in_array((string) $receipt['status'], array('draft','receiving'), true)) {
                throw new RuntimeException('This receiving task has already been claimed or is unavailable. Refresh the task queue.');
            }
            $runs = $this->postingRuns($context, $id);
            $this->assertEditablePostingState($context, $id, $runs);
            $this->beginTransaction();
            try {
                $changed = $this->executeAffectingStatement(
                    "UPDATE inventory_inward_receipts SET assigned_user_id=?, work_state='in_progress', claimed_at=?, updated_at=?
                     WHERE id=? AND brand_id=? AND branch_id=? AND assigned_user_id IS NULL AND work_state='available' AND status IN ('draft','receiving')",
                    array($user, $this->now(), $this->now(), $id, $brand, $branch)
                );
                if ($changed !== 1) throw new RuntimeException('Another operator has already claimed this receipt.');
                $this->taskEvent($context, $id, 'claim', 'available', 'in_progress', null, $user);
                $this->commit();
            } catch (\Throwable $e) { $this->rollback(); throw $e; }
            return $this->show($context, $id);
        });
    }

    public function assign(array $context, int $id, int $userId): array
    {
        if (!$this->isManager($context)) throw new RuntimeException('Only managers can assign receiving tasks.');
        return $this->withLock($id, function() use ($context, $id, $userId) {
            $r = $this->row($context, $id);
            if (!in_array($r['status'], array('draft','receiving'), true)
                || in_array((string) ($r['work_state'] ?? ''), array('submitted','ready_to_post'), true)) {
                throw new RuntimeException('Submitted or completed receiving work cannot be reassigned. Return it for correction first.');
            }
            $this->assertEditablePostingState($context, $id, $this->postingRuns($context, $id));
            list($brand, $branch) = $this->scope($context);
            if ($userId <= 0 || !$this->fetchOne(
                "SELECT e.id FROM inventory_employees e WHERE e.brand_id=? AND e.branch_id=? AND e.factor_user_id=? AND e.access_status='active' AND e.status='active'
                AND EXISTS (SELECT 1 FROM inventory_employee_roles er WHERE er.employee_id=e.id AND er.brand_id=e.brand_id AND er.branch_id=e.branch_id
                 AND er.status='active' AND er.role_key IN ('inventory_operator','inwards_employee','store_keeper','inv_operator')) LIMIT 1",
                array($brand, $branch, $userId))) {
                throw new RuntimeException('Select an active Factor-linked Inventory employee in this branch.');
            }
            $old = (int) ($r['assigned_user_id'] ?? 0);
            $from = (string) ($r['work_state'] ?? 'available');
            $this->beginTransaction();
            try {
                $this->updateRows('inventory_inward_receipts', array(
                    'assigned_user_id'=>$userId, 'work_state'=>'in_progress', 'claimed_at'=>$this->now(),
                    'reviewed_by_user_id'=>null, 'reviewed_at'=>null, 'updated_at'=>$this->now()
                ), array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                $this->taskEvent($context, $id, 'assign', $from, 'in_progress', $old?:null, $userId);
                $this->commit();
            } catch (\Throwable $e) { $this->rollback(); throw $e; }
            return $this->show($context, $id);
        });
    }

    public function release(array $context, int $id, string $reason): array
    {
        if (!$this->isManager($context)) throw new RuntimeException('Only managers can release or reassign a receiving task.');
        $reason = trim($reason);
        if ($reason === '' || strlen($reason) > 500) throw new RuntimeException('Provide a reason for releasing this task (up to 500 characters).');
        return $this->withLock($id, function() use ($context, $id, $reason) {
            $r = $this->row($context, $id);
            $from = (string) ($r['work_state'] ?? '');
            if (!in_array($r['status'], array('draft','receiving'), true)
                || !in_array($from, array('in_progress','needs_correction'), true)) {
                throw new RuntimeException('Only an active, unsubmitted task can be released. Return submitted work for correction first.');
            }
            $this->assertEditablePostingState($context, $id, $this->postingRuns($context, $id));
            list($brand,$branch) = $this->scope($context);
            $this->beginTransaction();
            try {
                $this->updateRows('inventory_inward_receipts', array(
                    'assigned_user_id'=>null, 'work_state'=>'available', 'claimed_at'=>null, 'updated_at'=>$this->now()
                ), array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                $this->taskEvent($context, $id, 'release', $from, 'available', (int)$r['assigned_user_id']?:null, null, $reason);
                $this->commit();
            } catch (\Throwable $e) { $this->rollback(); throw $e; }
            return $this->show($context, $id);
        });
    }

    public function submit(array $context, int $id): array
    {
        return $this->withLock($id, function() use ($context,$id) {
            $r = $this->row($context, $id);
            $this->assertReceivingOwner($context, $r);
            if (!in_array($r['status'], array('draft','receiving'), true)) throw new RuntimeException('This receipt is not open for receiving.');
            $this->assertEditablePostingState($context, $id, $this->postingRuns($context, $id));
            list($brand,$branch,$stockBrand,$user)=$this->scope($context);
            $lines=$this->fetchAll('SELECT received_qty,accepted_qty,updated_at FROM inventory_inward_receipt_lines WHERE receipt_id=? AND brand_id=?',array($id,$brand));
            $since=(string)($r['work_state']==='needs_correction' ? ($r['reviewed_at']??'') : ($r['claimed_at']??''));
            $hasReceiving=false;
            foreach($lines as $line) {
                if ((float)$line['received_qty']>0 && $since!=='' && (string)($line['updated_at']??'')>=$since) {
                    $hasReceiving=true;break;
                }
            }
            if(!$hasReceiving) throw new RuntimeException('Save updated receiving quantities during this claim before submitting to the manager.');
            $this->assertRejectedReady($context, $id, false);
            $detail = $this->show($context, $id);
            foreach ($detail['lines'] as $line) {
                $mode = (string) ($line['scan_mode'] ?? '');
                if (in_array($mode, array('unique','batch_unique'), true)
                    && abs((float)$line['serial_capture_count'] - (float)$line['accepted_qty']) > 0.00001) {
                    throw new RuntimeException('Save the updated unique-unit receiving quantity for ' . (string)$line['item_name'] . ' before submission.');
                }
                if ($mode === 'batch'
                    && abs((float)$line['batch_capture_qty'] - (float)$line['accepted_qty']) > 0.00001) {
                    throw new RuntimeException('Save the updated Batch/Lot receiving quantity for ' . (string)$line['item_name'] . ' before submission.');
                }
            }
            $from=(string)$r['work_state'];
            $this->beginTransaction();
            try {
                $this->updateRows('inventory_inward_receipts', array(
                    'work_state'=>'submitted','submitted_by_user_id'=>$user,'submitted_at'=>$this->now(),
                    'reviewed_by_user_id'=>null,'reviewed_at'=>null,'updated_at'=>$this->now()
                ),array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                $this->taskEvent($context,$id,'submit',$from,'submitted',$user,$user);
                $this->commit();
            } catch (\Throwable $e) { $this->rollback(); throw $e; }
            return $this->show($context,$id);
        });
    }

    public function review(array $context, int $id, string $decision, string $reason = ''): array
    {
        if (!$this->isManager($context)) throw new RuntimeException('Only an Inwards Manager may review submitted receiving work.');
        if (!in_array($decision,array('approve','return'),true)) throw new RuntimeException('Choose approve or return for correction.');
        $reason=trim($reason);
        if ($decision==='return' && $reason==='') throw new RuntimeException('Provide a correction reason for the operator.');
        if (strlen($reason)>500) throw new RuntimeException('Review note must be within 500 characters.');
        return $this->withLock($id,function()use($context,$id,$decision,$reason){
            $r=$this->row($context,$id);
            if ((string)($r['work_state']??'')!=='submitted' || !in_array((string)$r['status'],array('draft','receiving'),true)) {
                throw new RuntimeException('Only submitted receiving work can be reviewed.');
            }
            $this->assertEditablePostingState($context,$id,$this->postingRuns($context,$id));
            list($brand,$branch,$stockBrand,$user)=$this->scope($context);
            if ($decision==='approve') $this->assertRejectedReady($context,$id,true);
            $state=$decision==='approve'?'ready_to_post':'needs_correction';
            $this->beginTransaction();
            try {
                $this->updateRows('inventory_inward_receipts',array(
                    'work_state'=>$state,'reviewed_by_user_id'=>$user,'reviewed_at'=>$this->now(),
                    'review_note'=>$reason,'updated_at'=>$this->now()
                ),array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                $this->taskEvent($context,$id,$decision==='approve'?'approve':'return','submitted',$state,
                    (int)$r['assigned_user_id']?:null,(int)$r['assigned_user_id']?:null,$reason);
                $this->commit();
            } catch (\Throwable $e) { $this->rollback(); throw $e; }
            return $this->show($context,$id);
        });
    }

    public function record(array $context, array $payload): array
    {
        $id = (int) ($payload['receipt_id'] ?? 0);
        return $this->withLock($id, function() use ($context,$payload,$id) {
            $r = $this->row($context,$id);
            $this->assertReceivingOwner($context, $r);
            if (!in_array($r['status'],array('draft','receiving'),true)) throw new RuntimeException('This receipt is no longer editable.');
            $runs = $this->postingRuns($context, $id);
            $this->assertEditablePostingState($context, $id, $runs);
            list($brand,$branch,$stockBrand)=$this->scope($context);
            $lineId=(int)($payload['line_id']??0);
            $line=$this->fetchOne('SELECT * FROM inventory_inward_receipt_lines WHERE id=? AND receipt_id=? AND brand_id=? LIMIT 1',array($lineId,$id,$brand));
            if (!$line) throw new RuntimeException('Item line not found.');

            $item=$this->fetchOne(
                'SELECT id,item_code,item_name,batch_tracking_enabled,serial_tracking_enabled,expiry_tracking_enabled,warranty_tracking_enabled FROM inventory_items WHERE id=? AND brand_id=? LIMIT 1',
                array((int)$line['item_id'],$stockBrand)
            );
            if (!$item) throw new RuntimeException('Item is unavailable.');

            $isSerial=(int)($item['serial_tracking_enabled']??0)===1;
            $isBatch=(int)($item['batch_tracking_enabled']??0)===1;

            $documented=$this->rejectedTotal($context,$id,$lineId);
            $rejected=array_key_exists('rejected_qty',$payload)
                ? round((float)$payload['rejected_qty'],4)
                : round((float)$line['rejected_qty'],4);
            if (!is_finite($rejected) || $rejected<0 || $rejected>999999999)
                throw new RuntimeException('Enter a non-negative rejected quantity.');
            if ($rejected+0.00001<$documented)
                throw new RuntimeException('Rejected quantity cannot be reduced below the '.$this->qtyText($documented).' already documented as damaged goods. Remove unplaced damage records before lowering it.');
            $accepted=(float)($payload['accepted_qty']??0);
            if ($isSerial) {
                $captures=$this->serialCaptures($stockBrand,$id,$lineId,(int)$line['item_id']);
                $accepted=(float)count($captures);
                if ($isBatch) {
                    foreach ($captures as $capture) {
                        if ((int) ($capture['batch_id'] ?? 0) <= 0) throw new RuntimeException('Every captured serial must be assigned to a Batch/Lot.');
                    }
                }
            } elseif ($isBatch) {
                $this->requireBatchSchema();
                $batchCaptures=$this->batchCaptures($stockBrand,$brand,$id,$lineId,(int)$line['item_id'],$runs);
                $accepted=0.0;
                foreach ($batchCaptures as $capture) $accepted += (float) ($capture['quantity'] ?? 0);
            }

            $location=(int)($payload['location_id']??0);
            if (!is_finite($accepted) || !is_finite($rejected) || $accepted<0 || $rejected<0 || $accepted+$rejected > (float)$line['expected_qty']+0.00001) {
                throw new RuntimeException('Accepted plus rejected quantities must not exceed expected quantity.');
            }
            $posted = $this->postedQuantities($runs);
            if ($accepted + 0.00001 < (float) ($posted[$lineId] ?? 0.0)) {
                throw new RuntimeException('Accepted quantity cannot be reduced below stock already posted. Use an audited stock correction instead.');
            }
            if ($accepted>0 && $location<=0 && !($isBatch && !$isSerial)) throw new RuntimeException('Choose a stock-holding location for accepted goods.');
            if ($location>0 && !$this->fetchOne("SELECT id FROM inventory_warehouse_locations WHERE id=? AND brand_id=? AND branch_id=? AND warehouse_id=? AND status='active' AND is_stock_holding=1 AND is_quarantine=0 AND is_qc_hold=0 AND is_receiving_staging=0 AND is_outbound_staging=0 AND LOWER(COALESCE(location_type,'')) NOT IN ('staging','quarantine','receiving_staging','outbound_staging') LIMIT 1",array($location,$stockBrand,$branch,(int)$r['warehouse_id']))) {
                throw new RuntimeException('Choose an authorized stock-holding location in the receiving warehouse.');
            }

            if ($isSerial) {
                if (abs($accepted-round($accepted))>0.00001) throw new RuntimeException('Unique-unit receiving must use whole quantities.');
            }
            // Quantity/shared-code receiving is never blocked by optional Barcode/QR
            // assignment or verification. Batch and unique-unit identities remain enforced.

            $notes=substr(trim((string)($payload['notes']??'')),0,500);
            $this->beginTransaction();
            try {
                $now=$this->now();
                if (!$this->updateRows('inventory_inward_receipt_lines',array(
                    'accepted_qty'=>$accepted,
                    'rejected_qty'=>$rejected,
                    'received_qty'=>$accepted+$rejected,
                    'location_id'=>$location?:null,
                    'notes'=>$notes,
                    'updated_at'=>$now
                ),array('id'=>$lineId,'brand_id'=>$brand))) throw new RuntimeException('Could not save receiving quantities. Please retry.');
                $this->refreshReceiptDiscrepancy($brand,$id);
                $this->commit(); return $this->show($context,$id);
            } catch(\Throwable $e){$this->rollback();throw $e;}
        });
    }

    /** Only the operator owning an editable receipt may create its item-level shared code. */
    public function assignReceivingCode(array $context, array $payload): array
    {
        $receiptId = (int) ($payload['receipt_id'] ?? 0);
        $lineId = (int) ($payload['line_id'] ?? 0);
        if ($receiptId <= 0 || $lineId <= 0) throw new RuntimeException('Select an Inwards receipt item first.');
        return $this->withLock($receiptId, function() use ($context, $payload, $receiptId, $lineId) {
            $receipt = $this->row($context, $receiptId);
            $this->assertReceivingOwner($context, $receipt);
            if (!in_array((string) $receipt['status'], array('draft','receiving'), true)) {
                throw new RuntimeException('Only unposted receiving tasks can assign item codes.');
            }
            $this->assertEditablePostingState($context, $receiptId, $this->postingRuns($context, $receiptId));
            list($brand, $branch, $stockBrand) = $this->scope($context);
            $line = $this->fetchOne(
                'SELECT l.id, l.item_id, i.item_type, i.batch_tracking_enabled, i.serial_tracking_enabled FROM inventory_inward_receipt_lines l '
                . 'INNER JOIN inventory_items i ON i.id=l.item_id AND i.brand_id=? '
                . 'WHERE l.receipt_id=? AND l.id=? AND l.brand_id=? LIMIT 1',
                array($stockBrand, $receiptId, $lineId, $brand)
            );
            if (!$line) throw new RuntimeException('The receipt item is not available in your branch.');
            if ((string)($line['item_type'] ?? '') !== 'finished_goods') throw new RuntimeException('Only Finished Goods may be assigned item Barcode/QR codes.');
            if ((int) $line['batch_tracking_enabled'] === 1 || (int) $line['serial_tracking_enabled'] === 1) {
                throw new RuntimeException('Batch and unique-unit codes must be captured through their existing receiving controls.');
            }
            $kind = strtolower(trim((string) ($payload['identifier_kind'] ?? 'barcode')));
            if (!in_array($kind, array('barcode','qr'), true)) throw new RuntimeException('Choose Barcode or QR Code.');
            $value = trim((string) ($payload['identifier_value'] ?? ''));
            if (strlen($value) > 180) throw new RuntimeException('Code must not exceed 180 characters.');
            if ($kind === 'barcode' && $value !== '' && !preg_match('/^[A-Z0-9 .\$\/+%\-]+$/iD', $value)) {
                throw new RuntimeException('Code 39 barcodes only support letters, digits, spaces, and - . $ / + %. Choose QR Code for other characters.');
            }
            // Serialize assignments for this item across different open receipts too.
            $itemLockKey = 'inventory-code-' . sha1($stockBrand . '|' . (int)$line['item_id']);
            $itemLock = $this->fetchOne('SELECT GET_LOCK(?, 8) AS acquired', array($itemLockKey));
            if ((int)($itemLock['acquired'] ?? 0) !== 1) {
                throw new RuntimeException('Another operator is assigning an identifier to this item. Retry shortly.');
            }
            try {
                $existing = $this->itemIdentifier($stockBrand, (int) $line['item_id']);
                if ($existing) {
                    if ($value !== '' && strtolower((string) $existing['identifier_kind']) === $kind
                        && $this->normalizeScan($value) === $this->normalizeScan((string) $existing['identifier_value'])) {
                        return $this->show($context, $receiptId);
                    }
                    throw new RuntimeException('This item already has an active code. Use Codes & Labels to replace or manage its existing assignment.');
                }
                // The canonical identifier lifecycle performs global code uniqueness checks and records audit events.
                (new InventoryIdentifierModel())->saveLifecycleIdentifier($context, array(
                    'entity_type' => 'item',
                    'entity_id' => (int) $line['item_id'],
                    'identifier_kind' => $kind,
                    'identifier_value' => $value,
                    'is_primary' => 1,
                    'verification_state' => 'unverified',
                    'assignment_source' => 'manual',
                    'notes' => 'Assigned during Inwards receipt #' . $receiptId,
                ));
                return $this->show($context, $receiptId);
            } finally {
                $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($itemLockKey));
            }
        });
    }

    /** Print is explicitly limited to codes belonging to items/units/lots on this receipt. */
    public function printReceivingLabel(array $context, array $payload): array
    {
        $receiptId = (int) ($payload['receipt_id'] ?? 0);
        $lineId = (int) ($payload['line_id'] ?? 0);
        $identifierId = (int) ($payload['identifier_id'] ?? 0);
        $copies = (int) ($payload['copies'] ?? 1);
        if ($receiptId <= 0 || $lineId <= 0 || $identifierId <= 0 || $copies < 1 || $copies > 100) {
            throw new RuntimeException('Select a receipt label and a print quantity from 1 to 100.');
        }
        return $this->withLock($receiptId, function() use ($context, $receiptId, $lineId, $identifierId, $copies) {
            $receipt = $this->row($context, $receiptId);
            if (!$this->isManager($context)) {
                $perms = (array) ($context['permissions'] ?? array());
                if (!in_array('inventory.*', $perms, true) && !in_array('inventory.inwards.execute', $perms, true)) {
                    throw new RuntimeException('Inwards execution permission is required to print receipt labels.');
                }
                $this->assertReceivingOwner($context, $receipt);
            }
            list($brand, $branch, $stockBrand) = $this->scope($context);
            $line = $this->fetchOne(
                'SELECT id, item_id, item_id AS linked_item_id FROM inventory_inward_receipt_lines '
                . 'WHERE id=? AND receipt_id=? AND brand_id=? LIMIT 1',
                array($lineId, $receiptId, $brand)
            );
            if (!$line) throw new RuntimeException('This item is not in the selected receipt.');
            $code = $this->fetchOne(
                "SELECT id, entity_type, entity_id, identifier_kind, identifier_value, status
                 FROM inventory_identifiers WHERE brand_id=? AND id=? LIMIT 1",
                array($stockBrand, $identifierId)
            );
            if (!$code || (string) $code['status'] !== 'active'
                || !in_array((string) $code['identifier_kind'], array('barcode','qr'), true)) {
                throw new RuntimeException('Only active Barcode/QR labels can be printed.');
            }
            $entityType = (string) $code['entity_type'];
            $entityId = (int) $code['entity_id'];
            $valid = $entityType === 'item' && $entityId === (int) $line['item_id'];
            if ($entityType === 'serial') {
                $valid = (bool) $this->fetchOne(
                    "SELECT id FROM inventory_serial_numbers WHERE id=? AND brand_id=? AND item_id=?
                       AND reference_type='inventory_inward' AND reference_id=? LIMIT 1",
                    array($entityId, $stockBrand, (int) $line['item_id'], $receiptId)
                );
                if ($valid) {
                    $valid = (bool) $this->fetchOne(
                        "SELECT id FROM inventory_identifiers WHERE brand_id=? AND id=?
                           AND source_reference_table='inventory_inward_receipt_lines' AND source_reference_id=? LIMIT 1",
                        array($stockBrand, $identifierId, $lineId)
                    );
                }
            } elseif ($entityType === 'batch') {
                $valid = $this->batchSchemaReady() && (bool) $this->fetchOne(
                    'SELECT id FROM inventory_inward_batch_captures WHERE receipt_id=? AND line_id=? AND brand_id=? AND batch_id=? LIMIT 1',
                    array($receiptId, $lineId, $brand, $entityId)
                );
            }
            if (!$valid) throw new RuntimeException('This code is not linked to the selected receipt line.');
            // Record the print request in the existing canonical identifier audit trail.
            $printed = (new InventoryIdentifierModel())->markPrinted($context, array('id'=>$identifierId, 'copies'=>$copies));
            return array(
                'id'=>$identifierId, 'identifier_kind'=>(string)$code['identifier_kind'],
                'identifier_value'=>(string)$code['identifier_value'], 'copies'=>$copies,
                'item_id'=>(int)$line['item_id'], 'receipt_id'=>$receiptId, 'identifier'=>$printed,
            );
        });
    }

    public function cancel(array $context, int $id): array
    {
        if (!$this->isManager($context)) throw new RuntimeException('Only managers can cancel unposted receipts.');
        return $this->withLock($id, function() use ($context,$id) {
            $r=$this->row($context,$id);
            if (!in_array($r['status'],array('draft','receiving'),true)) throw new RuntimeException('Posted receipts cannot be cancelled.');
            if (in_array((string) ($r['work_state'] ?? ''),array('submitted','ready_to_post'),true)) throw new RuntimeException('Submitted receiving work must be returned for correction before cancellation.');
            $runs = $this->postingRuns($context, $id);
            $this->assertEditablePostingState($context, $id, $runs);
            if ($this->postedQuantities($runs)) {
                throw new RuntimeException('This receipt already added stock. It cannot be cancelled; complete pending quantities or use an audited return/correction.');
            }
            foreach ($this->rejectedRows($context,$id) as $rejected) {
                if (!empty($rejected['placed_at'])) throw new RuntimeException('Physically held rejected goods must be resolved through an audited process before cancelling this receipt.');
            }
            list($brand,$branch,$stockBrand) = $this->scope($context);
            $this->beginTransaction();
            try {
                $this->discardPendingSerialsForReceipt($stockBrand, $id);
                if ($this->batchSchemaReady()) {
                    $this->executeStatement('DELETE FROM inventory_inward_batch_captures WHERE receipt_id=? AND brand_id=?', array($id, $brand));
                }
                if ($this->identitySchemaReady()) {
                    $this->executeStatement(
                        'UPDATE inventory_inward_receipt_lines SET scan_identifier_id=NULL, scan_verified_at=NULL, updated_at=? WHERE receipt_id=? AND brand_id=?',
                        array($this->now(), $id, $brand)
                    );
                }
                $this->updateRows('inventory_inward_receipts',array('status'=>'cancelled','work_state'=>'cancelled','updated_at'=>$this->now()),array('id'=>$id));
                $this->taskEvent($context,$id,'cancel',(string)($r['work_state']??''),'cancelled',
                    (int)$r['assigned_user_id']?:null,(int)$r['assigned_user_id']?:null,'Cancelled by manager');
                $this->commit();
            } catch (\Throwable $e) {
                $this->rollback();
                throw $e;
            }
            return $this->show($context,$id);
        });
    }

    /**
     * Every confirmation posts only new accepted quantities. A durable pending
     * run freezes the exact posting payload so HTTP retries cannot post twice.
     * The parent receipt stays open until the entire expected delivery has
     * been received (accepted or rejected).
     */
    public function confirm(array $context, int $id): array
    {
        if (!$this->isManager($context)) throw new RuntimeException('Final stock confirmation requires Inwards Manager access.');
        return $this->withLock($id, function() use ($context, $id) {
            $r = $this->row($context, $id);
            list($brand, $branch, $stockBrand, $user) = $this->scope($context);
            if ($r['status'] === 'posted') {
                $this->beginTransaction();
                try {
                    $this->alignReceiptLedgerBranches($context, $r);
                    $this->commit();
                } catch (\Throwable $e) { $this->rollback(); throw $e; }
                return $this->show($context, $id);
            }
            if (!in_array($r['status'], array('draft', 'receiving'), true)) throw new RuntimeException('This receipt cannot be posted.');
            $runs = $this->postingRuns($context, $id);
            if ((string) ($r['work_state'] ?? '') !== 'ready_to_post'
                && !$this->pendingRun($runs) && !$this->legacyVoucher($context, $id, $runs)) {
                throw new RuntimeException('Review and approve the operator submission before confirming stock.');
            }

            // Previous patch posted a single voucher before updating the receipt.
            // Recover that old operation; never create another posting for it.
            $legacy = $this->legacyVoucher($context, $id, $runs);
            if ($legacy) {
                $this->beginTransaction();
                try {
                    $this->alignPostedStockBranch($brand, $branch, (int) $legacy['id']);
                    $receiptUpdated = $this->updateRows('inventory_inward_receipts', array(
                        'status'=>'posted', 'work_state'=>'completed', 'stock_voucher_id'=>(int) $legacy['id'],
                        'stock_voucher_no'=>(string) $legacy['voucher_no'],
                        'posted_at'=>$legacy['posted_at'] ?: $this->now(),
                        'posted_by_user_id'=>(int) ($legacy['posted_by_user_id'] ?: $user),
                        'updated_at'=>$this->now()
                    ), array('id'=>$id, 'brand_id'=>$brand, 'branch_id'=>$branch));
                    if (!$receiptUpdated) throw new RuntimeException('Existing stock voucher found; receipt status needs retry.');
                    $this->commit();
                } catch (\Throwable $e) { $this->rollback(); throw $e; }
                return $this->show($context, $id);
            }

            $this->assertRejectedReady($context,$id,true);
            $run = $this->pendingRun($runs);
            if ($run) {
                $snapshot = json_decode((string) $run['items_json'], true);
                if (!is_array($snapshot) || !$snapshot) throw new RuntimeException('Pending receipt posting payload is invalid.');
                $key = (string) $run['posting_key'];
            } else {
                $detail = $this->show($context, $id);
                $posted = $this->postedQuantities($runs);
                $snapshot = array();
                foreach ($detail['lines'] as $line) {
                    if (count($snapshot) >= 100) break;
                    $lineId = (int) $line['id'];
                    $itemId = (int) $line['item_id'];
                    $accepted = (float) $line['accepted_qty'];
                    $already = (float) ($posted[$lineId] ?? 0.0);
                    $qty = round($accepted - $already, 4);
                    if ($qty < -0.00001) throw new RuntimeException('Received quantities conflict with already posted stock.');
                    if ($qty <= 0) continue;
                    if ((int) $line['location_id'] <= 0 && !((int) ($line['batch_tracking_enabled'] ?? 0) === 1 && (int) ($line['serial_tracking_enabled'] ?? 0) !== 1)) throw new RuntimeException('Accepted item is missing a stock location.');

                    $isBatch = (int) ($line['batch_tracking_enabled'] ?? 0) === 1;
                    $isSerial = (int) ($line['serial_tracking_enabled'] ?? 0) === 1;

                    if ($isBatch && !$isSerial) {
                        $this->requireBatchSchema();
                        $captures = $this->batchCaptures($stockBrand, $brand, $id, $lineId, $itemId, $runs);
                        if (!$captures) throw new RuntimeException('Capture at least one Batch/Lot before confirming ' . (string) $line['item_name'] . '.');
                        $remainingSlots = 100 - count($snapshot);
                        $pendingTotal = 0.0;
                        foreach ($captures as $capture) $pendingTotal += (float) ($capture['pending_qty'] ?? 0);
                        if (abs($pendingTotal - $qty) > 0.0001) {
                            throw new RuntimeException('Batch/Lot capture quantities do not match the saved accepted quantity for ' . (string) $line['item_name'] . '. Save Receiving again.');
                        }
                        foreach ($captures as $capture) {
                            if ($remainingSlots <= 0) break;
                            $pendingQty = round((float) ($capture['pending_qty'] ?? 0), 4);
                            if ($pendingQty <= 0) continue;
                            if ((int) ($capture['location_id'] ?? 0) <= 0) throw new RuntimeException('Batch/Lot ' . (string) $capture['batch_no'] . ' is missing a putaway location.');
                            $snapshot[] = array(
                                'line_id'=>$lineId,
                                'batch_capture_id'=>(int) $capture['id'],
                                'item_id'=>$itemId,
                                'location_id'=>(int) $capture['location_id'],
                                'batch_id'=>(int) $capture['batch_id'],
                                'quantity'=>$pendingQty,
                                'remarks'=>trim((string) ($line['notes'] ?? ''))
                            );
                            $remainingSlots--;
                        }
                        continue;
                    }

                    if ($isSerial) {
                        if (abs($qty - round($qty)) > 0.00001) {
                            throw new RuntimeException('Unique-unit receiving must post whole units.');
                        }
                        $pending = $this->pendingSerialCaptures($stockBrand, $id, $lineId, $itemId);
                        $needed = (int) round($qty);
                        if (count($pending) < $needed) {
                            throw new RuntimeException('Captured serial identities do not match the accepted quantity for ' . (string) $line['item_name'] . '.');
                        }
                        $remainingSlots = 100 - count($snapshot);
                        $postNow = min($needed, $remainingSlots);
                        for ($i = 0; $i < $postNow; $i++) {
                            $capture = $pending[$i];
                            $snapshot[] = array(
                                'line_id'=>$lineId,
                                'item_id'=>$itemId,
                                'location_id'=>(int) $line['location_id'],
                                'batch_id'=>(int) ($capture['batch_id'] ?? 0),
                                'serial_id'=>(int) $capture['serial_id'],
                                'quantity'=>1,
                                'remarks'=>trim((string) ($line['notes'] ?? ''))
                            );
                        }
                        continue;
                    }

                    // A shared Barcode/QR is optional metadata at receiving/posting time.
                    // All mandatory batch and serial validations happen earlier in this loop.
                    $snapshot[] = array(
                        'line_id'=>$lineId, 'item_id'=>$itemId,
                        'location_id'=>(int) $line['location_id'], 'quantity'=>$qty,
                        'remarks'=>trim((string) ($line['notes'] ?? ''))
                    );
                }
                if (!$snapshot) {
                    $allComplete = true;
                    $hasReceived = false;
                    foreach ($detail['lines'] as $line) {
                        if ((float)$line['received_qty'] > 0) $hasReceived = true;
                        if ((float)$line['received_qty'] + 0.00001 < (float)$line['expected_qty']
                            || (float)($posted[(int)$line['id']] ?? 0.0) + 0.00001 < (float)$line['accepted_qty']) {
                            $allComplete = false;
                        }
                    }
                    if ($hasReceived && $allComplete) {
                        $this->beginTransaction();
                        try {
                            $this->alignReceiptLedgerBranches($context, $r);
                            $this->assertLedgerCoversPostedRuns($context, $id, $brand, $branch);
                            $this->updateRows('inventory_inward_receipts', array(
                                'status'=>'posted','work_state'=>'completed','posted_at'=>$this->now(),
                                'posted_by_user_id'=>$user,'updated_at'=>$this->now()
                            ), array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                            $this->taskEvent($context,$id,'complete_without_new_stock','ready_to_post','completed',
                                (int)$r['assigned_user_id']?:null,(int)$r['assigned_user_id']?:null,
                                'No additional accepted stock to post; receipt quantities are fully accounted for');
                            $this->commit();
                        } catch (\Throwable $e) { $this->rollback(); throw $e; }
                        return $this->show($context,$id);
                    }
                    if ($hasReceived) {
                        // An operator may submit only rejected quantities in this cycle. Manager
                        // acceptance reopens the outstanding quantity without inventing a stock voucher.
                        $this->beginTransaction();
                        try {
                            $this->updateRows('inventory_inward_receipts', array(
                                'status'=>'receiving','work_state'=>'available','assigned_user_id'=>null,
                                'claimed_at'=>null,'updated_at'=>$this->now()
                            ), array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch));
                            $this->taskEvent($context,$id,'review_cycle_no_stock','ready_to_post','available',
                                (int)$r['assigned_user_id']?:null,null,'Reviewed quantities contained no new accepted stock; remaining receipt reopened');
                            $this->commit();
                        } catch (\Throwable $e) { $this->rollback(); throw $e; }
                        return $this->show($context,$id);
                    }
                    throw new RuntimeException('There is no receiving work to finalize.');
                }
                // The named per-receipt lock serializes run number allocation.
                $nextRun = count($runs) + 1;
                $key = 'inwards-v2-' . $brand . '-' . $id . '-run-' . $nextRun;
                $this->beginTransaction();
                try {
                    $runId = $this->insertRow('inventory_inward_posting_runs', array(
                        'brand_id'=>$brand, 'branch_id'=>$branch, 'receipt_id'=>$id,
                        'sequence_no'=>$nextRun, 'posting_key'=>$key, 'status'=>'pending',
                        'items_json'=>json_encode($snapshot), 'created_by_user_id'=>$user,
                        'created_at'=>$this->now(), 'updated_at'=>$this->now()
                    ));
                    if (!$runId) throw new RuntimeException('Unable to stage receipt posting. Apply the partial receiving SQL migration first.');
                    $this->commit();
                    $run = array('id'=>$runId, 'posting_key'=>$key, 'items_json'=>json_encode($snapshot));
                } catch (\Throwable $e) { $this->rollback(); throw $e; }
            }

            // Exactly the same frozen snapshot and key are used on every retry.
            $result = $this->saveStockIn($context, array(
                'warehouse_id'=>(int) $r['warehouse_id'],
                'reference_type'=>'inventory_inward', 'reference_id'=>$id,
                'reference_text'=>$r['receipt_no'] . ' / ' . $r['source_reference'],
                'idempotency_key'=>$key, 'items'=>$snapshot
            ));
            if (empty($result['voucher_id'])) throw new RuntimeException('Stock engine did not return a posted voucher.');

            $this->beginTransaction();
            try {
                $this->alignPostedStockBranch($brand, $branch, (int) $result['voucher_id']);
                $runUpdated = $this->updateRows('inventory_inward_posting_runs', array(
                    'status'=>'posted', 'stock_voucher_id'=>(int) $result['voucher_id'],
                    'stock_voucher_no'=>(string) ($result['voucher_no'] ?? ''),
                    'posted_by_user_id'=>$user, 'posted_at'=>$this->now(), 'updated_at'=>$this->now()
                ), array('id'=>(int) $run['id'], 'receipt_id'=>$id, 'status'=>'pending'));
                if (!$runUpdated) throw new RuntimeException('Stock posted; the receipt posting status needs retry.');
                $this->assertLedgerCoversPostedRuns($context, $id, $brand, $branch);

                $allRuns = $this->postingRuns($context, $id);
                $posted = $this->postedQuantities($allRuns);
                $fullDelivery = true;
                $lines = $this->fetchAll('SELECT id, expected_qty, received_qty, accepted_qty FROM inventory_inward_receipt_lines WHERE receipt_id=? AND brand_id=?', array($id,$brand));
                foreach ($lines as $line) {
                    if ((float) $line['received_qty'] + 0.00001 < (float) $line['expected_qty']
                        || (float) ($posted[(int) $line['id']] ?? 0.0) + 0.00001 < (float) $line['accepted_qty']) {
                        $fullDelivery = false;
                        break;
                    }
                }
                $unpostedAccepted = false;
                foreach ($lines as $line) {
                    if ((float) $line['accepted_qty'] > (float) ($posted[(int)$line['id']] ?? 0.0) + 0.00001) {
                        $unpostedAccepted = true; break;
                    }
                }
                $nextWork = $fullDelivery ? 'completed' : ($unpostedAccepted ? 'ready_to_post' : 'available');
                $receiptUpdated = $this->updateRows('inventory_inward_receipts', array(
                    'work_state'=>$nextWork,
                    'assigned_user_id'=>$nextWork==='available' ? null : $r['assigned_user_id'],
                    'claimed_at'=>$nextWork==='available' ? null : $r['claimed_at'],
                    'status'=>$fullDelivery ? 'posted' : 'receiving',
                    'stock_voucher_id'=>(int) $result['voucher_id'],
                    'stock_voucher_no'=>(string) ($result['voucher_no'] ?? ''),
                    'posted_at'=>$this->now(), 'posted_by_user_id'=>$user,
                    'updated_at'=>$this->now()
                ), array('id'=>$id, 'brand_id'=>$brand, 'branch_id'=>$branch));
                if (!$receiptUpdated) throw new RuntimeException('Stock posted; parent receipt status needs retry.');
                $this->taskEvent($context,$id,'confirm','ready_to_post',$nextWork,
                    (int)$r['assigned_user_id']?:null,$nextWork==='available'?null:((int)$r['assigned_user_id']?:null),
                    $fullDelivery?'Receipt completed':($unpostedAccepted?'Additional accepted units pending confirmation':'Partial receipt reopened for remaining quantities'));
                $this->commit();
            } catch (\Throwable $e) { $this->rollback(); throw $e; }
            return $this->show($context, $id);
        });
    }

}
