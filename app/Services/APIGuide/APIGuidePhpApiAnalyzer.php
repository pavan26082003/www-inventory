<?php

namespace App\Services\APIGuide;

/**
 * Text-only analysis of pasted ERP API / controller method source.
 *
 * NEVER executes PHP. No eval(), include(), require(), or HTTP calls.
 * PHP 7.4.33 compatible.
 */
class APIGuidePhpApiAnalyzer
{
    /**
     * @param string $sourceText
     * @param string $enteredPath Authoritative API path from the form
     * @param string $currentMethod Existing endpoint method (fallback)
     * @return array
     */
    public function analyze($sourceText, $enteredPath = '', $currentMethod = '')
    {
        $sourceText = (string) $sourceText;
        $enteredPath = $this->normalizePath($enteredPath);
        $currentMethod = strtoupper(trim((string) $currentMethod));
        if ($currentMethod === '') {
            $currentMethod = 'GET';
        }

        $warnings = array();
        $missing = array();

        $detectedPath = $this->detectPath($sourceText);
        $pathConflict = false;
        if (
            $detectedPath !== ''
            && $enteredPath !== ''
            && $detectedPath !== $enteredPath
        ) {
            $pathConflict = true;
            $warnings[] = 'Entered API Path differs from a path found in the pasted source.';
        }

        $detectedMethod = $this->detectMethod($sourceText);
        $method = $detectedMethod !== '' ? $detectedMethod : null;
        if ($method === null) {
            // Soft inference from request helpers — only when no explicit method found.
            $inferred = $this->inferMethodFromHelpers($sourceText);
            if ($inferred !== '') {
                $method = $inferred;
            }
        }

        if ($method === null) {
            $missing['method'] = true;
            $method = $currentMethod;
            $warnings[] = 'HTTP method could not be determined from the paste; current method retained until you confirm.';
        }

        $parameters = $this->detectParameters($sourceText, $method);
        $requestPreview = (new APIGuideRequestBodyBuilder())->toPreviewJson($parameters);

        $response = $this->detectResponse($sourceText);
        $responseDetected = !empty($response) && trim((string) ($response['example_json'] ?? '')) !== '';

        if (!$responseDetected) {
            $missing['response'] = true;
            $warnings[] = 'Response JSON could not be determined reliably.';
            $response = array(
                'status_code' => 200,
                'title' => 'Success',
                'description' => null,
                'content_type' => 'application/json',
                'example_json' => '',
            );
        }

        return array(
            'analyzed' => true,
            'method' => $method,
            'method_detected' => $detectedMethod !== '',
            'method_changed' => (
                $detectedMethod !== ''
                && strtoupper($detectedMethod) !== $currentMethod
            ),
            'previous_method' => $currentMethod,
            'path' => $enteredPath !== '' ? $enteredPath : $detectedPath,
            'entered_path' => $enteredPath,
            'detected_path' => $detectedPath,
            'path_conflict' => $pathConflict,
            'parameters' => $parameters,
            'request_preview' => $requestPreview,
            'response' => $response,
            'response_detected' => $responseDetected,
            'warnings' => $warnings,
            'missing' => $missing,
        );
    }

    /**
     * Compare existing documentation to an analysis result.
     *
     * @param array $beforeEndpoint endpointById shape
     * @param array $analysis
     * @return array
     */
    public function compare(array $beforeEndpoint, array $analysis)
    {
        $oldParams = isset($beforeEndpoint['parameters']) && is_array($beforeEndpoint['parameters'])
            ? $beforeEndpoint['parameters']
            : array();
        $newParams = isset($analysis['parameters']) && is_array($analysis['parameters'])
            ? $analysis['parameters']
            : array();

        $oldMap = array();
        foreach ($oldParams as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $oldMap[strtolower($name)] = $row;
        }

        $newMap = array();
        foreach ($newParams as $row) {
            if (!is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $newMap[strtolower($name)] = $row;
        }

        $added = array();
        $removed = array();
        $changed = array();

        foreach ($newMap as $key => $row) {
            if (!isset($oldMap[$key])) {
                $added[] = (string) $row['name'];
                continue;
            }

            $oldVal = $this->paramSample($oldMap[$key]);
            $newVal = $this->paramSample($row);
            $oldLoc = strtolower((string) ($oldMap[$key]['location'] ?? ''));
            $newLoc = strtolower((string) ($row['location'] ?? ''));
            $oldType = strtolower((string) ($oldMap[$key]['data_type'] ?? ''));
            $newType = strtolower((string) ($row['data_type'] ?? ''));

            $notes = array();
            if ($oldVal !== $newVal && $newVal !== '') {
                $notes[] = 'value ' . $oldVal . ' → ' . $newVal;
            }
            if ($oldLoc !== $newLoc && $newLoc !== '') {
                $notes[] = 'location ' . $oldLoc . ' → ' . $newLoc;
            }
            if ($oldType !== $newType && $newType !== '') {
                $notes[] = 'type ' . $oldType . ' → ' . $newType;
            }
            if (!empty($notes)) {
                $changed[] = array(
                    'name' => (string) $row['name'],
                    'detail' => implode(', ', $notes),
                );
            }
        }

        foreach ($oldMap as $key => $row) {
            if (!isset($newMap[$key])) {
                $removed[] = (string) $row['name'];
            }
        }

        $oldResponse = $this->primaryResponseJson($beforeEndpoint);
        $newResponse = '';
        if (!empty($analysis['response']) && is_array($analysis['response'])) {
            $newResponse = trim((string) ($analysis['response']['example_json'] ?? ''));
        }

        $oldMethod = strtoupper(trim((string) ($beforeEndpoint['http_method'] ?? '')));
        $newMethod = strtoupper(trim((string) ($analysis['method'] ?? $oldMethod)));
        $oldPath = $this->normalizePath((string) ($beforeEndpoint['path'] ?? ''));
        $newPath = $this->normalizePath((string) ($analysis['path'] ?? $oldPath));

        return array(
            'added' => $added,
            'removed' => $removed,
            'changed' => $changed,
            'method_from' => $oldMethod,
            'method_to' => $newMethod,
            'method_changed' => ($oldMethod !== '' && $newMethod !== '' && $oldMethod !== $newMethod),
            'path_from' => $oldPath,
            'path_to' => $newPath,
            'path_changed' => ($oldPath !== '' && $newPath !== '' && $oldPath !== $newPath),
            'old_response' => $oldResponse,
            'new_response' => $newResponse,
            'response_changed' => (
                $newResponse !== ''
                && $this->normalizeJsonText($oldResponse) !== $this->normalizeJsonText($newResponse)
            ),
            'has_removals' => !empty($removed),
            'has_changes' => (
                !empty($added)
                || !empty($removed)
                || !empty($changed)
                || ($oldMethod !== $newMethod)
                || ($oldPath !== $newPath)
                || (
                    $newResponse !== ''
                    && $this->normalizeJsonText($oldResponse) !== $this->normalizeJsonText($newResponse)
                )
            ),
        );
    }

    /**
     * @param string $path
     * @return string
     */
    public function normalizePath($path)
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (substr($path, 0, 1) !== '/') {
            $path = '/' . $path;
        }
        $path = preg_replace('#/+#', '/', $path);
        if ($path !== '/' && substr($path, -1) === '/') {
            $path = rtrim($path, '/');
        }

        return (string) $path;
    }

    /**
     * @param string $path
     * @return bool
     */
    public function isValidApiPath($path)
    {
        $path = $this->normalizePath($path);
        if ($path === '' || $path === '/') {
            return false;
        }

        return (bool) preg_match('#^/[A-Za-z0-9_\-./{}:]+$#', $path);
    }

    /**
     * @param string $source
     * @return string
     */
    protected function detectPath($source)
    {
        if ($source === '') {
            return '';
        }

        if (preg_match('#(/api/v\d+/[A-Za-z0-9_\-./{}:]+)#', $source, $m)) {
            return $this->normalizePath($m[1]);
        }

        if (preg_match('#(?:\$routes|->|->)?(?:get|post|put|patch|delete)\(\s*[\'"]([^\'"]+)[\'"]#i', $source, $m)) {
            $candidate = trim((string) $m[1]);
            if ($candidate !== '' && strpos($candidate, '/') !== false) {
                return $this->normalizePath($candidate);
            }
        }

        return '';
    }

    /**
     * @param string $source
     * @return string uppercase method or ''
     */
    protected function detectMethod($source)
    {
        if ($source === '') {
            return '';
        }

        if (preg_match('#@(?:Method|HttpMethod)\s+(GET|POST|PUT|PATCH|DELETE)\b#i', $source, $m)) {
            return strtoupper($m[1]);
        }

        if (preg_match('#(?:\$routes|->routes)->(get|post|put|patch|delete)\s*\(#i', $source, $m)) {
            return strtoupper($m[1]);
        }

        if (preg_match('#\b(?:Route::|router\.)(get|post|put|patch|delete)\s*\(#i', $source, $m)) {
            return strtoupper($m[1]);
        }

        if (preg_match('#^\s*\*\s*(GET|POST|PUT|PATCH|DELETE)\s+/api/#mi', $source, $m)) {
            return strtoupper($m[1]);
        }

        if (preg_match('#\b(GET|POST|PUT|PATCH|DELETE)\s+/api/#i', $source, $m)) {
            return strtoupper($m[1]);
        }

        if (preg_match('#method\s*[:=]\s*[\'"](GET|POST|PUT|PATCH|DELETE)[\'"]#i', $source, $m)) {
            return strtoupper($m[1]);
        }

        return '';
    }

    /**
     * Soft inference only — never overrides an explicit detection.
     *
     * @param string $source
     * @return string
     */
    protected function inferMethodFromHelpers($source)
    {
        $hasJson = (bool) preg_match('#getJSON\s*\(#i', $source);
        $hasPost = (bool) preg_match('#getPost\s*\(|getPosted|getRequestData\s*\(#i', $source);
        $hasGet = (bool) preg_match('#getGet\s*\(#i', $source);

        if ($hasJson || $hasPost) {
            return 'POST';
        }
        if ($hasGet && !$hasPost && !$hasJson) {
            return 'GET';
        }

        return '';
    }

    /**
     * @param string $source
     * @param string $method
     * @return array
     */
    protected function detectParameters($source, $method)
    {
        $params = array();
        $defaultLocation = in_array(strtoupper($method), array('POST', 'PUT', 'PATCH'), true)
            ? 'body'
            : 'query';

        // $data['key'] / $payload["key"] with optional cast and ?? literal
        $pattern = '/(?:\(\s*(int|integer|string|bool|boolean|float|double)\s*\)\s*)?'
            . '(?:\$[A-Za-z_][A-Za-z0-9_]*\s*=\s*)?'
            . '\$[A-Za-z_][A-Za-z0-9_]*\s*\[\s*[\'"]([A-Za-z_][A-Za-z0-9_]*)[\'"]\s*\]'
            . '(?:\s*\?\?\s*([^;,\n\)]+))?/';

        if (preg_match_all($pattern, $source, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $cast = strtolower(trim((string) ($match[1] ?? '')));
                $name = trim((string) ($match[2] ?? ''));
                $nullCoalesce = isset($match[3]) ? trim((string) $match[3]) : '';
                if ($name === '' || $this->isIgnoredParamName($name)) {
                    continue;
                }

                $location = $defaultLocation;
                if (preg_match('#getGet\s*\(\s*[\'"]' . preg_quote($name, '#') . '[\'"]#i', $source)) {
                    $location = 'query';
                } elseif (
                    preg_match('#getPost\s*\(\s*[\'"]' . preg_quote($name, '#') . '[\'"]#i', $source)
                    || preg_match('#getJSON\s*\(#i', $source)
                ) {
                    $location = 'body';
                }

                $type = $this->typeFromCast($cast);
                $literal = $this->parseLiteral($nullCoalesce);
                if ($type === 'string' && is_int($literal)) {
                    $type = 'integer';
                } elseif ($type === 'string' && is_bool($literal)) {
                    $type = 'boolean';
                } elseif ($type === 'string') {
                    $type = $this->typeFromName($name);
                }

                $required = $this->guessRequired($source, $name, $nullCoalesce);
                $sample = $this->sampleValue($name, $type, $literal);

                $this->upsertParam($params, $name, $location, $type, $required, $sample);
            }
        }

        // getGet/getPost/getVar('name')
        if (preg_match_all(
            '#(?:getGet|getPost|getVar|getHeaderLine)\s*\(\s*[\'"]([A-Za-z_][A-Za-z0-9_]*)[\'"]#i',
            $source,
            $helperMatches,
            PREG_SET_ORDER
        )) {
            foreach ($helperMatches as $match) {
                $name = trim((string) ($match[1] ?? ''));
                if ($name === '' || $this->isIgnoredParamName($name)) {
                    continue;
                }
                $fn = '';
                if (preg_match(
                    '#(getGet|getPost|getVar|getHeaderLine)\s*\(\s*[\'"]' . preg_quote($name, '#') . '[\'"]#i',
                    $source,
                    $fnMatch
                )) {
                    $fn = strtolower($fnMatch[1]);
                }
                $location = 'query';
                if ($fn === 'getpost') {
                    $location = 'body';
                } elseif ($fn === 'getheaderline') {
                    $location = 'header';
                }
                $type = $this->typeFromName($name);
                $this->upsertParam(
                    $params,
                    $name,
                    $location,
                    $type,
                    $this->guessRequired($source, $name, ''),
                    $this->sampleValue($name, $type, null)
                );
            }
        }

        // getPostedId($data, ['id', 'employee_id', ...])
        if (preg_match_all(
            '#getPostedId\s*\(\s*[^,]+,\s*\[([^\]]+)\]#i',
            $source,
            $postedIdMatches
        )) {
            foreach ($postedIdMatches[1] as $list) {
                if (!preg_match_all('#[\'"]([A-Za-z_][A-Za-z0-9_]*)[\'"]#', (string) $list, $keys)) {
                    continue;
                }
                foreach ($keys[1] as $name) {
                    $name = trim((string) $name);
                    if ($name === '' || $this->isIgnoredParamName($name)) {
                        continue;
                    }
                    $type = $this->typeFromName($name);
                    $this->upsertParam(
                        $params,
                        $name,
                        $defaultLocation,
                        $type,
                        true,
                        $this->sampleValue($name, $type, null)
                    );
                }
            }
        }

        // Path placeholders {id}
        $pathForPlaceholders = $this->detectPath($source);
        if ($pathForPlaceholders !== '' && preg_match_all('#\{([A-Za-z_][A-Za-z0-9_]*)\}#', $pathForPlaceholders, $pm)) {
            foreach ($pm[1] as $name) {
                $name = trim((string) $name);
                if ($name === '') {
                    continue;
                }
                $type = $this->typeFromName($name);
                $this->upsertParam(
                    $params,
                    $name,
                    'path',
                    $type,
                    true,
                    $this->sampleValue($name, $type, null)
                );
            }
        }

        // Preserve stable sort
        $out = array_values($params);
        $sort = 10;
        foreach ($out as $i => $row) {
            $out[$i]['sort_order'] = $sort;
            $sort += 10;
        }

        return $out;
    }

    /**
     * @param string $source
     * @return array|null
     */
    protected function detectResponse($source)
    {
        if ($source === '') {
            return null;
        }

        // Prefer success-path setJSON / respond* / finish/ok / json response arrays.
        $candidates = array();

        if (preg_match_all(
            '#(?:setJSON|respond|respondCreated|respondDeleted|respondNoContent|finish|ok)\s*\(\s*(?:[^,\)]*,\s*)?(\[)#i',
            $source,
            $matches,
            PREG_OFFSET_CAPTURE
        )) {
            foreach ($matches[1] as $match) {
                $start = (int) $match[1];
                $literal = $this->extractBalanced($source, $start, '[', ']');
                if ($literal !== '') {
                    $candidates[] = $literal;
                }
            }
        }

        // finish($action, array('success'=>true,'http'=>200,'data'=>...))
        if (preg_match_all(
            '#->\s*finish\s*\(\s*[\'"][^\'"]*[\'"]\s*,\s*(\[)#i',
            $source,
            $finishMatches,
            PREG_OFFSET_CAPTURE
        )) {
            foreach ($finishMatches[1] as $match) {
                $start = (int) $match[1];
                $literal = $this->extractBalanced($source, $start, '[', ']');
                if ($literal !== '') {
                    $candidates[] = $literal;
                }
            }
        }

        // setJSON($payload) / respond($data) where $payload = [ ... ] is resolvable.
        if (preg_match_all(
            '#(?:setJSON|respond|respondCreated|respondDeleted)\s*\(\s*\$([A-Za-z_][A-Za-z0-9_]*)\s*\)#i',
            $source,
            $varMatches,
            PREG_SET_ORDER
        )) {
            foreach ($varMatches as $vm) {
                $var = $vm[1];
                $assignPattern = '#\$' . preg_quote($var, '#') . '\s*=\s*(\[)#';
                if (preg_match($assignPattern, $source, $am, PREG_OFFSET_CAPTURE)) {
                    $literal = $this->extractBalanced($source, (int) $am[1][1], '[', ']');
                    if ($literal !== '') {
                        $candidates[] = $literal;
                    }
                }
            }
        }

        // Standalone return [ 'success' => ... ]
        if (preg_match_all(
            '#return\s+(\[(?:[^\[\]]|(?R))*\])#s',
            $source,
            $retMatches
        )) {
            // PHP 7.4 may not support (?R) in all builds the same way — fallback handled below.
        }

        if (empty($candidates)) {
            $pos = 0;
            while (($idx = stripos($source, 'return', $pos)) !== false) {
                $slice = substr($source, $idx, 8000);
                if (preg_match('#return\s+(\[)#i', $slice, $m, PREG_OFFSET_CAPTURE)) {
                    $abs = $idx + (int) $m[1][1];
                    $literal = $this->extractBalanced($source, $abs, '[', ']');
                    if ($literal !== '' && stripos($literal, 'success') !== false) {
                        $candidates[] = $literal;
                    }
                }
                $pos = $idx + 6;
            }
        }

        foreach ($candidates as $literal) {
            $decoded = $this->phpArrayLiteralToValue($literal);
            if (!is_array($decoded)) {
                continue;
            }

            // Prefer success payloads when present.
            $isErrorish = (
                (isset($decoded['success']) && $decoded['success'] === false)
                || isset($decoded['error'])
            );
            if ($isErrorish && count($candidates) > 1) {
                continue;
            }

            $json = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            if (!is_string($json) || $json === '') {
                continue;
            }

            $status = 200;
            if (isset($decoded['http']) && is_numeric($decoded['http'])) {
                $status = (int) $decoded['http'];
                // finish()/ok() envelopes store http separately from JSON body.
                unset($decoded['http']);
                $json = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                if (!is_string($json) || $json === '') {
                    continue;
                }
            } elseif (preg_match(
                '#(?:setStatusCode|hrmsJsonError|respond)\s*\(\s*[\'"]?(\d{3})#i',
                $source,
                $sm
            ) && !empty($decoded['success']) === false && isset($decoded['message'])) {
                $status = (int) $sm[1];
            }

            // Normalize finish envelope to wire JSON: success + data/error.
            if (isset($decoded['success']) && array_key_exists('data', $decoded) && !isset($decoded['error'])) {
                $wire = array('success' => (bool) $decoded['success']);
                if (!empty($decoded['success'])) {
                    $wire['data'] = $decoded['data'];
                    if (isset($decoded['meta'])) {
                        $wire['meta'] = $decoded['meta'];
                    }
                }
                $encoded = json_encode($wire, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                if (is_string($encoded) && $encoded !== '') {
                    $json = $encoded;
                }
            }

            return array(
                'status_code' => $status > 0 ? $status : 200,
                'title' => !empty($decoded['success']) || !isset($decoded['success'])
                    ? 'Success'
                    : 'Error',
                'description' => null,
                'content_type' => 'application/json',
                'example_json' => $json,
            );
        }

        // Raw JSON object in the paste
        if (preg_match('#(\{(?:[^{}]|(?1))*\})#s', $source, $jm)) {
            // Avoid recursive regex issues on older PCRE — simple brace extract
        }

        $jsonCandidate = $this->extractFirstJsonObject($source);
        if ($jsonCandidate !== '') {
            $decoded = json_decode($jsonCandidate, true);
            if (is_array($decoded)) {
                $json = json_encode($decoded, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                if (is_string($json) && $json !== '') {
                    return array(
                        'status_code' => 200,
                        'title' => 'Success',
                        'description' => null,
                        'content_type' => 'application/json',
                        'example_json' => $json,
                    );
                }
            }
        }

        return null;
    }

    /**
     * @param string $text
     * @param int    $openPos index of opening bracket
     * @param string $open
     * @param string $close
     * @return string including brackets, or ''
     */
    protected function extractBalanced($text, $openPos, $open, $close)
    {
        $len = strlen($text);
        if ($openPos < 0 || $openPos >= $len || $text[$openPos] !== $open) {
            return '';
        }

        $depth = 0;
        $inString = false;
        $quote = '';
        $escaped = false;

        for ($i = $openPos; $i < $len; $i++) {
            $ch = $text[$i];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                    continue;
                }
                if ($ch === '\\') {
                    $escaped = true;
                    continue;
                }
                if ($ch === $quote) {
                    $inString = false;
                    $quote = '';
                }
                continue;
            }

            if ($ch === '\'' || $ch === '"') {
                $inString = true;
                $quote = $ch;
                continue;
            }

            if ($ch === $open) {
                $depth++;
                continue;
            }
            if ($ch === $close) {
                $depth--;
                if ($depth === 0) {
                    return substr($text, $openPos, $i - $openPos + 1);
                }
            }
        }

        return '';
    }

    /**
     * Convert a simple PHP array literal to PHP values. Variables become samples.
     *
     * @param string $literal
     * @return mixed|null
     */
    protected function phpArrayLiteralToValue($literal)
    {
        $literal = trim((string) $literal);
        if ($literal === '' || $literal[0] !== '[') {
            return null;
        }

        $inner = substr($literal, 1, -1);
        if ($inner === false) {
            return null;
        }

        $items = $this->splitTopLevel($inner, ',');
        $isList = true;
        $result = array();
        $index = 0;

        foreach ($items as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }

            $parts = $this->splitTopLevel($item, '=>');
            if (count($parts) >= 2) {
                $isList = false;
                $keyRaw = trim($parts[0]);
                $valRaw = trim(implode('=>', array_slice($parts, 1)));
                $key = $this->parseLiteral($keyRaw);
                if (!is_string($key) && !is_int($key)) {
                    continue;
                }
                $result[$key] = $this->parseValueToken($valRaw);
            } else {
                $result[$index++] = $this->parseValueToken($item);
            }
        }

        if ($isList) {
            return array_values($result);
        }

        return $result;
    }

    /**
     * @param string $value
     * @return mixed
     */
    protected function parseValueToken($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        if ($value[0] === '[') {
            $decoded = $this->phpArrayLiteralToValue($value);
            return $decoded !== null ? $decoded : array();
        }

        // Ternary / coalescing — take right-most simple literal when possible
        if (preg_match('#\?\?\s*(.+)$#', $value, $m)) {
            $right = trim($m[1]);
            $lit = $this->parseLiteral($right);
            if ($lit !== null || strtolower($right) === 'null') {
                return $lit;
            }
        }

        $lit = $this->parseLiteral($value);
        if ($lit !== null || strtolower($value) === 'null') {
            return $lit;
        }

        // Variable or expression — use a stable placeholder
        if (preg_match('#^\$[A-Za-z_][A-Za-z0-9_]*$#', $value)) {
            $varName = ltrim($value, '$');
            $snake = strtolower(
                (string) preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $varName)
            );
            $type = $this->typeFromName($snake);

            return $this->sampleValue($snake, $type, null);
        }

        if (preg_match('#^(int|integer|string|bool|boolean|float)\s*\(#i', $value)) {
            return $this->sampleValue('value', 'string', null);
        }

        // count(...), method calls → omit as empty array/object heuristics
        if (preg_match('#^count\s*\(#i', $value)) {
            return 0;
        }

        return '...';
    }

    /**
     * @param string $raw
     * @return mixed|null
     */
    protected function parseLiteral($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }

        // Strip trailing comments / casts wrapping
        $raw = preg_replace('#^\(\s*(?:int|integer|string|bool|boolean|float|double)\s*\)\s*#i', '', $raw);
        $raw = trim((string) $raw);

        if (preg_match('#^[\'"](.*)[\'"]$#s', $raw, $m)) {
            return (string) $m[1];
        }

        $lower = strtolower($raw);
        if ($lower === 'null') {
            return null;
        }
        if ($lower === 'true') {
            return true;
        }
        if ($lower === 'false') {
            return false;
        }
        if (preg_match('#^-?\d+$#', $raw)) {
            return (int) $raw;
        }
        if (preg_match('#^-?\d+\.\d+$#', $raw)) {
            return (float) $raw;
        }

        return null;
    }

    /**
     * @param string $text
     * @param string $delimiter
     * @return array
     */
    protected function splitTopLevel($text, $delimiter)
    {
        $parts = array();
        $buf = '';
        $depthSquare = 0;
        $depthParen = 0;
        $inString = false;
        $quote = '';
        $escaped = false;
        $len = strlen($text);
        $delLen = strlen($delimiter);

        for ($i = 0; $i < $len; $i++) {
            $ch = $text[$i];

            if ($inString) {
                $buf .= $ch;
                if ($escaped) {
                    $escaped = false;
                    continue;
                }
                if ($ch === '\\') {
                    $escaped = true;
                    continue;
                }
                if ($ch === $quote) {
                    $inString = false;
                    $quote = '';
                }
                continue;
            }

            if ($ch === '\'' || $ch === '"') {
                $inString = true;
                $quote = $ch;
                $buf .= $ch;
                continue;
            }

            if ($ch === '[') {
                $depthSquare++;
                $buf .= $ch;
                continue;
            }
            if ($ch === ']') {
                $depthSquare--;
                $buf .= $ch;
                continue;
            }
            if ($ch === '(') {
                $depthParen++;
                $buf .= $ch;
                continue;
            }
            if ($ch === ')') {
                $depthParen--;
                $buf .= $ch;
                continue;
            }

            if (
                $depthSquare === 0
                && $depthParen === 0
                && substr($text, $i, $delLen) === $delimiter
            ) {
                $parts[] = $buf;
                $buf = '';
                $i += $delLen - 1;
                continue;
            }

            $buf .= $ch;
        }

        if (trim($buf) !== '') {
            $parts[] = $buf;
        }

        return $parts;
    }

    /**
     * @param string $source
     * @return string
     */
    protected function extractFirstJsonObject($source)
    {
        $start = strpos($source, '{');
        if ($start === false) {
            return '';
        }

        // Skip PHP blocks that look like code braces by requiring JSON-like keys nearby
        $len = strlen($source);
        for ($i = $start; $i < $len; $i++) {
            if ($source[$i] !== '{') {
                continue;
            }
            $candidate = $this->extractBalanced($source, $i, '{', '}');
            if ($candidate === '') {
                continue;
            }
            if (!preg_match('#"[A-Za-z0-9_]+"\s*:#', $candidate)) {
                continue;
            }
            json_decode($candidate, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $candidate;
            }
        }

        return '';
    }

    /**
     * @param array  $params
     * @param string $name
     * @param string $location
     * @param string $type
     * @param bool   $required
     * @param mixed  $sample
     * @return void
     */
    protected function upsertParam(array &$params, $name, $location, $type, $required, $sample)
    {
        $key = strtolower($name);
        $example = $this->stringifySample($sample);

        if (isset($params[$key])) {
            $existing = $params[$key];
            if (
                trim((string) ($existing['example_value'] ?? '')) === ''
                && $example !== ''
            ) {
                $params[$key]['example_value'] = $example;
                $params[$key]['default_value'] = $example;
            }
            if (
                strtolower((string) ($existing['data_type'] ?? 'string')) === 'string'
                && $type !== 'string'
            ) {
                $params[$key]['data_type'] = $type;
            }
            if (!empty($required)) {
                $params[$key]['is_required'] = 1;
            }
            return;
        }

        $params[$key] = array(
            'name' => $name,
            'location' => $location,
            'data_type' => $type !== '' ? $type : 'string',
            'is_required' => $required ? 1 : 0,
            'description' => null,
            'example_value' => $example !== '' ? $example : null,
            'default_value' => $example !== '' ? $example : null,
            'sort_order' => 10,
        );
    }

    /**
     * @param string $name
     * @return bool
     */
    protected function isIgnoredParamName($name)
    {
        $name = strtolower($name);
        return in_array($name, array(
            'success', 'message', 'error', 'errors', 'data', 'status', 'code',
            'file', 'line', 'trace', 'exception',
        ), true);
    }

    /**
     * @param string $cast
     * @return string
     */
    protected function typeFromCast($cast)
    {
        $cast = strtolower(trim((string) $cast));
        if ($cast === 'int' || $cast === 'integer') {
            return 'integer';
        }
        if ($cast === 'bool' || $cast === 'boolean') {
            return 'boolean';
        }
        if ($cast === 'float' || $cast === 'double') {
            return 'number';
        }
        if ($cast === 'string') {
            return 'string';
        }

        return 'string';
    }

    /**
     * @param string $name
     * @return string
     */
    protected function typeFromName($name)
    {
        $name = strtolower($name);
        if (
            $name === 'id'
            || substr($name, -3) === '_id'
            || substr($name, -6) === '_count'
            || strpos($name, 'qty') !== false
        ) {
            return 'integer';
        }
        if (
            strpos($name, 'is_') === 0
            || strpos($name, 'has_') === 0
            || in_array($name, array('active', 'enabled', 'verified'), true)
        ) {
            return 'boolean';
        }

        return 'string';
    }

    /**
     * @param string $source
     * @param string $name
     * @param string $nullCoalesce
     * @return bool
     */
    protected function guessRequired($source, $name, $nullCoalesce)
    {
        $nullCoalesce = trim((string) $nullCoalesce);
        if ($nullCoalesce !== '' && strtolower($nullCoalesce) === 'null') {
            return false;
        }

        $quoted = preg_quote($name, '#');
        if (preg_match(
            '#(?:empty|!isset)\s*\(\s*\$[A-Za-z_][A-Za-z0-9_]*\s*\[\s*[\'"]' . $quoted . '[\'"]#i',
            $source
        )) {
            return true;
        }
        if (preg_match('#' . $quoted . '.{0,80}(?:required|is required|missing)#i', $source)) {
            return true;
        }

        // Default: body fields treated optional unless clearly validated.
        return false;
    }

    /**
     * @param string $name
     * @param string $type
     * @param mixed  $literal
     * @return mixed
     */
    protected function sampleValue($name, $type, $literal)
    {
        if ($literal !== null) {
            return $literal;
        }

        $lower = strtolower($name);
        if (strpos($lower, 'email') !== false) {
            return 'ananya.rao@example.com';
        }
        if (
            strpos($lower, 'mobile') !== false
            || strpos($lower, 'phone') !== false
        ) {
            return '919812340042';
        }
        if ($lower === 'factor_user_id') {
            return 2002;
        }
        if ($type === 'integer') {
            return 42;
        }
        if ($type === 'boolean') {
            return true;
        }
        if ($type === 'number') {
            return 1.0;
        }

        return 'example';
    }

    /**
     * @param mixed $sample
     * @return string
     */
    protected function stringifySample($sample)
    {
        if ($sample === null) {
            return '';
        }
        if (is_bool($sample)) {
            return $sample ? 'true' : 'false';
        }
        if (is_array($sample)) {
            $json = json_encode($sample);
            return is_string($json) ? $json : '';
        }

        return (string) $sample;
    }

    /**
     * @param array $row
     * @return string
     */
    protected function paramSample(array $row)
    {
        $raw = trim((string) ($row['example_value'] ?? ''));
        if ($raw === '') {
            $raw = trim((string) ($row['default_value'] ?? ''));
        }

        return $raw;
    }

    /**
     * @param array $endpoint
     * @return string
     */
    protected function primaryResponseJson(array $endpoint)
    {
        $responses = isset($endpoint['responses']) && is_array($endpoint['responses'])
            ? $endpoint['responses']
            : array();

        foreach ($responses as $response) {
            if (!is_array($response)) {
                continue;
            }
            $json = trim((string) ($response['example_json'] ?? ''));
            if ($json !== '') {
                return $json;
            }
        }

        return '';
    }

    /**
     * @param string $json
     * @return string
     */
    protected function normalizeJsonText($json)
    {
        $json = trim((string) $json);
        if ($json === '') {
            return '';
        }
        $decoded = json_decode($json, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return $json;
        }
        $encoded = json_encode($decoded);
        return is_string($encoded) ? $encoded : $json;
    }
}
