<?php

namespace App\Services\APIGuide;

/**
 * Documentation-only response simulator.
 *
 * Send prefers a documented 2xx success example. When that body is missing or
 * low-information, an endpoint-aware illustration is generated in memory only
 * (never written to ag_responses / ag_parameters).
 *
 * Authentication requirements stay documented on the endpoint; missing
 * Authorization must not replace the default success preview.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideContractSimulator
{
    /**
     * Default Send preview: documented 2xx success, else in-memory illustration.
     *
     * @param array<string, mixed> $endpoint
     * @param array<string, mixed> $requestData
     * @return array{contract_complete: bool, request_valid: bool, status_code: int, content_type: string, body: string}
     */
    public function simulate(array $endpoint, $method, array $requestData)
    {
        return $this->simulateSuccessPreview($endpoint, $method, $requestData);
    }

    /**
     * Prefer stored 2xx example_json; otherwise generate a realistic success body
     * in memory. Does not persist anything. Does not surface missing-Authorization
     * diagnostics as the default preview.
     *
     * @param array<string, mixed> $endpoint
     * @param array<string, mixed> $requestData
     * @return array<string, mixed>
     */
    public function simulateSuccessPreview(array $endpoint, $method, array $requestData)
    {
        $method = strtoupper(trim((string) $method));
        $responses = isset($endpoint['responses']) && is_array($endpoint['responses'])
            ? $endpoint['responses']
            : array();
        $path = (string) ($requestData['path'] ?? ($endpoint['path'] ?? ''));
        $name = trim((string) ($endpoint['name'] ?? ''));
        $moduleSlug = strtolower(trim((string) ($endpoint['module_slug'] ?? '')));

        $success = $this->pickSuccessResponse($responses);
        $generator = new APIGuideEndpointAwareExampleGenerator();

        if (is_array($success)) {
            $example = trim((string) ($success['example_json'] ?? ''));
            $description = (string) ($success['description'] ?? '');
            $statusCode = (int) ($success['status_code'] ?? 200);
            if ($statusCode < 200 || $statusCode >= 300) {
                $statusCode = $method === 'POST' ? 201 : 200;
            }

            // Non-empty stored examples are authoritative for catalogue Send.
            // Do not refine or re-illustrate documented bodies on view/Send —
            // source-aware generation runs only when NEW endpoints are ZIP-imported.
            if ($example !== '') {
                return $this->fromDocumentedResponse(
                    $success,
                    $endpoint,
                    $requestData,
                    array(),
                    true
                );
            }

            // Empty success body only: illustrate in memory (no DB write).
            $generated = $generator->generate(array(
                'method' => $method,
                'path' => $path !== '' ? $path : (string) ($endpoint['path'] ?? ''),
                'name' => $name,
                'status_code' => $statusCode,
                'existing_json' => null,
                'module_slug' => $moduleSlug,
            ));

            return $this->fromInMemoryIllustration(
                (string) ($generated['json'] ?? '{}'),
                $statusCode,
                $method,
                $path
            );
        }

        // No documented 2xx row: still show an in-memory success illustration.
        $statusCode = $method === 'POST' ? 201 : 200;
        $generated = $generator->generate(array(
            'method' => $method,
            'path' => $path !== '' ? $path : (string) ($endpoint['path'] ?? ''),
            'name' => $name,
            'status_code' => $statusCode,
            'module_slug' => $moduleSlug,
        ));

        return $this->fromInMemoryIllustration(
            (string) ($generated['json'] ?? '{}'),
            $statusCode,
            $method,
            $path
        );
    }

    /**
     * Optional documented error example lookup (4xx/5xx). Not used for default Send.
     *
     * @param array<string, mixed> $endpoint
     * @param int $statusCode
     * @return array<string, mixed>|null
     */
    public function documentedErrorExample(array $endpoint, $statusCode)
    {
        $statusCode = (int) $statusCode;
        $responses = isset($endpoint['responses']) && is_array($endpoint['responses'])
            ? $endpoint['responses']
            : array();
        foreach ($responses as $response) {
            if (!is_array($response)) {
                continue;
            }
            if ((int) ($response['status_code'] ?? 0) === $statusCode
                && trim((string) ($response['example_json'] ?? '')) !== ''
            ) {
                return $response;
            }
        }

        return null;
    }

    /**
     * @param string $json
     * @param int $statusCode
     * @param string $method
     * @param string $path
     * @return array<string, mixed>
     */
    private function fromInMemoryIllustration($json, $statusCode, $method, $path)
    {
        $json = trim((string) $json);
        if ($json === '') {
            $json = '{}';
        }
        $labels = (new APIGuideResponseContractBuilder())->simulatorLabels(
            APIGuideResponseContractBuilder::SOURCE_ILLUSTRATIVE
        );

        return array(
            'contract_complete' => true,
            'request_valid' => true,
            'status_code' => (int) $statusCode > 0 ? (int) $statusCode : 200,
            'content_type' => 'application/json',
            'body' => $json,
            'response_source' => $labels['response_source'],
            'response_label' => $labels['response_label'],
            'response_disclaimer' => (string) ($labels['response_disclaimer'] ?? APIGuideEndpointAwareExampleGenerator::DISCLAIMER),
            'contract_verified' => false,
            'in_memory_illustration' => true,
            'method' => (string) $method,
            'path' => (string) $path,
        );
    }

    /**
     * @param array<int, string> $missing
     * @return array{contract_complete: bool, status_code: int, content_type: string, body: string}
     */
    private function incomplete($method, $path, $message, array $missing, $documentedStatus, $requestValid)
    {
        $body = array(
            'label' => 'Simulated / Illustrative',
            'contract' => 'incomplete',
            'method' => (string) $method,
            'path' => (string) $path,
            'message' => (string) $message,
        );
        if ($missing) {
            $body['missing_fields'] = array_values($missing);
        }
        if ((int) $documentedStatus >= 100) {
            $body['documented_status'] = (int) $documentedStatus;
        }
        $encoded = json_encode(
            $body,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        $labels = (new APIGuideResponseContractBuilder())->simulatorLabels(
            APIGuideResponseContractBuilder::SOURCE_ILLUSTRATIVE
        );

        return array(
            'contract_complete' => false,
            'request_valid' => (bool) $requestValid,
            'status_code' => (int) $documentedStatus,
            'content_type' => 'application/json',
            'body' => $encoded !== false ? $encoded : '{}',
            'response_source' => $labels['response_source'],
            'response_label' => $labels['response_label'],
            'response_disclaimer' => (string) ($labels['response_disclaimer'] ?? ''),
            'contract_verified' => false,
        );
    }

    /**
     * @param array<string, mixed> $response
     * @param array<string, mixed> $endpoint
     * @param array<string, mixed> $requestData
     * @param array<int, string> $missing
     * @return array{contract_complete: bool, status_code: int, content_type: string, body: string}
     */
    private function fromDocumentedResponse(array $response, array $endpoint, array $requestData, array $missing, $requestValid)
    {
        $statusCode = (int) ($response['status_code'] ?? 0);
        $contentType = trim((string) ($response['content_type'] ?? 'application/json'));
        if ($contentType === '') {
            $contentType = 'application/json';
        }
        $example = trim((string) ($response['example_json'] ?? ''));
        $method = strtoupper(trim((string) ($endpoint['http_method'] ?? '')));
        $path = (string) ($requestData['path'] ?? ($endpoint['path'] ?? ''));

        if ($example === '') {
            return $this->incomplete(
                $method,
                $path,
                'A response status is documented, but no source-supported response body is stored. API Guide did not invent fields.',
                $missing,
                $statusCode,
                $requestValid
            );
        }

        $builder = new APIGuideResponseContractBuilder();
        $description = (string) ($response['description'] ?? '');
        $labels = $builder->simulatorLabelsFromDescription($description);
        if ($builder->sourceFromDescription($description) === '') {
            $labels = $builder->simulatorLabels(APIGuideResponseContractBuilder::SOURCE_PHP);
        }

        $jsonBody = stripos($contentType, 'json') !== false;
        if (!$jsonBody) {
            return array(
                'contract_complete' => true,
                'request_valid' => (bool) $requestValid,
                'status_code' => $statusCode,
                'content_type' => $contentType,
                'body' => $example,
                'response_source' => $labels['response_source'],
                'response_label' => $labels['response_label'],
                'response_disclaimer' => (string) ($labels['response_disclaimer'] ?? ''),
                'contract_verified' => !empty($labels['contract_verified']),
            );
        }

        $decoded = json_decode($example, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return $this->incomplete(
                $method,
                $path,
                'The stored response example is not a JSON object or array, so API Guide did not invent a replacement.',
                $missing,
                $statusCode,
                $requestValid
            );
        }

        if ($missing && isset($decoded['message']) && is_string($decoded['message'])) {
            $decoded['message'] = 'Required field "' . implode('", "', $missing) . '" is missing.';
        }

        $supplied = $this->suppliedValues($endpoint, $requestData);
        $decoded = $this->overlay($decoded, $supplied);
        $encoded = json_encode(
            $decoded,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return array(
            'contract_complete' => true,
            'request_valid' => (bool) $requestValid,
            'status_code' => $statusCode,
            'content_type' => $contentType,
            'body' => $encoded !== false ? $encoded : $example,
            'response_source' => $labels['response_source'],
            'response_label' => $labels['response_label'],
            'response_disclaimer' => (string) ($labels['response_disclaimer'] ?? ''),
            'contract_verified' => !empty($labels['contract_verified']),
        );
    }

    /**
     * @param array<int, array> $responses
     * @return array<string, mixed>|null
     */
    private function pickSuccessResponse(array $responses)
    {
        $chosen = null;
        foreach ($responses as $response) {
            if (!is_array($response)) {
                continue;
            }
            $code = (int) ($response['status_code'] ?? 0);
            if ($code < 200 || $code >= 300) {
                continue;
            }
            if ($chosen === null) {
                $chosen = $response;
                continue;
            }
            $chosenExample = trim((string) ($chosen['example_json'] ?? ''));
            $example = trim((string) ($response['example_json'] ?? ''));
            if ($chosenExample === '' && $example !== '') {
                $chosen = $response;
            }
        }

        return $chosen;
    }

    /**
     * Validation uses only statuses that the contract documents as client errors.
     * A stored 404 or 401 is not reused as a generic failure.
     *
     * @param array<int, array> $responses
     * @return array<string, mixed>|null
     */
    private function pickValidationResponse(array $responses)
    {
        foreach (array(422, 400, 409) as $wanted) {
            foreach ($responses as $response) {
                if (is_array($response) && (int) ($response['status_code'] ?? 0) === $wanted) {
                    return $response;
                }
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $endpoint
     * @param array<string, mixed> $requestData
     * @return array<int, string>
     */
    private function missingRequired(array $endpoint, array $requestData)
    {
        $missing = array();
        $parameters = isset($endpoint['parameters']) && is_array($endpoint['parameters'])
            ? $endpoint['parameters']
            : array();
        $body = isset($requestData['body']) && is_array($requestData['body'])
            ? $requestData['body']
            : array();
        $query = isset($requestData['query']) && is_array($requestData['query'])
            ? $requestData['query']
            : array();
        $headers = isset($requestData['headers']) && is_array($requestData['headers'])
            ? $requestData['headers']
            : array();
        $pathValues = $this->pathValues(
            (string) ($endpoint['path'] ?? ''),
            (string) ($requestData['path'] ?? '')
        );

        foreach ($parameters as $parameter) {
            if (!is_array($parameter) || empty($parameter['is_required'])) {
                continue;
            }
            $name = trim((string) ($parameter['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $location = strtolower(trim((string) ($parameter['location'] ?? 'query')));
            $present = false;
            if ($location === 'body') {
                $present = array_key_exists($name, $body) && $body[$name] !== '' && $body[$name] !== null;
            } elseif ($location === 'query') {
                $present = array_key_exists($name, $query) && $query[$name] !== '' && $query[$name] !== null;
            } elseif ($location === 'header') {
                $present = array_key_exists($name, $headers) && $headers[$name] !== '' && $headers[$name] !== null;
            } elseif ($location === 'path') {
                $token = '{' . $name . '}';
                $pathValue = array_key_exists($name, $pathValues) ? (string) $pathValues[$name] : '';
                /*
                 * An unsubstituted {param} is the documented template.
                 * It is not a ticket reference and must not select a stored 404.
                 */
                $present = $pathValue !== ''
                    && ($pathValue === $token || strpos($pathValue, '{') === false);
            }
            if (!$present) {
                $missing[] = $name;
            }
        }

        return $missing;
    }

    /**
     * @param array<string, mixed> $endpoint
     * @param array<string, mixed> $requestData
     * @return array<string, mixed>
     */
    private function suppliedValues(array $endpoint, array $requestData)
    {
        $supplied = $this->pathValues(
            (string) ($endpoint['path'] ?? ''),
            (string) ($requestData['path'] ?? '')
        );
        foreach ($supplied as $pathKey => $pathValue) {
            if (is_string($pathValue) && strpos($pathValue, '{') !== false) {
                unset($supplied[$pathKey]);
            }
        }
        foreach (array('query', 'body') as $bucket) {
            if (!isset($requestData[$bucket]) || !is_array($requestData[$bucket])) {
                continue;
            }
            foreach ($requestData[$bucket] as $key => $value) {
                if (is_string($key) && $key !== '' && !$this->isSensitiveKey($key)) {
                    $supplied[$key] = $value;
                }
            }
        }

        return $supplied;
    }

    /**
     * @return array<string, string>
     */
    private function pathValues($template, $actual)
    {
        $templateParts = explode('/', trim((string) $template, '/'));
        $actualParts = explode('/', trim((string) $actual, '/'));
        $values = array();
        if (count($templateParts) !== count($actualParts)) {
            return $values;
        }
        foreach ($templateParts as $index => $token) {
            if (preg_match('/^\{([A-Za-z_][A-Za-z0-9_]*)\}$/', $token, $matches)) {
                $values[$matches[1]] = rawurldecode((string) $actualParts[$index]);
            }
        }

        return $values;
    }

    /**
     * Replace values only on keys the documented example already has.
     *
     * @param mixed $node
     * @param array<string, mixed> $supplied
     * @return mixed
     */
    private function overlay($node, array $supplied)
    {
        if (!is_array($node)) {
            return $node;
        }
        if ($this->isList($node)) {
            foreach ($node as $index => $item) {
                $node[$index] = $this->overlay($item, $supplied);
            }
            return $node;
        }
        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $node[$key] = $this->overlay($value, $supplied);
                continue;
            }
            if (!is_string($key) || !array_key_exists($key, $supplied) || $this->isSensitiveKey($key)) {
                continue;
            }
            $node[$key] = $this->castToExampleType($value, $supplied[$key]);
        }

        return $node;
    }

    /**
     * @param array<mixed> $value
     */
    private function isList(array $value)
    {
        $index = 0;
        foreach ($value as $key => $unused) {
            if ($key !== $index) {
                return false;
            }
            $index++;
        }

        return true;
    }

    /**
     * @param mixed $example
     * @param mixed $supplied
     * @return mixed
     */
    private function castToExampleType($example, $supplied)
    {
        if (is_array($supplied)) {
            return $example;
        }
        if (is_int($example)) {
            return is_numeric($supplied) ? (int) $supplied : $example;
        }
        if (is_float($example)) {
            return is_numeric($supplied) ? (float) $supplied : $example;
        }
        if (is_bool($example)) {
            if (is_bool($supplied)) {
                return $supplied;
            }
            $text = strtolower(trim((string) $supplied));
            if (in_array($text, array('1', 'true', 'yes'), true)) {
                return true;
            }
            if (in_array($text, array('0', 'false', 'no'), true)) {
                return false;
            }
            return $example;
        }
        if (is_string($example)) {
            return is_scalar($supplied) ? (string) $supplied : $example;
        }
        if ($example === null && is_scalar($supplied)) {
            return $supplied;
        }

        return $example;
    }

    private function isSensitiveKey($key)
    {
        return in_array(
            strtolower((string) $key),
            array('password', 'token', 'secret', 'api_key', 'access_token', 'authorization'),
            true
        );
    }
}
