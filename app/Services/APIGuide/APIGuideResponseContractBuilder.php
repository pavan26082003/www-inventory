<?php

namespace App\Services\APIGuide;

/**
 * Builds ag_responses rows for NEW ZIP imports only.
 *
 * Priority (highest first):
 * 1. verified_example
 * 2. openapi_example / openapi_schema
 * 3. php_inferred
 * 4. illustrative (endpoint-specific, clearly labeled)
 *
 * Never overwrites previously imported endpoint documentation.
 */
class APIGuideResponseContractBuilder
{
    const SOURCE_VERIFIED = 'verified_example';
    const SOURCE_OPENAPI_EXAMPLE = 'openapi_example';
    const SOURCE_OPENAPI_SCHEMA = 'openapi_schema';
    const SOURCE_PHP = 'php_inferred';
    const SOURCE_ILLUSTRATIVE = 'illustrative';

    /** @var APIGuideOpenApiContractParser */
    protected $openApiParser;

    /** @var APIGuideEndpointAwareExampleGenerator */
    protected $exampleGenerator;

    public function __construct(
        APIGuideOpenApiContractParser $openApiParser = null,
        APIGuideEndpointAwareExampleGenerator $exampleGenerator = null
    ) {
        $this->openApiParser = $openApiParser ?: new APIGuideOpenApiContractParser();
        $this->exampleGenerator = $exampleGenerator ?: new APIGuideEndpointAwareExampleGenerator();
    }

    public function openApiParser()
    {
        return $this->openApiParser;
    }

    /**
     * @return APIGuideEndpointAwareExampleGenerator
     */
    public function exampleGenerator()
    {
        return $this->exampleGenerator;
    }

    /**
     * @param array<string, string> $specFiles
     * @return array<int, array>
     */
    public function contractsFromSpecFiles(array $specFiles)
    {
        return $this->openApiParser->contractsFromFiles($specFiles);
    }

    /**
     * Merge OpenAPI + PHP analyzer examples into response_examples for one endpoint.
     *
     * @param array<string, mixed> $endpoint discovery endpoint row
     * @param array<int, array>|null $openApiResponses matched OpenAPI responses
     * @return array<string, mixed> endpoint with response_examples + contract meta
     */
    public function enrichEndpoint(array $endpoint, $openApiResponses = null)
    {
        $method = strtoupper(trim((string) ($endpoint['http_method'] ?? 'GET')));
        $path = (string) ($endpoint['path'] ?? '');
        $existing = isset($endpoint['response_examples']) && is_array($endpoint['response_examples'])
            ? $endpoint['response_examples']
            : array();

        $byStatus = array();

        // PHP-inferred first (lower priority; may be replaced).
        foreach ($existing as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = (int) ($row['status_code'] ?? 0);
            if ($code < 100) {
                continue;
            }
            $source = (string) ($row['contract_source'] ?? '');
            if ($source === '') {
                $source = !empty($row['example_json'])
                    ? self::SOURCE_PHP
                    : self::SOURCE_ILLUSTRATIVE;
            }
            $byStatus[$code] = $this->normalizeRow($row, $source, $method, $path, $code);
        }

        if (is_array($openApiResponses)) {
            foreach ($openApiResponses as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $code = (int) ($row['status_code'] ?? 0);
                if ($code < 100) {
                    continue;
                }
                $source = (string) ($row['contract_source'] ?? self::SOURCE_OPENAPI_SCHEMA);
                $candidate = $this->normalizeRow($row, $source, $method, $path, $code);
                if (!isset($byStatus[$code]) || $this->priority($candidate['contract_source']) > $this->priority($byStatus[$code]['contract_source'])) {
                    $byStatus[$code] = $candidate;
                }
            }
        }

        $name = trim((string) ($endpoint['name'] ?? ''));

        // Hydrate low-information success bodies with endpoint-aware demos.
        foreach ($byStatus as $code => $row) {
            if ((int) $code < 200 || (int) $code >= 300) {
                continue;
            }
            $json = isset($row['example_json']) ? $row['example_json'] : '';
            $desc = (string) ($row['description'] ?? '');
            $source = (string) ($row['contract_source'] ?? '');
            if ($source === self::SOURCE_VERIFIED || $source === self::SOURCE_OPENAPI_EXAMPLE) {
                continue;
            }
            if (!$this->exampleGenerator->isLowInformation($json, $desc)) {
                continue;
            }
            $generated = $this->exampleGenerator->generate(array(
                'method' => $method,
                'path' => $path,
                'name' => $name,
                'status_code' => (int) $code,
                'existing_json' => $json,
                'module_slug' => (string) ($endpoint['module_slug'] ?? ''),
            ));
            $after = (string) ($generated['json'] ?? '');
            if ($after === '' || $after === '{}') {
                continue;
            }
            // Final in-memory type repair for Ready/Tab/Can vs invented arrays.
            $after = $this->exampleGenerator->refineResponseExample($after, array(
                'method' => $method,
                'path' => $path,
                'name' => $name,
                'module_slug' => (string) ($endpoint['module_slug'] ?? ''),
            ));
            $newSource = !empty($generated['hydrated'])
                ? self::SOURCE_PHP
                : self::SOURCE_ILLUSTRATIVE;
            $byStatus[$code] = $this->normalizeRow(
                array(
                    'status_code' => (int) $code,
                    'example_json' => $after,
                    'partial' => true,
                    'title' => (string) ($row['title'] ?? 'Success'),
                    'description' => !empty($generated['hydrated'])
                        ? 'Source-inferred field names with illustrative demo values (runtime values not verified).'
                        : APIGuideEndpointAwareExampleGenerator::DISCLAIMER,
                ),
                $newSource,
                $method,
                $path,
                (int) $code,
                $name
            );
        }

        // Always refine php_inferred success bodies in memory so empty static
        // option lists (metrics, time zones) and entity placeholders fill when
        // source-supported values exist — without touching verified examples.
        foreach ($byStatus as $code => $row) {
            if ((int) $code < 200 || (int) $code >= 300) {
                continue;
            }
            $source = (string) ($row['contract_source'] ?? '');
            if ($source === self::SOURCE_VERIFIED || $source === self::SOURCE_OPENAPI_EXAMPLE) {
                continue;
            }
            $json = isset($row['example_json']) ? (string) $row['example_json'] : '';
            if ($json === '') {
                continue;
            }
            $refined = $this->exampleGenerator->refineResponseExample($json, array(
                'method' => $method,
                'path' => $path,
                'name' => $name,
                'module_slug' => (string) ($endpoint['module_slug'] ?? ''),
            ));
            if ($refined !== '' && $refined !== $json) {
                $row['example_json'] = $refined;
                $row['partial'] = true;
                $byStatus[$code] = $this->normalizeRow($row, $source !== '' ? $source : self::SOURCE_PHP, $method, $path, (int) $code, $name);
            }
        }

        // Ensure at least one success illustrative/fallback if nothing usable.
        $hasSuccess = false;
        foreach ($byStatus as $row) {
            if ((int) $row['status_code'] >= 200 && (int) $row['status_code'] < 300 && !empty($row['example_json'])) {
                $hasSuccess = true;
                break;
            }
        }
        if (!$hasSuccess) {
            $fallbackCode = $method === 'POST' ? 201 : ($method === 'DELETE' ? 200 : 200);
            $byStatus[$fallbackCode] = $this->normalizeRow(
                array(
                    'status_code' => $fallbackCode,
                    'example_json' => $this->illustrativeJson($method, $path, $fallbackCode, $name),
                    'partial' => true,
                ),
                self::SOURCE_ILLUSTRATIVE,
                $method,
                $path,
                $fallbackCode,
                $name
            );
        }

        ksort($byStatus);
        $endpoint['response_examples'] = array_values($byStatus);
        $endpoint['response_contract_meta'] = array(
            'sources' => array_values(array_unique(array_map(function ($r) {
                return (string) $r['contract_source'];
            }, $byStatus))),
            'matched_openapi' => is_array($openApiResponses) && count($openApiResponses) > 0,
        );

        return $endpoint;
    }

    /**
     * Parse contract_source tag from stored ag_responses.description.
     *
     * @param string $description
     * @return string
     */
    public function sourceFromDescription($description)
    {
        if (preg_match('/\[contract_source=([a-z_]+)\]/i', (string) $description, $m)) {
            return strtolower($m[1]);
        }

        return '';
    }

    /**
     * Human label for Send simulator UI — never claims inferred/illustrative are verified.
     *
     * @param string $source
     * @return array{response_source:string,response_label:string,contract_verified:bool}
     */
    public function simulatorLabels($source)
    {
        $source = strtolower(trim((string) $source));
        switch ($source) {
            case self::SOURCE_VERIFIED:
                return array(
                    'response_source' => 'verified_example',
                    'response_label' => 'Verified',
                    'contract_verified' => true,
                    'response_disclaimer' => '',
                );
            case self::SOURCE_OPENAPI_EXAMPLE:
                return array(
                    'response_source' => 'openapi_example',
                    'response_label' => 'Documented',
                    'contract_verified' => false,
                    'response_disclaimer' => '',
                );
            case self::SOURCE_OPENAPI_SCHEMA:
                return array(
                    'response_source' => 'openapi_schema',
                    'response_label' => 'Documented',
                    'contract_verified' => false,
                    'response_disclaimer' => '',
                );
            case self::SOURCE_PHP:
                return array(
                    'response_source' => 'php_inferred',
                    'response_label' => 'Source-Inferred / Partial',
                    'contract_verified' => false,
                    'response_disclaimer' => '',
                );
            case 'php_inferred_partial':
                return array(
                    'response_source' => 'php_inferred_partial',
                    'response_label' => 'Source-Inferred / Partial',
                    'contract_verified' => false,
                    'response_disclaimer' => '',
                );
            case self::SOURCE_ILLUSTRATIVE:
            default:
                return array(
                    'response_source' => 'illustrative',
                    'response_label' => 'Simulated / Illustrative',
                    'contract_verified' => false,
                    'response_disclaimer' => APIGuideEndpointAwareExampleGenerator::DISCLAIMER,
                );
        }
    }

    /**
     * Resolve Send UI labels from a stored ag_responses description tag.
     *
     * @param string $description
     * @return array{response_source:string,response_label:string,contract_verified:bool}
     */
    public function simulatorLabelsFromDescription($description)
    {
        $description = (string) $description;
        $source = $this->sourceFromDescription($description);
        if ($source === '') {
            return $this->simulatorLabels(self::SOURCE_ILLUSTRATIVE);
        }
        if ($source === self::SOURCE_PHP
            && stripos($description, 'Partial source-inferred') !== false
        ) {
            return $this->simulatorLabels('php_inferred_partial');
        }

        return $this->simulatorLabels($source);
    }

    /**
     * @param array $row
     * @param string $source
     * @param string $method
     * @param string $path
     * @param int $code
     * @return array
     */
    protected function normalizeRow(array $row, $source, $method, $path, $code, $name = '')
    {
        $json = isset($row['example_json']) ? $row['example_json'] : null;
        if (is_array($json) || is_object($json)) {
            $json = json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }
        if (!is_string($json) || trim($json) === '') {
            if ($source === self::SOURCE_ILLUSTRATIVE || empty($row['example_json'])) {
                $json = $this->illustrativeJson($method, $path, $code, $name);
                $source = self::SOURCE_ILLUSTRATIVE;
            } else {
                $json = null;
            }
        }

        $title = trim((string) ($row['title'] ?? ''));
        if ($title === '') {
            $title = $code >= 200 && $code < 300 ? 'Success' : 'Error';
        }
        $description = trim((string) ($row['description'] ?? ''));
        if ($description === '') {
            $description = $this->defaultDescription($source);
        }

        return array(
            'status_code' => (int) $code,
            'example_json' => $json,
            'partial' => !empty($row['partial']) || $source !== self::SOURCE_VERIFIED && $source !== self::SOURCE_OPENAPI_EXAMPLE,
            'contract_source' => $source,
            'title' => $title,
            'description' => $description,
        );
    }

    protected function priority($source)
    {
        switch (strtolower((string) $source)) {
            case self::SOURCE_VERIFIED:
                return 40;
            case self::SOURCE_OPENAPI_EXAMPLE:
                return 30;
            case self::SOURCE_OPENAPI_SCHEMA:
                return 25;
            case self::SOURCE_PHP:
                return 15;
            case self::SOURCE_ILLUSTRATIVE:
            default:
                return 5;
        }
    }

    /**
     * Rows ready for ag_responses insert (new endpoints only).
     *
     * @param array<string, mixed> $endpoint
     * @return array<int, array{status_code:int,title:string,description:string,content_type:string,example_json:?string}>
     */
    public function agResponseRows(array $endpoint)
    {
        $examples = isset($endpoint['response_examples']) && is_array($endpoint['response_examples'])
            ? $endpoint['response_examples']
            : array();
        $rows = array();
        foreach ($examples as $ex) {
            if (!is_array($ex)) {
                continue;
            }
            $code = (int) ($ex['status_code'] ?? 0);
            if ($code < 100) {
                continue;
            }
            $source = (string) ($ex['contract_source'] ?? self::SOURCE_ILLUSTRATIVE);
            $title = trim((string) ($ex['title'] ?? ''));
            if ($title === '') {
                $title = $code >= 200 && $code < 300 ? 'Success' : 'Error';
            }
            $baseDescription = (string) ($ex['description'] ?? '');
            if (!empty($ex['partial']) && $source === self::SOURCE_PHP
                && stripos($baseDescription, 'Partial source-inferred') === false
            ) {
                $baseDescription = 'Partial source-inferred response; some nested values unresolved.';
            }
            $description = $this->taggedDescription($source, $baseDescription);
            $rows[] = array(
                'status_code' => $code,
                'title' => $title,
                'description' => $description,
                'content_type' => 'application/json',
                'example_json' => isset($ex['example_json']) ? $ex['example_json'] : null,
            );
        }

        return $rows;
    }

    protected function taggedDescription($source, $description)
    {
        $description = trim((string) $description);
        if ($description === '') {
            $description = $this->defaultDescription($source);
        }
        if (!preg_match('/\[contract_source=/i', $description)) {
            $description = '[contract_source=' . $source . '] ' . $description;
        }

        return $description;
    }

    protected function defaultDescription($source)
    {
        $labels = $this->simulatorLabels($source);

        return $labels['response_label'];
    }

    /**
     * Endpoint-specific illustrative JSON — clearly not verified.
     *
     * @param string $method
     * @param string $path
     * @param int $code
     * @param string $name
     * @return string
     */
    public function illustrativeJson($method, $path, $code = 200, $name = '')
    {
        $generated = $this->exampleGenerator->generate(array(
            'method' => $method,
            'path' => $path,
            'name' => $name,
            'status_code' => (int) $code,
        ));

        return (string) ($generated['json'] ?? '{}');
    }
}
