<?php

namespace App\Controllers\Inventory;

use App\Controllers\Security_Controller;
use App\Models\ERP\ERPBaseModel;
use Config\Database;
use Config\InventoryModule as InventoryModuleConfig;

/**
 * InventoryBaseController
 *
 * Base controller for Inventory & Warehouse Management module.
 * PHP 7.4.33 compatible.
 *
 * This version keeps dynamic Masters / Requests working and supports
 * sub-folder page views under app/Views/Inventory/Pages/.
 */
class InventoryBaseController extends Security_Controller
{
    protected string $inventoryViewFolder = 'Inventory';
    protected string $inventoryPagesFolder = 'Inventory/Pages';
    protected string $inventoryDefaultPage = 'dashboard';

    protected ?array $inventoryContextCache = null;
    protected ?array $inventoryScopeCache = null;
    protected ?array $inventoryAllowedContextsCache = null;
    /** @var int|null Cached erp_users.id for the logged-in Factor user */
    protected $inventoryErpUserIdCache = null;

    /** @var InventoryModuleConfig|null */
    protected $inventoryModuleConfig = null;

    protected array $inventoryAllowedPages = array(
        'dashboard',
        'requests',

        'boms',

        'item-masters',
        'items',
        'categories',
        'units',
        'attributes',
        'item-templates',
        'product-families',
        'item-import',
        'opening-stock',
        'warehouse-setup',
        'warehouses',
        'locations',
        'zones-racks-bins',
        'storage-profiles',

        'stock-control',
        'warehouse-stock',
        'stock-balance',
        'stock-ledger',
        'stock-in',
        'stock-out',
        'stock-transfer',
        'stock-adjustment',
        'inventory-adjustment',
        'adjustments',
        'physical-stock-count',
        'physical-count',

        'low-stock',
        'reorder-rules',
        'purchase-suggestions',

        'batches',
        'serial-numbers',
        'expiry-warranty',
        'batch-expiry-report',
        'barcode-labels',
        'rfid-tags',
        'scan-lookup',

        'inbound-deliveries',
        'inbound-delivery-detail',
        'putaway',
        'purchase-returns',
        'outbound-dispatch',
        'outbound-dispatch-detail',
        'live-tracking',
        'gate-pass',
        'proof-of-delivery',

        'stock-summary',
        'stock-summary-report',
        'stock-ledger-report',
        'warehouse-stock-report',
        'item-movement',
        'item-movement-report',
        'low-stock-report',
        'valuation-report',
        'transfer-report',
        'adjustment-report',

        'inventory-settings',
        'settings',
        'numbering-rules',
        'approval-rules',
        'valuation-method',
        'valuation-settings',
        'roles-permissions',
        'my-profile',
        'appearance',
        'company-branches',
    );

    protected array $inventoryPageAliases = array(
        // Masters / old names
        'category' => 'categories',
        'item-categories' => 'categories',
        'uom' => 'units',
        'warehouse-locations' => 'warehouse-setup',
        'zones-racks-bins' => 'warehouse-setup',
        'warehouses' => 'warehouse-setup',
        'locations' => 'warehouse-setup',

        // Stock control old names
        'inventory-adjustment' => 'stock-adjustment',
        'adjustments' => 'stock-adjustment',
        'physical-count' => 'physical-stock-count',

        // Reports: sidebar can use report names, generated views use shorter file names
        'stock-summary-report' => 'stock-summary',
        'item-movement-report' => 'item-movement',

        // Tracking old names
        'batch-expiry-report' => 'expiry-warranty',
        'item-locator' => 'scan-lookup',

        // Settings old names
        'settings' => 'inventory-settings',
        'valuation-settings' => 'valuation-method',
    );

    protected array $inventoryPageViewMap = array(
        // Core
        'dashboard' => 'dashboard',
        'requests' => 'Requests/requests',

        // Production Control
        'boms' => 'Production/boms',

        // Masters / Setup
        'item-masters' => 'Masters/item-masters',
        'categories' => 'Masters/categories',
        'units' => 'Masters/units',
        'items' => 'Masters/items',
        'attributes' => 'Masters/attributes',
        'item-templates' => 'Masters/item-templates',
        'product-families' => 'Masters/product-families',
        'item-import' => 'Masters/item-import',
        'warehouse-setup' => 'Masters/warehouse-setup',
        'warehouses' => 'Masters/warehouse-setup',
        'locations' => 'Masters/warehouse-setup',
        'storage-profiles' => 'Masters/storage-profiles',
        'opening-stock' => 'Masters/opening-stock',

        // Stock Control
        'stock-control' => 'StockControl/stock-control',
        'warehouse-stock' => 'StockControl/warehouse-stock',
        'stock-balance' => 'StockControl/warehouse-stock',
        'stock-ledger' => 'StockControl/stock-ledger',
        'stock-in' => 'StockControl/stock-in',
        'stock-out' => 'StockControl/stock-out',
        'stock-transfer' => 'StockControl/stock-transfer',
        'stock-adjustment' => 'StockControl/stock-adjustment',
        'physical-stock-count' => 'StockControl/physical-stock-count',

        // Planning / Reorder
        'low-stock' => 'PlanningReorder/low-stock',
        'reorder-rules' => 'PlanningReorder/reorder-rules',
        'purchase-suggestions' => 'PlanningReorder/purchase-suggestions',

        // Tracking
        'batches' => 'Tracking/batches',
        'serial-numbers' => 'Tracking/serial-numbers',
        'expiry-warranty' => 'Tracking/expiry-warranty',
        'barcode-labels' => 'Tracking/barcode-labels',
        'rfid-tags' => 'Tracking/rfid-tags',
        'scan-lookup' => 'Tracking/scan-lookup',

        // Logistics
        'inbound-deliveries' => 'Logistics/inbound-deliveries',
        'inbound-delivery-detail' => 'Logistics/inbound-delivery-detail',
        'putaway' => 'Logistics/putaway',
        'purchase-returns' => 'Logistics/purchase-returns',
        'outbound-dispatch' => 'Logistics/outbound-dispatch',
        'outbound-dispatch-detail' => 'Logistics/outbound-dispatch-detail',
        'live-tracking' => 'Logistics/live-tracking',
        'gate-pass' => 'Logistics/gate-pass',
        'proof-of-delivery' => 'Logistics/proof-of-delivery',

        // Reports
        'stock-summary' => 'Reports/stock-summary',
        'stock-ledger-report' => 'Reports/stock-ledger-report',
        'warehouse-stock-report' => 'Reports/warehouse-stock-report',
        'item-movement' => 'Reports/item-movement',
        'low-stock-report' => 'Reports/low-stock-report',
        'valuation-report' => 'Reports/valuation-report',
        'transfer-report' => 'Reports/transfer-report',
        'adjustment-report' => 'Reports/adjustment-report',

        // Settings
        'inventory-settings' => 'Settings/inventory-settings',
        'numbering-rules' => 'Settings/numbering-rules',
        'approval-rules' => 'Settings/approval-rules',
        'valuation-method' => 'Settings/valuation-method',
        'roles-permissions' => 'Settings/roles-permissions',
        'my-profile' => 'Settings/my-profile',
        'appearance' => 'Settings/appearance',
        'company-branches' => 'Settings/company-branches',
    );

    public function __construct()
    {
        $this->inventoryModuleConfig = new InventoryModuleConfig();
        parent::__construct(!$this->isInventoryDevelopmentMode());
    }

    protected function isInventoryDevelopmentMode(): bool
    {
        return !empty($this->inventoryModuleConfig->developmentMode);
    }

    protected function inventoryDevelopmentExternalUserId(): int
    {
        return (int) ($this->inventoryModuleConfig->developmentExternalUserId ?? 177);
    }

    protected function normalizeInventoryPageKey($page): string
    {
        $page = (string) $page;
        $page = strtolower(trim($page));
        $page = str_replace('_', '-', $page);
        $page = preg_replace('/[^a-z0-9\-]/', '', $page);

        if ($page === '') {
            return $this->inventoryDefaultPage;
        }

        if (isset($this->inventoryPageAliases[$page])) {
            return $this->inventoryPageAliases[$page];
        }

        return $page;
    }

    protected function isInventoryPageAllowed(string $page): bool
    {
        return in_array($page, $this->inventoryAllowedPages, true);
    }

    protected function getInventoryPageTitle(string $page): string
    {
        $titles = array(
            'dashboard' => 'Inventory Dashboard',
            'requests' => 'Requests',

            // Production Control
            'boms' => 'Bills of Materials',

            // Masters / Setup
            'item-masters' => 'Item Masters',
            'items' => 'Items',
            'categories' => 'Categories / Groups',
            'units' => 'Units',
            'attributes' => 'Attributes',
            'item-templates' => 'Item Templates',
            'product-families' => 'Product Families',
            'item-import' => 'Import Items',
            'opening-stock' => 'Opening Balances',
            'warehouse-setup' => 'Warehouse Masters',
            'warehouses' => 'Warehouse Masters',
            'locations' => 'Warehouse Masters',
            'storage-profiles' => 'Storage Profiles',

            // Stock Control
            'stock-control' => 'Stock Control',
            'warehouse-stock' => 'Warehouse Stock',
            'stock-balance' => 'Stock Balance',
            'stock-ledger' => 'Stock Ledger',
            'stock-in' => 'Stock In',
            'stock-out' => 'Stock Out',
            'stock-transfer' => 'Stock Transfer',
            'stock-adjustment' => 'Stock Adjustment',
            'physical-stock-count' => 'Physical Stock Count',

            // Planning / Reorder
            'low-stock' => 'Low Stock',
            'reorder-rules' => 'Reorder Rules',
            'purchase-suggestions' => 'Purchase Suggestions',

            // Tracking
            'batches' => 'Batches',
            'serial-numbers' => 'Serial Numbers',
            'expiry-warranty' => 'Expiry / Warranty',
            'barcode-labels' => 'Barcode Labels',
            'rfid-tags' => 'RFID Tags',
            'scan-lookup' => 'Item Lookup',

            // Logistics
            'inbound-deliveries' => 'Inbound Deliveries',
            'inbound-delivery-detail' => 'Inbound Delivery',
            'putaway' => 'Inbound Putaway',
            'purchase-returns' => 'Purchase Returns / PRN',
            'outbound-dispatch' => 'Outbound Dispatch',
            'outbound-dispatch-detail' => 'Outbound Delivery',
            'live-tracking' => 'Live Tracking',
            'gate-pass' => 'Gate Pass',
            'proof-of-delivery' => 'Proof of Delivery',

            // Reports
            'stock-summary' => 'Stock Summary',
            'stock-ledger-report' => 'Stock Ledger Report',
            'warehouse-stock-report' => 'Warehouse Stock Report',
            'item-movement' => 'Item Movement',
            'low-stock-report' => 'Low Stock Report',
            'valuation-report' => 'Valuation Report',
            'transfer-report' => 'Transfer Report',
            'adjustment-report' => 'Adjustment Report',

            // Settings
            'inventory-settings' => 'Inventory Settings',
            'numbering-rules' => 'Numbering Rules',
            'approval-rules' => 'Approval Rules',
            'valuation-method' => 'Valuation Method',
            'roles-permissions' => 'Users & Roles',
            'my-profile' => 'My Profile',
            'appearance' => 'Appearance',
            'company-branches' => 'Company Access',
        );

        if (isset($titles[$page])) {
            return $titles[$page];
        }

        return ucwords(str_replace('-', ' ', $page));
    }

    protected function getInventoryPageSubtitle(string $page): string
    {
        $groups = array(
            'dashboard' => 'Overview',
            'requests' => 'Request Center',

            'boms' => 'Production Control',

            'item-masters' => 'Setup / Masters',
            'categories' => 'Setup / Masters',
            'units' => 'Setup / Masters',
            'items' => 'Setup / Masters',
            'attributes' => 'Setup / Masters',
            'item-templates' => 'Setup / Masters',
            'product-families' => 'Setup / Masters',
            'item-import' => 'Setup / Masters',
            'warehouse-setup' => 'Setup / Masters',
            'warehouses' => 'Setup / Masters',
            'locations' => 'Setup / Masters',
            'storage-profiles' => 'Setup / Masters',
            'opening-stock' => 'Stock Control',

            'warehouse-stock' => 'Stock Control',
            'stock-balance' => 'Stock Control',
            'stock-ledger' => 'Stock Control',
            'stock-in' => 'Stock Control',
            'stock-out' => 'Stock Control',
            'stock-transfer' => 'Stock Control',
            'stock-adjustment' => 'Stock Control',
            'physical-stock-count' => 'Stock Control',

            'low-stock' => 'Planning / Reorder',
            'reorder-rules' => 'Planning / Reorder',
            'purchase-suggestions' => 'Planning / Reorder',

            'batches' => 'Tracking',
            'serial-numbers' => 'Tracking',
            'expiry-warranty' => 'Tracking',
            'barcode-labels' => 'Tracking',
            'rfid-tags' => 'Tracking',
            'scan-lookup' => 'Tracking',

            'inbound-deliveries' => 'Logistics',
            'inbound-delivery-detail' => 'Logistics',
            'putaway' => 'Logistics',
            'purchase-returns' => 'Logistics',
            'outbound-dispatch' => 'Logistics',
            'outbound-dispatch-detail' => 'Logistics',
            'live-tracking' => 'Logistics',
            'gate-pass' => 'Logistics',
            'proof-of-delivery' => 'Logistics',

            'stock-summary' => 'Reports',
            'stock-ledger-report' => 'Reports',
            'warehouse-stock-report' => 'Reports',
            'item-movement' => 'Reports',
            'low-stock-report' => 'Reports',
            'valuation-report' => 'Reports',
            'transfer-report' => 'Reports',
            'adjustment-report' => 'Reports',

            'inventory-settings' => 'Rules & Policies',
            'numbering-rules' => 'Rules & Policies',
            'approval-rules' => 'Rules & Policies',
            'valuation-method' => 'Rules & Policies',
            'roles-permissions' => 'Settings',
            'my-profile' => 'Settings',
            'appearance' => 'Settings',
            'company-branches' => 'Settings',
        );

        $group = isset($groups[$page]) ? $groups[$page] : 'Inventory & Warehouse';

        return 'Inventory & Warehouse • ' . $group;
    }

    protected function getInventoryBaseViewData(array $extra = array()): array
    {
        $activePage = isset($extra['active_page']) ? (string) $extra['active_page'] : $this->inventoryDefaultPage;
        $roles = $this->resolveInventoryRoles();
        $permissions = $this->resolveInventoryPermissions($roles);
        $roleLabels = $this->getInventoryRoleLabels();
        $primaryRole = isset($roles[0]) ? (string) $roles[0] : 'inv_viewer';
        $primaryRoleLabel = isset($roleLabels[$primaryRole]) ? $roleLabels[$primaryRole] : 'Inventory User';

        $context = $this->getInventoryContext();
        $context['roles'] = $roles;
        $context['permissions'] = $permissions;
        $context['dashboard_variant'] = $this->resolveInventoryDashboardVariant($roles);
        $contextOptions = $this->getInventoryContextOptions($context['user_id'], (int) $context['brand_id'], (int) $context['branch_id']);

        $data = array(
            'page_title' => $this->getInventoryPageTitle($activePage),
            'page_subtitle' => $this->getInventoryPageSubtitle($activePage),
            'active_page' => $activePage,
            'inventory_module_name' => 'Inventory & Warehouse',
            'inventory_user_name' => $this->getInventoryDisplayName(),
            'inventory_user_avatar' => $this->getInventoryProfilePhotoPath(),
            'inventory_user_role' => $primaryRoleLabel,
            'inventory_roles' => $roles,
            'inventory_permissions' => $permissions,
            'inventory_dashboard_variant' => $context['dashboard_variant'],
            'inventory_context' => $context,
            'inventory_context_options' => $contextOptions,
        );

        return array_merge($data, $extra);
    }

    protected function renderInventoryShell(array $data = array())
    {
        return view($this->inventoryViewFolder . '/index', $data);
    }

    protected function renderInventoryPartial(string $page, array $data = array())
    {
        $page = $this->normalizeInventoryPageKey($page);
        $viewKey = isset($this->inventoryPageViewMap[$page]) ? $this->inventoryPageViewMap[$page] : $page;

        $filePath = APPPATH . 'Views/' . $this->inventoryPagesFolder . '/' . $viewKey . '.php';

        if (!is_file($filePath)) {
            $flatFilePath = APPPATH . 'Views/' . $this->inventoryPagesFolder . '/' . $page . '.php';

            if (is_file($flatFilePath)) {
                return view($this->inventoryPagesFolder . '/' . $page, $data);
            }

            $data['requested_page'] = $page;
            return view($this->inventoryPagesFolder . '/coming-soon', $data);
        }

        return view($this->inventoryPagesFolder . '/' . $viewKey, $data);
    }

    protected function inventoryHtmlError(string $message, int $statusCode = 404)
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setBody('<div class="inv-error-card"><strong>Inventory Error</strong><p>' . esc($message) . '</p></div>');
    }

    protected function inventoryJsonSuccess(array $data = array(), string $message = 'Success.')
    {
        return $this->response->setJSON(array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        ));
    }

    protected function inventoryJsonError(string $message = 'Error.', int $statusCode = 400, array $data = array())
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON(array(
                'success' => false,
                'message' => $message,
                'data' => $data,
            ));
    }

    protected function getInventoryDisplayName(): string
    {
        if (isset($this->login_user) && !empty($this->login_user->name)) {
            return (string) $this->login_user->name;
        }

        if (isset($this->login_user) && !empty($this->login_user->first_name)) {
            $lastName = isset($this->login_user->last_name) ? (string) $this->login_user->last_name : '';
            $name = trim((string) $this->login_user->first_name . ' ' . $lastName);

            if ($name !== '') {
                return $name;
            }
        }

        $userId = $this->resolveInventoryErpUserId();

        if ($userId > 0) {
            try {
                $db = $this->resolveInventoryErpDb();
                $row = $db->table('erp_users')
                    ->select('display_name, first_name, last_name, email, external_email')
                    ->where('id', $userId)
                    ->get()
                    ->getRowArray();

                if (is_array($row)) {
                    if (!empty($row['display_name'])) {
                        return (string) $row['display_name'];
                    }

                    $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
                    if ($name !== '') {
                        return $name;
                    }

                    if (!empty($row['email'])) {
                        return (string) $row['email'];
                    }

                    if (!empty($row['external_email'])) {
                        return (string) $row['external_email'];
                    }
                }
            } catch (\Throwable $e) {
                // Safe fallback below.
            }
        }

        $appuser = (string) $this->request->getGet('appuser');
        if ($appuser !== '') {
            $parts = explode('@', $appuser);
            if (!empty($parts[0])) {
                return $parts[0];
            }
        }

        return 'Inventory User';
    }

    protected function getInventoryEmail(): string
    {
        if (isset($this->login_user) && !empty($this->login_user->email)) {
            return (string) $this->login_user->email;
        }

        $appuser = (string) $this->request->getGet('appuser');
        if ($appuser !== '') {
            return $appuser;
        }

        $userId = $this->resolveInventoryErpUserId();

        if ($userId > 0) {
            try {
                $db = $this->resolveInventoryErpDb();
                $row = $db->table('erp_users')
                    ->select('email, external_email')
                    ->where('id', $userId)
                    ->get()
                    ->getRowArray();

                if (is_array($row)) {
                    if (!empty($row['email'])) {
                        return (string) $row['email'];
                    }

                    if (!empty($row['external_email'])) {
                        return (string) $row['external_email'];
                    }
                }
            } catch (\Throwable $e) {
                // Safe fallback below.
            }
        }

        return '';
    }

    protected function getMainWebsiteUserId(): int
    {
        if (isset($this->login_user) && !empty($this->login_user->id)) {
            return (int) $this->login_user->id;
        }

        $userId = (int) $this->request->getGet('user_id');
        if ($userId > 0) {
            return $userId;
        }

        if ($this->isInventoryDevelopmentMode()) {
            return $this->inventoryDevelopmentExternalUserId();
        }

        if (defined('ENVIRONMENT') && ENVIRONMENT !== 'production') {
            return 177;
        }

        return 0;
    }

    /**
     * Resolve erp_users.id for Inventory access lookups.
     *
     * Factor/Rise login id is the shared factor_user_id. Access rows in erp_db may be
     * keyed either by erp_users.id = factor id (legacy/shared PK) OR by a separate
     * erp_users row with external_user_id = factor id. Always prefer the ERP row that
     * actually owns brand/module access.
     */
    protected function resolveInventoryErpUserId(): int
    {
        if ($this->inventoryErpUserIdCache !== null) {
            return (int) $this->inventoryErpUserIdCache;
        }

        $factorUserId = $this->getMainWebsiteUserId();
        if ($factorUserId <= 0) {
            $this->inventoryErpUserIdCache = 0;
            return 0;
        }

        try {
            $db = $this->resolveInventoryErpDb();

            // 1) Preferred: erp_users.id already equals Factor user id and is active.
            $byId = $db->table('erp_users')
                ->select('id')
                ->where('id', $factorUserId)
                ->where('status', 'active')
                ->get()
                ->getRowArray();
            if ($byId && (int) ($byId['id'] ?? 0) > 0) {
                // Prefer this row only when it also has inventory brand access, OR no
                // alternate external_user_id mapping exists.
                $hasAccess = $db->table('erp_user_brand_access')
                    ->select('id')
                    ->where('user_id', $factorUserId)
                    ->where('access_status', 'active')
                    ->limit(1)
                    ->get()
                    ->getRowArray();
                if ($hasAccess) {
                    $this->inventoryErpUserIdCache = $factorUserId;
                    return $factorUserId;
                }
            }

            // 2) Map Factor id → erp_users via external_user_id (efactor identity).
            $byExternal = $db->table('erp_users')
                ->select('id')
                ->where('identity_source', 'efactor')
                ->where('external_user_id', $factorUserId)
                ->where('status', 'active')
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();
            if ($byExternal && (int) ($byExternal['id'] ?? 0) > 0) {
                $this->inventoryErpUserIdCache = (int) $byExternal['id'];
                return (int) $this->inventoryErpUserIdCache;
            }

            // 3) Fallback: same numeric id even without brand access yet.
            if ($byId && (int) ($byId['id'] ?? 0) > 0) {
                $this->inventoryErpUserIdCache = $factorUserId;
                return $factorUserId;
            }
        } catch (\Throwable $e) {
            // Safe fallback below.
        }

        $this->inventoryErpUserIdCache = $factorUserId;
        return $factorUserId;
    }

    /**
     * Authoritative factor_user_id for Inventory physical file storage.
     *
     * Physical paths use users/{factor_user_id}/inventory/...
     * Never trusts browser-supplied factor_user_id / user_id / email.
     * Uses the authenticated main-website session only.
     */
    protected function resolveAuthenticatedFactorUserId(): int
    {
        // Primary: authenticated Rise/main website user id IS the shared factor_user_id.
        if (isset($this->login_user) && !empty($this->login_user->id)) {
            $factorUserId = (int) $this->login_user->id;
            if ($factorUserId > 0) {
                return $factorUserId;
            }
        }

        // Development-only fallback (never request body / query).
        if ($this->isInventoryDevelopmentMode()) {
            $devId = $this->inventoryDevelopmentExternalUserId();
            if ($devId > 0) {
                return $devId;
            }
        }

        return 0;
    }

    /**
     * Inventory storage service (user-owned paths only).
     *
     * @return \App\Services\Inventory\InventoryStorageService
     */
    protected function inventoryStorageService()
    {
        return new \App\Services\Inventory\InventoryStorageService();
    }


    protected function getInventoryRolePermissionMap(): array
    {
        return array(
            'inv_admin' => array(
                'inventory.*',
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.requests.create',
                'inventory.requests.approve',
                'inventory.requests.issue',
                'inventory.requests.send_to_procurement',
                'inventory.masters.view',
                'inventory.masters.manage',
                'inventory.masters.items.manage',
                'inventory.masters.categories.manage',
                'inventory.masters.templates.manage',
                'inventory.masters.attributes.manage',
                'inventory.masters.families.manage',
                'inventory.masters.uom.manage',
                'inventory.masters.import',
                'inventory.masters.override_defaults',
                'inventory.foundation.view',
                'inventory.foundation.manage',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.identifier.manage',
                'inventory.bom_readiness.view',
                'inventory.bom_readiness.manage',
                'inventory.item_lookup.view',
                'inventory.warehouse_location.manage',
                'inventory.storage_profile.manage',
                'inventory.storage_profile.assign',
                'inventory.storage_profile.confirm',
                'inventory.storage_profile.override',
                'inventory.stock.view',
                'inventory.stock.stock_in',
                'inventory.stock.stock_out',
                'inventory.stock.transfer',
                'inventory.stock.adjust',
                'inventory.stock.count',
                'inventory.stock.approve_adjustment',
                'inventory.stock.approve_transfer',
                'inventory.qc.inspect',
                'inventory.qc.reject',
                'inventory.qc.quarantine_release',
                'inventory.logistics.inbound',
                'inventory.logistics.dispatch',
                'inventory.logistics.gatepass',
                'inventory.logistics.pod',
                'inventory.putaway.view',
                'inventory.putaway.assign',
                'inventory.putaway.confirm',
                'inventory.item_locator.view',
                'inventory.planning.view',
                'inventory.planning.manage_rules',
                'inventory.planning.send_suggestion',
                'inventory.tracking.view',
                'inventory.tracking.manage',
                'inventory.reports.view',
                'inventory.reports.valuation',
                'inventory.settings.manage',
                'inventory.access_control.manage',
                'inventory.company.manage',
                'inventory.profile.view',
                'inventory.profile.update',
            ),
            'inv_wh_manager' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.requests.approve',
                'inventory.requests.issue',
                'inventory.masters.view',
                'inventory.masters.import',
                'inventory.masters.items.manage',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.identifier.manage',
                'inventory.bom_readiness.view',
                'inventory.item_lookup.view',
                'inventory.warehouse_location.manage',
                'inventory.storage_profile.manage',
                'inventory.storage_profile.assign',
                'inventory.storage_profile.confirm',
                'inventory.storage_profile.override',
                'inventory.stock.view',
                'inventory.stock.stock_in',
                'inventory.stock.stock_out',
                'inventory.stock.transfer',
                'inventory.stock.adjust',
                'inventory.stock.count',
                'inventory.stock.approve_adjustment',
                'inventory.stock.approve_transfer',
                'inventory.tracking.view',
                'inventory.tracking.manage',
                'inventory.logistics.inbound',
                'inventory.logistics.dispatch',
                'inventory.logistics.gatepass',
                'inventory.logistics.pod',
                'inventory.putaway.view',
                'inventory.putaway.assign',
                'inventory.putaway.confirm',
                'inventory.item_locator.view',
                'inventory.reports.view',
                'inventory.reports.valuation',
            ),
            'inv_operator' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.requests.issue',
                'inventory.masters.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.identifier.manage',
                'inventory.item_lookup.view',
                'inventory.stock.view',
                'inventory.stock.stock_in',
                'inventory.stock.stock_out',
                'inventory.stock.transfer',
                'inventory.stock.adjust',
                'inventory.stock.count',
                'inventory.tracking.view',
                'inventory.tracking.manage',
                'inventory.logistics.inbound',
                'inventory.logistics.dispatch',
                'inventory.putaway.view',
                'inventory.putaway.assign',
                'inventory.putaway.confirm',
                'inventory.item_locator.view',
            ),
            'inv_qc' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.masters.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.item_lookup.view',
                'inventory.qc.inspect',
                'inventory.qc.reject',
                'inventory.qc.quarantine_release',
                'inventory.tracking.view',
                'inventory.logistics.inbound',
                'inventory.putaway.view',
                'inventory.item_locator.view',
            ),
            'inv_logistics' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.stock.view',
                'inventory.logistics.inbound',
                'inventory.logistics.dispatch',
                'inventory.logistics.gatepass',
                'inventory.logistics.pod',
                'inventory.tracking.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.item_lookup.view',
                'inventory.putaway.view',
                'inventory.putaway.assign',
                'inventory.item_locator.view',
            ),
            'inv_planner' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.masters.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.bom_readiness.view',
                'inventory.bom_readiness.manage',
                'inventory.item_lookup.view',
                'inventory.stock.view',
                'inventory.planning.view',
                'inventory.planning.manage_rules',
                'inventory.planning.send_suggestion',
                'inventory.reports.view',
                'inventory.item_locator.view',
            ),
            'inv_viewer' => array(
                'inventory.access',
                'inventory.profile.view',
                'inventory.profile.update',
                'inventory.dashboard.view',
                'inventory.requests.view',
                'inventory.masters.view',
                'inventory.foundation.view',
                'inventory.storage_profile.view',
                'inventory.identifier.view',
                'inventory.bom_readiness.view',
                'inventory.item_lookup.view',
                'inventory.stock.view',
                'inventory.tracking.view',
                'inventory.reports.view',
                'inventory.reports.valuation',
                'inventory.item_locator.view',
            ),
            'requester' => array(
                'inventory.access',
                'inventory.requests.view',
                'inventory.requests.create',
            ),
        );
    }

    protected function getInventoryRoleCompatibilityMap(): array
    {
        return array(
            'inventory_admin' => 'inv_admin',
            'inventory_owner' => 'inv_admin',
            'inventory_super_admin' => 'inv_admin',
            'erp_owner' => 'inv_admin',
            'brand_admin' => 'inv_admin',
            'inventory_manager' => 'inv_wh_manager',
            'warehouse_manager' => 'inv_wh_manager',
            'inventory_warehouse_manager' => 'inv_wh_manager',
            'store_keeper' => 'inv_operator',
            'inventory_operator' => 'inv_operator',
            'inventory_auditor' => 'inv_viewer',
            'inventory_viewer' => 'inv_viewer',
            'inventory_logistics' => 'inv_logistics',
            'logistics_coordinator' => 'inv_logistics',
            'inventory_planner' => 'inv_planner',
            'inventory_requester' => 'requester',
            'request_user' => 'requester',
        );
    }

    protected function getInventoryRoleLabels(): array
    {
        return array(
            // Legacy/demo shell role keys
            'inv_admin' => 'Inventory Admin',
            'inv_wh_manager' => 'Warehouse Manager',
            'inv_operator' => 'Store Keeper / Operator',
            'inv_qc' => 'QC Inspector',
            'inv_logistics' => 'Logistics Coordinator',
            'inv_planner' => 'Planner',
            'inv_viewer' => 'Viewer / Auditor',
            'requester' => 'Requester',

            // ERP role keys from erp_db
            'inventory_admin' => 'Inventory Admin',
            'inventory_owner' => 'Inventory Owner',
            'inventory_super_admin' => 'Inventory Super Admin',
            'brand_admin' => 'Brand Admin',
            'erp_owner' => 'ERP Owner',
            'inventory_manager' => 'Inventory Manager',
            'warehouse_manager' => 'Warehouse Manager',
            'inventory_warehouse_manager' => 'Warehouse Manager',
            'store_keeper' => 'Store Keeper',
            'inventory_operator' => 'Store Keeper / Operator',
            'inventory_auditor' => 'Inventory Auditor',
            'inventory_viewer' => 'Viewer',
            'inventory_logistics' => 'Logistics Coordinator',
            'logistics_coordinator' => 'Logistics Coordinator',
            'inventory_planner' => 'Planner',
            'inventory_requester' => 'Requester',
            'request_user' => 'Requester',
        );
    }

    protected function getInventoryProfilePhotoPath(): string
    {
        $userId = $this->resolveInventoryErpUserId();
        if ($userId <= 0) {
            return '';
        }

        try {
            $db = $this->resolveInventoryErpDb();
            $row = $db->table('erp_users')
                ->select('profile_photo_path')
                ->where('id', $userId)
                ->get()
                ->getRowArray();

            $path = trim((string) ($row['profile_photo_path'] ?? ''));
            if ($path === '') {
                return '';
            }

            if (preg_match('/^https?:\/\//i', $path)) {
                return $path;
            }

            return base_url(ltrim($path, '/'));
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function resolveInventoryRoles(): array
    {
        /*
         * URL override is kept only for quick local testing.
         * Example: ?inventory_role=inv_wh_manager
         */
        $role = (string) $this->request->getGet('inventory_role');
        $role = trim($role);

        if ($role !== '') {
            $roles = array();
            foreach (explode(',', $role) as $roleKey) {
                $roleKey = trim($roleKey);
                if ($roleKey !== '') {
                    $roles[] = $roleKey;
                }
            }

            if (!empty($roles)) {
                return array_values(array_unique($roles));
            }
        }

        $userId = $this->resolveInventoryErpUserId();
        $scope = $this->getInventoryActiveScope();
        $brandId = (int) ($scope['brand_id'] ?? 1);
        $branchId = (int) ($scope['branch_id'] ?? 1);

        if ($userId <= 0) {
            return array('inventory_viewer');
        }

        try {
            $db = $this->resolveInventoryErpDb();

            $rows = $db->table('erp_user_roles ur')
                ->select('ur.id, ur.brand_id, ur.branch_id, ur.is_primary, r.role_key, r.role_name')
                ->join('erp_roles r', 'r.id = ur.role_id', 'inner')
                ->where('ur.user_id', $userId)
                ->where('ur.status', 'active')
                ->where('r.status', 'active')
                ->groupStart()
                    ->where('ur.module_key', 'inventory')
                    ->orWhere('ur.module_key IS NULL', null, false)
                    ->orWhere('ur.module_key', '')
                ->groupEnd()
                ->groupStart()
                    ->where('ur.brand_id', $brandId)
                    ->orWhere('ur.brand_id IS NULL', null, false)
                ->groupEnd()
                ->groupStart()
                    ->where('ur.branch_id', $branchId)
                    ->orWhere('ur.branch_id IS NULL', null, false)
                ->groupEnd()
                ->orderBy("CASE WHEN ur.module_key = 'inventory' THEN 0 ELSE 1 END", '', false)
                ->orderBy('CASE WHEN ur.branch_id = ' . (int) $branchId . ' THEN 0 ELSE 1 END', '', false)
                ->orderBy('CASE WHEN ur.brand_id = ' . (int) $brandId . ' THEN 0 ELSE 1 END', '', false)
                ->orderBy('ur.is_primary', 'DESC')
                ->orderBy('ur.id', 'DESC')
                ->get()
                ->getResultArray();

            $roles = array();
            $primaryRoles = array();

            foreach ($rows as $row) {
                if (!empty($row['role_key'])) {
                    $roleKey = (string) $row['role_key'];
                    $roles[] = $roleKey;

                    if (!empty($row['is_primary'])) {
                        $primaryRoles[] = $roleKey;
                    }
                }
            }

            /*
             * Prefer inventory-module primary role for shell display.
             * Also honour erp_owner / brand_admin (NULL module_key) from the query above.
             */
            $resolved = array();
            if (!empty($primaryRoles)) {
                $resolved = array_values(array_unique($primaryRoles));
            } elseif (!empty($roles)) {
                $resolved = array_values(array_unique($roles));
            }

            $access = $db->table('erp_user_module_access')
                ->select('access_level, access_status')
                ->where('user_id', $userId)
                ->where('module_key', 'inventory')
                ->where('brand_id', $brandId)
                ->groupStart()
                    ->where('branch_id', $branchId)
                    ->orWhere('branch_id IS NULL', null, false)
                ->groupEnd()
                ->where('access_status', 'active')
                ->orderBy('CASE WHEN branch_id = ' . (int) $branchId . ' THEN 0 ELSE 1 END', '', false)
                ->get()
                ->getRowArray();

            $level = isset($access['access_level']) ? strtolower((string) $access['access_level']) : '';

            // Owner/admin module access must not be trapped as Viewer/Manager by a weaker primary role.
            if (in_array($level, array('owner', 'admin'), true)) {
                $adminKeys = array('inventory_admin', 'inventory_owner', 'inventory_super_admin', 'inv_admin', 'erp_owner', 'brand_admin');
                $hasAdmin = false;
                foreach ($resolved as $rk) {
                    if (in_array(strtolower((string) $rk), $adminKeys, true)) {
                        $hasAdmin = true;
                        break;
                    }
                }
                if (!$hasAdmin) {
                    array_unshift($resolved, $level === 'owner' ? 'inventory_owner' : 'inventory_admin');
                }
                return array_values(array_unique($resolved));
            }

            if (!empty($resolved)) {
                return $resolved;
            }

            if ($level === 'manager') {
                return array('inventory_manager');
            }

            if ($level === 'operator') {
                return array('inventory_operator');
            }

            if ($level === 'viewer') {
                return array('inventory_viewer');
            }
        } catch (\Throwable $e) {
            // Safe fallback below.
        }

        return array('inventory_viewer');
    }

    protected function resolveInventoryPermissions(array $roles): array
    {
        $map = $this->getInventoryRolePermissionMap();
        $compatRoleMap = $this->getInventoryRoleCompatibilityMap();
        $permissions = array();

        foreach ($roles as $role) {
            $role = (string) $role;

            if (isset($map[$role]) && is_array($map[$role])) {
                $permissions = array_merge($permissions, $map[$role]);
            }

            if (isset($compatRoleMap[$role]) && isset($map[$compatRoleMap[$role]]) && is_array($map[$compatRoleMap[$role]])) {
                $permissions = array_merge($permissions, $map[$compatRoleMap[$role]]);
            }
        }

        /*
         * Also merge exact ERP DB permissions for ERP role keys.
         * This keeps the shell aligned with Users & Roles / Dashboard APIs.
         */
        try {
            if (!empty($roles)) {
                $db = $this->resolveInventoryErpDb();
                $rows = $db->table('erp_roles r')
                    ->select('p.permission_key')
                    ->join('erp_role_permissions rp', 'rp.role_id = r.id', 'inner')
                    ->join('erp_permissions p', 'p.id = rp.permission_id', 'inner')
                    ->where('r.module_key', 'inventory')
                    ->where('r.status', 'active')
                    ->where('p.status', 'active')
                    ->whereIn('r.role_key', $roles)
                    ->get()
                    ->getResultArray();

                foreach ($rows as $row) {
                    if (!empty($row['permission_key'])) {
                        $permissions[] = (string) $row['permission_key'];
                    }
                }
            }
        } catch (\Throwable $e) {
            // Keep compatibility permissions only.
        }

        return array_values(array_unique($permissions));
    }

    protected function resolveInventoryDashboardVariant(array $roles): string
    {
        $adminRoles = array(
            'inv_admin',
            'inventory_admin',
            'inventory_owner',
            'inventory_super_admin',
            'erp_owner',
            'brand_admin',
        );

        foreach ($adminRoles as $role) {
            if (in_array($role, $roles, true)) {
                return 'inv_admin';
            }
        }

        $warehouseRoles = array(
            'inv_wh_manager',
            'inventory_manager',
            'warehouse_manager',
            'inventory_warehouse_manager',
        );

        foreach ($warehouseRoles as $role) {
            if (in_array($role, $roles, true)) {
                return 'inv_wh_manager';
            }
        }

        $operatorRoles = array(
            'inv_operator',
            'store_keeper',
            'inventory_operator',
        );

        foreach ($operatorRoles as $role) {
            if (in_array($role, $roles, true)) {
                return 'inv_operator';
            }
        }

        $logisticsRoles = array(
            'inv_logistics',
            'inventory_logistics',
            'logistics_coordinator',
        );

        foreach ($logisticsRoles as $role) {
            if (in_array($role, $roles, true)) {
                return 'inv_logistics';
            }
        }

        $plannerRoles = array(
            'inv_planner',
            'inventory_planner',
        );

        foreach ($plannerRoles as $role) {
            if (in_array($role, $roles, true)) {
                return 'inv_planner';
            }
        }

        $requesterRoles = array(
            'requester',
            'inventory_requester',
            'request_user',
        );

        foreach ($requesterRoles as $role) {
            if (in_array($role, $roles, true)) {
                return 'requester';
            }
        }

        return 'inv_viewer';
    }

    protected function getInventoryContext(): array
    {
        if (is_array($this->inventoryContextCache)) {
            return $this->inventoryContextCache;
        }

        $scope = $this->getInventoryActiveScope();
        $roles = $this->resolveInventoryRoles();
        $permissions = $this->resolveInventoryPermissions($roles);

        $this->inventoryContextCache = array(
            'user_id' => $this->getMainWebsiteUserId(),
            'main_user_id' => $this->getMainWebsiteUserId(),
            'brand_id' => (int) ($scope['brand_id'] ?? 1),
            'branch_id' => (int) ($scope['branch_id'] ?? 1),
            'brand_name' => (string) ($scope['brand_name'] ?? ''),
            'brand_code' => (string) ($scope['brand_code'] ?? ''),
            'brand_logo_path' => (string) ($scope['logo_path'] ?? ''),
            'brand_logo_url' => $this->inventoryPublicFileUrl((string) ($scope['logo_path'] ?? '')),
            'branch_name' => (string) ($scope['branch_name'] ?? ''),
            'access_level' => (string) ($scope['access_level'] ?? 'viewer'),
            'access_status' => (string) ($scope['access_status'] ?? 'active'),
            'email' => $this->getInventoryEmail(),
            'appuser' => (string) $this->request->getGet('appuser'),
            'module_key' => 'inventory',
            'can_access' => !empty($scope['can_access']) && (string) ($scope['access_status'] ?? 'active') === 'active',
            'roles' => $roles,
            'permissions' => $permissions,
            'dashboard_variant' => $this->resolveInventoryDashboardVariant($roles),
        );

        return $this->inventoryContextCache;
    }

    protected function getInventoryActiveScope(): array
    {
        if (is_array($this->inventoryScopeCache)) {
            return $this->inventoryScopeCache;
        }

        $userId = $this->resolveInventoryErpUserId();
        $requestedBrandId = (int) $this->request->getGet('brand_id');
        $requestedBranchId = (int) $this->request->getGet('branch_id');
        $sessionBrandId = $this->getInventorySessionInt('inventory_active_brand_id');
        $sessionBranchId = $this->getInventorySessionInt('inventory_active_branch_id');
        $contexts = $this->getInventoryAllowedContexts($userId);

        $selected = null;

        if ($requestedBrandId > 0) {
            $selected = $this->findInventoryContext($contexts, $requestedBrandId, $requestedBranchId);
        }

        if (!$selected && $sessionBrandId > 0) {
            $selected = $this->findInventoryContext($contexts, $sessionBrandId, $sessionBranchId);
        }

        if (!$selected) {
            foreach ($contexts as $ctx) {
                if (!empty($ctx['is_default'])) {
                    $selected = $ctx;
                    break;
                }
            }
        }

        if (!$selected && !empty($contexts)) {
            $selected = $contexts[0];
        }

        if (!$selected) {
            $selected = array(
                'brand_id' => $requestedBrandId > 0 ? $requestedBrandId : 0,
                'branch_id' => $requestedBranchId > 0 ? $requestedBranchId : 0,
                'brand_name' => 'No assigned company',
                'branch_name' => 'No assigned branch',
                'brand_code' => '',
                'logo_path' => '',
                'branch_code' => '',
                'access_level' => 'restricted',
                'access_status' => 'denied',
                'can_access' => 0,
                'is_default' => 0,
            );
        }

        if (!empty($selected['can_access'])) {
            $this->setInventorySessionInt('inventory_active_brand_id', (int) $selected['brand_id']);
            $this->setInventorySessionInt('inventory_active_branch_id', (int) $selected['branch_id']);
        }

        $this->inventoryScopeCache = $selected;
        return $this->inventoryScopeCache;
    }

    protected function getInventoryContextOptions(int $userId, int $brandId, int $branchId): array
    {
        $contexts = $this->getInventoryAllowedContexts($userId);
        $brands = array();
        $branches = array();

        foreach ($contexts as $ctx) {
            $bId = (int) ($ctx['brand_id'] ?? 0);
            $brId = (int) ($ctx['branch_id'] ?? 0);

            if ($bId > 0 && !isset($brands[$bId])) {
                $brands[$bId] = array(
                    'id' => $bId,
                    'brand_name' => (string) ($ctx['brand_name'] ?? ('Brand #' . $bId)),
                    'brand_code' => (string) ($ctx['brand_code'] ?? ''),
                    'logo_path' => (string) ($ctx['logo_path'] ?? ''),
                    'logo_url' => $this->inventoryPublicFileUrl((string) ($ctx['logo_path'] ?? '')),
                    'is_current' => $bId === $brandId ? 1 : 0,
                );
            }

            if ($bId === $brandId && $brId > 0) {
                $branches[$brId] = array(
                    'id' => $brId,
                    'branch_name' => (string) ($ctx['branch_name'] ?? ('Branch #' . $brId)),
                    'branch_code' => (string) ($ctx['branch_code'] ?? ''),
                    'access_level' => (string) ($ctx['access_level'] ?? 'viewer'),
                    'is_current' => $brId === $branchId ? 1 : 0,
                );
            }
        }

        if (empty($brands) && $brandId > 0) {
            $brands[$brandId] = array('id' => $brandId, 'brand_name' => 'Brand #' . $brandId, 'brand_code' => '', 'is_current' => 1);
        }
        if (empty($branches) && $branchId > 0) {
            $branches[$branchId] = array('id' => $branchId, 'branch_name' => 'Branch #' . $branchId, 'branch_code' => '', 'access_level' => 'viewer', 'is_current' => 1);
        }

        return array(
            'current_brand_id' => $brandId,
            'current_branch_id' => $branchId,
            'can_switch' => count($contexts) > 1 ? 1 : 0,
            'brands' => array_values($brands),
            'branches' => array_values($branches),
            'contexts' => array_values($contexts),
        );
    }

    protected function getInventoryAllowedContexts(int $userId): array
    {
        if (is_array($this->inventoryAllowedContextsCache)) {
            return $this->inventoryAllowedContextsCache;
        }

        $contexts = array();

        // Always resolve Factor login id → erp_users.id before access queries.
        $resolvedErpUserId = $this->resolveInventoryErpUserId();
        if ($resolvedErpUserId > 0) {
            $userId = $resolvedErpUserId;
        }

        if ($userId <= 0) {
            $this->inventoryAllowedContextsCache = $contexts;
            return $contexts;
        }

        try {
            $db = $this->resolveInventoryErpDb();
            $rows = $db->table('erp_user_brand_access uba')
                ->select('uba.brand_id, COALESCE(uba.branch_id, uma.branch_id) AS branch_id, uba.is_default, uma.access_level, uma.access_status, b.brand_name, b.brand_code, b.logo_path, br.branch_name, br.branch_code', false)
                ->join('erp_user_module_access uma', 'uma.user_id = uba.user_id AND uma.brand_id = uba.brand_id AND (uma.branch_id <=> uba.branch_id OR uma.branch_id IS NULL OR uba.branch_id IS NULL) AND uma.module_key = "inventory" AND uma.access_status = "active"', 'inner', false)
                ->join('erp_brands b', 'b.id = uba.brand_id AND b.status = "active"', 'inner', false)
                ->join('erp_branches br', 'br.id = COALESCE(uba.branch_id, uma.branch_id) AND br.brand_id = uba.brand_id AND br.status = "active"', 'left', false)
                ->where('uba.user_id', $userId)
                ->where('uba.access_status', 'active')
                ->orderBy('uba.is_default', 'DESC')
                ->orderBy('b.brand_name', 'ASC')
                ->orderBy('br.branch_name', 'ASC')
                ->get()
                ->getResultArray();

            $seen = array();
            foreach ($rows as $row) {
                $brandId = (int) ($row['brand_id'] ?? 0);
                $rowBranchId = isset($row['branch_id']) ? (int) $row['branch_id'] : 0;

                // Brand-level access with NULL branch: fall back to head office / first active branch.
                if ($brandId > 0 && $rowBranchId <= 0) {
                    $fallbackBranch = $db->table('erp_branches')
                        ->select('id, branch_name, branch_code')
                        ->where('brand_id', $brandId)
                        ->where('status', 'active')
                        ->orderBy('is_head_office', 'DESC')
                        ->orderBy('id', 'ASC')
                        ->get()
                        ->getRowArray();
                    if ($fallbackBranch) {
                        $rowBranchId = (int) ($fallbackBranch['id'] ?? 0);
                        $row['branch_name'] = (string) ($fallbackBranch['branch_name'] ?? ('Branch #' . $rowBranchId));
                        $row['branch_code'] = (string) ($fallbackBranch['branch_code'] ?? '');
                    }
                }

                if ($brandId <= 0 || $rowBranchId <= 0) {
                    continue;
                }

                $key = $brandId . ':' . $rowBranchId;
                if (isset($seen[$key])) {
                    continue;
                }

                $seen[$key] = true;
                $contexts[] = array(
                    'brand_id' => $brandId,
                    'branch_id' => $rowBranchId,
                    'brand_name' => (string) ($row['brand_name'] ?? ('Brand #' . $brandId)),
                    'brand_code' => (string) ($row['brand_code'] ?? ''),
                    'logo_path' => (string) ($row['logo_path'] ?? ''),
                    'branch_name' => (string) ($row['branch_name'] ?? ('Branch #' . $rowBranchId)),
                    'branch_code' => (string) ($row['branch_code'] ?? ''),
                    'access_level' => (string) ($row['access_level'] ?? 'viewer'),
                    'access_status' => 'active',
                    'can_access' => 1,
                    'is_default' => (int) ($row['is_default'] ?? 0),
                );
            }
        } catch (\Throwable $e) {
            $contexts = array();
        }

        $this->inventoryAllowedContextsCache = array_values($contexts);
        return $this->inventoryAllowedContextsCache;
    }

    protected function findInventoryContext(array $contexts, int $brandId, int $branchId = 0)
    {
        if ($brandId <= 0) {
            return null;
        }

        $firstForBrand = null;
        foreach ($contexts as $ctx) {
            if ((int) ($ctx['brand_id'] ?? 0) !== $brandId) {
                continue;
            }

            if (!$firstForBrand) {
                $firstForBrand = $ctx;
            }

            if ($branchId > 0 && (int) ($ctx['branch_id'] ?? 0) === $branchId) {
                return $ctx;
            }
        }

        return $firstForBrand;
    }

    protected function getInventorySessionInt(string $key): int
    {
        try {
            $session = service('session');
            return (int) $session->get($key);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    protected function setInventorySessionInt(string $key, int $value): void
    {
        try {
            $session = service('session');
            $session->set($key, $value);
        } catch (\Throwable $e) {
            // Session is optional for local demo URLs.
        }
    }


    protected function inventoryPublicFileUrl(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        if (preg_match('/^https?:\/\//i', $path)) {
            return $path;
        }

        if (function_exists('base_url')) {
            return base_url(ltrim($path, '/'));
        }

        return '/' . ltrim($path, '/');
    }

    protected function resolveInventoryErpDb()
    {
        foreach (array('erp_db', 'erp', 'core', 'default') as $group) {
            try {
                $db = Database::connect($group);

                if (method_exists($db, 'tableExists') && $db->tableExists('erp_users')) {
                    $row = $db->table('erp_users')
                        ->select('COUNT(*) AS total_rows')
                        ->get()
                        ->getRowArray();

                    if (isset($row['total_rows']) && (int) $row['total_rows'] > 0) {
                        return $db;
                    }
                }
            } catch (\Throwable $e) {
                // Try next group.
            }
        }

        try {
            $config = config('Database');
            $defaultGroup = isset($config->defaultGroup) ? $config->defaultGroup : 'default';
            $base = isset($config->{$defaultGroup}) ? $config->{$defaultGroup} : null;

            if (is_array($base)) {
                $base['database'] = 'erp_db';
                return Database::connect($base);
            }
        } catch (\Throwable $e) {
            // Fall through to default connection.
        }

        return Database::connect();
    }

    protected function hasInventoryPermission($needles): bool
    {
        $needles = is_array($needles) ? $needles : array($needles);
        $permissions = $this->resolveInventoryPermissions($this->resolveInventoryRoles());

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

    protected function requireInventoryPermission($needles, string $message = 'You do not have permission for this action.')
    {
        if (!$this->hasInventoryPermission($needles)) {
            return $this->inventoryJsonError($message, 403);
        }

        return null;
    }

}
