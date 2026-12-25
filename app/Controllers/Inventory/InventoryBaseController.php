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
    /** @var int|null Cached Factor user id (authenticated identity; no erp_users mirror) */
    protected $inventoryErpUserIdCache = null;

    /** @var InventoryModuleConfig|null */
    protected $inventoryModuleConfig = null;

    protected array $inventoryAllowedPages = array(
        'dashboard',
        'requests',
        'outwards',
        'inwards',

        'boms',

        'item-masters',
        'codes-labels',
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
        'damage-overview',
        'damage-register',
        'damage-detail',
        'damage-repair',
        'damage-writeoffs',
        'stock-audit',

        'low-stock',
        'no-movement',
        'reorder-rules',
        'purchase-suggestions',

        'live-tracking',
        'logistics',
        'logistics-overview',
        'logistics-challans',
        'logistics-challan-new',
        'logistics-challan',
        'logistics-passes',
        'logistics-pass',
        'logistics-return',
        'logistics-handovers',
        'logistics-handover-new',
        'logistics-handover',
        'logistics-deliveries',
        'logistics-delivery-new',
        'logistics-delivery',
        'logistics-custody',
        'logistics-custody-detail',
        'logistics-returns',
        'logistics-history',
        'logistics-history-detail',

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
        'employees',
        'my-profile',
        'appearance',
        'company-branches',
    );

    protected array $inventoryPageAliases = array(
        'damage-overview' => 'damage-register',
        'damage-repair' => 'damage-register',
        'damage-writeoffs' => 'damage-register',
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

        // Legacy Tracking pages are retired from the standalone Inventory UI.
        // Existing bookmarks return to the appropriate operational area.
        'batches' => 'item-masters',
        'serial-numbers' => 'item-masters',
        'expiry-warranty' => 'warehouse-stock',
        'batch-expiry-report' => 'warehouse-stock',
        'barcode-labels' => 'codes-labels',
        'logistics' => 'logistics-overview',
        'logistics-handovers' => 'logistics-challans',
        'logistics-handover-new' => 'logistics-challan-new',
        'logistics-handover' => 'logistics-challans',
        'logistics-deliveries' => 'logistics-overview',
        'logistics-delivery-new' => 'logistics-overview',
        'logistics-delivery' => 'logistics-overview',
        'live-tracking' => 'logistics-overview',
        'logistics-custody' => 'logistics-overview',
        'logistics-custody-detail' => 'logistics-overview',
        'logistics-history' => 'logistics-overview',
        'logistics-history-detail' => 'logistics-overview',
        'rfid-tags' => 'item-masters',
        'scan-lookup' => 'codes-labels',
        'item-locator' => 'item-masters',

        // Settings old names
        'settings' => 'inventory-settings',
        'valuation-settings' => 'valuation-method',
    );

    protected array $inventoryPageViewMap = array(
        // Core
        'dashboard' => 'dashboard',
        'requests' => 'Requests/requests',
        'outwards' => 'Outwards/outwards',
        'inwards' => 'Inwards/inwards',

        // Production Control
        'boms' => 'Masters/Bom/bom-masters',

        // Masters / Setup
        'item-masters' => 'Masters/item-masters',
        'codes-labels' => 'Identifiers/codes-labels',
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
        'damage-overview' => 'DamageRecovery/workspace',
        'damage-register' => 'DamageRecovery/workspace',
        'damage-detail' => 'DamageRecovery/workspace',
        'damage-repair' => 'DamageRecovery/workspace',
        'damage-writeoffs' => 'DamageRecovery/workspace',
        'stock-audit' => 'StockControl/stock-audit',

        // Planning / Reorder
        'low-stock' => 'PlanningReorder/low-stock',
        'no-movement' => 'PlanningReorder/no-movement',
        'reorder-rules' => 'PlanningReorder/reorder-rules',
        'purchase-suggestions' => 'PlanningReorder/purchase-suggestions',

        'logistics-overview' => 'Logistics/overview',
        'logistics-challans' => 'Logistics/challans',
        'logistics-challan-new' => 'Logistics/challan-new',
        'logistics-challan' => 'Logistics/challan-detail',
        'logistics-passes' => 'Logistics/passes',
        'logistics-pass' => 'Logistics/pass-detail',
        'logistics-returns' => 'Logistics/returns',
        'logistics-return' => 'Logistics/return-detail',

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
        'inventory-settings' => 'Settings/simple-settings',
        'numbering-rules' => 'Settings/numbering-rules',
        'approval-rules' => 'Settings/approval-rules',
        'valuation-method' => 'Settings/valuation-method',
        'roles-permissions' => 'Settings/roles-permissions',
        'employees' => 'Settings/employees',
        'my-profile' => 'Settings/my-profile',
        'appearance' => 'Settings/appearance',
        'company-branches' => 'Settings/company-branches',
    );

    public function __construct()
    {
        $this->inventoryModuleConfig = new InventoryModuleConfig();
        parent::__construct(true);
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
            'outwards' => 'Outwards Management',
            'inwards' => 'Inwards Management',

            // Production Control
            'boms' => 'BOM Masters',

            // Masters / Setup
            'item-masters' => 'Item Masters',
            'codes-labels' => 'Codes & Labels',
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
            'damage-overview' => 'Damage & Recovery Overview',
            'damage-register' => 'Damage & Recovery',
            'damage-detail' => 'Damage Details',
            'damage-repair' => 'Repair & Recovery',
            'damage-writeoffs' => 'Write-offs & Disposal',
            'stock-audit' => 'Stock Audit',

            // Planning / Reorder
            'low-stock' => 'Low Stock',
            'no-movement' => 'No Movement',
            'reorder-rules' => 'Reorder Rules',
            'purchase-suggestions' => 'Purchase Suggestions',

            'logistics-overview' => 'Logistics Overview',
            'logistics-challans' => 'Challans',
            'logistics-challan-new' => 'New Challan',
            'logistics-challan' => 'Challan Details',
            'logistics-passes' => 'Gate Passes',
            'logistics-pass' => 'Gate Pass Details',
            'logistics-returns' => 'Returns',
            'logistics-return' => 'Return Details',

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
            'inventory-settings' => 'Settings',
            'numbering-rules' => 'Numbering & Documents',
            'approval-rules' => 'Approval Workflow',
            'valuation-method' => 'Valuation Policy',
            'roles-permissions' => 'Roles & Permissions',
            'employees' => 'User Directory',
            'my-profile' => 'Factor Profile',
            'appearance' => 'Appearance',
            'company-branches' => 'Company & Branch Context',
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

            'boms' => 'Setup / Masters',

            'item-masters' => 'Setup / Masters',
            'codes-labels' => 'Identification',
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
            'damage-overview' => 'Damage & Recovery',
            'damage-register' => 'Damage & Recovery',
            'damage-detail' => 'Damage & Recovery',
            'damage-repair' => 'Damage & Recovery',
            'damage-writeoffs' => 'Damage & Recovery',
            'stock-audit' => 'Stock Control',

            'low-stock' => 'Planning / Reorder',
            'no-movement' => 'Planning / Reorder',
            'reorder-rules' => 'Planning / Reorder',
            'purchase-suggestions' => 'Planning / Reorder',

            'live-tracking' => 'Logistics',
            'logistics-overview' => 'Logistics',
            'logistics-handovers' => 'Logistics',
            'logistics-handover-new' => 'Logistics',
            'logistics-handover' => 'Logistics',
            'logistics-deliveries' => 'Logistics',
            'logistics-delivery-new' => 'Logistics',
            'logistics-delivery' => 'Logistics',
            'logistics-custody' => 'Logistics',
            'logistics-custody-detail' => 'Logistics',
            'logistics-returns' => 'Logistics',
            'logistics-challans' => 'Logistics',
            'logistics-challan-new' => 'Logistics',
            'logistics-challan' => 'Logistics',
            'logistics-passes' => 'Logistics',
            'logistics-pass' => 'Logistics',
            'logistics-return' => 'Logistics',
            'logistics-history' => 'Logistics',
            'logistics-history-detail' => 'Logistics',

            'stock-summary' => 'Reports',
            'stock-ledger-report' => 'Reports',
            'warehouse-stock-report' => 'Reports',
            'item-movement' => 'Reports',
            'low-stock-report' => 'Reports',
            'valuation-report' => 'Reports',
            'transfer-report' => 'Reports',
            'adjustment-report' => 'Reports',

            'inventory-settings' => 'Settings',
            'numbering-rules' => 'Settings',
            'approval-rules' => 'Settings',
            'valuation-method' => 'Settings',
            'roles-permissions' => 'Users & Access',
            'employees' => 'User Directory',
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
        $contextOptions = $this->getInventoryContextOptions($context['user_id'], (string) $context['brand_id'], (string) $context['branch_id']);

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

        // The simplified Settings page, User Directory and Roles & Permissions are
        // standalone workspaces. Legacy policy/context/profile pages remain wrapped
        // only for old/direct links while their backend data stays intact.
        $settingsPages = array(
            'numbering-rules',
            'approval-rules',
            'valuation-method',
            'my-profile',
            'appearance',
            'company-branches',
        );

        if (in_array($page, $settingsPages, true)) {
            $data['settings_active_page'] = $page;
            $data['settings_child_view'] = $this->inventoryPagesFolder . '/' . $viewKey;
            return view($this->inventoryPagesFolder . '/Settings/workspace', $data);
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
        $payload = array(
            'success' => true,
            'message' => $message,
            'data' => $data,
        );
        $this->attachInventoryCsrf($payload);
        return $this->response->setJSON($payload);
    }

    protected function inventoryJsonError(string $message = 'Error.', int $statusCode = 400, array $data = array())
    {
        $payload = array(
            'success' => false,
            'message' => $message,
            'data' => $data,
        );
        $this->attachInventoryCsrf($payload);
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON($payload);
    }

    /**
     * Cookie CSRF is HttpOnly in this application, so the browser script cannot
     * read a regenerated cookie. Return the hash that matches the cookie just sent.
     *
     * @param array<string,mixed> $payload
     */
    private function attachInventoryCsrf(array &$payload)
    {
        if (!function_exists('csrf_hash')) {
            return;
        }
        $hash = (string) csrf_hash();
        if ($hash === '') {
            return;
        }
        $payload['csrf_hash'] = $hash;
        $header = function_exists('csrf_header') ? (string) csrf_header() : 'X-CSRF-TOKEN';
        if ($header !== '') {
            $this->response->setHeader($header, $hash);
        }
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
                $row = $this->loadInventoryFactorUserRow($userId);
                if (is_array($row)) {
                    $name = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
                    if ($name !== '') {
                        return $name;
                    }
                    if (!empty($row['email'])) {
                        return (string) $row['email'];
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
                $row = $this->loadInventoryFactorUserRow($userId);
                if (is_array($row) && !empty($row['email'])) {
                    return (string) $row['email'];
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

        return 0;
    }

    /**
     * GRID ID from the already verified Factor account. Never read from the browser.
     */
    protected function verifiedInventoryGridId()
    {
        $userId = $this->getMainWebsiteUserId();
        if ($userId <= 0) {
            return null;
        }
        try {
            $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify($userId);
        } catch (\Throwable $e) {
            return null;
        }
        if (empty($proof['verified'])) {
            return null;
        }
        $grid = trim((string) ($proof['grid_id'] ?? ''));
        return $grid === '' ? null : $grid;
    }

    /**
     * Resolve authenticated Factor user id for Inventory authorization.
     *
     * Factor user id IS the identity — no erp_users mirror row is required.
     */
    protected function resolveInventoryErpUserId(): int
    {
        if ($this->inventoryErpUserIdCache !== null) {
            return (int) $this->inventoryErpUserIdCache;
        }

        $factorUserId = $this->getMainWebsiteUserId();
        $requestedUserId = (int) $this->request->getGet('user_id');
        if ($factorUserId <= 0 || ($requestedUserId > 0 && $requestedUserId !== $factorUserId)) {
            $this->inventoryErpUserIdCache = 0;
            return 0;
        }
        $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify($factorUserId);
        if (empty($proof['verified'])) {
            $this->inventoryErpUserIdCache = 0;
            return 0;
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
            $proof = (new \App\Services\ERP\ErpFactorIdentityVerifier())->verify($factorUserId);
            if ($factorUserId > 0 && !empty($proof['verified'])) {
                return $factorUserId;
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
        return (new \App\Services\Inventory\InventoryOperationalRoleCatalog())->permissionMap();
    }

    protected function getInventoryRoleCompatibilityMap(): array
    {
        return (new \App\Services\Inventory\InventoryOperationalRoleCatalog())->compatibilityMap();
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
            'inventory_gate_verifier' => 'Gate Verifier',
            'inventory_recovery_operator' => 'Recovery Operator',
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
            $path = (new \App\Services\Inventory\InventoryFactorVisualService())->userPhotoPath($userId);
            if ($path === '') {
                return '';
            }

            return $this->inventoryPublicFileUrl($path);
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function resolveInventoryRoles(): array
    {
        $userId = $this->resolveInventoryErpUserId();
        $scope = $this->getInventoryActiveScope();
        $branchId = \App\Services\ERP\FactorBranchId::normalize($scope['branch_id'] ?? '');
        $canonicalBrandId = $this->inventoryBrandKey($scope['canonical_brand_id'] ?? ($scope['brand_id'] ?? ''));

        if ($userId <= 0 || $canonicalBrandId === '' || $branchId === '') {
            return array();
        }

        try {
            $decision = (new \App\Services\Inventory\InventoryModuleGrantService())
                ->allow($userId, $canonicalBrandId, $branchId);
            if (empty($decision['allowed'])) {
                return array();
            }

            $level = strtolower((string) ($decision['access_level'] ?? 'viewer'));
            $roleByLevel = array(
                'owner' => 'inventory_owner',
                'admin' => 'inventory_admin',
                'manager' => 'inventory_manager',
                'operator' => 'inventory_operator',
                'viewer' => 'inventory_viewer',
                'restricted' => 'inventory_restricted',
            );
            $factorRole = isset($roleByLevel[$level]) ? $roleByLevel[$level] : 'inventory_operator';
            $localRoles = $this->inventoryLocalOperationalRoles($userId, $canonicalBrandId, $branchId, $level);
            if ($localRoles === null) {
                return array($factorRole);
            }
            if ($localRoles === array()) {
                return array();
            }
            if (in_array($level, array('owner', 'admin'), true)) {
                return array_values(array_unique(array_merge(array($factorRole), $localRoles)));
            }
            return $localRoles;
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * Local operational roles for an employee row on this branch.
     * null means there is no employee row, so Factor access level stays in force.
     * A local role never grants module entry; the caller already passed user_module_access.
     *
     * @return array<int,string>|null
     */
    protected function inventoryLocalOperationalRoles(int $userId, string $canonicalBrandId, string $branchId, string $factorLevel): ?array
    {
        try {
            $model = new \App\Models\Inventory\InventoryEmployeeModel();
            $employee = $model->findByFactorUser($canonicalBrandId, $userId);
        } catch (\Throwable $e) {
            return null;
        }
        if (empty($employee) || (string) ($employee['branch_id'] ?? '') !== $branchId) {
            return null;
        }
        if ((string) ($employee['access_status'] ?? '') !== 'active') {
            if ($factorLevel === 'owner') {
                return array('inventory_owner');
            }
            return array();
        }
        $local = $model->roleKeysForEmployee((int) $employee['id'], $branchId);
        if (!in_array($factorLevel, array('owner', 'admin'), true)) {
            $local = array_values(array_filter($local, function ($roleKey) {
                return !in_array((string) $roleKey, array('inventory_admin', 'inventory_owner', 'inv_admin'), true);
            }));
        }
        if (empty($local)) {
            return array('inventory_viewer');
        }
        return array_values($local);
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

        $brandKey = $this->inventoryBrandKey($scope['canonical_brand_id'] ?? ($scope['brand_id'] ?? ''));
        $logoPath = trim((string) ($scope['logo_path'] ?? ''));
        if ($logoPath === '') {
            $logoPath = (new \App\Services\Inventory\InventoryFactorVisualService())->brandLogoPath($brandKey);
        }
        $this->inventoryContextCache = array(
            'user_id' => $this->getMainWebsiteUserId(),
            'main_user_id' => $this->getMainWebsiteUserId(),
            'grid_id' => $this->verifiedInventoryGridId(),
            'brand_id' => $brandKey,
            'canonical_brand_id' => $brandKey,
            'branch_id' => trim((string) ($scope['branch_id'] ?? '')),
            'brand_name' => (string) ($scope['brand_name'] ?? ''),
            'brand_code' => (string) ($scope['brand_code'] ?? ''),
            'brand_logo_path' => $logoPath,
            'brand_logo_url' => $this->inventoryPublicFileUrl($logoPath),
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

        if ($this->restrictedLogisticsApi($roles)) {
            $this->inventoryContextCache['can_access'] = false;
            $this->inventoryContextCache['permissions'] = array();
        }
        return $this->inventoryContextCache;
    }

    private function restrictedLogisticsApi(array $roles): bool
    {
        $class = get_class($this);
        if (strpos($class, 'Api\\V1\\Inventory\\') !== 0) { return false; }
        // The dedicated Recovery Operator may only use recovery and standard profile/access APIs.
        if (!empty($roles) && !array_diff($roles, array('inventory_recovery_operator'))) {
            return !in_array($class, array(
                'Api\\V1\\Inventory\\InventoryDamageRecoveryApiController',
                'Api\\V1\\Inventory\\InventoryAccessApiController',
                'Api\\V1\\Inventory\\InventoryNotificationsApiController',
                'Api\\V1\\Inventory\\InventoryApiController',
            ), true);
        }
        if (!\App\Services\Inventory\InventoryLogisticsAccess::operationalOnly($roles)) { return false; }
        return !in_array($class, array(
            'Api\\V1\\Inventory\\InventoryLogisticsDocumentApiController',
            'Api\\V1\\Inventory\\InventoryLogisticsHandoverApiController',
            'Api\\V1\\Inventory\\InventoryAccessApiController',
            'Api\\V1\\Inventory\\InventoryNotificationsApiController',
            'Api\\V1\\Inventory\\InventoryApiController',
        ), true);
    }

    protected function getInventoryActiveScope(): array
    {
        if (is_array($this->inventoryScopeCache)) {
            return $this->inventoryScopeCache;
        }

        $userId = $this->resolveInventoryErpUserId();
        $requestedBrandId = $this->inventoryBrandKey($this->request->getGet('brand_id'));
        $requestedBranchId = \App\Services\ERP\FactorBranchId::normalize($this->request->getGet('branch_id'));
        $sessionBrandId = $this->inventoryBrandKey($this->getInventorySessionString('inventory_active_brand_id'));
        $sessionBranchId = $this->getInventorySessionString('inventory_active_branch_id');
        $contexts = $this->getInventoryAllowedContexts($userId);

        $selected = null;

        if ($requestedBrandId !== '' && $requestedBranchId !== '') {
            $selected = $this->findInventoryContext($contexts, $requestedBrandId, $requestedBranchId);
            if (!$selected) {
                $selected = $this->deniedInventoryScope();
            }
        } elseif ($requestedBrandId !== '') {
            $selected = $this->findInventoryContextForBrand($contexts, $requestedBrandId);
            if (!$selected) {
                $selected = $this->deniedInventoryScope();
            }
        } elseif ($requestedBranchId !== '') {
            $selected = $this->findInventoryContextForBranch($contexts, $requestedBranchId);
            if (!$selected) {
                $selected = $this->deniedInventoryScope();
            }
        }

        if (!$selected && $sessionBrandId !== '') {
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
            $selected = $this->deniedInventoryScope();
        }

        if (!empty($selected['can_access'])) {
            $this->setInventorySessionString('inventory_active_brand_id', $this->inventoryBrandKey($selected['canonical_brand_id'] ?? ($selected['brand_id'] ?? '')));
            $this->setInventorySessionString('inventory_active_branch_id', trim((string) ($selected['branch_id'] ?? '')));
        }

        $this->inventoryScopeCache = $selected;
        return $this->inventoryScopeCache;
    }

    protected function getInventoryContextOptions(int $userId, string $brandId, $branchId): array
    {
        $brandId = $this->inventoryBrandKey($brandId);
        $contexts = $this->getInventoryAllowedContexts($userId);
        $brands = array();
        $branches = array();

        foreach ($contexts as $ctx) {
            $bId = $this->inventoryBrandKey($ctx['canonical_brand_id'] ?? ($ctx['brand_id'] ?? ''));
            $brId = trim((string) ($ctx['branch_id'] ?? ''));

            if ($bId !== '' && !isset($brands[$bId])) {
                $logoPath = trim((string) ($ctx['logo_path'] ?? ''));
                if ($logoPath === '') {
                    $logoPath = (new \App\Services\Inventory\InventoryFactorVisualService())->brandLogoPath($bId);
                }
                $brands[$bId] = array(
                    'id' => $bId,
                    'brand_name' => (string) ($ctx['brand_name'] ?? $bId),
                    'brand_code' => (string) ($ctx['brand_code'] ?? $bId),
                    'logo_path' => $logoPath,
                    'logo_url' => $this->inventoryPublicFileUrl($logoPath),
                    'is_current' => $bId === $brandId ? 1 : 0,
                );
            }

            if ($bId === $brandId && $brId !== '') {
                $branches[$brId] = array(
                    'id' => $brId,
                    'branch_name' => (string) ($ctx['branch_name'] ?? $brId),
                    'branch_code' => (string) ($ctx['branch_code'] ?? ''),
                    'access_level' => (string) ($ctx['access_level'] ?? 'viewer'),
                    'is_current' => $brId === (string) $branchId ? 1 : 0,
                );
            }
        }

        if (empty($brands) && $brandId !== '') {
            $brands[$brandId] = array('id' => $brandId, 'brand_name' => $brandId, 'brand_code' => $brandId, 'is_current' => 1);
        }
        if (empty($branches) && (string) $branchId !== '') {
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

        // Factor session user id is the authorization identity.
        $resolvedFactorUserId = $this->resolveInventoryErpUserId();
        if ($resolvedFactorUserId > 0) {
            $userId = $resolvedFactorUserId;
        }

        if ($userId <= 0) {
            $this->inventoryAllowedContextsCache = $contexts;
            return $contexts;
        }

        try {
            $contexts = (new \App\Services\Inventory\InventoryModuleGrantService())->contexts($userId);
        } catch (\Throwable $e) {
            log_message('error', 'Inventory context lookup failed: ' . $e->getMessage());
            $contexts = array();
        }

        $this->inventoryAllowedContextsCache = array_values($contexts);
        return $this->inventoryAllowedContextsCache;
    }

    /**
     * Branches the current user may open in Inventory for this brand.
     * Comes from the existing Factor access contexts. An "all branches" grant
     * is already expanded there; this does not query Factor tables and does
     * not return every branch that merely belongs to the brand.
     *
     * @param array<string,mixed> $context
     * @return array<int,string>
     */
    protected function authorizedInventoryBranchIds(array $context): array
    {
        $brandId = $this->inventoryBrandKey($context['canonical_brand_id'] ?? ($context['brand_id'] ?? ''));
        $userId = (int) ($context['user_id'] ?? 0);
        $ids = array();
        foreach ($this->getInventoryAllowedContexts($userId) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rowBrand = $this->inventoryBrandKey($row['canonical_brand_id'] ?? ($row['brand_id'] ?? ''));
            if ($brandId === '' || $rowBrand !== $brandId) {
                continue;
            }
            if (isset($row['can_access']) && !(int) $row['can_access']) {
                continue;
            }
            if (strtolower((string) ($row['access_status'] ?? 'active')) !== 'active') {
                continue;
            }
            $branchId = \App\Services\ERP\FactorBranchId::normalize($row['branch_id'] ?? '');
            if ($branchId !== '') {
                $ids[$branchId] = $branchId;
            }
        }

        return array_values($ids);
    }

    protected function inventoryBrandKey($value): string
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($value);
    }

    protected function deniedInventoryScope(): array
    {
        return array(
            'brand_id' => '',
            'canonical_brand_id' => '',
            'branch_id' => '',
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

    protected function findInventoryContextForBrand(array $contexts, string $brandId)
    {
        $brandId = $this->inventoryBrandKey($brandId);
        if ($brandId === '') {
            return null;
        }
        $fallback = null;
        foreach ($contexts as $ctx) {
            $ctxBrand = $this->inventoryBrandKey($ctx['canonical_brand_id'] ?? ($ctx['brand_id'] ?? ''));
            if ($ctxBrand !== $brandId || trim((string) ($ctx['branch_id'] ?? '')) === '') {
                continue;
            }
            if (!empty($ctx['is_default'])) {
                return $ctx;
            }
            if ($fallback === null) {
                $fallback = $ctx;
            }
        }
        return $fallback;
    }

    protected function findInventoryContextForBranch(array $contexts, $branchId)
    {
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            return null;
        }
        foreach ($contexts as $ctx) {
            if ((string) ($ctx['branch_id'] ?? '') === $branchId) {
                return $ctx;
            }
        }
        return null;
    }

    protected function findInventoryContext(array $contexts, string $brandId, $branchId = '')
    {
        $brandId = $this->inventoryBrandKey($brandId);
        if ($brandId === '') {
            return null;
        }
        $branchId = \App\Services\ERP\FactorBranchId::normalize($branchId);
        if ($branchId === '') {
            return null;
        }

        foreach ($contexts as $ctx) {
            $ctxBrand = $this->inventoryBrandKey($ctx['canonical_brand_id'] ?? ($ctx['brand_id'] ?? ''));
            if ($ctxBrand === $brandId && (string) ($ctx['branch_id'] ?? '') === $branchId) {
                return $ctx;
            }
        }

        return null;
    }

    protected function getInventorySessionString(string $key): string
    {
        try {
            $session = service('session');
            return trim((string) $session->get($key));
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function setInventorySessionString(string $key, string $value): void
    {
        try {
            $session = service('session');
            $session->set($key, $value);
        } catch (\Throwable $e) {
            // Session is optional for local demo URLs.
        }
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

    /**
     * @return array<string,mixed>|null
     */
    protected function loadInventoryFactorUserRow(int $userId)
    {
        if ($userId <= 0) {
            return null;
        }
        try {
            $identity = (new \App\Services\Factor\FactorIdentityVerificationService())->lookup($userId, '');
            if (empty($identity['exists']) || empty($identity['id'])) {
                return null;
            }
            return array(
                'id' => (int) $identity['id'],
                'first_name' => (string) ($identity['first_name'] ?? ''),
                'last_name' => (string) ($identity['last_name'] ?? ''),
                'email' => (string) ($identity['email'] ?? ''),
                'phone' => (string) ($identity['phone'] ?? ''),
                'status' => (string) ($identity['status'] ?? ''),
                'image' => (string) ($identity['photo'] ?? ''),
            );
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected function resolveInventoryErpDb()
    {
        foreach (array('erp_db', 'erp', 'core', 'default') as $group) {
            try {
                $db = Database::connect($group);
                if ($this->isValidInventoryErpConnection($db)) {
                    return $db;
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

    protected function isValidInventoryErpConnection($db): bool
    {
        try {
            if (!method_exists($db, 'tableExists')) {
                return false;
            }
            return $db->tableExists('erp_requests')
                || $db->tableExists('erp_permissions')
                || $db->tableExists('erp_audit_logs');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function hasInventoryPermission($needles): bool
    {
        $needles = is_array($needles) ? $needles : array($needles);
        $roles = $this->resolveInventoryRoles();
        if ($this->restrictedLogisticsApi($roles)) { return false; }
        $permissions = $this->resolveInventoryPermissions($roles);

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
