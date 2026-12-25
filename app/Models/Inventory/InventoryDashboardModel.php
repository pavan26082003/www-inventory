<?php

namespace App\Models\Inventory;

use Config\Database;

/**
 * InventoryDashboardModel
 *
 * Role-aware dynamic dashboard data provider for Inventory & Warehouse.
 * PHP 7.4.33 compatible.
 */
class InventoryDashboardModel
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $inventoryDb;

    /** @var \CodeIgniter\Database\BaseConnection */
    protected $erpDb;

    public function __construct()
    {
        $this->inventoryDb = $this->resolveInventoryConnection();
        $this->erpDb = \Config\ERP_Database::ci();
    }

    public function overview(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $userId = $this->contextInt($context, 'user_id', 0);

        $access = $this->getUserAccessContext($userId, $brandId, $branchId);
        $permissions = (isset($context['permissions']) && is_array($context['permissions']) && count($context['permissions']))
            ? array_values($context['permissions'])
            : $this->getUserPermissions($access);
        $variant = !empty($context['dashboard_variant'])
            ? (string) $context['dashboard_variant']
            : $this->resolveDashboardVariant($access);
        $access['role_name'] = $this->roleLabel($context, $access);
        $scope = $this->resolveDataScope($access, $brandId, $branchId);

        $stock = $this->getStockSnapshot($brandId, $scope['branch_id']);
        $low = $this->getLowStockSnapshot($brandId, $scope['branch_id']);
        $planning = $this->planningSnapshot($brandId, $scope['branch_id']);
        if (!empty($planning['ready'])) {
            $low = array(
                'low_count' => (int) $planning['alert_count'],
                'alert_count' => (int) $planning['alert_count'],
                'critical_count' => (int) $planning['critical_count'],
                'out_of_stock_count' => (int) $planning['out_count'],
                'missing_rule_count' => (int) $planning['rule_missing_count'],
            );
        }
        $requests = $this->getRequestSnapshot($brandId, $scope['branch_id'], $userId, $variant);
        $approvals = $this->getApprovalQueue($brandId, $scope['branch_id'], $userId, $variant, $permissions);
        $movement = $this->getMovementTrend($brandId, $scope['branch_id'], 90);
        $warehouses = $this->getWarehousePulse($brandId, $scope['branch_id']);
        $tasks = $this->getTaskSummary($brandId, $scope['branch_id'], $userId, $variant, $low, $requests, count($approvals));
        $activity = $this->getRecentActivity($brandId, $scope['branch_id']);
        $quickActions = $this->getQuickActions($permissions, $variant);
        $health = !empty($planning['ready'])
            ? $this->healthFromPlanning($planning)
            : $this->getItemHealth($brandId, $scope['branch_id']);
        $categories = $this->getCategoryMix($brandId, $scope['branch_id']);
        $activityRows = $this->can($permissions, array('inventory.*', 'inventory.stock.view'))
            ? $this->getLedgerActivity($brandId, $scope['branch_id'])
            : array();
        $headerActions = $this->headerActions($permissions);
        $quickReports = $this->quickReports($permissions);
        $pending = $this->pendingActionCount($permissions, $requests, count($approvals), $brandId, $scope['branch_id']);

        return array(
            'meta' => array(
                'dashboard_version' => 'inventory_dashboard_v1_role_dynamic',
                'user_id' => $userId,
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'scope_branch_id' => $scope['branch_id'],
                'scope_label' => $scope['label'],
                'role_key' => $access['role_key'],
                'role_name' => $access['role_name'],
                'display_name' => (string) ($access['display_name'] ?? ''),
                'access_level' => $access['access_level'],
                'access_status' => $access['access_status'],
                'dashboard_variant' => $variant,
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'visible_sections' => $this->visibleSections($permissions, $variant),
            'kpis' => $this->buildKpis($variant, $stock, $low, $requests, $pending, $tasks, $permissions),
            'movement' => $movement,
            'approvals' => $approvals,
            'tasks' => $tasks,
            'activities' => $activity,
            'warehouses' => $warehouses,
            'quick_actions' => $quickActions,
            'header_actions' => $headerActions,
            'quick_reports' => $quickReports,
            'work_links' => empty($quickReports) ? $this->workLinks($permissions) : array(),
            'health' => $health,
            'planning' => !empty($planning['cards']) ? $planning['cards'] : array(),
            'categories' => $categories,
            'activity_rows' => $activityRows,
            'stock_on_hand' => (float) ($stock['quantity_on_hand'] ?? 0),
            'capabilities' => array(
                'stock' => $this->can($permissions, array('inventory.*', 'inventory.stock.view')),
                'reports' => $this->can($permissions, array('inventory.*', 'inventory.reports.view')),
                'valuation' => $this->can($permissions, array('inventory.*', 'inventory.reports.valuation')),
                'masters' => $this->can($permissions, array('inventory.*', 'inventory.masters.manage', 'inventory.masters.items.manage')),
                'stock_in' => $this->can($permissions, array('inventory.*', 'inventory.stock.stock_in')),
                'stock_out' => $this->can($permissions, array('inventory.*', 'inventory.stock.stock_out')),
                'requests' => $this->can($permissions, array('inventory.*', 'inventory.requests.view', 'inventory.requests.create')),
            ),
            'alerts' => $this->buildAlerts($low, $requests, count($approvals), $stock),
            'permissions' => array_values($permissions),
            'summary' => array(
                'total_stock_value' => $stock['total_value'],
                'quantity_on_hand' => $stock['quantity_on_hand'],
                'available_quantity' => $stock['available_quantity'],
                'reserved_quantity' => $stock['reserved_quantity'],
                'active_skus' => $stock['active_skus'],
                'low_stock_items' => $low['low_count'],
                'critical_stock_items' => $low['critical_count'],
                'out_of_stock_items' => $low['out_of_stock_count'],
                'open_requests' => $requests['open_requests'],
                'my_requests' => $requests['my_requests'],
                'pending_approvals' => count($approvals),
            ),
        );
    }

    protected function getUserAccessContext(int $userId, string $brandId, $branchId): array
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        $denied = array(
            'user_id' => $userId,
            'display_name' => '',
            'email' => '',
            'access_level' => 'none',
            'access_status' => 'inactive',
            'branch_id' => '',
            'role_id' => 0,
            'role_key' => '',
            'role_name' => '',
        );

        if ($userId <= 0 || $this->brandMissing($brandId) || $branchId === '') {
            return $denied;
        }

        try {
            $canonicalBrandId = \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
            if ($canonicalBrandId === '') {
                return $denied;
            }
            $grant = (new \App\Services\Inventory\InventoryModuleGrantService())
                ->allow($userId, $canonicalBrandId, $branchId);
            if (empty($grant)) {
                return $denied;
            }

            $displayName = 'User #' . $userId;
            $email = '';
            $schema = \App\Services\ERP\FactorSchema::name();
            try {
                $profile = $this->erpDb->query(
                    "SELECT first_name, last_name, email FROM `{$schema}`.users WHERE id = ? LIMIT 1",
                    array($userId)
                )->getRowArray();
                if (is_array($profile)) {
                    $name = trim((string) (($profile['first_name'] ?? '') . ' ' . ($profile['last_name'] ?? '')));
                    if ($name !== '') {
                        $displayName = $name;
                    }
                    $email = (string) ($profile['email'] ?? '');
                }
            } catch (\Throwable $e) {
                // optional profile
            }

            $accessLevel = (string) ($grant['access_level'] ?? 'viewer');
            return array(
                'user_id' => $userId,
                'display_name' => $displayName,
                'email' => $email,
                'access_level' => $accessLevel,
                'access_status' => (string) ($grant['access_status'] ?? 'active'),
                'branch_id' => $branchId,
                'role_id' => 0,
                'role_key' => 'inventory_' . $accessLevel,
                'role_name' => ucwords(str_replace('_', ' ', $accessLevel)),
            );
        } catch (\Throwable $e) {
            return $denied;
        }
    }

    protected function getUserPermissions(array $access): array
    {
        $permissions = array();
        $level = (string) ($access['access_level'] ?? 'viewer');

        if (in_array($level, array('owner', 'admin'), true)) {
            $permissions[] = 'inventory.*';
        }

        if (empty($permissions)) {
            $defaults = array(
                'owner' => array('inventory.*'),
                'admin' => array('inventory.*'),
                'manager' => array('inventory.dashboard.view', 'inventory.requests.view', 'inventory.stock.view', 'inventory.reports.view', 'inventory.transfer.approve', 'inventory.adjustment.approve'),
                'operator' => array('inventory.dashboard.view', 'inventory.stock.view', 'inventory.stock_in.create', 'inventory.stock_out.create', 'inventory.transfer.create'),
                'viewer' => array('inventory.dashboard.view', 'inventory.stock.view', 'inventory.reports.view', 'inventory.valuation.view'),
                'restricted' => array('inventory.dashboard.view'),
            );
            $permissions = isset($defaults[$level]) ? $defaults[$level] : $defaults['viewer'];
        }

        $permissions[] = 'inventory.dashboard.view';
        return array_values(array_unique($permissions));
    }

    protected function resolveDashboardVariant(array $access): string
    {
        $level = strtolower((string) ($access['access_level'] ?? 'viewer'));
        $roleKey = strtolower((string) ($access['role_key'] ?? ''));
        $roleName = strtolower((string) ($access['role_name'] ?? ''));
        $haystack = $roleKey . ' ' . $roleName . ' ' . $level;

        if (strpos($haystack, 'admin') !== false || strpos($haystack, 'owner') !== false) {
            return 'admin';
        }
        if (strpos($haystack, 'logistic') !== false || strpos($haystack, 'dispatch') !== false) {
            return 'logistics';
        }
        if (strpos($haystack, 'store') !== false || strpos($haystack, 'operator') !== false || strpos($haystack, 'keeper') !== false) {
            return 'operator';
        }
        if (strpos($haystack, 'audit') !== false || strpos($haystack, 'viewer') !== false) {
            return 'auditor';
        }
        if (strpos($haystack, 'request') !== false) {
            return 'requester';
        }
        if (strpos($haystack, 'warehouse') !== false || strpos($haystack, 'manager') !== false) {
            return 'warehouse_manager';
        }

        if ($level === 'operator') {
            return 'operator';
        }
        if ($level === 'manager') {
            return 'warehouse_manager';
        }
        if ($level === 'viewer' || $level === 'restricted') {
            return 'auditor';
        }

        return 'admin';
    }

    protected function resolveDataScope(array $access, string $brandId, $branchId): array
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        $accessBranch = \App\Services\ERP\FactorBranchId::normalize($access['branch_id'] ?? '');
        if ($branchId === '' || $accessBranch === '' || $accessBranch !== $branchId || (string) ($access['access_status'] ?? '') !== 'active') {
            return array(
                'branch_id' => '',
                'label' => 'Branch unavailable',
            );
        }

        return array(
            'branch_id' => $branchId,
            'label' => 'Current branch',
        );
    }

    protected function getStockSnapshot(string $brandId, $branchId): array
    {
        $default = array(
            'total_value' => 0.0,
            'quantity_on_hand' => 0.0,
            'available_quantity' => 0.0,
            'reserved_quantity' => 0.0,
            'active_skus' => 0,
            'warehouse_count' => 0,
            'last_movement_at' => null,
        );

        if (!$this->hasTable($this->inventoryDb, 'inventory_stock_balances')) {
            return $default;
        }

        try {
            $builder = $this->inventoryDb->table('inventory_stock_balances')
                ->select('COALESCE(SUM(total_value),0) AS total_value, COALESCE(SUM(quantity_on_hand),0) AS quantity_on_hand, COALESCE(SUM(available_quantity),0) AS available_quantity, COALESCE(SUM(reserved_quantity),0) AS reserved_quantity, COUNT(DISTINCT item_id) AS active_skus, COUNT(DISTINCT warehouse_id) AS warehouse_count, MAX(last_movement_at) AS last_movement_at', false)
                ->where('brand_id', $brandId)
                ->where('status', 'active');

            $builder->where('branch_id', \App\Services\ERP\FactorBranchId::normalize($branchId));

            $row = $builder->get()->getRowArray();
            if (!$row) {
                return $default;
            }

            return array(
                'total_value' => (float) ($row['total_value'] ?? 0),
                'quantity_on_hand' => (float) ($row['quantity_on_hand'] ?? 0),
                'available_quantity' => (float) ($row['available_quantity'] ?? 0),
                'reserved_quantity' => (float) ($row['reserved_quantity'] ?? 0),
                'active_skus' => (int) ($row['active_skus'] ?? 0),
                'warehouse_count' => (int) ($row['warehouse_count'] ?? 0),
                'last_movement_at' => $row['last_movement_at'] ?? null,
            );
        } catch (\Throwable $e) {
            return $default;
        }
    }

    protected function planningSnapshot(string $brandId, $branchId): array
    {
        $empty = array('ready' => false, 'cards' => array());
        try {
            $planner = new InventoryPlanningModel();
            $context = array(
                'brand_id' => $brandId,
                'branch_id' => \App\Services\ERP\FactorBranchId::normalize($branchId),
            );
            $counts = array(
                'healthy' => 0,
                'low_only' => 0,
                'critical_count' => 0,
                'out_count' => 0,
                'rule_missing_count' => 0,
            );
            foreach ($planner->getLowStock($context, array('status' => 'all')) as $row) {
                $status = (string) ($row['planning_status'] ?? '');
                if ($status === 'healthy') {
                    $counts['healthy']++;
                } elseif ($status === 'low') {
                    $counts['low_only']++;
                } elseif ($status === 'critical') {
                    $counts['critical_count']++;
                } elseif ($status === 'out_of_stock') {
                    $counts['out_count']++;
                } elseif ($status === 'rule_missing') {
                    $counts['rule_missing_count']++;
                }
            }
            $counts['alert_count'] = $counts['low_only'] + $counts['critical_count'] + $counts['out_count'] + $counts['rule_missing_count'];
            $idle = $planner->getNoMovementSummary($planner->getNoMovement($context, array('days' => 90)));
            $rules = $planner->getReorderRulesSummary($context);
            $suggestions = $planner->getPurchaseSuggestionsSummary($context, array());
            $counts['idle_count'] = (int) ($idle['idle_count'] ?? 0);
            $counts['rule_count'] = (int) ($rules['rule_count'] ?? 0);
            $counts['active_rules'] = (int) ($rules['active_count'] ?? 0);
            $counts['suggestion_total'] = (int) ($suggestions['total_count'] ?? 0);
            $counts['suggestion_open'] = (int) ($suggestions['open_count'] ?? 0);
            $counts['suggestion_draft'] = (int) ($suggestions['draft_count'] ?? 0);
            $counts['cards'] = array(
                array('label' => 'Low Stock', 'value' => number_format($counts['alert_count']), 'hint' => ($counts['critical_count'] + $counts['out_count']) . ' critical / out', 'page' => 'low-stock', 'icon' => 'alert-triangle', 'tone' => 'amber'),
                array('label' => 'No Movement', 'value' => number_format($counts['idle_count']), 'hint' => 'Quiet for 90 days', 'page' => 'no-movement', 'icon' => 'hourglass', 'tone' => 'violet'),
                array('label' => 'Reorder Rules', 'value' => number_format($counts['active_rules']), 'hint' => $counts['rule_count'] . ' rules in planning', 'page' => 'reorder-rules', 'icon' => 'list-checks', 'tone' => 'blue'),
                array('label' => 'Purchase Suggestions', 'value' => number_format($counts['suggestion_total']), 'hint' => $counts['suggestion_open'] . ' approved · ' . $counts['suggestion_draft'] . ' draft', 'page' => 'purchase-suggestions', 'icon' => 'shopping-cart', 'tone' => 'purple'),
            );
            $counts['ready'] = true;
            return $counts;
        } catch (\Throwable $e) {
            return $empty;
        }
    }

    protected function healthFromPlanning(array $planning): array
    {
        $healthy = (int) ($planning['healthy'] ?? 0);
        $low = (int) ($planning['low_only'] ?? 0);
        $critical = (int) ($planning['critical_count'] ?? 0);
        $out = (int) ($planning['out_count'] ?? 0);
        $missing = (int) ($planning['rule_missing_count'] ?? 0);
        return array(
            'in_stock' => $healthy + $low + $critical,
            'healthy' => $healthy,
            'low' => $low,
            'critical' => $critical,
            'out' => $out,
            'rule_missing' => $missing,
            'total' => $healthy + $low + $critical + $out + $missing,
        );
    }

    protected function getLowStockSnapshot(string $brandId, $branchId): array
    {
        $default = array('low_count' => 0, 'critical_count' => 0, 'out_of_stock_count' => 0, 'missing_rule_count' => 0);

        if (!$this->hasTable($this->inventoryDb, 'inventory_stock_balances') || !$this->hasTable($this->inventoryDb, 'inventory_items')) {
            return $default;
        }

        try {
            $where = 'sb.brand_id = ? AND sb.status = ?';
            $params = array($brandId, 'active');
            $where .= ' AND sb.branch_id = ?';
                $params[] = \App\Services\ERP\FactorBranchId::normalize($branchId);

            $sql = "SELECT
                    SUM(CASE WHEN x.reorder_level > 0 AND x.available_qty <= x.reorder_level AND x.available_qty > 0 THEN 1 ELSE 0 END) AS low_count,
                    SUM(CASE WHEN x.minimum_qty > 0 AND x.available_qty <= x.minimum_qty AND x.available_qty > 0 THEN 1 ELSE 0 END) AS critical_count,
                    SUM(CASE WHEN x.available_qty <= 0 THEN 1 ELSE 0 END) AS out_of_stock_count,
                    SUM(CASE WHEN x.reorder_level <= 0 THEN 1 ELSE 0 END) AS missing_rule_count
                FROM (
                    SELECT sb.item_id, sb.warehouse_id, SUM(sb.available_quantity) AS available_qty,
                        COALESCE(MAX(rr.reorder_level), MAX(i.reorder_level), 0) AS reorder_level,
                        COALESCE(MAX(rr.minimum_qty), 0) AS minimum_qty
                    FROM inventory_stock_balances sb
                    INNER JOIN inventory_items i ON i.id = sb.item_id
                    LEFT JOIN inventory_reorder_rules rr ON rr.item_id = sb.item_id AND rr.status = 'active' AND (rr.warehouse_id IS NULL OR rr.warehouse_id = sb.warehouse_id)
                    WHERE {$where}
                    GROUP BY sb.item_id, sb.warehouse_id
                ) x";

            $row = $this->inventoryDb->query($sql, $params)->getRowArray();
            if (!$row) {
                return $default;
            }

            return array(
                'low_count' => (int) ($row['low_count'] ?? 0),
                'critical_count' => (int) ($row['critical_count'] ?? 0),
                'out_of_stock_count' => (int) ($row['out_of_stock_count'] ?? 0),
                'missing_rule_count' => (int) ($row['missing_rule_count'] ?? 0),
            );
        } catch (\Throwable $e) {
            return $default;
        }
    }

    protected function getRequestSnapshot(string $brandId, $branchId, int $userId, string $variant): array
    {
        $default = array('open_requests' => 0, 'my_requests' => 0, 'pending_requests' => 0, 'urgent_requests' => 0);
        if (!$this->hasTable($this->erpDb, 'erp_requests')) {
            return $default;
        }

        try {
            $builder = $this->erpDb->table('erp_requests')
                ->select('COUNT(*) AS total, SUM(CASE WHEN approval_status = "pending" THEN 1 ELSE 0 END) AS pending_count, SUM(CASE WHEN priority IN ("high", "urgent") THEN 1 ELSE 0 END) AS urgent_count', false)
                ->where('brand_id', $this->erpBrandId($brandId))
                ->where('status !=', 'deleted')
                ->groupStart()
                    ->where('source_module', 'inventory')
                    ->orWhere('target_module', 'inventory')
                ->groupEnd()
                ->whereNotIn('request_status', array('closed', 'cancelled', 'completed'));
            $builder->where('branch_id', \App\Services\ERP\FactorBranchId::normalize($branchId));
            $row = $builder->get()->getRowArray();

            $my = 0;
            if ($userId > 0) {
                $myBuilder = $this->erpDb->table('erp_requests')
                    ->select('COUNT(*) AS total', false)
                    ->where('brand_id', $this->erpBrandId($brandId))
                    ->where('requested_by_user_id', $userId)
                    ->where('status !=', 'deleted');
                $myBuilder->where('branch_id', \App\Services\ERP\FactorBranchId::normalize($branchId));
                $myRow = $myBuilder->get()->getRowArray();
                $my = (int) ($myRow['total'] ?? 0);
            }

            return array(
                'open_requests' => (int) ($row['total'] ?? 0),
                'my_requests' => $my,
                'pending_requests' => (int) ($row['pending_count'] ?? 0),
                'urgent_requests' => (int) ($row['urgent_count'] ?? 0),
            );
        } catch (\Throwable $e) {
            return $default;
        }
    }

    protected function getApprovalQueue(string $brandId, $branchId, int $userId, string $variant, array $permissions): array
    {
        if (!$this->can($permissions, array('inventory.*', 'inventory.transfer.approve', 'inventory.adjustment.approve', 'inventory.requests.approve', 'inventory.settings.manage'))) {
            return array();
        }

        $rows = array();

        if ($this->hasTable($this->inventoryDb, 'inventory_stock_vouchers')) {
            try {
                $builder = $this->inventoryDb->table('inventory_stock_vouchers')
                    ->select('id, voucher_no, voucher_type, voucher_date, approval_status, status, remarks, created_at')
                    ->where('brand_id', $brandId)
                    ->whereIn('approval_status', array('pending', 'draft'))
                    ->whereIn('status', array('draft', 'posted'))
                    ->orderBy('created_at', 'DESC')
                    ->limit(8);
                $builder->where('branch_id', \App\Services\ERP\FactorBranchId::normalize($branchId));
                $voucherRows = $builder->get()->getResultArray();
                foreach ($voucherRows as $row) {
                    $rows[] = array(
                        'ref' => (string) ($row['voucher_no'] ?? 'VCH-' . $row['id']),
                        'title' => $this->label((string) ($row['voucher_type'] ?? 'voucher')) . ' requires approval',
                        'type' => 'Stock Voucher',
                        'priority' => ((string) ($row['approval_status'] ?? '') === 'pending') ? 'High' : 'Normal',
                        'value' => $this->safeDate((string) ($row['voucher_date'] ?? $row['created_at'] ?? '')),
                        'icon' => $this->approvalIcon((string) ($row['voucher_type'] ?? 'voucher')),
                        'tone' => $this->approvalTone((string) ($row['voucher_type'] ?? 'voucher')),
                        'subtitle' => 'Approval status · ' . $this->label((string) ($row['approval_status'] ?? 'pending')),
                    );
                }
            } catch (\Throwable $e) {
                // Ignore voucher approval errors.
            }
        }

        if (count($rows) < 8 && $this->hasTable($this->erpDb, 'erp_requests')) {
            try {
                $builder = $this->erpDb->table('erp_requests')
                    ->select('id, request_no, request_title, request_type, priority, approval_status, total_estimated_amount, created_at')
                    ->where('brand_id', $this->erpBrandId($brandId))
                    ->where('status !=', 'deleted')
                    ->where('approval_status', 'pending')
                    ->groupStart()
                        ->where('source_module', 'inventory')
                        ->orWhere('target_module', 'inventory')
                    ->groupEnd()
                    ->orderBy('created_at', 'DESC')
                    ->limit(8 - count($rows));
                $builder->where('branch_id', \App\Services\ERP\FactorBranchId::normalize($branchId));
                $requestRows = $builder->get()->getResultArray();
                foreach ($requestRows as $row) {
                    $amount = (float) ($row['total_estimated_amount'] ?? 0);
                    $rows[] = array(
                        'ref' => (string) ($row['request_no'] ?? 'REQ-' . $row['id']),
                        'title' => (string) ($row['request_title'] ?? 'Inventory request'),
                        'type' => $this->label((string) ($row['request_type'] ?? 'Request')),
                        'priority' => in_array((string) ($row['priority'] ?? 'normal'), array('high', 'urgent'), true) ? 'High' : 'Normal',
                        'value' => $amount > 0 ? $this->formatCurrency($amount) : $this->safeDate((string) ($row['created_at'] ?? '')),
                        'icon' => 'clipboard-list',
                        'tone' => in_array((string) ($row['priority'] ?? 'normal'), array('high', 'urgent'), true) ? 'red' : 'blue',
                        'subtitle' => 'Approval status · Pending',
                    );
                }
            } catch (\Throwable $e) {
                // Ignore request approval errors.
            }
        }

        return array_slice($rows, 0, 8);
    }

    protected function getMovementTrend(string $brandId, $branchId, int $days = 90): array
    {
        $days = max(7, min(90, $days));
        $result = array();
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime('-' . $i . ' days'));
            $result[$date] = array(
                'date' => $date,
                'day' => date('D', strtotime($date)),
                'in' => 0.0,
                'out' => 0.0,
            );
        }

        if (!$this->hasTable($this->inventoryDb, 'inventory_stock_ledger')) {
            return array_values($result);
        }

        try {
            $builder = $this->inventoryDb->table('inventory_stock_ledger')
                ->select('DATE(movement_date) AS movement_day, COALESCE(SUM(quantity_in),0) AS qty_in, COALESCE(SUM(quantity_out),0) AS qty_out', false)
                ->where('brand_id', $brandId)
                ->where('movement_date >=', date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days')))
                ->groupBy('DATE(movement_date)')
                ->orderBy('movement_day', 'ASC');
            $builder->where('branch_id', \App\Services\ERP\FactorBranchId::normalize($branchId));
            $rows = $builder->get()->getResultArray();
            foreach ($rows as $row) {
                $day = (string) ($row['movement_day'] ?? '');
                if (isset($result[$day])) {
                    $result[$day]['in'] = (float) ($row['qty_in'] ?? 0);
                    $result[$day]['out'] = (float) ($row['qty_out'] ?? 0);
                }
            }
        } catch (\Throwable $e) {
            // Keep zero trend.
        }

        return array_values($result);
    }

    protected function getWarehousePulse(string $brandId, $branchId): array
    {
        if (!$this->hasTable($this->inventoryDb, 'inventory_warehouses')) {
            return array();
        }

        try {
            $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
            $builder = $this->inventoryDb->table('inventory_warehouses w')
                ->select('w.id, w.warehouse_code, w.warehouse_name, w.warehouse_type, COALESCE(SUM(sb.quantity_on_hand),0) AS onhand, COALESCE(SUM(sb.available_quantity),0) AS available, COALESCE(SUM(sb.total_value),0) AS stock_value, COUNT(DISTINCT sb.item_id) AS item_count', false)
                ->join('inventory_stock_balances sb', 'sb.warehouse_id = w.id AND sb.status = "active" AND sb.branch_id = ' . $this->inventoryDb->escape($branchId), 'left', false)
                ->where('w.brand_id', $brandId)
                ->where('w.branch_id', $branchId)
                ->where('w.status', 'active')
                ->groupBy('w.id, w.warehouse_code, w.warehouse_name, w.warehouse_type')
                ->orderBy('stock_value', 'DESC')
                ->limit(8);
            $rows = $builder->get()->getResultArray();
            $warehouses = array();
            foreach ($rows as $row) {
                $available = (float) ($row['available'] ?? 0);
                $onhand = (float) ($row['onhand'] ?? 0);
                $ratio = $onhand > 0 ? ($available / $onhand) : 1;
                $health = 'Healthy';
                $tone = 'emerald';
                if ($ratio <= 0.25 && $onhand > 0) {
                    $health = 'Critical';
                    $tone = 'red';
                } elseif ($ratio <= 0.55 && $onhand > 0) {
                    $health = 'Low';
                    $tone = 'amber';
                }

                $warehouses[] = array(
                    'id' => (int) $row['id'],
                    'code' => (string) ($row['warehouse_code'] ?? ''),
                    'name' => (string) ($row['warehouse_name'] ?? 'Warehouse'),
                    'type' => $this->label((string) ($row['warehouse_type'] ?? 'warehouse')),
                    'health' => $health,
                    'onhand' => $this->formatQty((float) ($row['onhand'] ?? 0)),
                    'available' => $this->formatQty((float) ($row['available'] ?? 0)),
                    'value' => $this->formatCurrency((float) ($row['stock_value'] ?? 0)),
                    'items' => (int) ($row['item_count'] ?? 0),
                    'low' => $health === 'Healthy' ? 0 : max(1, (int) ceil(((int) ($row['item_count'] ?? 0)) * 0.15)),
                    'tone' => $tone,
                );
            }
            return $warehouses;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function getTaskSummary(string $brandId, $branchId, int $userId, string $variant, array $low, array $requests, int $approvalCount): array
    {
        $counts = $this->countTableRows('inventory_physical_counts', $brandId, $branchId, 'count_status', array('draft', 'in_progress'));
        $stockAlerts = isset($low['alert_count'])
            ? (int) $low['alert_count']
            : (int) ($low['low_count'] ?? 0) + (int) ($low['critical_count'] ?? 0);

        if ($variant === 'operator') {
            return array(
                array('label' => 'Stock in', 'count' => 0, 'meta' => 'Direct posting', 'icon' => 'package-plus', 'tone' => 'cyan', 'page' => 'stock-in'),
                array('label' => 'Stock out', 'count' => 0, 'meta' => 'Direct posting', 'icon' => 'package-minus', 'tone' => 'blue', 'page' => 'stock-out'),
                array('label' => 'Count sessions', 'count' => $counts, 'meta' => 'Physical count', 'icon' => 'clipboard-check', 'tone' => 'amber', 'page' => 'physical-stock-count'),
                array('label' => 'Stock alerts', 'count' => $stockAlerts, 'meta' => 'Action needed', 'icon' => 'alert-triangle', 'tone' => 'red', 'page' => 'low-stock'),
            );
        }

        if ($variant === 'requester') {
            return array(
                array('label' => 'My requests', 'count' => $requests['my_requests'], 'meta' => 'Created by me', 'icon' => 'clipboard-list', 'tone' => 'blue', 'page' => 'requests'),
                array('label' => 'Pending review', 'count' => $requests['pending_requests'], 'meta' => 'Approval queue', 'icon' => 'shield-check', 'tone' => 'amber', 'page' => 'requests'),
                array('label' => 'Reserved items', 'count' => 0, 'meta' => 'From requests', 'icon' => 'package-check', 'tone' => 'emerald', 'page' => 'requests'),
                array('label' => 'Fulfillment issues', 'count' => $requests['urgent_requests'], 'meta' => 'High priority', 'icon' => 'alert-triangle', 'tone' => 'red', 'page' => 'requests'),
            );
        }

        if ($variant === 'logistics') {
            return array(
                array('label' => 'Live tracking', 'count' => 0, 'meta' => 'Delivery board', 'icon' => 'truck', 'tone' => 'cyan', 'page' => 'live-tracking'),
                array('label' => 'Current stock', 'count' => 0, 'meta' => 'On hand', 'icon' => 'warehouse', 'tone' => 'blue', 'page' => 'warehouse-stock'),
                array('label' => 'Count sessions', 'count' => $counts, 'meta' => 'Physical count', 'icon' => 'clipboard-check', 'tone' => 'violet', 'page' => 'physical-stock-count'),
                array('label' => 'Stock alerts', 'count' => $stockAlerts, 'meta' => 'Planning', 'icon' => 'alert-triangle', 'tone' => 'amber', 'page' => 'low-stock'),
            );
        }

        return array(
            array('label' => 'Pending approvals', 'count' => $approvalCount, 'meta' => 'Requests', 'icon' => 'shield-check', 'tone' => 'amber', 'page' => 'approval-rules'),
            array('label' => 'Open requests', 'count' => (int) ($requests['pending_requests'] ?? 0), 'meta' => 'Review', 'icon' => 'clipboard-list', 'tone' => 'cyan', 'page' => 'requests'),
            array('label' => 'Count sessions', 'count' => $counts, 'meta' => 'Physical count', 'icon' => 'clipboard-check', 'tone' => 'blue', 'page' => 'physical-stock-count'),
            array('label' => 'Low stock risk', 'count' => $stockAlerts, 'meta' => 'Planning', 'icon' => 'alert-triangle', 'tone' => 'red', 'page' => 'low-stock'),
        );
    }

    protected function getRecentActivity(string $brandId, $branchId): array
    {
        $items = array();

        if ($this->hasTable($this->inventoryDb, 'inventory_audit_logs')) {
            try {
                $builder = $this->inventoryDb->table('inventory_audit_logs')
                    ->select('id, user_id, action_key, record_table, record_id, created_at')
                    ->where('brand_id', $brandId)
                    ->orderBy('created_at', 'DESC')
                    ->limit(8);
                $builder->where('branch_id', \App\Services\ERP\FactorBranchId::normalize($branchId));
                $rows = $builder->get()->getResultArray();
                foreach ($rows as $row) {
                    $action = $this->label((string) ($row['action_key'] ?? 'inventory activity'));
                    $items[] = array(
                        'who' => $this->userLabel((int) ($row['user_id'] ?? 0)),
                        'action' => $action,
                        'at' => $this->timeAgo((string) ($row['created_at'] ?? '')),
                        'icon' => $this->activityIcon((string) ($row['action_key'] ?? '')),
                        'tone' => $this->activityTone((string) ($row['action_key'] ?? '')),
                        'title' => $action,
                        'subtitle' => (string) ($row['record_table'] ?? 'Inventory') . ' #' . (string) ($row['record_id'] ?? ''),
                    );
                }
            } catch (\Throwable $e) {
                // Continue to ledger fallback.
            }
        }

        if (count($items) < 6 && $this->hasTable($this->inventoryDb, 'inventory_stock_ledger')) {
            try {
                $rows = $this->inventoryDb->table('inventory_stock_ledger l')
                    ->select('l.movement_type, l.quantity_in, l.quantity_out, l.created_by_user_id, l.created_at, i.item_name')
                    ->join('inventory_items i', 'i.id = l.item_id', 'left')
                    ->where('l.brand_id', $brandId)
                    ->orderBy('l.created_at', 'DESC')
                    ->limit(6 - count($items))
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $movementType = (string) ($row['movement_type'] ?? 'movement');
                    $qty = (float) ($row['quantity_in'] ?? 0) > 0 ? (float) $row['quantity_in'] : (float) ($row['quantity_out'] ?? 0);
                    $items[] = array(
                        'who' => $this->userLabel((int) ($row['created_by_user_id'] ?? 0)),
                        'action' => $this->label($movementType) . ' posted for ' . $this->formatQty($qty) . ' ' . (string) ($row['item_name'] ?? 'item'),
                        'at' => $this->timeAgo((string) ($row['created_at'] ?? '')),
                        'icon' => $this->approvalIcon($movementType),
                        'tone' => $this->approvalTone($movementType),
                        'title' => $this->label($movementType),
                        'subtitle' => (string) ($row['item_name'] ?? 'Inventory item'),
                    );
                }
            } catch (\Throwable $e) {
                // Ignore.
            }
        }

        return $items;
    }

    protected function getQuickActions(array $permissions, string $variant): array
    {
        $actions = array();
        $candidates = array(
            array('label' => 'Create Request', 'page' => 'requests', 'icon' => 'clipboard-list', 'tone' => 'blue', 'perm' => array('inventory.*', 'inventory.requests.create', 'inventory.requests.view')),
            array('label' => 'Stock In', 'page' => 'stock-in', 'icon' => 'arrow-down-to-line', 'tone' => 'emerald', 'perm' => array('inventory.*', 'inventory.stock_in.create', 'inventory.stock.stock_in')),
            array('label' => 'Stock Out', 'page' => 'stock-out', 'icon' => 'arrow-up-from-line', 'tone' => 'red', 'perm' => array('inventory.*', 'inventory.stock_out.create', 'inventory.stock.stock_out')),
            array('label' => 'Transfer', 'page' => 'stock-transfer', 'icon' => 'repeat-2', 'tone' => 'orange', 'perm' => array('inventory.*', 'inventory.transfer.create', 'inventory.stock.transfer')),
            array('label' => 'Reports', 'page' => 'stock-summary', 'icon' => 'bar-chart-3', 'tone' => 'cyan', 'perm' => array('inventory.*', 'inventory.reports.view')),
            array('label' => 'Users & Roles', 'page' => 'roles-permissions', 'icon' => 'users-round', 'tone' => 'violet', 'perm' => array('inventory.*', 'inventory.access_control.manage')),
        );

        foreach ($candidates as $candidate) {
            if ($this->can($permissions, $candidate['perm'])) {
                unset($candidate['perm']);
                $actions[] = $candidate;
            }
        }

        if (empty($actions)) {
            $actions[] = array('label' => 'View Requests', 'page' => 'requests', 'icon' => 'clipboard-list', 'tone' => 'blue');
        }

        return array_slice($actions, 0, 6);
    }

    protected function visibleSections(array $permissions, string $variant): array
    {
        $sections = array('kpis', 'movement', 'tasks', 'activity');
        if ($this->can($permissions, array('inventory.*', 'inventory.requests.approve', 'inventory.transfer.approve', 'inventory.adjustment.approve'))) {
            $sections[] = 'approvals';
        }
        if ($this->can($permissions, array('inventory.*', 'inventory.stock.view', 'inventory.reports.view'))) {
            $sections[] = 'warehouse_pulse';
        }
        if ($this->can($permissions, array('inventory.*', 'inventory.requests.create', 'inventory.stock_in.create', 'inventory.stock.stock_in', 'inventory.stock_out.create', 'inventory.stock.stock_out', 'inventory.reports.view'))) {
            $sections[] = 'quick_actions';
        }
        return array_values(array_unique($sections));
    }

    protected function buildKpis(string $variant, array $stock, array $low, array $requests, int $approvalCount, array $tasks, array $permissions = array()): array
    {
        if ($this->can($permissions, array('inventory.*', 'inventory.stock.view'))) {
            return array(
                array('label' => 'Total Products', 'value' => number_format((int) $stock['active_skus']), 'hint' => 'Items with stock on hand', 'icon' => 'package', 'tone' => 'purple'),
                array('label' => 'Inventory Value', 'value' => '₹' . number_format((float) $stock['total_value'], 2), 'hint' => (int) $stock['warehouse_count'] . ' warehouses', 'icon' => 'warehouse', 'tone' => 'blue'),
                array('label' => 'Low-Stock Items', 'value' => number_format((int) $low['low_count']), 'hint' => ((int) $low['critical_count'] + (int) $low['out_of_stock_count']) . ' critical / out', 'icon' => 'triangle-alert', 'tone' => 'amber'),
                array('label' => 'Pending Actions', 'value' => number_format($approvalCount), 'hint' => $this->pendingHint($permissions), 'icon' => 'clipboard-check', 'tone' => 'violet'),
            );
        }

        return array(
            array('label' => 'My Requests', 'value' => number_format((int) ($requests['my_requests'] ?? 0)), 'hint' => 'Created by you', 'icon' => 'clipboard-list', 'tone' => 'blue'),
            array('label' => 'Open Requests', 'value' => number_format((int) ($requests['open_requests'] ?? 0)), 'hint' => 'Still in progress', 'icon' => 'clipboard-check', 'tone' => 'violet'),
            array('label' => 'Pending Review', 'value' => number_format((int) ($requests['pending_requests'] ?? 0)), 'hint' => 'Awaiting a decision', 'icon' => 'shield-check', 'tone' => 'amber'),
            array('label' => 'Urgent Requests', 'value' => number_format((int) ($requests['urgent_requests'] ?? 0)), 'hint' => 'High priority', 'icon' => 'triangle-alert', 'tone' => 'red'),
        );
    }

    protected function buildAlerts(array $low, array $requests, int $approvalCount, array $stock): array
    {
        $alerts = array();
        if (($low['critical_count'] + $low['out_of_stock_count']) > 0) {
            $alerts[] = array('tone' => 'red', 'title' => 'Critical stock pressure', 'message' => $low['critical_count'] . ' critical and ' . $low['out_of_stock_count'] . ' out-of-stock items need action.');
        }
        if ($approvalCount > 0) {
            $alerts[] = array('tone' => 'amber', 'title' => 'Approval queue pending', 'message' => $approvalCount . ' document(s) require review.');
        }
        if ($stock['available_quantity'] < $stock['reserved_quantity'] && $stock['reserved_quantity'] > 0) {
            $alerts[] = array('tone' => 'blue', 'title' => 'Reservation pressure', 'message' => 'Reserved quantity is higher than available stock in the selected scope.');
        }
        return $alerts;
    }

    protected function countTableRows(string $table, string $brandId, $branchId, string $statusColumn, array $statuses): int
    {
        if (!$this->hasTable($this->inventoryDb, $table) || !$this->hasColumn($this->inventoryDb, $table, $statusColumn)) {
            return 0;
        }
        try {
            $builder = $this->inventoryDb->table($table)
                ->select('COUNT(*) AS total', false)
                ->where('brand_id', $brandId)
                ->whereIn($statusColumn, $statuses);
            if ($this->hasColumn($this->inventoryDb, $table, 'branch_id')) {
                $builder->where('branch_id', \App\Services\ERP\FactorBranchId::normalize($branchId));
            }
            $row = $builder->get()->getRowArray();
            return (int) ($row['total'] ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function findTaskCount(array $tasks, string $needle): int
    {
        $needle = strtolower($needle);
        foreach ($tasks as $task) {
            $label = strtolower((string) ($task['label'] ?? '') . ' ' . (string) ($task['meta'] ?? ''));
            if (strpos($label, $needle) !== false) {
                return (int) ($task['count'] ?? 0);
            }
        }
        return 0;
    }

    protected function roleLabel(array $context, array $access): string
    {
        $roles = isset($context['roles']) && is_array($context['roles']) ? $context['roles'] : array();
        $catalog = new \App\Services\Inventory\InventoryOperationalRoleCatalog();
        $primary = $catalog->primaryRole($roles);
        if (is_array($primary) && !empty($primary['label'])) {
            return (string) $primary['label'];
        }
        $level = strtolower((string) ($context['access_level'] ?? ($access['access_level'] ?? '')));
        $labels = array(
            'owner' => 'Inventory Owner',
            'admin' => 'Admin',
            'manager' => 'Warehouse Manager',
            'operator' => 'Operator',
            'viewer' => 'Viewer',
            'restricted' => 'Viewer',
        );
        if (isset($labels[$level])) {
            return $labels[$level];
        }
        return (string) ($access['role_name'] ?? 'Inventory User');
    }

    protected function pendingActionCount(array $permissions, array $requests, int $approvalCount, string $brandId, $branchId): int
    {
        if ($this->can($permissions, array('inventory.*', 'inventory.requests.approve', 'inventory.stock.approve_adjustment', 'inventory.stock.approve_transfer'))) {
            return $approvalCount + (int) ($requests['pending_requests'] ?? 0);
        }
        if ($this->can($permissions, array('inventory.requests.create')) && !$this->can($permissions, array('inventory.stock.view', 'inventory.requests.issue'))) {
            return (int) ($requests['my_requests'] ?? 0);
        }
        $count = (int) ($requests['open_requests'] ?? 0);
        if ($this->can($permissions, array('inventory.*', 'inventory.stock.count'))) {
            $count += $this->countTableRows('inventory_physical_counts', $brandId, $branchId, 'count_status', array('draft', 'in_progress'));
        }
        return $count;
    }

    protected function pendingHint(array $permissions): string
    {
        if ($this->can($permissions, array('inventory.*', 'inventory.requests.approve'))) {
            return 'Approvals and reviews';
        }
        if ($this->can($permissions, array('inventory.requests.create')) && !$this->can($permissions, array('inventory.stock.view'))) {
            return 'Your open requests';
        }
        return 'Open work on this branch';
    }

    protected function headerActions(array $permissions): array
    {
        $actions = array();
        if ($this->can($permissions, array('inventory.*', 'inventory.masters.manage', 'inventory.masters.items.manage'))) {
            $actions[] = array('label' => 'Add Product', 'page' => 'item-masters', 'icon' => 'plus', 'primary' => true);
        }
        if ($this->can($permissions, array('inventory.*', 'inventory.stock.stock_in'))) {
            $actions[] = array('label' => 'Receive Stock', 'page' => 'stock-in', 'icon' => 'package-plus', 'primary' => false);
        }
        if ($this->can($permissions, array('inventory.*', 'inventory.stock.stock_out'))) {
            $actions[] = array('label' => 'Issue Stock', 'page' => 'stock-out', 'icon' => 'package-minus', 'primary' => false);
        }
        if ($this->can($permissions, array('inventory.*', 'inventory.reports.view'))) {
            $actions[] = array('label' => 'View Reports', 'page' => 'stock-summary-report', 'icon' => 'chart-column', 'primary' => false);
        }
        if (!$actions && $this->can($permissions, array('inventory.*', 'inventory.requests.create', 'inventory.requests.view'))) {
            $actions[] = array('label' => 'Requests', 'page' => 'requests', 'icon' => 'clipboard-list', 'primary' => true);
        }
        return $actions;
    }

    protected function quickReports(array $permissions): array
    {
        if (!$this->can($permissions, array('inventory.*', 'inventory.reports.view', 'inventory.reports.valuation'))) {
            return array();
        }
        $reports = array();
        if ($this->can($permissions, array('inventory.*', 'inventory.reports.view'))) {
            $reports[] = array('label' => 'Current Stock Report', 'page' => 'warehouse-stock-report', 'icon' => 'warehouse');
            $reports[] = array('label' => 'Stock Movement Report', 'page' => 'item-movement-report', 'icon' => 'arrow-left-right');
            $reports[] = array('label' => 'Low Stock Report', 'page' => 'low-stock-report', 'icon' => 'triangle-alert');
        }
        if ($this->can($permissions, array('inventory.*', 'inventory.reports.valuation'))) {
            $reports[] = array('label' => 'Inventory Valuation Report', 'page' => 'valuation-report', 'icon' => 'badge-indian-rupee');
        }
        return $reports;
    }

    protected function workLinks(array $permissions): array
    {
        $links = array();
        $candidates = array(
            array('label' => 'Inwards', 'page' => 'inwards', 'icon' => 'package-plus', 'perm' => array('inventory.inwards.view')),
            array('label' => 'Outwards', 'page' => 'outwards', 'icon' => 'package-minus', 'perm' => array('inventory.outwards.view')),
            array('label' => 'Current Stock', 'page' => 'warehouse-stock', 'icon' => 'warehouse', 'perm' => array('inventory.stock.view')),
            array('label' => 'Requests', 'page' => 'requests', 'icon' => 'clipboard-list', 'perm' => array('inventory.requests.view', 'inventory.requests.create')),
            array('label' => 'Codes & Labels', 'page' => 'codes-labels', 'icon' => 'barcode', 'perm' => array('inventory.identifier.view', 'inventory.identifier.manage')),
        );
        foreach ($candidates as $candidate) {
            if ($this->can($permissions, $candidate['perm'])) {
                unset($candidate['perm']);
                $links[] = $candidate;
            }
        }
        return array_slice($links, 0, 4);
    }

    protected function getItemHealth(string $brandId, $branchId): array
    {
        $empty = array('in_stock' => 0, 'healthy' => 0, 'low' => 0, 'out' => 0, 'total' => 0);
        if (!$this->hasTable($this->inventoryDb, 'inventory_stock_balances') || !$this->hasTable($this->inventoryDb, 'inventory_items')) {
            return $empty;
        }
        try {
            $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
            $row = $this->inventoryDb->query(
                "SELECT
                    SUM(CASE WHEN available_qty > 0 THEN 1 ELSE 0 END) AS in_stock,
                    SUM(CASE WHEN available_qty > 0 AND (reorder_level <= 0 OR available_qty > reorder_level) THEN 1 ELSE 0 END) AS healthy,
                    SUM(CASE WHEN available_qty > 0 AND reorder_level > 0 AND available_qty <= reorder_level THEN 1 ELSE 0 END) AS low_count,
                    SUM(CASE WHEN available_qty <= 0 THEN 1 ELSE 0 END) AS out_count,
                    COUNT(*) AS total_count
                FROM (
                    SELECT sb.item_id, SUM(sb.available_quantity) AS available_qty, COALESCE(MAX(i.reorder_level), 0) AS reorder_level
                    FROM inventory_stock_balances sb
                    INNER JOIN inventory_items i ON i.id = sb.item_id
                    WHERE sb.brand_id = ? AND sb.branch_id = ? AND sb.status = 'active'
                    GROUP BY sb.item_id
                ) x",
                array($brandId, $branchId)
            )->getRowArray();
            $healthy = (int) ($row['healthy'] ?? 0);
            $low = (int) ($row['low_count'] ?? 0);
            $out = (int) ($row['out_count'] ?? 0);
            return array(
                'in_stock' => (int) ($row['in_stock'] ?? 0),
                'healthy' => $healthy,
                'low' => $low,
                'out' => $out,
                'total' => $healthy + $low + $out,
            );
        } catch (\Throwable $e) {
            return $empty;
        }
    }

    protected function getCategoryMix(string $brandId, $branchId): array
    {
        if (!$this->hasTable($this->inventoryDb, 'inventory_stock_balances') || !$this->hasTable($this->inventoryDb, 'inventory_items')) {
            return array();
        }
        try {
            $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
            $rows = $this->inventoryDb->query(
                "SELECT COALESCE(NULLIF(c.category_name, ''), 'Uncategorised') AS category_name, COUNT(DISTINCT sb.item_id) AS item_count
                FROM inventory_stock_balances sb
                INNER JOIN inventory_items i ON i.id = sb.item_id
                LEFT JOIN inventory_categories c ON c.id = i.category_id
                WHERE sb.brand_id = ? AND sb.branch_id = ? AND sb.status = 'active' AND sb.quantity_on_hand > 0
                GROUP BY COALESCE(NULLIF(c.category_name, ''), 'Uncategorised')
                ORDER BY item_count DESC
                LIMIT 4",
                array($brandId, $branchId)
            )->getResultArray();
            $items = array();
            foreach ($rows as $row) {
                $items[] = array(
                    'name' => (string) ($row['category_name'] ?? 'Uncategorised'),
                    'count' => (int) ($row['item_count'] ?? 0),
                );
            }
            return $items;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function getLedgerActivity(string $brandId, $branchId): array
    {
        if (!$this->hasTable($this->inventoryDb, 'inventory_stock_ledger')) {
            return array();
        }
        try {
            $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
            $rows = $this->inventoryDb->query(
                "SELECT l.movement_date, l.movement_type, l.quantity_in, l.quantity_out, l.created_by_user_id,
                    i.item_name, i.item_code, w.warehouse_name, loc.location_name, sv.voucher_no
                FROM inventory_stock_ledger l
                LEFT JOIN inventory_items i ON i.id = l.item_id
                LEFT JOIN inventory_warehouses w ON w.id = l.warehouse_id
                LEFT JOIN inventory_warehouse_locations loc ON loc.id = l.location_id
                LEFT JOIN inventory_stock_vouchers sv ON sv.id = l.voucher_id
                WHERE l.brand_id = ? AND l.branch_id = ?
                ORDER BY l.movement_date DESC, l.id DESC
                LIMIT 8",
                array($brandId, $branchId)
            )->getResultArray();
            $items = array();
            foreach ($rows as $row) {
                $qtyIn = (float) ($row['quantity_in'] ?? 0);
                $qtyOut = (float) ($row['quantity_out'] ?? 0);
                $inbound = $qtyIn > 0 && $qtyOut <= 0;
                $when = strtotime((string) ($row['movement_date'] ?? ''));
                $place = trim((string) ($row['warehouse_name'] ?? ''));
                $bin = trim((string) ($row['location_name'] ?? ''));
                if ($bin !== '') {
                    $place = $place === '' ? $bin : $place . ' · ' . $bin;
                }
                $items[] = array(
                    'when' => $when ? date('Y-m-d H:i:s', $when) : '',
                    'reference' => (string) (($row['voucher_no'] ?? '') !== '' ? $row['voucher_no'] : $this->label((string) ($row['movement_type'] ?? 'movement'))),
                    'type' => $inbound ? 'Stock In' : ($qtyOut > 0 ? 'Stock Out' : $this->label((string) ($row['movement_type'] ?? 'Movement'))),
                    'direction' => $inbound ? 'in' : 'out',
                    'item' => (string) ($row['item_name'] ?? 'Item'),
                    'code' => (string) ($row['item_code'] ?? ''),
                    'quantity' => ($inbound ? '+' : '-') . $this->formatQty($inbound ? $qtyIn : max($qtyOut, $qtyIn)),
                    'place' => $place !== '' ? $place : 'Warehouse',
                    'user' => $this->userLabel((int) ($row['created_by_user_id'] ?? 0)),
                );
            }
            return $items;
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function can(array $permissions, array $needles): bool
    {
        if (in_array('inventory.*', $permissions, true)) {
            return true;
        }
        foreach ($needles as $needle) {
            if (in_array($needle, $permissions, true)) {
                return true;
            }
        }
        return false;
    }

    protected function approvalIcon(string $type): string
    {
        $type = strtolower($type);
        if (strpos($type, 'out') !== false) {
            return 'arrow-up-from-line';
        }
        if (strpos($type, 'in') !== false || strpos($type, 'opening') !== false) {
            return 'arrow-down-to-line';
        }
        if (strpos($type, 'transfer') !== false) {
            return 'repeat-2';
        }
        if (strpos($type, 'adjust') !== false) {
            return 'sliders-horizontal';
        }
        return 'clipboard-list';
    }

    protected function approvalTone(string $type): string
    {
        $type = strtolower($type);
        if (strpos($type, 'out') !== false || strpos($type, 'adjustment_out') !== false) {
            return 'red';
        }
        if (strpos($type, 'in') !== false || strpos($type, 'opening') !== false) {
            return 'emerald';
        }
        if (strpos($type, 'transfer') !== false) {
            return 'orange';
        }
        if (strpos($type, 'adjust') !== false) {
            return 'amber';
        }
        return 'blue';
    }

    protected function activityIcon(string $action): string
    {
        $action = strtolower($action);
        if (strpos($action, 'stock_in') !== false || strpos($action, 'opening') !== false) {
            return 'arrow-down-to-line';
        }
        if (strpos($action, 'stock_out') !== false) {
            return 'arrow-up-from-line';
        }
        if (strpos($action, 'transfer') !== false) {
            return 'repeat-2';
        }
        if (strpos($action, 'setting') !== false || strpos($action, 'approval') !== false) {
            return 'settings-2';
        }
        return 'activity';
    }

    protected function activityTone(string $action): string
    {
        $action = strtolower($action);
        if (strpos($action, 'stock_in') !== false || strpos($action, 'opening') !== false) {
            return 'emerald';
        }
        if (strpos($action, 'stock_out') !== false) {
            return 'red';
        }
        if (strpos($action, 'transfer') !== false) {
            return 'orange';
        }
        if (strpos($action, 'setting') !== false || strpos($action, 'approval') !== false) {
            return 'violet';
        }
        return 'blue';
    }

    protected function userLabel(int $userId): string
    {
        if ($userId <= 0) {
            return $userId > 0 ? 'User #' . $userId : 'System';
        }
        try {
            $schema = \App\Services\ERP\FactorSchema::name();
            $row = $this->erpDb->query(
                "SELECT first_name, last_name, email FROM `{$schema}`.users WHERE id = ? LIMIT 1",
                array($userId)
            )->getRowArray();
            if (!$row) {
                return 'User #' . $userId;
            }
            $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
            if ($name === '') {
                $name = (string) ($row['email'] ?? 'User #' . $userId);
            }
            return $name;
        } catch (\Throwable $e) {
            return 'User #' . $userId;
        }
    }

    protected function label(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return 'N/A';
        }
        $value = str_replace(array('.', '_', '-'), ' ', $value);
        return ucwords($value);
    }

    protected function formatCurrency(float $value): string
    {
        $abs = abs($value);
        if ($abs >= 10000000) {
            return '₹ ' . number_format($value / 10000000, 2) . ' Cr';
        }
        if ($abs >= 100000) {
            return '₹ ' . number_format($value / 100000, 2) . ' L';
        }
        return '₹ ' . number_format($value, 0);
    }

    protected function formatQty(float $value): string
    {
        if (abs($value) >= 100000) {
            return number_format($value / 100000, 2) . 'L';
        }
        if (abs($value) >= 1000) {
            return number_format($value, 0);
        }
        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    }

    protected function safeDate(string $date): string
    {
        $ts = strtotime($date);
        if (!$ts) {
            return 'N/A';
        }
        return date('d M Y', $ts);
    }

    protected function timeAgo(string $dateTime): string
    {
        $ts = strtotime($dateTime);
        if (!$ts) {
            return 'Just now';
        }
        $diff = time() - $ts;
        if ($diff < 60) {
            return 'Just now';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' min ago';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' h ago';
        }
        return date('d M Y', $ts);
    }

    protected function scopeBrand(array $context): string
    {
        $raw = '';
        if (isset($context['canonical_brand_id']) && trim((string) $context['canonical_brand_id']) !== '') {
            $raw = $context['canonical_brand_id'];
        } elseif (isset($context['brand_id'])) {
            $raw = $context['brand_id'];
        }
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($raw);
    }

    protected function brandMissing($brandId): bool
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId) === '';
    }

    protected function erpBrandId($brandId): string
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId);
    }

    protected function contextInt(array $context, string $key, int $default = 0): int
    {
        return isset($context[$key]) ? (int) $context[$key] : $default;
    }

    protected function hasTable($db, string $table): bool
    {
        try {
            return method_exists($db, 'tableExists') ? (bool) $db->tableExists($table) : false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function hasColumn($db, string $table, string $column): bool
    {
        try {
            return method_exists($db, 'fieldExists') ? (bool) $db->fieldExists($column, $table) : true;
        } catch (\Throwable $e) {
            return true;
        }
    }

    protected function resolveInventoryConnection()
    {
        foreach (array('default', 'inventory', 'inventory_db') as $group) {
            try {
                $db = Database::connect($group);
                if ($this->isValidInventoryConnection($db)) {
                    return $db;
                }
            } catch (\Throwable $e) {
                // Try next configured group.
            }
        }

        try {
            $config = config('Database');
            $defaultGroup = isset($config->defaultGroup) ? $config->defaultGroup : 'default';
            $base = isset($config->{$defaultGroup}) ? $config->{$defaultGroup} : null;
            if (is_array($base)) {
                $base['database'] = 'inventory_db';
                $db = Database::connect($base);
                if ($this->isValidInventoryConnection($db)) {
                    return $db;
                }
            }
        } catch (\Throwable $e) {
            // Fall through.
        }

        return Database::connect();
    }

    protected function resolveErpConnection()
    {
        foreach (array('erp_db', 'erp', 'core', 'default') as $group) {
            try {
                $db = Database::connect($group);
                if ($this->isValidErpConnection($db)) {
                    return $db;
                }
            } catch (\Throwable $e) {
                // Try next configured group.
            }
        }

        try {
            $config = config('Database');
            $defaultGroup = isset($config->defaultGroup) ? $config->defaultGroup : 'default';
            $base = isset($config->{$defaultGroup}) ? $config->{$defaultGroup} : null;
            if (is_array($base)) {
                $base['database'] = 'erp_db';
                $db = Database::connect($base);
                if ($this->isValidErpConnection($db)) {
                    return $db;
                }
            }
        } catch (\Throwable $e) {
            // Fall through.
        }

        return Database::connect();
    }

    protected function isValidInventoryConnection($db): bool
    {
        return $this->hasTable($db, 'inventory_stock_balances') || $this->hasTable($db, 'inventory_items');
    }

    protected function isValidErpConnection($db): bool
    {
        // Factor identity is sufficient; erp_users is not required.
        try {
            $schema = \App\Services\ERP\FactorSchema::name();
            $row = $db->query("SELECT 1 AS ok FROM `{$schema}`.users LIMIT 1")->getRowArray();
            if (is_array($row)) {
                return true;
            }
        } catch (\Throwable $e) {
            // Fall through to operational ERP tables.
        }
        return $this->hasTable($db, 'erp_requests')
            || $this->hasTable($db, 'erp_permissions')
            || $this->hasTable($db, 'erp_audit_logs');
    }
}
