<?php

namespace App\Models\Inventory;

use App\Services\ERP\FactorBranchId;
use App\Services\Factor\FactorIdentityVerificationService;
use App\Services\Factor\FactorMembershipVerificationService;
use RuntimeException;

/**
 * Physical handover register. Stock moves only through the shared Logistics
 * allocation poster, for the locked quantity, inside this transaction.
 * PHP 7.4 compatible.
 */
class InventoryLogisticsHandoverModel extends InventoryBaseModel
{
    public function summary(array $context): array
    {
        list($brand, $user) = $this->brandUser($context);
        $params = array($brand);
        $where = array('brand_id=?', $this->branchSql($context, 'branch_id', $params));
        if (!$this->canViewAll($context)) {
            $where[] = 'receiver_factor_user_id=?';
            $params[] = $user;
        }
        $rows = $this->fetchAll(
            'SELECT status, stock_treatment, COUNT(*) AS total FROM inventory_logistics_movements WHERE ' . implode(' AND ', $where) . ' GROUP BY status, stock_treatment',
            $params
        );
        $counts = array(
            'draft' => 0,
            'awaiting_acknowledgement' => 0,
            'acknowledged' => 0,
            'acknowledged_pending_custody' => 0,
            'cancelled' => 0,
            'custody_transfers' => 0,
        );
        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            if (isset($counts[$status])) {
                $counts[$status] += (int) $row['total'];
            }
            if ((string) ($row['stock_treatment'] ?? '') === 'custody_transfer' && $status !== 'cancelled' && $status !== 'draft') {
                $counts['custody_transfers'] += (int) $row['total'];
            }
        }
        $counts['open'] = $counts['draft'] + $counts['awaiting_acknowledgement'];
        return $counts;
    }

    public function listMovements(array $context, array $filters = array()): array
    {
        list($brand, $user) = $this->brandUser($context);
        $params = array($brand);
        $where = array('m.brand_id=?', $this->branchSql($context, 'm.branch_id', $params));
        if (!$this->canViewAll($context)) {
            $where[] = 'm.receiver_factor_user_id=?';
            $params[] = $user;
        }
        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '') {
            $where[] = 'm.status=?';
            $params[] = $status;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(m.movement_no LIKE ? OR m.receiver_name LIKE ? OR o.outward_no LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $rows = $this->fetchAll(
            'SELECT m.*, o.outward_no, o.status AS outward_status, o.work_state, o.stock_voucher_no AS outward_voucher_no '
            . 'FROM inventory_logistics_movements m '
            . 'LEFT JOIN inventory_outward_issues o ON o.id=m.source_outward_id AND o.brand_id=m.brand_id '
            . 'WHERE ' . implode(' AND ', $where) . ' ORDER BY m.id DESC LIMIT 200',
            $params
        );
        return array('rows' => $rows, 'summary' => $this->summary($context));
    }

    public function readyOutwards(array $context): array
    {
        if (!$this->canManage($context)) {
            throw new RuntimeException('You do not have permission to prepare a handover.');
        }
        list($brand) = $this->brandUser($context);
        $params = array($brand);
        $branch = $this->branchSql($context, 'o.branch_id', $params);
        $rows = $this->fetchAll(
            "SELECT o.id, o.outward_no, o.status, o.work_state, o.branch_id, o.warehouse_id, o.source_type, o.source_request_id, o.source_reference, "
            . "o.receiver_name, o.destination, o.stock_voucher_id, o.stock_voucher_no "
            . "FROM inventory_outward_issues o "
            . "WHERE o.brand_id=? AND {$branch} AND o.status<>'cancelled' "
            . "AND o.release_type='external' AND o.work_state='ready_to_post' AND o.status IN ('draft','picking') "
            . "ORDER BY o.id DESC LIMIT 100",
            $params
        );
        $open = array();
        foreach ($rows as $row) {
            if ($this->candidateLines($context, $row)) {
                $open[] = $row;
            }
        }
        return $open;
    }

    public function outwardLines(array $context, int $outwardId): array
    {
        $issue = $this->outward($context, $outwardId);
        if (($issue['release_type'] ?? '') !== 'external' || !in_array($issue['status'],array('draft','picking'),true)) throw new RuntimeException('Only approved external outwards are available for new challans.');
        $warehouse = $this->fetchOne(
            'SELECT warehouse_name FROM inventory_warehouses WHERE id=? AND brand_id=? LIMIT 1',
            array((int) ($issue['warehouse_id'] ?? 0), (string) ($issue['brand_id'] ?? ''))
        );
        $issue['warehouse_name'] = (string) ($warehouse['warehouse_name'] ?? '');
        return array('outward' => $issue, 'lines' => $this->candidateLines($context, $issue));
    }

    public function show(array $context, int $id): array
    {
        $movement = $this->movement($context, $id);
        $lines = $this->fetchAll(
            'SELECT * FROM inventory_logistics_movement_lines WHERE movement_id=? ORDER BY id',
            array($id)
        );
        $events = $this->fetchAll(
            'SELECT * FROM inventory_logistics_events WHERE movement_id=? ORDER BY id',
            array($id)
        );
        return array(
            'movement' => $movement,
            'lines' => $lines,
            'events' => $events,
            'can_manage' => $this->canManage($context) ? 1 : 0,
            'can_acknowledge' => $this->canAcknowledgeMovement($context, $movement) ? 1 : 0,
        );
    }

    public function searchReceivers(array $context, string $query): array
    {
        if (!$this->canManage($context)) {
            throw new RuntimeException('You do not have permission to look up a receiver.');
        }
        $query = trim($query);
        if (strlen($query) < 2) {
            return array('results' => array());
        }
        $identities = (new FactorIdentityVerificationService())->searchUsable($query, 8);
        $results = array();
        foreach ($identities as $identity) {
            $row = $this->presentMember($context, $identity);
            if ($row) {
                $results[] = $row;
            }
        }
        return array('results' => $results);
    }

    public function create(array $context, array $payload): array
    {
        if (!$this->canManage($context)) {
            throw new RuntimeException('You do not have permission to create a handover.');
        }
        if (empty($context['_challan_create_authorized'])) throw new RuntimeException('Create a Challan instead of a standalone Logistics handover.');
        list($brand, $user) = $this->brandUser($context);
        $key = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($key === '' || strlen($key) > 120) {
            throw new RuntimeException('A handover idempotency key is required.');
        }
        $existing = $this->fetchOne(
            'SELECT id FROM inventory_logistics_movements WHERE brand_id=? AND idempotency_key=? LIMIT 1',
            array($brand, $key)
        );
        if ($existing) {
            return $this->show($context, (int) $existing['id']);
        }
        $outwardId = (int) ($payload['outward_id'] ?? 0);
        $type = $this->movementType((string) ($payload['movement_type'] ?? ''));
        $purpose = $this->purpose((string) ($payload['purpose'] ?? ''));
        $this->beginTransaction();
        try {
            $issue = $this->lockOutward($context, $outwardId);
            if (($issue['release_type'] ?? '') !== 'external' || !in_array($issue['status'],array('draft','picking'),true)) throw new RuntimeException('Select an approved external outward that has not already been issued.');
            $branch = $this->physicalBranch($context, $issue);
            $treatment = $this->treatmentFor($type, $purpose, $issue);
            $receiver = $this->receiver($context, $payload, $type);
            $lines = $this->normalizeLines($context, $issue, isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array(), 0);
            $now = $this->now();
            $id = $this->insertRow('inventory_logistics_movements', array(
                'brand_id' => $brand,
                'branch_id' => $branch,
                'movement_no' => 'TMP-' . substr(sha1($brand . '|' . $key), 0, 20),
                'movement_type' => $type,
                'purpose' => $purpose,
                'status' => 'draft',
                'source_outward_id' => $outwardId,
                'source_request_id' => (int) ($issue['source_request_id'] ?? 0) ?: null,
                'warehouse_id' => (int) $issue['warehouse_id'],
                'issuer_user_id' => $user,
                'receiver_kind' => $receiver['kind'],
                'receiver_factor_user_id' => $receiver['factor_user_id'],
                'receiver_name' => $receiver['name'],
                'receiver_department' => substr((string) ($receiver['department'] !== '' ? $receiver['department'] : ($payload['receiver_department'] ?? '')), 0, 160),
                'destination' => substr(trim((string) ($payload['destination'] ?? ($issue['destination'] ?? ''))), 0, 200),
                'notes' => substr(trim((string) ($payload['notes'] ?? '')), 0, 3000),
                'stock_treatment' => $treatment,
                'posting_state' => 'pending',
                'idempotency_key' => $key,
                'created_by_user_id' => $user,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($id <= 0) {
                throw new RuntimeException('Unable to create the handover.');
            }
            $number = 'LG-' . date('Ymd') . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            if (!$this->updateRows('inventory_logistics_movements', array('movement_no' => $number), array('id' => $id, 'brand_id' => $brand))) {
                throw new RuntimeException('Unable to assign the handover reference.');
            }
            foreach ($lines as $line) {
                $line['movement_id'] = $id;
                $line['created_at'] = $now;
                if ($this->insertRow('inventory_logistics_movement_lines', $line) <= 0) {
                    throw new RuntimeException('Unable to save a handover line.');
                }
            }
            $this->event($id, 'created', $user, '', 'draft', 'Handover prepared from ' . (string) $issue['outward_no']);
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            $again = $this->fetchOne('SELECT id FROM inventory_logistics_movements WHERE brand_id=? AND idempotency_key=? LIMIT 1', array($brand, $key));
            if ($again) {
                return $this->show($context, (int) $again['id']);
            }
            throw $e;
        }
        return $this->show($context, $id);
    }

    public function confirm(array $context, int $id): array
    {
        if (!\App\Services\Inventory\InventoryLogisticsAccess::allows($context, 'exit') || empty($context['_gate_exit_authorized'])) {
            throw new RuntimeException('Use authorized Gate Pass exit to confirm goods release.');
        }
        list($brand, $user) = $this->brandUser($context);
        $this->beginTransaction();
        $fullyPosted = false;
        $requestId = 0;
        try {
            $locked = $this->fetchOne(
                "SELECT * FROM inventory_logistics_movements WHERE id=? AND brand_id=? AND status='draft' LIMIT 1 FOR UPDATE",
                array($id, $brand)
            );
            if (!$locked) {
                $this->commit();
                return $this->show($context, $id);
            }
            $branch = FactorBranchId::normalize($locked['branch_id'] ?? '');
            if ($branch === '' || !$this->branchAllowed($context, $branch)) {
                throw new RuntimeException('This handover is not in an authorized source branch.');
            }
            $linked = $this->fetchOne('SELECT id, status FROM inventory_logistics_challans WHERE movement_id=? LIMIT 1', array($id));
            if (!$linked || empty($context['_gate_exit_authorized'])) {
                throw new RuntimeException('This movement is released by confirming the Gate Pass exit.');
            }
            $recovered = $this->completedPosting($brand, $id);
            if ($recovered) {
                $this->markHandedOver($locked, $user, $recovered, 'Recovered a stock voucher that had already posted for this handover.');
                $this->commit();
                return $this->show($context, $id);
            }
            $issue = $this->lockOutward($context, (int) $locked['source_outward_id']);
            if (($issue['release_type'] ?? '') !== 'external' || $issue['status'] === 'posted') throw new RuntimeException('Gate release requires an approved unposted external outward. Existing posted documents require reconciliation.');
            if (FactorBranchId::normalize($issue['branch_id'] ?? '') !== $branch) {
                throw new RuntimeException('The outward branch does not match the handover branch.');
            }
            $lines = $this->fetchAll('SELECT * FROM inventory_logistics_movement_lines WHERE movement_id=? ORDER BY id FOR UPDATE', array($id));
            if (!$lines) {
                throw new RuntimeException('This handover has no lines.');
            }
            $treatment = $this->activeTreatment($locked, $issue);
            if ((string) $locked['receiver_kind'] === 'employee') {
                $this->assertBrandMember($context, (int) $locked['receiver_factor_user_id'], $branch);
            }
            if (($treatment === 'stock_out' || $treatment === 'internal_transfer') && !$this->manager($context) && empty($context['_gate_exit_authorized'])) {
                throw new RuntimeException('A manager must confirm a handover that permanently issues stock or transfers it.');
            }
            $destWarehouseId = (int) ($locked['destination_warehouse_id'] ?? 0);
            $destBranchId = (string) ($locked['destination_branch_id'] ?? '');
            $destLocationId = (int) ($locked['destination_location_id'] ?? 0);
            if ($treatment === 'internal_transfer') {
                if ($destWarehouseId <= 0 || FactorBranchId::normalize($destBranchId) === '') {
                    throw new RuntimeException('Choose the destination warehouse before releasing a transfer.');
                }
                if ($destLocationId <= 0) {
                    $destLocationId = $this->destinationLocation($brand, $destWarehouseId);
                }
            }
            $voucherId = (int) ($issue['stock_voucher_id'] ?? 0);
            $voucherNo = (string) ($issue['stock_voucher_no'] ?? '');
            $custodyLocationId = 0;
            if ($treatment === 'already_posted') {
                if ($voucherId <= 0) {
                    throw new RuntimeException('The outward is marked posted but has no stock voucher to link.');
                }
                $this->assertPostedCoverage($issue, $lines, $id);
            } else {
                $postLines = $this->lockedPostLines($issue, $lines, $id);
                if ($treatment === 'custody_transfer') {
                    $warehouse = $this->fetchOne(
                        'SELECT * FROM inventory_warehouses WHERE id=? AND brand_id=? LIMIT 1',
                        array((int) $issue['warehouse_id'], $brand)
                    );
                    $custodyLocationId = $this->custodyLocation($warehouse, $branch, $user);
                }
                $context['_logistics_authorized'] = true;
                $posted = (new InventoryStockControlModel())->postLogisticsAllocation($context, array(
                    'treatment' => $treatment,
                    'movement_id' => $id,
                    'outward_id' => (int) $issue['id'],
                    'warehouse_id' => (int) $issue['warehouse_id'],
                    'branch_id' => $branch,
                    'custody_location_id' => $custodyLocationId,
                    'destination_warehouse_id' => $destWarehouseId,
                    'destination_branch_id' => $destBranchId,
                    'destination_location_id' => $destLocationId,
                    'idempotency_key' => $this->postingKey($brand, $id),
                    'receiver_name' => (string) $locked['receiver_name'],
                    'destination' => (string) $locked['destination'],
                    'remarks' => 'Logistics handover ' . (string) $locked['movement_no'],
                    'lines' => $postLines,
                ));
                $voucherId = (int) ($posted['voucher_id'] ?? 0);
                $voucherNo = (string) ($posted['voucher_no'] ?? '');
                if ($voucherId <= 0) {
                    throw new RuntimeException('Stock posting did not return a voucher.');
                }
                $fullyPosted = !empty($posted['fully_posted']);
                $requestId = (int) ($issue['source_request_id'] ?? 0);
            }
            $this->markHandedOver($locked, $user, array(
                'voucher_id' => $voucherId,
                'voucher_no' => $voucherNo,
                'treatment' => $treatment,
                'custody_location_id' => $custodyLocationId,
            ), $treatment === 'already_posted'
                ? 'Linked to the stock voucher already posted by Outwards. No second posting.'
                : ($treatment === 'custody_transfer'
                    ? 'Stock transferred from the warehouse bin into employee custody.'
                    : ($treatment === 'internal_transfer'
                        ? 'Stock transferred to the destination warehouse. Company stock was not issued.'
                        : 'Permanent issue posted for this handover quantity only.')));
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
        if ($fullyPosted && $requestId > 0) {
            try {
                $syncContext = $context;
                $syncContext['branch_id'] = (string) $locked['branch_id'];
                (new InventoryOutwardsModel())->syncRequestFromGateExit($syncContext, (int) $locked['source_outward_id']);
            } catch (\Throwable $e) {
                log_message('error', 'Logistics request sync pending for outward ' . (int) $locked['source_outward_id'] . ': ' . $e->getMessage());
            }
        }
        return $this->show($context, $id);
    }

    public function cancel(array $context, int $id): array
    {
        if (!$this->canManage($context)) {
            throw new RuntimeException('You do not have permission to cancel a handover.');
        }
        list($brand, $user) = $this->brandUser($context);
        $this->beginTransaction();
        try {
            $locked = $this->fetchOne(
                'SELECT * FROM inventory_logistics_movements WHERE id=? AND brand_id=? LIMIT 1 FOR UPDATE',
                array($id, $brand)
            );
            if (!$locked || !$this->branchAllowed($context, (string) $locked['branch_id'])) {
                throw new RuntimeException('Handover not found in an authorized branch.');
            }
            if ($this->fetchOne('SELECT id FROM inventory_logistics_challans WHERE movement_id=? LIMIT 1', array($id)) && empty($context['_document_cancel_authorized'])) {
                throw new RuntimeException('Cancel the linked challan instead.');
            }
            if ($locked['status'] === 'cancelled') {
                $this->commit();
                return $this->show($context, $id);
            }
            if ($locked['status'] !== 'draft' || (int) ($locked['stock_voucher_id'] ?? 0) > 0 || (string) ($locked['posting_state'] ?? '') === 'posted') {
                throw new RuntimeException('A confirmed stock movement cannot be cancelled by changing its status.');
            }
            $now = $this->now();
            if (!$this->updateRows('inventory_logistics_movements', array(
                'status' => 'cancelled',
                'posting_state' => 'cancelled',
                'updated_at' => $now,
            ), array('id' => $id, 'brand_id' => $brand, 'status' => 'draft'))) {
                throw new RuntimeException('Unable to cancel the draft handover.');
            }
            $this->event($id, 'cancelled', $user, 'draft', 'cancelled', 'Draft cancelled. Reserved handover quantities were released. Warehouse reservations stay on the outward.');
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
        return $this->show($context, $id);
    }

    public function recover(array $context, int $id): array
    {
        if (!$this->canManage($context)) {
            throw new RuntimeException('You do not have permission to recover a handover.');
        }
        list($brand, $user) = $this->brandUser($context);
        $this->beginTransaction();
        try {
            $locked = $this->fetchOne(
                'SELECT * FROM inventory_logistics_movements WHERE id=? AND brand_id=? LIMIT 1 FOR UPDATE',
                array($id, $brand)
            );
            if (!$locked || !$this->branchAllowed($context, (string) $locked['branch_id'])) {
                throw new RuntimeException('Handover not found in an authorized branch.');
            }
            if ($locked['status'] !== 'draft') {
                $this->commit();
                return $this->show($context, $id);
            }
            if ($this->fetchOne('SELECT id FROM inventory_logistics_challans WHERE movement_id=? LIMIT 1', array($id))) {
                throw new RuntimeException('Recover this movement by confirming its linked gate pass.');
            }
            $posted = $this->completedPosting($brand, $id);
            if (!$posted) {
                throw new RuntimeException('No posted stock voucher is waiting to be linked to this handover.');
            }
            $this->markHandedOver($locked, $user, $posted, 'Recovered the posted voucher and moved the handover out of draft.');
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
        return $this->show($context, $id);
    }

    public function acknowledge(array $context, int $id, string $note = ''): array
    {
        list($brand, $user) = $this->brandUser($context);
        $movement = $this->movement($context, $id);
        if (in_array($movement['status'], array('acknowledged', 'acknowledged_pending_custody'), true)) {
            return $this->show($context, $id);
        }
        if ($movement['status'] !== 'awaiting_acknowledgement') {
            throw new RuntimeException('Goods must be handed over before they can be acknowledged.');
        }
        if ((string) ($movement['posting_state'] ?? '') === 'pending' && (string) $movement['stock_treatment'] !== 'already_posted') {
            throw new RuntimeException('This handover cannot be acknowledged while its stock movement is unposted.');
        }
        $isReceiver = (string) $movement['receiver_kind'] === 'employee'
            && (int) $movement['receiver_factor_user_id'] === $user;
        $mode = 'operator_recorded';
        if ($isReceiver) {
            if (!$this->canAcknowledgeMovement($context, $movement)) {
                throw new RuntimeException('You do not have permission to acknowledge this handover.');
            }
            $this->assertBrandMember($context, $user, (string) $movement['branch_id']);
            $mode = 'receiver';
        } else {
            if (!empty($context['assigned_receiver_only']) || !$this->canManage($context)) {
                throw new RuntimeException('Only the assigned employee can acknowledge this handover.');
            }
            if ((string) $movement['receiver_kind'] === 'employee') {
                throw new RuntimeException('Only the assigned employee can acknowledge this handover.');
            }
        }
        $now = $this->now();
        $recordedNote = $mode === 'receiver'
            ? substr(trim($note), 0, 1000)
            : ('Recorded by operator ' . $user . ' for ' . (string) $movement['receiver_name'] . '. This is not an authenticated receiver acceptance. ' . substr(trim($note), 0, 700));
        $this->beginTransaction();
        try {
            $locked = $this->fetchOne(
                'SELECT id, status, posting_state FROM inventory_logistics_movements WHERE id=? AND brand_id=? LIMIT 1 FOR UPDATE',
                array($id, $brand)
            );
            if (!$locked) {
                throw new RuntimeException('Handover not found.');
            }
            if (in_array($locked['status'], array('acknowledged', 'acknowledged_pending_custody'), true)) {
                $this->commit();
                return $this->show($context, $id);
            }
            $ackUser = (int) ($movement['receiver_factor_user_id'] ?? 0);
            if ($ackUser <= 0) {
                $ackUser = $user;
            }
            if (!$this->updateRows('inventory_logistics_movements', array(
                'status' => 'acknowledged',
                'acknowledged_by_user_id' => $isReceiver ? $user : $ackUser,
                'acknowledgement_mode' => $mode,
                'acknowledgement_actor_user_id' => $user,
                'acknowledged_at' => $now,
                'updated_at' => $now,
            ), array('id' => $id, 'brand_id' => $brand))) {
                throw new RuntimeException('Unable to record acknowledgement.');
            }
            $this->event($id, 'acknowledged', $user, 'awaiting_acknowledgement', 'acknowledged', $recordedNote);
            $this->commit();
        } catch (\Throwable $e) {
            $this->rollback();
            throw $e;
        }
        return $this->show($context, $id);
    }

    private function markHandedOver(array $movement, int $user, array $posted, string $note): void
    {
        $now = $this->now();
        $voucherId = (int) ($posted['voucher_id'] ?? 0);
        $fields = array(
            'status' => 'awaiting_acknowledgement',
            'posting_state' => 'posted',
            'stock_voucher_id' => $voucherId > 0 ? $voucherId : null,
            'handed_over_at' => $now,
            'updated_at' => $now,
        );
        if ((int) ($posted['custody_location_id'] ?? 0) > 0) {
            $fields['custody_location_id'] = (int) $posted['custody_location_id'];
        }
        if (!$this->updateRows('inventory_logistics_movements', $fields, array(
            'id' => (int) $movement['id'],
            'brand_id' => (string) $movement['brand_id'],
            'status' => 'draft',
        ))) {
            throw new RuntimeException('Unable to record the physical handover.');
        }
        $this->event((int) $movement['id'], 'handed_over', $user, 'draft', 'awaiting_acknowledgement', $note . ($voucherId > 0 ? ' Voucher ' . (string) ($posted['voucher_no'] ?? $voucherId) . '.' : ''));
    }

    private function completedPosting(string $brand, int $movementId): array
    {
        $row = $this->fetchOne(
            "SELECT result_json FROM inventory_stock_posting_idempotency WHERE brand_id=? AND operation_key='logistics_allocation' AND idempotency_key=? AND posting_status='completed' LIMIT 1",
            array($this->scopeBrand(array('canonical_brand_id' => $brand)), $this->postingKey($brand, $movementId))
        );
        if (!$row) {
            return array();
        }
        $decoded = json_decode((string) ($row['result_json'] ?? ''), true);
        return is_array($decoded) && (int) ($decoded['voucher_id'] ?? 0) > 0 ? $decoded : array();
    }

    private function postingKey(string $brand, int $movementId): string
    {
        return 'logistics-move-' . $brand . '-' . $movementId;
    }

    private function lockedPostLines(array $issue, array $lines, int $movementId): array
    {
        $reserved = $this->reservedByKey((int) $issue['id'], $movementId, true);
        $out = array();
        $seen = array();
        foreach ($lines as $line) {
            $key = (string) ($line['allocation_key'] ?? '');
            $pickId = (int) ($line['outward_pick_id'] ?? 0);
            if ($key === '' || $pickId <= 0) {
                throw new RuntimeException('This handover line has no reserved pick to post.');
            }
            if (isset($seen[$key])) {
                throw new RuntimeException('Duplicate handover lines were submitted.');
            }
            $seen[$key] = true;
            $pick = $this->fetchOne(
                "SELECT * FROM inventory_outward_pick_allocations WHERE id=? AND outward_id=? AND pick_status='held' LIMIT 1 FOR UPDATE",
                array($pickId, (int) $issue['id'])
            );
            if (!$pick) {
                throw new RuntimeException('The reserved pick for this handover is no longer held.');
            }
            $qty = round((float) $line['handed_qty'], 4);
            $left = round((float) $pick['picked_qty'] - (float) ($reserved[$key] ?? 0), 4);
            if ($qty <= 0 || $qty > $left + 0.00001) {
                throw new RuntimeException('Handover quantity is above the remaining reserved quantity.');
            }
            if ((int) ($pick['serial_id'] ?? 0) > 0 && abs($qty - 1) > 0.0001) {
                throw new RuntimeException('A serial-controlled handover must be exactly one unit.');
            }
            $out[] = array(
                'outward_pick_id' => $pickId,
                'stock_balance_id' => (int) $pick['stock_balance_id'],
                'quantity' => $qty,
                'serial_id' => (int) ($pick['serial_id'] ?? 0),
                'batch_id' => (int) ($pick['batch_id'] ?? 0),
            );
        }
        return $out;
    }

    private function assertPostedCoverage(array $issue, array $lines, int $movementId): void
    {
        $reserved = $this->reservedByKey((int) $issue['id'], $movementId);
        foreach ($lines as $line) {
            $key = (string) ($line['allocation_key'] ?? '');
            $pickId = (int) ($line['outward_pick_id'] ?? 0);
            $qty = round((float) $line['handed_qty'], 4);
            if ($pickId > 0) {
                $pick = $this->fetchOne(
                    "SELECT picked_qty FROM inventory_outward_pick_allocations WHERE id=? AND outward_id=? AND pick_status='consumed' LIMIT 1",
                    array($pickId, (int) $issue['id'])
                );
                $left = round((float) ($pick['picked_qty'] ?? 0) - (float) ($reserved[$key] ?? 0), 4);
            } else {
                $issued = $this->fetchOne('SELECT issued_qty FROM inventory_outward_issue_lines WHERE id=? AND outward_id=? LIMIT 1', array((int) $line['outward_line_id'], (int) $issue['id']));
                $left = round((float) ($issued['issued_qty'] ?? 0) - (float) ($reserved[$key] ?? 0), 4);
            }
            if ($qty <= 0 || $qty > $left + 0.00001) {
                throw new RuntimeException('Handover quantity is above the remaining posted quantity.');
            }
        }
    }

    private function custodyLocation(array $warehouse, string $branch, int $userId): int
    {
        if (empty($warehouse['id'])) {
            throw new RuntimeException('Source warehouse was not found.');
        }
        $warehouseId = (int) $warehouse['id'];
        $brand = (string) $warehouse['brand_id'];
        $code = 'SYS-CUST-' . $warehouseId;
        $existing = $this->fetchOne(
            "SELECT id FROM inventory_warehouse_locations WHERE brand_id=? AND warehouse_id=? AND location_code=? AND status<>'archived' LIMIT 1 FOR UPDATE",
            array($brand, $warehouseId, $code)
        );
        if (!empty($existing['id'])) {
            return (int) $existing['id'];
        }
        $id = $this->insertRow('inventory_warehouse_locations', array(
            'brand_id' => $brand,
            'branch_id' => $branch,
            'warehouse_id' => $warehouseId,
            'location_type' => 'employee_custody',
            'location_code' => $code,
            'location_name' => 'Employee custody',
            'is_stock_holding' => 1,
            'is_receiving_staging' => 0,
            'is_outbound_staging' => 0,
            'is_qc_hold' => 0,
            'is_quarantine' => 0,
            'is_pickable' => 0,
            'is_putaway_enabled' => 0,
            'status' => 'active',
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'created_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new RuntimeException('Unable to open the employee custody location.');
        }
        return $id;
    }

    private function destinationLocation(string $brand, int $warehouseId): int
    {
        $row = $this->fetchOne(
            "SELECT id FROM inventory_warehouse_locations WHERE brand_id=? AND warehouse_id=? AND status='active' AND COALESCE(is_stock_holding,1)=1 AND COALESCE(is_pickable,1)=1 AND location_type<>'employee_custody' ORDER BY id ASC LIMIT 1",
            array($brand, $warehouseId)
        );
        if (empty($row['id'])) {
            throw new RuntimeException('The destination warehouse has no stock-holding location to receive the goods.');
        }
        return (int) $row['id'];
    }

    private function activeTreatment(array $movement, array $issue): string
    {
        $treatment = (string) $movement['stock_treatment'];
        if ($treatment === 'pending_custody') {
            $treatment = 'custody_transfer';
        } elseif ($treatment === 'outward_stock_out') {
            $treatment = 'stock_out';
        }
        if (!in_array($treatment, array('custody_transfer', 'stock_out', 'already_posted', 'internal_transfer'), true)) {
            throw new RuntimeException('This handover has no implemented stock treatment.');
        }
        if ($issue['status'] === 'posted' && ($treatment === 'custody_transfer' || $treatment === 'internal_transfer')) {
            throw new RuntimeException('Custody and transfers cannot use an outward that was already posted as a permanent issue.');
        }
        if ($issue['status'] === 'posted' && $treatment === 'stock_out') {
            return 'already_posted';
        }
        if ($issue['status'] !== 'posted' && $treatment === 'already_posted') {
            throw new RuntimeException('This handover expected posted stock, but the outward is not posted.');
        }
        return $treatment;
    }

    private function presentMember(array $context, array $identity): array
    {
        $userId = (int) ($identity['user_id'] ?? 0);
        if ($userId <= 0) {
            return array();
        }
        try {
            $check = $this->membership($context, $userId);
        } catch (RuntimeException $e) {
            return array();
        }
        $branch = isset($check['branch']) && is_array($check['branch']) ? $check['branch'] : array();
        return array(
            'factor_user_id' => $userId,
            'name' => (string) ($identity['display_name'] ?? ''),
            'email' => (string) ($identity['email'] ?? ''),
            'job_title' => (string) ($identity['job_title'] ?? ''),
            'branch_name' => (string) ($branch['branch_name'] ?? ''),
            'membership_branch' => (string) ($check['membership_branch'] ?? ''),
            'relationship' => (string) ($check['relationship'] ?? ''),
        );
    }

    private function receiver(array $context, array $payload, string $type): array
    {
        $kind = strtolower(trim((string) ($payload['receiver_kind'] ?? '')));
        $expected = array(
            'internal_employee' => 'employee',
            'external_custody' => 'external',
            'supplier_return' => 'supplier',
            'department' => 'department',
            'customer_pickup' => 'customer',
            'warehouse_transfer' => 'warehouse',
            'branch_transfer' => 'branch',
        );
        if (!isset($expected[$type]) || $kind !== $expected[$type]) {
            throw new RuntimeException('That receiver does not match the movement type.');
        }
        if ($kind === 'employee') {
            $userId = (int) ($payload['receiver_factor_user_id'] ?? 0);
            if ($userId <= 0) {
                throw new RuntimeException('Select a company employee.');
            }
            $identity = (new FactorIdentityVerificationService())->lookup($userId, '');
            if (empty($identity['exists']) || empty($identity['usable'])) {
                throw new RuntimeException('That Factor identity is not an active account.');
            }
            $check = $this->membership($context, $userId);
            $branch = isset($check['branch']) && is_array($check['branch']) ? $check['branch'] : array();
            $department = trim((string) ($identity['job_title'] ?? ''));
            if ($department === '') {
                $department = trim((string) ($branch['branch_name'] ?? ''));
            }
            return array(
                'kind' => 'employee',
                'factor_user_id' => $userId,
                'name' => (string) ($identity['display_name'] ?? ''),
                'department' => $department,
            );
        }
        $name = substr(trim((string) ($payload['receiver_name'] ?? '')), 0, 160);
        if ($name === '') {
            throw new RuntimeException('Receiver name is required.');
        }
        return array('kind' => $kind, 'factor_user_id' => null, 'name' => $name, 'department' => substr(trim((string) ($payload['receiver_department'] ?? '')), 0, 160));
    }

    private function membership(array $context, int $userId): array
    {
        list($brand) = $this->brandUser($context);
        $branch = FactorBranchId::normalize($context['branch_id'] ?? '');
        return $this->assertBrandMember($context, $userId, $branch);
    }

    private function assertBrandMember(array $context, int $userId, string $branch): array
    {
        list($brand) = $this->brandUser($context);
        $service = new FactorMembershipVerificationService();
        $check = $service->check($userId, $brand, $branch);
        if (empty($check['belongs'])) {
            $check = $service->check($userId, $brand, '');
        }
        if (empty($check['belongs'])) {
            throw new RuntimeException('That person is not an active member of this brand.');
        }
        $memberBranch = trim((string) ($check['membership_branch'] ?? ''));
        if ($branch !== '' && $memberBranch !== '' && strcasecmp($memberBranch, $branch) !== 0) {
            $withBranch = $service->check($userId, $brand, $branch);
            if (empty($withBranch['belongs'])) {
                throw new RuntimeException('That person is not authorized for this branch.');
            }
            return $withBranch;
        }
        return $check;
    }

    private function normalizeLines(array $context, array $issue, array $requested, int $ignoreMovementId): array
    {
        if ($ignoreMovementId >= 0) {
            $this->fetchAll(
                'SELECT id FROM inventory_outward_pick_allocations WHERE outward_id=? ORDER BY id FOR UPDATE',
                array((int) $issue['id'])
            );
        }
        $available = $this->candidateLines($context, $issue, $ignoreMovementId, false);
        $byKey = array();
        foreach ($available as $line) {
            $byKey[(string) $line['allocation_key']] = $line;
        }
        if (!$requested) {
            throw new RuntimeException('Select at least one quantity to hand over.');
        }
        $out = array();
        $seen = array();
        foreach ($requested as $row) {
            if (!is_array($row)) {
                continue;
            }
            $key = trim((string) ($row['allocation_key'] ?? ''));
            if ($key === '') {
                $pickId = (int) ($row['outward_pick_id'] ?? 0);
                $lineId = (int) ($row['outward_line_id'] ?? 0);
                $key = $pickId > 0 ? ('pick:' . $pickId) : ('line:' . $lineId);
            }
            if (isset($seen[$key])) {
                throw new RuntimeException('Duplicate handover lines were submitted.');
            }
            $seen[$key] = true;
            if (!isset($byKey[$key])) {
                throw new RuntimeException('A handover line is not part of this outward.');
            }
            $source = $byKey[$key];
            $qty = round((float) ($row['handed_qty'] ?? 0), 4);
            if ($qty <= 0) {
                continue;
            }
            if ($qty > (float) $source['available_qty'] + 0.00001) {
                throw new RuntimeException('Handover quantity is above the remaining approved quantity.');
            }
            if ((int) ($source['serial_id'] ?? 0) > 0 && abs($qty - 1) > 0.0001) {
                throw new RuntimeException('A serial-controlled handover must be exactly one unit.');
            }
            $scanned = substr(trim((string) ($row['scanned_code'] ?? '')), 0, 120);
            $this->assertScan($context, $source, $scanned);
            if ((int) ($source['serial_id'] ?? 0) > 0) {
                $taken = $this->fetchOne(
                    "SELECT l.id FROM inventory_logistics_movement_lines l JOIN inventory_logistics_movements m ON m.id=l.movement_id WHERE l.serial_id=? AND m.status<>'cancelled' AND m.id<>? LIMIT 1",
                    array((int) $source['serial_id'], $ignoreMovementId)
                );
                if ($taken) {
                    throw new RuntimeException('That serial is already assigned to another handover.');
                }
            }
            $out[] = array(
                'allocation_key' => $key,
                'outward_line_id' => (int) $source['outward_line_id'],
                'outward_pick_id' => (int) ($source['outward_pick_id'] ?? 0) ?: null,
                'item_id' => (int) $source['item_id'],
                'item_name' => (string) $source['item_name'],
                'item_code' => (string) $source['item_code'],
                'batch_id' => (int) ($source['batch_id'] ?? 0) ?: null,
                'serial_id' => (int) ($source['serial_id'] ?? 0) ?: null,
                'stock_balance_id' => (int) ($source['stock_balance_id'] ?? 0) ?: null,
                'planned_qty' => (float) $source['available_qty'],
                'handed_qty' => $qty,
                'scanned_code' => $scanned,
            );
        }
        if (!$out) {
            throw new RuntimeException('Enter a quantity greater than zero.');
        }
        return $out;
    }

    private function assertScan(array $context, array $source, string $code): void
    {
        $mode = (string) ($source['scan_mode'] ?? 'none');
        if ($mode === 'none') {
            if ($code !== '') {
                throw new RuntimeException('Scanning is not used for this quantity-based item.');
            }
            return;
        }
        if ($code === '') {
            if ($mode === 'required') {
                throw new RuntimeException('Scan the active code for ' . (string) $source['item_name'] . '.');
            }
            return;
        }
        list($brand) = $this->brandUser($context);
        $normalized = strtoupper(preg_replace('/\s+/', '', $code));
        if ((int) ($source['serial_id'] ?? 0) > 0) {
            $serial = $this->fetchOne(
                'SELECT serial_no FROM inventory_serial_numbers WHERE id=? AND brand_id=? AND item_id=? LIMIT 1',
                array((int) $source['serial_id'], $brand, (int) $source['item_id'])
            );
            $serialNo = strtoupper(preg_replace('/\s+/', '', (string) ($serial['serial_no'] ?? '')));
            if ($serialNo === '' || $serialNo !== $normalized) {
                throw new RuntimeException('Scanned code does not match the reserved serial.');
            }
            return;
        }
        $match = $this->fetchOne(
            "SELECT id FROM inventory_identifiers WHERE brand_id=? AND item_id=? AND entity_type='item' AND status='active' AND identifier_kind IN ('barcode','qr') AND normalized_value=? LIMIT 1",
            array($brand, (int) $source['item_id'], $normalized)
        );
        if (!$match) {
            throw new RuntimeException('Scanned code does not match an active code for this item.');
        }
    }

    private function candidateLines(array $context, array $issue, int $ignoreMovementId = 0, bool $lock = false): array
    {
        list($brand) = $this->brandUser($context);
        $outwardId = (int) $issue['id'];
        $draftOnly = (string) ($issue['status'] ?? '') !== 'posted';
        $reserved = $this->reservedByKey($outwardId, $ignoreMovementId, $draftOnly);
        $lockSql = $lock ? ' FOR UPDATE' : '';
        if ($issue['status'] === 'posted') {
            $rows = $this->fetchAll(
                "SELECT p.id AS outward_pick_id, p.outward_line_id, p.item_id, p.batch_id, p.serial_id, p.stock_balance_id, p.picked_qty, l.item_name, l.item_code, i.item_type, i.serial_tracking_enabled, "
                . "(SELECT COUNT(*) FROM inventory_identifiers x WHERE x.brand_id=i.brand_id AND x.item_id=i.id AND x.entity_type='item' AND x.status='active' AND x.identifier_kind IN ('barcode','qr')) AS code_count, u.unit_short_name "
                . "FROM inventory_outward_pick_allocations p "
                . "JOIN inventory_outward_issue_lines l ON l.id=p.outward_line_id "
                . "JOIN inventory_items i ON i.id=p.item_id AND i.brand_id=? "
                . "LEFT JOIN inventory_units u ON u.id=i.unit_id AND u.brand_id=i.brand_id "
                . "WHERE p.outward_id=? AND p.pick_status='consumed' AND p.picked_qty>0" . $lockSql,
                array($brand, $outwardId)
            );
            if (!$rows) {
                $rows = $this->fetchAll(
                    "SELECT 0 AS outward_pick_id, l.id AS outward_line_id, l.item_id, 0 AS batch_id, 0 AS serial_id, 0 AS stock_balance_id, l.issued_qty AS picked_qty, l.item_name, l.item_code, i.item_type, i.serial_tracking_enabled, "
                    . "(SELECT COUNT(*) FROM inventory_identifiers x WHERE x.brand_id=i.brand_id AND x.item_id=i.id AND x.entity_type='item' AND x.status='active' AND x.identifier_kind IN ('barcode','qr')) AS code_count, u.unit_short_name "
                    . "FROM inventory_outward_issue_lines l JOIN inventory_items i ON i.id=l.item_id AND i.brand_id=? "
                    . "LEFT JOIN inventory_units u ON u.id=i.unit_id AND u.brand_id=i.brand_id WHERE l.outward_id=? AND l.issued_qty>0" . $lockSql,
                    array($brand, $outwardId)
                );
            }
        } else {
            $rows = $this->fetchAll(
                "SELECT p.id AS outward_pick_id, p.outward_line_id, p.item_id, p.batch_id, p.serial_id, p.stock_balance_id, p.picked_qty, l.item_name, l.item_code, i.item_type, i.serial_tracking_enabled, "
                . "(SELECT COUNT(*) FROM inventory_identifiers x WHERE x.brand_id=i.brand_id AND x.item_id=i.id AND x.entity_type='item' AND x.status='active' AND x.identifier_kind IN ('barcode','qr')) AS code_count, u.unit_short_name "
                . "FROM inventory_outward_pick_allocations p "
                . "JOIN inventory_outward_issue_lines l ON l.id=p.outward_line_id "
                . "JOIN inventory_items i ON i.id=p.item_id AND i.brand_id=? "
                . "LEFT JOIN inventory_units u ON u.id=i.unit_id AND u.brand_id=i.brand_id "
                . "WHERE p.outward_id=? AND p.brand_id=? AND p.pick_status='held' AND p.picked_qty>0 ORDER BY p.id" . $lockSql,
                array($brand, $outwardId, $brand)
            );
        }
        $out = array();
        foreach ($rows as $row) {
            $pickId = (int) ($row['outward_pick_id'] ?? 0);
            $key = $pickId > 0 ? ('pick:' . $pickId) : ('line:' . (int) $row['outward_line_id']);
            $left = round((float) $row['picked_qty'] - (float) ($reserved[$key] ?? 0), 4);
            if ($left <= 0) {
                continue;
            }
            $out[] = array(
                'allocation_key' => $key,
                'outward_line_id' => (int) $row['outward_line_id'],
                'outward_pick_id' => $pickId,
                'item_id' => (int) $row['item_id'],
                'item_name' => (string) $row['item_name'],
                'item_code' => (string) $row['item_code'],
                'batch_id' => (int) ($row['batch_id'] ?? 0),
                'serial_id' => (int) ($row['serial_id'] ?? 0),
                'stock_balance_id' => (int) ($row['stock_balance_id'] ?? 0),
                'available_qty' => $left,
                'approved_qty' => round((float) $row['picked_qty'], 4),
                'unit' => (string) ($row['unit_short_name'] ?? ''),
                'item_type' => (string) ($row['item_type'] ?? ''),
                'scan_mode' => $this->scanMode($row),
            );
        }
        return $out;
    }

    private function scanMode(array $row): string
    {
        if ((int) ($row['serial_tracking_enabled'] ?? 0) === 1 || (int) ($row['serial_id'] ?? 0) > 0) {
            return 'required';
        }
        if ((int) ($row['code_count'] ?? 0) > 0) {
            return 'supported';
        }
        return 'none';
    }

    private function reservedByKey(int $outwardId, int $ignoreMovementId = 0, bool $draftOnly = false): array
    {
        $status = $draftOnly ? "m.status='draft'" : "m.status<>'cancelled'";
        $rows = $this->fetchAll(
            "SELECT l.allocation_key, SUM(l.handed_qty) AS qty "
            . "FROM inventory_logistics_movement_lines l "
            . "JOIN inventory_logistics_movements m ON m.id=l.movement_id "
            . "WHERE m.source_outward_id=? AND {$status} AND m.id<>? "
            . "GROUP BY l.allocation_key",
            array($outwardId, $ignoreMovementId)
        );
        $out = array();
        foreach ($rows as $row) {
            $key = (string) ($row['allocation_key'] ?? '');
            if ($key !== '') {
                $out[$key] = (float) $row['qty'];
            }
        }
        return $out;
    }

    private function lockOutward(array $context, int $id): array
    {
        list($brand) = $this->brandUser($context);
        $issue = $this->fetchOne(
            "SELECT * FROM inventory_outward_issues WHERE id=? AND brand_id=? AND status<>'cancelled' LIMIT 1 FOR UPDATE",
            array($id, $brand)
        );
        if (!$issue) {
            throw new RuntimeException('Outward not found in this brand.');
        }
        if ($issue['status'] !== 'posted' && (string) $issue['work_state'] !== 'ready_to_post') {
            throw new RuntimeException('Only an approved or already posted outward can be handed over.');
        }
        $branch = $this->physicalBranch($context, $issue);
        if (FactorBranchId::normalize($issue['branch_id'] ?? '') !== $branch) {
            throw new RuntimeException('The outward branch does not match its warehouse branch.');
        }
        return $issue;
    }

    private function outward(array $context, int $id): array
    {
        list($brand) = $this->brandUser($context);
        $params = array($id, $brand);
        $issue = $this->fetchOne(
            'SELECT * FROM inventory_outward_issues WHERE id=? AND brand_id=? AND status<>\'cancelled\' AND ' . $this->branchSql($context, 'branch_id', $params) . ' LIMIT 1',
            $params
        );
        if (!$issue) {
            throw new RuntimeException('Outward not found in this brand and branch.');
        }
        if ($issue['status'] !== 'posted' && (string) $issue['work_state'] !== 'ready_to_post') {
            throw new RuntimeException('Only an approved or already posted outward can be handed over.');
        }
        return $issue;
    }

    private function movement(array $context, int $id): array
    {
        list($brand, $user) = $this->brandUser($context);
        if (!empty($context['assigned_receiver_only'])) {
            $row = $this->fetchOne(
                'SELECT m.*, o.outward_no, o.status AS outward_status, o.stock_voucher_no AS outward_voucher_no FROM inventory_logistics_movements m LEFT JOIN inventory_outward_issues o ON o.id=m.source_outward_id WHERE m.id=? AND m.receiver_factor_user_id=? LIMIT 1',
                array($id, $user)
            );
            if (!$row) {
                throw new RuntimeException('You can only open handovers assigned to you.');
            }
            $this->assertBrandMember($context, $user, (string) $row['branch_id']);
            return $row;
        }
        $params = array($id, $brand);
        $row = $this->fetchOne(
            'SELECT m.*, o.outward_no, o.status AS outward_status, o.stock_voucher_no AS outward_voucher_no '
            . 'FROM inventory_logistics_movements m LEFT JOIN inventory_outward_issues o ON o.id=m.source_outward_id '
            . 'WHERE m.id=? AND m.brand_id=? AND ' . $this->branchSql($context, 'm.branch_id', $params) . ' LIMIT 1',
            $params
        );
        if (!$row) {
            throw new RuntimeException('Handover not found in this brand and branch.');
        }
        if (!$this->canViewAll($context) && (int) $row['receiver_factor_user_id'] !== $user) {
            throw new RuntimeException('You can only open handovers assigned to you.');
        }
        return $row;
    }

    private function physicalBranch(array $context, array $issue): string
    {
        list($brand) = $this->brandUser($context);
        $warehouse = $this->fetchOne(
            'SELECT id, branch_id FROM inventory_warehouses WHERE id=? AND brand_id=? LIMIT 1',
            array((int) ($issue['warehouse_id'] ?? 0), $brand)
        );
        $branch = FactorBranchId::normalize($warehouse['branch_id'] ?? '');
        if ($branch === '') {
            throw new RuntimeException('The source warehouse has no physical branch. All Branches cannot be stored on a movement.');
        }
        if (!$this->branchAllowed($context, $branch)) {
            throw new RuntimeException('You are not authorized for the source branch of this warehouse.');
        }
        $active = FactorBranchId::normalize($context['branch_id'] ?? '');
        $scope = strtolower(trim((string) ($context['branch_scope'] ?? '')));
        if ($scope !== 'authorized' && $active === '') {
            throw new RuntimeException('Select the source branch. All Branches is not a physical branch.');
        }
        if ($scope !== 'authorized' && $active !== $branch) {
            throw new RuntimeException('Switch to the source branch before handing over this outward.');
        }
        return $branch;
    }

    private function branchAllowed(array $context, string $branch): bool
    {
        $branch = FactorBranchId::normalize($branch);
        if ($branch === '') {
            return false;
        }
        $allowed = $this->allowedBranches($context);
        return !$allowed || in_array($branch, $allowed, true);
    }

    private function allowedBranches(array $context): array
    {
        $clean = array();
        foreach ((array) ($context['authorized_branch_ids'] ?? array()) as $candidate) {
            $candidate = FactorBranchId::normalize($candidate);
            if ($candidate !== '') {
                $clean[$candidate] = $candidate;
            }
        }
        if (!$clean) {
            $one = FactorBranchId::normalize($context['branch_id'] ?? '');
            if ($one !== '') {
                $clean[$one] = $one;
            }
        }
        return array_values($clean);
    }

    private function branchSql(array $context, string $column, array &$params): string
    {
        $allowed = $this->allowedBranches($context);
        $scope = strtolower(trim((string) ($context['branch_scope'] ?? '')));
        if (!empty($context['assigned_receiver_only'])) {
            return '1=1';
        }
        if ($scope === 'authorized') {
            if (!$allowed) {
                return '1=0';
            }
            foreach ($allowed as $branch) {
                $params[] = $branch;
            }
            return $column . ' IN (' . implode(', ', array_fill(0, count($allowed), '?')) . ')';
        }
        $branch = FactorBranchId::normalize($context['branch_id'] ?? '');
        if ($branch === '' || ($allowed && !in_array($branch, $allowed, true))) {
            return '1=0';
        }
        $params[] = $branch;
        return $column . '=?';
    }

    private function event(int $movementId, string $type, int $actor, string $from, string $to, string $note): void
    {
        $id = $this->insertRow('inventory_logistics_events', array(
            'movement_id' => $movementId,
            'event_type' => $type,
            'actor_user_id' => $actor,
            'from_status' => $from,
            'to_status' => $to,
            'note' => substr($note, 0, 1000),
            'created_at' => $this->now(),
        ));
        if ($id <= 0) {
            throw new RuntimeException('Unable to write the handover audit event.');
        }
    }

    private function movementType(string $type): string
    {
        $type = strtolower(trim($type));
        $allowed = array('internal_employee', 'department', 'customer_pickup', 'warehouse_transfer', 'branch_transfer', 'external_custody', 'supplier_return');
        if (!in_array($type, $allowed, true)) {
            throw new RuntimeException('That movement type is not operational yet.');
        }
        return $type;
    }

    private function purpose(string $purpose): string
    {
        $purpose = strtolower(trim($purpose));
        $allowed = array('permanent_issue', 'temporary_custody', 'consumption', 'customer_collection', 'internal_transfer');
        if (!in_array($purpose, $allowed, true)) {
            throw new RuntimeException('That handover purpose is not operational yet.');
        }
        return $purpose;
    }

    private function treatmentFor(string $type, string $purpose, array $issue): string
    {
        $map = array(
            'internal_employee|temporary_custody' => 'custody_transfer',
            'external_custody|temporary_custody' => 'custody_transfer',
            'supplier_return|permanent_issue' => 'stock_out',
            'internal_employee|permanent_issue' => 'stock_out',
            'department|consumption' => 'stock_out',
            'customer_pickup|customer_collection' => 'stock_out',
            'warehouse_transfer|internal_transfer' => 'internal_transfer',
            'branch_transfer|internal_transfer' => 'internal_transfer',
        );
        $key = $type . '|' . $purpose;
        if (!isset($map[$key])) {
            throw new RuntimeException('That movement type and purpose are not a valid combination.');
        }
        if ($issue['status'] === 'posted' && ($map[$key] === 'custody_transfer' || $map[$key] === 'internal_transfer')) {
            throw new RuntimeException('Custody and transfers cannot use an outward that was already posted as a permanent issue.');
        }
        if ($issue['status'] === 'posted') {
            return 'already_posted';
        }
        return $map[$key];
    }

    private function brandUser(array $context): array
    {
        $brand = trim((string) ($context['canonical_brand_id'] ?? $context['brand_id'] ?? ''));
        $user = (int) ($context['user_id'] ?? 0);
        if ($brand === '' || $user <= 0) {
            throw new RuntimeException('Brand and user are required.');
        }
        return array($brand, $user);
    }

    private function manager(array $context): bool
    {
        $permissions = (array) ($context['permissions'] ?? array());
        return in_array('inventory.*', $permissions, true) || in_array('inventory.outwards.manage', $permissions, true);
    }

    private function canManage(array $context): bool
    {
        if (!empty($context['assigned_receiver_only'])) {
            return false;
        }
        $permissions = (array) ($context['permissions'] ?? array());
        foreach (\App\Services\Inventory\InventoryLogisticsAccess::keys('prepare') as $key) {
            if (in_array($key, $permissions, true)) {
                return true;
            }
        }
        return false;
    }

    private function canViewAll(array $context): bool
    {
        if (!empty($context['assigned_receiver_only'])) {
            return false;
        }
        $permissions = (array) ($context['permissions'] ?? array());
        foreach (array_unique(array_merge(\App\Services\Inventory\InventoryLogisticsAccess::keys('challans'), \App\Services\Inventory\InventoryLogisticsAccess::keys('passes'), \App\Services\Inventory\InventoryLogisticsAccess::keys('returns'))) as $key) {
            if (in_array($key, $permissions, true)) {
                return true;
            }
        }
        return false;
    }

    private function canAcknowledgeMovement(array $context, array $movement): bool
    {
        $user = (int) ($context['user_id'] ?? 0);
        $isReceiver = (string) ($movement['receiver_kind'] ?? '') === 'employee' && (int) ($movement['receiver_factor_user_id'] ?? 0) === $user;
        if (!empty($context['assigned_receiver_only'])) {
            return $isReceiver;
        }
        if ($isReceiver) {
            $permissions = (array) ($context['permissions'] ?? array());
            foreach (array('inventory.*', 'inventory.logistics.acknowledge', 'inventory.logistics.handover', 'inventory.logistics.dispatch', 'inventory.outwards.manage') as $key) {
                if (in_array($key, $permissions, true)) {
                    return true;
                }
            }
            return false;
        }
        return $this->canManage($context);
    }
}
