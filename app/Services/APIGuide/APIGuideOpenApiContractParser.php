<?php

namespace App\Services\APIGuide;

/**
 * PHP 7.4.33 OpenAPI 3.0 response-contract extractor.
 *
 * Reads OpenAPI JSON/YAML text from a ZIP import. Never executes PHP,
 * never follows external $ref URLs, never calls live APIs.
 * No Composer dependency (app/vendor has none installed for OpenAPI).
 */
class APIGuideOpenApiContractParser
{
    const SOURCE_OPENAPI_EXAMPLE = 'openapi_example';
    const SOURCE_OPENAPI_SCHEMA = 'openapi_schema';

    /**
     * @param array<string, string> $files name => contents
     * @return array<int, array{path: string, http_method: string, responses: array}>
     */
    public function contractsFromFiles(array $files)
    {
        $out = array();
        foreach ($files as $name => $contents) {
            if (!$this->looksLikeOpenApiName((string) $name) && !$this->looksLikeOpenApiBody((string) $contents)) {
                continue;
            }
            $doc = $this->parseDocument((string) $contents, (string) $name);
            if ($doc === null) {
                continue;
            }
            foreach ($this->extractPathContracts($doc) as $row) {
                $out[] = $row;
            }
        }

        return $out;
    }

    /**
     * @param string $contents
     * @param string $fileName
     * @return array<string, mixed>|null
     */
    public function parseDocument($contents, $fileName = '')
    {
        $contents = trim((string) $contents);
        if ($contents === '' || strlen($contents) > 1048576) {
            return null;
        }

        // Block remote document embeddings / script payloads.
        if (preg_match('#<\?php|<script|javascript:#i', $contents)) {
            return null;
        }

        $lowerName = strtolower((string) $fileName);
        $isYaml = (bool) preg_match('/\.(ya?ml)$/i', $lowerName)
            || (isset($contents[0]) && $contents[0] !== '{' && $contents[0] !== '[');

        $doc = null;
        if (!$isYaml || (isset($contents[0]) && ($contents[0] === '{' || $contents[0] === '['))) {
            $decoded = json_decode($contents, true);
            if (is_array($decoded)) {
                $doc = $decoded;
            }
        }
        if ($doc === null && $isYaml) {
            $doc = $this->parseSimpleYaml($contents);
        }
        if (!is_array($doc)) {
            return null;
        }

        $openapi = trim((string) ($doc['openapi'] ?? ''));
        $swagger = trim((string) ($doc['swagger'] ?? ''));
        if ($openapi === '' && $swagger === '') {
            return null;
        }
        if ($openapi !== '' && strpos($openapi, '3.') !== 0) {
            // Accept 3.x only for this importer path.
            if (strpos($openapi, '3') !== 0) {
                return null;
            }
        }

        if ($this->hasBlockedExternalRef($doc)) {
            return null;
        }

        return $doc;
    }

    /**
     * @param array<string, mixed> $doc
     * @return array<int, array{path: string, http_method: string, responses: array}>
     */
    public function extractPathContracts(array $doc)
    {
        $paths = isset($doc['paths']) && is_array($doc['paths']) ? $doc['paths'] : array();
        $components = isset($doc['components']) && is_array($doc['components']) ? $doc['components'] : array();
        $out = array();

        foreach ($paths as $path => $pathItem) {
            if (!is_array($pathItem)) {
                continue;
            }
            $path = $this->normalizePath((string) $path);
            if ($path === '') {
                continue;
            }
            foreach ($pathItem as $method => $operation) {
                $method = strtoupper(trim((string) $method));
                if (!in_array($method, array('GET', 'POST', 'PUT', 'PATCH', 'DELETE'), true)) {
                    continue;
                }
                if (!is_array($operation)) {
                    continue;
                }
                $responses = $this->operationResponses($operation, $components);
                if (!$responses) {
                    continue;
                }
                $out[] = array(
                    'path' => $path,
                    'http_method' => $method,
                    'responses' => $responses,
                );
            }
        }

        return $out;
    }

    /**
     * Match OpenAPI path+method to a discovered ZIP route.
     *
     * @param array<int, array> $contracts
     * @param string $method
     * @param string $path
     * @return array<int, array>|null
     */
    public function matchResponses(array $contracts, $method, $path)
    {
        $method = strtoupper(trim((string) $method));
        $path = $this->normalizePath((string) $path);
        $canonical = $this->canonicalPath($path);
        $best = null;

        foreach ($contracts as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (strtoupper((string) ($row['http_method'] ?? '')) !== $method) {
                continue;
            }
            $candidate = $this->normalizePath((string) ($row['path'] ?? ''));
            if ($candidate === $path || $this->canonicalPath($candidate) === $canonical) {
                $best = isset($row['responses']) && is_array($row['responses'])
                    ? $row['responses']
                    : array();
                break;
            }
            // Soft suffix match for prefixed software roots.
            if (
                $best === null
                && $canonical !== ''
                && substr($this->canonicalPath($candidate), -strlen($canonical)) === $canonical
            ) {
                $best = isset($row['responses']) && is_array($row['responses'])
                    ? $row['responses']
                    : array();
            }
        }

        return $best;
    }

    /**
     * @param array<string, mixed> $operation
     * @param array<string, mixed> $components
     * @return array<int, array{status_code:int,example_json:?string,contract_source:string,partial:bool,title:string,description:string}>
     */
    protected function operationResponses(array $operation, array $components)
    {
        $raw = isset($operation['responses']) && is_array($operation['responses'])
            ? $operation['responses']
            : array();
        $out = array();

        foreach ($raw as $codeKey => $response) {
            $code = $this->statusCodeFromKey($codeKey);
            if ($code < 100 || $code > 599) {
                continue;
            }
            if (!is_array($response)) {
                continue;
            }
            $response = $this->resolveLocalRef($response, $components);
            if (!is_array($response)) {
                continue;
            }

            $built = $this->responseBody($response, $components, $code);
            if ($built === null) {
                $out[] = array(
                    'status_code' => $code,
                    'example_json' => null,
                    'contract_source' => self::SOURCE_OPENAPI_SCHEMA,
                    'partial' => true,
                    'title' => $code >= 200 && $code < 300 ? 'Success' : 'Error',
                    'description' => 'OpenAPI documents this status without a usable example or schema.',
                );
                continue;
            }
            $out[] = $built;
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $response
     * @param array<string, mixed> $components
     * @param int $code
     * @return array|null
     */
    protected function responseBody(array $response, array $components, $code)
    {
        $content = isset($response['content']) && is_array($response['content'])
            ? $response['content']
            : array();

        $jsonContent = null;
        foreach ($content as $type => $media) {
            if (!is_array($media)) {
                continue;
            }
            if (stripos((string) $type, 'json') !== false) {
                $jsonContent = $media;
                break;
            }
            if ($jsonContent === null) {
                $jsonContent = $media;
            }
        }

        if (!is_array($jsonContent)) {
            return null;
        }

        $example = null;
        $source = self::SOURCE_OPENAPI_SCHEMA;
        if (array_key_exists('example', $jsonContent)) {
            $example = $jsonContent['example'];
            $source = self::SOURCE_OPENAPI_EXAMPLE;
        } elseif (!empty($jsonContent['examples']) && is_array($jsonContent['examples'])) {
            foreach ($jsonContent['examples'] as $named) {
                if (!is_array($named)) {
                    continue;
                }
                $named = $this->resolveLocalRef($named, $components);
                if (is_array($named) && array_key_exists('value', $named)) {
                    $example = $named['value'];
                    $source = self::SOURCE_OPENAPI_EXAMPLE;
                    break;
                }
            }
        }

        if ($example === null && !empty($jsonContent['schema']) && is_array($jsonContent['schema'])) {
            $schema = $this->resolveLocalRef($jsonContent['schema'], $components);
            if (is_array($schema)) {
                $example = $this->exampleFromSchema($schema, $components, 0);
                $source = self::SOURCE_OPENAPI_SCHEMA;
            }
        }

        if ($example === null) {
            return null;
        }

        $json = json_encode($example, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json) || $json === '') {
            return null;
        }

        return array(
            'status_code' => (int) $code,
            'example_json' => $json,
            'contract_source' => $source,
            'partial' => $source === self::SOURCE_OPENAPI_SCHEMA,
            'title' => $code >= 200 && $code < 300 ? 'Success' : 'Error',
            'description' => $source === self::SOURCE_OPENAPI_EXAMPLE
                ? 'OpenAPI documented example. Not a live API response.'
                : 'OpenAPI schema-derived example. Runtime contract not verified.',
        );
    }

    /**
     * @param array<string, mixed> $schema
     * @param array<string, mixed> $components
     * @param int $depth
     * @return mixed
     */
    protected function exampleFromSchema(array $schema, array $components, $depth)
    {
        if ($depth > 6) {
            return new \stdClass();
        }

        $schema = $this->resolveLocalRef($schema, $components);
        if (!is_array($schema)) {
            return null;
        }

        if (array_key_exists('example', $schema)) {
            return $schema['example'];
        }
        if (array_key_exists('default', $schema)) {
            return $schema['default'];
        }

        if (!empty($schema['allOf']) && is_array($schema['allOf'])) {
            $merged = array();
            foreach ($schema['allOf'] as $part) {
                if (!is_array($part)) {
                    continue;
                }
                $value = $this->exampleFromSchema($part, $components, $depth + 1);
                if (is_array($value)) {
                    $merged = array_merge($merged, $value);
                }
            }
            return $merged;
        }

        $type = strtolower(trim((string) ($schema['type'] ?? '')));
        if ($type === '' && !empty($schema['properties'])) {
            $type = 'object';
        }
        if ($type === '' && !empty($schema['items'])) {
            $type = 'array';
        }

        if ($type === 'object' || (!empty($schema['properties']) && is_array($schema['properties']))) {
            $obj = array();
            $props = isset($schema['properties']) && is_array($schema['properties'])
                ? $schema['properties']
                : array();
            $count = 0;
            foreach ($props as $name => $propSchema) {
                if ($count >= 12) {
                    break;
                }
                if (!is_array($propSchema)) {
                    continue;
                }
                $obj[(string) $name] = $this->exampleFromSchema($propSchema, $components, $depth + 1);
                $count++;
            }
            return $obj;
        }

        if ($type === 'array') {
            $items = isset($schema['items']) && is_array($schema['items']) ? $schema['items'] : array('type' => 'string');
            return array($this->exampleFromSchema($items, $components, $depth + 1));
        }

        if ($type === 'integer' || $type === 'number') {
            return isset($schema['enum'][0]) ? $schema['enum'][0] : ($type === 'integer' ? 1 : 1.0);
        }
        if ($type === 'boolean') {
            return true;
        }
        if (!empty($schema['enum']) && is_array($schema['enum'])) {
            return $schema['enum'][0];
        }
        $format = strtolower(trim((string) ($schema['format'] ?? '')));
        if ($format === 'date-time') {
            return '2026-01-15T10:00:00Z';
        }
        if ($format === 'date') {
            return '2026-01-15';
        }
        if ($format === 'email') {
            return 'user@example.com';
        }
        if ($format === 'uuid') {
            return '00000000-0000-4000-8000-000000000001';
        }

        return 'string';
    }

    /**
     * @param mixed $node
     * @param array<string, mixed> $components
     * @return mixed
     */
    protected function resolveLocalRef($node, array $components)
    {
        if (!is_array($node) || empty($node['$ref']) || !is_string($node['$ref'])) {
            return $node;
        }
        $ref = trim($node['$ref']);
        if ($ref === '' || preg_match('#^(https?:|//)#i', $ref)) {
            return null;
        }
        if (strpos($ref, '#/components/') !== 0) {
            return null;
        }
        $parts = explode('/', substr($ref, strlen('#/components/')));
        $cursor = $components;
        foreach ($parts as $part) {
            $part = str_replace('~1', '/', str_replace('~0', '~', rawurldecode($part)));
            if (!is_array($cursor) || !array_key_exists($part, $cursor)) {
                return null;
            }
            $cursor = $cursor[$part];
        }

        return is_array($cursor) ? $cursor : null;
    }

    /**
     * @param mixed $node
     * @return bool
     */
    protected function hasBlockedExternalRef($node)
    {
        if (is_array($node)) {
            if (isset($node['$ref']) && is_string($node['$ref'])) {
                $ref = trim($node['$ref']);
                if (preg_match('#^(https?:|//|file:)#i', $ref)) {
                    return true;
                }
                // Non-component local refs are ignored, not followed.
            }
            foreach ($node as $child) {
                if ($this->hasBlockedExternalRef($child)) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function statusCodeFromKey($key)
    {
        $key = trim((string) $key);
        if (preg_match('/^[1-5][0-9]{2}$/', $key)) {
            return (int) $key;
        }
        if (strcasecmp($key, 'default') === 0) {
            return 200;
        }

        return 0;
    }

    protected function normalizePath($path)
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        $path = '/' . ltrim($path, '/');
        $path = (string) preg_replace('#/+#', '/', $path);
        // OpenAPI {id} already matches ZIP route placeholders.
        return rtrim($path, '/') === '' ? '/' : rtrim($path, '/');
    }

    protected function canonicalPath($path)
    {
        $path = strtolower($this->normalizePath($path));
        return (string) preg_replace('/\{[a-z_][a-z0-9_]*\}/i', '{variable}', $path);
    }

    protected function looksLikeOpenApiName($name)
    {
        $name = str_replace('\\', '/', strtolower((string) $name));
        if (!preg_match('/\.(json|ya?ml)$/', $name)) {
            return false;
        }
        $base = basename($name);
        if (preg_match('/^(openapi|swagger)/', $base)) {
            return true;
        }

        return (bool) preg_match('#(^|/)(openapi|swagger|api[-_]?spec|docs?/openapi)#', $name);
    }

    protected function looksLikeOpenApiBody($contents)
    {
        $head = substr((string) $contents, 0, 400);
        return (bool) preg_match('/["\']?openapi["\']?\s*[:=]\s*["\']?3\./i', $head)
            || (bool) preg_match('/["\']?swagger["\']?\s*[:=]\s*["\']?2\./i', $head);
    }

    /**
     * Minimal indentation YAML reader for OpenAPI maps/lists/scalars.
     * Not a full YAML 1.2 engine — sufficient for typical OpenAPI response docs.
     *
     * @param string $yaml
     * @return array<string, mixed>|null
     */
    protected function parseSimpleYaml($yaml)
    {
        $lines = preg_split("/\r\n|\n|\r/", (string) $yaml);
        if (!is_array($lines)) {
            return null;
        }
        if (count($lines) > 20000) {
            return null;
        }
        $filtered = array();
        foreach ($lines as $line) {
            if (preg_match('/^\s*#/', $line) || trim($line) === '') {
                continue;
            }
            if (preg_match('/^\s*---\s*$/', $line) || preg_match('/^\s*\.\.\.\s*$/', $line)) {
                continue;
            }
            $filtered[] = $line;
            if (count($filtered) > 15000) {
                return null;
            }
        }
        $index = 0;
        $guard = array('steps' => 0);
        $value = $this->yamlParseBlock($filtered, $index, 0, $guard);
        return is_array($value) ? $value : null;
    }

    /**
     * @param array<int, string> $lines
     * @param int $index
     * @param int $indent
     * @param array{steps:int} $guard
     * @return mixed
     */
    protected function yamlParseBlock(array $lines, &$index, $indent, array &$guard = null)
    {
        if ($guard === null) {
            $guard = array('steps' => 0);
        }
        $map = array();
        $list = array();
        $isList = null;

        while ($index < count($lines)) {
            $guard['steps']++;
            if ($guard['steps'] > 50000) {
                return null;
            }
            $line = $lines[$index];
            if (!preg_match('/^( *)(.*)$/', $line, $m)) {
                $index++;
                continue;
            }
            $spaces = strlen($m[1]);
            $body = $m[2];
            if ($spaces < $indent) {
                break;
            }
            if ($spaces > $indent && $isList === null && $map === array() && $list === array()) {
                // Unexpected deeper indent without parent key.
                $index++;
                continue;
            }
            if ($spaces > $indent) {
                break;
            }

            if (preg_match('/^-\s*(.*)$/', $body, $lm)) {
                if ($isList === false) {
                    break;
                }
                $isList = true;
                $rest = trim($lm[1]);
                $index++;
                if ($rest === '' || $rest === '|' || $rest === '>') {
                    $list[] = $this->yamlParseBlock($lines, $index, $indent + 2, $guard);
                } elseif (preg_match('/^([^:]+):\s*(.*)$/', $rest, $km)) {
                    $key = trim($km[1]);
                    $val = trim($km[2]);
                    $item = array();
                    if ($val === '' || $val === '|' || $val === '>') {
                        $item[$key] = $this->yamlParseBlock($lines, $index, $indent + 2, $guard);
                    } else {
                        $item[$key] = $this->yamlScalar($val);
                        // continuation map under list item
                        if ($index < count($lines)) {
                            if (preg_match('/^( *)/', $lines[$index], $nm) && strlen($nm[1]) >= $indent + 2) {
                                $more = $this->yamlParseBlock($lines, $index, $indent + 2, $guard);
                                if (is_array($more)) {
                                    $item = array_merge($item, $more);
                                }
                            }
                        }
                    }
                    $list[] = $item;
                } else {
                    $list[] = $this->yamlScalar($rest);
                }
                continue;
            }

            if (preg_match('/^([^:]+):\s*(.*)$/', $body, $km)) {
                if ($isList === true) {
                    break;
                }
                $isList = false;
                $key = trim($km[1]);
                $val = trim($km[2]);
                $index++;
                if ($val === '' || $val === '|' || $val === '>') {
                    $map[$key] = $this->yamlParseBlock($lines, $index, $indent + 2, $guard);
                } else {
                    $map[$key] = $this->yamlScalar($val);
                }
                continue;
            }

            $index++;
        }

        if ($isList === true) {
            return $list;
        }

        return $map;
    }

    /**
     * @param string $value
     * @return mixed
     */
    protected function yamlScalar($value)
    {
        $value = trim((string) $value);
        if ($value === '~' || strcasecmp($value, 'null') === 0) {
            return null;
        }
        if (strcasecmp($value, 'true') === 0) {
            return true;
        }
        if (strcasecmp($value, 'false') === 0) {
            return false;
        }
        if (preg_match('/^-?\d+$/', $value)) {
            return (int) $value;
        }
        if (preg_match('/^-?\d+\.\d+$/', $value)) {
            return (float) $value;
        }
        if (
            (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"')
            || (strlen($value) >= 2 && $value[0] === "'" && substr($value, -1) === "'")
        ) {
            return substr($value, 1, -1);
        }

        return $value;
    }
}
