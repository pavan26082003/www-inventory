<?php

namespace App\Controllers\APIGuide;

class APIGuideController extends APIGuideBaseController
{
    public function index()
    {
        return $this->dashboard();
    }

    /**
     * Shared API Guide dashboard for Customer, Developer and Admin.
     *
     * Dashboard data is derived only from the catalogue content already
     * visible in the current display context. It never creates or modifies
     * real project APIs and does not require any database schema change.
     */
    public function dashboard()
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => 'dashboard',
                    'pageTitle' => 'API Guide Dashboard',
                    'dashboardDataUrl' => site_url('api-guide/api/dashboard'),
                )
            )
        );
    }

    public function profile()
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        $context = $this->getAPIGuideContext();

        $this->recordAudit(
            'profile.view',
            array(
                'resource_type' => 'user_profile',
                'resource_id' => (string) ($context['api_guide_user_id'] ?? 0),
            )
        );

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => 'profile',
                    'pageTitle' => 'My Profile',
                    'profileUser' => isset($context['api_guide_user']) && is_array($context['api_guide_user'])
                        ? $context['api_guide_user']
                        : array(),
                )
            )
        );
    }

    /**
     * Personal appearance settings. Accent color stays in the
     * logged-in user's preference row. Light/Dark stays in the browser.
     */
    public function settings()
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => 'settings',
                    'pageTitle' => 'Settings',
                )
            )
        );
    }

    public function reference()
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        $this->recordAudit(
            'reference.view',
            array(
                'resource_type' => 'reference',
                'resource_id' => 'api-reference',
            )
        );

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => 'reference',
                    'pageTitle' => 'API Reference',
                )
            )
        );
    }

    public function docs($slug = 'introduction')
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        $allowed = array(
            'introduction',
            'quick-start',
            'authentication',
            'error-codes',
        );

        if (!in_array($slug, $allowed, true)) {
            return $this->renderNotFound(
                'API Guide documentation page not found.'
            );
        }

        $this->recordAudit(
            'documentation.view',
            array(
                'resource_type' => 'documentation',
                'resource_id' => $slug,
            )
        );

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => 'doc',
                    'activeDoc' => $slug,
                    'pageTitle' => ucwords(
                        str_replace('-', ' ', $slug)
                    ),
                )
            )
        );
    }

    public function module($slug = '')
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        $slug = strtolower(trim((string) $slug));
        if ($slug === '' || !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $slug)) {
            return $this->renderNotFound(
                'API module was not found.'
            );
        }

        $module = $this->catalogService->module($slug);
        if (
            !empty($module)
            && !$this->accessService->canAccessCatalogModule(
                $this->getAPIGuideContext(),
                $module
            )
        ) {
            return $this->renderDocumentationDenied();
        }

        $pageType = ($slug === 'sales_crm') ? 'software' : 'module';
        $group = trim((string) $this->request->getGet('group'));
        $contentUrl = site_url(
            'api-guide/api/catalog/document/module/' . rawurlencode($slug)
        );
        if ($group !== '') {
            $contentUrl .= '?group=' . rawurlencode($group);
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => $pageType,
                    'catalogSelectedSlug' => $slug,
                    'catalogContentUrl' => $contentUrl,
                    'pageTitle' => 'API Module',
                )
            )
        );
    }

    /**
     * Resolve a visible ag_group slug for module-page accordion state.
     * Invalid / cross-module / unauthorized groups are ignored safely.
     *
     * @param array  $module
     * @param string $requested
     * @return string
     */
    protected function resolveOpenGroupSlug(array $module, $requested)
    {
        $requested = strtolower(trim((string) $requested));

        if ($requested === '') {
            return '';
        }

        $endpoints = array();

        if (!empty($module['is_synthetic_software'])
            && isset($module['children'])
            && is_array($module['children'])
        ) {
            foreach ($module['children'] as $child) {
                if (!is_array($child) || empty($child['endpoints']) || !is_array($child['endpoints'])) {
                    continue;
                }

                foreach ($child['endpoints'] as $endpoint) {
                    if (is_array($endpoint)) {
                        $endpoints[] = $endpoint;
                    }
                }
            }
        } elseif (isset($module['endpoints']) && is_array($module['endpoints'])) {
            $endpoints = $module['endpoints'];
        }

        foreach ($endpoints as $endpoint) {
            if (!is_array($endpoint)) {
                continue;
            }

            $groupSlug = strtolower(trim((string) ($endpoint['group_slug'] ?? '')));

            if ($groupSlug !== '' && $groupSlug === $requested) {
                return $groupSlug;
            }
        }

        return '';
    }

    public function endpoint($moduleSlug = '', $endpointSlug = '')
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        $moduleSlug = strtolower(trim((string) $moduleSlug));
        $endpointSlug = strtolower(trim((string) $endpointSlug));
        if (
            $moduleSlug === ''
            || $endpointSlug === ''
            || !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $moduleSlug)
            || !preg_match('/^[a-z0-9][a-z0-9_-]*$/', $endpointSlug)
        ) {
            return $this->renderNotFound(
                'API endpoint was not found.'
            );
        }

        $module = $this->catalogService->module($moduleSlug);
        $endpoint = $this->catalogService->endpoint($moduleSlug, $endpointSlug);
        if (empty($module) || empty($endpoint)) {
            return $this->renderNotFound('API endpoint was not found.');
        }

        $context = $this->getAPIGuideContext();
        if (
            !$this->accessService->canAccessCatalogModule($context, $module)
            || !$this->accessService->canAccessCatalogEndpoint($context, $endpoint)
        ) {
            return $this->renderDocumentationDenied();
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => 'endpoint',
                    'catalogSelectedSlug' => $moduleSlug,
                    'catalogContentUrl' => site_url(
                        'api-guide/api/catalog/document/endpoint/'
                        . rawurlencode($moduleSlug)
                        . '/'
                        . rawurlencode($endpointSlug)
                    ),
                    'pageTitle' => 'API Endpoint',
                )
            )
        );
    }

    /**
     * Convenience ID route → canonical documentation URL.
     * Access checks stay on the canonical endpoint page.
     */
    public function endpointById($endpointId = 0)
    {
        $access = $this->requirePortalAccess();

        if ($access !== true) {
            return $access;
        }

        $endpointId = (int) $endpointId;

        if ($endpointId <= 0) {
            return $this->renderNotFound(
                'API endpoint was not found.'
            );
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => 'endpoint',
                    'catalogRedirectUrl' => site_url(
                        'api-guide/api/catalog/document/endpoint-id/' . $endpointId
                    ),
                    'pageTitle' => 'API Endpoint',
                )
            )
        );
    }

    public function history()
    {
        $access = $this->requireManagerAccess();

        if ($access !== true) {
            return $access;
        }

        $context = $this->getAPIGuideContext();

        $rows = $this->auditService->latestForBrand(
            (int) ($context['brand_id'] ?? 0),
            200
        );

        $this->recordAudit(
            'history.view',
            array(
                'resource_type' => 'audit_history',
                'resource_id' => 'latest',
            )
        );

        return view(
            'APIGuide/index',
            $this->baseViewData(
                array(
                    'pageType' => 'history',
                    'historyRows' => $rows,
                    'pageTitle' => 'History',
                )
            )
        );
    }

    /**
     * Save the logged-in user's accent. Posted user_id is ignored.
     */
    public function asset($type = '')
    {
        $map = array(
            'css' => array(
                FCPATH . 'assets/APIGuideAssets/css/api-guide.css',
                'text/css; charset=UTF-8'
            ),
            'js' => array(
                FCPATH . 'assets/APIGuideAssets/js/api-guide.js',
                'application/javascript; charset=UTF-8'
            ),
        );

        $type = strtolower(trim((string) $type));

        if (
            !isset($map[$type]) ||
            !is_file($map[$type][0])
        ) {
            return $this->response
                ->setStatusCode(404)
                ->setBody('API Guide asset not found.');
        }

        return $this->response
            ->setHeader('Content-Type', $map[$type][1])
            ->setHeader('Cache-Control', 'no-store, max-age=0')
            ->setBody(
                (string) file_get_contents($map[$type][0])
            );
    }

    public function customerTeam()
    {
        $access = $this->requireCustomerTeamManager();

        if ($access !== true) {
            return $access;
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                'pageType' => 'customer-team',
                'pageTitle' => 'Employee Directory',
            ))
        );
    }

    public function customerTeamEmployeeForm($memberId = 0)
    {
        $access = $this->requireCustomerTeamManager();

        if ($access !== true) {
            return $access;
        }

        $memberId = (int) $memberId;
        if ($memberId > 0) {
            $decision = (new \App\Services\APIGuide\APIGuideCustomerDirectoryScope())->authorizeMember(
                $this->getAPIGuideContext(),
                $memberId
            );
            if (empty($decision['ok'])) {
                return $this->renderAccessDenied(
                    'API Guide access denied',
                    (string) ($decision['message'] ?? 'This employee is outside the selected company or branch.')
                );
            }
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                'pageType' => 'customer-team-form',
                'pageTitle' => $memberId > 0 ? 'Edit Employee' : 'Add Employee',
                'teamFormMemberId' => $memberId,
            ))
        );
    }

    public function customerTeamEmployeeDetails($memberId = 0)
    {
        $access = $this->requireCustomerTeamManager();

        if ($access !== true) {
            return $access;
        }

        $memberId = (int) $memberId;
        if ($memberId <= 0) {
            return redirect()->to(site_url('api-guide/team'));
        }
        $decision = (new \App\Services\APIGuide\APIGuideCustomerDirectoryScope())->authorizeMember(
            $this->getAPIGuideContext(),
            $memberId
        );
        if (empty($decision['ok'])) {
            return $this->renderAccessDenied(
                'API Guide access denied',
                (string) ($decision['message'] ?? 'This employee is outside the selected company or branch.')
            );
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                'pageType' => 'customer-team-details',
                'pageTitle' => 'Employee Details',
                'teamDetailsMemberId' => $memberId,
            ))
        );
    }

    /**
     * @return mixed
     */
    protected function requireCustomerTeamManager()
    {
        $portal = $this->requirePortalAccess();

        if ($portal !== true) {
            return $portal;
        }

        $context = $this->getAPIGuideContext();

        if (!$this->accessService->canManageCustomerTeam($context)) {
            return $this->renderAccessDenied(
                'API Guide access denied',
                'Only the primary Customer can manage API Guide users.'
            );
        }

        return true;
    }

    public function adminTeam()
    {
        $access = $this->requireAdminTeamManager();

        if ($access !== true) {
            return $access;
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                'pageType' => 'admin-team',
                'pageTitle' => 'Employee Directory',
            ))
        );
    }

    public function adminTeamEmployeeForm($memberId = 0)
    {
        $access = $this->requireAdminTeamManager();

        if ($access !== true) {
            return $access;
        }

        $memberId = (int) $memberId;

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                'pageType' => 'admin-team-form',
                'pageTitle' => $memberId > 0 ? 'Edit Employee' : 'Add Employee',
                'teamFormMemberId' => $memberId,
            ))
        );
    }

    public function adminTeamEmployeeDetails($memberId = 0)
    {
        $access = $this->requireAdminTeamManager();

        if ($access !== true) {
            return $access;
        }

        $memberId = (int) $memberId;
        if ($memberId <= 0) {
            return redirect()->to(site_url('api-guide/admin/team'));
        }

        return view(
            'APIGuide/index',
            $this->baseViewData(array(
                'pageType' => 'admin-team-details',
                'pageTitle' => 'Employee Details',
                'teamDetailsMemberId' => $memberId,
            ))
        );
    }

    /**
     * @return mixed
     */
    protected function requireAdminTeamManager()
    {
        $portal = $this->requirePortalAccess();

        if ($portal !== true) {
            return $portal;
        }

        $context = $this->getAPIGuideContext();

        if (!$this->accessService->canManageAdminTeam($context)) {
            return $this->renderAccessDenied(
                'API Guide access denied',
                'Only Admin or Lead Developers can manage the Admin Employee Directory.'
            );
        }

        return true;
    }
}
