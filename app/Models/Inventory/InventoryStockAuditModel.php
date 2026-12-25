<?php

namespace App\Models\Inventory;

class InventoryStockAuditModel extends InventoryStockControlModel
{
    public function listAudits(array $context): array
    {
        $this->ensureTables();
        $brandId = $this->scopeBrand($context);
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $audits = $this->fetchAll(
            "SELECT a.*, w.warehouse_code, w.warehouse_name,
                    (SELECT COUNT(*) FROM inventory_stock_audit_lines l WHERE l.audit_id = a.id) AS line_count,
                    (SELECT COUNT(*) FROM inventory_stock_audit_lines l WHERE l.audit_id = a.id AND l.line_status = 'pending') AS pending_count,
                    (SELECT COUNT(*) FROM inventory_stock_audit_lines l WHERE l.audit_id = a.id AND l.line_status IN ('short','excess')) AS open_variance_count
             FROM inventory_stock_audits a
             LEFT JOIN inventory_warehouses w ON w.id = a.warehouse_id AND w.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.branch_id = ?
             ORDER BY a.id DESC
             LIMIT 200",
            array($brandId, $branchId)
        );

        return array(
            'audits' => $audits,
            'warehouses' => $this->auditWarehouses($brandId, $branchId),
        );
    }

    public function openAudit(array $context, array $payload): array
    {
        $this->ensureTables();
        $brandId = $this->scopeBrand($context);
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        $userId = (int) ($context['user_id'] ?? 0);
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $auditDate = trim((string) ($payload['audit_date'] ?? ''));
        $notes = $this->nullIfEmpty($payload['notes'] ?? '');
        if ($this->brandMissing($brandId)) {
            throw new \RuntimeException('Invalid inventory brand context.');
        }
        if ($warehouseId <= 0) {
            throw new \RuntimeException('Select a warehouse to audit.');
        }
        if ($auditDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $auditDate)) {
            $auditDate = $this->today();
        }

        $warehouse = $this->fetchOne(
            "SELECT id, warehouse_name FROM inventory_warehouses
             WHERE id = ? AND brand_id = ? AND branch_id = ? AND status = 'active' LIMIT 1",
            array($warehouseId, $brandId, $branchId)
        );
        if (empty($warehouse['id'])) {
            throw new \RuntimeException('That warehouse is not active for this branch.');
        }

        $open = $this->fetchOne(
            "SELECT id, audit_no FROM inventory_stock_audits
             WHERE brand_id = ? AND branch_id = ? AND warehouse_id = ? AND status IN ('counting','review')
             LIMIT 1",
            array($brandId, $branchId, $warehouseId)
        );
        if (!empty($open['id'])) {
            throw new \RuntimeException('Audit ' . $open['audit_no'] . ' is still open for this warehouse. Finish or cancel it first.');
        }

        $balances = $this->fetchAll(
            "SELECT b.id, b.item_id, b.location_id, COALESCE(b.batch_id, 0) AS batch_id,
                    b.quantity_on_hand, b.reserved_quantity, b.average_cost, i.standard_cost
             FROM inventory_stock_balances b
             INNER JOIN inventory_items i ON i.id = b.item_id AND i.brand_id = b.brand_id AND i.status = 'active'
             INNER JOIN inventory_warehouse_locations l ON l.id = b.location_id AND l.brand_id = b.brand_id
             WHERE b.brand_id = ? AND b.branch_id = ? AND b.warehouse_id = ? AND b.status = 'active'
               AND b.quantity_on_hand > 0.00001
               AND COALESCE(b.serial_id, 0) = 0
               AND l.status = 'active'
               AND COALESCE(l.is_stock_holding, 1) = 1
               AND COALESCE(l.is_quarantine, 0) = 0
               AND COALESCE(l.is_qc_hold, 0) = 0
               AND COALESCE(l.is_receiving_staging, 0) = 0
               AND COALESCE(l.is_outbound_staging, 0) = 0 AND l.location_type <> 'employee_custody' AND l.is_pickable=1
             ORDER BY i.item_name ASC, l.location_code ASC",
            array($brandId, $branchId, $warehouseId)
        );
        if (!$balances) {
            throw new \RuntimeException('This warehouse has no on-hand stock in a stock-holding location to audit.');
        }

        $now = $this->now();
        $this->beginTransaction();
        try {
            $auditId = $this->insertRow('inventory_stock_audits', array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'audit_no' => 'TMP-' . str_replace('.', '', uniqid('', true)),
                'warehouse_id' => $warehouseId,
                'audit_date' => $auditDate,
                'status' => 'counting',
                'notes' => $notes,
                'opened_by_user_id' => $userId > 0 ? $userId : null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($auditId <= 0) {
                throw new \RuntimeException('Unable to open the stock audit.');
            }
            $auditNo = 'AUD-' . str_pad((string) $auditId, 6, '0', STR_PAD_LEFT);
            if (!$this->updateRows('inventory_stock_audits', array('audit_no' => $auditNo, 'updated_at' => $now), array('id' => $auditId, 'brand_id' => $brandId))) {
                throw new \RuntimeException('Unable to number the stock audit.');
            }
            foreach ($balances as $balance) {
                $cost = (float) ($balance['average_cost'] ?? 0);
                if ($cost <= 0) {
                    $cost = (float) ($balance['standard_cost'] ?? 0);
                }
                $lineId = $this->insertRow('inventory_stock_audit_lines', array(
                    'brand_id' => $brandId,
                    'branch_id' => $branchId,
                    'audit_id' => $auditId,
                    'balance_id' => (int) $balance['id'],
                    'item_id' => (int) $balance['item_id'],
                    'warehouse_id' => $warehouseId,
                    'location_id' => (int) $balance['location_id'],
                    'batch_id' => (int) ($balance['batch_id'] ?? 0),
                    'system_qty' => (float) $balance['quantity_on_hand'],
                    'reserved_qty' => (float) ($balance['reserved_quantity'] ?? 0),
                    'unit_cost' => $cost,
                    'line_status' => 'pending',
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                if ($lineId <= 0) {
                    throw new \RuntimeException('Unable to freeze the system stock for this audit.');
                }
            }
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }

        return $this->showAudit($context, $auditId);
    }

    public function showAudit(array $context, int $auditId): array
    {
        $this->ensureTables();
        $audit = $this->auditHeader($context, $auditId);
        $lines = $this->fetchAll(
            "SELECT l.*, i.item_code, i.sku, i.item_name, u.unit_short_name,
                    loc.location_code, loc.location_name, b.quantity_on_hand AS current_qty
             FROM inventory_stock_audit_lines l
             INNER JOIN inventory_items i ON i.id = l.item_id AND i.brand_id = l.brand_id
             LEFT JOIN inventory_units u ON u.id = i.unit_id AND u.brand_id = i.brand_id
             LEFT JOIN inventory_warehouse_locations loc ON loc.id = l.location_id AND loc.brand_id = l.brand_id
             LEFT JOIN inventory_stock_balances b ON b.id = l.balance_id AND b.brand_id = l.brand_id
             WHERE l.audit_id = ? AND l.brand_id = ?
             ORDER BY i.item_name ASC, loc.location_code ASC, l.id ASC",
            array($auditId, $audit['brand_id'])
        );

        return array(
            'audit' => $audit,
            'lines' => $lines,
            'summary' => $this->summarizeLines($lines),
        );
    }

    public function saveCounts(array $context, array $payload): array
    {
        $auditId = (int) ($payload['audit_id'] ?? 0);
        $audit = $this->auditHeader($context, $auditId);
        if ($audit['status'] !== 'counting') {
            throw new \RuntimeException('Counts can only be saved while the audit is still being counted.');
        }
        $incoming = isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array();
        if (!$incoming) {
            throw new \RuntimeException('Enter at least one counted quantity.');
        }
        $userId = (int) ($context['user_id'] ?? 0);
        $now = $this->now();
        $saved = 0;
        $this->beginTransaction();
        try {
        $lock=$this->fetchOne('SELECT status FROM inventory_stock_audits WHERE id=? AND brand_id=? AND branch_id=? FOR UPDATE',[$auditId,$audit['brand_id'],$audit['branch_id']]);
        if (($lock['status']??'')!=='counting') throw new \RuntimeException('Audit is no longer editable.');
        foreach ($incoming as $row) {
            if (!is_array($row)) {
                continue;
            }
            $lineId = (int) ($row['id'] ?? 0);
            if ($lineId <= 0 || !array_key_exists('counted_qty', $row)) {
                continue;
            }
            $line = $this->fetchOne(
                "SELECT * FROM inventory_stock_audit_lines WHERE id = ? AND audit_id = ? AND brand_id = ? LIMIT 1",
                array($lineId, $auditId, $audit['brand_id'])
            );
            if (empty($line['id']) || (string) $line['line_status'] === 'posted') {
                continue;
            }
            if (!empty($line['damage_placement_confirmed']) && isset($row['damaged_qty']) && abs((float)$line['damaged_qty']-(float)$row['damaged_qty'])>0.00001) throw new \RuntimeException('Confirmed quarantine placement cannot be changed by editing the count. Contact the manager.');
            $raw = $row['counted_qty'];
            if ($raw === '' || $raw === null) {
                if ((float)($row['damaged_qty']??$line['damaged_qty']??0)>0) throw new \RuntimeException('Enter the physical total for damaged stock.');
                if ($this->executeAffectingStatement(
                    "UPDATE inventory_stock_audit_lines
                     SET counted_qty = NULL, damaged_qty=0, damage_placement_confirmed=0, variance_qty = NULL, line_status = 'pending', post_error = NULL,
                         counted_by_user_id = NULL, counted_at = NULL, updated_at = ?
                     WHERE id = ? AND brand_id = ? AND line_status <> 'posted'",
                    array($now, $lineId, $audit['brand_id'])
                )<0) throw new \RuntimeException('Unable to clear the count.');
                $saved++;
                continue;
            }
            if (!is_numeric($raw)) {
                throw new \RuntimeException('Counted quantity must be a number.');
            }
            $counted = (float) $raw;
            if ($counted < 0 || $counted > 999999999) {
                throw new \RuntimeException('Counted quantity is out of range.');
            }
            $dr=$row['damaged_qty']??($line['damaged_qty']??0);
            if (!is_numeric($dr)||!is_finite((float)$dr)||($damaged=round((float)$dr,4))<0||$damaged>$counted) throw new \RuntimeException('Damaged quantity must be between zero and the total physical count.');
            if ($damaged>0) {
                $lockedBalance=$this->fetchOne("SELECT quantity_on_hand FROM inventory_stock_balances WHERE id=? AND brand_id=? AND branch_id=? AND status='active' FOR UPDATE",[$line['balance_id'],$audit['brand_id'],$audit['branch_id']]);
                if (!$lockedBalance||abs((float)$lockedBalance['quantity_on_hand']-(float)$line['system_qty'])>0.00001) throw new \RuntimeException('Stock changed since audit opening. Recount before segregating damaged goods.');
            }
            if ($damaged>0&&empty($row['damage_placement_confirmed'])&&empty($line['damage_placement_confirmed'])) throw new \RuntimeException('Confirm damaged goods are placed in quarantine before saving the count.');
            $system = (float) $line['system_qty'];
            $variance = $counted - $system;
            $status = 'matched';
            if ($variance > 0.0001) {
                $status = 'excess';
            } elseif ($variance < -0.0001) {
                $status = 'short';
            } else {
                $variance = 0.0;
            }
            if (!$this->updateRows('inventory_stock_audit_lines', array(
                'counted_qty' => $counted,
                'damaged_qty'=>$damaged, 'damage_placement_confirmed'=>$damaged>0?1:0,
                'variance_qty' => $variance,
                'line_status' => $status,
                'post_error' => null,
                'counted_by_user_id' => $userId > 0 ? $userId : null,
                'counted_at' => $now,
                'updated_at' => $now,
            ), array('id' => $lineId, 'brand_id' => $audit['brand_id']))) throw new \RuntimeException('Unable to save audit count.');
            $saved++;
        }
        if ($saved === 0) {
            throw new \RuntimeException('No open audit lines were updated.');
        }

        $this->commit();
        } catch (\Throwable $e) {$this->rollback();throw $e;}
        return $this->showAudit($context, $auditId);
    }

    public function submitAudit(array $context, array $payload): array
    {
        $auditId = (int) ($payload['audit_id'] ?? 0);
        $audit = $this->auditHeader($context, $auditId);
        $this->beginTransaction();
        try {
        $head=$this->fetchOne('SELECT status FROM inventory_stock_audits WHERE id=? AND brand_id=? AND branch_id=? FOR UPDATE',[$auditId,$audit['brand_id'],$audit['branch_id']]);
        $audit['status']=$head['status']??'';
        if ($audit['status'] !== 'counting') {
            throw new \RuntimeException('Only an audit that is still being counted can be submitted for review.');
        }
        $counted = $this->fetchOne(
            "SELECT COUNT(*) AS c FROM inventory_stock_audit_lines WHERE audit_id = ? AND brand_id = ? AND line_status <> 'pending'",
            array($auditId, $audit['brand_id'])
        );
        if ((int) ($counted['c'] ?? 0) < 1) {
            throw new \RuntimeException('Count at least one line before submitting the audit.');
        }
        $pending=$this->fetchOne("SELECT id FROM inventory_stock_audit_lines WHERE audit_id=? AND brand_id=? AND line_status='pending' LIMIT 1",[$auditId,$audit['brand_id']]);
        if ($pending) throw new \RuntimeException('Complete all counts before submitting for review.');
        $now = $this->now();
        $userId = (int) ($context['user_id'] ?? 0);
        if (!$this->updateRows('inventory_stock_audits', array(
            'status' => 'review',
            'submitted_by_user_id' => $userId > 0 ? $userId : null,
            'submitted_at' => $now,
            'updated_at' => $now,
        ), array('id' => $auditId, 'brand_id' => $audit['brand_id']))) throw new \RuntimeException('Unable to update audit status.');

        $this->commit();
        } catch (\Throwable $e) {$this->rollback();throw $e;}
        return $this->showAudit($context, $auditId);
    }

    public function postAudit(array $context, array $payload): array
    {
        $auditId = (int) ($payload['audit_id'] ?? 0);
        $audit = $this->auditHeader($context, $auditId);
        if ($audit['status'] !== 'review') {
            throw new \RuntimeException('Submit the count for review before posting variances.');
        }
        $lines = $this->fetchAll(
            "SELECT * FROM inventory_stock_audit_lines
             WHERE audit_id = ? AND brand_id = ? AND (line_status IN ('short','excess') OR (line_status='matched' AND damaged_qty>0)) AND posted_voucher_id IS NULL",
            array($auditId, $audit['brand_id'])
        );
        $failures = array();
        $posted = 0;
        foreach ($lines as $line) {
            $this->beginTransaction();
            try {
                $head=$this->fetchOne('SELECT status FROM inventory_stock_audits WHERE id=? AND brand_id=? AND branch_id=? FOR UPDATE',[$auditId,$audit['brand_id'],$audit['branch_id']]);
                if (($head['status']??'')!=='review') throw new \RuntimeException('Audit is no longer in review.');
                $line=$this->fetchOne('SELECT * FROM inventory_stock_audit_lines WHERE id=? AND audit_id=? AND brand_id=? FOR UPDATE',[$line['id'],$auditId,$audit['brand_id']]);
                if ($line['line_status']==='posted') {$this->commit();continue;}
                $w=$this->fetchOne("SELECT id FROM inventory_warehouses WHERE id=? AND brand_id=? AND branch_id=? AND status='active' FOR UPDATE",[$line['warehouse_id'],$audit['brand_id'],$audit['branch_id']]);
                if (!$w) throw new \RuntimeException('Warehouse is no longer active.');
                $b=$this->fetchOne("SELECT * FROM inventory_stock_balances WHERE id=? AND brand_id=? AND branch_id=? AND status='active' FOR UPDATE",[$line['balance_id'],$audit['brand_id'],$audit['branch_id']]);
                if (!$b||abs((float)$b['quantity_on_hand']-(float)$line['system_qty'])>0.00001) throw new \RuntimeException('Stock changed since this audit was opened; reconcile and recount before posting.');
                $damage=(float)($line['damaged_qty']??0);
                if ((float)$line['counted_qty']-$damage<(float)$b['reserved_quantity']-0.00001) throw new \RuntimeException('Release affected reservations before approving this count.');
                $result=[];
                if ($line['line_status']!=='matched') $result = $this->postPhysicalStockCount($context, array(
                    'item_id' => (int) $line['item_id'],
                    'warehouse_id' => (int) $line['warehouse_id'],
                    'location_id' => (int) $line['location_id'],
                    'batch_id' => (int) ($line['batch_id'] ?? 0),
                    'counted_quantity' => (float) $line['counted_qty'],
                    'unit_cost' => (float) $line['unit_cost'],
                    'voucher_date' => (string) $audit['audit_date'],
                    'reference_type' => 'stock_audit',
                    'reference_id' => $auditId,
                    'remarks' => 'Stock audit ' . $audit['audit_no'] . '. System ' . $line['system_qty'] . ', counted ' . $line['counted_qty'] . '.',
                    'idempotency_key' => 'stock-audit-line-' . (int) $line['id'],
                ),false);
                if ($result && (int)($result['balance_id']??0)!==(int)$line['balance_id']) throw new \RuntimeException('Audit posting resolved a different stock balance. Reconcile duplicate stock balances.');
                if ($damage>0) {
                    if (empty($line['damage_placement_confirmed'])) throw new \RuntimeException('Physical quarantine placement is not confirmed.');
                    $case=(new InventoryDamageRecoveryModel($this->db))->captureInTransaction($context,['source_type'=>'stock_audit','source_id'=>$auditId,'source_line_id'=>$line['id'],'warehouse_id'=>$line['warehouse_id'],'balance_id'=>$line['balance_id'],'quantity'=>$damage,'capture_key'=>'audit-damage-'.$line['id'],'reason'=>'Damage identified during '.$audit['audit_no']]);
                    $d=$this->fetchOne('SELECT quarantine_voucher_id FROM inventory_damage_cases WHERE id=? AND brand_id=? AND branch_id=?',[$case,$audit['brand_id'],$audit['branch_id']]);
                    $v=$this->fetchOne('SELECT id AS voucher_id,voucher_no FROM inventory_stock_vouchers WHERE id=? AND brand_id=?',[$d['quarantine_voucher_id'],$audit['brand_id']]);
                    if (!$result) $result=$v;
                    if (!$this->updateRows('inventory_stock_audit_lines',['damage_case_id'=>$case],['id'=>$line['id']])) throw new \RuntimeException('Unable to link audit damage.');
                }
                if (!$this->updateRows('inventory_stock_audit_lines', array(
                    'line_status' => 'posted',
                    'post_error' => null,
                    'posted_voucher_id' => (int) ($result['voucher_id'] ?? 0) ?: null,
                    'posted_voucher_no' => (string) ($result['voucher_no'] ?? ''),
                    'posted_at' => $this->now(),
                    'updated_at' => $this->now(),
                ), array('id' => (int) $line['id'], 'brand_id' => $audit['brand_id']))) throw new \RuntimeException('Unable to finalize audit line.');
                $this->commit();
                $posted++;
            } catch (\Throwable $e) {
                $this->rollback();
                $message = $e->getMessage();
                $this->updateRows('inventory_stock_audit_lines', array(
                    'post_error' => substr($message, 0, 250),
                    'updated_at' => $this->now(),
                ), array('id' => (int) $line['id'], 'brand_id' => $audit['brand_id']));
                $failures[] = array('line_id' => (int) $line['id'], 'message' => $message);
            }
        }

        $statusRows = $this->fetchAll(
            "SELECT line_status, COUNT(*) AS line_count,SUM(CASE WHEN damaged_qty>0 AND damage_case_id IS NULL THEN 1 ELSE 0 END) AS unposted_damage
             FROM inventory_stock_audit_lines WHERE audit_id = ? AND brand_id = ?
             GROUP BY line_status",
            array($auditId, $audit['brand_id'])
        );
        $pendingCount = 0;
        $openVariance = 0;
        foreach ($statusRows as $statusRow) {
            $status = (string) ($statusRow['line_status'] ?? '');
            $count = (int) ($statusRow['line_count'] ?? 0);
            if ($status === 'pending') {
                $pendingCount += $count;
            }
            if ($status === 'short' || $status === 'excess') {
                $openVariance += $count;
            } elseif ($status==='matched') $openVariance+=(int)($statusRow['unposted_damage']??0);
        }
        $now = $this->now();
        $userId = (int) ($context['user_id'] ?? 0);
        $closed = $statusRows && $pendingCount === 0 && $openVariance === 0 && !$failures;
        $this->updateRows('inventory_stock_audits', array(
            'status' => $closed ? 'posted' : 'review',
            'posted_by_user_id' => $posted > 0 || $closed ? ($userId > 0 ? $userId : null) : $audit['posted_by_user_id'],
            'posted_at' => $closed ? $now : $audit['posted_at'],
            'updated_at' => $now,
        ), array('id' => $auditId, 'brand_id' => $audit['brand_id'],'status'=>'review'));

        $detail = $this->showAudit($context, $auditId);
        $detail['posted_count'] = $posted;
        $detail['failures'] = $failures;

        return $detail;
    }

    public function cancelAudit(array $context, array $payload): array
    {
        $auditId = (int) ($payload['audit_id'] ?? 0);
        $audit = $this->auditHeader($context, $auditId);
        $this->beginTransaction();
        try {
        $head=$this->fetchOne('SELECT status FROM inventory_stock_audits WHERE id=? AND brand_id=? AND branch_id=? FOR UPDATE',[$auditId,$audit['brand_id'],$audit['branch_id']]);
        $audit['status']=$head['status']??'';
        if ($audit['status'] === 'posted' || $audit['status'] === 'cancelled') {
            throw new \RuntimeException('This audit is already closed.');
        }
        $damage=$this->fetchOne('SELECT id FROM inventory_stock_audit_lines WHERE audit_id=? AND brand_id=? AND damaged_qty>0 AND damage_placement_confirmed=1 LIMIT 1',[$auditId,$audit['brand_id']]);
        if ($damage) throw new \RuntimeException('Damaged goods have been physically segregated. Resolve the quarantine posting before closing this audit.');
        $posted = $this->fetchOne(
            "SELECT COUNT(*) AS c FROM inventory_stock_audit_lines WHERE audit_id = ? AND brand_id = ? AND line_status = 'posted'",
            array($auditId, $audit['brand_id'])
        );
        if ((int) ($posted['c'] ?? 0) > 0) {
            throw new \RuntimeException('Variances have already been posted. This audit cannot be cancelled.');
        }
        if (!$this->updateRows('inventory_stock_audits', array(
            'status' => 'cancelled',
            'updated_at' => $this->now(),
        ), array('id' => $auditId, 'brand_id' => $audit['brand_id']))) throw new \RuntimeException('Unable to update audit status.');

        $this->commit();
        } catch (\Throwable $e) {$this->rollback();throw $e;}
        return $this->showAudit($context, $auditId);
    }

    protected function auditHeader(array $context, int $auditId): array
    {
        $this->ensureTables();
        $brandId = $this->scopeBrand($context);
        $branchId = $this->requireFactorBranch($context['branch_id'] ?? '');
        if ($auditId <= 0) {
            throw new \RuntimeException('Select a stock audit.');
        }
        $audit = $this->fetchOne(
            "SELECT a.*, w.warehouse_code, w.warehouse_name
             FROM inventory_stock_audits a
             LEFT JOIN inventory_warehouses w ON w.id = a.warehouse_id AND w.brand_id = a.brand_id
             WHERE a.id = ? AND a.brand_id = ? AND a.branch_id = ?
             LIMIT 1",
            array($auditId, $brandId, $branchId)
        );
        if (empty($audit['id'])) {
            throw new \RuntimeException('Stock audit not found.');
        }

        return $audit;
    }

    protected function auditWarehouses(string $brandId, string $branchId): array
    {
        return $this->fetchAll(
            "SELECT id, warehouse_code, warehouse_name
             FROM inventory_warehouses
             WHERE brand_id = ? AND branch_id = ? AND status = 'active'
             ORDER BY is_default DESC, warehouse_name ASC",
            array($brandId, $branchId)
        );
    }

    protected function summarizeLines(array $lines): array
    {
        $summary = array(
            'line_count' => count($lines),
            'pending_count' => 0,
            'matched_count' => 0,
            'short_count' => 0,
            'excess_count' => 0,
            'posted_count' => 0,
            'short_qty' => 0.0,
            'excess_qty' => 0.0,
            'variance_value' => 0.0,
        );
        foreach ($lines as $line) {
            $status = (string) ($line['line_status'] ?? 'pending');
            if (isset($summary[$status . '_count'])) {
                $summary[$status . '_count']++;
            }
            $variance = (float) ($line['variance_qty'] ?? 0);
            if ($status === 'short' || ($status === 'posted' && $variance < 0)) {
                $summary['short_qty'] += abs($variance);
            }
            if ($status === 'excess' || ($status === 'posted' && $variance > 0)) {
                $summary['excess_qty'] += $variance;
            }
            if ($status !== 'pending' && $status !== 'matched') {
                $summary['variance_value'] += $variance * (float) ($line['unit_cost'] ?? 0);
            }
        }

        return $summary;
    }

    protected function ensureTables(): void
    {
        static $ready = false;
        if ($ready) {
            return;
        }
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS inventory_stock_audits (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                brand_id varchar(80) NOT NULL,
                branch_id varchar(80) NOT NULL,
                audit_no varchar(40) NOT NULL,
                warehouse_id bigint unsigned NOT NULL,
                audit_date date NOT NULL,
                status varchar(20) NOT NULL DEFAULT 'counting',
                notes varchar(500) DEFAULT NULL,
                opened_by_user_id bigint unsigned DEFAULT NULL,
                submitted_by_user_id bigint unsigned DEFAULT NULL,
                submitted_at datetime DEFAULT NULL,
                posted_by_user_id bigint unsigned DEFAULT NULL,
                posted_at datetime DEFAULT NULL,
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_stock_audit_no (brand_id, audit_no),
                KEY idx_stock_audit_scope (brand_id, branch_id, warehouse_id, status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $this->db->query(
            "CREATE TABLE IF NOT EXISTS inventory_stock_audit_lines (
                id bigint unsigned NOT NULL AUTO_INCREMENT,
                brand_id varchar(80) NOT NULL,
                branch_id varchar(80) NOT NULL,
                audit_id bigint unsigned NOT NULL,
                balance_id bigint unsigned NOT NULL,
                item_id bigint unsigned NOT NULL,
                warehouse_id bigint unsigned NOT NULL,
                location_id bigint unsigned NOT NULL,
                batch_id bigint unsigned NOT NULL DEFAULT 0,
                system_qty decimal(18,4) NOT NULL,
                reserved_qty decimal(18,4) NOT NULL DEFAULT 0.0000,
                unit_cost decimal(18,4) NOT NULL DEFAULT 0.0000,
                counted_qty decimal(18,4) DEFAULT NULL,
                damaged_qty decimal(18,4) NOT NULL DEFAULT 0,
                damage_placement_confirmed tinyint NOT NULL DEFAULT 0,
                damage_case_id bigint unsigned DEFAULT NULL,
                variance_qty decimal(18,4) DEFAULT NULL,
                line_status varchar(20) NOT NULL DEFAULT 'pending',
                post_error varchar(255) DEFAULT NULL,
                posted_voucher_id bigint unsigned DEFAULT NULL,
                posted_voucher_no varchar(120) DEFAULT NULL,
                counted_by_user_id bigint unsigned DEFAULT NULL,
                counted_at datetime DEFAULT NULL,
                posted_at datetime DEFAULT NULL,
                created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at datetime DEFAULT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_stock_audit_balance (audit_id, balance_id),
                KEY idx_stock_audit_lines_audit (audit_id, line_status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $this->ensureAuditDamageColumns();
        $ready = true;
    }
}
