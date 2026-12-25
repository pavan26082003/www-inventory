<?php

namespace App\Services\APIGuide;

use InvalidArgumentException;

/**
 * Selects exactly one API from a source ZIP for the Add API form.
 * PHP inside the archive is not executed. PHP 7.4 compatible.
 */
class APIGuideZipSingleEndpointService
{
    /**
     * @return array{entry: array, discovered: int}
     */
    public function select($zipPath, $moduleName, $method, $path)
    {
        $scanner = new APIGuideZipDiscoveryService();
        $discovery = $scanner->discover($zipPath, (string) $moduleName);

        return $this->selectFromDiscovery($discovery, $method, $path);
    }

    /**
     * Select one publish_ready endpoint from an already-run discovery result
     * (shared pipeline / OpenAPI generation).
     *
     * @param array<string, mixed> $discovery
     * @return array{entry: array, discovered: int}
     */
    public function selectFromDiscovery(array $discovery, $method, $path)
    {
        $ready = array();
        foreach ((array) ($discovery['endpoints'] ?? array()) as $entry) {
            if (!is_array($entry) || empty($entry['publish_ready'])) {
                continue;
            }
            $ready[] = $entry;
        }
        $method = strtoupper(trim((string) $method));
        $path = trim((string) $path);
        $discovered = count((array) ($discovery['endpoints'] ?? array()));
        if (!$ready) {
            throw new InvalidArgumentException('No supported API was found in the ZIP. Include its route file and controller.');
        }
        if (count($ready) === 1 && $path === '') {
            return array('entry' => $ready[0], 'discovered' => $discovered);
        }
        if ($path === '' || $method === '') {
            throw new InvalidArgumentException('The ZIP contains more than one API. Enter the API path and HTTP method for the single API to add.');
        }
        $matches = array();
        foreach ($ready as $entry) {
            $entryMethod = strtoupper((string) ($entry['http_method'] ?? ''));
            $entryPath = $this->canonicalPath((string) ($entry['path'] ?? ''));
            if ($entryPath !== $this->canonicalPath($path) || $entryMethod !== $method) {
                continue;
            }
            $matches[] = $entry;
        }
        if (count($matches) === 1) {
            return array('entry' => $matches[0], 'discovered' => $discovered);
        }
        if (count($matches) === 0) {
            throw new InvalidArgumentException('No API in the ZIP matches that path and HTTP method.');
        }
        throw new InvalidArgumentException('The ZIP contains more than one API. Enter the API path and HTTP method for the single API to add.');
    }

    /**
     * @param array<string, mixed> $entry
     * @return array<string, mixed>
     */
    public function documentation(array $entry)
    {
        $generator = new APIGuideEndpointAwareExampleGenerator();
        $context = array(
            'method' => strtoupper(trim((string) ($entry['http_method'] ?? 'GET'))),
            'path' => (string) ($entry['path'] ?? ''),
            'name' => trim((string) ($entry['name'] ?? '')),
            'module_slug' => (string) ($entry['module_slug'] ?? ''),
        );
        $params = array();
        $seen = array();
        foreach ((array) ($entry['parameters'] ?? array()) as $param) {
            if (!is_array($param)) {
                continue;
            }
            $location = (string) ($param['in'] ?? ($param['location'] ?? 'query'));
            if (!in_array($location, array('path', 'query', 'body', 'header'), true)) {
                continue;
            }
            $name = trim((string) ($param['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $key = strtolower($location . ':' . $name);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $dataType = $generator->inferRequestDataType(
                $name,
                (string) ($param['type'] ?? ($param['data_type'] ?? 'string'))
            );
            $existingExample = isset($param['example_value']) ? $param['example_value'] : null;
            if ($existingExample === null && isset($param['example'])) {
                $existingExample = $param['example'];
            }
            if ($generator->isGenericRequestExample($existingExample)
                && in_array($location, array('body', 'query', 'path'), true)
            ) {
                $typed = $generator->requestExampleValue($name, $dataType, $location, $context);
                if (is_array($typed) || $typed instanceof \stdClass) {
                    $existingExample = json_encode($typed);
                } elseif (is_bool($typed)) {
                    $existingExample = $typed ? 'true' : 'false';
                } elseif (is_int($typed) || is_float($typed)) {
                    $existingExample = (string) $typed;
                } else {
                    $existingExample = (string) $typed;
                }
            }
            $params[] = array(
                'name' => $name,
                'location' => $location,
                'data_type' => $dataType,
                'is_required' => !empty($param['required']) || !empty($param['is_required']) ? 1 : 0,
                'description' => 'Source-inferred field. Example is illustrative; verify type and requirement.',
                'example_value' => $existingExample,
            );
        }
        if (!empty($entry['auth_required']) && !isset($seen['header:authorization'])) {
            $params[] = array(
                'name' => 'Authorization',
                'location' => 'header',
                'data_type' => 'string',
                'is_required' => 1,
                'description' => 'Source-inferred authentication header.',
                'example_value' => null,
            );
        }
        // Ensure multipart upload endpoints document a file field for NEW imports.
        if ($generator->isMultipartUploadRequest(
            $context['method'],
            $context['path'],
            $context['name'],
            $params
        ) && !isset($seen['body:file']) && !isset($seen['body:attachment'])
            && !isset($seen['body:attachments'])
        ) {
            $params[] = array(
                'name' => 'file',
                'location' => 'body',
                'data_type' => 'file',
                'is_required' => 1,
                'description' => 'Source-inferred multipart file field. Example is illustrative.',
                'example_value' => 'screenshot-login.png',
            );
        }
        $builder = new APIGuideResponseContractBuilder();
        $responses = $builder->agResponseRows($entry);
        $examples = array();
        foreach ((array) ($entry['response_examples'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = (int) ($row['status_code'] ?? 0);
            if ($code >= 100 && $code <= 599 && !isset($examples[$code])) {
                $examples[$code] = $row;
            }
        }
        if (!$responses) {
            $method = strtoupper(trim((string) ($entry['http_method'] ?? 'GET')));
            $path = (string) ($entry['path'] ?? '');
            $name = trim((string) ($entry['name'] ?? ''));
            $code = $method === 'POST' ? 201 : 200;
            $responses[] = array(
                'status_code' => $code,
                'title' => 'Success',
                'description' => '[contract_source=illustrative] '
                    . \App\Services\APIGuide\APIGuideEndpointAwareExampleGenerator::DISCLAIMER,
                'content_type' => 'application/json',
                'example_json' => $builder->illustrativeJson($method, $path, $code, $name),
            );
        }
        $permission = trim((string) ($entry['permission_key'] ?? ''));
        if (strlen($permission) > 80 || preg_match('/^[A-Za-z0-9_:\.\-]+$/', $permission) !== 1) {
            $permission = '';
        }
        return array(
            'parameters' => $params,
            'responses' => $responses,
            'auth_required' => 1,
            'permission_key' => $permission,
            'examples' => array_values($examples),
        );
    }

    /**
     * @param array<string, mixed> $summary
     * @param array<string, mixed> $entry
     */
    public function recordLimitations(array &$summary, $method, $path, array $entry)
    {
        $label = trim((string) $method) . ' ' . trim((string) $path);
        $hasSuccess = false;
        $partial = false;
        foreach ((array) ($entry['response_examples'] ?? array()) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $code = (int) ($row['status_code'] ?? 0);
            $json = trim((string) ($row['example_json'] ?? ''));
            if ($code >= 200 && $code < 300 && $json !== '') {
                $hasSuccess = true;
            }
            if (!empty($row['partial'])) {
                $partial = true;
            }
        }
        $issue = false;
        if (!$hasSuccess) {
            $issue = true;
            $summary['missing_success'][] = $label;
            $summary['warnings'][] = $label . ': no source-supported success response. The endpoint was not blocked.';
        }
        if ($partial) {
            $issue = true;
            $summary['partial_contracts'][] = $label;
            $summary['warnings'][] = $label . ': response contract is partial.';
        }
        foreach ((array) ($entry['source_dependencies'] ?? array()) as $dependency) {
            $dependency = trim((string) $dependency);
            if (stripos($dependency, 'missing:') !== 0) {
                continue;
            }
            $issue = true;
            $summary['missing_dependencies'][] = $label . ': ' . $dependency;
            $summary['warnings'][] = $label . ': ' . $dependency;
        }
        if ($issue) {
            $summary['needs_attention']++;
        }
    }

    public function canonicalPath($path)
    {
        $path = strtolower(rtrim((string) preg_replace('#/+#', '/', trim((string) $path)), '/'));
        if ($path !== '' && $path[0] !== '/') {
            $path = '/' . $path;
        }
        return (string) preg_replace('/\{[a-z_][a-z0-9_]*\}/i', '{variable}', $path);
    }

    public function endpointSlug($method, $path)
    {
        $base = trim(strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', $method . '-' . $path)), '-');
        return substr($base, 0, 76) . '-' . substr(sha1($method . ' ' . $path), 0, 12);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function responseDescription(array $row)
    {
        $builder = new APIGuideResponseContractBuilder();
        $source = trim((string) ($row['contract_source'] ?? APIGuideResponseContractBuilder::SOURCE_PHP));
        $labels = $builder->simulatorLabels($source);
        $text = $labels['response_label'];
        if (!empty($row['partial']) && $source === APIGuideResponseContractBuilder::SOURCE_PHP) {
            $text .= ' Not every conditional branch or field is present in this example.';
        }

        return '[contract_source=' . $source . '] ' . $text;
    }

    /**
     * @deprecated Prefer APIGuideEndpointAwareExampleGenerator::requestExampleValue
     * @param string $type
     * @param string $location
     * @param string $name
     * @param array  $context
     * @return string|null
     */
    private function illustrativeExample($type, $location, $name = '', array $context = array())
    {
        if ($location !== 'body' && $location !== 'query' && $location !== 'path') {
            return null;
        }
        $generator = new APIGuideEndpointAwareExampleGenerator();
        $value = $generator->requestExampleValue($name, $type, $location, $context);
        if (is_array($value) || $value instanceof \stdClass) {
            return json_encode($value);
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return is_scalar($value) ? (string) $value : null;
    }
}
