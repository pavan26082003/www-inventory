<?php

namespace App\Models\Procurement;

class ProcurementSourcingModel extends ProcurementWorkflowBaseModel
{
    public function sourcingRequests($brandId)
    {
        $brandId = (int) $brandId;

        try {
            $incomingModel = new ProcurementIncomingModel();
            if (method_exists($incomingModel, 'repairOrphanAcceptedSourcing')) {
                $incomingModel->repairOrphanAcceptedSourcing($brandId);
            }
        } catch (\Throwable $e) {
        }

        $rows = $this->db->table('proc_pm_sourcing_requests sr')
            ->select("
                sr.*,
                (
                    SELECT COUNT(*)
                    FROM proc_pm_sourcing_items si
                    WHERE si.sourcing_request_id = sr.id
                ) AS item_count,
                (
                    SELECT COALESCE(SUM(si.procurement_qty), 0)
                    FROM proc_pm_sourcing_items si
                    WHERE si.sourcing_request_id = sr.id
                ) AS total_procurement_qty
            ", false)
            ->where('sr.brand_id', $brandId)
            ->where('sr.status', 'active')
            ->orderBy('sr.id', 'DESC')
            ->get()
            ->getResultArray();

        $sourcingIds = array();
        foreach ($rows as $row) {
            $sid = (int) (isset($row['id']) ? $row['id'] : 0);
            if ($sid > 0) {
                $sourcingIds[] = $sid;
            }
        }

        $poMapsBySourcing = $this->poOrderedQtyMapsBySourcingIds($sourcingIds, $brandId);

        foreach ($rows as $i => $row) {
            $row = $this->normaliseTrackingRequestRow($row);
            $row = $this->applyErpSourcingOverlay($row);
            $rows[$i] = $row;

            $sid = (int) (isset($row['id']) ? $row['id'] : 0);
            $orderedMap = isset($poMapsBySourcing[$sid]) ? $poMapsBySourcing[$sid] : array();
            $items = $this->annotateItemPoCoverage($this->sourcingItems($sid), $orderedMap);
            $rows[$i]['items'] = $items;
            $rows[$i]['all_items_po_covered'] = $this->sourcingAllItemsPoCovered($items);

            $eligible = 0;
            foreach ($items as $it) {
                if ((int) (isset($it['id']) ? $it['id'] : 0) > 0
                    && $this->itemRequiredQty($it) > 0
                    && empty($it['po_fully_covered'])) {
                    $eligible++;
                }
            }
            $rows[$i]['rfq_eligible_item_count'] = $eligible;
        }

        return $rows;
    }

    public function activeSourcingRequests($brandId)
    {
        $rows = $this->db->table('proc_pm_sourcing_requests')
            ->where('brand_id', (int) $brandId)
            ->where('status', 'active')
            ->whereNotIn('sourcing_status', array(
                'closed',
                'cancelled',
                'rejected'
            ))
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            $rows[$i] = $this->applyErpSourcingOverlay($this->normaliseTrackingRequestRow($row));
        }

        return $rows;
    }

    private function applyErpSourcingOverlay(array $row)
    {
        try {
            $erpRequestId = (int) (isset($row['erp_request_id']) ? $row['erp_request_id'] : 0);

            if ($erpRequestId <= 0) {
                return $row;
            }

            $erp = $this->erpBridgeRequestRow($erpRequestId);

            if (empty($erp)) {
                return $row;
            }

            $fulfillment = strtolower(trim((string) (isset($erp['fulfillment_status']) ? $erp['fulfillment_status'] : '')));
            $requestStatus = strtolower(trim((string) (isset($erp['request_status']) ? $erp['request_status'] : '')));
            $approvalStatus = strtolower(trim((string) (isset($erp['approval_status']) ? $erp['approval_status'] : '')));

            $row['erp_request_status'] = $requestStatus;
            $row['erp_fulfillment_status'] = $fulfillment;
            $row['erp_approval_status'] = $approvalStatus;

            if (in_array($approvalStatus, array('approved', 'accepted'), true) || in_array($requestStatus, array('approved', 'accepted'), true)) {
                $row['finance_status'] = 'approved';
            } elseif (in_array($approvalStatus, array('rejected', 'declined'), true) || in_array($requestStatus, array('rejected', 'declined'), true)) {
                $row['finance_status'] = 'rejected';
            } elseif (strpos($fulfillment, 'finance') !== false) {
                $row['finance_status'] = 'pending';
            }

            if (in_array($fulfillment, array('procurement_in_progress', 'sourcing_open', 'rfq_in_progress', 'quotation_received'), true)) {
                $row['sourcing_status'] = 'in_progress';
            } elseif (in_array($fulfillment, array('finance_pending', 'finance_review'), true)) {
                $row['sourcing_status'] = 'finance_pending';
            } elseif (in_array($fulfillment, array('finance_approved', 'po_generation_pending'), true)) {
                $row['sourcing_status'] = 'finance_approved';
            } elseif (in_array($fulfillment, array('po_sent_to_vendor', 'vendor_review'), true)) {
                $row['sourcing_status'] = 'po_sent_to_vendor';
                $row['po_status'] = 'sent_to_vendor';
            } elseif (in_array($fulfillment, array('vendor_accepted', 'po_vendor_accepted'), true)) {
                $row['sourcing_status'] = 'vendor_accepted';
                $row['po_status'] = 'vendor_accepted';
            } elseif (in_array($fulfillment, array('vendor_rejected', 'po_vendor_rejected'), true)) {
                $row['sourcing_status'] = 'vendor_rejected';
                $row['po_status'] = 'vendor_rejected';
            } elseif (in_array($fulfillment, array('sent_back_to_inventory', 'inventory_intake_pending', 'inventory_intake_completed'), true)) {
                $row['sourcing_status'] = 'po_sent_to_inventory';
                $row['po_status'] = 'sent_to_inventory';
            } elseif (in_array($requestStatus, array('completed'), true)) {
                $row['sourcing_status'] = 'closed';
            }
        } catch (\Throwable $e) {
        }

        return $row;
    }

    public function sourcingItems($sourcingId)
    {
        return $this->db->table('proc_pm_sourcing_items')
            ->where('sourcing_request_id', (int) $sourcingId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function latestActivity($brandId)
    {
        $rows = $this->db->table('proc_pm_activity_logs al')
            ->select('al.*, sr.request_no, sr.erp_request_no, sr.parent_request_no, sr.source_payload_json')
            ->join('proc_pm_sourcing_requests sr', 'sr.id = al.sourcing_request_id', 'left')
            ->where('sr.brand_id', (int) $brandId)
            ->orderBy('al.id', 'DESC')
            ->limit(12)
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            $rows[$i] = $this->normaliseTrackingRequestRow($row);
        }

        return $rows;
    }

    /**
     * Create a sourcing request inside Procurement (works for all brands:
     * Proc-only, Proc+Inv, Proc+Fin, Proc+Inv+Fin). Inventory inbound is optional.
     */
    public function createSourcingRequest($user, array $input)
    {
        $brandId = $this->brandId($user);
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand not found.');
        }

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            return array('success' => false, 'message' => 'Request title is required.');
        }

        $items = isset($input['items']) && is_array($input['items']) ? $input['items'] : array();
        if (empty($items) && !empty($input['items_json'])) {
            $decoded = json_decode((string) $input['items_json'], true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        }

        $cleanItems = array();
        foreach ($items as $i => $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['item_name'] ?? ($item['name'] ?? '')));
            $qty = (float) ($item['qty'] ?? ($item['requested_qty'] ?? ($item['procurement_qty'] ?? 0)));
            if ($name === '' || $qty <= 0) {
                continue;
            }
            $unitPrice = (float) ($item['unit_price'] ?? ($item['budget_unit_price'] ?? 0));
            $cleanItems[] = array(
                'line_no' => isset($item['line_no']) ? (int) $item['line_no'] : (count($cleanItems) + 1),
                'item_code' => trim((string) ($item['item_code'] ?? ($item['code'] ?? ''))),
                'item_name' => $name,
                'item_description' => trim((string) ($item['item_description'] ?? ($item['description'] ?? ''))),
                'uom' => trim((string) ($item['uom'] ?? 'Nos')) ?: 'Nos',
                'requested_qty' => $qty,
                'budget_unit_price' => $unitPrice,
                'budget_total' => $unitPrice > 0 ? round($unitPrice * $qty, 2) : (float) ($item['budget_total'] ?? 0),
            );
        }

        if (empty($cleanItems)) {
            return array('success' => false, 'message' => 'Add at least one item with name and quantity.');
        }

        $estimated = 0.0;
        foreach ($cleanItems as $ci) {
            $estimated += (float) $ci['budget_total'];
        }

        $priority = strtolower(trim((string) ($input['priority'] ?? 'normal')));
        if (!in_array($priority, array('low', 'normal', 'medium', 'high', 'urgent'), true)) {
            $priority = 'normal';
        }

        $requiredDate = trim((string) ($input['required_date'] ?? ''));
        if ($requiredDate === '' || !strtotime($requiredDate)) {
            $requiredDate = date('Y-m-d', strtotime('+14 days'));
        }

        $now = $this->nowValue();
        $userId = $this->userId($user);
        $requestNo = $this->nextLocalSourcingRequestNo($brandId);

        $payload = array(
            'source' => 'procurement_internal',
            'created_in' => 'procurement',
            'tracking_request_no' => $requestNo,
            'brand_id' => $brandId,
        );

        $insert = $this->onlyExistingColumns('proc_pm_sourcing_requests', array(
            'brand_id' => $brandId,
            'branch_id' => $this->branchId($user) ?: 0,
            'department_id' => isset($input['department_id']) ? (int) $input['department_id'] : null,
            'integration_request_id' => null,
            'erp_request_id' => null,
            'request_no' => $requestNo,
            'title' => $title,
            'description' => trim((string) ($input['description'] ?? '')),
            'priority' => $priority,
            'required_date' => $requiredDate,
            'delivery_warehouse_name' => trim((string) ($input['delivery_warehouse_name'] ?? 'Main Warehouse')) ?: 'Main Warehouse',
            'delivery_address' => trim((string) ($input['delivery_address'] ?? '')),
            'estimated_amount' => $estimated,
            'budget_amount' => $estimated,
            'source_payload_json' => json_encode($payload),
            'sourcing_status' => 'accepted',
            'finance_status' => 'not_sent',
            'po_status' => 'not_started',
            'accepted_by_user_id' => $userId,
            'accepted_at' => $now,
            'created_by_user_id' => $userId,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if (empty($insert)) {
            return array('success' => false, 'message' => 'Sourcing table is not ready.');
        }

        $this->db->transStart();
        $this->db->table('proc_pm_sourcing_requests')->insert($insert);
        $sourcingId = (int) $this->db->insertID();

        if ($sourcingId <= 0) {
            $this->db->transComplete();
            return array('success' => false, 'message' => 'Unable to create sourcing request.');
        }

        foreach ($cleanItems as $ci) {
            $itemInsert = $this->onlyExistingColumns('proc_pm_sourcing_items', array(
                'sourcing_request_id' => $sourcingId,
                'line_no' => (int) $ci['line_no'],
                'item_code' => $ci['item_code'],
                'item_name' => $ci['item_name'],
                'item_description' => $ci['item_description'],
                'uom' => $ci['uom'],
                'requested_qty' => $ci['requested_qty'],
                'shortage_qty' => $ci['requested_qty'],
                'procurement_qty' => $ci['requested_qty'],
                'budget_unit_price' => $ci['budget_unit_price'],
                'budget_total' => $ci['budget_total'],
                'item_status' => 'accepted',
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if (!empty($itemInsert)) {
                $this->db->table('proc_pm_sourcing_items')->insert($itemInsert);
            }
        }

        $this->db->transComplete();
        if ($this->db->transStatus() === false) {
            return array('success' => false, 'message' => 'Unable to save sourcing request items.');
        }

        $this->addActivity(
            $sourcingId,
            'sourcing.created.internal',
            'Sourcing request created',
            'Created in Procurement: ' . $requestNo,
            array('request_no' => $requestNo, 'item_count' => count($cleanItems)),
            $userId
        );

        return array(
            'success' => true,
            'message' => 'Sourcing request ' . $requestNo . ' created in Procurement.',
            'data' => array(
                'sourcing_id' => $sourcingId,
                'request_no' => $requestNo,
                'item_count' => count($cleanItems),
            ),
        );
    }

    protected function nextLocalSourcingRequestNo($brandId)
    {
        $brandId = (int) $brandId;
        $seq = 1;
        try {
            $row = $this->db->query(
                "SELECT request_no FROM proc_pm_sourcing_requests
                 WHERE brand_id = ?
                   AND request_no REGEXP '^REQ-[0-9]+$'
                 ORDER BY CAST(SUBSTRING(request_no, 5) AS UNSIGNED) DESC
                 LIMIT 1",
                array($brandId)
            )->getRowArray();
            if (!empty($row['request_no']) && preg_match('/^REQ-(\d+)$/i', (string) $row['request_no'], $m)) {
                $seq = ((int) $m[1]) + 1;
            } else {
                // Fall back: next id after existing brand requests when no REQ-* yet.
                $countRow = $this->db->table('proc_pm_sourcing_requests')
                    ->select('COUNT(*) AS c', false)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                $seq = max(1, ((int) ($countRow['c'] ?? 0)) + 1);
            }
        } catch (\Throwable $e) {
            $seq = (int) time() % 100000;
        }

        return 'REQ-' . $seq;
    }

    /**
     * Required procurement quantity for a sourcing item line.
     */
    public function itemRequiredQty(array $item)
    {
        foreach (array('procurement_qty', 'shortage_qty', 'requested_qty', 'required_qty') as $qKey) {
            if (isset($item[$qKey]) && is_numeric($item[$qKey]) && (float) $item[$qKey] > 0) {
                return (float) $item[$qKey];
            }
        }

        return 0.0;
    }

    /**
     * Sum ordered PO qty per sourcing item (excludes cancelled/rejected POs).
     *
     * @return array<int, array<int, float>> [sourcing_request_id => [sourcing_item_id => qty]]
     */
    public function poOrderedQtyMapsBySourcingIds(array $sourcingIds, $brandId = 0)
    {
        $sourcingIds = array_values(array_filter(array_map('intval', $sourcingIds)));
        if (empty($sourcingIds)) {
            return array();
        }

        try {
            $builder = $this->db->table('proc_pm_purchase_order_items poi')
                ->select('po.sourcing_request_id, poi.sourcing_item_id, SUM(poi.ordered_qty) AS po_qty', false)
                ->join('proc_pm_purchase_orders po', 'po.id = poi.po_id', 'inner')
                ->whereIn('po.sourcing_request_id', $sourcingIds)
                ->whereNotIn('po.po_status', array('cancelled', 'rejected'))
                ->where('poi.sourcing_item_id IS NOT NULL', null, false)
                ->groupBy('po.sourcing_request_id, poi.sourcing_item_id');

            if ((int) $brandId > 0) {
                $builder->where('po.brand_id', (int) $brandId);
            }

            $rows = $builder->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }

        $map = array();
        foreach ($rows as $row) {
            $sid = (int) (isset($row['sourcing_request_id']) ? $row['sourcing_request_id'] : 0);
            $iid = (int) (isset($row['sourcing_item_id']) ? $row['sourcing_item_id'] : 0);
            if ($sid <= 0 || $iid <= 0) {
                continue;
            }
            if (!isset($map[$sid])) {
                $map[$sid] = array();
            }
            $map[$sid][$iid] = (float) (isset($row['po_qty']) ? $row['po_qty'] : 0);
        }

        return $map;
    }

    public function annotateItemPoCoverage(array $items, array $orderedMap)
    {
        foreach ($items as $i => $item) {
            $itemId = (int) (isset($item['id']) ? $item['id'] : 0);
            $required = $this->itemRequiredQty($item);
            $ordered = isset($orderedMap[$itemId]) ? (float) $orderedMap[$itemId] : 0.0;
            $remaining = max(0.0, $required - $ordered);
            $fullyCovered = $itemId > 0 && $required > 0 && $ordered >= ($required - 0.0001);

            $items[$i]['po_ordered_qty'] = $ordered;
            $items[$i]['po_remaining_qty'] = $remaining;
            $items[$i]['po_fully_covered'] = $fullyCovered;
        }

        return $items;
    }

    public function sourcingAllItemsPoCovered(array $items)
    {
        $hasValid = false;

        foreach ($items as $item) {
            $itemId = (int) (isset($item['id']) ? $item['id'] : 0);
            $required = $this->itemRequiredQty($item);
            if ($itemId <= 0 || $required <= 0) {
                continue;
            }

            $hasValid = true;
            if (empty($item['po_fully_covered'])) {
                return false;
            }
        }

        return $hasValid;
    }

    /**
     * Align sourcing header status with item-level PO coverage (supports split-award / multi-PO).
     */
    public function syncSourcingPoCompletionStatus($sourcingId, $brandId = 0)
    {
        $sourcingId = (int) $sourcingId;
        if ($sourcingId <= 0) {
            return;
        }

        $row = $this->db->table('proc_pm_sourcing_requests')
            ->where('id', $sourcingId)
            ->get(1)
            ->getRowArray();

        if (empty($row)) {
            return;
        }

        if ((int) $brandId <= 0) {
            $brandId = (int) (isset($row['brand_id']) ? $row['brand_id'] : 0);
        }

        $poMaps = $this->poOrderedQtyMapsBySourcingIds(array($sourcingId), $brandId);
        $orderedMap = isset($poMaps[$sourcingId]) ? $poMaps[$sourcingId] : array();
        $items = $this->annotateItemPoCoverage($this->sourcingItems($sourcingId), $orderedMap);
        $allCovered = $this->sourcingAllItemsPoCovered($items);

        $anyCovered = false;
        foreach ($items as $item) {
            if (!empty($item['po_fully_covered'])) {
                $anyCovered = true;
                break;
            }
        }

        $poRows = array();
        try {
            $poBuilder = $this->db->table('proc_pm_purchase_orders')
                ->where('sourcing_request_id', $sourcingId)
                ->whereNotIn('po_status', array('cancelled'));
            if ($brandId > 0) {
                $poBuilder->where('brand_id', $brandId);
            }
            $poRows = $poBuilder->get()->getResultArray();
        } catch (\Throwable $e) {
        }

        $acceptedCount = 0;
        $rejectedCount = 0;
        $sentCount = 0;
        $inventorySent = false;

        foreach ($poRows as $poRow) {
            $vendorAccept = strtolower(trim((string) (isset($poRow['vendor_accept_status']) ? $poRow['vendor_accept_status'] : '')));
            $poStatus = strtolower(trim((string) (isset($poRow['po_status']) ? $poRow['po_status'] : '')));

            if ($vendorAccept === 'accepted') {
                $acceptedCount++;
            } elseif ($vendorAccept === 'rejected') {
                $rejectedCount++;
            } elseif (in_array($poStatus, array('sent_to_vendor', 'generated', 'vendor_accepted', 'vendor_rejected'), true)) {
                $sentCount++;
            }

            if (in_array($poStatus, array('sent_to_inventory', 'vendor_accepted'), true)
                || strtolower(trim((string) (isset($poRow['inventory_send_status']) ? $poRow['inventory_send_status'] : ''))) === 'sent') {
                $inventorySent = true;
            }
        }

        $update = array('updated_at' => $this->now());

        if ($allCovered) {
            if ($inventorySent) {
                $update['sourcing_status'] = 'po_sent_to_inventory';
                $update['po_status'] = 'sent_to_inventory';
            } elseif ($acceptedCount > 0 && $rejectedCount === 0) {
                $update['sourcing_status'] = 'vendor_accepted';
                $update['po_status'] = 'vendor_accepted';
            } elseif ($rejectedCount > 0 && $acceptedCount === 0) {
                $update['sourcing_status'] = 'vendor_rejected';
                $update['po_status'] = 'vendor_rejected';
            } elseif ($sentCount > 0) {
                $update['sourcing_status'] = 'po_sent_to_vendor';
                $update['po_status'] = 'sent_to_vendor';
            } else {
                $update['sourcing_status'] = 'po_generated';
                $update['po_status'] = 'generated';
            }
        } elseif ($anyCovered) {
            if ($acceptedCount > 0) {
                $update['sourcing_status'] = 'partial_po_generated';
                $update['po_status'] = 'partial_generated';
            } elseif ($sentCount > 0) {
                $update['sourcing_status'] = 'partial_po_generated';
                $update['po_status'] = 'partial_generated';
            } else {
                $update['sourcing_status'] = 'partial_po_generated';
                $update['po_status'] = 'partial_generated';
            }
        } else {
            return;
        }

        $this->db->table('proc_pm_sourcing_requests')
            ->where('id', $sourcingId)
            ->update($this->onlyExistingColumns('proc_pm_sourcing_requests', $update));
    }
}