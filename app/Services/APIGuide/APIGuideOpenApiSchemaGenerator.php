<?php

namespace App\Services\APIGuide;

/**
 * Builds internal OpenAPI 3.0-compatible structures from PHP-inferred
 * endpoint contracts. Generated documents are SOURCE-INFERRED — not verified.
 *
 * Does not execute application code. PHP 7.4.33 compatible.
 */
class APIGuideOpenApiSchemaGenerator
{
    /**
     * Full OpenAPI 3.0 document for a set of discovery endpoints.
     *
     * @param array<int, array<string, mixed>> $endpoints
     * @param string $title
     * @return array<string, mixed>
     */
    public function documentFromEndpoints(array $endpoints, $title = 'API Guide Source-Inferred Contract')
    {
        $paths = array();
        $components = array('schemas' => array());
        foreach ($endpoints as $endpoint) {
            if (!is_array($endpoint) || empty($endpoint['publish_ready'])) {
                continue;
            }
            $operation = $this->operationFromEndpoint($endpoint);
            if ($operation === null) {
                continue;
            }
            $path = $this->openApiPath((string) ($endpoint['path'] ?? ''));
            $method = strtolower(trim((string) ($endpoint['http_method'] ?? '')));
            if ($path === '' || $method === '') {
                continue;
            }
            if (!isset($paths[$path])) {
                $paths[$path] = array();
            }
            $paths[$path][$method] = $operation['operation'];
            foreach ($operation['schemas'] as $name => $schema) {
                if (!isset($components['schemas'][$name])) {
                    $components['schemas'][$name] = $schema;
                }
            }
        }
        $doc = array(
            'openapi' => '3.0.3',
            'info' => array(
                'title' => (string) $title,
                'version' => 'source-inferred',
                'description' => 'Generated from PHP static analysis. Not independently verified.',
            ),
            'paths' => $paths,
        );
        if (!empty($components['schemas'])) {
            $doc['components'] = $components;
        }

        return $doc;
    }

    /**
     * One OpenAPI operation + optional reusable schemas for a discovery endpoint.
     *
     * @param array<string, mixed> $endpoint
     * @return array{operation: array, schemas: array}|null
     */
    public function operationFromEndpoint(array $endpoint)
    {
        $method = strtoupper(trim((string) ($endpoint['http_method'] ?? '')));
        $path = (string) ($endpoint['path'] ?? '');
        if ($method === '' || $path === '') {
            return null;
        }

        $schemas = array();
        $parameters = array();
        $bodyProps = array();
        $bodyRequired = array();

        foreach ((array) ($endpoint['parameters'] ?? array()) as $param) {
            if (!is_array($param)) {
                continue;
            }
            $name = trim((string) ($param['name'] ?? ''));
            $in = strtolower(trim((string) ($param['in'] ?? 'query')));
            if ($name === '' || !in_array($in, array('path', 'query', 'header', 'body'), true)) {
                continue;
            }
            $schema = $this->scalarSchema((string) ($param['type'] ?? 'string'));
            if ($in === 'body') {
                $bodyProps[$name] = $schema;
                if (!empty($param['required'])) {
                    $bodyRequired[] = $name;
                }
                continue;
            }
            $parameters[] = array(
                'name' => $name,
                'in' => $in,
                'required' => $in === 'path' ? true : !empty($param['required']),
                'schema' => $schema,
                'description' => 'Source-inferred parameter (not verified).',
                'x-ag-provenance' => 'php_inferred',
            );
        }

        $operation = array(
            'summary' => (string) ($endpoint['name'] ?? ($method . ' ' . $path)),
            'operationId' => $this->operationId($method, $path),
            'x-ag-contract-source' => 'php_inferred',
            'x-ag-completeness' => $this->completeness($endpoint),
            'responses' => array(),
        );
        if ($parameters) {
            $operation['parameters'] = $parameters;
        }
        if ($bodyProps && in_array($method, array('POST', 'PUT', 'PATCH', 'DELETE'), true)) {
            $bodySchema = array(
                'type' => 'object',
                'properties' => $bodyProps,
                'additionalProperties' => true,
            );
            if ($bodyRequired) {
                $bodySchema['required'] = array_values(array_unique($bodyRequired));
            }
            $operation['requestBody'] = array(
                'required' => !empty($bodyRequired),
                'content' => array(
                    'application/json' => array(
                        'schema' => $bodySchema,
                        'example' => $this->exampleFromSchema($bodySchema),
                    ),
                ),
                'x-ag-provenance' => 'php_inferred',
            );
        }

        $seen = array();
        foreach ((array) ($endpoint['response_examples'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = (int) ($row['status_code'] ?? 0);
            if ($code < 100 || $code > 599 || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $source = (string) ($row['contract_source'] ?? APIGuideResponseContractBuilder::SOURCE_PHP);
            $json = trim((string) ($row['example_json'] ?? ''));
            $decoded = $json !== '' ? json_decode($json, true) : null;
            $schema = is_array($decoded)
                ? $this->schemaFromValue($decoded)
                : array('type' => 'object', 'additionalProperties' => true);
            $content = array(
                'application/json' => array(
                    'schema' => $schema,
                ),
            );
            if (is_array($decoded)) {
                $content['application/json']['example'] = $decoded;
            }
            $operation['responses'][(string) $code] = array(
                'description' => trim((string) ($row['description'] ?? '')) !== ''
                    ? (string) $row['description']
                    : ($code >= 200 && $code < 300 ? 'Success' : 'Error'),
                'content' => $content,
                'x-ag-provenance' => $source,
                'x-ag-partial' => !empty($row['partial']),
            );
        }
        if (!$operation['responses']) {
            $operation['responses']['200'] = array(
                'description' => 'Undocumented success (illustrative)',
                'content' => array(
                    'application/json' => array(
                        'schema' => array('type' => 'object'),
                    ),
                ),
                'x-ag-provenance' => APIGuideResponseContractBuilder::SOURCE_ILLUSTRATIVE,
            );
        }

        return array('operation' => $operation, 'schemas' => $schemas);
    }

    /**
     * Attach openapi_operation (+ document fragment) onto discovery endpoints.
     *
     * @param array<int, array<string, mixed>> $endpoints
     * @param string $title
     * @return array{endpoints: array, document: array}
     */
    public function attachToEndpoints(array $endpoints, $title = 'API Guide Source-Inferred Contract')
    {
        $document = $this->documentFromEndpoints($endpoints, $title);
        foreach ($endpoints as $idx => $endpoint) {
            if (!is_array($endpoint)) {
                continue;
            }
            $built = $this->operationFromEndpoint($endpoint);
            if ($built === null) {
                continue;
            }
            $endpoints[$idx]['openapi_operation'] = $built['operation'];
            $endpoints[$idx]['openapi_contract_source'] = 'php_generated';
            $path = $this->openApiPath((string) ($endpoint['path'] ?? ''));
            $method = strtolower(trim((string) ($endpoint['http_method'] ?? '')));
            if ($path !== '' && $method !== '' && isset($document['paths'][$path][$method])) {
                $endpoints[$idx]['openapi_path_item'] = array($path => array($method => $document['paths'][$path][$method]));
            }
        }

        return array('endpoints' => $endpoints, 'document' => $document);
    }

    /**
     * @param mixed $value
     * @return array<string, mixed>
     */
    public function schemaFromValue($value)
    {
        if ($value instanceof \stdClass) {
            return array('type' => 'object', 'additionalProperties' => true);
        }
        if ($value === null) {
            return array('nullable' => true);
        }
        if (is_bool($value)) {
            return array('type' => 'boolean');
        }
        if (is_int($value)) {
            return array('type' => 'integer');
        }
        if (is_float($value)) {
            return array('type' => 'number');
        }
        if (is_string($value)) {
            return array('type' => 'string');
        }
        if (!is_array($value)) {
            return array('type' => 'string');
        }
        if ($value === array()) {
            return array('type' => 'array', 'items' => array());
        }
        $isList = array_keys($value) === range(0, count($value) - 1);
        if ($isList) {
            $item = isset($value[0]) ? $this->schemaFromValue($value[0]) : array();
            return array('type' => 'array', 'items' => $item);
        }
        $properties = array();
        foreach ($value as $key => $child) {
            if (!is_string($key) && !is_int($key)) {
                continue;
            }
            $properties[(string) $key] = $this->schemaFromValue($child);
        }

        return array(
            'type' => 'object',
            'properties' => $properties,
            'additionalProperties' => false,
        );
    }

    /**
     * @param array<string, mixed> $schema
     * @return mixed
     */
    public function exampleFromSchema(array $schema)
    {
        $type = isset($schema['type']) ? (string) $schema['type'] : '';
        if ($type === 'object') {
            $out = array();
            foreach ((array) ($schema['properties'] ?? array()) as $name => $child) {
                if (!is_array($child)) {
                    continue;
                }
                $out[$name] = $this->exampleFromSchema($child);
            }
            return $out;
        }
        if ($type === 'array') {
            $items = isset($schema['items']) && is_array($schema['items']) ? $schema['items'] : array();
            return array($this->exampleFromSchema($items));
        }
        if ($type === 'integer') {
            return 0;
        }
        if ($type === 'number') {
            return 0.0;
        }
        if ($type === 'boolean') {
            return false;
        }
        if (!empty($schema['nullable'])) {
            return null;
        }

        return '';
    }

    /**
     * @param array<string, mixed> $endpoint
     * @return string
     */
    public function completeness(array $endpoint)
    {
        $hasSuccess = false;
        $partial = false;
        $source = 'unknown';
        foreach ((array) ($endpoint['response_examples'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = (int) ($row['status_code'] ?? 0);
            $json = trim((string) ($row['example_json'] ?? ''));
            if ($code >= 200 && $code < 300 && $json !== '' && $json !== '{"success":true}') {
                $hasSuccess = true;
            }
            if (!empty($row['partial'])) {
                $partial = true;
            }
            if (!empty($row['contract_source'])) {
                $source = (string) $row['contract_source'];
            }
        }
        if (!$hasSuccess) {
            return 'illustrative';
        }
        if ($partial || $source === APIGuideResponseContractBuilder::SOURCE_PHP) {
            return $partial ? 'partial' : 'source_inferred';
        }
        if ($source === APIGuideResponseContractBuilder::SOURCE_OPENAPI_EXAMPLE) {
            return 'openapi_documented';
        }
        if ($source === APIGuideResponseContractBuilder::SOURCE_VERIFIED) {
            return 'verified';
        }

        return 'source_inferred';
    }

    private function scalarSchema($type)
    {
        $type = strtolower(trim((string) $type));
        if (in_array($type, array('int', 'integer'), true)) {
            return array('type' => 'integer');
        }
        if (in_array($type, array('float', 'double', 'number'), true)) {
            return array('type' => 'number');
        }
        if (in_array($type, array('bool', 'boolean'), true)) {
            return array('type' => 'boolean');
        }
        if ($type === 'array') {
            return array('type' => 'array', 'items' => array('type' => 'string'));
        }
        if ($type === 'object') {
            return array('type' => 'object', 'additionalProperties' => true);
        }

        return array('type' => 'string');
    }

    private function openApiPath($path)
    {
        $path = '/' . ltrim(str_replace('\\', '/', (string) $path), '/');
        $path = preg_replace('#/+#', '/', $path);

        return (string) $path;
    }

    private function operationId($method, $path)
    {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $method . '_' . $path));
        $slug = trim((string) $slug, '_');

        return substr($slug, 0, 80);
    }
}
