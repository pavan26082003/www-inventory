<?php

namespace App\Models\Inventory;

use App\Services\ERP\FactorBranchId;
use RuntimeException;
use App\Services\Inventory\InventoryLogisticsAccess;

/**
 * Challan and Gate Pass documents linked to one logistics movement.
 * Creating or printing a document does not post stock. Gate exit does.
 */
class InventoryLogisticsDocumentModel extends InventoryBaseModel
{
    public function overview(array $context): array
    {
        $this->assertAction($context, 'overview');
        list($brand) = $this->brandUser($context);
        $params = array($brand);
        $branch = $this->branchSql($context, 'c.branch_id', $params);
        $rows = $this->fetchAll(
            "SELECT c.*, m.movement_no, m.receiver_name, m.warehouse_id, m.stock_voucher_id, m.posting_state, m.handed_over_at, "
            . "p.id AS pass_id, p.pass_no, p.status AS pass_status, p.exited_at "
            . "FROM inventory_logistics_challans c "
            . "JOIN inventory_logistics_movements m ON m.id=c.movement_id "
            . "LEFT JOIN inventory_logistics_gate_passes p ON p.challan_id=c.id AND p.status<>'cancelled' "
            . "WHERE c.brand_id=? AND {$branch} ORDER BY c.id DESC LIMIT 200",
            $params
        );
        $today = date('Y-m-d');
        $cards = array(
            'pending_challans' => 0,
            'passes_awaiting_approval' => 0,
            'passes_awaiting_exit' => 0,
            'released_today' => 0,
            'outstanding_returns' => 0,
            'overdue_returns' => 0,
        );
        $recent = array();
        $pendingPasses = array();
        $awaitingExit = array();
        $due = array();
        $overdue = array();
        $completed = array();
        foreach ($rows as $row) {
            $status = (string) $row['status'];
            if (in_array($status, array('draft', 'awaiting_approval'), true)) {
                $cards['pending_challans']++;
            }
            if ((string) $row['pass_status'] === 'awaiting_approval') {
                $cards['passes_awaiting_approval']++;
                $pendingPasses[] = $row;
            }
            if ((string) $row['pass_status'] === 'approved') {
                $cards['passes_awaiting_exit']++;
                $awaitingExit[] = $row;
            }
            $exited = substr((string) $row['exited_at'], 0, 10);
            if ($exited === $today) {
                $cards['released_today']++;
            }
            if ($status === 'awaiting_return') {
                $cards['outstanding_returns']++;
                $expected = (string) $row['expected_return_on'];
                if ($expected !== '' && $expected < $today) {
                    $cards['overdue_returns']++;
                    $overdue[] = $row;
                } elseif ($expected !== '' && $expected <= date('Y-m-d', strtotime('+7 days'))) {
                    $due[] = $row;
                }
            }
            if (count($recent) < 8) {
                $recent[] = $row;
            }
            if (in_array($status, array('completed', 'released'), true) && count($completed) < 8) {
                $completed[] = $row;
            }
        }
        return array(
            'cards' => $cards,
            'recent_challans' => $recent,
            'pending_passes' => array_slice($pendingPasses, 0, 8),
            'awaiting_exit' => array_slice($awaitingExit, 0, 8),
            'upcoming_returns' => array_slice($due, 0, 8),
            'overdue_returns' => array_slice($overdue, 0, 8),
            'completed' => $completed,
        );
    }

    public function listChallans(array $context, array $filters): array
    {
        $this->assertAction($context, 'challans');
        return $this->challanRows($context, $filters);
    }

    private function challanRows(array $context, array $filters): array
    {
        list($brand) = $this->brandUser($context);
        $params = array($brand);
        $where = 'c.brand_id=? AND ' . $this->branchSql($context, 'c.branch_id', $params);
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        $allowed = array('draft', 'awaiting_approval', 'approved', 'released', 'awaiting_return', 'completed', 'cancelled');
        if (in_array($status, $allowed, true)) {
            $where .= ' AND c.status=?';
            $params[] = $status;
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where .= ' AND (c.challan_no LIKE ? OR m.movement_no LIKE ? OR m.receiver_name LIKE ? OR o.outward_no LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        $rows = $this->fetchAll(
            "SELECT c.*, m.receiver_name, m.warehouse_id, m.source_outward_id, o.outward_no, w.warehouse_name, "
            . "p.pass_no, p.id AS pass_id, p.status AS pass_status "
            . "FROM inventory_logistics_challans c "
            . "JOIN inventory_logistics_movements m ON m.id=c.movement_id "
            . "LEFT JOIN inventory_outward_issues o ON o.id=m.source_outward_id "
            . "LEFT JOIN inventory_warehouses w ON w.id=m.warehouse_id "
            . "LEFT JOIN inventory_logistics_gate_passes p ON p.challan_id=c.id AND p.status<>'cancelled' "
            . "WHERE {$where} ORDER BY c.id DESC LIMIT 200",
            $params
        );
        return array('rows' => $rows, 'summary' => $this->challanSummary($context));
    }

    public function showChallan(array $context, int $id): array
    {
        $this->assertAction($context, 'challans');
        return $this->challanDetail($context, $id);
    }

    private function challanDetail(array $context, int $id): array
    {
        $challan = $this->challan($context, $id);
        $movement = $this->handover()->show($context, (int) $challan['movement_id']);
        $identifiers = $this->fetchAll(
            'SELECT l.id, b.batch_no, s.serial_no, u.unit_short_name FROM inventory_logistics_movement_lines l '
            . 'LEFT JOIN inventory_items i ON i.id=l.item_id AND i.brand_id=? '
            . 'LEFT JOIN inventory_units u ON u.id=i.unit_id AND u.brand_id=i.brand_id '
            . 'LEFT JOIN inventory_batches b ON b.id=l.batch_id AND b.item_id=l.item_id AND b.brand_id=i.brand_id '
            . 'LEFT JOIN inventory_serial_numbers s ON s.id=l.serial_id AND s.item_id=l.item_id AND s.brand_id=i.brand_id '
            . 'WHERE l.movement_id=?', array((string) $challan['brand_id'], (int) $challan['movement_id']));
        $byLine = array_column($identifiers, null, 'id');
        foreach ($movement['lines'] as &$line) { $line = array_merge($line, $byLine[$line['id']] ?? array()); }
        unset($line);
        $passes = $this->fetchAll(
            'SELECT * FROM inventory_logistics_gate_passes WHERE challan_id=? ORDER BY id',
            array($id)
        );
        $returns = $this->fetchAll(
            'SELECT * FROM inventory_logistics_returns WHERE challan_id=? ORDER BY id',
            array($id)
        );
        return array(
            'challan' => $challan,
            'movement' => $movement['movement'],
            'lines' => $this->withOutstanding($movement['lines'], $returns),
            'events' => $movement['events'],
            'passes' => $passes,
            'returns' => $returns,
            'can_approve' => $this->canApprove($context) ? 1 : 0,
            'can_manage' => $this->canManage($context) ? 1 : 0,
            'can_cancel' => $this->canApprove($context) ? 1 : 0,
            'can_record_return' => InventoryLogisticsAccess::allows($context, 'record_return') ? 1 : 0,
            'can_exit' => $this->canExit($context) ? 1 : 0,
        );
    }

    public function warehouses(array $context): array
    {
        $this->assertAction($context, 'prepare');
        list($brand) = $this->brandUser($context);
        $params = array($brand);
        $branch = $this->branchSql($context, 'branch_id', $params);
        return array('rows' => $this->fetchAll(
            "SELECT id, warehouse_code, warehouse_name, branch_id FROM inventory_warehouses WHERE brand_id=? AND {$branch} AND status<>'archived' ORDER BY warehouse_name",
            $params
        ));
    }

    public function saveChallan(array $context, array $payload): array
    {
        if (!$this->canManage($context)) {
            throw new RuntimeException('You do not have permission to create a challan.');
        }
        list($brand, $user) = $this->brandUser($context);
        $key = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($key === '' || strlen($key) > 120) {
            throw new RuntimeException('A challan idempotency key is required.');
        }
        $existing = $this->fetchOne('SELECT id FROM inventory_logistics_challans WHERE brand_id=? AND idempotency_key=? LIMIT 1', array($brand, $key));
        if ($existing) {
            return $this->showChallan($context, (int) $existing['id']);
        }
        $shape = $this->shape((string) ($payload['business_purpose'] ?? ''));
        if ($shape['treatment'] === 'internal_transfer') {
            throw new RuntimeException('Use the existing stock transfer workflow until destination receiving is integrated with Logistics.');
        }
        $challanDate = $this->dateOrToday((string) ($payload['challan_date'] ?? ''));
        if ($shape['receiver_kind'] !== 'employee' && trim((string) ($payload['receiver_name'] ?? '')) === '') {
            throw new RuntimeException('Enter the actual receiving party.');
        }
        if (trim((string) ($payload['carrier_name'] ?? '')) === '') {
            throw new RuntimeException('Enter the person carrying the goods.');
        }
        $returnable = !empty($payload['returnable']) ? 1 : 0;
        if ($shape['treatment'] === 'custody_transfer' && !$returnable) {
            throw new RuntimeException('Goods remaining in company ownership must be returnable for this purpose.');
        }
        if ($shape['treatment'] !== 'custody_transfer') {
            if ($returnable) {
                throw new RuntimeException('That purpose is a permanent issue or a transfer. It cannot be marked returnable.');
            }
            $returnable = 0;
        }
        $expected = trim((string) ($payload['expected_return_on'] ?? ''));
        if ($returnable && (!$this->validDate($expected) || $expected < $challanDate || $expected < date('Y-m-d'))) {
            throw new RuntimeException('Returnable goods need an expected return date.');
        }
        if (!$returnable) {
            $expected = '';
        }
        $transport = $this->transport($payload);
        $action = strtolower(trim((string) ($payload['action'] ?? 'draft')));
        $createContext = $context;
        $createContext['_challan_create_authorized'] = true;
        $created = $this->handover()->create($createContext, array(
            'idempotency_key' => $key,
            'outward_id' => (int) ($payload['outward_id'] ?? 0),
            'movement_type' => $shape['type'],
            'purpose' => $shape['purpose'],
            'receiver_kind' => $shape['receiver_kind'],
            'receiver_factor_user_id' => (int) ($payload['receiver_factor_user_id'] ?? 0),
            'receiver_name' => trim((string) ($payload['receiver_name'] ?? '')),
            'receiver_department' => (string) ($payload['receiver_department'] ?? ''),
            'destination' => (string) ($payload['destination'] ?? ''),
            'notes' => (string) ($payload['remarks'] ?? ''),
            'lines' => isset($payload['lines']) && is_array($payload['lines']) ? $payload['lines'] : array(),
        ));
        $movementId = (int) ($created['movement']['id'] ?? 0);
        if ($movementId <= 0) {
            throw new RuntimeException('The challan movement was not created.');
        }
        try {
            $destWarehouse = (int) ($payload['destination_warehouse_id'] ?? 0);
            if ($shape['treatment'] === 'internal_transfer') {
                if ($destWarehouse <= 0) {
                    throw new RuntimeException('Choose the destination warehouse.');
                }
                $warehouse = $this->fetchOne('SELECT id, branch_id, warehouse_name FROM inventory_warehouses WHERE id=? AND brand_id=? LIMIT 1', array($destWarehouse, $brand));
                $destBranch = FactorBranchId::normalize($warehouse['branch_id'] ?? '');
                if ($destBranch === '') {
                    throw new RuntimeException('The destination warehouse has no physical branch.');
                }
                if (!$this->updateRows('inventory_logistics_movements', array(
                    'destination_warehouse_id' => $destWarehouse,
                    'destination_branch_id' => $destBranch,
                    'receiver_name' => (string) ($warehouse['warehouse_name'] ?? 'Destination warehouse'),
                    'updated_at' => $this->now(),
                ), array('id' => $movementId, 'brand_id' => $brand))) {
                    throw new RuntimeException('Unable to store the destination warehouse.');
                }
            }
            $now = $this->now();
            $status = 'draft';
            if ($action === 'submit') {
                $status = $this->canApprove($context) ? 'approved' : 'awaiting_approval';
            }
            $challanId = $this->insertRow('inventory_logistics_challans', array(
                'brand_id' => $brand,
                'branch_id' => (string) $created['movement']['branch_id'],
                'movement_id' => $movementId,
                'challan_no' => 'TMP-' . substr(sha1($brand . '|challan|' . $key), 0, 16),
                'challan_date' => $challanDate,
                'status' => $status,
                'business_purpose' => $shape['business_purpose'],
                'returnable' => $returnable,
                'expected_return_on' => $expected !== '' ? $expected : null,
                'receiver_kind' => $shape['receiver_kind'],
                'transport_mode' => $transport['mode'],
                'carrier_name' => $transport['carrier_name'],
                'carrier_phone' => $transport['carrier_phone'],
                'vehicle_no' => $transport['vehicle_no'],
                'transporter_name' => $transport['transporter_name'],
                'courier_ref' => $transport['courier_ref'],
                'invoice_ref' => substr(trim((string) ($payload['invoice_ref'] ?? '')), 0, 80),
                'statutory_challan_ref' => substr(trim((string) ($payload['statutory_challan_ref'] ?? '')), 0, 80),
                'eway_bill_ref' => substr(trim((string) ($payload['eway_bill_ref'] ?? '')), 0, 80),
                'remarks' => substr(trim((string) ($payload['remarks'] ?? '')), 0, 3000),
                'prepared_by_user_id' => $user,
                'approved_by_user_id' => $status === 'approved' ? $user : null,
                'approved_at' => $status === 'approved' ? $now : null,
                'idempotency_key' => $key,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($challanId <= 0) {
                throw new RuntimeException('Unable to save the challan.');
            }
            $number = 'CH-' . date('Ymd') . '-' . str_pad((string) $challanId, 5, '0', STR_PAD_LEFT);
            $this->updateRows('inventory_logistics_challans', array('challan_no' => $number), array('id' => $challanId));
            $this->insertRow('inventory_logistics_events', array(
                'movement_id' => $movementId,
                'event_type' => 'challan_saved',
                'actor_user_id' => $user,
                'from_status' => '',
                'to_status' => $status,
                'note' => 'Challan ' . $number . ' saved. Stock was not posted.',
                'created_at' => $now,
            ));
        } catch (\Throwable $e) {
            try {
                $this->handover()->cancel($context, $movementId);
            } catch (\Throwable $ignore) {
            }
            throw $e;
        }
        return $this->showChallan($context, $challanId);
    }

    public function generateDocuments(array $context, array $payload): array
    {
        if (!$this->canManage($context)) {
            throw new RuntimeException('You do not have permission to create a challan.');
        }
        $key = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($key === '' || strlen($key) > 120) {
            throw new RuntimeException('A challan idempotency key is required.');
        }
        list($brand) = $this->brandUser($context);
        $existing = $this->fetchOne(
            'SELECT id, status FROM inventory_logistics_challans WHERE brand_id=? AND idempotency_key=? LIMIT 1',
            array($brand, $key)
        );
        if ($existing && in_array((string) $existing['status'], array('cancelled', 'released', 'awaiting_return', 'completed'), true)) {
            throw new RuntimeException('This challan request was already finished. Open the existing challan instead of creating another.');
        }
        if (!$existing) {
            $payload['action'] = 'submit';
            $shown = $this->saveChallan($context, $payload);
            $challanId = (int) ($shown['challan']['id'] ?? 0);
        } else {
            $challanId = (int) $existing['id'];
            $shown = $this->showChallan($context, $challanId);
            $status = (string) ($shown['challan']['status'] ?? '');
            if ($status === 'draft' || $status === 'awaiting_approval') {
                if ($this->canApprove($context)) {
                    $shown = $this->approveChallan($context, $challanId);
                } elseif ($status === 'draft') {
                    $now = $this->now();
                    $this->updateRows('inventory_logistics_challans', array(
                        'status' => 'awaiting_approval',
                        'updated_at' => $now,
                    ), array('id' => $challanId, 'brand_id' => $brand));
                    $this->insertRow('inventory_logistics_events', array(
                        'movement_id' => (int) $shown['challan']['movement_id'],
                        'event_type' => 'challan_submitted',
                        'actor_user_id' => (int) ($context['user_id'] ?? 0),
                        'from_status' => 'draft',
                        'to_status' => 'awaiting_approval',
                        'note' => 'Challan submitted for approval. Stock was not posted.',
                        'created_at' => $now,
                    ));
                    $shown = $this->showChallan($context, $challanId);
                }
            }
        }
        $status = (string) ($shown['challan']['status'] ?? '');
        if ($status !== 'approved') {
            $shown['document_state'] = 'awaiting_approval';
            $shown['next_action'] = 'A manager must approve this challan before a gate pass can be generated.';
            return $shown;
        }
        if (!$this->canManage($context)) {
            $shown['document_state'] = 'awaiting_pass';
            $shown['next_action'] = 'The challan is approved. A user who can prepare logistics documents must generate the gate pass.';
            return $shown;
        }
        $passKey = strlen($key) <= 115 ? ($key . ':pass') : substr(hash('sha256', $brand . '|' . $key . ':pass'), 0, 40);
        $challan = $shown['challan'];
        try {
            $withPass = $this->createPass($context, array(
                'challan_id' => $challanId,
                'idempotency_key' => $passKey,
                'carrier_name' => (string) ($challan['carrier_name'] ?? ''),
                'carrier_phone' => (string) ($challan['carrier_phone'] ?? ''),
                'vehicle_no' => (string) ($challan['vehicle_no'] ?? ''),
            ));
            $withPass['document_state'] = 'ready';
            return $withPass;
        } catch (\Throwable $e) {
            $shown = $this->showChallan($context, $challanId);
            $shown['document_state'] = 'pass_failed';
            $shown['pass_error'] = $e->getMessage();
            $shown['next_action'] = 'The challan was saved. Generate the gate pass from this challan. A second challan will not be created.';
            return $shown;
        }
    }

    public function approveChallan(array $context, int $id): array
    {
        $this->assertAction($context, 'approve');
        return $this->documentLock($context, $id, function () use ($context, $id) {
            return $this->documentTransaction(function () use ($context, $id) { return $this->approveChallanLocked($context, $id); });
        });
    }

    private function approveChallanLocked(array $context, int $id): array
    {
        if (!$this->canApprove($context)) {
            throw new RuntimeException('You do not have permission to approve a challan.');
        }
        $challan = $this->challan($context, $id);
        if ($challan['status'] === 'approved') {
            return $this->showChallan($context, $id);
        }
        if ($challan['status'] !== 'awaiting_approval' && $challan['status'] !== 'draft') {
            throw new RuntimeException('Only a draft or submitted challan can be approved.');
        }
        $now = $this->now();
        $this->updateRows('inventory_logistics_challans', array(
            'status' => 'approved',
            'approved_by_user_id' => (int) $context['user_id'],
            'approved_at' => $now,
            'updated_at' => $now,
        ), array('id' => $id, 'brand_id' => $challan['brand_id']));
        $this->insertRow('inventory_logistics_events', array(
            'movement_id' => (int) $challan['movement_id'],
            'event_type' => 'challan_approved',
            'actor_user_id' => (int) $context['user_id'],
            'from_status' => (string) $challan['status'],
            'to_status' => 'approved',
            'note' => 'Challan approved. Stock was not posted.',
            'created_at' => $now,
        ));
        return $this->showChallan($context, $id);
    }

    public function cancelChallan(array $context, int $id): array
    {
        $this->assertAction($context, 'cancel');
        return $this->documentLock($context, $id, function () use ($context, $id) {
            return $this->cancelChallanLocked($context, $id);
        });
    }

    private function cancelChallanLocked(array $context, int $id): array
    {
        if (!$this->canApprove($context)) {
            throw new RuntimeException('You do not have permission to cancel a challan.');
        }
        $challan = $this->challan($context, $id);
        if (in_array($challan['status'], array('released', 'awaiting_return', 'completed'), true)) {
            throw new RuntimeException('A released challan cannot be cancelled.');
        }
        $pass = $this->fetchOne("SELECT id, status FROM inventory_logistics_gate_passes WHERE challan_id=? AND status NOT IN ('cancelled','expired') LIMIT 1", array($id));
        if ($pass && $pass['status'] === 'released') {
            throw new RuntimeException('The gate pass has already released these goods.');
        }
        $context['_document_cancel_authorized'] = true;
        $this->handover()->cancel($context, (int) $challan['movement_id']);
        if ($pass) {
            $this->updateRows('inventory_logistics_gate_passes', array('status' => 'cancelled', 'updated_at' => $this->now()), array('id' => (int) $pass['id']));
        }
        $this->updateRows('inventory_logistics_challans', array('status' => 'cancelled', 'updated_at' => $this->now()), array('id' => $id));
        return $this->showChallan($context, $id);
    }

    public function listPasses(array $context, array $filters): array
    {
        $this->assertAction($context, 'passes');
        list($brand) = $this->brandUser($context);
        $params = array($brand);
        $where = 'p.brand_id=? AND ' . $this->branchSql($context, 'p.branch_id', $params);
        if (InventoryLogisticsAccess::gateOnly($context)) { $where .= " AND p.status IN ('approved','released')"; }
        $status = strtolower(trim((string) ($filters['status'] ?? '')));
        if (in_array($status, array('awaiting_approval', 'approved', 'released', 'cancelled', 'expired'), true)) {
            $where .= ' AND p.status=?';
            $params[] = $status;
        }
        if (!empty($filters['returnable'])) {
            $where .= ' AND c.returnable=1';
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where .= ' AND (p.pass_no LIKE ? OR c.challan_no LIKE ? OR p.carrier_name LIKE ? OR p.vehicle_no LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        $rows = $this->fetchAll(
            "SELECT p.*, c.challan_no, c.business_purpose, c.returnable, m.receiver_name, w.warehouse_name "
            . "FROM inventory_logistics_gate_passes p "
            . "JOIN inventory_logistics_challans c ON c.id=p.challan_id "
            . "JOIN inventory_logistics_movements m ON m.id=p.movement_id "
            . "LEFT JOIN inventory_warehouses w ON w.id=m.warehouse_id "
            . "WHERE {$where} ORDER BY p.id DESC LIMIT 200",
            $params
        );
        if (InventoryLogisticsAccess::gateOnly($context)) {
            $keys = array_flip(array('id','pass_no','challan_no','pass_type','warehouse_name','carrier_name','vehicle_no','status','exited_at','valid_until'));
            $rows = array_map(function ($row) use ($keys) { return array_intersect_key($row, $keys); }, $rows);
        }
        return array('rows' => $rows, 'summary' => $this->passSummary($context));
    }

    public function showPass(array $context, int $id): array
    {
        $this->assertAction($context, 'passes');
        $pass = $this->pass($context, $id);
        $gateOnly = InventoryLogisticsAccess::gateOnly($context);
        if ($gateOnly && !in_array($pass['status'], array('approved', 'released'), true)) {
            throw new RuntimeException('Only approved or released passes are available at the gate.');
        }
        $detail = $this->challanDetail($context, (int) $pass['challan_id']);
        $detail['pass'] = $pass;
        if ($gateOnly) {
            // Gate staff need identity and quantities, not return/audit/stock allocation internals.
            $pick = function (array $row, array $keys): array { return array_intersect_key($row, array_flip($keys)); };
            $detail['pass'] = $pick($pass, array('id','pass_no','pass_type','status','carrier_name','vehicle_no','valid_until','exited_at','instructions','issue_date','exit_gate'));
            $detail['challan'] = $pick($detail['challan'], array('id','challan_no','business_purpose','returnable','expected_return_on','transport_mode'));
            $detail['movement'] = $pick($detail['movement'], array('receiver_name','destination','outward_no'));
            $detail['lines'] = array_map(function ($line) use ($pick) { return $pick($line, array('id','item_name','item_code','handed_qty','unit_short_name','serial_no','batch_no','serial_id','batch_id','scanned_code')); }, $detail['lines']);
            unset($detail['events'], $detail['returns'], $detail['passes']);
        }
        $detail['gate_only'] = $gateOnly ? 1 : 0;
        return $detail;
    }

    public function createPass(array $context, array $payload): array
    {
        $this->assertAction($context, 'prepare');
        return $this->documentLock($context, (int) ($payload['challan_id'] ?? 0), function () use ($context, $payload) {
            return $this->documentTransaction(function () use ($context, $payload) { return $this->createPassLocked($context, $payload); });
        });
    }

    private function createPassLocked(array $context, array $payload): array
    {
        if (!$this->canManage($context)) {
            throw new RuntimeException('You do not have permission to generate a gate pass.');
        }
        list($brand, $user) = $this->brandUser($context);
        $key = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($key === '') {
            throw new RuntimeException('A gate pass idempotency key is required.');
        }
        $existing = $this->fetchOne('SELECT id FROM inventory_logistics_gate_passes WHERE brand_id=? AND idempotency_key=? LIMIT 1', array($brand, $key));
        if ($existing) {
            return $this->showPass($context, (int) $existing['id']);
        }
        $challan = $this->challan($context, (int) ($payload['challan_id'] ?? 0));
        if ($challan['status'] !== 'approved') {
            throw new RuntimeException('Approve the challan before generating a gate pass.');
        }
        $open = $this->fetchOne("SELECT id FROM inventory_logistics_gate_passes WHERE challan_id=? AND status NOT IN ('cancelled','expired') LIMIT 1", array((int) $challan['id']));
        if ($open) {
            return $this->showPass($context, (int) $open['id']);
        }
        $movement = $this->fetchOne('SELECT * FROM inventory_logistics_movements WHERE id=? AND brand_id=? LIMIT 1', array((int) $challan['movement_id'], $brand));
        if (!$movement || $movement['status'] !== 'draft' || (string) $movement['posting_state'] === 'posted') {
            throw new RuntimeException('This movement is no longer waiting for a gate exit.');
        }
        $now = $this->now();
        $status = $this->canApprove($context) ? 'approved' : 'awaiting_approval';
        $valid = trim((string) ($payload['valid_until'] ?? ''));
        if ($valid !== '') {
            $valid = str_replace('T', ' ', $valid);
            if (strlen($valid) === 16) { $valid .= ':00'; }
            $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $valid);
            if (!$parsed || $parsed->format('Y-m-d H:i:s') !== $valid || $parsed->getTimestamp() <= time()) {
                throw new RuntimeException('Enter a valid future pass expiry.');
            }
        }
        if (trim((string) $challan['carrier_name']) === '') {
            throw new RuntimeException('A gate pass needs the goods carrier name.');
        }
        $passId = $this->insertRow('inventory_logistics_gate_passes', array(
            'brand_id' => $brand,
            'branch_id' => (string) $challan['branch_id'],
            'challan_id' => (int) $challan['id'],
            'movement_id' => (int) $challan['movement_id'],
            'pass_no' => 'TMP-' . substr(sha1($brand . '|pass|' . $key), 0, 16),
            'pass_type' => (int) $challan['returnable'] === 1 ? 'RGP' : 'NRGP',
            'status' => $status,
            'issue_date' => date('Y-m-d'),
            'valid_until' => $valid !== '' ? $valid : null,
            'exit_gate' => substr(trim((string) ($payload['exit_gate'] ?? '')), 0, 80),
            'carrier_name' => substr(trim((string) $challan['carrier_name']), 0, 160),
            'carrier_phone' => substr(trim((string) $challan['carrier_phone']), 0, 40),
            'vehicle_no' => substr(trim((string) $challan['vehicle_no']), 0, 40),
            'instructions' => substr(trim((string) ($payload['instructions'] ?? '')), 0, 1000),
            'idempotency_key' => $key,
            'created_by_user_id' => $user,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($passId <= 0) {
            throw new RuntimeException('Unable to generate the gate pass.');
        }
        $number = 'GP-' . date('Ymd') . '-' . str_pad((string) $passId, 5, '0', STR_PAD_LEFT);
        $this->updateRows('inventory_logistics_gate_passes', array('pass_no' => $number), array('id' => $passId));
        $this->insertRow('inventory_logistics_events', array(
            'movement_id' => (int) $challan['movement_id'],
            'event_type' => 'gate_pass_created',
            'actor_user_id' => $user,
            'from_status' => 'approved',
            'to_status' => $status,
            'note' => 'Gate pass ' . $number . ' generated. Stock was not posted.',
            'created_at' => $now,
        ));
        return $this->showPass($context, $passId);
    }

    public function approvePass(array $context, int $id): array
    {
        $this->assertAction($context, 'approve');
        return $this->documentLock($context, (int) $this->pass($context, $id)['challan_id'], function () use ($context, $id) {
            return $this->documentTransaction(function () use ($context, $id) { return $this->approvePassLocked($context, $id); });
        });
    }

    private function approvePassLocked(array $context, int $id): array
    {
        if (!$this->canApprove($context)) {
            throw new RuntimeException('You do not have permission to approve a gate pass.');
        }
        $pass = $this->pass($context, $id);
        if ($pass['status'] === 'approved') {
            return $this->showPass($context, $id);
        }
        if ($pass['status'] !== 'awaiting_approval') {
            throw new RuntimeException('This gate pass is not waiting for approval.');
        }
        if (!empty($pass['valid_until']) && strtotime((string) $pass['valid_until']) <= time()) { throw new RuntimeException('This gate pass has expired. Cancel the challan and prepare a valid pass.'); }
        if (!$this->updateRows('inventory_logistics_gate_passes', array('status' => 'approved', 'updated_at' => $this->now()), array('id' => $id))) { throw new RuntimeException('Unable to approve gate pass.'); }
        $this->insertRow('inventory_logistics_events', array(
            'movement_id' => (int) $pass['movement_id'],
            'event_type' => 'gate_pass_approved',
            'actor_user_id' => (int) $context['user_id'],
            'from_status' => 'awaiting_approval',
            'to_status' => 'approved',
            'note' => 'Gate pass approved for exit. Stock was not posted.',
            'created_at' => $this->now(),
        ));
        return $this->showPass($context, $id);
    }

    public function exitPass(array $context, int $id, string $note, array $verification = array()): array
    {
        $this->assertAction($context, 'exit');
        return $this->documentLock($context, (int) $this->pass($context, $id)['challan_id'], function () use ($context, $id, $note, $verification) {
            return $this->exitPassLocked($context, $id, $note, $verification);
        });
    }

    private function exitPassLocked(array $context, int $id, string $note, array $verification = array()): array
    {
        if (!$this->canExit($context)) {
            throw new RuntimeException('You do not have permission to confirm a gate exit.');
        }
        $pass = $this->pass($context, $id);
        if ($pass['status'] === 'released') {
            return $this->showPass($context, $id);
        }
        if ($pass['status'] === 'cancelled' || $pass['status'] === 'expired') {
            throw new RuntimeException('A cancelled or expired gate pass cannot release goods.');
        }
        if ($pass['status'] !== 'approved') {
            throw new RuntimeException('Approve the gate pass before confirming the exit.');
        }
        $challan = $this->challan($context, (int) $pass['challan_id']);
        $detail = $this->challanDetail($context, (int) $pass['challan_id']);
        $movement = $detail['movement'];
        $posted = (string) $movement['posting_state'] === 'posted';
        if (!$posted) {
            if ($challan['status'] !== 'approved') { throw new RuntimeException('The linked challan is not approved.'); }
            if (!empty($pass['valid_until']) && strtotime((string) $pass['valid_until']) < time()) {
                throw new RuntimeException('This gate pass expired before the goods left.');
            }
            if ((string) $movement['stock_treatment'] === 'internal_transfer') {
                throw new RuntimeException('Use the existing transfer workflow until destination receipt is integrated.');
            }
            if (in_array((string) $movement['stock_treatment'], array('custody_transfer', 'pending_custody'), true) && (int) $challan['returnable'] !== 1) {
                throw new RuntimeException('This custody issue must be returnable. Correct the challan before release.');
            }
            if (trim((string) $pass['carrier_name']) === '' || trim((string) $movement['receiver_name']) === '' || $movement['receiver_name'] === 'Receiver') { throw new RuntimeException('Carrier and actual receiver must be recorded before release.'); }
            $this->verifyExit($detail['lines'], $verification);
            $context['_gate_exit_authorized'] = true;
            $this->handover()->confirm($context, (int) $pass['movement_id']);
            $movement = $this->fetchOne('SELECT * FROM inventory_logistics_movements WHERE id=? LIMIT 1', array((int) $pass['movement_id']));
        }
        if (!$movement || (string) $movement['posting_state'] !== 'posted' || (int) $movement['stock_voucher_id'] <= 0) {
            throw new RuntimeException('The gate exit did not post the stock movement.');
        }
        $next = (int) $challan['returnable'] === 1 ? 'awaiting_return' : 'completed';
        $now = $this->now();
        $exited = (string) ($movement['handed_over_at'] ?: $now);
        // Use the recorded handover actor when finalizing a prior successful posting.
        $actor = $this->fetchOne("SELECT actor_user_id FROM inventory_logistics_events WHERE movement_id=? AND event_type='handed_over' ORDER BY id DESC LIMIT 1", array((int) $pass['movement_id']));
        $verifiedBy = (int) ($actor['actor_user_id'] ?? $context['user_id']);
        $this->beginTransaction();
        try {
            $changed = $this->executeAffectingStatement("UPDATE inventory_logistics_gate_passes SET status='released', stock_voucher_id=?, exited_at=?, verified_by_user_id=?, exit_note=?, updated_at=? WHERE id=? AND status='approved'", array((int) $movement['stock_voucher_id'], $exited, $verifiedBy, substr($note, 0, 1000), $now, $id));
            if ($changed !== 1) { throw new RuntimeException('Gate pass state changed. Reload and retry.'); }
            if (!$this->updateRows('inventory_logistics_challans', array('status' => $next, 'updated_at' => $now), array('id' => (int) $challan['id']))) {
                throw new RuntimeException('Unable to finalize the challan. Retry gate exit to link the posted voucher.');
            }
            if ($this->insertRow('inventory_logistics_events', array(
                'movement_id' => (int) $pass['movement_id'], 'event_type' => 'gate_exit',
                'actor_user_id' => $verifiedBy, 'from_status' => 'approved', 'to_status' => 'released',
                'note' => 'Gate exit confirmed. Stock voucher ' . (int) $movement['stock_voucher_id'] . '.', 'created_at' => $now,
            )) <= 0) { throw new RuntimeException('Unable to record the exit audit event. Retry gate exit.'); }
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return $this->showPass($context, $id);
    }

    private function verifyExit(array $lines, array $verification): void
    {
        if (($verification['carrier_verified'] ?? false) !== true || ($verification['identifiers_verified'] ?? false) !== true) {
            throw new RuntimeException('Confirm the carrier, quantities and applicable item identifiers at the gate.');
        }
        $actual = $verification['lines'] ?? array();
        if (!is_array($actual) || !$lines || count($actual) !== count($lines)) {
            throw new RuntimeException('Verify every authorized line.');
        }
        $expected = array();
        foreach ($lines as $line) { $expected[(int) $line['id']] = (float) $line['handed_qty']; }
        foreach ($actual as $line) {
            if (!is_array($line)) { throw new RuntimeException('Invalid verification line.'); }
            $id = (int) ($line['id'] ?? 0);
            $qty = $line['quantity'] ?? null;
            if (!isset($expected[$id]) || !is_numeric($qty) || !is_finite((float) $qty) || abs((float) $qty - $expected[$id]) > 0.00001) {
                throw new RuntimeException('Full authorized quantities must match. Split the challan before release if quantities differ.');
            }
            unset($expected[$id]);
        }
    }

    public function listReturns(array $context, array $filters): array
    {
        $this->assertAction($context, 'returns');
        $filters['status'] = 'awaiting_return';
        if (!empty($filters['return_status']) && $filters['return_status'] !== 'awaiting_return') {
            $filters['status'] = '';
        }
        $open = $this->challanRows($context, array('status' => 'awaiting_return', 'search' => (string) ($filters['search'] ?? '')));
        $done = $this->challanRows($context, array('status' => 'completed', 'search' => (string) ($filters['search'] ?? '')));
        $listed = array('rows' => array_merge($open['rows'], $done['rows']));
        $rows = array();
        foreach ($listed['rows'] as $row) {
            if ((int) $row['returnable'] !== 1) {
                continue;
            }
            $detail = $this->challanDetail($context, (int) $row['id']);
            $issued = 0.0;
            $returned = 0.0;
            $units = array();
            foreach ($detail['lines'] as $line) {
                $issued += (float) $line['handed_qty'];
                $returned += (float) $line['returned_qty'];
                $units[(string) ($line['item_code'] ?? $line['item_id'])] = true;
            }
            $row['issued_qty'] = count($units) === 1 ? $issued : null;
            $row['returned_qty'] = count($units) === 1 ? $returned : null;
            $row['outstanding_qty'] = count($units) === 1 ? round($issued - $returned, 4) : null;
            $row['mixed_units'] = count($units) === 1 ? 0 : 1;
            $row['return_state'] = ($issued - $returned) <= 0.0001 ? 'fully_returned' : ($returned > 0 ? 'partially_returned' : 'awaiting_return');
            $expected = (string) $row['expected_return_on'];
            if ($row['return_state'] !== 'fully_returned' && $expected !== '' && $expected < date('Y-m-d')) {
                $row['return_state'] = 'overdue';
            }
            if ($expected === date('Y-m-d') && $row['return_state'] === 'awaiting_return') {
                $row['return_state'] = 'due_today';
            }
            $wanted = strtolower(trim((string) ($filters['return_status'] ?? '')));
            if ($wanted !== '' && $wanted !== $row['return_state']) {
                continue;
            }
            $rows[] = $row;
        }
        return array('rows' => $rows, 'summary' => $this->returnSummary($rows));
    }

    public function showReturn(array $context, int $id): array
    {
        $this->assertAction($context, 'returns');
        $row = $this->challan($context, $id);
        if ((int) $row['returnable'] !== 1 || !in_array($row['status'], array('awaiting_return','completed'), true)) {
            throw new RuntimeException('Returnable released challan not found.');
        }
        return $this->challanDetail($context, $id);
    }

    public function recordReturn(array $context, array $payload): array
    {
        $this->assertAction($context, 'record_return');
        return $this->documentLock($context, (int) ($payload['challan_id'] ?? 0), function () use ($context, $payload) { return $this->documentTransaction(function () use ($context, $payload) { return $this->recordReturnLocked($context, $payload); }); });
    }

    private function recordReturnLocked(array $context, array $payload): array
    {
        if (!InventoryLogisticsAccess::allows($context, 'record_return')) {
            throw new RuntimeException('You do not have permission to record a return.');
        }
        list($brand, $user) = $this->brandUser($context);
        $key = trim((string) ($payload['idempotency_key'] ?? ''));
        if ($key === '') {
            throw new RuntimeException('A return idempotency key is required.');
        }
        $existing = $this->fetchOne('SELECT id, challan_id FROM inventory_logistics_returns WHERE brand_id=? AND idempotency_key=? LIMIT 1', array($brand, $key));
        if ($existing) {
            return $this->showReturn($context, (int) $existing['challan_id']);
        }
        $challan = $this->challan($context, (int) ($payload['challan_id'] ?? 0));
        if ((int) $challan['returnable'] !== 1 || $challan['status'] !== 'awaiting_return') {
            throw new RuntimeException('Only a released returnable challan can take goods back.');
        }
        $lineId = (int) ($payload['movement_line_id'] ?? 0);
        $line = $this->fetchOne('SELECT * FROM inventory_logistics_movement_lines WHERE id=? AND movement_id=? LIMIT 1', array($lineId, (int) $challan['movement_id']));
        if (!$line) {
            throw new RuntimeException('That item is not on this challan.');
        }
        foreach (array('good_qty', 'damaged_qty', 'missing_qty') as $field) {
            $value = $payload[$field] ?? 0;
            if ($value === '') { $value = 0; }
            if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0) {
                throw new RuntimeException('Return quantities must be non-negative numbers.');
            }
        }
        $good = round((float) ($payload['good_qty'] ?? 0), 4);
        $damaged = round((float) ($payload['damaged_qty'] ?? 0), 4);
        $missing = round((float) ($payload['missing_qty'] ?? 0), 4);
        if ($damaged > 0 || $missing > 0) { throw new RuntimeException('Damaged or missing return resolution is not available in this release. Contact the Inventory manager.'); }
        $qty = round($good + $damaged + $missing, 4);
        if ($qty <= 0) {
            throw new RuntimeException('Enter the quantity coming back.');
        }
        $open = $this->lineOutstanding($line);
        if ($qty > $open + 0.00001) {
            throw new RuntimeException('The return is above the outstanding quantity.');
        }
        $now = $this->now();
        $returnId = $this->insertRow('inventory_logistics_returns', array(
            'brand_id' => $brand,
            'branch_id' => (string) $challan['branch_id'],
            'movement_id' => (int) $challan['movement_id'],
            'challan_id' => (int) $challan['id'],
            'movement_line_id' => $lineId,
            'returned_qty' => $qty,
            'good_qty' => $good,
            'damaged_qty' => $damaged,
            'missing_qty' => $missing,
            'status' => 'recorded',
            'return_date' => $this->dateOrToday((string) ($payload['return_date'] ?? '')),
            'returning_person' => substr(trim((string) ($payload['returning_person'] ?? '')), 0, 160),
            'condition_note' => substr(trim((string) ($payload['condition_note'] ?? '')), 0, 300),
            'remarks' => substr(trim((string) ($payload['remarks'] ?? '')), 0, 1000),
            'idempotency_key' => $key,
            'created_by_user_id' => $user,
            'created_at' => $now,
            'updated_at' => $now,
        ));
        if ($returnId <= 0) {
            throw new RuntimeException('Unable to record the return.');
        }
        $this->insertRow('inventory_logistics_events', array(
            'movement_id' => (int) $challan['movement_id'],
            'event_type' => 'return_recorded',
            'actor_user_id' => $user,
            'from_status' => 'awaiting_return',
            'to_status' => 'recorded',
            'note' => 'Return recorded for ' . $qty . '. Stock stays in custody until it is accepted.',
            'created_at' => $now,
        ));
        return $this->showReturn($context, (int) $challan['id']);
    }

    public function acceptReturn(array $context, int $returnId): array
    {
        $this->assertAction($context, 'accept_return');
        return $this->documentLock($context, $this->returnChallanId($context, $returnId), function () use ($context, $returnId) { return $this->documentTransaction(function () use ($context, $returnId) { return $this->acceptReturnLocked($context, $returnId); }); });
    }

    private function acceptReturnLocked(array $context, int $returnId): array
    {
        if (!$this->canApprove($context)) {
            throw new RuntimeException('You do not have permission to accept a return into the warehouse.');
        }
        list($brand) = $this->brandUser($context);
        $row = $this->fetchOne('SELECT * FROM inventory_logistics_returns WHERE id=? AND brand_id=? LIMIT 1', array($returnId, $brand));
        if (!$row) {
            throw new RuntimeException('Return not found.');
        }
        $this->challan($context, (int) $row['challan_id']);
        if ($row['status'] === 'accepted') {
            return $this->showReturn($context, (int) $row['challan_id']);
        }
        if ($row['status'] !== 'recorded') {
            throw new RuntimeException('This return is not waiting for acceptance.');
        }
        $movement = $this->fetchOne('SELECT * FROM inventory_logistics_movements WHERE id=? AND brand_id=? LIMIT 1', array((int) $row['movement_id'], $brand));
        $line = $this->fetchOne('SELECT * FROM inventory_logistics_movement_lines WHERE id=? LIMIT 1', array((int) $row['movement_line_id']));
        $balance = $this->fetchOne('SELECT location_id FROM inventory_stock_balances WHERE id=? LIMIT 1', array((int) $line['stock_balance_id']));
        $good = round((float) $row['good_qty'], 4);
        $voucherId = 0;
        if ($good > 0) {
            $context['_logistics_authorized'] = true;
            $posted = (new InventoryStockControlModel())->receiveLogisticsCustody($context, array(
                'mode' => 'return',
                'movement_id' => (int) $movement['id'],
                'return_id' => $returnId,
                'warehouse_id' => (int) $movement['warehouse_id'],
                'branch_id' => (string) $movement['branch_id'],
                'custody_location_id' => (int) $movement['custody_location_id'],
                'source_location_id' => (int) ($balance['location_id'] ?? 0),
                'item_id' => (int) $line['item_id'],
                'batch_id' => (int) ($line['batch_id'] ?? 0),
                'serial_id' => (int) ($line['serial_id'] ?? 0),
                'quantity' => $good,
                'idempotency_key' => 'logistics-return-' . $brand . '-' . $returnId,
                'remarks' => 'Accepted return of challan goods into the warehouse location.',
            ));
            $voucherId = (int) ($posted['voucher_id'] ?? 0);
            if ($voucherId <= 0) {
                throw new RuntimeException('Accepting the return did not post stock.');
            }
        }
        $now = $this->now();
        if (!$this->updateRows('inventory_logistics_returns', array(
            'status' => 'accepted',
            'stock_voucher_id' => $voucherId > 0 ? $voucherId : null,
            'updated_at' => $now,
        ), array('id' => $returnId, 'status' => 'recorded'))) { throw new RuntimeException('Unable to finalize return receipt.'); }
        $open = $this->challanOutstanding((int) $row['challan_id']);
        if ($open <= 0.0001) {
            $this->updateRows('inventory_logistics_challans', array('status' => 'completed', 'updated_at' => $now), array('id' => (int) $row['challan_id']));
        }
        $this->insertRow('inventory_logistics_events', array(
            'movement_id' => (int) $row['movement_id'],
            'event_type' => 'return_accepted',
            'actor_user_id' => (int) $context['user_id'],
            'from_status' => 'recorded',
            'to_status' => 'accepted',
            'note' => 'Good quantity returned to the warehouse. Voucher ' . $voucherId . '.',
            'created_at' => $now,
        ));
        return $this->showReturn($context, (int) $row['challan_id']);
    }

    public function extendReturn(array $context, int $challanId, string $date, string $reason): array
    {
        if (!$this->canApprove($context)) {
            throw new RuntimeException('You do not have permission to extend a return date.');
        }
        $challan = $this->challan($context, $challanId);
        if ((int) $challan['returnable'] !== 1) {
            throw new RuntimeException('This challan is not returnable.');
        }
        if (!$this->validDate($date) || $date < date('Y-m-d') || $date <= (string) $challan['expected_return_on'] || $challan['status'] !== 'awaiting_return') {
            throw new RuntimeException('Enter the new return date.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new RuntimeException('Record why the return date changed.');
        }
        $this->updateRows('inventory_logistics_challans', array('expected_return_on' => $date, 'updated_at' => $this->now()), array('id' => $challanId));
        $this->insertRow('inventory_logistics_events', array(
            'movement_id' => (int) $challan['movement_id'],
            'event_type' => 'return_extended',
            'actor_user_id' => (int) $context['user_id'],
            'from_status' => (string) $challan['expected_return_on'],
            'to_status' => $date,
            'note' => $reason,
            'created_at' => $this->now(),
        ));
        return $this->showReturn($context, $challanId);
    }

    public function writeOff(array $context, int $returnId): array
    {
        $this->assertAction($context, 'accept_return');
        return $this->documentLock($context, $this->returnChallanId($context, $returnId), function () use ($context, $returnId) { return $this->writeOffLocked($context, $returnId); });
    }

    private function writeOffLocked(array $context, int $returnId): array
    {
        throw new RuntimeException('Logistics write-off is disabled until the authorized discrepancy resolution and stock reconciliation workflow is integrated.');
    }

    public function markPrinted(array $context, string $kind, int $id): array
    {
        $this->assertAction($context, $kind === 'pass' ? 'passes' : 'challans');
        if ($kind === 'pass') {
            $detail = $this->showPass($context, $id);
            $pass = $detail['pass'];
            if (!in_array($pass['status'], array('approved','released'), true)) { throw new RuntimeException('Only authorized gate passes can be printed.'); }
            if ($pass['status'] === 'approved' && !empty($pass['valid_until']) && strtotime($pass['valid_until']) < time()) { throw new RuntimeException('This pass has expired.'); }
            $this->executeAffectingStatement('UPDATE inventory_logistics_gate_passes SET print_count=print_count+1, updated_at=? WHERE id=?', array($this->now(), $id));
            return $this->showPass($context, $id);
        }
        $challan = $this->challan($context, $id);
        if (!in_array($challan['status'], array('approved','released','awaiting_return','completed'), true)) { throw new RuntimeException('Only authorized challans can be printed.'); }
        $this->executeAffectingStatement('UPDATE inventory_logistics_challans SET print_count=print_count+1, updated_at=? WHERE id=?', array($this->now(), $id));
        return $this->showChallan($context, (int) $challan['id']);
    }

    private function returnChallanId(array $context, int $id): int
    {
        list($brand) = $this->brandUser($context);
        $params = array($id, $brand);
        $branch = $this->branchSql($context, 'branch_id', $params);
        $row = $this->fetchOne("SELECT challan_id FROM inventory_logistics_returns WHERE id=? AND brand_id=? AND {$branch} LIMIT 1", $params);
        if (!$row) { throw new RuntimeException('Return not found in an authorized branch.'); }
        return (int) $row['challan_id'];
    }

    private function challan(array $context, int $id): array
    {
        list($brand) = $this->brandUser($context);
        $params = array($id, $brand);
        $branch = $this->branchSql($context, 'branch_id', $params);
        $row = $this->fetchOne("SELECT * FROM inventory_logistics_challans WHERE id=? AND brand_id=? AND {$branch} LIMIT 1", $params);
        if (!$row) {
            throw new RuntimeException('Challan not found in an authorized branch.');
        }
        return $row;
    }

    private function pass(array $context, int $id): array
    {
        list($brand) = $this->brandUser($context);
        $params = array($id, $brand);
        $branch = $this->branchSql($context, 'branch_id', $params);
        $row = $this->fetchOne("SELECT * FROM inventory_logistics_gate_passes WHERE id=? AND brand_id=? AND {$branch} LIMIT 1", $params);
        if (!$row) {
            throw new RuntimeException('Gate pass not found in an authorized branch.');
        }
        return $row;
    }

    private function shape(string $purpose): array
    {
        $purpose = strtolower(trim($purpose));
        $map = array(
            'customer_delivery' => array('customer_pickup', 'customer_collection', 'customer', 'stock_out'),
            'employee_collection' => array('internal_employee', 'temporary_custody', 'employee', 'custody_transfer'),
            'field_sales' => array('internal_employee', 'temporary_custody', 'employee', 'custody_transfer'),
            'sales_sample' => array('internal_employee', 'temporary_custody', 'employee', 'custody_transfer'),
            'demonstration' => array('internal_employee', 'temporary_custody', 'employee', 'custody_transfer'),
            'department_issue' => array('department', 'consumption', 'department', 'stock_out'),
            'branch_transfer' => array('branch_transfer', 'internal_transfer', 'branch', 'internal_transfer'),
            'warehouse_transfer' => array('warehouse_transfer', 'internal_transfer', 'warehouse', 'internal_transfer'),
            'job_work' => array('external_custody', 'temporary_custody', 'external', 'custody_transfer'),
            'repair_service' => array('external_custody', 'temporary_custody', 'external', 'custody_transfer'),
            'supplier_return' => array('supplier_return', 'permanent_issue', 'supplier', 'stock_out'),
        );
        if (!isset($map[$purpose])) {
            throw new RuntimeException('Choose a movement purpose.');
        }
        return array(
            'business_purpose' => $purpose,
            'type' => $map[$purpose][0],
            'purpose' => $map[$purpose][1],
            'receiver_kind' => $map[$purpose][2],
            'treatment' => $map[$purpose][3],
        );
    }

    private function transport(array $payload): array
    {
        $mode = strtolower(trim((string) ($payload['transport_mode'] ?? 'hand_carried')));
        $allowed = array('hand_carried', 'company_vehicle', 'private_vehicle', 'customer_pickup', 'courier', 'external_transporter', 'other');
        if (!in_array($mode, $allowed, true)) {
            throw new RuntimeException('Choose a transport mode.');
        }
        $vehicle = substr(trim((string) ($payload['vehicle_no'] ?? '')), 0, 40);
        $transporter = substr(trim((string) ($payload['transporter_name'] ?? '')), 0, 160);
        $courierRef = substr(trim((string) ($payload['courier_ref'] ?? '')), 0, 80);
        if ($mode === 'hand_carried' || $mode === 'customer_pickup') {
            $vehicle = '';
            $transporter = '';
            $courierRef = '';
        }
        if (in_array($mode, array('company_vehicle', 'private_vehicle'), true)) {
            $transporter = '';
            $courierRef = '';
            if ($vehicle === '') {
                throw new RuntimeException('Enter the vehicle number.');
            }
        }
        if ($mode === 'courier' || $mode === 'external_transporter') {
            $vehicle = '';
            if ($transporter === '') {
                throw new RuntimeException('Enter the transporter or courier name.');
            }
        }
        return array(
            'mode' => $mode,
            'carrier_name' => substr(trim((string) ($payload['carrier_name'] ?? '')), 0, 160),
            'carrier_phone' => substr(trim((string) ($payload['carrier_phone'] ?? '')), 0, 40),
            'vehicle_no' => $vehicle,
            'transporter_name' => $transporter,
            'courier_ref' => $courierRef,
        );
    }

    private function withOutstanding(array $lines, array $returns): array
    {
        foreach ($lines as $index => $line) {
            $accepted = 0.0;
            foreach ($returns as $return) {
                if ((int) $return['movement_line_id'] === (int) $line['id'] && $return['status'] === 'accepted') {
                    $accepted += (float) $return['good_qty'];
                }

            }
            $lines[$index]['returned_qty'] = $accepted;
            $lines[$index]['outstanding_qty'] = max(0, round((float) $line['handed_qty'] - $accepted, 4));
            $lines[$index]['recordable_qty'] = max(0, $this->lineOutstanding($line));
        }
        return $lines;
    }

    private function lineOutstanding(array $line): float
    {
        $taken = $this->fetchOne(
            "SELECT COALESCE(SUM(CASE WHEN status IN ('accepted','recorded') THEN returned_qty ELSE 0 END),0) AS qty FROM inventory_logistics_returns WHERE movement_line_id=?",
            array((int) $line['id'])
        );
        return round((float) $line['handed_qty'] - (float) ($taken['qty'] ?? 0), 4);
    }

    private function challanOutstanding(int $challanId): float
    {
        $issued = $this->fetchOne(
            'SELECT COALESCE(SUM(l.handed_qty),0) AS qty FROM inventory_logistics_movement_lines l INNER JOIN inventory_logistics_challans c ON c.movement_id=l.movement_id WHERE c.id=?',
            array($challanId)
        );
        $back = $this->fetchOne(
            "SELECT COALESCE(SUM(CASE WHEN status='accepted' THEN good_qty ELSE 0 END),0) AS qty FROM inventory_logistics_returns WHERE challan_id=?",
            array($challanId)
        );
        return round((float) ($issued['qty'] ?? 0) - (float) ($back['qty'] ?? 0), 4);
    }

    private function challanSummary(array $context): array
    {
        list($brand) = $this->brandUser($context);
        $params = array($brand);
        $branch = $this->branchSql($context, 'branch_id', $params);
        $rows = $this->fetchAll("SELECT status, COUNT(*) AS total FROM inventory_logistics_challans WHERE brand_id=? AND {$branch} GROUP BY status", $params);
        $summary = array('total' => 0, 'draft' => 0, 'awaiting_approval' => 0, 'approved' => 0, 'released' => 0, 'awaiting_return' => 0, 'completed' => 0, 'cancelled' => 0);
        foreach ($rows as $row) {
            $summary[(string) $row['status']] = (int) $row['total'];
            $summary['total'] += (int) $row['total'];
        }
        return $summary;
    }

    private function passSummary(array $context): array
    {
        list($brand) = $this->brandUser($context);
        $params = array($brand);
        $branch = $this->branchSql($context, 'p.branch_id', $params);
        if (InventoryLogisticsAccess::gateOnly($context)) { $branch .= " AND p.status IN ('approved','released')"; }
        $rows = $this->fetchAll(
            "SELECT p.status, c.returnable, COUNT(*) AS total FROM inventory_logistics_gate_passes p JOIN inventory_logistics_challans c ON c.id=p.challan_id WHERE p.brand_id=? AND {$branch} GROUP BY p.status, c.returnable",
            $params
        );
        $summary = array('awaiting_approval' => 0, 'approved' => 0, 'released' => 0, 'returnable' => 0, 'cancelled' => 0);
        foreach ($rows as $row) {
            $status = (string) $row['status'];
            if (isset($summary[$status])) {
                $summary[$status] += (int) $row['total'];
            }
            if ($status === 'expired') {
                $summary['cancelled'] += (int) $row['total'];
            }
            if ((int) $row['returnable'] === 1 && $status !== 'cancelled') {
                $summary['returnable'] += (int) $row['total'];
            }
        }
        return $summary;
    }

    private function returnSummary(array $rows): array
    {
        $summary = array('awaiting_return' => 0, 'due_today' => 0, 'overdue' => 0, 'partially_returned' => 0, 'fully_returned' => 0);
        foreach ($rows as $row) {
            $state = (string) ($row['return_state'] ?? '');
            if (isset($summary[$state])) {
                $summary[$state]++;
            }
        }
        return $summary;
    }

    private function handover(): InventoryLogisticsHandoverModel
    {
        return new InventoryLogisticsHandoverModel();
    }

    private function dateOrToday(string $value): string
    {
        if ($value === '') { return date('Y-m-d'); }
        if (!$this->validDate($value)) { throw new RuntimeException('Enter a valid calendar date.'); }
        return $value;
    }

    private function validDate(string $value): bool
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)) { return false; }
        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    // Named lock survives the stock service transaction; all document mutations for
    // a challan are serialized on the same Inventory database connection.
    private function documentTransaction(callable $work): array
    {
        $this->beginTransaction();
        try { $result = $work(); $this->commit(); return $result; }
        catch (\Throwable $e) { $this->rollback(); throw $e; }
    }

    private function documentLock(array $context, int $id, callable $work): array
    {
        $this->challan($context, $id);
        $key = 'inv-challan-' . $id;
        $row = $this->fetchOne('SELECT GET_LOCK(?, 10) AS acquired', array($key));
        if ((int) ($row['acquired'] ?? 0) !== 1) {
            throw new RuntimeException('This challan is being processed. Please retry.');
        }
        try { return $work(); }
        finally { $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($key)); }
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

    private function assertAction(array $context, string $action): void
    {
        if (!InventoryLogisticsAccess::allows($context, $action)) {
            throw new RuntimeException('You do not have permission for this Logistics action.');
        }
    }

    private function canManage(array $context): bool
    { return InventoryLogisticsAccess::allows($context, 'prepare'); }
    private function canApprove(array $context): bool
    { return InventoryLogisticsAccess::allows($context, 'approve'); }
    private function canExit(array $context): bool
    { return InventoryLogisticsAccess::allows($context, 'exit'); }

    private function branchSql(array $context, string $column, array &$params): string
    {
        $allowed = array();
        foreach ((array) ($context['authorized_branch_ids'] ?? array()) as $candidate) {
            $candidate = FactorBranchId::normalize($candidate);
            if ($candidate !== '') {
                $allowed[$candidate] = $candidate;
            }
        }
        if (!$allowed) {
            $one = FactorBranchId::normalize($context['branch_id'] ?? '');
            if ($one !== '') {
                $allowed[$one] = $one;
            }
        }
        if (strtolower(trim((string) ($context['branch_scope'] ?? ''))) === 'authorized') {
            if (!$allowed) {
                return '1=0';
            }
            foreach ($allowed as $branch) {
                $params[] = $branch;
            }
            return $column . ' IN (' . implode(', ', array_fill(0, count($allowed), '?')) . ')';
        }
        $branch = FactorBranchId::normalize($context['branch_id'] ?? '');
        if ($branch === '' || ($allowed && !isset($allowed[$branch]))) {
            return '1=0';
        }
        $params[] = $branch;
        return $column . '=?';
    }
}
