<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;

/**
 * Authorized catalogue reads for the API Guide shell, search, and documentation.
 * PHP 7.4.33 compatible. Visibility stays in the existing access service.
 */
class CatalogApiController extends APIGuideBaseController
{
    public function modules()
    {
        $denied = $this->jsonDenied();
        if ($denied !== null) {
            return $denied;
        }

        try {
            $modules = $this->getVisibleModules();
        } catch (\Throwable $e) {
            log_message('error', 'API Guide catalogue module list failed.');

            return $this->unavailable('Catalogue could not be loaded.');
        }

        return $this->response->setJSON(array(
            'success' => true,
            'data' => $modules,
        ));
    }

    public function module($slug = '')
    {
        $denied = $this->jsonDenied();
        if ($denied !== null) {
            return $denied;
        }

        try {
            $module = $this->findVisibleModule($slug);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide catalogue module failed.');

            return $this->unavailable('Catalogue could not be loaded.');
        }

        if (empty($module)) {
            return $this->jsonError(404, 'Module not found.');
        }

        if (!empty($module['_denied'])) {
            return $this->jsonError(403, 'Module access denied.');
        }

        return $this->response->setJSON(array(
            'success' => true,
            'data' => $module,
        ));
    }

    public function endpoint($moduleSlug = '', $endpointSlug = '')
    {
        $denied = $this->jsonDenied();
        if ($denied !== null) {
            return $denied;
        }

        try {
            $endpoint = $this->visibleEndpoint($moduleSlug, $endpointSlug);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide catalogue endpoint failed.');

            return $this->unavailable('Documentation could not be loaded.');
        }

        if (!empty($endpoint['error_status'])) {
            return $this->jsonError(
                (int) $endpoint['error_status'],
                (string) $endpoint['error_message']
            );
        }

        return $this->response->setJSON(array(
            'success' => true,
            'data' => $endpoint['endpoint'],
        ));
    }

    public function shell()
    {
        $denied = $this->jsonDenied();
        if ($denied !== null) {
            return $denied;
        }

        try {
            $modules = $this->getVisibleModules();
            $platformModules = array();
            $erpModules = array();

            foreach ($modules as $module) {
                if (!is_array($module)) {
                    continue;
                }
                if (!empty($module['is_platform'])) {
                    $platformModules[] = $module;
                } else {
                    $erpModules[] = $module;
                }
            }

            $groups = $this->softwareHierarchy()->groupErpModulesForDisplay($erpModules);
            $selected = strtolower(trim((string) $this->request->getGet('selected')));
            $displayContext = $this->getAPIGuideDisplayContext();
            $emptyReason = $this->accessService->catalogueEmptyReason(
                $displayContext,
                $erpModules
            );
            $emptyMessage = $this->accessService->catalogueEmptyMessage($emptyReason, $displayContext);
            $navHtml = view('APIGuide/partials/erp-software-nav', array(
                'erpSoftwareGroups' => $groups,
                'selectedModuleSlug' => $selected,
                'catalogueEmptyReason' => $emptyReason,
                'catalogueEmptyMessage' => $emptyMessage,
            ));
            $referenceHtml = view('APIGuide/partials/erp-software-reference', array(
                'erpSoftwareGroups' => $groups,
                'catalogueEmptyReason' => $emptyReason,
                'catalogueEmptyMessage' => $emptyMessage,
            ));
        } catch (\Throwable $e) {
            log_message('error', 'API Guide catalogue shell failed.');

            return $this->unavailable('Catalogue could not be loaded.');
        }

        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'nav_html' => $navHtml,
                'reference_html' => $referenceHtml,
                'platform_html' => $this->platformHtml($platformModules, $selected),
            ),
        ));
    }

    public function documentModule($slug = '')
    {
        $denied = $this->jsonDenied();
        if ($denied !== null) {
            return $denied;
        }

        $slug = strtolower(trim((string) $slug));

        try {
            $module = $this->findVisibleModule($slug);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide module document failed.');

            return $this->unavailable('Documentation could not be loaded.');
        }

        if (empty($module)) {
            return $this->jsonError(404, 'API module was not found.');
        }

        if (!empty($module['_denied'])) {
            $this->recordAudit('module.denied', array(
                'resource_type' => 'module',
                'resource_id' => (string) ($module['id'] ?? $slug),
                'module_slug' => $slug,
                'status' => 'denied',
            ));

            return $this->jsonError(403, \App\Services\APIGuide\APIGuideAccessService::DOCUMENTATION_DENIED_MESSAGE);
        }

        $this->recordAudit('module.view', array(
            'resource_type' => !empty($module['is_synthetic_software']) ? 'software' : 'module',
            'resource_id' => (string) ($module['id'] ?? $slug),
            'module_slug' => $slug,
        ));

        $pageType = !empty($module['is_synthetic_software']) ? 'software' : 'module';
        $viewName = $pageType === 'software'
            ? 'APIGuide/pages/software'
            : 'APIGuide/pages/module';
        $data = $this->baseViewData(array(
            'pageType' => $pageType,
            'selectedModule' => $module,
            'openGroupSlug' => $this->openGroupSlug(
                $module,
                (string) $this->request->getGet('group')
            ),
        ));
        unset($data['catalogContentUrl'], $data['catalogRedirectUrl']);

        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'html' => view($viewName, $data),
                'page_type' => $pageType,
                'title' => (string) ($module['name'] ?? 'API Module'),
            ),
        ));
    }

    public function documentEndpoint($moduleSlug = '', $endpointSlug = '')
    {
        $denied = $this->jsonDenied();
        if ($denied !== null) {
            return $denied;
        }

        try {
            $resolved = $this->visibleEndpoint($moduleSlug, $endpointSlug);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide endpoint document failed.');

            return $this->unavailable('Documentation could not be loaded.');
        }

        if (!empty($resolved['error_status'])) {
            if ((int) $resolved['error_status'] === 403) {
                $this->recordAudit('endpoint.denied', array(
                    'resource_type' => 'endpoint',
                    'module_slug' => $moduleSlug,
                    'endpoint_slug' => $endpointSlug,
                    'status' => 'denied',
                ));
            }

            return $this->jsonError(
                (int) $resolved['error_status'],
                (string) $resolved['error_message']
            );
        }

        $module = $resolved['module'];
        $endpoint = $resolved['endpoint'];
        $this->recordAudit('endpoint.view', array(
            'resource_type' => 'endpoint',
            'resource_id' => (string) ($endpoint['id'] ?? ''),
            'module_slug' => $moduleSlug,
            'endpoint_slug' => $endpointSlug,
            'metadata' => array(
                'method' => (string) ($endpoint['http_method'] ?? ''),
                'path' => (string) ($endpoint['path'] ?? ''),
            ),
        ));

        $data = $this->baseViewData(array(
            'pageType' => 'endpoint',
            'selectedModule' => $module,
            'selectedEndpoint' => $endpoint,
        ));
        unset($data['catalogContentUrl'], $data['catalogRedirectUrl']);

        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'html' => view('APIGuide/pages/endpoint', $data),
                'page_type' => 'endpoint',
                'title' => (string) ($endpoint['name'] ?? 'API Endpoint'),
            ),
        ));
    }

    public function documentEndpointId($endpointId = 0)
    {
        $denied = $this->jsonDenied();
        if ($denied !== null) {
            return $denied;
        }

        $endpointId = (int) $endpointId;
        if ($endpointId <= 0) {
            return $this->jsonError(404, 'API endpoint was not found.');
        }

        try {
            $route = $this->catalogService->canonicalEndpointRouteById($endpointId);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide endpoint id lookup failed.');

            return $this->unavailable('Documentation could not be loaded.');
        }

        $moduleSlug = trim((string) ($route['module_slug'] ?? ''));
        $endpointSlug = trim((string) ($route['endpoint_slug'] ?? ''));
        if ($moduleSlug === '' || $endpointSlug === '') {
            return $this->jsonError(404, 'API endpoint was not found.');
        }

        try {
            $resolved = $this->visibleEndpoint($moduleSlug, $endpointSlug);
        } catch (\Throwable $e) {
            log_message('error', 'API Guide endpoint id access check failed.');

            return $this->unavailable('Documentation could not be loaded.');
        }

        if (!empty($resolved['error_status'])) {
            return $this->jsonError(
                (int) $resolved['error_status'],
                (string) $resolved['error_message']
            );
        }

        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'redirect' => site_url(
                    'api-guide/endpoint/'
                    . rawurlencode($moduleSlug)
                    . '/'
                    . rawurlencode($endpointSlug)
                ),
            ),
        ));
    }

    protected function visibleEndpoint($moduleSlug, $endpointSlug)
    {
        $module = $this->findVisibleModule($moduleSlug);

        if (empty($module)) {
            return array(
                'error_status' => 404,
                'error_message' => 'API module was not found.',
            );
        }

        if (!empty($module['_denied'])) {
            return array(
                'error_status' => 403,
                'error_message' => \App\Services\APIGuide\APIGuideAccessService::DOCUMENTATION_DENIED_MESSAGE,
            );
        }

        $endpoint = $this->catalogService->endpoint($moduleSlug, $endpointSlug);

        if (empty($endpoint)) {
            return array(
                'error_status' => 404,
                'error_message' => 'API endpoint was not found.',
            );
        }

        if (!$this->canViewEndpoint($endpoint)) {
            return array(
                'error_status' => 403,
                'error_message' => \App\Services\APIGuide\APIGuideAccessService::DOCUMENTATION_DENIED_MESSAGE,
            );
        }

        return array(
            'module' => $this->presentCustomerModuleDocumentation($module),
            'endpoint' => $this->presentCustomerEndpointDocumentation($endpoint),
        );
    }

    protected function openGroupSlug(array $module, $requested)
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

    protected function platformHtml(array $modules, $selected)
    {
        $html = '';
        foreach ($modules as $module) {
            if (!is_array($module)) {
                continue;
            }
            $slug = trim((string) ($module['slug'] ?? ''));
            if ($slug === '') {
                continue;
            }
            $active = $selected !== '' && $selected === strtolower($slug) ? ' active' : '';
            $html .= '<a class="ag-reference-module-link' . $active . '" href="'
                . esc(site_url('api-guide/module/' . rawurlencode($slug)), 'attr')
                . '"><span>♙</span><span>'
                . esc((string) ($module['name'] ?? 'Users'))
                . '</span></a>';
        }

        return $html;
    }

    protected function jsonDenied()
    {
        $context = $this->getAPIGuideContext();
        if (empty($context['authenticated'])) {
            return $this->response->setStatusCode(401)->setJSON(array(
                'success' => false,
                'message' => 'Sign in to E-Factor to open the API Guide.',
            ));
        }

        if (empty($context['can_access_api_guide'])) {
            $message = trim((string) ($context['message'] ?? ''));
            if ($message === '' || $message === 'OK') {
                $message = 'Your E-Factor account is not authorized to access the API Guide.';
            }

            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => $message,
            ));
        }

        $realType = $this->getRealAPIGuideAccessType($context);
        if (!in_array($realType, array('customer', 'developer', 'admin'), true)) {
            return $this->response->setStatusCode(403)->setJSON(array(
                'success' => false,
                'message' => 'API Guide access is available only to Customer, Developer or Admin accounts.',
            ));
        }

        return null;
    }

    protected function jsonError($status, $message)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array(
            'success' => false,
            'message' => (string) $message,
        ));
    }

    protected function unavailable($message)
    {
        return $this->response->setStatusCode(503)->setJSON(array(
            'success' => false,
            'unavailable' => true,
            'message' => (string) $message,
        ));
    }
}
