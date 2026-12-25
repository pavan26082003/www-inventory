<?php

namespace App\Controllers\AssetManagement;

use App\Models\AssetManagement\AmsBrandingSettingsModel;
use App\Models\AssetManagement\AmsModuleCapabilities;
use Config\AssetManagement;

class AssetManagementController extends AssetManagementBaseController
{
    /** Canonical slug → view file slug (enterprise nav aliases). */
    protected $pageAliases = array(
        'incidents' => 'damage-loss',
    );

    /** Explicit legacy aliases kept for bookmarks / old links. */
    protected $legacyAliases = array(
        'repairs' => 'renewal-and-repairs',
        'renewals' => 'renewal-and-repairs',
        'maintenance-repair' => 'renewal-and-repairs',
        'admin-repairs' => 'renewal-and-repairs',
    );

    public function admin()
    {
        if (!$this->requireAccess()) {
            return view('asset_management/access-denied', array(
                'message' => (string) ($this->moduleAccessMessage ?? ''),
            ));
        }
        return $this->renderShell('dashboard');
    }

    public function page($page = 'dashboard')
    {
        if (!$this->requireAccess()) {
            return $this->request->isAJAX()
                ? view('asset_management/pages/access-denied', array('message' => (string) ($this->moduleAccessMessage ?? '')))
                : view('asset_management/access-denied', array('message' => (string) ($this->moduleAccessMessage ?? '')));
        }

        $cfg = new AssetManagement();
        $page = trim((string) $page);
        // Query-string front controller can leave ?user_id=... glued onto the slug.
        $page = preg_replace('/[?&#].*$/', '', $page);
        $page = rawurldecode($page);

        if (isset($this->legacyAliases[$page])) {
            $page = $this->legacyAliases[$page];
        }

        // Keep the navigation/access slug separate from the PHP view filename.
        // Incidents is the canonical admin route; damage-loss remains the staff
        // slug and a shared view fallback.
        $viewPage = isset($this->pageAliases[$page]) ? $this->pageAliases[$page] : $page;
        $accessCandidates = array_values(array_unique(array($page, $viewPage)));
        foreach ($this->pageAliases as $canonicalPage => $aliasedView) {
            if ($aliasedView === $viewPage) {
                $accessCandidates[] = $canonicalPage;
            }
        }
        $accessCandidates = array_values(array_unique($accessCandidates));

        $isWorkingPage = false;
        foreach ($accessCandidates as $candidate) {
            if (in_array($candidate, $cfg->workingPages, true)) {
                $isWorkingPage = true;
                break;
            }
        }
        if (!$isWorkingPage) {
            return $this->unavailablePage($page);
        }

        $isStaffPage = false;
        foreach ($accessCandidates as $candidate) {
            if (in_array($candidate, $cfg->staffPages, true)) {
                $isStaffPage = true;
                break;
            }
        }
        if ($this->isStaff() && !$isStaffPage) {
            $canOpenDisposal = $viewPage === 'disposal' && !empty($this->moduleUser['can_manage_disposal']);
            if (!$canOpenDisposal) {
                return $this->forbiddenPage($page);
            }
        }

        $renderPage = $this->resolveViewSlug($page, $viewPage);
        if ($renderPage === '') {
            return $this->unavailablePage($page);
        }

        return $this->request->isAJAX() ? $this->renderPage($renderPage) : $this->renderShell($page, $renderPage);
    }

    /** Prefer the requested slug's view file, then the alias, then empty. */
    protected function resolveViewSlug($page, $viewPage)
    {
        foreach (array_values(array_unique(array($page, $viewPage))) as $candidate) {
            if ($candidate !== '' && is_file(APPPATH . 'Views/asset_management/pages/' . $candidate . '.php')) {
                return $candidate;
            }
        }
        return '';
    }

    protected function unavailablePage($page)
    {
        $this->response->setStatusCode(404);
        if ($this->request->isAJAX()) {
            return view('asset_management/pages/not-found', array(
                'active_page' => $page,
                'page_title' => 'Page not found',
                'module_user' => $this->moduleUser,
                'brand_id' => (int) ($this->moduleUser['brand_id'] ?? 0),
                'is_staff' => $this->isStaff(),
            ));
        }
        return $this->renderShellUnavailable('not-found', $page);
    }

    protected function forbiddenPage($page)
    {
        $this->response->setStatusCode(403);
        if ($this->request->isAJAX()) {
            return view('asset_management/pages/access-denied', array(
                'active_page' => $page,
                'page_title' => 'Access denied',
                'module_user' => $this->moduleUser,
                'brand_id' => (int) ($this->moduleUser['brand_id'] ?? 0),
                'is_staff' => $this->isStaff(),
            ));
        }
        return $this->renderShellUnavailable('access-denied', $page);
    }

    protected function renderShellUnavailable($viewSlug, $requestedPage)
    {
        $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
        $fallbackName = trim((string) ($this->moduleUser['brand_name'] ?? ''));
        $branding = (new AmsBrandingSettingsModel())->getForBrand($brandId, $fallbackName);
        $financeCapability = AmsModuleCapabilities::userFinanceCapability($this->moduleUser ?: array());
        $hasFinance = !empty($financeCapability['available']);

        $pageHtml = view('asset_management/pages/' . $viewSlug, array(
            'active_page' => $requestedPage,
            'page_title' => $viewSlug === 'not-found' ? 'Page not found' : 'Access denied',
            'module_user' => $this->moduleUser,
            'brand_id' => $brandId,
            'is_staff' => $this->isStaff(),
            'has_finance' => $hasFinance,
            'finance_capability' => $financeCapability,
        ));

        return view('asset_management/index', array(
            'active_page' => 'dashboard',
            'initial_page_html' => $pageHtml,
            'module_user' => $this->moduleUser,
            'brand_id' => $brandId,
            'is_staff' => $this->isStaff(),
            'ams_branding' => $branding,
            'has_finance' => $hasFinance,
            'finance_capability' => $financeCapability,
        ));
    }

    protected function renderShell($active, $viewPage = null)
    {
        $brandId = (int) ($this->moduleUser['brand_id'] ?? 0);
        $fallbackName = trim((string) ($this->moduleUser['brand_name'] ?? ''));
        $branding = (new AmsBrandingSettingsModel())->getForBrand($brandId, $fallbackName);
        $financeCapability = AmsModuleCapabilities::userFinanceCapability($this->moduleUser ?: array());
        $hasFinance = !empty($financeCapability['available']);
        $htmlPage = $viewPage !== null && $viewPage !== '' ? $viewPage : $active;

        // Embed the first page HTML in the shell so deep-links do not depend on a
        // second boot XHR (transient Apache/PHP drops surface as "Failed to fetch").
        return view('asset_management/index', array(
            'active_page' => $active,
            'initial_page_html' => $this->renderPage($htmlPage),
            'module_user' => $this->moduleUser,
            'brand_id' => $brandId,
            'is_staff' => $this->isStaff(),
            'ams_branding' => $branding,
            'has_finance' => $hasFinance,
            'finance_capability' => $financeCapability,
        ));
    }

    protected function renderPage($page)
    {
        $viewFile = APPPATH . 'Views/asset_management/pages/' . $page . '.php';
        $view = is_file($viewFile) ? 'asset_management/pages/' . $page : 'asset_management/pages/not-found';

        $financeCapability = AmsModuleCapabilities::userFinanceCapability($this->moduleUser ?: array());
        $hasFinance = !empty($financeCapability['available']);

        return view($view, array(
            'active_page' => $page,
            'page_title' => ucwords(str_replace('-', ' ', $page)),
            'module_user' => $this->moduleUser,
            'brand_id' => (int) $this->moduleUser['brand_id'],
            'is_staff' => $this->isStaff(),
            'has_finance' => $hasFinance,
            'finance_capability' => $financeCapability,
        ));
    }

    public function apiPing()
    {
        if (!$this->requireAccess()) {
            return $this->deniedJson();
        }
        return $this->ok(array('shell' => true), 'AMS API shell ready');
    }
}
