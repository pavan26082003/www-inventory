<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Outwards V2. The new workbench owns operational records, never a second stock ledger.
 * Source request writes continue through the existing Requests adapter until that
 * module's independent migration to the Factor-scoped request provider is complete.
 */
class InventoryOutwardsModel extends InventoryStockControlModel
{
    private function scope(array $context): array
    {
        $brand = trim((string) ($context['canonical_brand_id'] ?? ''));
        $branch = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        if ($brand === '' || $branch === '' || empty($context['can_access'])) {
            throw new RuntimeException('A verified Factor company and branch are required.');
        }
        return array($brand, $branch, (int) ($context['user_id'] ?? 0), $this->scopeBrand($context));
    }

    private function manager(array $context): bool
    {
        $permissions = (array) ($context['permissions'] ?? array());
        return in_array('inventory.*', $permissions, true) || in_array('inventory.outwards.manage', $permissions, true);
    }

    /** Approval must be explicit; a progress status never overrides a revoked approval. */
    private function requestApproved(array $request): bool
    {
        $approval = strtolower(trim((string) ($request['approval_status'] ?? '')));
        $status = strtolower(trim((string) ($request['request_status'] ?? '')));
        return $approval === 'approved'
            && !in_array($status, array('completed', 'closed', 'cancelled', 'rejected'), true);
    }

    private function own(array $context, array $issue): void
    {
        $mine = (int) ($issue['assigned_user_id'] ?? 0) === (int) ($context['user_id'] ?? 0);
        $available = empty($issue['assigned_user_id']) && (string) ($issue['work_state'] ?? '') === 'available'
            && in_array((string) $issue['status'], array('draft','picking'), true);
        if (!$this->manager($context) && !$mine && !$available) {
            throw new RuntimeException('This outward is assigned to another employee or is no longer available.');
        }
    }

    /** Picking is reserved for the current assignee while a task is actively editable. */
    private function assertPickingOwner(array $context, array $issue): void
    {
        $permissions = (array) ($context['permissions'] ?? array());
        if (in_array('inventory.*', $permissions, true) || in_array('inventory.outwards.manage', $permissions, true)) {
            throw new RuntimeException('Managers review picking. An operator claims, picks, and submits the issue.');
        }
        if ((int) ($issue['assigned_user_id'] ?? 0) !== (int) ($context['user_id'] ?? 0)
            || !in_array((string) ($issue['work_state'] ?? ''), array('in_progress','needs_correction'), true)) {
            throw new RuntimeException('Claim this outward first. Only its assigned operator can edit picks before submission.');
        }
    }

    private function assertEligibleOperator(array $context): void
    {
        list($brand,$branch,$user) = $this->scope($context);
        $perms = (array) ($context['permissions'] ?? array());
        if (in_array('inventory.*',$perms,true) || in_array('inventory.outwards.manage',$perms,true)) {
            throw new RuntimeException('Managers review picking. An operator claims, picks, and submits the issue.');
        }
        if (!in_array('inventory.outwards.execute',$perms,true)) {
            throw new RuntimeException('Outwards execution permission is required to claim picking work.');
        }
        if ($user <= 0 || !$this->fetchOne(
            "SELECT e.id FROM inventory_employees e WHERE e.brand_id=? AND e.branch_id=? AND e.factor_user_id=? "
            . "AND e.access_status='active' AND e.status='active' "
            . "AND EXISTS (SELECT 1 FROM inventory_employee_roles er WHERE er.employee_id=e.id AND er.brand_id=e.brand_id AND er.branch_id=e.branch_id "
            . "AND er.status='active' AND er.role_key IN ('inventory_operator','store_keeper','inv_operator','outwards_employee')) LIMIT 1",
            array($brand,$branch,$user)
        )) {
            throw new RuntimeException('An active Factor-linked Inventory operator in this branch is required.');
        }
    }

    private function taskEvent(array $context, int $id, string $action, string $from, string $to, ?int $fromUser, ?int $toUser, string $reason = ''): void
    {
        list($brand,$branch,$actor) = $this->scope($context);
        if (!$this->insertRow('inventory_outward_task_events', array(
            'brand_id'=>$brand, 'branch_id'=>$branch, 'outward_id'=>$id,
            'action'=>$action, 'from_state'=>$from, 'to_state'=>$to,
            'from_user_id'=>$fromUser, 'to_user_id'=>$toUser,
            'actor_user_id'=>$actor, 'reason'=>substr($reason,0,500), 'created_at'=>$this->now()
        ))) throw new RuntimeException('Unable to record the outward task history. Apply the SQL migration first.');
    }

    private function header(array $context, int $id, bool $lock = false): array
    {
        list($brand, $branch) = $this->scope($context);
        $row = $this->fetchOne(
            'SELECT * FROM inventory_outward_issues WHERE id=? AND brand_id=? AND branch_id=? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''),
            array($id, $brand, $branch)
        );
        if (!$row) throw new RuntimeException('Outward not found in your assigned branch.');
        return $row;
    }

    public function listIssues(array $context, string $tab = 'overview', string $search = ''): array
    {
        list($brand, $branch, $user) = $this->scope($context);
        $manager = $this->manager($context);
        $where = array('o.brand_id=?', 'o.branch_id=?');
        $params = array($brand, $branch);
        if (!$manager) { $where[] = "(o.assigned_user_id=? OR (o.assigned_user_id IS NULL AND o.work_state='available' AND o.status IN ('draft','picking')))"; $params[] = $user; }
        if ($tab === 'progress') $where[] = "o.status IN ('draft','picking')";
        if ($tab === 'history') $where[] = "o.status IN ('posted','cancelled')";
        if ($tab === 'exceptions') $where[] = "o.source_sync_status='failed'";
        if ($search !== '') { $where[] = '(o.outward_no LIKE ? OR o.source_reference LIKE ? OR o.receiver_name LIKE ?)';
            $like = '%' . $search . '%'; array_push($params,$like,$like,$like); }
        return $this->fetchAll(
            'SELECT o.*, w.warehouse_name, (SELECT COUNT(*) FROM inventory_outward_issue_lines il WHERE il.outward_id=o.id) AS line_count, '
            . '(SELECT COALESCE(SUM(p.picked_qty),0) FROM inventory_outward_pick_allocations p WHERE p.outward_id=o.id AND p.pick_status IN (\'held\',\'consumed\')) AS picked_qty '
            . 'FROM inventory_outward_issues o LEFT JOIN inventory_warehouses w ON w.id=o.warehouse_id AND w.brand_id=? '
            . 'WHERE ' . implode(' AND ', $where) . ' ORDER BY o.id DESC LIMIT 150',
            array_merge(array($this->scopeBrand($context)), $params)
        );
    }

    public function overview(array $context): array
    {
        $rows = $this->listIssues($context);
        $counts = array('draft'=>0,'picking'=>0,'posted'=>0,'cancelled'=>0,'exceptions'=>0,'available'=>0,'submitted'=>0,'ready_to_post'=>0,'needs_correction'=>0);
        foreach ($rows as $row) {
            $status = $row['status'];
            if (isset($counts[$status])) ++$counts[$status];
            if ($row['source_sync_status'] === 'failed') ++$counts['exceptions'];
            if (isset($counts[$row['work_state'] ?? ''])) ++$counts[$row['work_state']];
        }
        list($brand,$branch) = $this->scope($context);
        $employees = array();
        if ($this->manager($context)) {
            $employees = $this->fetchAll(
                "SELECT e.factor_user_id AS user_id, e.employee_code, e.first_name, e.last_name FROM inventory_employees e "
                . "WHERE e.brand_id=? AND e.branch_id=? AND e.status='active' AND e.access_status='active' "
                . "AND EXISTS (SELECT 1 FROM inventory_employee_roles er WHERE er.employee_id=e.id AND er.brand_id=e.brand_id AND er.branch_id=e.branch_id "
                . "AND er.status='active' AND er.role_key IN ('inventory_operator','store_keeper','inv_operator','outwards_employee')) "
                . "ORDER BY e.first_name, e.last_name LIMIT 150",
                array($brand,$branch)
            );
        }
        return array('rows'=>$rows,'counts'=>$counts,'employees'=>$employees,
            'manager'=>$this->manager($context), 'actor_id'=>(int) ($context['user_id'] ?? 0));
    }

    public function ready(array $context): array
    {
        list($brand, $branch) = $this->scope($context);
        // Approved requests are a manager preparation queue, not unassigned operator work.
        if (!$this->manager($context)) return array();
        $raw = (new InventoryRequestsModel())->getRequests($context,array('page'=>1,'per_page'=>100,'queue_view'=>'demand'));
        $rows = array();
        foreach ((array) ($raw['rows'] ?? array()) as $row) {
            // A request is actionable only within the exact verified Factor branch.
            if (\App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? '') !== $branch) continue;
            $approval = strtolower((string) ($row['approval_status'] ?? ''));
            $status = strtolower((string) ($row['request_status'] ?? ''));
            if (!$this->requestApproved($row)) continue;
            if (isset($row['total_pending_qty']) && (float) $row['total_pending_qty'] <= 0) continue;
            $rows[] = $row;
        }
        return $rows;
    }

    public function show(array $context, int $id): array
    {
        $issue = $this->header($context,$id);
        $this->own($context,$issue);
        $lines = $this->fetchAll('SELECT * FROM inventory_outward_issue_lines WHERE outward_id=? AND brand_id=? ORDER BY id',
            array($id,$issue['brand_id']));
        $picks = $this->fetchAll('SELECT p.*, b.available_quantity, b.quantity_on_hand, b.reserved_quantity, l.location_name, l.location_code '
            . 'FROM inventory_outward_pick_allocations p LEFT JOIN inventory_stock_balances b ON b.id=p.stock_balance_id '
            . 'LEFT JOIN inventory_warehouse_locations l ON l.id=p.location_id '
            . 'WHERE p.outward_id=? AND p.brand_id=? ORDER BY p.id',array($id,$issue['brand_id']));
        $events=$this->fetchAll('SELECT action,from_state,to_state,actor_user_id,reason,created_at FROM inventory_outward_task_events WHERE outward_id=? AND brand_id=? AND branch_id=? ORDER BY id DESC LIMIT 30',
            array($id,$issue['brand_id'],$issue['branch_id']));
        $issue['logistics_challan_id'] = null;
        $linked = $this->fetchOne("SELECT c.id FROM inventory_logistics_challans c JOIN inventory_logistics_movements m ON m.id=c.movement_id WHERE m.source_outward_id=? AND m.brand_id=? AND m.branch_id=? AND m.status<>'cancelled' AND c.status<>'cancelled' ORDER BY c.id DESC LIMIT 1", array($id,$issue['brand_id'],$issue['branch_id']));
        if ($linked) $issue['logistics_challan_id'] = (int)$linked['id'];
        $damages=$this->fetchAll("SELECT source_line_id,SUM(quantity) AS damaged_qty FROM inventory_damage_cases WHERE brand_id=? AND branch_id=? AND source_type='outwards' AND source_id=? GROUP BY source_line_id",[$issue['brand_id'],$issue['branch_id'],$id]);
        $totals=array_column($damages,'damaged_qty','source_line_id');
        $quarantine=$this->fetchOne("SELECT location_name,location_code FROM inventory_warehouse_locations WHERE brand_id=? AND branch_id=? AND warehouse_id=? AND status='active' AND location_type='quarantine' AND is_stock_holding=1 AND is_quarantine=1 AND is_qc_hold=0 AND is_pickable=0 AND is_putaway_enabled=0 AND is_receiving_staging=0 AND is_outbound_staging=0 ORDER BY (location_code=CONCAT('SYS-QUAR-',warehouse_id)) DESC,id ASC LIMIT 1",[$issue['brand_id'],$issue['branch_id'],$issue['warehouse_id']]);
        $issue['quarantine_label']=$quarantine?($quarantine['location_code'].' · '.$quarantine['location_name']):'Default quarantine (provisioning required)';
        foreach ($lines as &$line) $line['damaged_qty']=(float)($totals[$line['id']]??0); unset($line);
        return array('issue'=>$issue,'lines'=>$lines,'picks'=>$picks,'events'=>$events,'manager'=>$this->manager($context));
    }

    public function stockOptions(array $context, int $itemId, int $warehouseId, int $outwardId): array
    {
        list($brand,$branch,$user,$stockBrand) = $this->scope($context);
        if ($itemId <= 0 || $warehouseId <= 0 || $outwardId <= 0) {
            throw new RuntimeException('An assigned outward document, item and warehouse are required.');
        }
        $issue = $this->header($context, $outwardId);
        $this->own($context, $issue);
        $this->assertPickingOwner($context, $issue);
        if (!in_array((string) $issue['status'], array('draft','picking'), true)
            || (int) $issue['warehouse_id'] !== $warehouseId) {
            throw new RuntimeException('This outward is not available for picking.');
        }
        $line = $this->fetchOne('SELECT id FROM inventory_outward_issue_lines WHERE outward_id=? AND item_id=? AND brand_id=? LIMIT 1',
            array($outwardId, $itemId, $brand));
        if (!$line) throw new RuntimeException('This item is not on the assigned outward.');
        $rows = $this->fetchAll(
            "SELECT b.id AS balance_id,b.item_id,b.warehouse_id,b.location_id,b.batch_id,b.serial_id, "
            . "b.quantity_on_hand,b.available_quantity,b.reserved_quantity,l.location_code,l.location_name "
            . "FROM inventory_stock_balances b JOIN inventory_warehouse_locations l "
            . "ON l.id=b.location_id AND l.brand_id=b.brand_id AND l.warehouse_id=b.warehouse_id "
            . "JOIN inventory_warehouses w ON w.id=b.warehouse_id AND w.brand_id=b.brand_id "
            . "WHERE b.brand_id=? AND b.branch_id=? AND b.item_id=? AND b.warehouse_id=? AND b.status='active' "
            . "AND w.branch_id=? AND w.status='active' AND l.status='active' AND l.is_stock_holding=1 AND l.is_pickable=1 "
            . "AND l.is_quarantine=0 AND l.is_qc_hold=0 AND l.is_receiving_staging=0 AND l.is_outbound_staging=0 "
            . "AND b.quantity_on_hand>0 ORDER BY b.available_quantity DESC, l.location_code LIMIT 100",
            array($stockBrand,$branch,$itemId,$warehouseId,$branch)
        );
        // Only active finished-goods item identifiers drive optional scan controls.
        // Legacy batch/serial stock columns remain internal posting identities.
        $code = $this->fetchOne(
            "SELECT x.identifier_value, x.identifier_kind FROM inventory_identifiers x "
            . "JOIN inventory_items i ON i.id=x.item_id AND i.brand_id=x.brand_id "
            . "WHERE x.brand_id=? AND x.item_id=? AND x.entity_type='item' "
            . "AND x.status='active' AND x.identifier_kind IN ('barcode','qr') "
            . "AND i.item_type='finished_goods' AND i.status='active' "
            . "ORDER BY x.is_primary DESC, x.id DESC LIMIT 1",
            array($stockBrand,$itemId)
        );
        foreach ($rows as &$row) {
            $row['assigned_code'] = $code ? (string) $code['identifier_value'] : '';
            $row['code_kind'] = $code ? (string) $code['identifier_kind'] : '';
        }
        unset($row);
        return $rows;
    }

    /**
     * Safety boundary for the legacy Supply Planning reservation path. Those
     * reservations already reduce available_quantity, so silently reserving them
     * again in Outwards would double-allocate or leak reserved stock. Existing
     * reservations must be released in Requests before the V2 picking workflow.
     */
    private function assertNoLegacyRequestHolds(array $context, int $requestId): void
    {
        if ($requestId <= 0) return;
        list($brand,$branch,$user,$stockBrand) = $this->scope($context);
        $held = $this->fetchOne(
            "SELECT COALESCE(SUM(GREATEST(ri.reserved_qty-ri.released_qty-ri.consumed_qty,0)),0) AS qty "
            . "FROM inventory_reservations r JOIN inventory_reservation_items ri "
            . "ON ri.reservation_id=r.id AND ri.brand_id=r.brand_id "
            . "WHERE r.brand_id=? AND r.branch_id=? AND r.reference_id=? "
            . "AND r.reference_type IN ('erp_request','inventory_request','request') "
            . "AND r.reservation_status IN ('active','partially_consumed')",
            array($stockBrand,$branch,$requestId)
        );
        if ((float) ($held['qty'] ?? 0) > 0.00001) {
            throw new RuntimeException('This request has an active legacy Supply Planning stock reservation. Release that reservation in Requests before preparing or confirming an Outwards V2 issue; duplicate reservations are not allowed.');
        }
    }

    public function prepare(array $context, array $payload): array
    {
        list($brand,$branch,$user,$stockBrand) = $this->scope($context);
        $requestId = (int) ($payload['request_id'] ?? 0);
        $manual = $requestId <= 0;
        if (!$this->manager($context)) throw new RuntimeException('Only an Outwards Manager can prepare stock issues.');
        $warehouseId = (int) ($payload['warehouse_id'] ?? 0);
        $warehouse = $this->fetchOne("SELECT id,warehouse_name FROM inventory_warehouses WHERE id=? AND brand_id=? AND branch_id=? AND status='active'",array($warehouseId,$stockBrand,$branch));
        if (!$warehouse) throw new RuntimeException('Select an active warehouse in your branch.');
        $lines = array(); $reference = '';
        if ($manual) {
            $entries = (isset($payload['items']) && is_array($payload['items']) && count($payload['items']))
                ? $payload['items']
                : array(array('item_id' => (int) ($payload['item_id'] ?? 0), 'quantity' => (float) ($payload['quantity'] ?? 0)));
            if (count($entries) > 50) throw new RuntimeException('A manual outward can include at most 50 items.');
            $seen = array();
            foreach ($entries as $entry) {
                if (!is_array($entry)) throw new RuntimeException('Each outward line must name an item and a quantity.');
                $itemId = (int) ($entry['item_id'] ?? 0);
                $qty = (float) ($entry['quantity'] ?? ($entry['planned_qty'] ?? 0));
                if ($qty <= 0 || $itemId <= 0) throw new RuntimeException('Select an item and a positive quantity.');
                if (isset($seen[$itemId])) throw new RuntimeException('Merge repeated items into one outward line.');
                $seen[$itemId] = true;
                $item = $this->fetchOne("SELECT id,item_name,item_code FROM inventory_items WHERE id=? AND brand_id=? AND status='active' AND is_stockable=1",array($itemId,$stockBrand));
                if (!$item) throw new RuntimeException('Each selected item must be active and stockable.');
                $lines[] = array('request_line_id'=>null,'item_id'=>$itemId,'item_name'=>$item['item_name'], 'item_code'=>$item['item_code'], 'approved_qty'=>$qty,'baseline'=>0,'planned_qty'=>$qty);
            }
            if (!$lines) throw new RuntimeException('Add at least one item.');
            $reference = trim((string) ($payload['reference'] ?? ''));
            if ($reference === '' || strlen($reference) > 120) throw new RuntimeException('Enter a reference or reason of up to 120 characters.');
        } else {
            $details = (new InventoryRequestsModel())->getRequestDetails($context,$requestId);
            $request = $details['request'] ?? array();
            $approval = strtolower((string) ($request['approval_status'] ?? ''));
            $status = strtolower((string) ($request['request_status'] ?? ''));
            if (!$this->requestApproved($request)) {
                throw new RuntimeException('Only currently approved requests can enter Outwards.');
            }
            $sourceBranch = \App\Services\ERP\FactorBranchId::normalize($request['branch_id'] ?? '');
            if ($sourceBranch !== $branch) throw new RuntimeException('This request is not assigned to your current Factor branch.');
            $this->assertNoLegacyRequestHolds($context, $requestId);
            $unsynced = $this->fetchOne("SELECT id FROM inventory_outward_issues WHERE brand_id=? AND branch_id=? AND source_request_id=? AND status='posted' AND source_sync_status!='synced' LIMIT 1",array($brand,$branch,$requestId));
            if ($unsynced) throw new RuntimeException('A posted outward has pending source fulfillment sync. Resolve it before creating another outward.');
            $reference = (string) ($request['request_no'] ?? ('Request #'.$requestId));
            foreach ((array) ($details['items'] ?? array()) as $line) {
                $pending = (float) ($line['pending_qty'] ?? 0);
                $itemId = (int) ($line['item_reference_id'] ?? 0);
                if ($itemId <= 0 || $pending <= 0.0001) continue;
                $item = $this->fetchOne("SELECT id,item_name,item_code FROM inventory_items WHERE id=? AND brand_id=? AND status='active' AND is_stockable=1",array($itemId,$stockBrand));
                if (!$item) continue;
                $lines[] = array('request_line_id'=>(int) $line['id'],'item_id'=>$itemId,'item_name'=>$item['item_name'],'item_code'=>$item['item_code'],
                    'approved_qty'=>(float) ($line['required_qty'] ?? 0), 'baseline'=>(float) ($line['issued_qty'] ?? 0), 'planned_qty'=>$pending);
            }
            if (!$lines) throw new RuntimeException('The approved request has no outstanding stockable items in Inventory.');
        }
        $this->beginTransaction();
        try {
            if (!$manual) {
                $existing = $this->fetchOne("SELECT id FROM inventory_outward_issues WHERE brand_id=? AND branch_id=? AND source_request_id=? AND status IN ('draft','picking') LIMIT 1 FOR UPDATE",array($brand,$branch,$requestId));
                if ($existing) { $this->commit(); return $this->show($context,(int) $existing['id']); }
            }
            $now=$this->now();
            $id=$this->insertRow('inventory_outward_issues',array('brand_id'=>$brand,'branch_id'=>$branch,
                'outward_no'=>'DRAFT-' . bin2hex(random_bytes(7)), 'source_type'=>$manual?'manual':'request',
                'source_request_id'=>$manual?null:$requestId,'source_reference'=>$reference,'warehouse_id'=>$warehouseId,
                'assigned_user_id'=>null,'work_state'=>'available','status'=>'draft','source_sync_status'=>$manual?'not_required':'pending',
                'created_by_user_id'=>$user,'created_at'=>$now,'updated_at'=>$now));
            if (!$id) throw new RuntimeException('Unable to create outward. Run the Outwards SQL migration first.');
            $outwardNo='OUT-' . str_pad((string) $id,6,'0',STR_PAD_LEFT);
            if (!$this->updateRows('inventory_outward_issues',array('outward_no'=>$outwardNo),array('id'=>$id))) throw new RuntimeException('Could not number outward.');
            foreach ($lines as $line) {
                if (!$this->insertRow('inventory_outward_issue_lines',array('brand_id'=>$brand,'branch_id'=>$branch,'outward_id'=>$id,
                    'request_line_id'=>$line['request_line_id'],'item_id'=>$line['item_id'],'item_name'=>$line['item_name'],
                    'item_code'=>$line['item_code'],'approved_qty'=>$line['approved_qty'],
                    'source_issued_baseline'=>$line['baseline'],'planned_qty'=>$line['planned_qty'],'created_at'=>$now,'updated_at'=>$now))) throw new RuntimeException('Could not save outward items.');
            }
            $this->taskEvent($context,$id,'prepare','','available',null,null);
            $this->commit();
            return $this->show($context,$id);
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
    }

    public function claim(array $context, int $id): array
    {
        $this->assertEligibleOperator($context);
        list($brand,$branch,$user) = $this->scope($context);
        $this->beginTransaction();
        try {
            $issue=$this->header($context,$id,true);
            if ((int) ($issue['assigned_user_id'] ?? 0) === $user && $issue['work_state']==='in_progress') {
                $this->commit(); return $this->show($context,$id);
            }
            if (!empty($issue['assigned_user_id']) || $issue['work_state']!=='available'
                || !in_array($issue['status'],array('draft','picking'),true)) {
                throw new RuntimeException('Another operator has claimed this outward. Refresh the queue.');
            }
            $changed=$this->executeAffectingStatement(
                "UPDATE inventory_outward_issues SET assigned_user_id=?,work_state='in_progress',claimed_at=?,updated_at=? "
                . "WHERE id=? AND brand_id=? AND branch_id=? AND assigned_user_id IS NULL AND work_state='available' AND status IN ('draft','picking')",
                array($user,$this->now(),$this->now(),$id,$brand,$branch)
            );
            if ($changed!==1) throw new RuntimeException('The outward was claimed by another operator.');
            $this->taskEvent($context,$id,'claim','available','in_progress',null,$user);
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return $this->show($context,$id);
    }

    public function assign(array $context, int $id, int $employee): array
    {
        if (!$this->manager($context)) throw new RuntimeException('Only an Outwards Manager can assign picking work.');
        list($brand,$branch)=$this->scope($context);
        $this->beginTransaction();
        try {
            $issue=$this->header($context,$id,true);
            if (!in_array($issue['status'],array('draft','picking'),true)
                || !in_array((string)$issue['work_state'],array('available','in_progress','needs_correction'),true)) {
                throw new RuntimeException('Submitted or approved picking cannot be reassigned. Return it for correction first.');
            }
            if ($employee<=0 || !$this->fetchOne(
                "SELECT e.id FROM inventory_employees e WHERE e.brand_id=? AND e.branch_id=? AND e.factor_user_id=? "
                . "AND e.access_status='active' AND e.status='active' AND EXISTS "
                . "(SELECT 1 FROM inventory_employee_roles er WHERE er.employee_id=e.id AND er.brand_id=e.brand_id "
                . "AND er.branch_id=e.branch_id AND er.status='active' AND er.role_key IN "
                . "('inventory_operator','store_keeper','inv_operator','outwards_employee')) LIMIT 1",
                array($brand,$branch,$employee))) {
                throw new RuntimeException('Employee must have active Inventory operator access in this branch.');
            }
            $old=(int)($issue['assigned_user_id']??0);
            if ($old!==$employee) {
                $held=$this->fetchOne("SELECT id FROM inventory_outward_pick_allocations WHERE outward_id=? AND brand_id=? AND pick_status='held' AND picked_qty>0 LIMIT 1",array($id,$brand));
                if ($held) throw new RuntimeException('Release existing picks before reassigning. Physical picks cannot change owners silently.');
            }
            $from=(string)$issue['work_state'];
            if (!$this->updateRows('inventory_outward_issues',array(
                'assigned_user_id'=>$employee,'work_state'=>'in_progress','claimed_at'=>$this->now(),
                'reviewed_by_user_id'=>null,'reviewed_at'=>null,'updated_at'=>$this->now()
            ),array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch))) throw new RuntimeException('Unable to assign outward.');
            $this->taskEvent($context,$id,'assign',$from,'in_progress',$old?:null,$employee);
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return $this->show($context,$id);
    }

    public function release(array $context, int $id, string $reason): array
    {
        if (!$this->manager($context)) throw new RuntimeException('Only an Outwards Manager can release tasks.');
        $reason=trim($reason);
        if ($reason==='' || strlen($reason)>500) throw new RuntimeException('A release reason is required (up to 500 characters).');
        list($brand,$branch)=$this->scope($context);
        $this->beginTransaction();
        try {
            $issue=$this->header($context,$id,true);
            if (!in_array($issue['status'],array('draft','picking'),true)
                || !in_array($issue['work_state'],array('in_progress','needs_correction'),true)) {
                throw new RuntimeException('Only active or correction tasks can be released.');
            }
            $held=$this->fetchOne("SELECT id FROM inventory_outward_pick_allocations WHERE outward_id=? AND brand_id=? AND pick_status='held' AND picked_qty>0 LIMIT 1",array($id,$brand));
            if ($held) throw new RuntimeException('Release held picks before releasing the operator assignment.');
            if (!$this->updateRows('inventory_outward_issues',array('assigned_user_id'=>null,'work_state'=>'available',
                'claimed_at'=>null,'review_note'=>$reason,'updated_at'=>$this->now()),
                array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch))) throw new RuntimeException('Unable to release task.');
            $this->taskEvent($context,$id,'release',$issue['work_state'],'available',(int)$issue['assigned_user_id']?:null,null,$reason);
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return $this->show($context,$id);
    }

    public function submit(array $context, int $id, string $note = ''): array
    {
        $note=trim($note);
        if (strlen($note)>500) throw new RuntimeException('Picking note must be within 500 characters.');
        list($brand,$branch,$user)=$this->scope($context);
        $this->beginTransaction();
        try {
            $issue=$this->header($context,$id,true);
            $this->assertPickingOwner($context,$issue);
            if (!in_array($issue['status'],array('draft','picking'),true)) throw new RuntimeException('This outward is already closed.');
            $picked=$this->fetchOne("SELECT COALESCE(SUM(picked_qty),0) AS qty FROM inventory_outward_pick_allocations "
                . "WHERE outward_id=? AND brand_id=? AND pick_status='held'",array($id,$brand));
            if ((float)($picked['qty']??0)<=0.00001) throw new RuntimeException('Pick at least one item before submitting for manager review.');
            $from=$issue['work_state'];
            if (!$this->updateRows('inventory_outward_issues',array('work_state'=>'submitted','submitted_by_user_id'=>$user,
                'submitted_at'=>$this->now(),'reviewed_by_user_id'=>null,'reviewed_at'=>null,
                'review_note'=>$note,'updated_at'=>$this->now()),
                array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch))) throw new RuntimeException('Unable to submit picks.');
            $this->taskEvent($context,$id,'submit',$from,'submitted',$user,$user,$note);
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return $this->show($context,$id);
    }

    public function review(array $context, int $id, string $decision, string $note = '', bool $allowPartial = false, string $releaseType = ''): array
    {
        if (!$this->manager($context)) throw new RuntimeException('Only an Outwards Manager may review submitted picking work.');
        if (!in_array($decision,array('approve','return','classify'),true)) throw new RuntimeException('Choose approve or return.');
        if ($decision !== 'return' && !in_array($releaseType,array('internal','external'),true)) throw new RuntimeException('Choose whether goods remain within the premises or leave through a Gate Pass.');
        $note=trim($note);
        if (strlen($note)>500) throw new RuntimeException('Review note must be within 500 characters.');
        if ($decision==='return' && $note==='') throw new RuntimeException('Provide a reason for returning picking work.');
        list($brand,$branch,$user)=$this->scope($context);
        $this->beginTransaction();
        try {
            $issue=$this->header($context,$id,true);
            if ($decision === 'classify') {
                if (!in_array($issue['status'],array('draft','picking'),true) || $issue['work_state'] !== 'ready_to_post' || !empty($issue['release_type'])) {
                    throw new RuntimeException('Only an unclassified approved outward may be classified here.');
                }
                $linked = $this->fetchOne("SELECT id FROM inventory_logistics_movements WHERE source_outward_id=? AND brand_id=? AND status<>'cancelled' LIMIT 1",array($id,$brand));
                if ($linked && $releaseType !== 'external') throw new RuntimeException('This outward has a Logistics movement. Classify it as external or cancel the unused movement first.');
                if (!$this->updateRows('inventory_outward_issues',array('release_type'=>$releaseType,'updated_at'=>$this->now()),array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch))) throw new RuntimeException('Unable to save release type.');
                $this->taskEvent($context,$id,'classify_release','ready_to_post','ready_to_post',(int)$issue['assigned_user_id']?:null,(int)$issue['assigned_user_id']?:null,'Release type: '.$releaseType);
                $this->commit();
                return $this->show($context,$id);
            }
            if (!in_array($issue['status'],array('draft','picking'),true) || $issue['work_state']!=='submitted') {
                throw new RuntimeException('Only submitted picking can be reviewed.');
            }
            $lines=$this->fetchAll('SELECT id,item_name,planned_qty FROM inventory_outward_issue_lines WHERE outward_id=? AND brand_id=?',array($id,$brand));
            $qty=$this->fetchAll("SELECT outward_line_id,SUM(picked_qty) AS qty FROM inventory_outward_pick_allocations "
                . "WHERE outward_id=? AND brand_id=? AND pick_status='held' GROUP BY outward_line_id",array($id,$brand));
            $byLine=array();foreach($qty as $p) $byLine[(int)$p['outward_line_id']]=(float)$p['qty'];
            $any=false;$partial=false;
            foreach($lines as $line) {
                $picked=(float)($byLine[(int)$line['id']]??0);
                if ($picked>0.00001) $any=true;
                if ($picked>(float)$line['planned_qty']+0.00001) throw new RuntimeException('Pick quantity exceeds authorized quantity.');
                if ($picked+0.00001<(float)$line['planned_qty']) $partial=true;
            }
            if (!$any) throw new RuntimeException('No held picks remain for review.');
            if ($decision==='approve' && $partial && (!$allowPartial || $note==='')) {
                throw new RuntimeException('This is a partial outward. Confirm partial approval and enter a reason before approving.');
            }
            $next=$decision==='approve'?'ready_to_post':'needs_correction';
            if (!$this->updateRows('inventory_outward_issues',array('work_state'=>$next,'release_type'=>$decision==='approve'?$releaseType:null,'reviewed_by_user_id'=>$user,
                'reviewed_at'=>$this->now(),'review_note'=>$note,'updated_at'=>$this->now()),
                array('id'=>$id,'brand_id'=>$brand,'branch_id'=>$branch))) throw new RuntimeException('Unable to review outward.');
            $this->taskEvent($context,$id,$decision==='approve'?'approve':'return','submitted',$next,
                (int)$issue['assigned_user_id']?:null,(int)$issue['assigned_user_id']?:null,$decision==='approve'?'Release type: '.$releaseType.'; '.$note:$note);
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return $this->show($context,$id);
    }

    /** Save one pick; quantity=0 releases that pick. The balance lock makes reservation real. */
    public function pick(array $context, array $payload): array
    {
        list($brand,$branch,$user,$stockBrand) = $this->scope($context);
        $id=(int) ($payload['outward_id'] ?? 0); $lineId=(int) ($payload['line_id'] ?? 0);
        $balanceId=(int) ($payload['balance_id'] ?? 0); $qty=(float) ($payload['quantity'] ?? -1);
        $scannedCode = trim((string) ($payload['scanned_code'] ?? ''));
        if (strlen($scannedCode) > 255) throw new RuntimeException('Scanned item code is too long.');
        if ($id<=0 || $lineId<=0 || $balanceId<=0 || $qty<0 || !is_finite($qty)) throw new RuntimeException('Select a valid item, location and quantity.');
        $qty=round($qty,4);
        $this->beginTransaction();
        try {
            $issue=$this->header($context,$id,true); $this->own($context,$issue);
            $this->assertPickingOwner($context,$issue);
            if (!in_array($issue['status'],array('draft','picking'),true)) throw new RuntimeException('This outward is no longer editable.');
            $line=$this->fetchOne('SELECT * FROM inventory_outward_issue_lines WHERE id=? AND outward_id=? AND brand_id=? FOR UPDATE',array($lineId,$id,$brand));
            if (!$line) throw new RuntimeException('Outward line not found.');
            if ($scannedCode !== '') {
                // Scanning is optional for shared codes, but a provided scan must match
                // an ACTIVE finished-goods code assigned in Codes & Labels.
                $match = $this->fetchOne(
                    "SELECT x.id FROM inventory_identifiers x "
                    . "JOIN inventory_items i ON i.id=x.item_id AND i.brand_id=x.brand_id "
                    . "WHERE x.brand_id=? AND x.item_id=? AND x.entity_type='item' "
                    . "AND x.status='active' AND x.identifier_kind IN ('barcode','qr') "
                    . "AND x.normalized_value=? AND i.item_type='finished_goods' LIMIT 1",
                    array($stockBrand,(int)$line['item_id'],$this->normalizeIdentifier($scannedCode))
                );
                if (!$match) throw new RuntimeException('Scanned code does not match an active finished-goods code for this item.');
                // Record a real item scan only when the picking transaction commits.
                if ($qty > 0 && !$this->executeStatement(
                    'UPDATE inventory_identifiers SET scan_count=scan_count+1,last_scanned_at=NOW() WHERE id=? AND brand_id=?',
                    array((int) $match['id'],$stockBrand)
                )) throw new RuntimeException('Unable to record the scanned item code.');
            }
            $balance=$this->fetchOne("SELECT b.* FROM inventory_stock_balances b JOIN inventory_warehouse_locations l ON l.id=b.location_id AND l.brand_id=b.brand_id "
                . "WHERE b.id=? AND b.brand_id=? AND b.branch_id=? AND b.warehouse_id=? AND b.item_id=? AND b.status='active' "
                . "AND l.status='active' AND l.is_stock_holding=1 AND l.is_pickable=1 AND l.is_quarantine=0 AND l.is_receiving_staging=0 AND l.is_outbound_staging=0 LIMIT 1 FOR UPDATE",
                array($balanceId,$stockBrand,$branch,(int)$issue['warehouse_id'],(int)$line['item_id']));
            if (!$balance) throw new RuntimeException('Selected stock location is not eligible for picking.');
            if ($qty>0) $this->assertNoPendingAuditDamage($balanceId);
            if ((int)($balance['serial_id']??0)>0 && $qty!==0.0 && abs($qty-1.0)>0.0001) throw new RuntimeException('A serial-controlled allocation must be exactly one unit.');
            $old=$this->fetchOne('SELECT * FROM inventory_outward_pick_allocations WHERE outward_line_id=? AND stock_balance_id=? FOR UPDATE',array($lineId,$balanceId));
            $oldQty=$old && $old['pick_status']==='held' ? (float) $old['picked_qty'] : 0.0;
            $remaining=(float)$balance['available_quantity']+$oldQty;
            if ($qty>$remaining+0.00001) throw new RuntimeException('Only '.number_format($remaining,4).' units are currently available at this location.');
            $other=$this->fetchOne("SELECT COALESCE(SUM(picked_qty),0) AS qty FROM inventory_outward_pick_allocations WHERE outward_line_id=? AND pick_status='held' AND stock_balance_id<>?",array($lineId,$balanceId));
            if ((float)($other['qty']??0)+$qty > (float)$line['planned_qty']+0.00001) throw new RuntimeException('Picked quantity exceeds the outstanding authorized quantity.');
            $newReserved=(float)$balance['reserved_quantity']-$oldQty+$qty;
            $newAvailable=(float)$balance['available_quantity']+$oldQty-$qty;
            if ($newReserved < -0.00001 || $newAvailable < -0.00001) throw new RuntimeException('Invalid reservation balance.');
            if (!$this->updateRows('inventory_stock_balances',array('reserved_quantity'=>max(0,$newReserved),
                'available_quantity'=>max(0,$newAvailable),'updated_at'=>$this->now()),array('id'=>$balanceId))) throw new RuntimeException('Unable to reserve stock.');
            if ($old) {
                if (!$this->updateRows('inventory_outward_pick_allocations',array('picked_qty'=>$qty,'pick_status'=>$qty>0?'held':'released','picked_by_user_id'=>$user,'updated_at'=>$this->now()),array('id'=>$old['id']))) throw new RuntimeException('Unable to update pick.');
            } elseif ($qty>0) {
                if (!$this->insertRow('inventory_outward_pick_allocations',array('brand_id'=>$brand,'branch_id'=>$branch,'outward_id'=>$id,
                    'outward_line_id'=>$lineId,'stock_balance_id'=>$balanceId,'warehouse_id'=>$balance['warehouse_id'],
                    'location_id'=>$balance['location_id'],'item_id'=>$balance['item_id'],'batch_id'=>$balance['batch_id'],
                    'serial_id'=>$balance['serial_id'],'picked_qty'=>$qty,'pick_status'=>'held','picked_by_user_id'=>$user,
                    'created_at'=>$this->now(),'updated_at'=>$this->now()))) throw new RuntimeException('Could not record pick.');
            }
            $this->updateRows('inventory_outward_issues',array('status'=>'picking','updated_at'=>$this->now()),array('id'=>$id));
            $this->commit();return $this->show($context,$id);
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
    }

    public function reportDamage(array $context,array $payload): array
    {
        list($brand,$branch,$user,$stockBrand)=$this->scope($context);
        $id=(int)($payload['outward_id']??0); $lineId=(int)($payload['line_id']??0); $balanceId=(int)($payload['balance_id']??0);
        $raw=$payload['quantity']??null; $key=trim((string)($payload['capture_key']??'')); $reason=trim((string)($payload['reason']??''));
        if (!is_numeric($raw)||!is_finite((float)$raw)||($qty=round((float)$raw,4))<=0||empty($payload['placement_confirmed'])) throw new RuntimeException('Enter a positive damaged quantity and confirm physical quarantine placement.');
        $this->beginTransaction();
        try {
            $issue=$this->header($context,$id,true); $this->assertPickingOwner($context,$issue);
            if (!in_array($issue['status'],['draft','picking'],true)) throw new RuntimeException('This outward is no longer editable.');
            $line=$this->fetchOne('SELECT * FROM inventory_outward_issue_lines WHERE id=? AND outward_id=? AND brand_id=? FOR UPDATE',[$lineId,$id,$brand]);
            if (!$line) throw new RuntimeException('Outward line not found.');
            $w=$this->fetchOne("SELECT id FROM inventory_warehouses WHERE id=? AND brand_id=? AND branch_id=? AND status='active' FOR UPDATE",[$issue['warehouse_id'],$stockBrand,$branch]);
            if (!$w) throw new RuntimeException('Warehouse is unavailable.');
            $prior=$this->fetchOne('SELECT * FROM inventory_damage_cases WHERE brand_id=? AND branch_id=? AND capture_key=? FOR UPDATE',[$stockBrand,$branch,$key]);
            if ($prior) {
                if ($prior['source_type']!=='outwards'||(int)$prior['source_id']!==$id||(int)$prior['source_line_id']!==$lineId||(int)$prior['source_balance_id']!==$balanceId||abs((float)$prior['quantity']-$qty)>0.00001||$prior['reason']!==$reason) throw new RuntimeException('This capture key belongs to a different report.');
                $this->commit(); return $this->show($context,$id);
            }
            $b=$this->fetchOne("SELECT b.* FROM inventory_stock_balances b JOIN inventory_warehouse_locations l ON l.id=b.location_id AND l.brand_id=b.brand_id WHERE b.id=? AND b.brand_id=? AND b.branch_id=? AND b.warehouse_id=? AND b.item_id=? AND b.status='active' AND l.status='active' AND l.is_pickable=1 AND l.is_quarantine=0 AND l.is_qc_hold=0 AND l.is_receiving_staging=0 AND l.is_outbound_staging=0 FOR UPDATE",[$balanceId,$stockBrand,$branch,$issue['warehouse_id'],$line['item_id']]);
            if (!$b) throw new RuntimeException('Select an eligible source balance for this item.');
            $pick=$this->fetchOne("SELECT * FROM inventory_outward_pick_allocations WHERE outward_id=? AND outward_line_id=? AND brand_id=? AND branch_id=? AND stock_balance_id=? AND pick_status='held' FOR UPDATE",[$id,$lineId,$brand,$branch,$balanceId]);
            // Explicitly release only damaged units from THIS outward's held allocation.
            $releaseRaw=$payload['damaged_picked_qty']??0;
            if (!is_numeric($releaseRaw)||!is_finite((float)$releaseRaw)) throw new RuntimeException('Invalid damaged picked quantity.');
            $release=round((float)$releaseRaw,4); $held=(float)($pick['picked_qty']??0);
            if ($release<0||$release>$qty||$release>$held||$qty-$release>(float)$b['quantity_on_hand']-(float)$b['reserved_quantity']+0.00001) throw new RuntimeException('Damage exceeds available stock or your own held pick.');
            $case=(new InventoryDamageRecoveryModel($this->db))->captureInTransaction($context,['source_type'=>'outwards','source_id'=>$id,'source_line_id'=>$lineId,'warehouse_id'=>$issue['warehouse_id'],'balance_id'=>$balanceId,'quantity'=>$qty,'release_reserved'=>$release,'capture_key'=>$key,'reason'=>$reason]);
            if ($release>0) {
                $left=round($held-$release,4);
                if (!$this->updateRows('inventory_outward_pick_allocations',['picked_qty'=>$left,'pick_status'=>$left>0?'held':'released','updated_at'=>$this->now()],['id'=>$pick['id']])) throw new RuntimeException('Unable to correct the damaged reservation.');
            }
            $this->taskEvent($context,$id,'damage_report',$issue['work_state'],$issue['work_state'],$user,$user,'Damage #'.$case.' | Qty '.$qty.' | '.$reason);
            $this->commit();
        } catch (\Throwable $e) { $this->rollback(); throw $e; }
        return $this->show($context,$id);
    }

    public function cancel(array $context, int $id): array
    {
        if (!$this->manager($context)) throw new RuntimeException('Only an Outwards Manager may cancel an unposted outward.');
        list($brand,$branch,$user)=$this->scope($context);
        $this->beginTransaction();
        try {
            $issue=$this->header($context,$id,true);
            if ($issue['status']==='posted') throw new RuntimeException('Posted stock issues must be reversed through an auditable return, not cancelled.');
            if ($issue['status']==='cancelled') { $this->commit();return $this->show($context,$id); }
            if ($this->fetchOne("SELECT id FROM inventory_logistics_movements WHERE source_outward_id=? AND brand_id=? AND status<>'cancelled' LIMIT 1",array($id,$brand))) throw new RuntimeException('Resolve or cancel the linked Logistics movement before cancelling this outward.');
            if (in_array($issue['work_state'],array('custody_transferred','transferred'),true)) throw new RuntimeException('Released goods must be reconciled, not cancelled.');
            $picks=$this->fetchAll("SELECT * FROM inventory_outward_pick_allocations WHERE outward_id=? AND pick_status='held' ORDER BY stock_balance_id FOR UPDATE",array($id));
            foreach ($picks as $p) {
                $b=$this->fetchOne('SELECT * FROM inventory_stock_balances WHERE id=? AND brand_id=? AND branch_id=? FOR UPDATE',array((int)$p['stock_balance_id'],$this->scopeBrand($context),$branch));
                if (!$b || (float)$b['reserved_quantity']+0.00001<(float)$p['picked_qty']) throw new RuntimeException('Cannot release inconsistent reservation.');
                $this->updateRows('inventory_stock_balances',array('reserved_quantity'=>max(0,(float)$b['reserved_quantity']-(float)$p['picked_qty']),
                    'available_quantity'=>(float)$b['available_quantity']+(float)$p['picked_qty']),array('id'=>$b['id']));
                $this->updateRows('inventory_outward_pick_allocations',array('pick_status'=>'released'),array('id'=>$p['id']));
            }
            $this->updateRows('inventory_outward_issues',array('status'=>'cancelled','work_state'=>'cancelled','cancelled_by_user_id'=>$user,'cancelled_at'=>$this->now(),'updated_at'=>$this->now()),array('id'=>$id));
            $this->taskEvent($context,$id,'cancel',(string)$issue['work_state'],'cancelled',(int)$issue['assigned_user_id']?:null,null);
            $this->commit();return $this->show($context,$id);
        } catch (\Throwable $e) { $this->rollback();throw $e; }
    }

    public function handover(array $context, int $id, string $receiver, string $destination, string $remarks = ''): array
    {
        list($brand,$branch,$user)=$this->scope($context);
        $issue=$this->header($context,$id);$this->own($context,$issue);
        if (!$this->manager($context)) throw new RuntimeException('Manager approval and handover permission are required to issue stock.');
        if ($issue['status']==='cancelled') throw new RuntimeException('Cancelled outward cannot be issued.');
        if ($issue['status']==='posted') return $this->afterPosting($context,$id);
        if (($issue['release_type'] ?? '') !== 'internal') throw new RuntimeException('Direct handover is only allowed for approved internal issues. External goods require a Challan and Gate Pass; unclassified issues must be classified by a manager.');
        $linked = $this->fetchOne(
            "SELECT id, movement_no FROM inventory_logistics_movements WHERE brand_id=? AND source_outward_id=? AND status<>'cancelled' ORDER BY id DESC LIMIT 1",
            array($brand, $id)
        );
        if ($linked) {
            throw new RuntimeException('This outward is already linked to Logistics handover ' . $linked['movement_no'] . '. Continue that handover instead of posting stock from Outwards.');
        }
        if ((string) ($issue['work_state'] ?? '') !== 'ready_to_post' || !in_array($issue['status'],array('draft','picking'),true)) {
            throw new RuntimeException('Picking must be submitted and approved by a manager before confirming handover.');
        }
        if ($receiver==='' || $destination==='') throw new RuntimeException('Receiver and destination are mandatory for handover.');
        if (strlen($receiver)>160 || strlen($destination)>200) throw new RuntimeException('Receiver/destination is too long.');
        $picks=$this->fetchAll("SELECT p.*,l.planned_qty,l.item_id AS line_item_id FROM inventory_outward_pick_allocations p JOIN inventory_outward_issue_lines l ON l.id=p.outward_line_id WHERE p.outward_id=? AND p.pick_status='held' ORDER BY p.stock_balance_id",array($id));
        if (!$picks) throw new RuntimeException('Pick and reserve at least one item before confirming handover.');
        $byBalance=array();
        foreach ($picks as $pick) {
            $key=(int)$pick['stock_balance_id'];
            if (!isset($byBalance[$key])) {
                $byBalance[$key]=array('stock_balance_id'=>$key,'item_id'=>(int)$pick['item_id'],'warehouse_id'=>(int)$pick['warehouse_id'],
                    'location_id'=>(int)$pick['location_id'],'batch_id'=>(int)$pick['batch_id'],'serial_id'=>(int)$pick['serial_id'],'quantity'=>0.0);
            }
            $byBalance[$key]['quantity']+=(float)$pick['picked_qty'];
        }
        if ($issue['source_type']==='request') {
            $this->assertNoLegacyRequestHolds($context, (int)$issue['source_request_id']);
            $details=(new InventoryRequestsModel())->getRequestDetails($context,(int)$issue['source_request_id']);
            $request=$details['request']??array();
            if (\App\Services\ERP\FactorBranchId::normalize($request['branch_id'] ?? '') !== $branch) throw new RuntimeException('Source request branch changed or no longer matches the current branch.');
            $approval=strtolower((string)($request['approval_status']??''));
            $status=strtolower((string)($request['request_status']??''));
            if (!$this->requestApproved($request)) throw new RuntimeException('The originating request is no longer approved for issue.');
            // Revalidate outstanding against all active and posted outward allocations.
            $sourceLines=array();foreach ((array)($details['items']??array()) as $l) $sourceLines[(int)$l['id']]=$l;
            $perLine=array();foreach ($picks as $p) { $lid=(int)$p['outward_line_id'];$perLine[$lid]=($perLine[$lid]??0)+(float)$p['picked_qty']; }
            $lines=$this->fetchAll('SELECT * FROM inventory_outward_issue_lines WHERE outward_id=?',array($id));
            foreach ($lines as $line) {
                $requested=$sourceLines[(int)$line['request_line_id']]??null;
                if (!$requested) throw new RuntimeException('A source request line was removed.');
                $picked=$perLine[(int)$line['id']]??0;
                if ($picked>(float)($requested['pending_qty']??0)+0.00001) throw new RuntimeException('A request has less outstanding quantity than picked. Refresh the request.');
            }
        }
        // The existing stock engine validates each item, location, serial and batch.
        // Its Outwards hook consumes the exact held quantities and posts ONE voucher atomically.
        $context['_outwards_authorized'] = true;
        $result=$this->postMovement($context,array(
            'warehouse_id'=>(int)$issue['warehouse_id'],'voucher_date'=>date('Y-m-d'),
            'reference_type'=>'inventory_outward','reference_id'=>$id,
            'outward_issue_id'=>$id,'receiver_name'=>$receiver,'destination'=>$destination,
            'remarks'=>substr($remarks,0,3000),
            'idempotency_key'=>'outwards-v2-'.$brand.'-'.$id,
            'items'=>array_values($byBalance)), 'stock_out');
        return $this->afterPosting($context,$id,$result);
    }

    /** Retry only source fulfillment reconciliation. Never repost stock. */
    /** Internal release hook. No public API grants the gate verifier Outwards management. */
    public function syncRequestFromGateExit(array $context, int $id): void
    {
        if (empty($context['_gate_exit_authorized']) || !\App\Services\Inventory\InventoryLogisticsAccess::allows($context, 'exit')) {
            throw new RuntimeException('Gate exit authorization required.');
        }
        $issue = $this->header($context, $id);
        if ($issue['status'] !== 'posted' || $issue['source_type'] !== 'request' || ($issue['release_type'] ?? '') !== 'external') {
            throw new RuntimeException('Only posted external request-linked outwards can be synchronized.');
        }
        if ($issue['source_sync_status'] === 'synced') { return; }
        try {
            $this->syncRequest($context, (int) $issue['source_request_id']);
            $this->updateRows('inventory_outward_issues', array('source_sync_status'=>'synced'), array('id'=>$id));
        } catch (\Throwable $e) {
            $this->updateRows('inventory_outward_issues', array('source_sync_status'=>'failed'), array('id'=>$id));
            throw $e;
        }
    }

    public function retryRequestSync(array $context, int $id): array
    {
        if (!$this->manager($context)) throw new RuntimeException('Only an Outwards Manager can retry source synchronization.');
        $issue = $this->header($context, $id);
        if ($issue['status'] !== 'posted' || $issue['source_type'] !== 'request') {
            throw new RuntimeException('Only posted request-linked outwards can be synchronized.');
        }
        return $this->afterPosting($context, $id);
    }

    private function afterPosting(array $context, int $id, array $posting = array()): array
    {
        $issue=$this->header($context,$id);
        if ($issue['status']!=='posted') throw new RuntimeException('Handover posting did not complete.');
        if ($issue['source_type']==='request' && $issue['source_sync_status']!=='synced') {
            try {
                $this->syncRequest($context,(int)$issue['source_request_id']);
                $this->updateRows('inventory_outward_issues',array('source_sync_status'=>'synced'),array('id'=>$id));
            } catch (\Throwable $e) {
                log_message('error','Outwards source fulfillment sync pending for #'.$id.': '.$e->getMessage());
                $this->updateRows('inventory_outward_issues',array('source_sync_status'=>'failed'),array('id'=>$id));
            }
        }
        $detail=$this->show($context,$id);
        $detail['posting']=$posting;
        return $detail;
    }

    private function syncRequest(array $context, int $requestId): void
    {
        $issued=$this->fetchAll("SELECT l.request_line_id, MIN(l.source_issued_baseline) AS baseline, SUM(l.issued_qty) AS issued "
            . "FROM inventory_outward_issue_lines l JOIN inventory_outward_issues o ON o.id=l.outward_id "
            . "WHERE o.brand_id=? AND o.branch_id=? AND o.source_request_id=? AND o.status='posted' "
            . "AND l.request_line_id IS NOT NULL GROUP BY l.request_line_id",
            array($this->scope($context)[0],$this->scope($context)[1],$requestId));
        (new InventoryRequestsModel())->syncOutwardPosted($context,$requestId,$issued);
    }
}
