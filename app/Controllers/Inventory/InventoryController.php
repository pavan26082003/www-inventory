<?php

namespace App\Controllers\Inventory;

/**
 * InventoryController
 *
 * Main page controller for Inventory module shell and JS-injected pages.
 * PHP 7.4.33 compatible.
 */
class InventoryController extends InventoryBaseController
{
    public function index()
    {
        $activePage = $this->normalizeInventoryPageKey($this->request->getGet('page') ?: $this->inventoryDefaultPage);

        $context = $this->getInventoryContext();
        $roles=(array)($context['roles']??array());
        $recoveryOnly=!empty($roles)&&!array_diff($roles,array('inventory_recovery_operator'));
        if ($recoveryOnly && $this->request->getGet('page') && $activePage === 'dashboard') {
            $query=$this->request->getGet()?:array(); $query['page']='damage-register';
            return redirect()->to(site_url('inventory').'?'.http_build_query($query));
        }
        if ($recoveryOnly && $this->request->getGet('page') && !in_array($activePage,array('damage-register','damage-detail','profile','my-profile'),true)) {
            return $this->inventoryHtmlError('You do not have permission to open this Inventory page.',403);
        }
        if (!$this->isInventoryPageAllowed($activePage) || !$this->canOpenInventoryPage($activePage)) {
            if ($this->request->getGet('page') && \App\Services\Inventory\InventoryLogisticsAccess::operationalOnly((array) ($context['roles'] ?? array()))) {
                if ($activePage !== 'dashboard') {
                    return $this->inventoryHtmlError('You do not have permission to open this Inventory page.', 403);
                }
                $query = $this->request->getGet() ?: array();
                $query['page'] = \App\Services\Inventory\InventoryLogisticsAccess::gateOnly($context) ? 'logistics-passes' : 'logistics-challans';
                return redirect()->to(site_url('inventory') . '?' . http_build_query($query));
            }
            if ($this->request->getGet('page') && strpos($activePage, 'damage-') === 0) {
                return $this->inventoryHtmlError('You do not have permission to open this Damage & Recovery page.', 403);
            }
            if ($this->request->getGet('page') && strpos($activePage, 'logistics-') === 0) {
                return $this->inventoryHtmlError('You do not have permission to open this Logistics page.', 403);
            }
            $activePage = $this->inventoryDefaultPage;
        }
        if ($activePage === 'dashboard' && !$this->hasInventoryPermission(array('inventory.dashboard.view'))) {
            if (\App\Services\Inventory\InventoryLogisticsAccess::gateOnly($context)) { $activePage = 'logistics-passes'; }
            elseif (\App\Services\Inventory\InventoryLogisticsAccess::allows($context, 'prepare')) { $activePage = 'logistics-challans'; }
            elseif ($this->hasInventoryPermission(array('inventory.recovery.repair','inventory.qc.inspect'))) { $activePage = 'damage-register'; }
        }

        return $this->renderInventoryShell(
            $this->getInventoryBaseViewData(array(
                'active_page' => $activePage,
                'inventory_context' => $this->getInventoryContext(),
            ))
        );
    }

    /**
     * Direct Logistics URLs land on the shell with the matching page key.
     * Record ids stay in the query so refresh and browser history keep them.
     */
    public function openFromPath($section = '', $extra = '')
    {
        $path = trim((string) $this->request->getUri()->getPath(), '/');
        $page = 'logistics-overview';
        $query = array();
        $section = strtolower(trim((string) $section));
        $extra = strtolower(trim((string) $extra));
        if ($section === '' || $section === 'overview') {
            $page = 'logistics-overview';
        } elseif ($section === 'challans' && $extra === 'new') {
            $page = 'logistics-challan-new';
        } elseif ($section === 'challans' && ctype_digit($extra)) {
            $page = 'logistics-challan';
            $query['challan_id'] = (int) $extra;
        } elseif ($section === 'challans') {
            $page = 'logistics-challans';
        } elseif ($section === 'passes' && ctype_digit($extra)) {
            $page = 'logistics-pass';
            $query['pass_id'] = (int) $extra;
        } elseif ($section === 'passes') {
            $page = 'logistics-passes';
        } elseif ($section === 'returns' && ctype_digit($extra)) {
            $page = 'logistics-return';
            $query['challan_id'] = (int) $extra;
        } elseif ($section === 'returns') {
            $page = 'logistics-returns';
        }
        $query['page'] = $page;
        $brand = trim((string) $this->request->getGet('brand_id'));
        $branch = trim((string) $this->request->getGet('branch_id'));
        if ($brand !== '') {
            $query['brand_id'] = $brand;
        }
        if ($branch !== '') {
            $query['branch_id'] = $branch;
        }
        return redirect()->to(site_url('inventory') . '?' . http_build_query($query));
    }

    public function warehouseSetupRedirect()
    {
        return redirect()->to(site_url('inventory') . '?page=warehouse-setup');
    }

    public function itemLookupRedirect()
    {
        return redirect()->to(site_url('inventory') . '?page=item-masters');
    }

    public function page($page = 'dashboard')
    {
        $page = $this->normalizeInventoryPageKey($page);

        if (!$this->isInventoryPageAllowed($page)) {
            return $this->inventoryHtmlError('Inventory page not found: ' . $page, 404);
        }

        if (!$this->canOpenInventoryPage($page)) {
            return $this->inventoryHtmlError('You do not have permission to open this Inventory page.', 403);
        }

        $data = $this->getInventoryBaseViewData(array(
            'active_page' => $page,
            'inventory_context' => $this->getInventoryContext(),
        ));

        return $this->renderInventoryPartial($page, $data);
    }

    protected function canOpenInventoryPage(string $page): bool
    {
        $context = $this->getInventoryContext();
        $roles=(array)($context['roles']??array());
        if (!empty($roles)&&!array_diff($roles,array('inventory_recovery_operator'))&&!in_array($page,array('damage-register','damage-detail','profile','my-profile'),true)) return false;
        if (\App\Services\Inventory\InventoryLogisticsAccess::operationalOnly((array) ($context['roles'] ?? array()))) {
            if (strpos($page, 'logistics-') !== 0 && !in_array($page, array('profile','my-profile'), true)) { return false; }
        }
        $masters = array('inventory.*', 'inventory.masters.manage', 'inventory.masters.items.manage');
        $warehouses = array('inventory.*', 'inventory.masters.manage', 'inventory.warehouse_location.manage');
        $planning = array('inventory.*', 'inventory.planning.view', 'inventory.planning.manage_rules', 'inventory.planning.send_suggestion');
        $reports = array('inventory.*', 'inventory.reports.view');
        $rules = array(
            'item-masters' => $masters,
            'categories' => $masters,
            'units' => $masters,
            'items' => $masters,
            'attributes' => $masters,
            'item-templates' => $masters,
            'product-families' => $masters,
            'item-import' => $masters,
            'opening-stock' => $masters,
            'warehouse-setup' => $warehouses,
            'storage-profiles' => array('inventory.*', 'inventory.storage_profile.manage', 'inventory.masters.manage'),
            'boms' => array('inventory.*', 'inventory.bom_readiness.manage', 'inventory.masters.manage'),
            'codes-labels' => array('inventory.*', 'inventory.identifier.view', 'inventory.identifier.manage'),
            'inwards' => array('inventory.*', 'inventory.inwards.view'),
            'stock-control' => array('inventory.*', 'inventory.stock.view'),
            'warehouse-stock' => array('inventory.*', 'inventory.stock.view'),
            'stock-ledger' => array('inventory.*', 'inventory.stock.view'),
            'stock-in' => array('inventory.*', 'inventory.stock.stock_in'),
            'stock-out' => array('inventory.*', 'inventory.stock.stock_out'),
            'stock-transfer' => array('inventory.*', 'inventory.stock.transfer'),
            'stock-adjustment' => array('inventory.*', 'inventory.stock.adjust'),
            'physical-stock-count' => array('inventory.*', 'inventory.stock.count'),
            'damage-overview' => array('inventory.*','inventory.stock.approve_adjustment','inventory.qc.inspect','inventory.recovery.repair'),
            'damage-detail' => array('inventory.*','inventory.stock.approve_adjustment','inventory.qc.inspect','inventory.recovery.repair'),
            'damage-register' => array('inventory.*','inventory.stock.approve_adjustment','inventory.qc.inspect','inventory.recovery.repair'),
            'damage-repair' => array('inventory.*','inventory.stock.approve_adjustment','inventory.qc.inspect','inventory.recovery.repair'),
            'damage-writeoffs' => array('inventory.*','inventory.stock.approve_adjustment'),
            'stock-audit' => array('inventory.*', 'inventory.stock.count'),
            'low-stock' => $planning,
            'no-movement' => $planning,
            'reorder-rules' => array('inventory.*', 'inventory.planning.manage_rules'),
            'purchase-suggestions' => array('inventory.*', 'inventory.planning.send_suggestion', 'inventory.planning.manage_rules'),
            'requests' => array('inventory.*', 'inventory.requests.view', 'inventory.requests.create'),
            'outwards' => array('inventory.*', 'inventory.outwards.view'),
            'logistics-overview' => \App\Services\Inventory\InventoryLogisticsAccess::keys('overview'),
            'logistics-challans' => \App\Services\Inventory\InventoryLogisticsAccess::keys('challans'),
            'logistics-challan-new' => \App\Services\Inventory\InventoryLogisticsAccess::keys('prepare'),
            'logistics-challan' => \App\Services\Inventory\InventoryLogisticsAccess::keys('challans'),
            'logistics-passes' => \App\Services\Inventory\InventoryLogisticsAccess::keys('passes'),
            'logistics-pass' => \App\Services\Inventory\InventoryLogisticsAccess::keys('passes'),
            'logistics-return' => \App\Services\Inventory\InventoryLogisticsAccess::keys('returns'),
            'logistics-handovers' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-handover-new' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-handover' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-deliveries' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-delivery-new' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-delivery' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-custody' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-custody-detail' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-returns' => \App\Services\Inventory\InventoryLogisticsAccess::keys('returns'),
            'logistics-history' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'logistics-history-detail' => array('inventory.*', 'inventory.logistics.view', 'inventory.logistics.dispatch', 'inventory.logistics.handover', 'inventory.logistics.acknowledge', 'inventory.tracking.view'),
            'stock-summary' => $reports,
            'stock-ledger-report' => $reports,
            'warehouse-stock-report' => $reports,
            'item-movement' => $reports,
            'low-stock-report' => $reports,
            'transfer-report' => $reports,
            'adjustment-report' => $reports,
            'valuation-report' => array('inventory.*', 'inventory.reports.valuation'),
            'numbering-rules' => array('inventory.*', 'inventory.settings.manage'),
            'approval-rules' => array('inventory.*', 'inventory.settings.manage'),
            'valuation-method' => array('inventory.*', 'inventory.settings.manage'),
            'employees' => array('inventory.*', 'inventory.access_control.manage'),
            'roles-permissions' => array('inventory.*', 'inventory.access_control.manage'),
        );

        if (!isset($rules[$page])) {
            return true;
        }

        return $this->hasInventoryPermission($rules[$page]);
    }
}
