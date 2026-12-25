<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

use App\Controllers\APIGuide\APIGuideBaseController;

/**
 * Dashboard numbers and software cards for the signed-in API Guide user.
 * PHP 7.4.33 compatible.
 */
class DashboardApiController extends APIGuideBaseController
{
    public function show()
    {
        $denied = $this->jsonPortalDenied();
        if ($denied !== null) {
            return $denied;
        }

        $displayContext = $this->getAPIGuideDisplayContext();
        $role = strtolower(trim((string) ($displayContext['api_guide_access_type'] ?? '')));
        if ($role === 'customer' && (string) ($displayContext['entitlement_state'] ?? '') === 'unavailable') {
            return $this->response->setJSON(array(
                'success' => true,
                'data' => array(
                    'stats' => null,
                    'modules' => array(),
                    'entitlement_state' => 'unavailable',
                    'discovery_complete' => false,
                    'entitlement_endpoint' => (string) ($displayContext['entitlement_endpoint'] ?? ''),
                    'empty_reason' => 'entitlement_unavailable',
                    'empty_message' => $this->accessService->catalogueEmptyMessage(
                        'entitlement_unavailable',
                        $displayContext
                    ),
                    'developer_catalogue_scope' => (string) ($displayContext['developer_catalogue_scope'] ?? ''),
                ),
            ));
        }

        $modules = $this->accessService->filterVisibleModules(
            $displayContext,
            $this->catalogService->erpModules()
        );
        $modules = $this->softwareHierarchy()->decorateModules($modules);
        $erpVisible = array();
        $stats = array(
            'total_modules' => 0,
            'modules_with_apis' => 0,
            'modules_without_apis' => 0,
            'total_apis' => 0,
            'read_apis' => 0,
            'write_apis' => 0,
        );

        foreach ($modules as $moduleSummary) {
            if (!is_array($moduleSummary) || !$this->isDashboardErpModule($moduleSummary)) {
                continue;
            }

            $moduleSlug = trim((string) ($moduleSummary['slug'] ?? ''));
            if ($moduleSlug === '') {
                continue;
            }

            $module = $this->findVisibleModule($moduleSlug);
            if (empty($module) || !empty($module['_denied'])) {
                continue;
            }

            $endpoints = isset($module['endpoints']) && is_array($module['endpoints'])
                ? $this->dashboardErpEndpoints($module['endpoints'])
                : array();
            $endpointCount = count($endpoints);
            $module['endpoint_count'] = $endpointCount;
            $module['api_count'] = $endpointCount;
            $erpVisible[] = $module;
            $stats['total_apis'] += $endpointCount;

            foreach ($endpoints as $endpoint) {
                if (!is_array($endpoint)) {
                    continue;
                }
                $method = strtoupper(trim((string) ($endpoint['http_method'] ?? 'GET')));
                if (in_array($method, array('GET', 'HEAD', 'OPTIONS'), true)) {
                    $stats['read_apis']++;
                } else {
                    $stats['write_apis']++;
                }
            }
        }

        $dashboardModules = $this->softwareHierarchy()->dashboardSoftwareCards($erpVisible);
        foreach ($dashboardModules as $card) {
            $stats['total_modules']++;
            $count = (int) ($card['endpoint_count'] ?? 0);
            if ($count > 0) {
                $stats['modules_with_apis']++;
            } else {
                $stats['modules_without_apis']++;
            }
        }

        usort(
            $dashboardModules,
            function ($a, $b) {
                $countA = (int) ($a['endpoint_count'] ?? 0);
                $countB = (int) ($b['endpoint_count'] ?? 0);
                if ($countA === $countB) {
                    return strcasecmp(
                        (string) ($a['name'] ?? ''),
                        (string) ($b['name'] ?? '')
                    );
                }

                return $countA > $countB ? -1 : 1;
            }
        );

        $cards = array();
        foreach ($dashboardModules as $module) {
            if (!is_array($module)) {
                continue;
            }
            $slug = (string) ($module['slug'] ?? '');
            $path = trim((string) ($module['href'] ?? ''));
            $cards[] = array(
                'name' => (string) ($module['name'] ?? 'Module'),
                'slug' => $slug,
                'software_key' => (string) ($module['software_key'] ?? $slug),
                'endpoint_count' => (int) ($module['endpoint_count'] ?? 0),
                'documentation_state' => 'catalogued',
                'is_software_group' => false,
                'href' => $path !== '' ? site_url($path) : '',
            );
        }

        $documentedKeys = array();
        foreach ($cards as $card) {
            $key = strtolower(trim((string) ($card['software_key'] ?? '')));
            $slugKey = strtolower(trim((string) ($card['slug'] ?? '')));
            if ($key !== '') {
                $documentedKeys[$key] = true;
            }
            if ($slugKey !== '') {
                $documentedKeys[$slugKey] = true;
            }
        }
        if ($role === 'customer') {
            foreach ((array) ($displayContext['live_entitlements'] ?? array()) as $live) {
                if (!is_array($live)) {
                    continue;
                }
                $key = strtolower(trim((string) ($live['module_key'] ?? '')));
                if ($key === '' || isset($documentedKeys[$key])) {
                    continue;
                }
                $name = trim((string) ($live['module_name'] ?? ''));
                $cards[] = array(
                    'name' => $name !== '' ? $name : $key,
                    'slug' => '',
                    'software_key' => $key,
                    'endpoint_count' => 0,
                    'documentation_state' => 'empty',
                    'is_software_group' => false,
                    'href' => '',
                );
                $stats['total_modules']++;
                $stats['modules_without_apis']++;
                $documentedKeys[$key] = true;
            }
        }

        $emptyReason = $this->accessService->catalogueEmptyReason(
            $displayContext,
            $cards
        );

        $this->recordAudit(
            'dashboard.view',
            array(
                'resource_type' => 'dashboard',
                'resource_id' => 'api-guide',
                'metadata' => array(
                    'visible_modules' => (int) $stats['total_modules'],
                    'visible_apis' => (int) $stats['total_apis'],
                    'empty_reason' => $emptyReason,
                ),
            )
        );

        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'stats' => $stats,
                'modules' => $cards,
                'entitlement_state' => (string) ($displayContext['entitlement_state'] ?? ''),
                'discovery_complete' => !empty($displayContext['entitlement_discovery_complete']),
                'entitlement_endpoint' => (string) ($displayContext['entitlement_endpoint'] ?? ''),
                'empty_reason' => $emptyReason,
                'empty_message' => $this->accessService->catalogueEmptyMessage($emptyReason, $displayContext),
                'developer_catalogue_scope' => (string) ($displayContext['developer_catalogue_scope'] ?? ''),
            ),
        ));
    }

    protected function jsonPortalDenied()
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

        return null;
    }

    protected function isDashboardErpModule(array $module)
    {
        if (!empty($module['is_platform']) || !empty($module['is_synthetic_software'])) {
            return false;
        }

        $slug = strtolower(trim((string) ($module['slug'] ?? '')));

        return $slug !== '' && $slug !== 'users';
    }

    protected function dashboardErpEndpoints(array $endpoints)
    {
        $visible = array();
        foreach ($endpoints as $endpoint) {
            if (!is_array($endpoint) || !empty($endpoint['is_platform'])) {
                continue;
            }
            $slug = strtolower(trim((string) ($endpoint['module_slug'] ?? '')));
            if ($slug === 'users') {
                continue;
            }
            $visible[] = $endpoint;
        }

        return $visible;
    }
}
