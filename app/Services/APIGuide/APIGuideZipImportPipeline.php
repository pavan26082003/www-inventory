<?php

namespace App\Services\APIGuide;

/**
 * Shared ZIP → discover → OpenAPI generation → documentation rows pipeline
 * for Add Software + ZIP, Add Module + ZIP, and Add API ZIP.
 *
 * Never executes ZIP PHP. Never rewrites existing catalogue endpoints.
 * PHP 7.4.33 compatible.
 */
class APIGuideZipImportPipeline
{
    /** @var APIGuideZipDiscoveryService */
    protected $discovery;

    /** @var APIGuideOpenApiSchemaGenerator */
    protected $schemaGenerator;

    /** @var APIGuideResponseContractBuilder */
    protected $contractBuilder;

    /** @var APIGuideZipSingleEndpointService */
    protected $single;

    public function __construct(
        APIGuideZipDiscoveryService $discovery = null,
        APIGuideOpenApiSchemaGenerator $schemaGenerator = null,
        APIGuideResponseContractBuilder $contractBuilder = null,
        APIGuideZipSingleEndpointService $single = null
    ) {
        $this->discovery = $discovery ?: new APIGuideZipDiscoveryService();
        $this->schemaGenerator = $schemaGenerator ?: new APIGuideOpenApiSchemaGenerator();
        $this->contractBuilder = $contractBuilder ?: new APIGuideResponseContractBuilder();
        $this->single = $single ?: new APIGuideZipSingleEndpointService();
    }

    /**
     * Run discovery and attach generated OpenAPI operations to each endpoint.
     *
     * @return array<string, mixed>
     */
    public function discoverAndContract($zipPath, $moduleName, $reader = '')
    {
        $discovery = $this->discovery->discover($zipPath, (string) $moduleName, (string) $reader);
        $endpoints = isset($discovery['endpoints']) && is_array($discovery['endpoints'])
            ? $discovery['endpoints']
            : array();
        // discover() already runs applyResponseContracts → attachToEndpoints.
        // Re-running here doubled OpenAPI work and contributed to HRMS timeouts.
        $alreadyAttached = false;
        foreach ($endpoints as $endpoint) {
            if (is_array($endpoint) && !empty($endpoint['openapi_operation'])) {
                $alreadyAttached = true;
                break;
            }
        }
        if ($alreadyAttached) {
            $pathCount = 0;
            foreach ($endpoints as $endpoint) {
                if (is_array($endpoint) && !empty($endpoint['openapi_operation'])) {
                    $pathCount++;
                }
            }
            $discovery['generated_openapi_path_count'] = $pathCount;
            return $discovery;
        }
        $attached = $this->schemaGenerator->attachToEndpoints(
            $endpoints,
            trim((string) $moduleName) !== '' ? (string) $moduleName : 'Imported API'
        );
        $discovery['endpoints'] = $attached['endpoints'];
        $discovery['generated_openapi'] = $attached['document'];
        $discovery['generated_openapi_path_count'] = count((array) ($attached['document']['paths'] ?? array()));

        return $discovery;
    }

    /**
     * Documentation rows ready for saveEndpoint() — NEW endpoints only.
     * Valid publish_ready endpoints use initial_status=active (auto-published).
     *
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    public function documentationForSave(array $entry)
    {
        $docs = $this->single->documentation($entry);
        $docs['initial_status'] = !empty($entry['publish_ready']) ? 'active' : 'beta';
        $docs['openapi_operation'] = isset($entry['openapi_operation']) ? $entry['openapi_operation'] : null;
        $docs['contract_completeness'] = $this->schemaGenerator->completeness($entry);
        $generator = new APIGuideEndpointAwareExampleGenerator();
        $context = array(
            'method' => strtoupper(trim((string) ($entry['http_method'] ?? 'GET'))),
            'path' => (string) ($entry['path'] ?? ''),
            'name' => trim((string) ($entry['name'] ?? '')),
            'module_slug' => (string) ($entry['module_slug'] ?? ''),
            'for_zip_import' => true,
        );
        // Prefer requestBody example from generated OpenAPI when body params exist.
        if (!empty($entry['openapi_operation']['requestBody']['content']['application/json']['example'])
            && is_array($entry['openapi_operation']['requestBody']['content']['application/json']['example'])
        ) {
            $example = $entry['openapi_operation']['requestBody']['content']['application/json']['example'];
            foreach ($docs['parameters'] as $idx => $param) {
                if (!is_array($param) || ($param['location'] ?? '') !== 'body') {
                    continue;
                }
                $name = (string) ($param['name'] ?? '');
                if ($name !== '' && array_key_exists($name, $example)
                    && ($param['example_value'] === null || $param['example_value'] === ''
                        || $generator->isGenericRequestExample($param['example_value']))
                ) {
                    $docs['parameters'][$idx]['example_value'] = is_scalar($example[$name])
                        ? (string) $example[$name]
                        : json_encode($example[$name]);
                }
            }
        }
        // Final pass: name-aware request examples for NEW endpoint persistence.
        $docs['parameters'] = $generator->enrichRequestParameters(
            isset($docs['parameters']) && is_array($docs['parameters']) ? $docs['parameters'] : array(),
            $context
        );
        // Final pass: source-aware response type repair for NEW endpoint persistence only.
        $docs['responses'] = $generator->refineResponseRows(
            isset($docs['responses']) && is_array($docs['responses']) ? $docs['responses'] : array(),
            $context
        );

        return $docs;
    }

    /**
     * @return APIGuideZipDiscoveryService
     */
    public function discoveryService()
    {
        return $this->discovery;
    }

    /**
     * @return APIGuideOpenApiSchemaGenerator
     */
    public function schemaGenerator()
    {
        return $this->schemaGenerator;
    }

    /**
     * @return APIGuideZipSingleEndpointService
     */
    public function singleEndpointService()
    {
        return $this->single;
    }
}
