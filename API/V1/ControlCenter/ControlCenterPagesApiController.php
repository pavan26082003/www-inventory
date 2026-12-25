<?php

namespace Api\V1\ControlCenter;

use App\Libraries\ControlCenter\RequestTrace;

/**
 * Read APIs for Control Center screens.
 * Other software can call the same /api/v1/control-center/page/* URLs.
 * PHP 7.4 compatible.
 */
class ControlCenterPagesApiController extends ControlCenterApiController
{
    /** @var array<string,mixed> */
    protected $localQuery = array();

    /**
     * Supply query params for in-process invokes (no HTTP GET).
     *
     * @param array $query
     * @return $this
     */
    public function withLocalQuery(array $query)
    {
        $this->localQuery = $query;
        return $this;
    }

    public function overview()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $search = $this->q('q');
        $brands = $this->workspaceBrands($search);
        $isAdmin = control_center_is_admin($this->login_user);

        if ($isAdmin) {
            $snapshot = $this->ccModel->getCommandCenterSnapshot();
            $summary = $snapshot['summary'];
        } else {
            $snapshot = array('summary' => array(), 'kpis' => array());
            $summary = array(
                'brands' => count($brands),
                'branches' => 0,
                'active_brands' => 0,
            );
            foreach ($brands as $brand) {
                $summary['branches'] += (int) ($brand['branch_count'] ?? 0);
                if (strtolower((string) ($brand['status'] ?? '')) === 'active') {
                    $summary['active_brands']++;
                }
            }
            $snapshot['summary'] = $summary;
        }

        return $this->ok(array(
            'pageTitle' => 'DUDE Control Center',
            'ccActiveNav' => 'overview',
            'summary' => $summary,
            'snapshot' => $snapshot,
            'brands' => $brands,
            'search' => $search,
            // Reuse the already-fetched list (views do not use a separate allBrands query).
            'allBrands' => ($search === '') ? $brands : $this->ccModel->listBrandsLite('', $scope),
            'planStats' => $isAdmin ? $this->ccModel->getSubscriptionPlanStats() : array(),
            'ccIsAdmin' => $isAdmin,
        ), 'Overview loaded.');
    }

    public function analytics()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $days = (int) $this->q('days');
        if (!in_array($days, array(7, 14, 30, 60, 90), true)) {
            $days = 30;
        }

        return $this->ok(array(
            'pageTitle' => 'Analytics · Control Center',
            'ccActiveNav' => 'analytics',
            'analytics' => $this->ccModel->getPlatformAnalytics($days),
            'days' => $days,
            'ccIsAdmin' => true,
        ), 'Analytics loaded.');
    }

    public function subscriptions()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $filters = array(
            'brand_id' => control_center_normalize_brand_id($this->q('brand_id')),
            'status' => $this->q('status'),
            'module' => $this->q('module'),
            'q' => $this->q('q'),
            'scope' => $this->q('scope'),
            'integration_mode' => $this->q('integration_mode'),
            'expiring' => $this->q('expiring'),
            'plan' => $this->q('plan'),
        );

        return $this->ok(array(
            'pageTitle' => 'Subscriptions · Control Center',
            'ccActiveNav' => 'subscriptions',
            'filters' => $filters,
            'subscriptions' => $this->ccModel->listSubscriptions($filters),
            'stats' => $this->ccModel->getSubscriptionStats($filters),
            'planStats' => $this->ccModel->getSubscriptionPlanStats(),
            'live' => $this->ccModel->getLiveMetrics(14, array(
                'brand_id' => $filters['brand_id'],
                'module' => $filters['module'],
            )),
            'brands' => $this->ccModel->listBrandsLite(''),
            'modules' => $this->ccModel->listCatalogueModules(),
            'modes' => $this->ccModel->listIntegrationModes(),
            'plans' => control_center_subscription_plans(),
        ), 'Subscriptions loaded.');
    }

    public function access()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        // Empty branch_id means "no filter" (show every branch scope).
        // Empty branch filter means show every branch scope.
        $rawBranchFilter = trim((string) $this->q('branch_id'));
        $filters = array(
            'brand_id' => control_center_normalize_brand_id($this->q('brand_id')),
            'branch_id' => $rawBranchFilter === ''
                ? ''
                : (function_exists('control_center_normalize_branch_id')
                    ? control_center_normalize_branch_id($rawBranchFilter)
                    : strtoupper($rawBranchFilter)),
            'module' => $this->q('module'),
            'status' => $this->q('status'),
            'access_level' => $this->q('access_level'),
            'q' => $this->q('q'),
        );

        return $this->ok(array(
            'pageTitle' => 'Access · Control Center',
            'ccActiveNav' => 'access',
            'filters' => $filters,
            'rows' => $this->ccModel->listBrandAccessSummary($filters),
            'brands' => $this->ccModel->listBrandsLite(''),
            'modules' => $this->ccModel->listCatalogueModules(),
            'brandBranchesUrl' => get_uri('api/v1/control-center/brand-branches'),
        ), 'Access loaded.');
    }

    public function settings()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $section = strtolower($this->q('section'));
        if (!in_array($section, array('general', 'subscriptions', 'access', 'monitoring', 'owner_ui'), true)) {
            $section = 'general';
        }

        $stats = $this->ccModel->getSubscriptionStats();
        $summary = $this->ccModel->getSummaryCounts();
        // Full live metrics (trends/activity) only on Monitoring; other tabs need light KPIs.
        if ($section === 'monitoring') {
            $live = $this->ccModel->getLiveMetrics(14);
        } else {
            $live = array(
                'kpis' => array(
                    'expiring_soon' => isset($stats['expiring']) && is_array($stats['expiring'])
                        ? count($stats['expiring'])
                        : 0,
                    'requests_open' => 0,
                ),
            );
        }

        return $this->ok(array(
            'pageTitle' => 'Settings · Control Center',
            'ccActiveNav' => 'settings',
            'section' => $section,
            'stats' => $stats,
            'live' => $live,
            'summary' => $summary,
            'brands' => $this->ccModel->listBrandsLite(''),
            'modules' => $this->ccModel->listCatalogueModules(),
            'ownerNavCatalogue' => function_exists('control_center_owner_nav_catalogue')
                ? array_values(control_center_owner_nav_catalogue())
                : array(),
            'ownerNavKeys' => $this->ccModel->getOwnerNavModuleKeys(),
            'saveOwnerNavUrl' => get_uri('api/v1/control-center/save-owner-nav'),
        ), 'Settings loaded.');
    }

    public function activity()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $brandId = control_center_normalize_brand_id($this->q('brand_id'));
        $module = $this->q('module');
        $filters = array(
            'brand_id' => $brandId,
            'module' => $module,
            'action' => $this->q('action'),
            'status' => $this->q('status'),
            'q' => $this->q('q'),
        );

        return $this->ok(array(
            'pageTitle' => 'Activity · Control Center',
            'ccActiveNav' => 'activity',
            'activity' => $this->ccModel->listRecentActivity(80, $brandId, $filters),
            'requests' => $this->ccModel->listRecentRequests(50, $brandId, $filters),
            'brands' => $this->ccModel->listBrandsLite(''),
            'modules' => $this->ccModel->listCatalogueModules(),
            'filters' => $filters,
            'brandId' => $brandId,
            'live' => $this->ccModel->getLiveMetrics(14, array(
                'brand_id' => $brandId,
                'module' => $module,
            )),
        ), 'Activity loaded.');
    }

    public function ios_tracking()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $this->ccModel->ensureIosTrackingSchema();

        $brandId = control_center_normalize_brand_id($this->q('brand_id'));
        $poolView = strtolower(trim((string) $this->q('pool')));
        if (!in_array($poolView, array('', 'all', 'unassigned', 'assigned', 'links', 'events'), true)) {
            $poolView = '';
        }
        $filters = array(
            'brand_id' => $brandId,
            'branch_id' => trim((string) $this->q('branch_id')),
            'module_key' => strtolower(trim((string) $this->q('module_key'))),
            'status' => strtolower(trim((string) $this->q('status'))),
            'q' => trim((string) $this->q('q')),
            'pool' => $poolView,
        );

        $unassignedNodes = array();
        $assignedNodes = array();
        $poolUnassignedTotal = 0;
        $poolAssignedTotal = 0;
        try {
            if (class_exists('\\App\\Models\\IOS\\IOS_Model')) {
                $iosModel = new \App\Models\IOS\IOS_Model();
                $u = $iosModel->listByAssignStatus('UNASSIGNED');
                $a = $iosModel->listByAssignStatus('ASSIGNED');
                $unassignedNodes = isset($u['nodes']) && is_array($u['nodes']) ? $u['nodes'] : array();
                $assignedNodes = isset($a['nodes']) && is_array($a['nodes']) ? $a['nodes'] : array();
                $poolUnassignedTotal = count($unassignedNodes);
                $poolAssignedTotal = count($assignedNodes);
            }
        } catch (\Throwable $e) {
            $unassignedNodes = array();
            $assignedNodes = array();
            $poolUnassignedTotal = 0;
            $poolAssignedTotal = 0;
        }

        $links = $this->ccModel->listIosLinks($filters);
        $linkByNode = array();
        foreach ($this->ccModel->listIosLinks(array()) as $linkRow) {
            $nid = trim((string) ($linkRow['ios_node_id'] ?? ''));
            if ($nid !== '') {
                $linkByNode[$nid] = $linkRow;
            }
        }

        $q = trim((string) ($filters['q'] ?? ''));
        $qLower = strtolower($q);
        $filterPoolNode = static function (array $nodes) use ($qLower) {
            if ($qLower === '') {
                return $nodes;
            }
            $out = array();
            foreach ($nodes as $node) {
                $hay = strtolower(
                    (string) ($node['node_id'] ?? '') . ' ' .
                    (string) ($node['product_name'] ?? '') . ' ' .
                    (string) ($node['model_name'] ?? '') . ' ' .
                    (string) ($node['serial_number'] ?? '')
                );
                if (strpos($hay, $qLower) !== false) {
                    $out[] = $node;
                }
            }
            return $out;
        };

        $unassignedNodes = $filterPoolNode($unassignedNodes);
        $assignedNodes = $filterPoolNode($assignedNodes);

        // Attach CC link metadata onto assigned pool rows.
        foreach ($assignedNodes as &$assignedNode) {
            $nid = trim((string) ($assignedNode['node_id'] ?? ''));
            $assignedNode['link'] = ($nid !== '' && isset($linkByNode[$nid])) ? $linkByNode[$nid] : null;
        }
        unset($assignedNode);

        // Optional brand/branch/module filter on assigned pool via linked rows.
        if ($brandId !== '' || $filters['branch_id'] !== '' || $filters['module_key'] !== '') {
            $assignedNodes = array_values(array_filter($assignedNodes, static function ($node) use ($brandId, $filters) {
                $link = isset($node['link']) && is_array($node['link']) ? $node['link'] : null;
                if (!$link) {
                    return false;
                }
                if ($brandId !== '' && strcasecmp((string) ($link['brand_id'] ?? ''), $brandId) !== 0) {
                    return false;
                }
                if ($filters['branch_id'] !== '' && strcasecmp((string) ($link['branch_id'] ?? ''), $filters['branch_id']) !== 0) {
                    return false;
                }
                if ($filters['module_key'] !== '' && strcasecmp((string) ($link['module_key'] ?? ''), $filters['module_key']) !== 0) {
                    return false;
                }
                return true;
            }));
        }

        $stats = $this->ccModel->getIosLinkStats();
        $requirement = $this->ccModel->getIosRequirementStats();

        return $this->ok(array(
            'pageTitle' => 'IOS tracking · Control Center',
            'ccActiveNav' => 'ios-tracking',
            'links' => $links,
            'events' => $this->ccModel->listIosLinkEvents(0, 40),
            'stats' => $stats,
            'requirement' => $requirement,
            'unassignedNodes' => $unassignedNodes,
            'assignedNodes' => $assignedNodes,
            'pool' => array(
                'unassigned' => $poolUnassignedTotal,
                'assigned' => $poolAssignedTotal,
                'unassigned_filtered' => count($unassignedNodes),
                'assigned_filtered' => count($assignedNodes),
                'nodesUrl' => base_url('API/V1/IOS/nodes.php'),
            ),
            'brands' => $this->ccModel->listBrandsLite(''),
            'modules' => $this->ccModel->listCatalogueModules(),
            'filters' => $filters,
            'brandId' => $brandId,
            'poolView' => $poolView !== '' ? $poolView : 'all',
            'iosApiBase' => base_url('API/V1/IOS/'),
        ), 'IOS tracking loaded.');
    }

    public function ios_assign_form()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $this->ccModel->ensureIosTrackingSchema();

        $nodes = array();
        try {
            if (class_exists('\\App\\Models\\IOS\\IOS_Model')) {
                $iosModel = new \App\Models\IOS\IOS_Model();
                $result = $iosModel->listByAssignStatus('UNASSIGNED');
                $nodes = isset($result['nodes']) && is_array($result['nodes']) ? $result['nodes'] : array();
            }
        } catch (\Throwable $e) {
            $nodes = array();
        }

        $brands = $this->ccModel->listBrandsLite('');
        $modules = $this->ccModel->listCatalogueModules();

        return $this->ok(array(
            'nodes' => $nodes,
            'brands' => $brands,
            'modules' => $modules,
            'selectedBrandId' => control_center_normalize_brand_id($this->q('brand_id')),
            'selectedBranchId' => trim((string) $this->q('branch_id')),
            'selectedModuleKey' => strtolower(trim((string) $this->q('module_key'))),
            'selectedNodeId' => trim((string) $this->q('ios_node_id')),
            'branchesUrl' => get_uri('api/v1/control-center/brand-branches'),
            'assignUrl' => get_uri('api/v1/control-center/assign-ios-link'),
        ), 'IOS assign form loaded.');
    }

    public function ios_detail()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $this->ccModel->ensureIosTrackingSchema();
        $id = (int) $this->q('id');
        $link = $this->ccModel->getIosLink($id);
        $events = $id > 0 ? $this->ccModel->listIosLinkEvents($id, 80) : array();

        return $this->ok(array(
            'link' => $link,
            'events' => $events,
            'releaseUrl' => get_uri('api/v1/control-center/release-ios-link'),
        ), 'IOS link detail loaded.');
    }

    public function brands()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $search = $this->q('q');
        $status = $this->q('status');
        $allBrands = $this->workspaceBrands($search);
        $brands = $allBrands;
        if ($status !== '') {
            $brands = array_values(array_filter($allBrands, static function ($row) use ($status) {
                return strcasecmp((string) ($row['status'] ?? ''), $status) === 0;
            }));
        }

        $brandStats = array(
            'total' => count($allBrands),
            'active' => 0,
            'inactive' => 0,
            'suspended' => 0,
            'branches' => 0,
            'apps' => 0,
            'users' => 0,
        );
        foreach ($allBrands as $row) {
            $rowStatus = strtolower((string) ($row['status'] ?? ''));
            if (isset($brandStats[$rowStatus])) {
                $brandStats[$rowStatus]++;
            }
            $brandStats['branches'] += (int) ($row['branch_count'] ?? 0);
            $brandStats['apps'] += (int) ($row['app_count'] ?? 0);
            $brandStats['users'] += (int) ($row['user_count'] ?? 0);
        }

        return $this->ok(array(
            'pageTitle' => 'Brands · Control Center',
            'ccActiveNav' => 'brands',
            'brands' => $brands,
            'brandStats' => $brandStats,
            'search' => $search,
            'status' => $status,
            'ccIsAdmin' => control_center_is_admin($this->login_user),
            'ccUserId' => (int) ($this->login_user->id ?? 0),
        ), 'Brands loaded.');
    }

    public function branches()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $filters = array(
            'brand_id' => control_center_normalize_brand_id($this->q('brand_id')),
            'status' => $this->q('status'),
            'q' => $this->q('q'),
            'owner_user_id' => control_center_is_admin($this->login_user)
                ? 0
                : control_center_owner_scope_user_id($this->login_user),
        );
        // Non-admin: show owned branches + branches for brands granted via user_module_access.
        $workspaceBrandLite = $this->workspaceBrandsLite('');
        if (!control_center_is_admin($this->login_user)) {
            $filters['owner_user_id'] = 0;
            $allowedBrandKeys = array();
            foreach ($workspaceBrandLite as $b) {
                foreach (array($b['id'] ?? '', $b['brand_id'] ?? '', $b['brand_code'] ?? '') as $k) {
                    $k = strtoupper(trim((string) $k));
                    if ($k !== '') {
                        $allowedBrandKeys[$k] = true;
                    }
                }
            }
        } else {
            $allowedBrandKeys = null;
        }
        $statsFilters = $filters;
        unset($statsFilters['status']);
        $allBranches = $this->ccModel->listAllBranches($statsFilters);
        if (is_array($allowedBrandKeys)) {
            $allBranches = array_values(array_filter($allBranches, static function ($row) use ($allowedBrandKeys) {
                $brandId = strtoupper(trim((string) ($row['brand_id'] ?? '')));
                return $brandId !== '' && isset($allowedBrandKeys[$brandId]);
            }));
        }
        $branchStats = array(
            'total' => count($allBranches),
            'active' => 0,
            'inactive' => 0,
            'head_offices' => 0,
            'brands' => 0,
        );
        $brandIds = array();
        foreach ($allBranches as $row) {
            $rowStatus = strtolower((string) ($row['status'] ?? ''));
            if ($rowStatus === 'active') {
                $branchStats['active']++;
            } elseif ($rowStatus === 'inactive') {
                $branchStats['inactive']++;
            }
            if (!empty($row['is_head_office'])) {
                $branchStats['head_offices']++;
            }
            $brandId = control_center_normalize_brand_id($row['brand_id'] ?? '');
            if ($brandId !== '') {
                $brandIds[$brandId] = true;
            }
        }
        $branchStats['brands'] = count($brandIds);

        $listedBranches = $this->ccModel->listAllBranches($filters);
        if (is_array($allowedBrandKeys)) {
            $listedBranches = array_values(array_filter($listedBranches, static function ($row) use ($allowedBrandKeys) {
                $brandId = strtoupper(trim((string) ($row['brand_id'] ?? '')));
                return $brandId !== '' && isset($allowedBrandKeys[$brandId]);
            }));
        }

        return $this->ok(array(
            'pageTitle' => 'Branches · Control Center',
            'ccActiveNav' => 'branches',
            'filters' => $filters,
            'branches' => $listedBranches,
            'branchStats' => $branchStats,
            'brands' => $workspaceBrandLite,
            'ccIsAdmin' => control_center_is_admin($this->login_user),
            'ccUserId' => (int) ($this->login_user->id ?? 0),
        ), 'Branches loaded.');
    }

    public function modules()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $search = $this->q('q');
        $status = strtolower($this->q('status'));
        $allModules = $this->ccModel->listSoftwareModules();
        $stats = array('total' => count($allModules), 'active' => 0, 'coming_soon' => 0, 'inactive' => 0);
        foreach ($allModules as $row) {
            $rowStatus = strtolower((string) ($row['status'] ?? ''));
            if ($rowStatus === 'active') {
                $stats['active']++;
            } elseif ($rowStatus === 'coming_soon') {
                $stats['coming_soon']++;
            } else {
                $stats['inactive']++;
            }
        }

        return $this->ok(array(
            'pageTitle' => 'Modules · Control Center',
            'ccActiveNav' => 'modules',
            'modules' => $this->ccModel->listSoftwareModules($search, $status),
            'moduleStats' => $stats,
            'search' => $search,
            'status' => $status,
            'ccIsAdmin' => true,
        ), 'Modules loaded.');
    }

    public function module_form()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $id = (int) $this->q('id');
        return $this->ok(array(
            'module' => $id > 0 ? $this->ccModel->getSoftwareModule($id) : array(),
        ), 'Module form loaded.');
    }

    public function ownership()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $search = $this->q('q');
        $rows = $this->ccModel->listBrandOwnerHistory($search);
        $transferCount = $search === '' ? count($rows) : count($this->ccModel->listBrandOwnerHistory(''));

        return $this->ok(array(
            'pageTitle' => 'Ownership · Control Center',
            'ccActiveNav' => 'ownership',
            'history' => $rows,
            'search' => $search,
            'transferCount' => $transferCount,
            'ccIsAdmin' => true,
        ), 'Ownership loaded.');
    }

    public function user_access()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $filters = array(
            'brand_id' => control_center_normalize_brand_id($this->q('brand_id')),
            'status' => $this->q('status'),
            'q' => $this->q('q'),
        );

        return $this->ok(array(
            'pageTitle' => 'User access · Control Center',
            'ccActiveNav' => 'roles',
            'rows' => $this->ccModel->listUserModuleRoles($filters),
            'stats' => $this->ccModel->getUserModuleRoleStats(),
            'filters' => $filters,
            'brands' => $this->ccModel->listErpAccessBrands(),
            'ccIsAdmin' => true,
        ), 'User access loaded.');
    }

    public function user_role_form()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $userId = (int) $this->q('user_id');
        $brandId = control_center_normalize_brand_id($this->q('brand_id'));
        $id = (int) $this->q('id');
        $mode = strtolower(trim((string) $this->q('mode')));
        $row = $id > 0 ? $this->ccModel->getUserModuleRole($id) : array();
        if (!empty($row['id'])) {
            $userId = (int) ($row['user_id'] ?? $userId);
            $brandId = (string) ($row['brand_id'] ?? $brandId);
        }
        $grants = array();
        if ($userId > 0 && $brandId !== '') {
            $grants = $this->ccModel->listUserModuleRoles(array(
                'user_id' => $userId,
                'brand_id' => $brandId,
            ));
            if ($grants && (empty($row['user_name']) || empty($row['user_email']))) {
                $row = array_merge($row, $grants[0]);
            }
        }

        // Hydrate person details when the grant join left name/email empty.
        if ($userId > 0) {
            $people = $this->ccModel->listUsersByIds(array($userId));
            $person = $people[0] ?? array();
            if (!$person) {
                try {
                    $person = $this->ccModel->fetchOnePublicUser($userId);
                } catch (\Throwable $e) {
                    $person = array();
                }
            }
            if ($person) {
                $display = trim((string) ($person['display_name'] ?? ''));
                if ($display === '') {
                    $display = trim((string) (($person['first_name'] ?? '') . ' ' . ($person['last_name'] ?? '')));
                }
                if ($display === '' && !empty($person['email'])) {
                    $display = (string) $person['email'];
                }
                if (empty($row['user_name']) && $display !== '') {
                    $row['user_name'] = $display;
                }
                if (empty($row['user_email']) && !empty($person['email'])) {
                    $row['user_email'] = (string) $person['email'];
                }
                if (empty($row['user_status']) && !empty($person['status'])) {
                    $row['user_status'] = (string) $person['status'];
                }
                if (empty($row['external_user_id'])) {
                    $row['external_user_id'] = (int) ($person['id'] ?? $userId);
                }
            }
            if (empty($row['user_name'])) {
                $row['user_name'] = control_center_grid_id_for_user($userId) ?: 'Unmapped user';
            }
            if (empty($row['user_id'])) {
                $row['user_id'] = $userId;
            }
            // grid_id is what the form posts and displays.
            $row['grid_id'] = (string) ($row['grid_id'] ?? '') !== '' ? $row['grid_id'] : (string) control_center_grid_id_for_user($userId);
        }

        $isAdd = ($mode === 'add') || ($userId <= 0 && empty($grants));
        $brands = array();
        $modules = array();
        $branches = array();
        foreach ($this->ccModel->listBrandsLite() as $brand) {
            $code = trim((string) (($brand['brand_code'] ?? '') !== '' ? $brand['brand_code'] : ($brand['id'] ?? '')));
            if ($code === '') {
                continue;
            }
            $brands[] = array(
                'id' => $code,
                'brand_code' => $code,
                'brand_name' => (string) ($brand['brand_name'] ?? ''),
                'brandlogo' => (string) ($brand['brandlogo'] ?? ''),
                'brand_logo_url' => function_exists('control_center_brand_logo_url')
                    ? control_center_brand_logo_url(
                        (string) ($brand['brandlogo'] ?? ''),
                        function_exists('control_center_brand_logo_grid') ? control_center_brand_logo_grid($brand) : ''
                    )
                    : '',
                'numeric_id' => (int) ($brand['id'] ?? 0),
            );
        }
        // Catalogue modules with logos for the grant picker.
        $modules = $this->ccModel->listCatalogueModules();
        if ($brandId !== '') {
            $branches = $this->ccModel->listBranches($brandId);
        }

        $checkedModules = array();
        foreach ($grants as $grantRow) {
            $mk = strtolower(trim((string) ($grantRow['module_key'] ?? '')));
            if ($mk !== '') {
                $checkedModules[$mk] = true;
            }
        }
        if ($userId > 0 && $brandId !== '') {
            try {
                foreach ($this->ccModel->listUserModuleAccess(array(
                    'brand_id' => $brandId,
                    'q' => (string) $userId,
                )) as $accessRow) {
                    if ((int) ($accessRow['user_id'] ?? 0) !== $userId) {
                        continue;
                    }
                    foreach ($this->ccModel->decodeModuleAccessMap($accessRow['module_access'] ?? '[]') as $mk) {
                        if ($mk !== '') {
                            $checkedModules[$mk] = true;
                        }
                    }
                }
            } catch (\Throwable $e) {
                // keep grant-derived keys
            }
        }

        return $this->ok(array(
            'mode' => $isAdd ? 'add' : 'edit',
            'row' => $row,
            'userId' => $userId,
            'brandId' => $brandId,
            'grants' => $grants,
            'brands' => $brands,
            'modules' => $modules,
            'branches' => $branches,
            'checkedModules' => array_keys($checkedModules),
            'levelOptions' => array('owner', 'admin', 'manager', 'operator', 'viewer', 'restricted'),
            'searchUsersUrl' => get_uri('api/v1/control-center/search-users'),
            'userModuleGrantsUrl' => get_uri('api/v1/control-center/user-module-grants'),
            'brandBranchesUrl' => get_uri('api/v1/control-center/brand-branches'),
            'createAccessUrl' => get_uri('api/v1/control-center/create-user-access'),
            'saveModulesUrl' => get_uri('api/v1/control-center/save-user-modules'),
            'saveUserAccessUrl' => get_uri('api/v1/control-center/save-user-access'),
        ), 'User access form loaded.');
    }

    public function owner_transfer_form()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $brandId = control_center_normalize_brand_id($this->q('brand_id'));
        $brands = $this->ccModel->listBrandsLite();
        $ownerIds = array();
        foreach ($brands as $brand) {
            $ownerId = function_exists('control_center_brand_owner_id')
                ? control_center_brand_owner_id($brand)
                : (function_exists('control_center_brand_owner_id') ? (int) control_center_brand_owner_id($brand) : 0);
            if ($ownerId > 0) {
                $ownerIds[$ownerId] = $ownerId;
            }
        }
        $owners = array();
        foreach ($this->ccModel->listUsersByIds(array_values($ownerIds)) as $person) {
            $owners[(int) $person['id']] = $person;
        }

        return $this->ok(array(
            'brands' => $brands,
            'owners' => $owners,
            'selectedBrandId' => $brandId,
        ), 'Ownership form loaded.');
    }

    public function brand_detail()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brand = $this->ownedBrand($this->q('id'));
        if ($brand instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $brand;
        }
        $ownerId = function_exists('control_center_brand_owner_id')
            ? control_center_brand_owner_id($brand)
            : 0;
        $owner = array();
        if ($ownerId > 0) {
            $people = $this->ccModel->listUsersByIds(array($ownerId));
            $owner = $people[0] ?? array();
        }

        return $this->ok(array(
            'brand' => $brand,
            'owner' => $owner,
            'ccIsAdmin' => control_center_is_admin($this->login_user),
            'ccCanManage' => control_center_can_manage_brand($brand, $this->login_user),
        ), 'Brand detail loaded.');
    }

    public function brand($brandId = '')
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        $brandId = control_center_normalize_brand_id($brandId);
        $brand = $this->ownedBrand($brandId);
        if ($brand instanceof \CodeIgniter\HTTP\ResponseInterface) {
            return $brand;
        }

        $isAdmin = control_center_is_admin($this->login_user);
        $canManage = control_center_can_manage_brand($brand, $this->login_user);
        $tab = strtolower($this->q('tab'));
        $allowedTabs = $isAdmin
            ? array('overview', 'branches', 'applications', 'users', 'access', 'audit')
            : array('overview', 'branches');
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'overview';
        }

        $brandUsers = array();
        if ($isAdmin && $tab === 'users') {
            try {
                $brandUsers = $this->ccModel->listBrandUsersFromModuleAccess($brandId);
            } catch (\Throwable $e) {
                log_message('error', 'listBrandUsersFromModuleAccess failed: ' . $e->getMessage());
                $brandUsers = array();
            }
        }

        if ($canManage || $isAdmin) {
            $branches = $this->ccModel->listBranches($brandId);
        } else {
            // Granted (view-only) users: only branches from user_module_access.
            $liteBranches = $this->ccModel->listAccessibleBranchesForBrand($this->login_user, $brandId);
            $byId = array();
            foreach ($this->ccModel->listBranches($brandId) as $row) {
                $byId[strtoupper(trim((string) ($row['id'] ?? '')))] = $row;
            }
            $branches = array();
            foreach ($liteBranches as $lite) {
                $id = strtoupper(trim((string) ($lite['branch_id'] ?? '')));
                if ($id !== '' && isset($byId[$id])) {
                    $branches[] = $byId[$id];
                }
            }
        }

        return $this->ok(array(
            'pageTitle' => ($brand['brand_name'] ?? 'Brand') . ' · Control Center',
            'ccActiveNav' => 'brands',
            'brand' => $brand,
            'activeTab' => $tab,
            'branches' => $branches,
            'applications' => $isAdmin ? $this->ccModel->listBrandApplications($brandId) : array(),
            'brandUsers' => $brandUsers,
            'allBrands' => $this->workspaceBrandsLite(''),
            'activity' => $isAdmin ? $this->ccModel->listRecentActivity(12, $brandId) : array(),
            'subscriptions' => $isAdmin ? $this->ccModel->listSubscriptions(array('brand_id' => $brandId)) : array(),
            'ccIsAdmin' => $isAdmin,
            'ccCanManage' => $canManage,
            'ccUserId' => (int) ($this->login_user->id ?? 0),
        ), 'Brand loaded.');
    }

    public function application_access($brandId = '', $moduleKey = '')
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $brandId = control_center_normalize_brand_id($brandId);
        $moduleKey = trim((string) $moduleKey);
        $brand = $this->ccModel->getBrand($brandId);
        $bundle = $this->ccModel->getApplicationAccessBundle($brandId, $moduleKey);
        if (empty($brand['id']) || empty($bundle['module']['id'])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Application access was not found.',
            ));
        }

        return $this->ok(array(
            'pageTitle' => $brand['brand_name'] . ' / ' . $bundle['module']['module_name'],
            'ccActiveNav' => 'brands',
            'brand' => $brand,
            'module' => $bundle['module'],
            'brandSubscription' => $bundle['brand_subscription'],
            'branches' => $bundle['branches'],
            'permissions' => $bundle['permissions'],
        ), 'Application access loaded.');
    }

    public function brand_form()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        try {
            $id = control_center_normalize_brand_id($this->q('id'));
            $brand = $id !== '' ? $this->ccModel->getBrandLite($id) : array();
            if ($id !== '' && !control_center_can_manage_brand($brand, $this->login_user)) {
                return $this->response->setStatusCode(403)->setJSON(array(
                    'success' => false,
                    'message' => 'Forbidden.',
                ));
            }

            $existingBrandCode = (string) ($brand['brand_id'] ?? '');
            $previewBrandCode = ($id !== '' && $existingBrandCode !== '')
                ? $existingBrandCode
                : $this->ccModel->issueBrandCodePreview();

            $ownerUserId = function_exists('control_center_brand_owner_id')
                ? (int) control_center_brand_owner_id($brand)
                : 0;
            $ownerLabel = '';
            if ($ownerUserId > 0) {
                $people = $this->ccModel->listUsersByIds(array($ownerUserId));
                $person = $people[0] ?? array();
                $ownerLabel = trim((string) ($person['display_name'] ?? ''));
                if ($ownerLabel === '') {
                    $ownerLabel = trim((string) ($person['email'] ?? ''));
                }
                if (!empty($person['email']) && $ownerLabel !== '' && stripos($ownerLabel, (string) $person['email']) === false) {
                    $ownerLabel .= ' · ' . $person['email'];
                }
                if ($ownerLabel !== '') {
                    $ownerLabel .= ' · #' . $ownerUserId;
                }
            }

            return $this->ok(array(
                'brand' => $brand,
                'previewBrandCode' => $previewBrandCode,
                'ownerUserId' => $ownerUserId,
                'ownerLabel' => $ownerLabel,
                'ccIsAdmin' => control_center_is_admin($this->login_user),
            ), 'Brand form loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'brand_form failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => 'Brand form failed: ' . $e->getMessage(),
            ));
        }
    }

    public function branch_form()
    {
        $denied = $this->requireControlCenterApiAccess();
        if ($denied) {
            return $denied;
        }

        try {
            $brandId = control_center_normalize_brand_id($this->q('brand_id'));
            // Form "id" is branches PK — empty means create (do not map empty → "all").
            $branchId = function_exists('control_center_normalize_branch_pk')
                ? control_center_normalize_branch_pk($this->q('id'))
                : strtoupper(trim((string) $this->q('id')));
            $mandatoryRaw = strtolower(trim((string) $this->q('mandatory')));
            $mandatory = ($mandatoryRaw === '1' || $mandatoryRaw === 'true' || $mandatoryRaw === 'yes');
            $branch = $branchId !== '' ? $this->ccModel->getBranch($branchId) : array();
            if (!empty($branch['brand_id'])) {
                $brandId = control_center_normalize_brand_id($branch['brand_id']);
            }
            $selectedBrand = array();
            if ($brandId !== '') {
                $selectedBrand = $this->ccModel->getBrandLite($brandId);
                if (!control_center_can_manage_brand($selectedBrand, $this->login_user)) {
                    return $this->response->setStatusCode(403)->setJSON(array(
                        'success' => false,
                        'message' => 'Forbidden.',
                    ));
                }
                // Prefer public brand code for the locked picker / save payload.
                $publicCode = control_center_normalize_brand_id($selectedBrand['brand_code'] ?? ($selectedBrand['brand_id'] ?? ''));
                if ($publicCode !== '' && !ctype_digit($publicCode)) {
                    $brandId = $publicCode;
                }
            }
            // Mandatory first-branch only applies to create (not edit).
            if (!empty($branch['id'])) {
                $mandatory = false;
            }

            return $this->ok(array(
                'brands' => $this->ccModel->listBrandsLite('', control_center_owner_scope_user_id($this->login_user)),
                'selectedBrandId' => $brandId,
                'selectedBrand' => $selectedBrand,
                'branch' => $branch,
                'mandatory' => $mandatory,
                'ccIsAdmin' => control_center_is_admin($this->login_user),
            ), 'Branch form loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'branch_form failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => 'Branch form failed: ' . $e->getMessage(),
            ));
        }
    }

    public function subscription_detail()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $brandId = control_center_normalize_brand_id($this->q('brand_id'));
        $filters = array(
            'status' => $this->q('status'),
            'module' => $this->q('module'),
            'plan' => $this->q('plan'),
            'scope' => $this->q('scope'),
            'expiring' => $this->q('expiring'),
        );

        return $this->ok(array(
            'detail' => $this->ccModel->getBrandSubscriptionDetail($brandId, $filters),
        ), 'Subscription detail loaded.');
    }

    public function access_form()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $id = (int) $this->q('id');
        $brandId = control_center_normalize_brand_id($this->q('brand_id'));
        $branchId = function_exists('control_center_normalize_branch_id')
            ? control_center_normalize_branch_id($this->q('branch_id'))
            : strtoupper(trim((string) $this->q('branch_id')));
        $prefillUserId = (int) $this->q('user_id');
        $editBrand = $this->q('edit_brand') === '1';
        $brandScope = $this->q('scope') === 'brand' || $editBrand;
        $brandEdit = array();
        $row = array();

        if ($brandScope && $brandId !== '' && $id <= 0) {
            $brandEdit = $this->ccModel->getBrandAccessForEdit($brandId, $branchId);
            if (!empty($brandEdit['brand_id'])) {
                $row = $brandEdit;
                $prefillUserId = (int) ($brandEdit['user_id'] ?? 0);
                $branchId = (string) ($brandEdit['branch_id'] ?? $branchId);
            }
        } elseif ($brandScope && $brandId === '' && $id <= 0) {
            // New brand/branch/module entitlement (no ERP user picker).
            $brandEdit = array(
                'id' => 0,
                'user_id' => 0,
                'brand_id' => '',
                'branch_id' => '',
                'access_status' => 'active',
                'module_keys' => array(),
            );
            $row = $brandEdit;
        }

        if ($id > 0 && empty($brandEdit)) {
            $rows = $this->ccModel->listUserModuleAccess(array());
            foreach ($rows as $candidate) {
                if ((int) ($candidate['id'] ?? 0) === $id) {
                    $row = $candidate;
                    $brandId = control_center_normalize_brand_id($candidate['brand_id']);
                    break;
                }
            }
        } elseif ($prefillUserId > 0 && empty($brandEdit)) {
            $users = $this->ccModel->searchErpUsers((string) $prefillUserId, 5);
            foreach ($users as $user) {
                if ((int) ($user['id'] ?? 0) === $prefillUserId) {
                    $row = array(
                        'user_id' => $prefillUserId,
                        'grid_id' => (string) ($user['grid_id'] ?? ''),
                        'display_name' => $user['display_name'] ?? '',
                        'first_name' => $user['first_name'] ?? '',
                        'last_name' => $user['last_name'] ?? '',
                        'email' => $user['email'] ?? '',
                    );
                    break;
                }
            }
            if (empty($row)) {
                $row = array('user_id' => $prefillUserId, 'grid_id' => (string) control_center_grid_id_for_user($prefillUserId));
            }
        }

        $checkedModules = array();
        if (isset($brandEdit['module_keys']) && is_array($brandEdit['module_keys'])) {
            $checkedModules = $brandEdit['module_keys'];
        } elseif (!empty($row['module_access'])) {
            $checkedModules = $this->ccModel->decodeModuleAccessMap($row['module_access']);
        } elseif (!empty($row['module_key'])) {
            $checkedModules = array(strtolower(trim((string) $row['module_key'])));
        }

        $formBrandId = $brandId !== ''
            ? $brandId
            : control_center_normalize_brand_id($brandEdit['brand_id'] ?? ($row['brand_id'] ?? ''));
        if ($formBrandId !== '' && empty($brandEdit) && ($brandScope || $editBrand)) {
            $brandEdit = $this->ccModel->getBrandAccessForEdit($formBrandId, $branchId);
            if (!empty($brandEdit['module_keys']) && empty($checkedModules)) {
                $checkedModules = $brandEdit['module_keys'];
            }
            if (empty($row) && !empty($brandEdit)) {
                $row = $brandEdit;
            }
        }

        return $this->ok(array(
            'row' => $row,
            'brands' => $this->ccModel->listBrandsLite(''),
            'modules' => $this->ccModel->listCatalogueModules(),
            'branches' => $formBrandId !== '' ? $this->ccModel->listBranches($formBrandId) : array(),
            'selectedBrandId' => $formBrandId,
            'prefillUserId' => $prefillUserId,
            'brandEdit' => $brandEdit,
            'brandScope' => $brandScope || !empty($brandEdit),
            'checkedModules' => $checkedModules,
            'fromAccess' => !empty($brandEdit['from_access']) || !empty($row['from_access']),
            'accessRows' => (int) ($brandEdit['access_rows'] ?? ($row['access_rows'] ?? 0)),
            'brandBranchesUrl' => get_uri('api/v1/control-center/brand-branches'),
        ), 'Access form loaded.');
    }

    public function access_detail()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        return $this->ok(array(
            'detail' => $this->ccModel->getBrandAccessDetail(control_center_normalize_brand_id($this->q('brand_id'))),
        ), 'Access detail loaded.');
    }

    public function manage_subscriptions()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $id = (int) $this->q('id');
        $brandId = control_center_normalize_brand_id($this->q('brand_id'));
        $subscription = $id > 0 ? $this->ccModel->getSubscription($id) : array();
        if (empty($subscription['id']) && $brandId !== '') {
            $primary = $this->ccModel->listSubscriptions(array(
                'brand_id' => $brandId,
                'scope' => 'brand',
            ));
            if (empty($primary)) {
                $primary = $this->ccModel->listSubscriptions(array('brand_id' => $brandId));
            }
            if (!empty($primary[0]['id'])) {
                $subscription = $this->ccModel->getSubscription((int) $primary[0]['id']);
            }
        }
        if (!empty($subscription['brand_id'])) {
            $brandId = control_center_normalize_brand_id($subscription['brand_id']);
        }

        $branchId = !empty($subscription['branch_id']) ? (string) $subscription['branch_id'] : '';
        $keepModules = array();
        if (!empty($subscription['module_plan_entries']) && is_array($subscription['module_plan_entries'])) {
            foreach ($subscription['module_plan_entries'] as $entry) {
                $mk = strtolower(trim((string) ($entry['module_key'] ?? '')));
                if ($mk !== '') {
                    $keepModules[] = $mk;
                }
            }
        }
        if (!$keepModules && !empty($subscription['module_key'])) {
            $keepModules[] = strtolower(trim((string) $subscription['module_key']));
        }
        $modules = $brandId !== ''
            ? $this->ccModel->listAvailableSubscriptionModules($brandId, $branchId, $keepModules)
            : array();

        return $this->ok(array(
            'subscription' => $subscription,
            'brands' => $this->ccModel->listBrandsLite(''),
            'modules' => $modules,
            'branches' => $brandId !== '' ? $this->ccModel->listBranches($brandId) : array(),
            'selectedBrandId' => $brandId,
            'plans' => control_center_subscription_plans(),
        ), 'Subscription form loaded.');
    }

    public function plan_form()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $code = strtolower($this->q('plan_code'));
        if ($code === 'pro+') {
            $code = 'pro_plus';
        }
        $plans = control_center_subscription_plans();
        if ($code !== '' && !isset($plans[$code])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Plan was not found.',
            ));
        }

        return $this->ok(array(
            'planCode' => $code,
            'plan' => $code !== '' && isset($plans[$code]) ? $plans[$code] : array(),
            'isNew' => $code === '',
        ), 'Plan form loaded.');
    }

    public function activity_monitor()
    {
        $denied = $this->requireControlCenterAdminApi();
        if ($denied) {
            return $denied;
        }

        $type = strtolower($this->q('type'));
        $id = (int) $this->q('id');
        $event = array();
        $request = array();
        if ($type === 'request') {
            $request = $this->ccModel->getRequestDetail($id);
        } else {
            $type = 'audit';
            $event = $this->ccModel->getAuditEvent($id);
        }

        return $this->ok(array(
            'type' => $type,
            'event' => $event,
            'request' => $request,
        ), 'Activity detail loaded.');
    }

    /**
     * @param mixed $brandId
     * @return array|\CodeIgniter\HTTP\ResponseInterface
     */
    private function ownedBrand($brandId)
    {
        $brand = $this->ccModel->getBrand($brandId);
        if (empty($brand['id'])) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'Brand was not found.',
            ));
        }
        // View: owner, admin, or active user_module_access grant. Manage stays owner/admin only.
        $canView = function_exists('control_center_user_can_view_brand')
            ? control_center_user_can_view_brand($brand, $this->login_user)
            : control_center_user_owns_brand($brand, $this->login_user);
        if (!$canView) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'Forbidden.',
            ));
        }
        return $brand;
    }

    /**
     * Brands visible in CC for the signed-in user (owned + UMA grants; admin = all).
     *
     * @param string $search
     * @return array
     */
    private function workspaceBrands($search = '')
    {
        if (control_center_is_admin($this->login_user)) {
            return $this->ccModel->listBrands($search, 0);
        }
        $accessible = $this->ccModel->listWorkspaceBrandsForUser($this->login_user);
        if (!$accessible) {
            return array();
        }
        $want = array();
        foreach ($accessible as $row) {
            foreach (array($row['brand_id'] ?? '', $row['brand_code'] ?? '') as $key) {
                $key = strtoupper(trim((string) $key));
                if ($key !== '') {
                    $want[$key] = true;
                }
            }
        }
        $all = $this->ccModel->listBrands($search, 0);
        $out = array();
        foreach ($all as $brand) {
            $id = strtoupper(trim((string) ($brand['id'] ?? '')));
            $code = strtoupper(trim((string) ($brand['brand_id'] ?? ($brand['brand_code'] ?? ''))));
            if (($id !== '' && isset($want[$id])) || ($code !== '' && isset($want[$code]))) {
                $out[] = $brand;
            }
        }
        return $out;
    }

    /**
     * Lite brand list for filters (owned + UMA grants; admin = all).
     *
     * @param string $search
     * @return array
     */
    private function workspaceBrandsLite($search = '')
    {
        if (control_center_is_admin($this->login_user)) {
            return $this->ccModel->listBrandsLite($search, 0);
        }
        $accessible = $this->ccModel->listWorkspaceBrandsForUser($this->login_user);
        if (!$accessible) {
            return array();
        }
        $want = array();
        foreach ($accessible as $row) {
            foreach (array($row['brand_id'] ?? '', $row['brand_code'] ?? '') as $key) {
                $key = strtoupper(trim((string) $key));
                if ($key !== '') {
                    $want[$key] = true;
                }
            }
        }
        $all = $this->ccModel->listBrandsLite($search, 0);
        $out = array();
        foreach ($all as $brand) {
            $id = strtoupper(trim((string) ($brand['id'] ?? '')));
            $code = strtoupper(trim((string) ($brand['brand_id'] ?? ($brand['brand_code'] ?? ''))));
            if (($id !== '' && isset($want[$id])) || ($code !== '' && isset($want[$code]))) {
                $out[] = $brand;
            }
        }
        return $out;
    }

    /**
     * @param string $key
     * @param string $default
     * @return string
     */
    private function q($key, $default = '')
    {
        // People are identified by grid_id in the UI; hand callers the matching numeric id.
        $gridKeys = array(
            'user_id' => 'grid_id',
            'to_user_id' => 'to_grid_id',
            'current_owner_user_id' => 'owner_grid_id',
            'employee_user_id' => 'employee_grid_id',
        );
        if (isset($gridKeys[$key])) {
            $gridKey = $gridKeys[$key];
            $grid = array_key_exists($gridKey, $this->localQuery) ? $this->localQuery[$gridKey] : $this->request->getGet($gridKey);
            if (($grid === null || $grid === '') && !array_key_exists($gridKey, $this->localQuery)) {
                $grid = $this->request->getPost($gridKey);
            }
            $grid = is_string($grid) ? trim($grid) : '';
            if ($grid !== '') {
                $resolved = control_center_is_valid_grid_id($grid) ? (int) control_center_user_id_for_grid($grid) : 0;
                return $resolved > 0 ? (string) $resolved : (string) $default;
            }
        }
        if (array_key_exists($key, $this->localQuery)) {
            $value = $this->localQuery[$key];
            if ($value === null || is_array($value)) {
                return $default;
            }
            return trim((string) $value);
        }
        $value = $this->request->getGet($key);
        if ($value === null || $value === '') {
            $value = $this->request->getPost($key);
        }
        if ($value === null || is_array($value)) {
            return $default;
        }
        return trim((string) $value);
    }

    /**
     * @param array $data
     * @param string $message
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function ok(array $data, $message)
    {
        if (!isset($data['plans']) || !is_array($data['plans'])) {
            $data['plans'] = control_center_subscription_plans();
        }

        // Always expose shell auth fields from the page API (no Model calls in the view).
        if (!array_key_exists('ccIsAdmin', $data)) {
            $data['ccIsAdmin'] = control_center_is_admin($this->login_user);
        }
        if (!isset($data['ccOwnerNavKeys']) || !is_array($data['ccOwnerNavKeys'])) {
            if (isset($data['ownerNavKeys']) && is_array($data['ownerNavKeys'])) {
                $data['ccOwnerNavKeys'] = $data['ownerNavKeys'];
            } else {
                try {
                    $data['ccOwnerNavKeys'] = $this->ccModel
                        ? $this->ccModel->getOwnerNavModuleKeys()
                        : (function_exists('control_center_default_owner_nav_keys')
                            ? control_center_default_owner_nav_keys()
                            : array('overview', 'brands', 'branches'));
                } catch (\Throwable $e) {
                    $data['ccOwnerNavKeys'] = function_exists('control_center_default_owner_nav_keys')
                        ? control_center_default_owner_nav_keys()
                        : array('overview', 'brands', 'branches');
                }
            }
        }

        try {
            RequestTrace::begin('page_api');
            $meta = RequestTrace::meta();
            $route = 'page';
            if (isset($this->request) && is_object($this->request)) {
                if (method_exists($this->request, 'getPath')) {
                    $route = (string) $this->request->getPath();
                } elseif (method_exists($this->request, 'getUri')) {
                    $uri = $this->request->getUri();
                    if (is_object($uri) && method_exists($uri, 'getPath')) {
                        $route = (string) $uri->getPath();
                    }
                }
            }
            RequestTrace::log($route !== '' ? $route : 'page', 200);
            if (method_exists($this->response, 'setHeader')) {
                $this->response->setHeader('X-CC-Request-Id', $meta['request_id']);
            }
        } catch (\Throwable $e) {
            $meta = array(
                'request_id' => '',
                'ms' => 0,
                'source' => 'page_api',
            );
        }

        $payload = array(
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => $meta,
        );
        if (function_exists('csrf_hash')) {
            $payload['csrfHash'] = csrf_hash();
        }
        return $this->response->setJSON($payload);
    }
}
