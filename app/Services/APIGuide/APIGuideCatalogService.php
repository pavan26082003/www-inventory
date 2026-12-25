<?php

namespace App\Services\APIGuide;

use App\Models\APIGuide\APIGuideCatalogModel;

class APIGuideCatalogService
{
    protected $catalog;

    public function __construct()
    {
        $this->catalog = new APIGuideCatalogModel();
    }

    public function allModules()
    {
        return $this->catalog->getActiveModules();
    }

    /**
     * ERP software rows for dashboard statistics.
     * Excludes the platform Test APIs module (is_platform / users).
     *
     * @return array
     */
    public function erpModules()
    {
        return $this->catalog->getActiveErpModules();
    }

    public function module($slug)
    {
        $module = $this->catalog->getModuleBySlug($slug);

        if (empty($module)) {
            return array();
        }

        // Keep stored descriptions here. Customer-facing pages filter via
        // APIGuideVisibleDescription::applyCustomerFacing* in controllers.
        $module['endpoints'] = $this->catalog->getEndpointsForModule(
            (int) ($module['id'] ?? 0)
        );

        return $module;
    }

    public function endpoint($moduleSlug, $endpointSlug)
    {
        $endpoint = $this->catalog->getEndpointBySlugs(
            $moduleSlug,
            $endpointSlug
        );

        if (empty($endpoint)) {
            return array();
        }

        $endpointId = (int) ($endpoint['id'] ?? 0);

        $endpoint['parameters'] =
            $this->catalog->getEndpointParameters($endpointId);
        $endpoint['responses'] =
            $this->catalog->getEndpointResponses($endpointId);
        $endpoint['code_examples'] =
            $this->catalog->getEndpointCodeExamples($endpointId);

        // Existing catalogue rows are served exactly as stored.
        // Source-aware example refinement runs only during NEW ZIP import save.
        // Customer Owner/Developer HTML+JSON filter verification notes in
        // presentCustomerEndpointDocumentation(); Admin/Developer catalogue keeps them.

        return $endpoint;
    }

    public function endpointById($endpointId)
    {
        $endpointId = (int) $endpointId;

        if ($endpointId <= 0) {
            return array();
        }

        $row = $this->catalog->getEndpointById($endpointId);

        if (empty($row)) {
            return array();
        }

        $endpoint = $this->endpoint(
            (string) ($row['module_slug'] ?? ''),
            (string) ($row['slug'] ?? '')
        );

        return is_array($endpoint) ? $endpoint : array();
    }

    /**
     * Resolve module/endpoint slugs for ID → canonical URL redirects.
     *
     * @param int $endpointId
     * @return array{module_slug?:string,endpoint_slug?:string,id?:int}
     */
    public function canonicalEndpointRouteById($endpointId)
    {
        $endpointId = (int) $endpointId;

        if ($endpointId <= 0) {
            return array();
        }

        $row = $this->catalog->getEndpointById($endpointId);

        if (empty($row)) {
            return array();
        }

        $moduleSlug = trim((string) ($row['module_slug'] ?? ''));
        $endpointSlug = trim((string) ($row['slug'] ?? ''));

        if ($moduleSlug === '' || $endpointSlug === '') {
            return array();
        }

        return array(
            'id' => (int) ($row['id'] ?? $endpointId),
            'module_slug' => $moduleSlug,
            'endpoint_slug' => $endpointSlug,
        );
    }

    public function attachEndpointCounts(array $modules)
    {
        $ids = array();

        foreach ($modules as $module) {
            if (
                !array_key_exists('endpoint_count', $module)
                && !empty($module['id'])
            ) {
                $ids[] = (int) $module['id'];
            }
        }

        $counts = $this->catalog->countEndpointsByModuleIds($ids);

        foreach ($modules as $i => $module) {
            if (array_key_exists('endpoint_count', $module)) {
                $modules[$i]['endpoint_count'] = (int) $module['endpoint_count'];
                continue;
            }

            $id = (int) ($module['id'] ?? 0);
            $modules[$i]['endpoint_count'] =
                isset($counts[$id]) ? (int) $counts[$id] : 0;
        }

        return $modules;
    }
}
