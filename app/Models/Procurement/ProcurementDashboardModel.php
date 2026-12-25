<?php

namespace App\Models\Procurement;

class ProcurementDashboardModel extends ProcurementWorkflowBaseModel
{
    public function workspace($user)
    {
        $brandId = $this->brandId($user);

        $incomingRows = $this->callModelList('ProcurementIncomingModel', 'incomingInventoryRequests', array($brandId));
        $sourcingRows = $this->callModelList('ProcurementSourcingModel', 'sourcingRequests', array($brandId));
        $vendorRows = $this->callModelList('ProcurementVendorModel', 'vendors', array($brandId));
        $rfqRows = $this->callModelList('ProcurementRfqModel', 'rfqs', array($brandId));
        $quoteRows = $this->callModelList('ProcurementQuotationModel', 'quotations', array($brandId));
        $financeRows = $this->callModelList('ProcurementFinanceModel', 'financeHandoffs', array($brandId));
        $poRows = $this->callModelList('ProcurementPurchaseOrderModel', 'purchaseOrders', array($brandId));
        $invoiceRows = $this->callModelList('ProcurementInvoiceModel', 'vendorInvoices', array($brandId));
        $invoiceOpenPos = $this->callModelList('ProcurementInvoiceModel', 'purchaseOrdersReadyForInvoice', array($brandId));
        $incomingReturnRows = $this->callModelList('ProcurementReturnModel', 'incomingReturnRequests', array($brandId));
        $purchaseReturnRows = $this->callModelList('ProcurementReturnModel', 'purchaseReturnsForUser', array($user));
        if (!is_array($purchaseReturnRows) || empty($purchaseReturnRows)) {
            $purchaseReturnRows = $this->callModelList('ProcurementReturnModel', 'purchaseReturns', array($brandId));
        }
        $activeTimeline = $this->callModelList('ProcurementSourcingModel', 'latestActivity', array($brandId));

        $filters = $this->dashboardFilters();
        $incomingRows = $this->filterRowsByDate($incomingRows, $filters, array('created_at', 'integration_created_at'));
        $sourcingRows = $this->filterRowsByDate($sourcingRows, $filters, array('created_at', 'accepted_at', 'updated_at'));
        $rfqRows = $this->filterRowsByDate($rfqRows, $filters, array('created_at', 'rfq_date', 'sent_at'));
        $quoteRows = $this->filterRowsByDate($quoteRows, $filters, array('created_at', 'submitted_at', 'received_at'));
        $financeRows = $this->filterRowsByDate($financeRows, $filters, array('created_at', 'sent_at', 'updated_at'));
        $poRows = $this->filterRowsByDate($poRows, $filters, array('created_at', 'po_date', 'updated_at'));
        $purchaseReturnRows = $this->filterRowsByDate($purchaseReturnRows, $filters, array('created_at', 'return_date', 'updated_at'));
        $incomingReturnRows = $this->filterRowsByDate($incomingReturnRows, $filters, array('created_at', 'integration_created_at'));

        $financePending = $this->countFinanceByStatus($financeRows, 'pending');
        $financeApproved = $this->countFinanceByStatus($financeRows, 'approved');
        $financeRejected = $this->countFinanceByStatus($financeRows, 'rejected');
        $hasInventory = $this->moduleIsConnected($user, 'INVENTORY');
        $hasFinance = $this->moduleIsConnected($user, 'FINANCE');

        // When Inventory is disconnected, Create Request drafts = local pre-RFQ sourcing (not MIR inbox).
        $createRequestRows = $incomingRows;
        if (!$hasInventory) {
            $createRequestRows = $this->filterCreateRequestDrafts($sourcingRows);
        }

        $procDashboard = $this->buildDashboard(array(
            'incomingRows' => $createRequestRows,
            'sourcingRows' => $sourcingRows,
            'vendorRows' => $vendorRows,
            'rfqRows' => $rfqRows,
            'quoteRows' => $quoteRows,
            'financeRows' => $financeRows,
            'poRows' => $poRows,
            'invoiceRows' => $invoiceRows,
            'incomingReturnRows' => $incomingReturnRows,
            'purchaseReturnRows' => $purchaseReturnRows,
            'filters' => $filters,
            'financePending' => $financePending,
            'financeApproved' => $financeApproved,
            'financeRejected' => $financeRejected,
            'has_inventory' => $hasInventory,
            'has_finance' => $hasFinance,
        ));

        $summary = array(
            'incoming' => count($hasInventory ? $incomingRows : $createRequestRows),
            'sourcing' => count($sourcingRows),
            'rfq_sent' => count($rfqRows),
            'quotation_received' => count($quoteRows),
            'finance_pending' => (int) $financePending,
            'finance_approved' => (int) $financeApproved,
            'po_generated' => count($poRows),
            'invoices' => count($invoiceRows),
            'purchase_returns' => count($purchaseReturnRows),
            'incoming_returns' => count($incomingReturnRows),
            'vendors' => count($vendorRows)
        );

        return array(
            'proc_summary' => $summary,
            'proc_dashboard' => $procDashboard,
            'incoming_requests' => $hasInventory ? $incomingRows : array(),
            'sourcing_requests' => $sourcingRows,
            'vendors' => $vendorRows,
            'rfqs' => $rfqRows,
            'quotations' => $quoteRows,
            'finance_handoffs' => $financeRows,
            'purchase_orders' => $poRows,
            'invoice_open_pos' => $invoiceOpenPos,
            'vendor_invoices' => $invoiceRows,
            'incoming_return_requests' => $incomingReturnRows,
            'purchase_returns' => $purchaseReturnRows,
            'active_timeline' => $activeTimeline,
            'module_subscriptions' => $this->integrationService()->subscriptionMatrix($this->procurementContext($user)),
            'integration_capabilities' => array(
                'inventory' => $this->integrationService()->inventoryDispatchPolicy($this->procurementContext($user)),
                'finance' => $this->integrationService()->financeDispatchPolicy($this->procurementContext($user)),
            ),
            'has_inventory' => $hasInventory,
            'has_finance' => $hasFinance,
        );
    }

    /**
     * Lightweight subscription caps for controllers (avoids full workspace load).
     */
    public function moduleCaps($user)
    {
        $brandId = 0;
        $branchId = 0;
        try {
            $ctx = $this->procurementContext($user);
            $brandId = (int) ($ctx['brand_id'] ?? 0);
            $branchId = (int) ($ctx['branch_id'] ?? 0);
        } catch (\Throwable $e) {
        }

        if ($brandId > 0) {
            try {
                $resolver = new \App\Services\procurement\ProcurementBrandCapabilityResolver();
                $caps = $resolver->forBrand($brandId, $branchId);
                return array(
                    'has_inventory' => !empty($caps['has_inventory']),
                    'has_finance' => !empty($caps['has_finance']),
                );
            } catch (\Throwable $e) {
            }
        }

        return array(
            'has_inventory' => $this->moduleIsConnected($user, 'INVENTORY'),
            'has_finance' => $this->moduleIsConnected($user, 'FINANCE'),
        );
    }

    /**
     * True only when the module is subscribed AND connected (internal ERP or external API).
     * Manual / missing subscriptions = not connected (Proc-only UX).
     */
    private function moduleIsConnected($user, $moduleCode)
    {
        $ctx = $this->procurementContext($user);
        $mode = $this->integrationService()->integrationMode($ctx, $moduleCode);
        if (empty($mode['subscribed'])) {
            return false;
        }
        return in_array(strtolower((string) ($mode['mode'] ?? 'manual')), array('internal_erp', 'external_api'), true);
    }

    private function buildDashboard(array $data)
    {
        $incomingRows = $data['incomingRows'];
        $sourcingRows = $data['sourcingRows'];
        $vendorRows = $data['vendorRows'];
        $rfqRows = $data['rfqRows'];
        $quoteRows = $data['quoteRows'];
        $financeRows = $data['financeRows'];
        $poRows = $data['poRows'];
        $incomingReturnRows = $data['incomingReturnRows'];
        $purchaseReturnRows = $data['purchaseReturnRows'];
        $filters = $data['filters'];

        $openSourcing = $this->filterOpenSourcing($sourcingRows);
        $overdueSourcing = $this->filterOverdueSourcing($openSourcing);
        $rfqsWithoutQuotes = $this->countRfqsWithoutQuotes($rfqRows, $quoteRows);
        $selectedQuotes = $this->countSelectedQuotes($quoteRows);
        $poEmailCounts = $this->countPoEmailStatus($poRows);
        $openReturns = $this->countOpenReturns($purchaseReturnRows);
        $pendingIncomingReturns = $this->countPendingIncomingReturns($incomingReturnRows);
        $inventoryPending = $this->filterInventoryPendingPos($poRows);
        $pendingFinanceRows = $this->filterFinanceByStatus($financeRows, 'pending');
        $vendorHealth = $this->buildVendorHealth($vendorRows);
        $vendorPerformance = $this->buildVendorPerformance($vendorRows, $rfqRows, $quoteRows);
        $rates = $this->buildRates($rfqRows, $quoteRows, $financeRows, $poRows, $vendorRows, $selectedQuotes, $data);
        $pipeline = $this->buildPipeline(
            $incomingRows,
            $openSourcing,
            $rfqRows,
            $quoteRows,
            $financeRows,
            $poRows,
            $purchaseReturnRows,
            $incomingReturnRows,
            !empty($data['has_inventory']),
            !empty($data['has_finance'])
        );
        $actionQueue = $this->buildActionQueue(
            $incomingRows,
            $pendingFinanceRows,
            $poEmailCounts,
            $pendingIncomingReturns,
            $inventoryPending,
            $overdueSourcing,
            $rfqsWithoutQuotes,
            !empty($data['has_inventory']),
            !empty($data['has_finance'])
        );
        $bestQuote = $this->findBestQuote($quoteRows);
        $latestPos = $this->sortRowsDesc($poRows, array('po_date', 'created_at', 'id'));
        $latestQuotes = $this->sortRowsDesc($quoteRows, array('created_at', 'submitted_at', 'id'));

        $counts = array(
            'incoming' => count($incomingRows),
            'open_sourcing' => count($openSourcing),
            'overdue_sourcing' => count($overdueSourcing),
            'rfqs' => count($rfqRows),
            'rfqs_without_quotes' => $rfqsWithoutQuotes,
            'quotations' => count($quoteRows),
            'finance_pending' => (int) $data['financePending'],
            'finance_approved' => (int) $data['financeApproved'],
            'finance_rejected' => (int) $data['financeRejected'],
            'purchase_orders' => count($poRows),
            'po_email_sent' => $poEmailCounts['sent'],
            'po_email_pending' => $poEmailCounts['pending'],
            'po_email_failed' => $poEmailCounts['failed'],
            'returns_pending' => $openReturns + $pendingIncomingReturns,
            'incoming_returns' => count($incomingReturnRows)
        );

        $amounts = array(
            'quotation_total' => $this->sumField($quoteRows, 'total_amount'),
            'finance_pending_total' => $this->sumFinanceAmount($pendingFinanceRows),
            'po_total' => $this->sumField($poRows, 'total_amount'),
            'returns_total' => $this->sumField($purchaseReturnRows, 'return_value', 'total_amount')
        );

        return array(
            'generated_at' => date('Y-m-d H:i:s'),
            'filters' => $filters,
            'health_summary' => $this->healthSummary($actionQueue, $rates),
            'counts' => $counts,
            'amounts' => $amounts,
            'rates' => $rates,
            'vendor_health' => $vendorHealth,
            'vendor_performance' => $vendorPerformance,
            'pipeline' => $pipeline,
            'action_queue' => $actionQueue,
            'charts' => array(
                'finance_breakdown' => array(
                    'pending' => (int) $data['financePending'],
                    'approved' => (int) $data['financeApproved'],
                    'rejected' => (int) $data['financeRejected']
                ),
                'vendor_email_status' => $poEmailCounts
            ),
            'tables' => array(
                'latest_pos' => $latestPos,
                'latest_quotations' => $latestQuotes,
                'pending_finance' => $pendingFinanceRows,
                'inventory_pending' => $inventoryPending
            ),
            'recent_pos' => array_slice($latestPos, 0, 6),
            'recent_quotations' => array_slice($latestQuotes, 0, 6),
            'best_quote' => $bestQuote
        );
    }

    private function dashboardFilters()
    {
        $from = '';
        $to = '';

        try {
            $request = service('request');
            $from = trim((string) $request->getGet('date_from'));
            $to = trim((string) $request->getGet('date_to'));
        } catch (\Throwable $e) {
        }

        return array(
            'date_from' => $from,
            'date_to' => $to
        );
    }

    private function filterRowsByDate(array $rows, array $filters, array $dateKeys)
    {
        if (empty($filters['date_from']) && empty($filters['date_to'])) {
            return $rows;
        }

        $filtered = array();

        foreach ($rows as $row) {
            if ($this->rowInDateRange($row, $filters, $dateKeys)) {
                $filtered[] = $row;
            }
        }

        return $filtered;
    }

    private function rowInDateRange(array $row, array $filters, array $dateKeys)
    {
        $timestamp = 0;

        foreach ($dateKeys as $key) {
            if (!empty($row[$key])) {
                $timestamp = strtotime((string) $row[$key]);
                if ($timestamp) {
                    break;
                }
            }
        }

        if ($timestamp <= 0) {
            return true;
        }

        if (!empty($filters['date_from'])) {
            $fromTs = strtotime($filters['date_from'] . ' 00:00:00');
            if ($fromTs && $timestamp < $fromTs) {
                return false;
            }
        }

        if (!empty($filters['date_to'])) {
            $toTs = strtotime($filters['date_to'] . ' 23:59:59');
            if ($toTs && $timestamp > $toTs) {
                return false;
            }
        }

        return true;
    }

    private function filterOpenSourcing(array $rows)
    {
        $open = array();
        $closed = array('closed', 'cancelled', 'rejected', 'po_sent_to_inventory', 'completed');

        foreach ($rows as $row) {
            $status = strtolower(trim((string) ($row['sourcing_status'] ?? '')));
            if ($status === '' || !in_array($status, $closed, true)) {
                $open[] = $row;
            }
        }

        return $open;
    }

    /**
     * Draft / open local purchase requests used when Inventory is not connected
     * (Create Request page counts).
     */
    private function filterCreateRequestDrafts(array $rows)
    {
        $drafts = array();
        $open = array('draft', 'new', 'open', 'accepted', 'under_review', 'ready_for_rfq', 'pending');
        foreach ($rows as $row) {
            $status = strtolower(trim((string) ($row['sourcing_status'] ?? '')));
            $source = strtolower(trim((string) ($row['source'] ?? ($row['request_source'] ?? ''))));
            $hasRfq = !empty($row['rfq_id']) || !empty($row['rfq_count']);
            if ($hasRfq) {
                continue;
            }
            // Prefer locally created requests; if source empty, still count open statuses.
            if ($source !== '' && !in_array($source, array('procurement_internal', 'procurement', 'manual', 'local'), true)) {
                // Keep inventory-linked drafts out of Create Request counts when Inv is off.
                if (strpos($source, 'inventory') !== false || strpos($source, 'erp') !== false) {
                    continue;
                }
            }
            if ($status === '' || in_array($status, $open, true)) {
                $drafts[] = $row;
            }
        }
        return $drafts;
    }

    private function filterOverdueSourcing(array $rows)
    {
        $today = strtotime(date('Y-m-d'));
        $overdue = array();

        foreach ($rows as $row) {
            $required = !empty($row['required_date']) ? strtotime((string) $row['required_date']) : 0;
            if ($required > 0 && $required < $today) {
                $overdue[] = $row;
            }
        }

        return $overdue;
    }

    private function countRfqsWithoutQuotes(array $rfqRows, array $quoteRows)
    {
        $quotedRfqIds = array();

        foreach ($quoteRows as $quote) {
            $rfqId = (int) ($quote['rfq_id'] ?? 0);
            if ($rfqId > 0) {
                $quotedRfqIds[$rfqId] = true;
            }
        }

        $count = 0;

        foreach ($rfqRows as $rfq) {
            $rfqId = (int) ($rfq['id'] ?? 0);
            if ($rfqId > 0 && empty($quotedRfqIds[$rfqId])) {
                $count++;
            }
        }

        return $count;
    }

    private function countSelectedQuotes(array $quoteRows)
    {
        $count = 0;

        foreach ($quoteRows as $quote) {
            if (!empty($quote['selected_flag']) || strtolower((string) ($quote['quotation_status'] ?? '')) === 'selected') {
                $count++;
            }
        }

        return $count;
    }

    private function countPoEmailStatus(array $poRows)
    {
        $counts = array('sent' => 0, 'pending' => 0, 'failed' => 0);

        foreach ($poRows as $po) {
            $status = strtolower(trim((string) ($po['vendor_send_status'] ?? 'pending')));
            if ($status === 'sent') {
                $counts['sent']++;
            } elseif ($status === 'failed') {
                $counts['failed']++;
            } else {
                $counts['pending']++;
            }
        }

        return $counts;
    }

    private function countOpenReturns(array $rows)
    {
        $count = 0;
        $closed = array('closed', 'deleted', 'sent_back_to_inventory');

        foreach ($rows as $row) {
            $status = strtolower(trim((string) ($row['return_status'] ?? '')));
            if ($status === '' || !in_array($status, $closed, true)) {
                $count++;
            }
        }

        return $count;
    }

    private function countPendingIncomingReturns(array $rows)
    {
        $count = 0;

        foreach ($rows as $row) {
            if (empty($row['already_reviewed'])) {
                $count++;
            }
        }

        return $count;
    }

    private function filterInventoryPendingPos(array $poRows)
    {
        $pending = array();

        foreach ($poRows as $po) {
            $status = strtolower(trim((string) ($po['inventory_send_status'] ?? 'pending')));
            $accept = strtolower(trim((string) ($po['vendor_accept_status'] ?? '')));
            if ($status !== 'sent' && in_array($accept, array('accepted', ''), true)) {
                $pending[] = $po;
            }
        }

        return $pending;
    }

    private function countFinanceByStatus(array $rows, $status)
    {
        return count($this->filterFinanceByStatus($rows, $status));
    }

    private function filterFinanceByStatus(array $rows, $status)
    {
        $status = strtolower(trim((string) $status));
        $matched = array();

        foreach ($rows as $row) {
            $rowStatus = strtolower(trim((string) ($row['finance_status'] ?? 'pending')));
            if ($status === 'pending' && in_array($rowStatus, array('pending', 'submitted', 'sent', 'processing'), true)) {
                $matched[] = $row;
            } elseif ($status === 'approved' && in_array($rowStatus, array('approved', 'accepted'), true)) {
                $matched[] = $row;
            } elseif ($status === 'rejected' && in_array($rowStatus, array('rejected', 'declined'), true)) {
                $matched[] = $row;
            }
        }

        return $matched;
    }

    private function buildVendorHealth(array $vendorRows)
    {
        $total = count($vendorRows);
        $active = 0;
        $compliant = 0;
        $highRisk = 0;
        $ratingSum = 0;
        $ratingCount = 0;

        foreach ($vendorRows as $vendor) {
            $contract = strtolower(trim((string) ($vendor['contract_status'] ?? 'active')));
            $status = strtolower(trim((string) ($vendor['status'] ?? ($vendor['vendor_status'] ?? 'active'))));
            if ($contract === 'active' && $status !== 'deleted' && $status !== 'inactive') {
                $active++;
            }

            $compliance = strtolower(trim((string) ($vendor['compliance_status'] ?? '')));
            if (in_array($compliance, array('compliant', 'verified', 'approved'), true)) {
                $compliant++;
            }

            $risk = strtolower(trim((string) ($vendor['risk_label'] ?? '')));
            $riskScore = (int) ($vendor['security_risk_score'] ?? 0);
            if ($risk === 'high_risk' || $riskScore >= 70) {
                $highRisk++;
            }

            $rating = (float) ($vendor['overall_rating'] ?? ($vendor['rating'] ?? 0));
            if ($rating > 0) {
                $ratingSum += $rating;
                $ratingCount++;
            }
        }

        return array(
            'total' => $total,
            'active' => $active,
            'compliant' => $compliant,
            'high_risk' => $highRisk,
            'average_rating' => $ratingCount > 0 ? round($ratingSum / $ratingCount, 1) : 0
        );
    }

    private function buildVendorPerformance(array $vendorRows, array $rfqRows, array $quoteRows)
    {
        $vendorIdsOnRfq = array();
        $vendorIdsQuoted = array();

        foreach ($rfqRows as $rfq) {
            $vendorId = (int) ($rfq['vendor_id'] ?? 0);
            if ($vendorId > 0) {
                $vendorIdsOnRfq[$vendorId] = true;
            }
        }

        foreach ($quoteRows as $quote) {
            $vendorId = (int) ($quote['vendor_id'] ?? 0);
            if ($vendorId > 0) {
                $vendorIdsQuoted[$vendorId] = true;
            }
        }

        $rfqVendorCount = count($vendorIdsOnRfq);
        $quotedVendorCount = count($vendorIdsQuoted);
        $responseRate = $rfqVendorCount > 0 ? round(($quotedVendorCount / $rfqVendorCount) * 100, 1) : ($quoteRows ? 100 : 0);

        return array(
            'response_rate' => $responseRate,
            'vendors_total' => count($vendorRows),
            'vendors_quoted' => $quotedVendorCount
        );
    }

    private function buildRates(array $rfqRows, array $quoteRows, array $financeRows, array $poRows, array $vendorRows, $selectedQuotes, array $data)
    {
        $rfqCount = count($rfqRows);
        $quoteCount = count($quoteRows);
        $financeDecided = (int) $data['financeApproved'] + (int) $data['financeRejected'];
        $financeTotal = (int) $data['financePending'] + $financeDecided;
        $poCount = count($poRows);
        $acceptedPos = 0;
        $vendorHealth = $this->buildVendorHealth($vendorRows);

        foreach ($poRows as $po) {
            if (in_array(strtolower(trim((string) ($po['vendor_accept_status'] ?? ''))), array('accepted'), true)) {
                $acceptedPos++;
            }
        }

        return array(
            'quote_response' => $rfqCount > 0 ? round(($quoteCount / $rfqCount) * 100, 1) : ($quoteCount > 0 ? 100 : 0),
            'selection' => $quoteCount > 0 ? round(($selectedQuotes / $quoteCount) * 100, 1) : 0,
            'finance_approval' => $financeTotal > 0 ? round(((int) $data['financeApproved'] / $financeTotal) * 100, 1) : 0,
            'po_completion' => $poCount > 0 ? round(($acceptedPos / $poCount) * 100, 1) : 0,
            'vendor_compliance' => $vendorHealth['total'] > 0 ? round(($vendorHealth['compliant'] / $vendorHealth['total']) * 100, 1) : 0,
            'completion' => (int) $data['financeApproved'] > 0 ? round(($poCount / (int) $data['financeApproved']) * 100, 1) : ($poCount > 0 ? 100 : 0)
        );
    }

    private function buildPipeline(array $incomingRows, array $openSourcing, array $rfqRows, array $quoteRows, array $financeRows, array $poRows, array $purchaseReturnRows, array $incomingReturnRows, $hasInventory = true, $hasFinance = true)
    {
        $pipeline = array();

        if ($hasInventory) {
            $pipeline[] = array('label' => 'Incoming Requests', 'count' => count($incomingRows), 'page' => 'incoming-requests', 'tone' => 'amber');
        } else {
            $pipeline[] = array('label' => 'Create Request', 'count' => count($incomingRows), 'page' => 'incoming-requests', 'tone' => 'amber');
        }

        $pipeline[] = array('label' => 'Open Sourcing', 'count' => count($openSourcing), 'page' => 'sourcing', 'tone' => 'blue');
        $pipeline[] = array('label' => 'RFQs Sent', 'count' => count($rfqRows), 'page' => 'rfq', 'tone' => 'blue');
        $pipeline[] = array('label' => 'Quotations', 'count' => count($quoteRows), 'page' => 'quotations', 'tone' => 'purple');

        if ($hasFinance) {
            $pipeline[] = array('label' => 'Finance Handoffs', 'count' => count($financeRows), 'page' => 'finance-handoff', 'tone' => 'amber');
        }

        $pipeline[] = array('label' => 'Purchase Orders', 'count' => count($poRows), 'page' => 'purchase-orders', 'tone' => 'green');
        $pipeline[] = array('label' => 'Returns', 'count' => count($purchaseReturnRows) + count($incomingReturnRows), 'page' => 'return-requests', 'tone' => 'red');

        return $pipeline;
    }

    private function buildActionQueue(array $incomingRows, array $pendingFinanceRows, array $poEmailCounts, $pendingIncomingReturns, array $inventoryPending, array $overdueSourcing, $rfqsWithoutQuotes, $hasInventory = true, $hasFinance = true)
    {
        $queue = array();

        if ($hasInventory && count($incomingRows) > 0) {
            $queue[] = array('label' => 'Incoming inventory requests', 'count' => count($incomingRows), 'page' => 'incoming-requests', 'tone' => 'amber');
        } elseif (!$hasInventory && count($incomingRows) > 0) {
            $queue[] = array('label' => 'Draft requests to source', 'count' => count($incomingRows), 'page' => 'incoming-requests', 'tone' => 'amber');
        }

        if (count($overdueSourcing) > 0) {
            $queue[] = array('label' => 'Overdue sourcing requests', 'count' => count($overdueSourcing), 'page' => 'sourcing', 'tone' => 'red');
        }

        if ($rfqsWithoutQuotes > 0) {
            $queue[] = array('label' => 'RFQs waiting for quotes', 'count' => $rfqsWithoutQuotes, 'page' => 'rfq', 'tone' => 'blue');
        }

        if ($hasFinance && count($pendingFinanceRows) > 0) {
            $queue[] = array('label' => 'Finance approvals pending', 'count' => count($pendingFinanceRows), 'page' => 'finance-handoff', 'tone' => 'amber');
        }

        if ($poEmailCounts['failed'] > 0) {
            $queue[] = array('label' => 'PO vendor emails failed', 'count' => $poEmailCounts['failed'], 'page' => 'purchase-orders', 'tone' => 'red');
        } elseif ($poEmailCounts['pending'] > 0) {
            $queue[] = array('label' => 'PO emails pending send', 'count' => $poEmailCounts['pending'], 'page' => 'purchase-orders', 'tone' => 'amber');
        }

        if ($pendingIncomingReturns > 0) {
            $queue[] = array(
                'label' => $hasInventory ? 'Inventory return requests to review' : 'Purchase returns pending review',
                'count' => $pendingIncomingReturns,
                'page' => 'return-requests',
                'tone' => 'amber'
            );
        }

        if ($hasInventory && count($inventoryPending) > 0) {
            $queue[] = array('label' => 'POs pending inventory sync', 'count' => count($inventoryPending), 'page' => 'purchase-orders', 'tone' => 'blue');
        }

        return $queue;
    }

    private function findBestQuote(array $quoteRows)
    {
        if (empty($quoteRows)) {
            return array();
        }

        $sorted = $quoteRows;
        usort($sorted, function ($a, $b) {
            $aSelected = !empty($a['selected_flag']) ? 1 : 0;
            $bSelected = !empty($b['selected_flag']) ? 1 : 0;
            if ($aSelected !== $bSelected) {
                return $bSelected <=> $aSelected;
            }

            $aScore = (float) ($a['comparison_score'] ?? 0);
            $bScore = (float) ($b['comparison_score'] ?? 0);
            if ($aScore !== $bScore) {
                return $bScore <=> $aScore;
            }

            return (float) ($a['total_amount'] ?? 0) <=> (float) ($b['total_amount'] ?? 0);
        });

        return $sorted[0];
    }

    private function healthSummary(array $actionQueue, array $rates)
    {
        if (empty($actionQueue)) {
            return 'Procurement workflow is current. PO conversion is ' . number_format((float) ($rates['completion'] ?? 0), 1) . '%.';
        }

        $top = $actionQueue[0];
        $count = (int) ($top['count'] ?? 0);
        $label = trim((string) ($top['label'] ?? 'follow-up items'));

        if ($count === 1) {
            return '1 item needs attention: ' . $label . '.';
        }

        return $count . ' items need attention, starting with ' . $label . '.';
    }

    private function sortRowsDesc(array $rows, array $keys)
    {
        $sorted = $rows;

        usort($sorted, function ($a, $b) use ($keys) {
            foreach ($keys as $key) {
                $aVal = isset($a[$key]) ? $a[$key] : null;
                $bVal = isset($b[$key]) ? $b[$key] : null;

                if ($key === 'id') {
                    return (int) $bVal <=> (int) $aVal;
                }

                $aTs = $aVal ? strtotime((string) $aVal) : 0;
                $bTs = $bVal ? strtotime((string) $bVal) : 0;
                if ($aTs !== $bTs) {
                    return $bTs <=> $aTs;
                }
            }

            return 0;
        });

        return $sorted;
    }

    private function sumField(array $rows, $primaryKey, $fallbackKey = '')
    {
        $total = 0;

        foreach ($rows as $row) {
            $value = isset($row[$primaryKey]) ? $row[$primaryKey] : ($fallbackKey !== '' && isset($row[$fallbackKey]) ? $row[$fallbackKey] : 0);
            if (is_numeric($value)) {
                $total += (float) $value;
            }
        }

        return $total;
    }

    private function sumFinanceAmount(array $rows)
    {
        $total = 0;

        foreach ($rows as $row) {
            $value = isset($row['amount']) ? $row['amount'] : (isset($row['quotation_total_amount']) ? $row['quotation_total_amount'] : 0);
            if (is_numeric($value)) {
                $total += (float) $value;
            }
        }

        return $total;
    }

    private function callModelList($className, $methodName, $params)
    {
        try {
            $fullClassName = __NAMESPACE__ . '\\' . $className;

            if (!class_exists($fullClassName)) {
                return array();
            }

            $model = new $fullClassName();

            if (!method_exists($model, $methodName)) {
                return array();
            }

            $result = call_user_func_array(array($model, $methodName), $params);

            return is_array($result) ? $result : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function callModelValue($className, $methodName, $params, $default)
    {
        try {
            $fullClassName = __NAMESPACE__ . '\\' . $className;

            if (!class_exists($fullClassName)) {
                return $default;
            }

            $model = new $fullClassName();

            if (!method_exists($model, $methodName)) {
                return $default;
            }

            $result = call_user_func_array(array($model, $methodName), $params);

            return is_numeric($result) ? $result : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}
