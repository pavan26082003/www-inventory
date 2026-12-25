<?php

namespace App\Services\APIGuide;

use InvalidArgumentException;
use RuntimeException;

/**
 * Read-only CodeIgniter PHP route discovery. PHP is NEVER included/evaluated.
 * Deliberately supports only literal route targets; unknown patterns are review items.
 * PHP 7.4-compatible. Not a proof of runtime behaviour or authentication.
 */
class APIGuideZipDiscoveryService
{
    const MAX_COMPRESSED = 12582912;
    const MAX_TOTAL = 25165824;
    const MAX_FILE = 1048576;
    const MAX_FILES = 500;
    // Large software packs (HRMS) can exceed 600 when every literal route is kept.
    // Alias prefixes (api/v1/x + api/x) are collapsed to one preferred chain.
    const MAX_ENDPOINTS = 2500;

    /** @var array<string, mixed> */
    private $parseCache = array();

    /** @var array<string, int> */
    private $parseCounts = array();

    /** @var array<string, bool> */
    private $unresolvedNotes = array();

    /**
     * Cached controller class → file map for the current discover() run.
     * Avoids O(endpoints × files) full-source regex scans that exceed
     * max_execution_time on large software ZIPs (Whoops fatal).
     *
     * @var array<string, array<string, string>>|null shortClass => [path => source]
     */
    private $controllerClassIndex = null;

    /**
     * Resolved short-class → source cache for classSourceByShortName().
     *
     * @var array<string, string>
     */
    private $classSourceCache = array();

    /**
     * When true, skip deep service/response-shape tracing during analyzeController.
     * Large software ZIPs (e.g. HRMS ~65 controllers) otherwise exceed max_execution_time.
     *
     * @var bool
     */
    private $liteAnalysis = false;

    /**
     * Wall-clock deadline (microtime) for expensive deep analysis; 0 = unlimited.
     *
     * @var float
     */
    private $analysisDeadline = 0.0;

    /**
     * Web-server ZIP capability. Native php_zip is preferred. The pure-PHP
     * reader is used only when ZipArchive is not loaded and zlib can inflate
     * stored or deflated entries. This does not change PHP configuration.
     *
     * @return array{native: bool, fallback: bool, ready: bool}
     */
    public static function zipSupport()
    {
        $native = extension_loaded('zip') && class_exists('ZipArchive');
        $fallback = function_exists('gzinflate');
        return array(
            'native' => $native,
            'fallback' => $fallback,
            'ready' => $native || $fallback,
        );
    }

    public function discover($zipPath, $moduleName, $reader = '')
    {
        // Large software ZIPs can exceed AMPPS default max_execution_time=30
        // during static analysis. Extend only for this request; never execute ZIP PHP.
        // Efficiency fixes (indexed class lookup + lite analysis) are the primary
        // mitigation; the limit is a safety cushion, not the only change.
        if (function_exists('set_time_limit')) {
            @set_time_limit(180);
        }
        if (function_exists('ini_set')) {
            @ini_set('max_execution_time', '180');
            @ini_set('display_errors', '0');
        }

        $bundle = $this->readArchiveBundle($zipPath, $reader);
        $files = $bundle['php'];
        $specFiles = $bundle['specs'];
        if (!$files) {
            throw new InvalidArgumentException('No readable PHP source files were found in the ZIP.');
        }
        $this->parseCache = array();
        $this->parseCounts = array();
        $this->unresolvedNotes = array();
        $this->controllerClassIndex = null;
        $this->classSourceCache = array();
        // Pre-index once. Deep response tracing is O(endpoints × services × files)
        // and fatals at ~120s on HRMS-sized ZIPs — use lite analysis then.
        $this->controllerClassIndex($files);
        $this->liteAnalysis = count($files) >= 35;
        $this->analysisDeadline = microtime(true) + ($this->liteAnalysis ? 75.0 : 120.0);
        if ($this->liteAnalysis) {
            // Still discover every route/method; skip recursive service shape walks.
        }
        $routeFiles = array();
        foreach ($files as $name => $source) {
            if (strpos($source, '$routes->') !== false &&
                (preg_match('/\$routes\s*->\s*(get|post|put|patch|delete|match|group)\s*\(/i', $source))) {
                $routeFiles[$name] = $source;
            }
        }
        if (!$routeFiles) {
            throw new InvalidArgumentException('No literal CodeIgniter route definitions found. Include the HRMS API route file.');
        }
        $warnings = array();
        $rejections = array();
        $endpoints = array();
        $seen = array();
        foreach ($routeFiles as $fileName => $source) {
            $source = $this->stripComments($source);
            $parsed = $this->parseRouteFile($source, $fileName, $files);
            foreach ($parsed['rejections'] as $rejection) {
                $rejections[] = $rejection;
            }
            foreach ($parsed['endpoints'] as $endpoint) {
                $key = $endpoint['http_method'] . ' ' . strtolower($endpoint['path']);
                if (isset($seen[$key])) {
                    $warnings[] = 'Duplicate route declaration skipped: ' . $key;
                    continue;
                }
                $seen[$key] = true;
                $endpoints[] = $endpoint;
                if (count($endpoints) > self::MAX_ENDPOINTS) {
                    throw new InvalidArgumentException(
                        'More than ' . self::MAX_ENDPOINTS . ' endpoints detected; split the software ZIP.'
                    );
                }
            }
        }
        if (!$endpoints && !$rejections) {
            throw new InvalidArgumentException('No statically declared GET/POST/PUT/PATCH/DELETE routes found. Dynamic routes require manual review.');
        }
        try {
            $contractMeta = $this->applyResponseContracts($endpoints, $specFiles, $warnings);
        } catch (\Throwable $e) {
            // OpenAPI must never abort a successful PHP route discovery.
            $warnings[] = 'OpenAPI response-contract processing was skipped: ' .
                substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 180);
            $contractMeta = array(
                'openapi_file_count' => count($specFiles),
                'openapi_contract_count' => 0,
            );
            // Still attach PHP-inferred / illustrative contracts without OpenAPI.
            try {
                $contractMeta = $this->applyResponseContracts($endpoints, array(), $warnings);
                $contractMeta['openapi_file_count'] = count($specFiles);
            } catch (\Throwable $ignored) {
                // leave endpoints as statically discovered
            }
        }
        return array(
            'module_name' => trim($moduleName),
            'endpoints' => $endpoints,
            'rejections' => $rejections,
            'file_count' => count($files) + count($specFiles),
            'php_file_count' => count($files),
            'openapi_file_count' => (int) ($contractMeta['openapi_file_count'] ?? 0),
            'openapi_contract_count' => (int) ($contractMeta['openapi_contract_count'] ?? 0),
            'route_file_count' => count($routeFiles),
            'lite_analysis' => $this->liteAnalysis,
            'warnings' => array_slice(array_unique($warnings), 0, 40),
        );
    }

    /**
     * @return bool
     */
    private function analysisBudgetExceeded()
    {
        return $this->analysisDeadline > 0.0 && microtime(true) >= $this->analysisDeadline;
    }

    /**
     * Merge OpenAPI + PHP-inferred response contracts onto discovered endpoints.
     * Used for NEW documentation only; callers must not rewrite existing catalogue rows.
     *
     * @param array<int, array<string, mixed>> $endpoints
     * @param array<string, string> $specFiles
     * @param array<int, string> $warnings
     * @return array{openapi_file_count:int,openapi_contract_count:int}
     */
    private function applyResponseContracts(array &$endpoints, array $specFiles, array &$warnings)
    {
        $builder = new APIGuideResponseContractBuilder();
        $contracts = array();
        $openApiFiles = 0;
        if ($specFiles) {
            try {
                $contracts = $builder->contractsFromSpecFiles($specFiles);
            } catch (\Throwable $e) {
                $warnings[] = 'OpenAPI parse failed; continuing with PHP-inferred responses. ' .
                    substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 120);
                $contracts = array();
            }
            $openApiFiles = count($specFiles);
            if ($openApiFiles > 0 && !$contracts) {
                $warnings[] = 'OpenAPI file(s) were present but no usable path responses were extracted (external $ref blocked or unsupported).';
            }
        }
        $parser = $builder->openApiParser();
        foreach ($endpoints as $idx => $endpoint) {
            if (!is_array($endpoint)) {
                continue;
            }
            // Tag PHP-inferred examples before OpenAPI merge.
            $examples = isset($endpoint['response_examples']) && is_array($endpoint['response_examples'])
                ? $endpoint['response_examples']
                : array();
            foreach ($examples as $eIdx => $row) {
                if (!is_array($row)) {
                    continue;
                }
                if (empty($row['contract_source'])) {
                    $examples[$eIdx]['contract_source'] = APIGuideResponseContractBuilder::SOURCE_PHP;
                }
                if (empty($row['description'])) {
                    $examples[$eIdx]['description'] = 'Source-inferred response; runtime contract not verified.';
                }
            }
            $endpoint['response_examples'] = $examples;
            $matched = null;
            if ($contracts) {
                try {
                    $matched = $parser->matchResponses(
                        $contracts,
                        (string) ($endpoint['http_method'] ?? ''),
                        (string) ($endpoint['path'] ?? '')
                    );
                } catch (\Throwable $e) {
                    $matched = null;
                }
            }
            $endpoints[$idx] = $builder->enrichEndpoint($endpoint, $matched);
        }

        // Always generate internal OpenAPI 3 operations from the reconciled
        // PHP/OpenAPI contracts so ZIP uploads do not require openapi.json.
        try {
            $generator = new APIGuideOpenApiSchemaGenerator();
            $attached = $generator->attachToEndpoints($endpoints, 'ZIP Source-Inferred Contract');
            $endpoints = $attached['endpoints'];
        } catch (\Throwable $e) {
            $warnings[] = 'Internal OpenAPI generation skipped: ' .
                substr(preg_replace('/\s+/', ' ', $e->getMessage()), 0, 120);
        }

        return array(
            'openapi_file_count' => $openApiFiles,
            'openapi_contract_count' => count($contracts),
        );
    }

    /**
     * @return array{php: array<string, string>, specs: array<string, string>}
     */
    private function readArchiveBundle($zipPath, $reader)
    {
        $all = $this->readArchiveFiles($zipPath, $reader);
        $php = array();
        $specs = array();
        foreach ($all as $name => $contents) {
            if ($this->zipEntryIsReadablePhp($name)) {
                $php[$name] = $contents;
            } elseif ($this->zipEntryIsReadableOpenApi($name, $contents)) {
                $specs[$name] = $contents;
            }
        }

        return array('php' => $php, 'specs' => $specs);
    }

    /**
     * @return array<string, string>
     */
    private function readArchiveFiles($zipPath, $reader)
    {
        if (!is_file($zipPath) || filesize($zipPath) > self::MAX_COMPRESSED) {
            throw new InvalidArgumentException('Upload a ZIP file no larger than 12 MB.');
        }
        $reader = strtolower(trim((string) $reader));
        $support = self::zipSupport();
        if ($reader === 'none' || ($reader === '' && empty($support['ready']))) {
            throw new RuntimeException('PHP ZIP support is not available.');
        }
        if ($reader === 'native' || ($reader === '' && !empty($support['native']))) {
            if (empty($support['native'])) {
                throw new RuntimeException('PHP ZIP support is not available.');
            }
            return $this->readArchiveWithZipArchive($zipPath);
        }
        if (empty($support['fallback'])) {
            throw new RuntimeException('PHP ZIP support is not available.');
        }
        return $this->readArchivePurePhp($zipPath);
    }

    /**
     * @return array<string, string>
     */
    private function readArchiveWithZipArchive($zipPath)
    {
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CHECKCONS) !== true) {
            throw new InvalidArgumentException('Invalid or damaged ZIP archive.');
        }
        try {
            if ($zip->numFiles > self::MAX_FILES) {
                throw new InvalidArgumentException('ZIP has too many entries.');
            }
            $files = array();
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $stat = $zip->statIndex($i);
                if (!is_array($stat)) {
                    throw new InvalidArgumentException('Unreadable ZIP entry.');
                }
                $name = $this->assertSafeZipPath((string) ($stat['name'] ?? ''));
                $mode = (($stat['external_attributes'] ?? 0) >> 16) & 0170000;
                if ($mode === 0120000) {
                    throw new InvalidArgumentException('ZIP symbolic links are not accepted.');
                }
                if (substr($name, -1) === '/') {
                    continue;
                }
                $size = (int) ($stat['size'] ?? 0);
                $total += $size;
                if ($size > self::MAX_FILE || $total > self::MAX_TOTAL) {
                    throw new InvalidArgumentException('ZIP decompressed contents exceed safety limits.');
                }
                if (!$this->zipEntryIsImportable($name)) {
                    continue;
                }
                $contents = $zip->getFromIndex($i);
                if (!is_string($contents) || strlen($contents) !== $size) {
                    throw new InvalidArgumentException('Unable to read one ZIP entry.');
                }
                $files[$name] = $contents;
            }
        } finally {
            $zip->close();
        }
        if (!$files) {
            throw new InvalidArgumentException('No readable PHP source files were found in the ZIP.');
        }
        return $files;
    }

    /**
     * Stored and deflated entries only. No extraction to disk and no execution.
     *
     * @return array<string, string>
     */
    private function readArchivePurePhp($zipPath)
    {
        $data = file_get_contents($zipPath);
        if (!is_string($data) || $data === '') {
            throw new InvalidArgumentException('Invalid or damaged ZIP archive.');
        }
        $tailStart = max(0, strlen($data) - 65557);
        $tail = substr($data, $tailStart);
        $relative = strrpos($tail, "PK\x05\x06");
        if ($relative === false) {
            throw new InvalidArgumentException('Invalid or damaged ZIP archive.');
        }
        $eocd = $tailStart + $relative;
        $eocdData = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLength', substr($data, $eocd + 4, 18));
        if (!is_array($eocdData)) {
            throw new InvalidArgumentException('Invalid or damaged ZIP archive.');
        }
        $totalEntries = (int) $eocdData['totalEntries'];
        $offset = (int) $eocdData['cdOffset'];
        if ($totalEntries > self::MAX_FILES || $totalEntries === 65535 || $offset < 0 || $offset === 4294967295) {
            throw new InvalidArgumentException('ZIP has too many entries or uses an unsupported ZIP format.');
        }
        $files = array();
        $total = 0;
        for ($i = 0; $i < $totalEntries; $i++) {
            if (substr($data, $offset, 4) !== "PK\x01\x02") {
                throw new InvalidArgumentException('Invalid or damaged ZIP archive.');
            }
            $header = unpack('Vsig/vverMade/vverNeed/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset', substr($data, $offset, 46));
            if (!is_array($header)) {
                throw new InvalidArgumentException('Unreadable ZIP entry.');
            }
            $nameLen = (int) $header['nameLen'];
            $extraLen = (int) $header['extraLen'];
            $commentLen = (int) $header['commentLen'];
            $name = $this->assertSafeZipPath(substr($data, $offset + 46, $nameLen));
            $offset += 46 + $nameLen + $extraLen + $commentLen;
            if (((int) $header['flag']) & 1) {
                throw new InvalidArgumentException('Encrypted ZIP entries are not accepted.');
            }
            $mode = (((int) $header['extAttr']) >> 16) & 0170000;
            if ($mode === 0120000) {
                throw new InvalidArgumentException('ZIP symbolic links are not accepted.');
            }
            if (substr($name, -1) === '/') {
                continue;
            }
            $size = (int) $header['uncompSize'];
            $compressedSize = (int) $header['compSize'];
            if ($size === 4294967295 || $compressedSize === 4294967295) {
                throw new InvalidArgumentException('ZIP uses an unsupported ZIP format.');
            }
            $total += $size;
            if ($size > self::MAX_FILE || $compressedSize > self::MAX_FILE || $total > self::MAX_TOTAL) {
                throw new InvalidArgumentException('ZIP decompressed contents exceed safety limits.');
            }
            if (!$this->zipEntryIsImportable($name)) {
                continue;
            }
            $localOffset = (int) $header['localOffset'];
            if (substr($data, $localOffset, 4) !== "PK\x03\x04") {
                throw new InvalidArgumentException('Unable to read one ZIP entry.');
            }
            $local = unpack('Vsig/vver/vflag/vmethod/vtime/vdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($data, $localOffset, 30));
            if (!is_array($local)) {
                throw new InvalidArgumentException('Unable to read one ZIP entry.');
            }
            $dataOffset = $localOffset + 30 + (int) $local['nameLen'] + (int) $local['extraLen'];
            $compressed = substr($data, $dataOffset, $compressedSize);
            $method = (int) $header['method'];
            if ($method === 0) {
                $contents = $compressed;
            } elseif ($method === 8) {
                $contents = @gzinflate($compressed);
                if (!is_string($contents)) {
                    throw new InvalidArgumentException('Unable to read one ZIP entry.');
                }
            } else {
                throw new InvalidArgumentException('ZIP compression method is not supported.');
            }
            if (strlen($contents) !== $size) {
                throw new InvalidArgumentException('Unable to read one ZIP entry.');
            }
            $files[$name] = $contents;
        }
        if (!$files) {
            throw new InvalidArgumentException('No readable PHP source files were found in the ZIP.');
        }
        return $files;
    }

    private function assertSafeZipPath($name)
    {
        $name = str_replace('\\', '/', (string) $name);
        if ($name === '' || strpos($name, "\0") !== false ||
            substr($name, 0, 1) === '/' || preg_match('#(^|/)\.\.(/|$)#', $name) ||
            preg_match('#^[A-Za-z]:#', $name)) {
            throw new InvalidArgumentException('ZIP contains an unsafe path.');
        }
        $parts = explode('/', $name);
        if (in_array('.', $parts, true) || in_array('..', $parts, true)) {
            throw new InvalidArgumentException('ZIP path traversal is not allowed.');
        }
        return $name;
    }

    private function zipEntryIsReadablePhp($name)
    {
        $basename = strtolower(basename($name));
        if (preg_match('/(^\.|\.env|secret|credential|password|config\.php)/i', $basename)) {
            return false;
        }
        return strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'php';
    }

    /**
     * Optional OpenAPI JSON/YAML companions inside the developer ZIP.
     * Name-gated first so package.json / lockfiles are never loaded.
     *
     * @param string $name
     * @param string $contents
     * @return bool
     */
    private function zipEntryIsReadableOpenApi($name, $contents = '')
    {
        if (!$this->zipEntryLooksLikeOpenApiName($name)) {
            return false;
        }
        $head = substr((string) $contents, 0, 800);
        if ($head === '') {
            return true;
        }
        // Reject non-spec payloads that happen to use an OpenAPI-ish filename.
        if (preg_match('#<\?php|<script|javascript:#i', $head)) {
            return false;
        }
        if (preg_match('/["\']?openapi["\']?\s*[:=]\s*["\']?3\./i', $head)
            || preg_match('/["\']?swagger["\']?\s*[:=]\s*["\']?2\./i', $head)) {
            return true;
        }
        // Allow named openapi/swagger files even if the body check is YAML-first
        // without a nearby version key in the first 800 bytes.
        $base = strtolower(basename(str_replace('\\', '/', (string) $name)));
        return (bool) preg_match('/^(openapi|swagger)/', $base);
    }

    /**
     * Strict filename gate for optional OpenAPI companions.
     * Never treat arbitrary .json/.yml (composer.lock, package-lock, etc.) as importable.
     */
    private function zipEntryLooksLikeOpenApiName($name)
    {
        $basename = strtolower(basename((string) $name));
        if (preg_match('/(^\.|\.env|secret|credential|password)/i', $basename)) {
            return false;
        }
        $ext = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));
        if (!in_array($ext, array('json', 'yml', 'yaml'), true)) {
            return false;
        }
        $norm = str_replace('\\', '/', strtolower((string) $name));
        if (preg_match('#(^|/)(openapi|swagger)[^/]*\.(json|ya?ml)$#', $norm)) {
            return true;
        }
        // docs/openapi.json, spec/openapi.yaml, api-docs/swagger.json
        if (preg_match('#(^|/)(docs?|spec|api-?docs?)/(openapi|swagger)[^/]*\.(json|ya?ml)$#', $norm)) {
            return true;
        }

        return false;
    }

    private function zipEntryIsImportable($name)
    {
        if ($this->zipEntryIsReadablePhp($name)) {
            return true;
        }
        // Name-only gate: do not decompress every JSON in a full project ZIP.
        return $this->zipEntryLooksLikeOpenApiName($name);
    }

    /**
     * @param array<string, string> $files
     * @return array{required: int, permission_key: string}
     */
    private function methodAuthMetadata($classSource, $function, array $files)
    {
        unset($function);
        $chunks = $this->ancestorSources($classSource, $files);
        if (!$chunks) {
            $chunks = array((string) $classSource);
        }
        $blob = implode("\n", $chunks);
        $required = preg_match('/\brequireAuth\s*\(|getHeader(?:Line)?\s*\(\s*[\'\"]Authorization[\'\"]/i', $blob) === 1;
        $permission = '';
        if (preg_match('/\brequireAuth\s*\(\s*[\'\"]([A-Za-z0-9_:\.\-]{1,80})[\'\"]/', $blob, $match)) {
            $permission = (string) $match[1];
        }
        return array(
            'required' => $required ? 1 : 0,
            'permission_key' => $permission,
        );
    }

    private function stripComments($source)
    {
        $tokens = token_get_all($source);
        $clean = '';
        foreach ($tokens as $token) {
            if (is_array($token) && in_array($token[0], array(T_COMMENT, T_DOC_COMMENT), true)) {
                $clean .= str_repeat(' ', strlen($token[1]));
            } else {
                $clean .= is_array($token) ? $token[1] : $token;
            }
        }
        return $clean;
    }

    /**
     * Static route parse. Nested groups and variable callbacks are resolved
     * from source text only. Uploaded PHP is never included or executed.
     *
     * @param array<string, string> $files
     * @return array{endpoints: array<int, array>, rejections: array<int, string>}
     */
    private function parseRouteFile($source, $fileName, array $files)
    {
        $rejections = array();
        $endpoints = array();
        $closures = $this->namedRouteClosures($source);
        $groups = $this->literalGroups($source, $closures);
        $foundRoutes = array();
        $pattern = '~\$routes\s*->\s*(get|post|put|patch|delete)\s*\(\s*([\'\"])([^\'\"\r\n]{1,220})\2\s*,\s*([\'\"])([^\'\"\r\n]{1,260})\4\s*(?:,|\))~i';
        preg_match_all($pattern, $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($matches as $hit) {
            $foundRoutes[] = array(strtoupper($hit[1][0]), $hit[3][0], $hit[5][0], $hit[0][1]);
        }
        $matchPattern = '~\$routes\s*->\s*match\s*\(\s*(\[[^\]\r\n]{1,100}\]|array\([^\)\r\n]{1,100}\))\s*,\s*([\'\"])([^\'\"\r\n]{1,220})\2\s*,\s*([\'\"])([^\'\"\r\n]{1,260})\4\s*(?:,|\))~i';
        preg_match_all($matchPattern, $source, $matchHits, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($matchHits as $hit) {
            $rawMethods = $hit[1][0];
            $methodsClean = preg_replace('/[\'\"](?:get|post|put|patch|delete)[\'\"]\s*,?/i', '', $rawMethods);
            $methodsClean = preg_replace('/\barray\b|[\[\]\(\),\s]/i', '', $methodsClean);
            if ($methodsClean !== '') {
                $rejections[] = $this->routeDiagnostic($fileName, 'MATCH', $hit[3][0], $hit[5][0], 'Dynamic match() methods are not a literal route list.');
                continue;
            }
            preg_match_all('/[\'\"](get|post|put|patch|delete)[\'\"]/i', $rawMethods, $methodHits);
            foreach (array_unique($methodHits[1]) as $matchedMethod) {
                $foundRoutes[] = array(strtoupper($matchedMethod), $hit[3][0], $hit[5][0], $hit[0][1]);
            }
        }
        foreach ($foundRoutes as $hit) {
            list($method, $route, $target, $offset) = $hit;
            $targetWithoutPositionalArgs = preg_replace('#/\$[0-9]+#', '', $target);
            if (strpos($route, '$') !== false ||
                strpos($targetWithoutPositionalArgs, '$') !== false ||
                strpos($target, '::') === false || strpos($route, '\\') !== false) {
                $rejections[] = $this->routeDiagnostic($fileName, $method, $route, $target, 'Unsupported or dynamic route target.');
                continue;
            }
            $chains = $this->prefixChains($groups, $closures, $offset);
            foreach ($chains as $chain) {
                $built = $this->buildRoutePath($chain, $route);
                if ($built['path'] === '') {
                    $rejections[] = $this->routeDiagnostic($fileName, $method, $route, $target, 'Route path could not be resolved.');
                    continue;
                }
                if (strpos($built['path'], '(:') !== false) {
                    $rejections[] = $this->routeDiagnostic($fileName, $method, $built['path'], $target, 'Unrecognized route placeholder.');
                    continue;
                }
                $targetParts = explode('::', $target, 2);
                $methodName = preg_replace('#/\$\d+#', '', $targetParts[1]);
                if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $methodName)) {
                    $rejections[] = $this->routeDiagnostic($fileName, $method, $built['path'], $target, 'Unsupported controller method.');
                    continue;
                }
                $rawClass = $targetParts[0];
                $absolute = substr($rawClass, 0, 1) === '\\';
                $class = ltrim($rawClass, '\\');
                if (!$absolute && $built['namespace'] !== '') {
                    $class = trim($built['namespace'], '\\') . '\\' . $class;
                }
                $match = $this->matchController($class, $files);
                $controllerFile = '';
                $controllerSource = '';
                $reject = '';
                if ($match['status'] === 'ambiguous') {
                    $reject = 'Ambiguous controller class ' . $class . '.';
                } elseif ($match['status'] !== 'one') {
                    $reject = 'Missing controller file for ' . $class . '.';
                } else {
                    $controllerFile = $match['file'];
                    $controllerSource = $match['source'];
                }
                $endpointPath = $this->applyControllerParamNames(
                    $built['path'],
                    $controllerSource,
                    $methodName
                );
                $analysis = $this->analyzeController($controllerSource, $methodName, $method, $endpointPath, $files);
                foreach ($analysis['parameters'] as $idx => $paramRow) {
                    if (($paramRow['in'] ?? '') !== 'path') {
                        continue;
                    }
                    $pname = (string) ($paramRow['name'] ?? '');
                    if (preg_match('/^param([0-9]+)$/', $pname, $pm)) {
                        $paramType = strtolower((string) ($built['param_types'][(int) $pm[1] - 1] ?? ''));
                        if ($paramType === 'num') {
                            $analysis['parameters'][$idx]['type'] = 'integer';
                        }
                    }
                }
                if ($reject === '' && !$analysis['method_found']) {
                    $reject = 'Controller method ' . $class . '::' . $methodName . ' was not found in the ZIP.';
                }
                $endpoints[] = array(
                    'http_method' => $method,
                    'path' => $endpointPath,
                    'name' => ucwords(str_replace('_', ' ', preg_replace('/([a-z])([A-Z])/', '$1 $2', $methodName))),
                    'source_route' => $fileName,
                    'source_controller' => $controllerFile,
                    'source_method' => $methodName,
                    'controller_class' => $class,
                    'controller_target' => $class . '::' . $methodName,
                    'source_dependencies' => $analysis['source_dependencies'],
                    'review_required' => true,
                    'publish_ready' => $reject === '' && $controllerFile !== '' && $analysis['method_found'],
                    'reject_reason' => $reject,
                    'parameters' => $analysis['parameters'],
                    'responses' => $analysis['responses'],
                    'response_examples' => $analysis['response_examples'],
                    'auth_required' => !empty($analysis['auth_required']) ? 1 : 0,
                    'permission_key' => (string) ($analysis['permission_key'] ?? ''),
                );
            }
        }
        return array('endpoints' => $endpoints, 'rejections' => $rejections);
    }

    private function routeDiagnostic($fileName, $method, $path, $target, $reason)
    {
        $file = basename(str_replace('\\', '/', (string) $fileName));
        $line = $file . ': ' . strtoupper((string) $method) . ' ' . (string) $path;
        $target = trim((string) $target);
        if ($target !== '') {
            $line .= ' -> ' . $target;
        }
        return $line . ': ' . $reason;
    }

    /**
     * @return array<string, array{from: int, to: int}>
     */
    private function namedRouteClosures($source)
    {
        $found = array();
        $pattern = '/\$([A-Za-z_][A-Za-z0-9_]*)\s*=\s*function\s*\([^)]*\)\s*(?:use\s*\([^)]*\)\s*)?\{/';
        if (!preg_match_all($pattern, $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $found;
        }
        foreach ($matches as $hit) {
            $name = $hit[1][0];
            $brace = (int) $hit[0][1] + strlen($hit[0][0]) - 1;
            $end = $this->closingBrace($source, $brace);
            if ($end !== null) {
                $found[$name] = array('from' => $brace, 'to' => $end);
            }
        }
        return $found;
    }

    /**
     * @param array<string, array{from: int, to: int}> $closures
     * @return array<int, array>
     */
    private function literalGroups($source, array $closures)
    {
        $groups = array();
        $pattern = '~\$routes\s*->\s*group\s*\(\s*([\'\"])([a-zA-Z0-9_/-]{1,120})\1~';
        if (!preg_match_all($pattern, $source, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            return $groups;
        }
        foreach ($matches as $hit) {
            $start = (int) $hit[0][1];
            $open = strpos($source, '(', $start);
            if ($open === false) {
                continue;
            }
            $close = $this->closingParen($source, $open);
            if ($close === null) {
                continue;
            }
            $span = substr($source, $start, $close - $start + 1);
            $namespace = '';
            if (preg_match('/[\'\"]namespace[\'\"]\s*=>\s*[\'\"]([A-Za-z_][A-Za-z0-9_\\\\]*)[\'\"]/', $span, $ns)) {
                $namespace = $ns[1];
            }
            $prefix = $hit[2][0];
            if (preg_match('/function\b[^{]{0,240}\{/', $span, $fn, PREG_OFFSET_CAPTURE)) {
                $brace = $start + (int) $fn[0][1] + strlen($fn[0][0]) - 1;
                $end = $this->closingBrace($source, $brace);
                if ($end !== null) {
                    $groups[] = array(
                        'kind' => 'inline',
                        'from' => $brace,
                        'to' => $end,
                        'call' => $start,
                        'prefix' => $prefix,
                        'namespace' => $namespace,
                    );
                }
                continue;
            }
            if (preg_match('/,\s*\$([A-Za-z_][A-Za-z0-9_]*)\s*\)/', $span, $vm) && isset($closures[$vm[1]])) {
                $groups[] = array(
                    'kind' => 'callback',
                    'from' => $closures[$vm[1]]['from'],
                    'to' => $closures[$vm[1]]['to'],
                    'call' => $start,
                    'prefix' => $prefix,
                    'namespace' => $namespace,
                    'closure' => $vm[1],
                );
            }
        }
        return $groups;
    }

    /**
     * @param array<int, array> $groups
     * @param array<string, array{from: int, to: int}> $closures
     * @return array<int, array<int, array>>
     */
    private function prefixChains(array $groups, array $closures, $offset)
    {
        $closureName = '';
        $closureSpan = array();
        foreach ($closures as $name => $span) {
            if ($offset > $span['from'] && $offset < $span['to']) {
                $closureName = $name;
                $closureSpan = $span;
                break;
            }
        }
        if ($closureName === '') {
            $inline = array();
            foreach ($groups as $group) {
                if (($group['kind'] ?? '') === 'inline' && $offset > $group['from'] && $offset < $group['to']) {
                    $inline[] = $group;
                }
            }
            usort($inline, function ($a, $b) {
                return $a['from'] <=> $b['from'];
            });
            return array($inline);
        }
        $registrations = array();
        foreach ($groups as $group) {
            if (($group['kind'] ?? '') === 'callback' && ($group['closure'] ?? '') === $closureName) {
                $registrations[] = $group;
            }
        }
        $inner = array();
        foreach ($groups as $group) {
            if (($group['kind'] ?? '') !== 'inline') {
                continue;
            }
            if ($offset > $group['from'] && $offset < $group['to'] &&
                $group['from'] > $closureSpan['from'] && $group['to'] < $closureSpan['to']) {
                $inner[] = $group;
            }
        }
        usort($inner, function ($a, $b) {
            return $a['from'] <=> $b['from'];
        });
        if (!$registrations) {
            return array($inner);
        }
        // Same callback reused under api/v1/... and api/... (HRMS/Factor style)
        // must not multiply every endpoint. Prefer the versioned API prefix.
        if (count($registrations) > 1) {
            usort($registrations, function ($a, $b) {
                $score = function ($group) {
                    $prefix = strtolower(trim((string) ($group['prefix'] ?? ''), '/'));
                    $points = 0;
                    if (strpos($prefix, 'api/v1/') === 0 || $prefix === 'api/v1') {
                        $points += 100;
                    } elseif (strpos($prefix, 'api/') === 0) {
                        $points += 40;
                    }
                    $points += strlen($prefix);
                    return $points;
                };
                return $score($b) <=> $score($a);
            });
            $registrations = array($registrations[0]);
        }
        $chains = array();
        foreach ($registrations as $registration) {
            $outer = array();
            foreach ($groups as $group) {
                if (($group['kind'] ?? '') === 'inline' &&
                    $registration['call'] > $group['from'] && $registration['call'] < $group['to']) {
                    $outer[] = $group;
                }
            }
            usort($outer, function ($a, $b) {
                return $a['from'] <=> $b['from'];
            });
            $chains[] = array_merge($outer, array($registration), $inner);
        }
        return $chains;
    }

    /**
     * @param array<int, array> $chain
     * @return array{path: string, namespace: string, param_types: array<int, string>}
     */
    private function buildRoutePath(array $chain, $route)
    {
        $prefixes = array();
        $namespace = '';
        foreach ($chain as $group) {
            $prefix = trim((string) ($group['prefix'] ?? ''), '/');
            if ($prefix !== '') {
                $prefixes[] = $prefix;
            }
            if (!empty($group['namespace'])) {
                $namespace = (string) $group['namespace'];
            }
        }
        $joined = implode('/', $prefixes) . '/' . ltrim((string) $route, '/');
        $joined = '/' . trim(preg_replace('#/+#', '/', $joined), '/');
        preg_match_all('/\(:(num|segment|any|alpha|alphanum)\)/i', $joined, $paramTypes);
        $paramIndex = 0;
        $joined = preg_replace_callback('/\(:(num|segment|any|alpha|alphanum)\)/i', function () use (&$paramIndex) {
            $paramIndex++;
            return '{param' . $paramIndex . '}';
        }, $joined);
        return array(
            'path' => $joined === '/' ? '' : $joined,
            'namespace' => $namespace,
            'param_types' => isset($paramTypes[1]) ? $paramTypes[1] : array(),
        );
    }

    /**
     * Replace {paramN} placeholders with controller method parameter names when known.
     *
     * @param string $path
     * @param string $controllerSource
     * @param string $methodName
     * @return string
     */
    private function applyControllerParamNames($path, $controllerSource, $methodName)
    {
        $path = (string) $path;
        if ($path === '' || $controllerSource === '' || $methodName === '') {
            return $path;
        }
        if (!preg_match_all('/\{param([0-9]+)\}/', $path, $matches)) {
            return $path;
        }
        $params = $this->methodParameters($controllerSource, $methodName);
        if (!$params) {
            return $path;
        }
        foreach ($matches[1] as $index => $num) {
            $slot = ((int) $num) - 1;
            if (!isset($params[$slot]['name'])) {
                continue;
            }
            $name = (string) $params[$slot]['name'];
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
                continue;
            }
            $path = str_replace('{param' . $num . '}', '{' . $name . '}', $path);
        }

        return $path;
    }

    private function closingParen($source, $open)
    {
        $depth = 0;
        $quote = '';
        $length = strlen($source);
        for ($i = (int) $open; $i < $length; $i++) {
            $c = $source[$i];
            if ($quote !== '') {
                if ($c === '\\') {
                    $i++;
                    continue;
                }
                if ($c === $quote) {
                    $quote = '';
                }
                continue;
            }
            if ($c === "'" || $c === '"') {
                $quote = $c;
                continue;
            }
            if ($c === '(') {
                $depth++;
            } elseif ($c === ')') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }
        return null;
    }

    private function closingBrace($source, $open)
    {
        $depth = 0;
        $quote = '';
        $length = strlen($source);
        for ($i = (int) $open; $i < $length; $i++) {
            $c = $source[$i];
            if ($quote !== '') {
                if ($c === '\\') {
                    $i++;
                    continue;
                }
                if ($c === $quote) {
                    $quote = '';
                }
                continue;
            }
            if ($c === "'" || $c === '"') {
                $quote = $c;
                continue;
            }
            if ($c === '{') {
                $depth++;
            } elseif ($c === '}') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }
        return null;
    }

    /**
     * Build once per discover(): short class name → candidate PHP files.
     *
     * @param array<string, string> $files
     * @return array<string, array<string, string>>
     */
    private function controllerClassIndex(array $files)
    {
        if (is_array($this->controllerClassIndex)) {
            return $this->controllerClassIndex;
        }
        $index = array();
        foreach ($files as $name => $candidate) {
            if (!is_string($candidate) || $candidate === '') {
                continue;
            }
            // Fast reject: most PHP files are not controllers.
            if (stripos($candidate, 'class ') === false) {
                continue;
            }
            if (!preg_match_all('/\bclass\s+([A-Za-z_][A-Za-z0-9_]*)\b/', $candidate, $matches)) {
                continue;
            }
            foreach ($matches[1] as $declared) {
                $key = strtolower((string) $declared);
                if (!isset($index[$key])) {
                    $index[$key] = array();
                }
                $index[$key][$name] = $candidate;
            }
        }
        $this->controllerClassIndex = $index;
        return $this->controllerClassIndex;
    }

    /**
     * @param array<string, string> $files
     * @return array{status: string, file: string, source: string}
     */
    private function matchController($class, array $files)
    {
        $class = trim(str_replace('/', '\\', (string) $class), '\\');
        $short = basename(str_replace('\\', '/', $class));
        $empty = array('status' => 'missing', 'file' => '', 'source' => '');
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $short)) {
            return $empty;
        }
        $suffix = strtolower(str_replace('\\', '/', $class) . '.php');
        $exact = array();
        $base = array();
        $index = $this->controllerClassIndex($files);
        $candidates = isset($index[strtolower($short)]) && is_array($index[strtolower($short)])
            ? $index[strtolower($short)]
            : array();
        foreach ($candidates as $name => $candidate) {
            $norm = strtolower(str_replace('\\', '/', $name));
            if (strlen($norm) >= strlen($suffix) && substr($norm, -strlen($suffix)) === $suffix) {
                $exact[$name] = $candidate;
            } elseif (strcasecmp(basename($name), $short . '.php') === 0) {
                $base[$name] = $candidate;
            }
        }
        // Unique class declaration with an unusual path still resolves.
        if (!$exact && !$base && count($candidates) === 1) {
            $base = $candidates;
        } elseif (!$exact && !$base && count($candidates) > 1) {
            return array('status' => 'ambiguous', 'file' => '', 'source' => '');
        }
        $chosen = array();
        if (count($exact) === 1) {
            $chosen = $exact;
        } elseif (count($exact) > 1) {
            return array('status' => 'ambiguous', 'file' => '', 'source' => '');
        } elseif (count($base) === 1) {
            $chosen = $base;
        } elseif (count($base) > 1) {
            return array('status' => 'ambiguous', 'file' => '', 'source' => '');
        } else {
            return $empty;
        }
        return array(
            'status' => 'one',
            'file' => (string) key($chosen),
            'source' => (string) current($chosen),
        );
    }

    private function analyzeController($source, $function, $httpMethod, $path, array $files)
    {
        $files = $this->withFrameworkEvidence($files);
        $cacheKey = $this->cacheKey('analyze', $this->filesFingerprint($files), $source, $function . '|' . $httpMethod . '|' . $path);
        if (isset($this->parseCache[$cacheKey]) && is_array($this->parseCache[$cacheKey])) {
            return $this->parseCache[$cacheKey];
        }
        $savedNotes = $this->unresolvedNotes;
        $this->unresolvedNotes = array();
        $resolved = $this->resolveMethodBody($source, $function, $files, 0);
        $body = $resolved['body'];
        $found = $resolved['found'];
        $params = array();
        preg_match_all('/\{([A-Za-z_][A-Za-z0-9_]*)\}/', $path, $pathMatches);
        foreach ($pathMatches[1] as $p) {
            $params['path:' . $p] = array('name' => $p, 'in' => 'path', 'required' => true, 'type' => 'string');
        }
        $responses = array();
        $sourceDependencies = array();
        $responseExamples = array();
        if ($found) {
            // Inspect only the target method. Follow explicitly constructed local
            // service/model objects when the controller delegates work to them.
            // This is limited static evidence, never runtime proof.
            $controllerSource = $resolved['source'] !== '' ? $resolved['source'] : $source;
            $source = $body;
            $useLite = $this->liteAnalysis || $this->analysisBudgetExceeded();
            $fragments = array(array('body' => $body, 'source' => $controllerSource));
            $sourceDependencies = array();
            $responseParts = array($body);
            $withServices = $fragments;
            if (!$useLite) {
                foreach ($this->helperResponseFragments($body, $controllerSource, $function, $files) as $helper) {
                    $fragments[] = $helper;
                }
                $withServices = $fragments;
                foreach ($fragments as $fragment) {
                    if ($this->analysisBudgetExceeded()) {
                        $useLite = true;
                        break;
                    }
                    $extra = $this->relatedMethodBodies($fragment['body'], $fragment['source'], $files);
                    foreach ($extra['files'] as $dependency) {
                        $sourceDependencies[] = $dependency;
                    }
                    foreach ($extra['fragments'] as $serviceFragment) {
                        $withServices[] = $serviceFragment;
                        $responseParts[] = $serviceFragment['body'];
                    }
                    $responseParts[] = $fragment['body'];
                }
            }
            $sourceDependencies = array_values(array_unique($sourceDependencies));
            $responseEvidence = implode("\n", $responseParts);
            if (!$useLite && !$this->analysisBudgetExceeded()) {
                $responseExamples = $this->examplesFromFragments($withServices, $files);
                foreach ($withServices as $fragment) {
                    if ($this->analysisBudgetExceeded()) {
                        break;
                    }
                    $seedLocals = isset($fragment['locals']) && is_array($fragment['locals'])
                        ? $fragment['locals']
                        : array();
                    foreach ($this->responseHelperExamples(
                        (string) ($fragment['body'] ?? ''),
                        (string) ($fragment['source'] ?? ''),
                        $files,
                        $seedLocals
                    ) as $helperExample) {
                        $helperCode = (int) ($helperExample['status_code'] ?? 0);
                        $seenHelper = false;
                        foreach ($responseExamples as $existingExample) {
                            if ((int) ($existingExample['status_code'] ?? 0) === $helperCode) {
                                $seenHelper = true;
                                break;
                            }
                        }
                        if ($helperCode >= 100 && $helperCode <= 599 && !$seenHelper) {
                            $responseExamples[] = $helperExample;
                        }
                    }
                }
            }
            preg_match_all('/->\s*get(Get|Post|Var|HeaderLine|Header)\s*\(\s*([\'\"])([A-Za-z_][A-Za-z0-9_]*)\2/', $source, $hits, PREG_SET_ORDER);
            foreach ($hits as $hit) {
                $loc = 'query';
                if ($hit[1] === 'Post') {
                    $loc = 'body';
                } elseif ($hit[1] === 'Header' || $hit[1] === 'HeaderLine') {
                    $loc = 'header';
                }
                $params[$loc . ':' . $hit[3]] = array('name' => $hit[3], 'in' => $loc, 'required' => false, 'type' => 'string');
            }
            // Recognize only fields on variables explicitly bound to request JSON
            // (getJSON / jsonBody helpers). Other array indexes may be responses.
            preg_match_all('/\$([A-Za-z_][A-Za-z0-9_]*)\s*=\s*\$this\s*->\s*request\s*->\s*getJSON\s*\(/', $source, $jsonVars);
            preg_match_all('/\$([A-Za-z_][A-Za-z0-9_]*)\s*=\s*\$this\s*->\s*jsonBody\s*\(/', $source, $jsonBodyVars);
            $jsonVars = array_merge(
                isset($jsonVars[1]) ? $jsonVars[1] : array(),
                isset($jsonBodyVars[1]) ? $jsonBodyVars[1] : array()
            );
            if (in_array($httpMethod, array('POST', 'PUT', 'PATCH'), true)) {
                foreach (array_unique($jsonVars) as $var) {
                    preg_match_all('/\$' . preg_quote($var, '/') . '\s*\[\s*([\'\"])([A-Za-z_][A-Za-z0-9_]*)\1\s*\]/', $source, $hits, PREG_SET_ORDER);
                    foreach ($hits as $hit) {
                        $params['body:' . $hit[2]] = array('name' => $hit[2], 'in' => 'body', 'required' => false, 'type' => 'string');
                    }
                }
                // Follow delegated service methods for $payload['field'] / $fields keys.
                // Lite mode keeps controller-local params only (avoids HRMS timeout).
                foreach ($withServices as $fragment) {
                    $fragBody = (string) ($fragment['body'] ?? '');
                    if ($fragBody === '') {
                        continue;
                    }
                    preg_match_all('/\$(?:payload|input|body|fields)\s*\[\s*[\'\"]([A-Za-z_][A-Za-z0-9_]*)[\'\"]\s*\]/', $fragBody, $svcHits);
                    $skipBody = array('success' => true, 'http' => true, 'data' => true, 'meta' => true, 'error' => true);
                    foreach ($svcHits[1] as $field) {
                        if (isset($skipBody[$field])) {
                            continue;
                        }
                        $params['body:' . $field] = array(
                            'name' => $field,
                            'in' => 'body',
                            'required' => false,
                            'type' => 'string',
                        );
                    }
                    if (preg_match_all(
                        '/\$fields\s*=\s*array\s*\((.*?)\)\s*;/s',
                        $fragBody,
                        $fieldBlocks
                    )) {
                        foreach ($fieldBlocks[1] as $block) {
                            if (preg_match_all('/[\'\"]([A-Za-z_][A-Za-z0-9_]*)[\'\"]\s*=>/', $block, $keys)) {
                                foreach ($keys[1] as $field) {
                                    $params['body:' . $field] = array(
                                        'name' => $field,
                                        'in' => 'body',
                                        'required' => false,
                                        'type' => 'string',
                                    );
                                }
                            }
                        }
                    }
                }
            }
            foreach (array('GET' => 'query', 'POST' => 'body') as $super => $location) {
                preg_match_all('/\$_' . $super . '\s*\[\s*([\'\"])([A-Za-z_][A-Za-z0-9_]*)\1\s*\]/', $source, $hits, PREG_SET_ORDER);
                foreach ($hits as $hit) {
                    $params[$location . ':' . $hit[2]] = array('name' => $hit[2], 'in' => $location, 'required' => false, 'type' => 'string');
                }
            }
            // Required indicators are inferred only from direct rejection
            // branches such as if (empty($data['name'])).
            foreach ($params as $key => $row) {
                if ($row['in'] !== 'body') { continue; }
                $field = preg_quote($row['name'], '/');
                $rejectPattern = '/\bif\s*\(\s*empty\s*\(\s*\$[A-Za-z_][A-Za-z0-9_]*\s*\[\s*[\'"]' .
                    $field . '[\'"]\s*\]\s*\)/';
                if (preg_match($rejectPattern, $source)) {
                    $params[$key]['required'] = true;
                }
            }
            preg_match_all('/->\s*setStatusCode\s*\(\s*([1-5][0-9]{2})\s*\)/', $responseEvidence, $hits);
            foreach (array_unique($hits[1]) as $code) {
                $responses[] = (int) $code;
            }
            foreach (array_keys($this->unresolvedNotes) as $missing) {
                $sourceDependencies[] = 'missing: ' . $missing;
            }
        }
        $this->unresolvedNotes = $savedNotes;
        $auth = array('required' => 0, 'permission_key' => '');
        if ($found && isset($controllerSource)) {
            $auth = $this->methodAuthMetadata($controllerSource, $function, $files);
        }
        $result = array(
            'method_found' => (bool) $found,
            'parameters' => array_values($params),
            'responses' => $responses,
            'response_examples' => $found ? $responseExamples : array(),
            'source_dependencies' => array_values(array_unique($sourceDependencies)),
            'auth_required' => !empty($auth['required']) ? 1 : 0,
            'permission_key' => (string) ($auth['permission_key'] ?? ''),
        );
        return $this->rememberParse($cacheKey, $result);
    }

    /**
     * Installed CodeIgniter Response.php proves the HTTP default only when
     * the ZIP itself does not already contain that declaration.
     *
     * @param array<string, string> $files
     * @return array<string, string>
     */
    private function withFrameworkEvidence(array $files)
    {
        foreach ($files as $path => $source) {
            if (!is_string($source) || strcasecmp(basename((string) $path), 'Response.php') !== 0) {
                continue;
            }
            if (preg_match('/\bclass\s+Response\b/', $source) && preg_match('/\$statusCode\s*=\s*200\s*;/', $source)) {
                return $files;
            }
        }
        $source = $this->frameworkStatusSource();
        if ($source === '') {
            return $files;
        }
        $files['system/HTTP/Response.php'] = $source;
        return $files;
    }

    private function frameworkStatusSource()
    {
        if (isset($this->parseCache['framework-status-source'])) {
            return (string) $this->parseCache['framework-status-source'];
        }
        $path = dirname(__DIR__, 3) . DIRECTORY_SEPARATOR . 'system' . DIRECTORY_SEPARATOR . 'HTTP' . DIRECTORY_SEPARATOR . 'Response.php';
        $source = is_file($path) ? file_get_contents($path) : '';
        if (!is_string($source) || !preg_match('/\bclass\s+Response\b/', $source) || !preg_match('/\$statusCode\s*=\s*200\s*;/', $source)) {
            $source = '';
        }
        $this->parseCache['framework-status-source'] = $source;
        return $source;
    }

    /**
     * @param array<string, string> $files
     */
    private function filesFingerprint(array $files)
    {
        $length = 0;
        foreach ($files as $contents) {
            if (is_string($contents)) {
                $length += strlen($contents);
            }
        }
        return md5(implode("\n", array_keys($files)) . ':' . $length);
    }

    private function cacheKey($kind, $first, $second = '', $third = '')
    {
        return $kind . ':' . md5((string) $first . "\n" . (string) $second . "\n" . (string) $third);
    }

    /**
     * @param mixed $value
     * @return mixed
     */
    private function rememberParse($key, $value)
    {
        $kind = strstr((string) $key, ':', true);
        if (!is_string($kind) || $kind === '') {
            $kind = 'other';
        }
        $limits = array(
            'analyze' => 600,
            'body' => 800,
            'tokens' => 800,
        );
        $limit = isset($limits[$kind]) ? $limits[$kind] : 40;
        $count = isset($this->parseCounts[$kind]) ? $this->parseCounts[$kind] : 0;
        if ($count < $limit) {
            $this->parseCache[$key] = $value;
            $this->parseCounts[$kind] = $count + 1;
        }
        return $value;
    }

    private function noteUnresolved($label)
    {
        $label = trim((string) $label);
        if ($label === '' || count($this->unresolvedNotes) >= 12) {
            return;
        }
        $this->unresolvedNotes[$label] = true;
    }

    /**
     * Follow direct calls to explicitly constructed local service/model objects.
     * Unresolved DI, dynamic calls and cross-repository dependencies remain
     * unverified and are not guessed. A public parent method is used only when
     * that parent source is present in the ZIP.
     */

    /**
     * Only literal PHP array values are converted to JSON examples. Variable
     * expressions are omitted. A status code is recorded only when setStatusCode
     * appears before that setJSON and after any earlier setJSON. 200 is never
     * assumed. Samples are source evidence, not verified runtime responses.
     *
     * @param array<int, string> $ancestorSources
     * @param array<string, string> $files
     */
    private function literalJsonResponses($methodBody, array $files = array(), $classSource = '', array $ancestorSources = array())
    {
        $result = array();
        $pattern = '/->\s*setJSON\s*\(/';
        if (!preg_match_all($pattern, $methodBody, $matches, PREG_OFFSET_CAPTURE)) {
            return $result;
        }
        foreach (array_slice($matches[0], 0, 12) as $match) {
            $offset = (int) $match[1];
            $value = $this->setJsonLiteral($methodBody, $offset, $files, $classSource, $ancestorSources);
            if (!is_array($value)) {
                continue;
            }
            $code = $this->statusBeforeSetJson($methodBody, $offset);
            if ($code < 100 || $code > 599) {
                continue;
            }
            $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($json !== false) {
                $result[] = array('status_code' => $code, 'example_json' => $json);
            }
        }
        return $result;
    }

    /**
     * @param array<int, array{body: string, source: string}> $fragments
     * @param array<string, string> $files
     */
    private function examplesFromFragments(array $fragments, array $files)
    {
        $result = array();
        $seen = array();
        foreach ($fragments as $fragment) {
            $classSource = (string) ($fragment['source'] ?? '');
            $ancestors = $this->ancestorSources($classSource, $files);
            $rows = $this->literalJsonResponses(
                (string) ($fragment['body'] ?? ''),
                $files,
                $classSource,
                $ancestors
            );
            foreach ($rows as $row) {
                $code = (int) ($row['status_code'] ?? 0);
                if ($code < 100 || isset($seen[$code])) {
                    continue;
                }
                $seen[$code] = true;
                $result[] = $row;
            }
        }
        return $result;
    }

    /**
     * Status evidence is the nearest setStatusCode after the previous setJSON.
     * No default status is invented.
     */
    private function statusBeforeSetJson($methodBody, $offset)
    {
        $previous = strrpos(substr($methodBody, 0, $offset), 'setJSON');
        $from = $previous === false ? 0 : $previous + 7;
        $preceding = substr($methodBody, $from, $offset - $from);
        if (!preg_match_all('/->\s*setStatusCode\s*\(\s*([1-5][0-9]{2})\s*\)/', $preceding, $hits)) {
            return 0;
        }
        return (int) end($hits[1]);
    }

    /**
     * @param array<string, string> $files
     * @param array<int, string> $ancestorSources
     * @return array|null
     */
    private function setJsonLiteral($methodBody, $offset, array $files, $classSource, array $ancestorSources)
    {
        $window = substr($methodBody, $offset, 500);
        if (preg_match('/->\s*setJSON\s*\(\s*\[/', $window)) {
            $start = strpos($methodBody, '[', $offset);
            return $start === false ? null : $this->literalPhpArray($this->balancedArray($methodBody, $start));
        }
        if (preg_match('/->\s*setJSON\s*\(\s*array\s*\(/', $window)) {
            $keyword = strpos($methodBody, 'array', $offset);
            return $keyword === false ? null : $this->literalPhpArray($this->balancedArrayCall($methodBody, $keyword));
        }
        if (preg_match('/->\s*setJSON\s*\(\s*\\\\?([A-Za-z_][A-Za-z0-9_\\\\]*)\s*::\s*(\$?)([A-Za-z_][A-Za-z0-9_]*)/', $window, $ref)) {
            $literal = $this->classLiteralMember($files, $ref[1], $ref[3], $ref[2] === '$');
            return $literal === '' ? null : $this->literalPhpArray($literal);
        }
        if (preg_match('/->\s*setJSON\s*\(\s*\$this\s*->\s*([A-Za-z_][A-Za-z0-9_]*)\s*->\s*([A-Za-z_][A-Za-z0-9_]*)\s*\(/', $window, $ref)) {
            return $this->delegatedLiteral($ref[1], $ref[2], $classSource, $ancestorSources, $files);
        }
        if (preg_match('/->\s*setJSON\s*\(\s*\$([A-Za-z_][A-Za-z0-9_]*)\s*->\s*([A-Za-z_][A-Za-z0-9_]*)\s*\(/', $window, $ref)) {
            if (!preg_match('/\$' . preg_quote($ref[1], '/') . '\s*=\s*new\s+([\\\\A-Za-z_][\\\\A-Za-z0-9_]*)/', $methodBody, $created)) {
                return null;
            }
            return $this->literalFromClassMethod($created[1], $ref[2], $files);
        }
        return null;
    }

    /**
     * Literal setJSON(array(...)) expression, including the array keyword.
     */
    private function balancedArrayCall($source, $keywordStart)
    {
        $keyword = (int) $keywordStart;
        $open = strpos($source, '(', $keyword);
        if ($open === false) {
            return '';
        }
        $depth = 0;
        $quote = '';
        $escaped = false;
        $length = strlen($source);
        for ($i = $open; $i < $length; $i++) {
            $c = $source[$i];
            if ($quote !== '') {
                if ($escaped) { $escaped = false; continue; }
                if ($c === '\\') { $escaped = true; continue; }
                if ($c === $quote) { $quote = ''; }
                continue;
            }
            if ($c === '\'' || $c === '"') { $quote = $c; continue; }
            if ($c === '(') { $depth++; }
            if ($c === ')') {
                $depth--;
                if ($depth === 0) {
                    return substr($source, $keyword, $i - $keyword + 1);
                }
            }
        }
        return '';
    }

    /**
     * Follow $this->helper() through the defining class and its parents when
     * those parent files are in the ZIP. Private parent methods are not visible
     * to a child and are skipped. Dynamic method names are ignored.
     * Call-site literal/known args are bound so helpers like slice($action, $key)
     * keep endpoint-specific response shapes.
     *
     * @param array<string, string> $files
     * @param array<string, bool> $seen
     * @return array<int, array{body: string, source: string, locals?: array}>
     */
    private function helperResponseFragments($methodBody, $classSource, $currentFunction, array $files, $depth = 0, &$seen = null)
    {
        if (!is_array($seen)) {
            $seen = array();
        }
        $fragments = array();
        if ($depth > 3 || $methodBody === '') {
            return $fragments;
        }
        $tokens = $this->shapeTokens($methodBody);
        $count = count($tokens);
        $calls = array();
        for ($i = 0; $i < $count; $i++) {
            $call = $this->methodCallAt($tokens, $i);
            if ($call === null) {
                continue;
            }
            $name = $call['method'];
            if (strcasecmp($name, (string) $currentFunction) === 0) {
                continue;
            }
            if (in_array(strtolower($name), array('request', 'response', 'input', 'validate'), true)) {
                continue;
            }
            $calls[$name] = $call;
            $i += max(0, (int) $call['width'] - 1);
            if (count($calls) >= 8) {
                break;
            }
        }
        foreach ($calls as $name => $call) {
            $found = $this->locateCallableMethod($name, $classSource, $files, 0);
            if ($found['body'] === '' || isset($seen[$found['signature']])) {
                continue;
            }
            $seen[$found['signature']] = true;
            $bound = array();
            $params = $this->methodParameters($found['source'], $name);
            foreach ($call['args'] as $position => $slice) {
                if (!isset($params[$position])) {
                    continue;
                }
                $parsed = $this->resolveExpr(
                    $slice,
                    0,
                    count($slice),
                    array(),
                    $classSource,
                    $files,
                    0,
                    array()
                );
                if ($parsed['known']) {
                    $bound[$params[$position]['name']] = $parsed['value'];
                } elseif (!empty($params[$position]['has_default'])) {
                    $bound[$params[$position]['name']] = $params[$position]['default'];
                }
            }
            foreach ($params as $parameter) {
                if (!array_key_exists($parameter['name'], $bound) && !empty($parameter['has_default'])) {
                    $bound[$parameter['name']] = $parameter['default'];
                }
            }
            $fragments[] = array(
                'body' => $found['body'],
                'source' => $found['source'],
                'locals' => $bound,
            );
            foreach ($this->helperResponseFragments($found['body'], $found['source'], $name, $files, $depth + 1, $seen) as $nested) {
                $fragments[] = $nested;
            }
        }
        return $fragments;
    }

    /**
     * @param array<string, string> $files
     * @return array{body: string, source: string, signature: string}
     */
    private function locateCallableMethod($name, $classSource, array $files, $depth)
    {
        $empty = array('body' => '', 'source' => '', 'signature' => '');
        if ($depth > 4 || $classSource === '' || $name === '') {
            return $empty;
        }
        $visibility = $this->methodVisibility($classSource, $name);
        $callable = $visibility === 'public' || $visibility === 'protected' || ($depth === 0 && $visibility === 'private');
        if ($callable) {
            $body = $this->methodBody($classSource, $name);
            if ($body !== '') {
                $className = 'class';
                if (preg_match('/\bclass\s+([A-Za-z_][A-Za-z0-9_]*)/', $classSource, $classMatch)) {
                    $className = $classMatch[1];
                }
                return array(
                    'body' => $body,
                    'source' => $classSource,
                    'signature' => strtolower($className . '::' . $name),
                );
            }
        }
        if ($visibility === 'public' || $visibility === 'protected' || ($depth === 0 && $visibility === 'private')) {
            return $empty;
        }
        if (!preg_match('/\bclass\s+[A-Za-z_][A-Za-z0-9_]*\s+extends\s+\\\\?([A-Za-z_][A-Za-z0-9_\\\\]*)/', $classSource, $parentMatch)) {
            return $empty;
        }
        $match = $this->matchController(ltrim($parentMatch[1], '\\'), $files);
        if ($match['status'] !== 'one') {
            return $empty;
        }
        return $this->locateCallableMethod($name, $match['source'], $files, $depth + 1);
    }

    /**
     * @param array<string, string> $files
     * @return array<int, string>
     */
    private function ancestorSources($classSource, array $files)
    {
        $sources = array();
        $current = $classSource;
        for ($depth = 0; $depth < 4 && $current !== ''; $depth++) {
            $sources[] = $current;
            if (!preg_match('/\bclass\s+[A-Za-z_][A-Za-z0-9_]*\s+extends\s+\\\\?([A-Za-z_][A-Za-z0-9_\\\\]*)/', $current, $parentMatch)) {
                break;
            }
            $match = $this->matchController(ltrim($parentMatch[1], '\\'), $files);
            if ($match['status'] !== 'one') {
                break;
            }
            $current = $match['source'];
        }
        return $sources;
    }

    private function balancedArray($source, $start)
    {
        if (!isset($source[$start]) || $source[$start] !== '[') {
            return '';
        }
        $depth = 0;
        $quote = '';
        $escaped = false;
        $length = strlen($source);
        for ($i = $start; $i < $length; $i++) {
            $c = $source[$i];
            if ($quote !== '') {
                if ($escaped) { $escaped = false; continue; }
                if ($c === '\\') { $escaped = true; continue; }
                if ($c === $quote) { $quote = ''; }
                continue;
            }
            if ($c === '\'' || $c === '"') { $quote = $c; continue; }
            if ($c === '[') { $depth++; }
            if ($c === ']') {
                $depth--;
                if ($depth === 0) { return substr($source, $start, $i - $start + 1); }
            }
        }
        return '';
    }

    /** Parse a strict subset of PHP array syntax with literal values only. */
    private function literalPhpArray($expression)
    {
        $tokens = token_get_all('<?php ' . $expression);
        $tokens = array_values(array_filter(array_slice($tokens, 1), function ($t) {
            return !(is_array($t) && in_array($t[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true));
        }));
        $index = 0;
        $value = $this->parseLiteralValue($tokens, $index, 0);
        if ($index !== count($tokens) || !is_array($value)) {
            return null;
        }
        return $value;
    }

    private function parseLiteralValue(array $tokens, &$i, $depth)
    {
        if ($depth > 8 || !isset($tokens[$i])) { return null; }
        $token = $tokens[$i];
        if (is_array($token) && $token[0] === T_ARRAY) {
            $i++;
            if (!isset($tokens[$i]) || $tokens[$i] !== '(') {
                return null;
            }
            $i++;
            $result = array();
            while (isset($tokens[$i]) && $tokens[$i] !== ')') {
                $before = $i;
                $keyOrValue = $this->parseLiteralValue($tokens, $i, $depth + 1);
                if ($i === $before) { return null; }
                if (isset($tokens[$i]) && is_array($tokens[$i]) && $tokens[$i][0] === T_DOUBLE_ARROW) {
                    $i++;
                    if (!is_string($keyOrValue) && !is_int($keyOrValue)) { return null; }
                    $beforeValue = $i;
                    $value = $this->parseLiteralValue($tokens, $i, $depth + 1);
                    if ($i === $beforeValue) { return null; }
                    $result[$keyOrValue] = $value;
                } else {
                    $result[] = $keyOrValue;
                }
                if (isset($tokens[$i]) && $tokens[$i] === ',') { $i++; continue; }
                if (!isset($tokens[$i]) || $tokens[$i] !== ')') { return null; }
            }
            if (!isset($tokens[$i]) || $tokens[$i] !== ')') { return null; }
            $i++;
            return $result;
        }
        if ($token === '[') {
            $i++;
            $result = array();
            while (isset($tokens[$i]) && $tokens[$i] !== ']') {
                $before = $i;
                $keyOrValue = $this->parseLiteralValue($tokens, $i, $depth + 1);
                if ($i === $before) { return null; }
                if (isset($tokens[$i]) && is_array($tokens[$i]) && $tokens[$i][0] === T_DOUBLE_ARROW) {
                    $i++;
                    if (!is_string($keyOrValue) && !is_int($keyOrValue)) { return null; }
                    $beforeValue = $i;
                    $v = $this->parseLiteralValue($tokens, $i, $depth + 1);
                    if ($i === $beforeValue) { return null; }
                    $result[$keyOrValue] = $v;
                } else {
                    $result[] = $keyOrValue;
                }
                if (isset($tokens[$i]) && $tokens[$i] === ',') { $i++; continue; }
                if (!isset($tokens[$i]) || $tokens[$i] !== ']') { return null; }
            }
            if (!isset($tokens[$i]) || $tokens[$i] !== ']') { return null; }
            $i++;
            return $result;
        }
        if (is_array($token)) {
            if ($token[0] === T_CONSTANT_ENCAPSED_STRING) {
                $i++;
                // Decode PHP quoted literals without eval; reject escapes other than simple ones.
                $raw = $token[1];
                $q = $raw[0];
                $inside = substr($raw, 1, -1);
                if ($q === '\'') {
                    return str_replace(array("\\'", "\\\\"), array("'", "\\"), $inside);
                }
                if (preg_match('/\\\\[^nrt"\\\\]/', $inside)) { return null; }
                return stripcslashes($inside);
            }
            if ($token[0] === T_LNUMBER) { $i++; return (int) $token[1]; }
            if ($token[0] === T_DNUMBER) { $i++; return (float) $token[1]; }
            if ($token[0] === T_STRING) {
                $lower = strtolower($token[1]);
                if ($lower === 'true' || $lower === 'false' || $lower === 'null') {
                    $i++;
                    return $lower === 'null' ? null : ($lower === 'true');
                }
            }
        }
        // Dynamic tokens cause entire response example to be omitted.
        return null;
    }

    private function relatedMethodBodies($methodBody, $controllerSource, array $files)
    {
        $combined = '';
        $evidence = array();
        $fragments = array();
        $calls = array();
        $constructionSources = $this->ancestorSources($controllerSource, $files);
        if (!$constructionSources) {
            $constructionSources = array($controllerSource);
        }
        preg_match_all('/\$this\s*->\s*([A-Za-z_][A-Za-z0-9_]*)\s*->\s*([A-Za-z_][A-Za-z0-9_]*)\s*\(/', $methodBody, $hits, PREG_SET_ORDER);
        foreach ($hits as $hit) {
            $property = $hit[1];
            $pattern = '/\$this\s*->\s*' . preg_quote($property, '/') . '\s*=\s*new\s+([\\\\A-Za-z_][\\\\A-Za-z0-9_]*)/';
            foreach ($constructionSources as $candidate) {
                if (preg_match($pattern, $candidate, $declaration)) {
                    $calls[] = array($declaration[1], $hit[2]);
                    break;
                }
            }
        }
        preg_match_all('/\$([A-Za-z_][A-Za-z0-9_]*)\s*=\s*new\s+([\\\\A-Za-z_][\\\\A-Za-z0-9_]*)/', $methodBody, $instances, PREG_SET_ORDER);
        foreach ($instances as $instance) {
            $variable = $instance[1];
            preg_match_all('/\$' . preg_quote($variable, '/') . '\s*->\s*([A-Za-z_][A-Za-z0-9_]*)\s*\(/', $methodBody, $methodHits);
            foreach ($methodHits[1] as $target) {
                $calls[] = array($instance[2], $target);
            }
        }
        foreach (array_slice($calls, 0, 12) as $call) {
            $serviceSource = $this->classSourceByShortName($call[0], $files);
            if ($serviceSource === '') {
                $this->noteUnresolved($call[0] . '::' . $call[1]);
                continue;
            }
            $body = $this->methodBody($serviceSource, $call[1]);
            if ($body === '') {
                $this->noteUnresolved($call[0] . '::' . $call[1]);
                continue;
            }
            $combined .= "\n" . $body;
            $fragments[] = array('body' => $body, 'source' => $serviceSource);
            $evidence[] = $call[0] . '::' . $call[1];
            foreach ($this->helperResponseFragments($body, $serviceSource, $call[1], $files) as $helper) {
                $fragments[] = $helper;
                $combined .= "\n" . $helper['body'];
            }
        }
        return array(
            'source' => $combined,
            'files' => array_values(array_unique($evidence)),
            'fragments' => $fragments,
        );
    }

    /**
     * A class constant or static property is used only when exactly one ZIP
     * file defines that class and the member is a literal array.
     *
     * @param array<string, string> $files
     */
    private function classLiteralMember(array $files, $classRef, $member, $isProperty)
    {
        $source = $this->classSourceByShortName($classRef, $files);
        if ($source === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $member)) {
            return '';
        }
        if ($isProperty) {
            $pattern = '/\bstatic\s+\$' . preg_quote($member, '/') . '\s*=\s*(\[|array\s*\()/';
        } else {
            $pattern = '/\bconst\s+' . preg_quote($member, '/') . '\s*=\s*(\[|array\s*\()/';
        }
        if (!preg_match($pattern, $source, $hit, PREG_OFFSET_CAPTURE)) {
            return '';
        }
        $start = (int) $hit[1][1];
        if (!isset($source[$start])) {
            return '';
        }
        if ($source[$start] === '[') {
            return $this->balancedArray($source, $start);
        }
        return $this->balancedArrayCall($source, $start);
    }

    /**
     * @param array<int, string> $ancestorSources
     * @param array<string, string> $files
     * @return array|null
     */
    private function delegatedLiteral($property, $method, $classSource, array $ancestorSources, array $files)
    {
        $pattern = '/\$this\s*->\s*' . preg_quote($property, '/') . '\s*=\s*new\s+([\\\\A-Za-z_][\\\\A-Za-z0-9_]*)/';
        $sources = $ancestorSources;
        array_unshift($sources, $classSource);
        $classRef = '';
        foreach ($sources as $candidate) {
            if (preg_match($pattern, $candidate, $declaration)) {
                $classRef = $declaration[1];
                break;
            }
        }
        if ($classRef === '') {
            return null;
        }
        return $this->literalFromClassMethod($classRef, $method, $files);
    }

    /**
     * @param array<string, string> $files
     * @return array|null
     */
    private function literalFromClassMethod($classRef, $method, array $files)
    {
        $serviceSource = $this->classSourceByShortName($classRef, $files);
        if ($serviceSource === '') {
            // Class file may use an unusual path; fall back to a uniquely named
            // literal method anywhere in the ZIP (e.g. getMemberRoles()).
            return $this->uniqueLiteralMethodAcrossFiles($method, $files);
        }
        $body = $this->methodBody($serviceSource, $method);
        if ($body === '') {
            return $this->uniqueLiteralMethodAcrossFiles($method, $files);
        }
        $returned = $this->pureLiteralReturn($body, $serviceSource, $files, 0);
        if (is_array($returned)) {
            return $returned;
        }
        $preferred = $this->preferredLiteralFromMethodBody($body);
        if (is_array($preferred) && $preferred !== array()) {
            return $preferred;
        }
        $literals = $this->soleSetJsonLiterals($body, $serviceSource, $files);
        if (count($literals) === 1) {
            return $literals[0];
        }
        $shapes = $this->resultShapes($serviceSource, $method, $files, 0, array(), array());
        if (count($shapes) === 1 && is_array($shapes[0]) && $shapes[0] !== array()) {
            return $shapes[0];
        }

        return $this->uniqueLiteralMethodAcrossFiles($method, $files);
    }

    /**
     * When a service class is missing from the ZIP but exactly one uploaded file
     * defines the same method with a literal/preferred array return, use it.
     *
     * @param array<string, string> $files
     * @return array|null
     */
    private function uniqueLiteralMethodAcrossFiles($method, array $files)
    {
        $method = trim((string) $method);
        if ($method === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $method)) {
            return null;
        }
        $found = array();
        foreach ($files as $contents) {
            if (!is_string($contents) || $contents === '') {
                continue;
            }
            if (!preg_match('/\bfunction\s+' . preg_quote($method, '/') . '\s*\(/', $contents)) {
                continue;
            }
            $body = $this->methodBody($contents, $method);
            if ($body === '') {
                continue;
            }
            $returned = $this->pureLiteralReturn($body, $contents, $files, 0);
            if (!is_array($returned) || $returned === array()) {
                $returned = $this->preferredLiteralFromMethodBody($body);
            }
            if (!is_array($returned) || $returned === array()) {
                continue;
            }
            $json = json_encode($returned, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if (!is_string($json) || $json === '') {
                continue;
            }
            $found[$json] = $returned;
            if (count($found) > 1) {
                return null;
            }
        }

        return count($found) === 1 ? reset($found) : null;
    }

    /**
     * @param array<string, string> $files
     */
    private function classSourceByShortName($classRef, array $files)
    {
        $class = basename(str_replace('\\', '/', (string) $classRef));
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $class)) {
            return '';
        }
        $cacheKey = strtolower($class);
        if (array_key_exists($cacheKey, $this->classSourceCache)) {
            return $this->classSourceCache[$cacheKey];
        }

        // Indexed lookup — never rescan every ZIP file per call (was the HRMS timeout).
        $index = $this->controllerClassIndex($files);
        $candidates = isset($index[$cacheKey]) && is_array($index[$cacheKey])
            ? $index[$cacheKey]
            : array();
        $byBasename = array();
        $byDeclaration = array();
        foreach ($candidates as $path => $contents) {
            if (!is_string($contents) || $contents === '') {
                continue;
            }
            if (strcasecmp(basename(str_replace('\\', '/', (string) $path)), $class . '.php') === 0) {
                $byBasename[] = $contents;
            } else {
                $byDeclaration[] = $contents;
            }
        }
        $resolved = '';
        if (count($byBasename) === 1) {
            $resolved = $byBasename[0];
        } elseif (!$byBasename && count($byDeclaration) === 1) {
            $resolved = $byDeclaration[0];
        }
        $this->classSourceCache[$cacheKey] = $resolved;

        return $resolved;
    }

    /**
     * Accept a service return only when every return is the same literal array
     * or the same same-class literal helper. Mixed or variable returns are omitted.
     *
     * @param array<string, string> $files
     * @return array|null
     */
    private function pureLiteralReturn($methodBody, $classSource, array $files, $depth)
    {
        if ($depth > 2 || trim($methodBody) === '') {
            return null;
        }
        $tokens = array_values(array_filter(token_get_all('<?php ' . $methodBody), function ($token) {
            return !(is_array($token) && in_array($token[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT), true));
        }));
        $count = count($tokens);
        $found = null;
        $foundJson = null;
        for ($i = 0; $i < $count; $i++) {
            if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_RETURN) {
                continue;
            }
            $j = $i + 1;
            while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
                $j++;
            }
            if ($j >= $count) {
                return null;
            }
            $token = $tokens[$j];
            $value = null;
            if ($token === '[' || (is_array($token) && $token[0] === T_ARRAY)) {
                $slice = array_slice($tokens, $j);
                $index = 0;
                $value = $this->parseLiteralValue($slice, $index, 0);
                if (!is_array($value)) {
                    return null;
                }
                while (isset($slice[$index]) && is_array($slice[$index]) && $slice[$index][0] === T_WHITESPACE) {
                    $index++;
                }
                if (!isset($slice[$index]) || $slice[$index] !== ';') {
                    return null;
                }
            } elseif (is_array($token) && $token[0] === T_VARIABLE && $token[1] === '$this') {
                $value = $this->literalReturnDelegation($tokens, $j, $classSource, $files, $depth);
                if (!is_array($value)) {
                    return null;
                }
            } else {
                return null;
            }
            $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($json === false || ($foundJson !== null && $foundJson !== $json)) {
                return null;
            }
            $found = $value;
            $foundJson = $json;
        }
        return $found;
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, string> $files
     * @return array|null
     */
    private function literalReturnDelegation(array $tokens, $j, $classSource, array $files, $depth)
    {
        $count = count($tokens);
        $j++;
        while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        $operator = $j < $count ? $tokens[$j] : '';
        $isArrow = $operator === '->' || (is_array($operator) && defined('T_OBJECT_OPERATOR') && $operator[0] === T_OBJECT_OPERATOR);
        if (!$isArrow) {
            return null;
        }
        $j++;
        while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if ($j >= $count || !is_array($tokens[$j]) || $tokens[$j][0] !== T_STRING) {
            return null;
        }
        $name = $tokens[$j][1];
        if (in_array($name, array('request', 'response', 'input', 'validate'), true)) {
            return null;
        }
        $j++;
        while ($j < $count && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if ($j >= $count || $tokens[$j] !== '(') {
            return null;
        }
        $body = $this->methodBody($classSource, $name);
        if ($body === '') {
            return null;
        }
        return $this->pureLiteralReturn($body, $classSource, $files, $depth + 1);
    }

    /**
     * One literal setJSON structure across a service method and its same-class
     * helpers. More than one distinct structure is not guessed.
     *
     * @param array<string, string> $files
     * @return array<int, array>
     */
    private function soleSetJsonLiterals($methodBody, $classSource, array $files)
    {
        $bodies = array($methodBody);
        foreach ($this->helperResponseFragments($methodBody, $classSource, '', $files) as $helper) {
            $bodies[] = $helper['body'];
        }
        $unique = array();
        foreach ($bodies as $body) {
            if (!preg_match_all('/->\s*setJSON\s*\(/', $body, $matches, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            foreach (array_slice($matches[0], 0, 8) as $match) {
                $literal = $this->directSetJsonArray($body, (int) $match[1]);
                if (!is_array($literal)) {
                    return array();
                }
                $json = json_encode($literal, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                if ($json === false) {
                    return array();
                }
                $unique[$json] = $literal;
                if (count($unique) > 1) {
                    return array();
                }
            }
        }
        return array_values($unique);
    }

    /**
     * @return array|null
     */
    private function directSetJsonArray($methodBody, $offset)
    {
        $window = substr($methodBody, $offset, 300);
        if (preg_match('/->\s*setJSON\s*\(\s*\[/', $window)) {
            $start = strpos($methodBody, '[', $offset);
            return $start === false ? null : $this->literalPhpArray($this->balancedArray($methodBody, $start));
        }
        if (preg_match('/->\s*setJSON\s*\(\s*array\s*\(/', $window)) {
            $keyword = strpos($methodBody, 'array', $offset);
            return $keyword === false ? null : $this->literalPhpArray($this->balancedArrayCall($methodBody, $keyword));
        }
        return null;
    }

    /**
     * @param array<string, string> $files
     * @return array{body: string, found: bool, source: string}
     */
    private function resolveMethodBody($source, $function, array $files, $depth)
    {
        $missing = array('body' => '', 'found' => false, 'source' => '');
        if ($source === '' || $function === '') {
            return $missing;
        }
        $visibility = $this->methodVisibility($source, $function);
        if ($visibility === 'public') {
            $body = $this->methodBody($source, $function);
            if ($body !== '') {
                return array('body' => $body, 'found' => true, 'source' => $source);
            }
        } elseif ($visibility === 'protected' || $visibility === 'private') {
            return $missing;
        }
        if ($depth >= 4) {
            return $missing;
        }
        if (!preg_match('/\bclass\s+[A-Za-z_][A-Za-z0-9_]*\s+extends\s+\\\\?([A-Za-z_][A-Za-z0-9_\\\\]*)/', $source, $m)) {
            return $missing;
        }
        $parent = ltrim($m[1], '\\');
        $match = $this->matchController($parent, $files);
        if ($match['status'] !== 'one') {
            return $missing;
        }
        return $this->resolveMethodBody($match['source'], $function, $files, $depth + 1);
    }

    private function methodVisibility($source, $function)
    {
        if (!preg_match('/function\s+' . preg_quote($function, '/') . '\s*\(/i', $source, $hit, PREG_OFFSET_CAPTURE)) {
            return '';
        }
        $start = max(0, (int) $hit[0][1] - 30);
        $before = substr($source, $start, (int) $hit[0][1] - $start);
        if (preg_match('/\bprivate\b/i', $before)) {
            return 'private';
        }
        if (preg_match('/\bprotected\b/i', $before)) {
            return 'protected';
        }
        return 'public';
    }

    /**
     * Decide whether a parsed route is safe to import.
     * Page, login and view routes stay out of the catalogue.
     *
     * @return array{disposition: string, reason: string, root: string, token: string, path: string, method: string}
     */
    public function classifyEndpoint(array $entry)
    {
        $path = (string) ($entry['path'] ?? '');
        $method = strtoupper((string) ($entry['http_method'] ?? ''));
        $class = (string) ($entry['controller_class'] ?? '');
        $base = array('root' => '', 'token' => '', 'path' => $path, 'method' => $method);
        if (!in_array($method, array('GET', 'POST', 'PUT', 'PATCH', 'DELETE'), true)) {
            return array_merge($base, array(
                'disposition' => 'unsupported',
                'reason' => 'Unsupported HTTP method.',
            ));
        }
        if (empty($entry['publish_ready'])) {
            $reason = trim((string) ($entry['reject_reason'] ?? ''));
            if ($reason === '') {
                $reason = 'Controller or method could not be verified from the ZIP.';
            }
            return array_merge($base, array('disposition' => 'unresolved', 'reason' => $reason));
        }
        $identity = $this->apiIdentity($path, $class);
        if (!$identity['api']) {
            return array_merge($base, array(
                'disposition' => 'excluded_page',
                'reason' => 'Ordinary page, view, login, or non-API route excluded.',
            ));
        }
        return array(
            'disposition' => 'import',
            'reason' => '',
            'root' => $identity['root'],
            'token' => $identity['token'],
            'path' => $path,
            'method' => $method,
        );
    }

    /**
     * Structural API root already stored for a software. Not used to accept
     * a newly discovered route by itself.
     */
    public function knownApiRoot($path)
    {
        $identity = $this->apiIdentity($path, 'Api\\StoredApiController');
        return $identity['api'] ? $identity['root'] : '';
    }

    public function tokenMatches($token, array $labels)
    {
        $tokenNorm = $this->normaliseToken($token);
        if ($tokenNorm === '') {
            return false;
        }
        foreach ($labels as $label) {
            $labelNorm = $this->normaliseToken($label);
            if ($labelNorm !== '' && $labelNorm === $tokenNorm) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<int, string> $labels
     * @param array<string, bool> $allowedRoots
     * @return array{entries: array<string, array>, summary: array}
     */
    public function selectForImport(array $discovery, array $labels, array $allowedRoots, $mode)
    {
        $summary = array(
            'excluded_pages' => 0,
            'unresolved' => 0,
            'ownership_mismatch' => 0,
            'unsupported' => 0,
            'needs_attention' => 0,
            'errors' => array(),
        );
        foreach ((array) ($discovery['rejections'] ?? array()) as $rejection) {
            $summary['unsupported']++;
            $summary['needs_attention']++;
            $summary['errors'][] = (string) $rejection;
        }
        $entries = array();
        foreach ((array) ($discovery['endpoints'] ?? array()) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $decision = $this->classifyEndpoint($entry);
            $line = $this->describeEntry($entry, $decision['reason']);
            if ($decision['disposition'] === 'excluded_page') {
                $summary['excluded_pages']++;
                $summary['errors'][] = $line;
                continue;
            }
            if ($decision['disposition'] === 'unsupported') {
                $summary['unsupported']++;
                $summary['needs_attention']++;
                $summary['errors'][] = $line;
                continue;
            }
            if ($decision['disposition'] !== 'import') {
                $summary['unresolved']++;
                $summary['needs_attention']++;
                $summary['errors'][] = $line;
                continue;
            }
            $owned = $this->tokenMatches($decision['token'], $labels);
            if (!$owned && $mode === 'module' && isset($allowedRoots[$decision['root']])) {
                $owned = true;
            }
            if (!$owned) {
                $summary['ownership_mismatch']++;
                $summary['needs_attention']++;
                $summary['errors'][] = $line . ': Route does not belong to the selected software.';
                continue;
            }
            $entry['path'] = $decision['path'];
            $entry['_root'] = $decision['root'];
            $entries[$decision['method'] . ' ' . strtolower($decision['path'])] = $entry;
        }
        return array('entries' => $entries, 'summary' => $summary);
    }

    private function describeEntry(array $entry, $reason)
    {
        $file = basename(str_replace('\\', '/', (string) ($entry['source_route'] ?? '')));
        $line = $file . ': ' . strtoupper((string) ($entry['http_method'] ?? '')) . ' ' . (string) ($entry['path'] ?? '');
        $target = trim((string) ($entry['controller_target'] ?? ''));
        if ($target !== '') {
            $line .= ' -> ' . $target;
        }
        $reason = trim((string) $reason);
        if ($reason !== '') {
            $line .= ': ' . $reason;
        }
        return $line;
    }

    /**
     * @return array{api: bool, root: string, token: string}
     */
    private function apiIdentity($path, $class)
    {
        $path = strtolower(trim((string) $path));
        $none = array('api' => false, 'root' => '', 'token' => '');
        if (preg_match('#^/api/v[0-9]+/([a-z0-9][a-z0-9_-]*)(?:/|$)#', $path, $m)) {
            $parts = explode('/', trim($path, '/'));
            if (count($parts) < 3) {
                return $none;
            }
            return array(
                'api' => true,
                'token' => $m[1],
                'root' => '/' . $parts[0] . '/' . $parts[1] . '/' . $parts[2],
            );
        }
        if (preg_match('#^/([a-z0-9][a-z0-9_-]*)/api(?:/|$)#', $path, $m) &&
            $this->controllerLooksLikeApi($class)) {
            return array(
                'api' => true,
                'token' => $m[1],
                'root' => '/' . $m[1] . '/api',
            );
        }
        return $none;
    }

    private function controllerLooksLikeApi($class)
    {
        $class = trim(str_replace('/', '\\', (string) $class), '\\');
        if ($class === '') {
            return false;
        }
        if (preg_match('/ApiController$/i', $class)) {
            return true;
        }
        return preg_match('/(^|\\\\)Api(\\\\|$)/', $class) === 1;
    }

    private function normaliseToken($value)
    {
        return preg_replace('/[^a-z0-9]+/', '', strtolower(trim((string) $value)));
    }

    /**
     * jsonData()/jsonFail() calls whose status and JSON fields are both
     * present in source. Unknown service rows are omitted rather than replaced
     * with an empty list.
     *
     * @param array<string, string> $files
     * @return array<int, array>
     */
    private function jsonHelperExamples($methodBody, $classSource, array $files)
    {
        $examples = array();
        $tokens = $this->shapeTokens($methodBody);
        $count = count($tokens);
        $locals = array();
        for ($i = 0; $i < $count; $i++) {
            if ($this->isToken($tokens[$i], T_VARIABLE) && isset($tokens[$i + 1]) && $tokens[$i + 1] === '=' && $tokens[$i][1] !== '$this') {
                $name = substr($tokens[$i][1], 1);
                $end = $this->expressionEnd($tokens, $i + 2, $count);
                $parsed = $this->resolveExpr($tokens, $i + 2, $end, $locals, $classSource, $files, 0, array(), true);
                if ($parsed['known']) {
                    $locals[$name] = $this->keepRicherList($locals, $name, $parsed['value']);
                } else {
                    $constructed = $this->constructedClassName($tokens, $i + 2, $end);
                    if ($constructed !== '') {
                        $locals[$name] = array('__constructed' => $constructed);
                    }
                }
                $i = max($i, $end - 1);
                continue;
            }
            if ($this->isToken($tokens[$i], T_VARIABLE) && isset($tokens[$i + 1], $tokens[$i + 2], $tokens[$i + 3]) &&
                $tokens[$i + 1] === '[' && $tokens[$i + 2] === ']' && $tokens[$i + 3] === '=') {
                $name = substr($tokens[$i][1], 1);
                $end = $this->expressionEnd($tokens, $i + 4, $count);
                $parsed = $this->resolveExpr($tokens, $i + 4, $end, $locals, $classSource, $files, 0, array(), true);
                if ($parsed['known'] && is_array($parsed['value']) && !isset($parsed['value']['__constructed'])) {
                    $locals[$name] = array($parsed['value']);
                } else {
                    unset($locals[$name]);
                }
                $i = max($i, $end - 1);
                continue;
            }
            if (!$this->isToken($tokens[$i], T_STRING) || !isset($tokens[$i + 1]) || $tokens[$i + 1] !== '(') {
                continue;
            }
            $helper = strtolower($tokens[$i][1]);
            if ($helper !== 'jsondata' && $helper !== 'jsonfail' && $helper !== 'fail') {
                continue;
            }
            if ($i < 2 || !$this->isToken($tokens[$i - 2], T_VARIABLE) || $tokens[$i - 2][1] !== '$this' || !$this->isObjectOperator($tokens[$i - 1])) {
                continue;
            }
            $args = $this->splitArguments($tokens, $i + 1);
            if ($helper === 'jsondata') {
                $example = $this->jsonDataExample($args, $locals, $classSource, $files);
            } elseif ($helper === 'fail') {
                $example = $this->failHelperExamples($args, $classSource, $files);
            } else {
                $example = $this->jsonFailExamples($args, $classSource, $files);
            }
            if (($helper === 'jsonfail' || $helper === 'fail') && is_array($example) && isset($example[0]) && is_array($example[0])) {
                foreach ($example as $row) {
                    $examples[] = $row;
                }
            } elseif (is_array($example) && isset($example['status_code'])) {
                $examples[] = $example;
            }
        }
        return $examples;
    }

    /**
     * @param array<int, array> $args
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @return array<string, mixed>|null
     */
    private function jsonDataExample(array $args, array $locals, $classSource, array $files)
    {
        if (!isset($args[0])) {
            return null;
        }
        $data = $this->resolveExpr($args[0], 0, count($args[0]), $locals, $classSource, $files, 0, array(), true);
        if (!$data['known'] || !is_array($data['value']) || isset($data['value']['__constructed']) || $data['value'] === array()) {
            return null;
        }
        $status = null;
        if (isset($args[1])) {
            $parsedStatus = $this->literalFallback($args[1], 0, count($args[1]), array());
            if ($parsedStatus['known'] && is_int($parsedStatus['value'])) {
                $status = $parsedStatus['value'];
            }
        } else {
            $default = $this->helperParameterDefault($classSource, $files, 'jsonData', 1);
            if (is_int($default)) {
                $status = $default;
            }
        }
        if ($status < 100 || $status > 599) {
            return null;
        }
        $json = json_encode(
            array('success' => true, 'data' => $data['value']),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($json === false) {
            return null;
        }
        return array('status_code' => $status, 'example_json' => $json);
    }

    /**
     * @param array<int, array> $args
     * @param array<string, string> $files
     * @return array<int, array>
     */
    private function jsonFailExamples(array $args, $classSource, array $files)
    {
        if (!isset($args[0])) {
            return array();
        }
        $messages = $this->scalarBranches($args[0]);
        $statuses = isset($args[1]) ? $this->scalarBranches($args[1]) : array();
        if (!$statuses) {
            $default = $this->helperParameterDefault($classSource, $files, 'jsonFail', 1);
            if (is_int($default)) {
                $statuses = array($default);
            }
        }
        if (!$messages || !$statuses || count($messages) !== count($statuses)) {
            return array();
        }
        $errors = array();
        if (isset($args[2])) {
            $parsedErrors = $this->resolveExpr($args[2], 0, count($args[2]), array(), $classSource, $files, 0, array(), true);
            if (!$parsedErrors['known'] || !is_array($parsedErrors['value'])) {
                return array();
            }
            $errors = $parsedErrors['value'];
        } else {
            $defaultErrors = $this->helperParameterDefault($classSource, $files, 'jsonFail', 2);
            if (!is_array($defaultErrors)) {
                return array();
            }
            $errors = $defaultErrors;
        }
        $rows = array();
        $count = count($messages);
        for ($i = 0; $i < $count; $i++) {
            if (!is_string($messages[$i]) || !is_int($statuses[$i])) {
                continue;
            }
            if ($statuses[$i] < 100 || $statuses[$i] > 599) {
                continue;
            }
            $json = json_encode(
                array(
                    'success' => false,
                    'message' => $messages[$i],
                    'errors' => $errors,
                ),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
            if ($json !== false) {
                $rows[] = array('status_code' => $statuses[$i], 'example_json' => $json);
            }
        }
        return $rows;
    }

    /**
     * Same-class fail($message, $status) whose helper body is a fixed
     * success/message envelope and whose call passes literal text and status.
     *
     * @param array<int, array> $args
     * @return array<int, array>
     */
    private function failHelperExamples(array $args, $classSource, array $files)
    {
        $body = '';
        foreach ($this->ancestorSources($classSource, $files) as $candidate) {
            $body = $this->methodBody($candidate, 'fail');
            if ($body !== '') {
                break;
            }
        }
        if ($body === '' || strpos($body, "'success'") === false || strpos($body, 'false') === false || strpos($body, "'message'") === false) {
            return array();
        }
        if (!isset($args[0], $args[1])) {
            return array();
        }
        $messages = $this->scalarBranches($args[0]);
        $statuses = $this->scalarBranches($args[1]);
        if (!$messages || !$statuses || count($messages) !== count($statuses)) {
            return array();
        }
        $rows = array();
        $count = count($messages);
        for ($i = 0; $i < $count; $i++) {
            if (!is_string($messages[$i]) || !is_int($statuses[$i]) || $statuses[$i] < 100 || $statuses[$i] > 599) {
                continue;
            }
            $json = json_encode(
                array('success' => false, 'message' => $messages[$i]),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
            if ($json !== false) {
                $rows[] = array('status_code' => $statuses[$i], 'example_json' => $json);
            }
        }
        return $rows;
    }

    /**
     * @param array<string, string> $files
     * @return mixed
     */
    private function helperParameterDefault($classSource, array $files, $method, $position)
    {
        $sources = $this->ancestorSources($classSource, $files);
        foreach ($sources as $candidate) {
            $parameters = $this->methodParameters($candidate, $method);
            if (isset($parameters[$position]) && !empty($parameters[$position]['has_default'])) {
                return $parameters[$position]['default'];
            }
            if ($this->signatureDefaultsToEmptyArray($candidate, $method, $position)) {
                return array();
            }
        }
        return null;
    }

    /**
     * @param string $source
     */
    private function signatureDefaultsToEmptyArray($source, $method, $position)
    {
        $list = $this->parameterSignature($source, $method);
        if ($list === null) {
            return false;
        }
        $parts = $this->splitSignatureList($list);
        if (!isset($parts[$position])) {
            return false;
        }
        return preg_match('/=\s*(?:array\s*\(\s*\)|\[\s*\])\s*$/', trim($parts[$position])) === 1;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array<int, mixed>
     */
    private function scalarBranches(array $tokens)
    {
        $start = 0;
        $end = count($tokens);
        while ($start < $end && $this->isToken($tokens[$start], T_WHITESPACE)) {
            $start++;
        }
        $question = -1;
        $colon = -1;
        $paren = 0;
        $brack = 0;
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i] === '(') {
                $paren++;
            } elseif ($tokens[$i] === ')') {
                $paren--;
            } elseif ($tokens[$i] === '[') {
                $brack++;
            } elseif ($tokens[$i] === ']') {
                $brack--;
            } elseif ($tokens[$i] === '?' && $paren === 0 && $brack === 0) {
                $question = $i;
            } elseif ($tokens[$i] === ':' && $paren === 0 && $brack === 0) {
                $colon = $i;
            }
        }
        if ($question >= 0 && $colon > $question) {
            $trueSide = array_slice($tokens, $question + 1, $colon - $question - 1);
            $elseSide = array_slice($tokens, $colon + 1);
            return array_merge($this->scalarBranches($trueSide), $this->scalarBranches($elseSide));
        }
        $fallback = $this->literalFallback($tokens, 0, count($tokens), array());
        if (!$fallback['known']) {
            return array();
        }
        if (is_string($fallback['value']) || is_int($fallback['value']) || is_bool($fallback['value']) || $fallback['value'] === null) {
            return array($fallback['value']);
        }
        return array();
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array{true: int, colon: int}|null
     */
    private function emptyArrayElseTernary(array $tokens, $start, $end)
    {
        $question = -1;
        $colon = -1;
        $paren = 0;
        $brack = 0;
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i] === '(') {
                $paren++;
            } elseif ($tokens[$i] === ')') {
                $paren--;
            } elseif ($tokens[$i] === '[') {
                $brack++;
            } elseif ($tokens[$i] === ']') {
                $brack--;
            } elseif ($tokens[$i] === '?' && $paren === 0 && $brack === 0) {
                $question = $i;
            } elseif ($tokens[$i] === ':' && $paren === 0 && $brack === 0) {
                $colon = $i;
            }
        }
        if ($question < 0 || $colon <= $question || !$this->isEmptyArrayTokens($tokens, $colon + 1, $end)) {
            return null;
        }
        return array('true' => $question + 1, 'colon' => $colon);
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array{true: int, colon: int}|null
     */
    /**
     * Ordering comparisons are not treated as a proven else branch.
     *
     * @param array<int, mixed> $tokens
     */
    private function conditionHasOrdering(array $tokens, $start, $end)
    {
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i] === '>' || $tokens[$i] === '<') {
                return true;
            }
            if ($this->isToken($tokens[$i], T_IS_GREATER_OR_EQUAL) || $this->isToken($tokens[$i], T_IS_SMALLER_OR_EQUAL)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array{true: int, colon: int}|null
     */
    private function ternaryBounds(array $tokens, $start, $end)
    {
        $question = -1;
        $colon = -1;
        $paren = 0;
        $brack = 0;
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i] === '(') {
                $paren++;
            } elseif ($tokens[$i] === ')') {
                $paren--;
            } elseif ($tokens[$i] === '[') {
                $brack++;
            } elseif ($tokens[$i] === ']') {
                $brack--;
            } elseif ($tokens[$i] === '?' && $paren === 0 && $brack === 0) {
                $question = $i;
            } elseif ($tokens[$i] === ':' && $paren === 0 && $brack === 0) {
                $colon = $i;
            }
        }
        if ($question < 0 || $colon <= $question) {
            return null;
        }
        return array('true' => $question + 1, 'colon' => $colon);
    }

    /**
     * @param array<int, mixed> $tokens
     */
    private function isEmptyArrayTokens(array $tokens, $start, $end)
    {
        $significant = array();
        for ($i = $start; $i < $end; $i++) {
            if (!$this->isToken($tokens[$i], T_WHITESPACE)) {
                $significant[] = $tokens[$i];
            }
        }
        if (count($significant) === 2 && $significant[0] === '[' && $significant[1] === ']') {
            return true;
        }
        return count($significant) === 3
            && $this->isToken($significant[0], T_ARRAY)
            && $significant[1] === '('
            && $significant[2] === ')';
    }

    /**
     * @param mixed $value
     */
    private function isEmptyArrayValue($value)
    {
        return is_array($value) && $value === array();
    }

    /**
     * @param array<int, mixed> $tokens
     */
    private function constructedClassName(array $tokens, $start, $end)
    {
        while ($start < $end && $this->isToken($tokens[$start], T_WHITESPACE)) {
            $start++;
        }
        if ($start >= $end || !$this->isToken($tokens[$start], T_NEW)) {
            return '';
        }
        $start++;
        $parts = array();
        while ($start < $end) {
            if ($this->isToken($tokens[$start], T_WHITESPACE) || $this->isToken($tokens[$start], T_NS_SEPARATOR) || $tokens[$start] === '\\') {
                $start++;
                continue;
            }
            if (!$this->isToken($tokens[$start], T_STRING)) {
                break;
            }
            $parts[] = $tokens[$start][1];
            $start++;
        }
        if (!$parts) {
            return '';
        }
        return (string) $parts[count($parts) - 1];
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @return array{class: string, method: string, width: int}|null
     */
    private function localCallAt(array $tokens, $index, array $locals)
    {
        if (!isset($tokens[$index]) || !$this->isToken($tokens[$index], T_VARIABLE)) {
            return null;
        }
        $name = substr($tokens[$index][1], 1);
        if (!isset($locals[$name]) || !is_array($locals[$name]) || !isset($locals[$name]['__constructed'])) {
            return null;
        }
        if (!isset($tokens[$index + 1], $tokens[$index + 2], $tokens[$index + 3])) {
            return null;
        }
        if (!$this->isObjectOperator($tokens[$index + 1]) || !$this->isToken($tokens[$index + 2], T_STRING) || $tokens[$index + 3] !== '(') {
            return null;
        }
        $close = $this->matchingCloser($tokens, $index + 3, '(', ')');
        if ($close < 0) {
            return null;
        }
        return array(
            'class' => (string) $locals[$name]['__constructed'],
            'method' => $tokens[$index + 2][1],
            'width' => $close - $index + 1,
        );
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @return array{known: bool, value: mixed}|null
     */
    private function localIndexAt(array $tokens, $start, $end, array $locals)
    {
        if (!isset($tokens[$start]) || !$this->isToken($tokens[$start], T_VARIABLE) || !isset($tokens[$start + 1]) || $tokens[$start + 1] !== '[') {
            return null;
        }
        $close = $this->matchingCloser($tokens, $start + 1, '[', ']');
        if ($close < 0 || $close + 1 !== $end) {
            return null;
        }
        $key = $this->literalKey($tokens, $start + 2, $close);
        if (!$key['known'] && $close === $start + 3 && $this->isToken($tokens[$start + 2], T_VARIABLE)) {
            $keyName = substr($tokens[$start + 2][1], 1);
            if (array_key_exists($keyName, $locals) && (is_string($locals[$keyName]) || is_int($locals[$keyName]))) {
                $key = array('known' => true, 'value' => $locals[$keyName]);
            }
        }
        $name = substr($tokens[$start][1], 1);
        if (!$key['known'] || !isset($locals[$name]) || !is_array($locals[$name]) || isset($locals[$name]['__constructed'])) {
            return null;
        }
        if ($this->shapeIsList($locals[$name]) || !array_key_exists($key['value'], $locals[$name])) {
            return array('known' => false, 'value' => null);
        }
        return array('known' => true, 'value' => $locals[$name][$key['value']]);
    }

    /**
     * When a helper returns both error and success finish envelopes, prefer
     * the single richest success shape for response examples.
     *
     * @param array<int, mixed> $shapes
     * @return array|null
     */
    private function preferSuccessFinishShape(array $shapes)
    {
        $success = array();
        foreach ($shapes as $shape) {
            if (!is_array($shape) || isset($shape['__constructed'])) {
                continue;
            }
            if (array_key_exists('success', $shape) && $shape['success'] === true
                && array_key_exists('http', $shape) && is_int($shape['http'])
                && (int) $shape['http'] >= 200 && (int) $shape['http'] < 300
            ) {
                $success[] = $shape;
            }
        }
        if (count($success) === 1) {
            return $success[0];
        }
        if (count($success) > 1) {
            $best = $success[0];
            $bestScore = $this->shapeKeyCount($best);
            foreach ($success as $candidate) {
                $score = $this->shapeKeyCount($candidate);
                if ($score > $bestScore) {
                    $best = $candidate;
                    $bestScore = $score;
                }
            }
            return $best;
        }

        return null;
    }

    /**
     * @param mixed $shape
     */
    private function shapeKeyCount($shape)
    {
        if (!is_array($shape)) {
            return 0;
        }
        $count = 0;
        foreach ($shape as $key => $value) {
            if (is_string($key)) {
                $count++;
            }
            if (is_array($value)) {
                $count += $this->shapeKeyCount($value);
            }
        }

        return $count;
    }

    /**
     * @param array<int, array> $shapes
     * @return array|null
     */
    private function mergeResultShapes(array $shapes)
    {
        $objects = array();
        foreach ($shapes as $shape) {
            if (!is_array($shape) || isset($shape['__constructed']) || $this->shapeIsList($shape)) {
                continue;
            }
            $objects[] = $shape;
        }
        if (!$objects) {
            return null;
        }
        $keys = array();
        foreach ($objects as $shape) {
            foreach ($shape as $key => $unused) {
                if (is_string($key)) {
                    $keys[$key] = true;
                }
            }
        }
        $merged = array();
        foreach (array_keys($keys) as $key) {
            $values = array();
            foreach ($objects as $shape) {
                if (array_key_exists($key, $shape)) {
                    $values[] = $shape[$key];
                }
            }
            $picked = $this->pickMergedValue($values, count($values) === count($objects));
            if ($picked['keep']) {
                $merged[$key] = $picked['value'];
            }
        }
        return $merged === array() ? null : $merged;
    }

    /**
     * @param array<int, mixed> $values
     * @return array{keep: bool, value: mixed}
     */
    private function pickMergedValue(array $values, $inEvery)
    {
        $bestList = null;
        $bestScore = -1;
        $scalars = array();
        $objects = array();
        $emptyOnly = true;
        foreach ($values as $value) {
            if (is_array($value) && $this->shapeIsList($value) && isset($value[0]) && is_array($value[0])) {
                $score = count($value[0]);
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestList = $value;
                }
                $emptyOnly = false;
                continue;
            }
            if (is_array($value) && !$this->shapeIsList($value) && $value !== array()) {
                $objects[] = $value;
                $emptyOnly = false;
                continue;
            }
            if (!is_array($value)) {
                $scalars[] = $value;
                $emptyOnly = false;
            }
        }
        if (is_array($bestList)) {
            return array('keep' => true, 'value' => $bestList);
        }
        if ($objects) {
            $merged = $this->mergeResultShapes($objects);
            if (is_array($merged)) {
                return array('keep' => true, 'value' => $merged);
            }
        }
        if ($scalars) {
            return array('keep' => true, 'value' => $scalars[0]);
        }
        if ($emptyOnly && $inEvery) {
            return array('keep' => true, 'value' => array());
        }
        return array('keep' => false, 'value' => null);
    }

    /**
     * An empty array assigned later must not erase an element schema already seen.
     *
     * @param array<string, mixed> $locals
     * @param mixed $value
     * @return mixed
     */
    private function keepRicherList(array $locals, $name, $value)
    {
        if (
            is_array($value)
            && $value === array()
            && isset($locals[$name])
            && is_array($locals[$name])
            && $locals[$name] !== array()
            && !isset($locals[$name]['__constructed'])
        ) {
            return $locals[$name];
        }
        return $value;
    }

    /**
     * @param array<mixed> $value
     */
    private function shapeIsList(array $value)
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
     * Payload arrays passed through ok(), respond(function () {...}), or
     * setJSON() with no written status. HTTP 200 is used only when the helper
     * calls setJSON without setStatusCode and a Response class in the supplied
     * sources declares that default. Disagreeing returns are intersected.
     *
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @return array<int, array>
     */
    private function payloadEnvelopeExamples($methodBody, $classSource, array $files, $depth = 0, array $locals = array())
    {
        if ($depth > 2 || $methodBody === '' || $this->liteAnalysis || $this->analysisBudgetExceeded()) {
            return array();
        }
        $examples = array();
        $tokens = $this->shapeTokens($methodBody);
        $count = count($tokens);
        $setJsonOrdinal = 0;
        for ($i = 0; $i < $count; $i++) {
            $setJson = $this->responseSetJsonAt($tokens, $i);
            if ($setJson !== null) {
                foreach ($this->setJsonPayloadExamples($methodBody, $setJsonOrdinal, $setJson['args'], $locals, $classSource, $files, $depth) as $example) {
                    $examples[] = $example;
                }
                $setJsonOrdinal++;
                $i = max($i, $setJson['close']);
                continue;
            }
            $call = $this->methodCallAt($tokens, $i);
            if ($call === null) {
                continue;
            }
            $name = strtolower($call['method']);
            if ($name === 'ok' && isset($call['args'][0])) {
                $payload = $this->expressionPayload($call['args'][0], $locals, $classSource, $files, $depth, array());
                $example = $payload['known'] ? $this->okEnvelope($payload['value'], $classSource, $files) : null;
                if (is_array($example)) {
                    if (!empty($payload['partial'])) {
                        $example['partial'] = true;
                    }
                    $examples[] = $example;
                }
                $i += max(0, (int) $call['width'] - 1);
                continue;
            }
            if ($name === 'respond' && isset($call['args'][0])) {
                foreach ($this->respondClosureExamples($call['args'][0], $classSource, $files, $depth, $locals) as $example) {
                    $examples[] = $example;
                }
                $i += max(0, (int) $call['width'] - 1);
                continue;
            }
            // CodeIgniter 4 ResourceController helpers.
            if (
                ($name === 'respondcreated' || $name === 'responddeleted' || $name === 'respondupdated')
                && isset($call['args'][0])
            ) {
                $payload = $this->expressionPayload($call['args'][0], $locals, $classSource, $files, $depth, array());
                if ($payload['known'] && is_array($payload['value'])) {
                    $code = $name === 'respondcreated' ? 201 : 200;
                    $json = json_encode($payload['value'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                    if (is_string($json) && $json !== '') {
                        $example = array(
                            'status_code' => $code,
                            'example_json' => $json,
                            'partial' => !empty($payload['partial']),
                            'contract_source' => APIGuideResponseContractBuilder::SOURCE_PHP,
                        );
                        $examples[] = $example;
                    }
                }
                $i += max(0, (int) $call['width'] - 1);
            }
        }
        if ($examples || $depth >= 2) {
            return $this->markCaughtPayloads($methodBody, $examples);
        }
        $wrappers = array();
        for ($i = 0; $i < $count; $i++) {
            $call = $this->methodCallAt($tokens, $i);
            if ($call === null) {
                continue;
            }
            $name = strtolower($call['method']);
            if ($name === 'ok' || $name === 'respond' || $name === 'fail') {
                continue;
            }
            $wrappers[] = $call;
            $i += max(0, (int) $call['width'] - 1);
        }
        if (count($wrappers) !== 1) {
            return array();
        }
        $wrapper = $wrappers[0];
        $targetSource = $this->sourceContainingMethod($classSource, $wrapper['method'], $files);
        if ($targetSource === '') {
            return array();
        }
        $targetBody = $this->methodBody($targetSource, $wrapper['method']);
        if ($targetBody === '' || !preg_match(
            '/->\s*(?:ok|respond|respondCreated|respondDeleted|respondUpdated|finish)\s*\(|->\s*setJSON\s*\(/i',
            $targetBody
        )) {
            return array();
        }
        $bound = array();
        $params = $this->methodParameters($targetSource, $wrapper['method']);
        foreach ($wrapper['args'] as $position => $slice) {
            if (!isset($params[$position])) {
                continue;
            }
            $parsed = $this->resolveExpr($slice, 0, count($slice), $locals, $classSource, $files, $depth, array());
            if ($parsed['known']) {
                $bound[$params[$position]['name']] = $parsed['value'];
            }
        }
        return $this->payloadEnvelopeExamples($targetBody, $targetSource, $files, $depth + 1, $bound);
    }

    /**
     * @param array<int, array> $examples
     * @return array<int, array>
     */
    private function markCaughtPayloads($methodBody, array $examples)
    {
        if (stripos($methodBody, 'catch') === false) {
            return $examples;
        }
        $hasError = false;
        foreach ($examples as $example) {
            if ((int) ($example['status_code'] ?? 0) >= 400) {
                $hasError = true;
                break;
            }
        }
        if ($hasError) {
            return $examples;
        }
        foreach ($examples as $index => $example) {
            $examples[$index]['partial'] = true;
        }
        return $examples;
    }

    /**
     * @param array<int, array> $argSlices
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @return array<int, array>
     */
    private function setJsonPayloadExamples($methodBody, $ordinal, array $argSlices, array $locals, $classSource, array $files, $depth)
    {
        if (!isset($argSlices[0])) {
            return array();
        }
        $payload = $this->expressionPayload($argSlices[0], $locals, $classSource, $files, $depth, array());
        if (!$payload['known'] || !is_array($payload['value'])) {
            return array();
        }
        $sourceKeys = $this->topLevelArrayKeys($argSlices[0], 0, count($argSlices[0]));
        if (in_array('data', $sourceKeys, true) && !array_key_exists('data', $payload['value'])) {
            return array();
        }
        $offset = $this->setJsonOffset($methodBody, $ordinal);
        if ($offset < 0) {
            return array();
        }
        $literalStatus = $this->statusBeforeSetJson($methodBody, $offset);
        $statusArgs = $this->statusArgumentsBeforeSetJson($methodBody, $offset);
        $messageTokens = $this->arrayValueTokens($argSlices[0], 'message');
        $statusBranches = $statusArgs === null ? array() : $this->scalarBranches($statusArgs);
        $messageBranches = $messageTokens === null ? array() : $this->scalarBranches($messageTokens);
        $rows = array();
        if (count($statusBranches) > 1 && count($statusBranches) === count($messageBranches)) {
            foreach ($statusBranches as $index => $code) {
                if (!is_int($code) || $code < 100 || $code > 599) {
                    continue;
                }
                $body = $payload['value'];
                $body['message'] = $messageBranches[$index];
                $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                if ($json !== false) {
                    $rows[] = array('status_code' => $code, 'example_json' => $json, 'partial' => false);
                }
            }
            return $rows;
        }
        if ($literalStatus >= 100 && $literalStatus <= 599) {
            $code = $literalStatus;
        } elseif ($statusArgs === null) {
            $code = $this->frameworkDefaultStatus($files);
        } else {
            $code = 0;
        }
        if ($code < 100 || $code > 599) {
            return array();
        }
        $json = json_encode($payload['value'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return array();
        }
        return array(array(
            'status_code' => $code,
            'example_json' => $json,
            'partial' => !empty($payload['partial']),
        ));
    }

    /**
     * @param array<int, mixed> $argTokens
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @return array<int, array>
     */
    private function respondClosureExamples(array $argTokens, $classSource, array $files, $depth, array $locals)
    {
        $body = $this->closureBodyTokens($argTokens);
        if (!$body) {
            return array();
        }
        $respondSource = $this->sourceContainingMethod($classSource, 'respond', $files);
        $respondBody = $respondSource === '' ? '' : $this->methodBody($respondSource, 'respond');
        $wrapsWithOk = $respondBody !== '' && preg_match('/return\s+\$this\s*->\s*ok\s*\(\s*\$[A-Za-z_]/', $respondBody) === 1;
        $examples = array();
        $payloads = array();
        $unresolved = false;
        $count = count($body);
        for ($i = 0; $i < $count; $i++) {
            if (!$this->isToken($body[$i], T_RETURN)) {
                continue;
            }
            $end = $this->expressionEnd($body, $i + 1, $count);
            $call = $this->methodCallAt($body, $i + 1);
            if ($call !== null && strtolower($call['method']) === 'ok' && isset($call['args'][0])) {
                $payload = $this->expressionPayload($call['args'][0], $locals, $classSource, $files, $depth, array());
                $example = $payload['known'] ? $this->okEnvelope($payload['value'], $classSource, $files) : null;
                if (is_array($example)) {
                    if (!empty($payload['partial'])) {
                        $example['partial'] = true;
                    }
                    $examples[] = $example;
                } else {
                    $unresolved = true;
                }
            } elseif ($call !== null && strtolower($call['method']) === 'fail') {
                $unresolved = true;
            } else {
                $slice = array_slice($body, $i + 1, $end - ($i + 1));
                $payload = $this->expressionPayload($slice, $locals, $classSource, $files, $depth, array());
                if ($payload['known'] && is_array($payload['value'])) {
                    $payloads[] = $payload;
                } else {
                    $unresolved = true;
                }
            }
            $i = max($i, $end - 1);
        }
        if ($unresolved || !$wrapsWithOk || !$payloads) {
            return $examples;
        }
        $shapes = array();
        $partial = count($payloads) > 1;
        foreach ($payloads as $payload) {
            $shapes[] = $payload['value'];
            if (!empty($payload['partial'])) {
                $partial = true;
            }
        }
        $value = count($shapes) === 1 ? $shapes[0] : $this->intersectAssocShapes($shapes);
        if (!is_array($value) || $value === array()) {
            return $examples;
        }
        $example = $this->okEnvelope($value, $classSource, $files);
        if (!is_array($example)) {
            return $examples;
        }
        if ($partial || stripos($respondBody, 'catch') !== false) {
            $example['partial'] = true;
        }
        $examples[] = $example;
        return $examples;
    }

    /**
     * @param array $payload
     * @param array<string, string> $files
     * @return array{status_code: int, example_json: string, partial: bool}|null
     */
    private function okEnvelope($payload, $classSource, array $files)
    {
        if (!is_array($payload)) {
            return null;
        }
        $source = $this->sourceContainingMethod($classSource, 'ok', $files);
        if ($source === '') {
            return null;
        }
        $status = $this->helperImplicitStatus($source, 'ok', $files);
        if ($status < 100 || $status > 599) {
            return null;
        }
        $params = $this->methodParameters($source, 'ok');
        if (!$params) {
            return null;
        }
        $locals = array($params[0]['name'] => $payload);
        $tokens = $this->shapeTokens($this->methodBody($source, 'ok'));
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $setJson = $this->responseSetJsonAt($tokens, $i);
            if ($setJson === null || !isset($setJson['args'][0])) {
                continue;
            }
            $parsed = $this->resolveExpr($setJson['args'][0], 0, count($setJson['args'][0]), $locals, $source, $files, 0, array());
            if (!$parsed['known'] || !is_array($parsed['value']) || !array_key_exists('data', $parsed['value'])) {
                return null;
            }
            $json = json_encode($parsed['value'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($json === false) {
                return null;
            }
            $partial = !empty($parsed['partial'])
                || $this->shapeUsesStructuralPlaceholders($parsed['value']);
            return array('status_code' => $status, 'example_json' => $json, 'partial' => $partial);
        }
        return null;
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @param array<string, bool> $stack
     * @return array{known: bool, value: mixed, partial: bool}
     */
    private function expressionPayload(array $tokens, array $locals, $classSource, array $files, $depth, array $stack)
    {
        $start = 0;
        $end = count($tokens);
        while ($start < $end && $this->isToken($tokens[$start], T_WHITESPACE)) {
            $start++;
        }
        $call = $this->methodCallAt($tokens, $start);
        if ($call !== null && $start + (int) $call['width'] >= $end) {
            $callArgs = array();
            foreach ($call['args'] as $slice) {
                $callArgs[] = $this->resolveExpr($slice, 0, count($slice), $locals, $classSource, $files, $depth, $stack);
            }
            return $this->shapesForCall($classSource, $call['method'], $callArgs, $files, $depth, $stack);
        }
        $parsed = $this->resolveExpr($tokens, 0, $end, $locals, $classSource, $files, $depth, $stack);
        return array(
            'known' => $parsed['known'],
            'value' => $parsed['value'],
            'partial' => (!empty($parsed['partial']))
                || ($parsed['known'] && $this->nestedPayloadPartial($tokens, $locals, $classSource, $files, $depth, $stack))
                || ($parsed['known'] && $this->shapeUsesStructuralPlaceholders($parsed['value'])),
        );
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @param array<string, bool> $stack
     */
    private function nestedPayloadPartial(array $tokens, array $locals, $classSource, array $files, $depth, array $stack)
    {
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            $call = $this->methodCallAt($tokens, $i);
            if ($call === null) {
                continue;
            }
            $callArgs = array();
            foreach ($call['args'] as $slice) {
                $callArgs[] = $this->resolveExpr($slice, 0, count($slice), $locals, $classSource, $files, $depth, $stack);
            }
            $shape = $this->shapesForCall($classSource, $call['method'], $callArgs, $files, $depth, $stack);
            if (!empty($shape['partial']) || !$shape['known']) {
                return true;
            }
            $i += max(0, (int) $call['width'] - 1);
        }
        return false;
    }

    /**
     * @param array<int, array> $args
     * @param array<string, string> $files
     * @param array<string, bool> $stack
     * @return array{known: bool, value: mixed, partial: bool}
     */
    private function shapesForCall($classSource, $method, array $args, array $files, $depth, array $stack)
    {
        $source = $this->sourceContainingMethod($classSource, $method, $files);
        if ($source === '') {
            $owner = 'class';
            if (preg_match('/\bclass\s+([A-Za-z_][A-Za-z0-9_]*)/', (string) $classSource, $classMatch)) {
                $owner = $classMatch[1];
            }
            $this->noteUnresolved($owner . '::' . $method);
            return array('known' => false, 'value' => null, 'partial' => false);
        }
        $shapes = $this->resultShapes($source, $method, $files, $depth + 1, $args, $stack);
        if (count($shapes) === 1 && is_array($shapes[0])) {
            return array(
                'known' => true,
                'value' => $shapes[0],
                'partial' => $this->returnDropsKeys($source, $method, $shapes[0])
                    || $this->shapeUsesStructuralPlaceholders($shapes[0]),
            );
        }
        if (count($shapes) > 1) {
            $value = $this->intersectAssocShapes($shapes);
            if (!is_array($value) || $value === array()) {
                return array('known' => false, 'value' => null, 'partial' => true);
            }
            return array('known' => true, 'value' => $value, 'partial' => true);
        }
        return array('known' => false, 'value' => null, 'partial' => false);
    }

    /**
     * @param array<int, array> $shapes
     * @return array
     */
    private function intersectAssocShapes(array $shapes)
    {
        $common = null;
        foreach ($shapes as $shape) {
            if (!is_array($shape) || isset($shape['__constructed']) || $this->shapeIsList($shape)) {
                return array();
            }
            if ($common === null) {
                $common = $shape;
                continue;
            }
            $next = array();
            foreach ($common as $key => $value) {
                if (array_key_exists($key, $shape) && $value === $shape[$key]) {
                    $next[$key] = $value;
                }
            }
            $common = $next;
        }
        return $common === null ? array() : $common;
    }

    /**
     * @param array $value
     */
    private function returnDropsKeys($classSource, $method, $value)
    {
        if (!is_array($value) || $this->shapeIsList($value)) {
            return false;
        }
        $tokens = $this->shapeTokens($this->methodBody($classSource, $method));
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if (!$this->isToken($tokens[$i], T_RETURN)) {
                continue;
            }
            $end = $this->expressionEnd($tokens, $i + 1, $count);
            foreach ($this->topLevelArrayKeys($tokens, $i + 1, $end) as $key) {
                if (!array_key_exists($key, $value)) {
                    return true;
                }
            }
            $i = max($i, $end - 1);
        }
        return false;
    }

    /**
     * True when a resolved shape still contains empty list/object placeholders
     * for source keys whose runtime values were not statically proven.
     *
     * @param mixed $value
     */
    private function shapeUsesStructuralPlaceholders($value)
    {
        if ($value instanceof \stdClass) {
            return true;
        }
        if (!is_array($value)) {
            return false;
        }
        // Only treat nested empty arrays as placeholders when walking; a root
        // empty list can be a proven literal from source.
        foreach ($value as $child) {
            if ($child instanceof \stdClass) {
                return true;
            }
            if (is_array($child) && $child === array()) {
                return true;
            }
            if (is_array($child) && $this->shapeUsesStructuralPlaceholders($child)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array<int, string>
     */
    private function topLevelArrayKeys(array $tokens, $start, $end)
    {
        $keys = array();
        if (!isset($tokens[$start])) {
            return $keys;
        }
        if ($this->isToken($tokens[$start], T_ARRAY)) {
            $open = $start + 1;
        } elseif ($tokens[$start] === '[') {
            $open = $start;
        } else {
            return $keys;
        }
        if (!isset($tokens[$open]) || ($tokens[$open] !== '(' && $tokens[$open] !== '[')) {
            return $keys;
        }
        $closer = $tokens[$open] === '(' ? ')' : ']';
        $i = $open + 1;
        while ($i < $end && isset($tokens[$i]) && $tokens[$i] !== $closer) {
            if ($tokens[$i] === ',') {
                $i++;
                continue;
            }
            $partEnd = $this->expressionEnd($tokens, $i, $end);
            $arrow = $this->arrowAt($tokens, $i, $partEnd);
            if ($arrow >= 0) {
                $key = $this->literalKey($tokens, $i, $arrow);
                if ($key['known'] && is_string($key['value'])) {
                    $keys[] = $key['value'];
                }
            }
            $i = $partEnd;
            if (isset($tokens[$i]) && $tokens[$i] === ',') {
                $i++;
            }
        }
        return $keys;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array<int, mixed>|null
     */
    private function arrayValueTokens(array $tokens, $wanted)
    {
        $start = 0;
        $end = count($tokens);
        if (!isset($tokens[$start])) {
            return null;
        }
        if ($this->isToken($tokens[$start], T_ARRAY)) {
            $open = $start + 1;
        } elseif ($tokens[$start] === '[') {
            $open = $start;
        } else {
            return null;
        }
        if (!isset($tokens[$open])) {
            return null;
        }
        $closer = $tokens[$open] === '(' ? ')' : ']';
        $i = $open + 1;
        while ($i < $end && isset($tokens[$i]) && $tokens[$i] !== $closer) {
            if ($tokens[$i] === ',') {
                $i++;
                continue;
            }
            $partEnd = $this->expressionEnd($tokens, $i, $end);
            $arrow = $this->arrowAt($tokens, $i, $partEnd);
            if ($arrow >= 0) {
                $key = $this->literalKey($tokens, $i, $arrow);
                if ($key['known'] && $key['value'] === $wanted) {
                    return array_slice($tokens, $arrow + 1, $partEnd - ($arrow + 1));
                }
            }
            $i = $partEnd;
            if (isset($tokens[$i]) && $tokens[$i] === ',') {
                $i++;
            }
        }
        return null;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array<int, mixed>
     */
    private function closureBodyTokens(array $tokens)
    {
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if (!$this->isToken($tokens[$i], T_FUNCTION)) {
                continue;
            }
            for ($j = $i; $j < $count; $j++) {
                if ($tokens[$j] !== '{') {
                    continue;
                }
                $end = $this->matchingCloser($tokens, $j, '{', '}');
                if ($end < 0) {
                    return array();
                }
                return array_slice($tokens, $j + 1, $end - $j - 1);
            }
        }
        return array();
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array{args: array, close: int}|null
     */
    private function responseSetJsonAt(array $tokens, $index)
    {
        if ($index < 4 || !$this->isToken($tokens[$index], T_STRING) || strcasecmp($tokens[$index][1], 'setJSON') !== 0) {
            return null;
        }
        if (!isset($tokens[$index - 1]) || !$this->isObjectOperator($tokens[$index - 1])) {
            return null;
        }
        $seenResponse = false;
        for ($back = $index - 2; $back >= 2; $back--) {
            if ($tokens[$back] === ';') {
                break;
            }
            if (!$this->isToken($tokens[$back], T_STRING) || strcasecmp($tokens[$back][1], 'response') !== 0) {
                continue;
            }
            if ($this->isObjectOperator($tokens[$back - 1]) && $this->isToken($tokens[$back - 2], T_VARIABLE) && $tokens[$back - 2][1] === '$this') {
                $seenResponse = true;
                break;
            }
        }
        if (!$seenResponse) {
            return null;
        }
        if (!isset($tokens[$index + 1]) || $tokens[$index + 1] !== '(') {
            return null;
        }
        $close = $this->matchingCloser($tokens, $index + 1, '(', ')');
        if ($close < 0) {
            return null;
        }
        return array(
            'args' => $this->splitArguments($tokens, $index + 1),
            'close' => $close,
        );
    }

    private function setJsonOffset($methodBody, $ordinal)
    {
        if (!preg_match_all('/->\s*setJSON\s*\(/', $methodBody, $matches, PREG_OFFSET_CAPTURE)) {
            return -1;
        }
        if (!isset($matches[0][$ordinal][1])) {
            return -1;
        }
        return (int) $matches[0][$ordinal][1];
    }

    /**
     * @return array<int, mixed>|null
     */
    private function statusArgumentsBeforeSetJson($methodBody, $offset)
    {
        $previous = strrpos(substr($methodBody, 0, $offset), 'setJSON');
        $from = $previous === false ? 0 : $previous + 7;
        $preceding = substr($methodBody, $from, $offset - $from);
        $tokens = $this->shapeTokens($preceding);
        $count = count($tokens);
        for ($i = $count - 1; $i >= 0; $i--) {
            if (!$this->isToken($tokens[$i], T_STRING) || strcasecmp($tokens[$i][1], 'setStatusCode') !== 0) {
                continue;
            }
            if (!isset($tokens[$i + 1]) || $tokens[$i + 1] !== '(') {
                return null;
            }
            $args = $this->splitArguments($tokens, $i + 1);
            return isset($args[0]) ? $args[0] : null;
        }
        return null;
    }

    /**
     * @param array<string, string> $files
     */
    private function helperImplicitStatus($classSource, $helper, array $files)
    {
        $body = $this->methodBody($classSource, $helper);
        if ($body === '' || stripos($body, 'setJSON') === false || stripos($body, 'setStatusCode') !== false) {
            return 0;
        }
        return $this->frameworkDefaultStatus($files);
    }

    /**
     * @param array<string, string> $files
     */
    private function frameworkDefaultStatus(array $files)
    {
        $found = 0;
        $hits = 0;
        foreach ($files as $path => $source) {
            if (!is_string($source) || strcasecmp(basename((string) $path), 'Response.php') !== 0) {
                continue;
            }
            if (!preg_match('/\bclass\s+Response\b/', $source)) {
                continue;
            }
            if (preg_match('/\$statusCode\s*=\s*([1-5][0-9]{2})\s*;/', $source, $match)) {
                $hits++;
                $found = (int) $match[1];
            }
        }
        return $hits === 1 ? $found : 0;
    }

    /**
     * @param array<string, string> $files
     */
    private function sourceContainingMethod($classSource, $method, array $files)
    {
        if ($this->methodBody($classSource, $method) !== '') {
            return $classSource;
        }
        foreach ($this->ancestorSources($classSource, $files) as $ancestor) {
            if ($ancestor === $classSource) {
                continue;
            }
            if ($this->methodBody($ancestor, $method) !== '') {
                return $ancestor;
            }
        }
        return '';
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @param array<string, bool> $stack
     * @return array{known: bool, value: mixed}|null
     */
    private function knownEqualityChoice(array $tokens, $start, $end, array $locals, $classSource, array $files, $depth, array $stack, $mergeReturns)
    {
        $bounds = $this->ternaryBounds($tokens, $start, $end);
        if ($bounds === null) {
            return null;
        }
        $question = $bounds['true'] - 1;
        $condition = array();
        for ($i = $start; $i < $question; $i++) {
            if (!$this->isToken($tokens[$i], T_WHITESPACE)) {
                $condition[] = $tokens[$i];
            }
        }
        if (count($condition) !== 3) {
            return null;
        }
        $identical = $this->isToken($condition[1], T_IS_IDENTICAL);
        $notIdentical = $this->isToken($condition[1], T_IS_NOT_IDENTICAL);
        if (!$identical && !$notIdentical) {
            return null;
        }
        $variable = null;
        $expected = null;
        $hasExpected = false;
        if ($this->isToken($condition[0], T_VARIABLE) && $this->isToken($condition[2], T_CONSTANT_ENCAPSED_STRING)) {
            $variable = $condition[0];
            $expected = $this->decodedStringToken($condition[2][1]);
            $hasExpected = true;
        } elseif ($this->isToken($condition[2], T_VARIABLE) && $this->isToken($condition[0], T_CONSTANT_ENCAPSED_STRING)) {
            $variable = $condition[2];
            $expected = $this->decodedStringToken($condition[0][1]);
            $hasExpected = true;
        } elseif ($this->isToken($condition[0], T_VARIABLE) && $this->isToken($condition[2], T_STRING)
            && strtolower($condition[2][1]) === 'null') {
            $variable = $condition[0];
            $expected = null;
            $hasExpected = true;
        } elseif ($this->isToken($condition[2], T_VARIABLE) && $this->isToken($condition[0], T_STRING)
            && strtolower($condition[0][1]) === 'null') {
            $variable = $condition[2];
            $expected = null;
            $hasExpected = true;
        } else {
            return null;
        }
        $name = substr($variable[1], 1);
        if (!array_key_exists($name, $locals)) {
            return null;
        }
        if ($expected !== null && !is_string($locals[$name]) && !is_int($locals[$name])) {
            return null;
        }
        if ($expected === null) {
            $same = $locals[$name] === null;
        } else {
            $same = is_int($locals[$name])
                ? (string) $locals[$name] === $expected
                : $locals[$name] === $expected;
        }
        $matches = $identical ? $same : !$same;
        $sideStart = $matches ? $bounds['true'] : $bounds['colon'] + 1;
        $sideEnd = $matches ? $bounds['colon'] : $end;
        return $this->resolveExpr($tokens, $sideStart, $sideEnd, $locals, $classSource, $files, $depth, $stack, $mergeReturns);
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array{class: string, method: string, args: array}|null
     */
    private function inlineConstructCallAt(array $tokens, $start, $end)
    {
        $i = $start;
        $wrapped = false;
        if (isset($tokens[$i]) && $tokens[$i] === '(') {
            $wrapped = true;
            $i++;
        }
        if (!isset($tokens[$i]) || !$this->isToken($tokens[$i], T_NEW)) {
            return null;
        }
        $i++;
        $class = '';
        while ($i < $end && ($this->isToken($tokens[$i], T_STRING) || $this->isToken($tokens[$i], T_NS_SEPARATOR) || $tokens[$i] === '\\')) {
            if ($this->isToken($tokens[$i], T_STRING)) {
                $class = $tokens[$i][1];
            }
            $i++;
        }
        if ($class === '' || !isset($tokens[$i]) || $tokens[$i] !== '(') {
            return null;
        }
        $constructorEnd = $this->matchingCloser($tokens, $i, '(', ')');
        if ($constructorEnd < 0) {
            return null;
        }
        $i = $constructorEnd + 1;
        if ($wrapped) {
            if (!isset($tokens[$i]) || $tokens[$i] !== ')') {
                return null;
            }
            $i++;
        }
        if (!isset($tokens[$i]) || !$this->isObjectOperator($tokens[$i])) {
            return null;
        }
        $i++;
        if (!isset($tokens[$i]) || !$this->isToken($tokens[$i], T_STRING) || !isset($tokens[$i + 1]) || $tokens[$i + 1] !== '(') {
            return null;
        }
        $method = $tokens[$i][1];
        $open = $i + 1;
        $close = $this->matchingCloser($tokens, $open, '(', ')');
        if ($close < 0 || $close + 1 !== $end) {
            return null;
        }
        return array(
            'class' => $class,
            'method' => $method,
            'args' => $this->splitArguments($tokens, $open),
        );
    }

    /**
     * finish()/apiError() responses whose status and JSON are both present
     * in source. Variable business rows are not invented.
     *
     * @param array<string, string> $files
     * @param array<string, mixed> $seedLocals
     */
    private function responseHelperExamples($methodBody, $classSource, array $files, array $seedLocals = array())
    {
        $examples = array();
        $seen = array();
        foreach ($this->payloadEnvelopeExamples($methodBody, $classSource, $files, 0, $seedLocals) as $payloadExample) {
            $code = (int) ($payloadExample['status_code'] ?? 0);
            if ($code < 100 || $code > 599 || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $examples[] = $payloadExample;
        }
        foreach ($this->jsonHelperExamples($methodBody, $classSource, $files) as $jsonExample) {
            $code = (int) ($jsonExample['status_code'] ?? 0);
            if ($code < 100 || $code > 599 || isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $examples[] = $jsonExample;
        }
        foreach ($this->finishResultShapes($methodBody, $classSource, $files, $seedLocals) as $shape) {
            $wrapped = $this->finishEnvelope($shape);
            if ($wrapped === null) {
                continue;
            }
            $code = (int) $wrapped['status_code'];
            if (isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $examples[] = $wrapped;
        }
        foreach ($this->literalApiErrorExamples($methodBody) as $row) {
            $code = (int) $row['status_code'];
            if (isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            $examples[] = $row;
        }
        return $examples;
    }

    /**
     * @param array<string, string> $files
     * @param array<string, mixed> $seedLocals
     * @return array<int, array>
     */
    private function finishResultShapes($methodBody, $classSource, array $files, array $seedLocals = array())
    {
        $tokens = $this->shapeTokens($methodBody);
        $assigned = array();
        $locals = $seedLocals;
        $count = count($tokens);
        for ($i = 0; $i < $count; $i++) {
            if (!$this->isToken($tokens[$i], T_VARIABLE)) {
                continue;
            }
            $name = substr($tokens[$i][1], 1);
            if ($name === 'this' || !isset($tokens[$i + 1]) || $tokens[$i + 1] !== '=') {
                continue;
            }
            $call = $this->serviceCallAt($tokens, $i + 2, $classSource, $files);
            if ($call !== null) {
                $assigned[$name] = $call;
                $serviceShapes = $this->resultShapes(
                    $call['source'],
                    $call['method'],
                    $files,
                    0,
                    $call['args'],
                    array()
                );
                if (count($serviceShapes) === 1 && is_array($serviceShapes[0])) {
                    $locals[$name] = $serviceShapes[0];
                }
                continue;
            }
            $end = $this->expressionEnd($tokens, $i + 2, $count);
            $parsed = $this->resolveExpr(
                $tokens,
                $i + 2,
                $end,
                $locals,
                $classSource,
                $files,
                0,
                array()
            );
            if ($parsed['known']) {
                $locals[$name] = $this->keepRicherList($locals, $name, $parsed['value']);
            }
            $i = max($i, $end - 1);
        }
        $shapes = array();
        $ancestors = $this->ancestorSources($classSource, $files);
        for ($i = 0; $i < $count; $i++) {
            if (!$this->isToken($tokens[$i], T_STRING) || strcasecmp($tokens[$i][1], 'finish') !== 0) {
                continue;
            }
            if ($i < 2 || !$this->isToken($tokens[$i - 2], T_VARIABLE) || $tokens[$i - 2][1] !== '$this' || !$this->isObjectOperator($tokens[$i - 1])) {
                continue;
            }
            if (!isset($tokens[$i + 1]) || $tokens[$i + 1] !== '(') {
                continue;
            }
            $args = $this->splitArguments($tokens, $i + 1);
            if (count($args) < 2) {
                continue;
            }
            $second = $args[1];
            if (count($second) === 1 && $this->isToken($second[0], T_VARIABLE) && isset($assigned[substr($second[0][1], 1)])) {
                $call = $assigned[substr($second[0][1], 1)];
                foreach ($this->resultShapes($call['source'], $call['method'], $files, 0, $call['args'], array()) as $shape) {
                    if (is_array($shape)) {
                        $shapes[] = $shape;
                    }
                }
                continue;
            }
            $inline = $this->serviceCallAt($second, 0, $classSource, $files);
            if ($inline === null) {
                foreach ($ancestors as $candidate) {
                    $inline = $this->serviceCallAt($second, 0, $candidate, $files);
                    if ($inline !== null) {
                        break;
                    }
                }
            }
            if ($inline !== null) {
                foreach ($this->resultShapes($inline['source'], $inline['method'], $files, 0, $inline['args'], array()) as $shape) {
                    if (is_array($shape)) {
                        $shapes[] = $shape;
                    }
                }
                continue;
            }
            $parsed = $this->resolveExpr($second, 0, count($second), $locals, $classSource, $files, 0, array());
            if ($parsed['known'] && is_array($parsed['value'])) {
                $shapes[] = $parsed['value'];
            }
        }
        return $shapes;
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, string> $files
     * @return array{source: string, method: string, args: array}|null
     */
    private function serviceCallAt(array $tokens, $index, $classSource, array $files)
    {
        if (!isset($tokens[$index]) || !$this->isToken($tokens[$index], T_VARIABLE) || $tokens[$index][1] !== '$this') {
            return null;
        }
        if (!isset($tokens[$index + 1], $tokens[$index + 2], $tokens[$index + 3], $tokens[$index + 4], $tokens[$index + 5])) {
            return null;
        }
        if (!$this->isObjectOperator($tokens[$index + 1]) || !$this->isToken($tokens[$index + 2], T_STRING)) {
            return null;
        }
        if (!$this->isObjectOperator($tokens[$index + 3]) || !$this->isToken($tokens[$index + 4], T_STRING) || $tokens[$index + 5] !== '(') {
            return null;
        }
        $property = $tokens[$index + 2][1];
        $method = $tokens[$index + 4][1];
        $classRef = '';
        $pattern = '/\$this\s*->\s*' . preg_quote($property, '/') . '\s*=\s*new\s+([\\\\A-Za-z_][\\\\A-Za-z0-9_]*)/';
        foreach ($this->ancestorSources($classSource, $files) as $candidate) {
            if (preg_match($pattern, $candidate, $declaration)) {
                $classRef = $declaration[1];
                break;
            }
        }
        $source = $this->classSourceByShortName($classRef, $files);
        if ($source === '') {
            return null;
        }
        $slices = $this->splitArguments($tokens, $index + 5);
        $args = array();
        foreach ($slices as $slice) {
            $args[] = $this->resolveExpr($slice, 0, count($slice), array(), $classSource, $files, 0, array());
        }
        return array('source' => $source, 'method' => $method, 'args' => $args);
    }

    /**
     * @param array<int, array> $args
     * @param array<string, bool> $stack
     * @return array<int, array>
     */
    private function resultShapes($classSource, $method, array $files, $depth, array $args, array $stack)
    {
        if ($depth > 4 || $classSource === '' || $method === '') {
            return array();
        }
        $className = 'class';
        if (preg_match('/\bclass\s+([A-Za-z_][A-Za-z0-9_]*)/', $classSource, $classMatch)) {
            $className = $classMatch[1];
        }
        $stackKey = strtolower($className . '::' . $method);
        if (isset($stack[$stackKey])) {
            return array();
        }
        $stack[$stackKey] = true;
        $body = $this->methodBody($classSource, $method);
        if ($body === '') {
            return array();
        }
        $locals = array();
        foreach ($this->methodParameters($classSource, $method) as $position => $parameter) {
            if (isset($args[$position]) && !empty($args[$position]['known'])) {
                $value = $args[$position]['value'];
                // array typehints: prefer an empty object-array over a scalar seed
                // so isset($ticket['field']) ternaries keep response keys.
                if (!empty($parameter['is_array']) && !is_array($value)) {
                    $value = array();
                }
                $locals[$parameter['name']] = $value;
            } elseif (!empty($parameter['has_default'])) {
                $locals[$parameter['name']] = $parameter['default'];
            } elseif (!empty($parameter['is_array'])) {
                $locals[$parameter['name']] = array();
            } else {
                // Path/body parameters are source-proven keys; seed a string
                // placeholder so envelopes like ticket_number keep the field.
                $locals[$parameter['name']] = '';
            }
        }
        $tokens = $this->shapeTokens($body);
        $count = count($tokens);
        $shapes = array();
        $skipElseAt = array();
        for ($i = 0; $i < $count; $i++) {
            if (isset($skipElseAt[$i])) {
                $i = $skipElseAt[$i];
                continue;
            }
            if ($this->isToken($tokens[$i], T_FOREACH) || $this->isToken($tokens[$i], T_FOR) || $this->isToken($tokens[$i], T_WHILE)) {
                $bodyClose = $this->controlBodyClose($tokens, $i);
                if ($bodyClose >= 0) {
                    $appended = $this->foreachAppendShapes(
                        $tokens,
                        $i,
                        $bodyClose,
                        $locals,
                        $classSource,
                        $files,
                        $depth,
                        $stack
                    );
                    $this->unsetMutatedLocals($tokens, $i, $bodyClose, $locals);
                    foreach ($appended as $name => $item) {
                        $locals[$name] = array($item);
                    }
                    $i = $bodyClose;
                    continue;
                }
            }
            if ($this->isToken($tokens[$i], T_IF) || $this->isToken($tokens[$i], T_ELSEIF)) {
                $truth = $this->conditionTruth($tokens, $i, $locals);
                $bodyClose = $this->controlBodyClose($tokens, $i);
                if ($bodyClose >= 0 && $truth === 'true') {
                    $chainEnd = $this->conditionalChainEnd($tokens, $bodyClose);
                    if ($chainEnd > $bodyClose) {
                        $skipElseAt[$bodyClose] = $chainEnd;
                    }
                } elseif ($bodyClose >= 0 && $truth === 'false') {
                    $next = $bodyClose + 1;
                    if (isset($tokens[$next]) && $this->isToken($tokens[$next], T_ELSEIF)) {
                        $i = $next - 1;
                        continue;
                    }
                    if (isset($tokens[$next]) && $this->isToken($tokens[$next], T_ELSE)) {
                        $i = $next;
                        continue;
                    }
                    $i = $bodyClose;
                    continue;
                } elseif ($bodyClose >= 0) {
                    $chainEnd = $this->conditionalChainEnd($tokens, $bodyClose);
                    if (!$this->rangeHasReturn($tokens, $i, $chainEnd)) {
                        $this->unsetMutatedLocals($tokens, $i, $chainEnd, $locals);
                        $i = $chainEnd;
                        continue;
                    }
                }
            }
            if ($this->isToken($tokens[$i], T_VARIABLE) && isset($tokens[$i + 1]) && $tokens[$i + 1] === '=' && $tokens[$i][1] !== '$this') {
                $name = substr($tokens[$i][1], 1);
                $end = $this->expressionEnd($tokens, $i + 2, $count);
                $parsed = $this->resolveExpr($tokens, $i + 2, $end, $locals, $classSource, $files, $depth, $stack);
                if ($parsed['known']) {
                    $locals[$name] = $this->keepRicherList($locals, $name, $parsed['value']);
                } else {
                    $constructed = $this->constructedClassName($tokens, $i + 2, $end);
                    if ($constructed !== '') {
                        $locals[$name] = array('__constructed' => $constructed);
                    } elseif ($this->expressionLooksBoolean($tokens, $i + 2, $end)) {
                        // isReady() && can*() chains — preserve boolean type without executing.
                        $locals[$name] = true;
                    } elseif ($this->expressionLooksString($tokens, $i + 2, $end)) {
                        $locals[$name] = '';
                    } elseif (
                        isset($locals[$name])
                        && is_array($locals[$name])
                        && !isset($locals[$name]['__constructed'])
                    ) {
                        // Keep prior array()/[] seed when a later service call is unresolved
                        // (e.g. $policies = array(); $policies = $svc->listPolicies()).
                    } else {
                        unset($locals[$name]);
                    }
                }
                $i = max($i, $end - 1);
                continue;
            }
            if ($this->isToken($tokens[$i], T_VARIABLE) && isset($tokens[$i + 1]) && $tokens[$i + 1] === '[') {
                $close = $this->matchingCloser($tokens, $i + 1, '[', ']');
                if ($close > $i + 2 && isset($tokens[$close + 1]) && $tokens[$close + 1] === '=') {
                    $name = substr($tokens[$i][1], 1);
                    $key = $this->literalKey($tokens, $i + 2, $close);
                    $end = $this->expressionEnd($tokens, $close + 2, $count);
                    $parsed = $this->resolveExpr($tokens, $close + 2, $end, $locals, $classSource, $files, $depth, $stack);
                    $usable = $key['known'] && is_string($key['value']) && $parsed['known'] && (!is_array($parsed['value']) || !isset($parsed['value']['__constructed']));
                    if ($usable) {
                        $current = (isset($locals[$name]) && is_array($locals[$name]) && !isset($locals[$name]['__constructed']) && !$this->shapeIsList($locals[$name]))
                            ? $locals[$name]
                            : array();
                        $current[$key['value']] = $parsed['value'];
                        $locals[$name] = $current;
                    }
                    $i = max($i, $end - 1);
                    continue;
                }
            }
            if ($this->isToken($tokens[$i], T_VARIABLE) && isset($tokens[$i + 1], $tokens[$i + 2], $tokens[$i + 3]) &&
                $tokens[$i + 1] === '[' && $tokens[$i + 2] === ']' && $tokens[$i + 3] === '=') {
                $name = substr($tokens[$i][1], 1);
                $end = $this->expressionEnd($tokens, $i + 4, $count);
                $parsed = $this->resolveExpr($tokens, $i + 4, $end, $locals, $classSource, $files, $depth, $stack);
                if ($parsed['known'] && is_array($parsed['value']) && !isset($parsed['value']['__constructed'])) {
                    $locals[$name] = array($parsed['value']);
                } else {
                    unset($locals[$name]);
                }
                $i = max($i, $end - 1);
                continue;
            }
            if (!$this->isToken($tokens[$i], T_RETURN)) {
                continue;
            }
            $end = $this->expressionEnd($tokens, $i + 1, $count);
            $call = $this->methodCallAt($tokens, $i + 1);
            if ($call !== null) {
                $callArgs = array();
                foreach ($call['args'] as $slice) {
                    $callArgs[] = $this->resolveExpr($slice, 0, count($slice), $locals, $classSource, $files, $depth, $stack);
                }
                $targetSource = $this->sourceContainingMethod($classSource, $call['method'], $files);
                if ($targetSource === '') {
                    $targetSource = $classSource;
                }
                foreach ($this->resultShapes($targetSource, $call['method'], $files, $depth + 1, $callArgs, $stack) as $shape) {
                    if (is_array($shape)) {
                        $shapes[] = $shape;
                    }
                }
                $i = max($i, $end - 1);
                continue;
            }
            $parsed = $this->resolveExpr($tokens, $i + 1, $end, $locals, $classSource, $files, $depth, $stack);
            if ($parsed['known'] && is_array($parsed['value'])) {
                $shapes[] = $parsed['value'];
            }
            $i = max($i, $end - 1);
        }
        $preferred = $this->preferredLiteralFromMethodBody($body);
        if (is_array($preferred) && $preferred !== array()) {
            $onlyEmpty = true;
            foreach ($shapes as $shape) {
                if (!(is_array($shape) && $shape === array())) {
                    $onlyEmpty = false;
                    break;
                }
            }
            if (!$shapes || $onlyEmpty) {
                return array($preferred);
            }
        }
        return $shapes;
    }

    /**
     * @param array $shape
     * @return array{status_code: int, example_json: string}|null
     */
    private function finishEnvelope($shape)
    {
        if (!is_array($shape) || !array_key_exists('success', $shape) || !array_key_exists('http', $shape)) {
            return null;
        }
        if (!is_bool($shape['success']) || !is_int($shape['http'])) {
            return null;
        }
        $code = (int) $shape['http'];
        if ($code < 100 || $code > 599) {
            return null;
        }
        $partial = false;
        if ($shape['success'] === true) {
            $payload = array('success' => true);
            if (array_key_exists('data', $shape)) {
                $payload['data'] = $shape['data'];
                if ($this->shapeUsesStructuralPlaceholders($shape['data'])) {
                    $partial = true;
                }
            } else {
                // finish() always emits data on success; keep an empty object
                // rather than a bare {"success":true} shell.
                $payload['data'] = new \stdClass();
                $partial = true;
            }
            if (array_key_exists('meta', $shape)) {
                $payload['meta'] = $shape['meta'];
            }
        } else {
            if (!isset($shape['error']) || !is_array($shape['error'])) {
                return null;
            }
            $payload = array('success' => false, 'error' => $shape['error']);
        }
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return null;
        }
        $row = array('status_code' => $code, 'example_json' => $json);
        if ($partial) {
            $row['partial'] = true;
        }
        return $row;
    }

    /**
     * @return array<int, array{status_code: int, example_json: string}>
     */
    private function literalApiErrorExamples($methodBody)
    {
        $rows = array();
        $pattern = '/apiError\s*\(\s*([\'"])([^\'"]+)\1\s*,\s*([\'"])([^\'"]+)\3\s*,\s*([1-5][0-9]{2})\s*\)/';
        if (!preg_match_all($pattern, $methodBody, $matches, PREG_SET_ORDER)) {
            return $rows;
        }
        foreach ($matches as $match) {
            $json = json_encode(array(
                'success' => false,
                'error' => array('code' => $match[2], 'message' => $match[4]),
            ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            if ($json !== false) {
                $rows[] = array('status_code' => (int) $match[5], 'example_json' => $json);
            }
        }
        return $rows;
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @param array<string, bool> $stack
     * @return array{known: bool, value: mixed}
     */
    private function resolveExpr(array $tokens, $start, $end, array $locals, $classSource, array $files, $depth, array $stack, $mergeReturns = false)
    {
        while ($start < $end && $this->isToken($tokens[$start], T_WHITESPACE)) {
            $start++;
        }
        if ($start >= $end) {
            return array('known' => false, 'value' => null);
        }
        if ($tokens[$start] === '(' && $tokens[$end - 1] === ')') {
            $inner = 0;
            $wraps = true;
            for ($i = $start; $i < $end; $i++) {
                if ($tokens[$i] === '(') {
                    $inner++;
                } elseif ($tokens[$i] === ')') {
                    $inner--;
                    if ($inner === 0 && $i !== $end - 1) {
                        $wraps = false;
                        break;
                    }
                }
            }
            if ($wraps) {
                return $this->resolveExpr($tokens, $start + 1, $end - 1, $locals, $classSource, $files, $depth, $stack, $mergeReturns);
            }
        }
        $ternary = $this->emptyArrayElseTernary($tokens, $start, $end);
        if ($ternary !== null) {
            $trueSide = $this->resolveExpr($tokens, $ternary['true'], $ternary['colon'], $locals, $classSource, $files, $depth, $stack, $mergeReturns);
            if ($trueSide['known'] && !$this->isEmptyArrayValue($trueSide['value'])) {
                return $trueSide;
            }
            // isset($all[$key]) ? $all[$key] : array() — keep the empty else when
            // the true side is not yet statically proven.
            $elseSide = $this->resolveExpr(
                $tokens,
                $ternary['colon'] + 1,
                $end,
                $locals,
                $classSource,
                $files,
                $depth,
                $stack,
                $mergeReturns
            );
            if ($elseSide['known']) {
                return array(
                    'known' => true,
                    'value' => $elseSide['value'],
                    'partial' => true,
                );
            }
            return array('known' => false, 'value' => null);
        }
        $equality = $this->knownEqualityChoice($tokens, $start, $end, $locals, $classSource, $files, $depth, $stack, $mergeReturns);
        if ($equality !== null) {
            return $equality;
        }
        $bounds = $this->ternaryBounds($tokens, $start, $end);
        if ($bounds !== null) {
            if ($this->conditionHasOrdering($tokens, $start, $bounds['true'] - 1)) {
                return array('known' => false, 'value' => null);
            }
            $elseSide = $this->resolveExpr($tokens, $bounds['colon'] + 1, $end, $locals, $classSource, $files, $depth, $stack, $mergeReturns);
            if ($elseSide['known'] && !$this->isEmptyArrayValue($elseSide['value'])) {
                return $elseSide;
            }
            $trueSide = $this->resolveExpr($tokens, $bounds['true'], $bounds['colon'], $locals, $classSource, $files, $depth, $stack, $mergeReturns);
            if ($trueSide['known'] && !$this->isEmptyArrayValue($trueSide['value'])) {
                return $trueSide;
            }
            return array('known' => false, 'value' => null);
        }
        if ($this->isToken($tokens[$start], T_ARRAY) || $tokens[$start] === '[') {
            return $this->parseShapeArray($tokens, $start, $locals, $classSource, $files, $depth, $stack);
        }
        $indexed = $this->localIndexAt($tokens, $start, $end, $locals);
        if ($indexed !== null) {
            return $indexed;
        }
        $inlineCall = $this->inlineConstructCallAt($tokens, $start, $end);
        if ($inlineCall !== null) {
            $serviceSource = $this->classSourceByShortName($inlineCall['class'], $files);
            if ($serviceSource === '') {
                $this->noteUnresolved($inlineCall['class'] . '::' . $inlineCall['method']);
            }
            $inlineArgs = array();
            foreach ($inlineCall['args'] as $slice) {
                $inlineArgs[] = $this->resolveExpr($slice, 0, count($slice), $locals, $classSource, $files, $depth, $stack);
            }
            $serviceShapes = $serviceSource === '' ? array() : $this->resultShapes($serviceSource, $inlineCall['method'], $files, $depth + 1, $inlineArgs, $stack);
            $chosen = null;
            if (count($serviceShapes) === 1 && is_array($serviceShapes[0])) {
                $chosen = $serviceShapes[0];
            } elseif ($mergeReturns && count($serviceShapes) > 1) {
                $chosen = $this->mergeResultShapes($serviceShapes);
            }
            if ((!is_array($chosen) || $chosen === array() || isset($chosen['__constructed']))) {
                $chosen = $this->literalFromClassMethod($inlineCall['class'], $inlineCall['method'], $files);
            }
            if (is_array($chosen) && !isset($chosen['__constructed']) && $chosen !== array()) {
                return array('known' => true, 'value' => $chosen, 'partial' => true);
            }
            return array('known' => false, 'value' => null);
        }
        $localCall = $this->localCallAt($tokens, $start, $locals);
        if ($localCall !== null && $start + (int) $localCall['width'] <= $end) {
            $serviceSource = $this->classSourceByShortName($localCall['class'], $files);
            if ($serviceSource === '') {
                $this->noteUnresolved($localCall['class'] . '::' . $localCall['method']);
            }
            $serviceShapes = $serviceSource === ''
                ? array()
                : $this->resultShapes($serviceSource, $localCall['method'], $files, $depth + 1, array(), $stack);
            $chosen = null;
            if (count($serviceShapes) === 1 && is_array($serviceShapes[0])) {
                $chosen = $serviceShapes[0];
            } elseif ($mergeReturns && count($serviceShapes) > 1) {
                $chosen = $this->mergeResultShapes($serviceShapes);
            }
            if ((!is_array($chosen) || $chosen === array() || isset($chosen['__constructed']))) {
                $chosen = $this->literalFromClassMethod($localCall['class'], $localCall['method'], $files);
            }
            if (is_array($chosen) && !isset($chosen['__constructed']) && $chosen !== array()) {
                return array('known' => true, 'value' => $chosen, 'partial' => true);
            }
            return array('known' => false, 'value' => null);
        }
        $call = $this->methodCallAt($tokens, $start);
        if ($call !== null && $start + $call['width'] <= $end) {
            $callArgs = array();
            foreach ($call['args'] as $slice) {
                $callArgs[] = $this->resolveExpr($slice, 0, count($slice), $locals, $classSource, $files, $depth, $stack);
            }
            $shapes = $this->resultShapes($classSource, $call['method'], $files, $depth + 1, $callArgs, $stack);
            if (!$shapes) {
                $targetSource = $this->sourceContainingMethod($classSource, $call['method'], $files);
                if ($targetSource !== '' && $targetSource !== $classSource) {
                    $shapes = $this->resultShapes($targetSource, $call['method'], $files, $depth + 1, $callArgs, $stack);
                }
            }
            if (count($shapes) === 1) {
                return array(
                    'known' => true,
                    'value' => $shapes[0],
                    'partial' => $this->returnDropsKeys($classSource, $call['method'], $shapes[0]),
                );
            }
            if (count($shapes) > 1) {
                $success = $this->preferSuccessFinishShape($shapes);
                if (is_array($success)) {
                    return array(
                        'known' => true,
                        'value' => $success,
                        'partial' => $this->returnDropsKeys($classSource, $call['method'], $success),
                    );
                }
            }
            if ($mergeReturns && count($shapes) > 1) {
                $merged = $this->mergeResultShapes($shapes);
                if (is_array($merged)) {
                    return array('known' => true, 'value' => $merged, 'partial' => true);
                }
            }
            if ($this->methodReturnsString($classSource, $call['method'])) {
                return array('known' => true, 'value' => '');
            }
            // Option helpers often seed a preferred literal array then merge
            // dynamic values — keep the source literal when the full return
            // cannot be proven.
            $targetForPreferred = $this->sourceContainingMethod($classSource, $call['method'], $files);
            if ($targetForPreferred === '') {
                $targetForPreferred = $classSource;
            }
            $preferred = $this->preferredLiteralFromMethodBody(
                $this->methodBody($targetForPreferred, $call['method'])
            );
            if (is_array($preferred)) {
                return array('known' => true, 'value' => $preferred, 'partial' => true);
            }
            return array('known' => false, 'value' => null);
        }
        // $this->apiService->metadata() / property-held services.
        $propCall = $this->serviceCallAt($tokens, $start, $classSource, $files);
        if ($propCall !== null) {
            $close = $this->matchingCloser($tokens, $start + 5, '(', ')');
            if ($close >= 0 && $close + 1 <= $end) {
                $serviceShapes = $this->resultShapes(
                    $propCall['source'],
                    $propCall['method'],
                    $files,
                    $depth + 1,
                    $propCall['args'],
                    $stack
                );
                $chosen = null;
                $partial = false;
                if (count($serviceShapes) === 1 && is_array($serviceShapes[0])) {
                    $chosen = $serviceShapes[0];
                    $partial = $this->returnDropsKeys($propCall['source'], $propCall['method'], $chosen);
                } elseif (count($serviceShapes) > 1) {
                    $chosen = $this->preferSuccessFinishShape($serviceShapes);
                    if (is_array($chosen)) {
                        $partial = $this->returnDropsKeys($propCall['source'], $propCall['method'], $chosen);
                    } elseif ($mergeReturns) {
                        $chosen = $this->mergeResultShapes($serviceShapes);
                        $partial = true;
                    }
                }
                if (is_array($chosen) && !isset($chosen['__constructed'])) {
                    return array('known' => true, 'value' => $chosen, 'partial' => $partial);
                }
            }
        }
        if ($this->isToken($tokens[$start], T_INT_CAST) || $this->isToken($tokens[$start], T_DOUBLE_CAST) || $this->isToken($tokens[$start], T_BOOL_CAST) || $this->isToken($tokens[$start], T_STRING_CAST)) {
            $inner = $this->resolveExpr($tokens, $start + 1, $end, $locals, $classSource, $files, $depth, $stack, $mergeReturns);
            // stdClass placeholders are not scalar-castable.
            if ($inner['known'] && !is_array($inner['value']) && !is_object($inner['value'])) {
                if ($this->isToken($tokens[$start], T_INT_CAST)) {
                    return array('known' => true, 'value' => (int) $inner['value']);
                }
                if ($this->isToken($tokens[$start], T_DOUBLE_CAST)) {
                    return array('known' => true, 'value' => (float) $inner['value']);
                }
                if ($this->isToken($tokens[$start], T_BOOL_CAST)) {
                    return array('known' => true, 'value' => (bool) $inner['value']);
                }
                return array('known' => true, 'value' => (string) $inner['value']);
            }
            if ($inner['known'] && is_object($inner['value'])) {
                if ($this->isToken($tokens[$start], T_INT_CAST)) {
                    return array('known' => true, 'value' => 0);
                }
                if ($this->isToken($tokens[$start], T_DOUBLE_CAST)) {
                    return array('known' => true, 'value' => 0.0);
                }
                if ($this->isToken($tokens[$start], T_BOOL_CAST)) {
                    return array('known' => true, 'value' => false);
                }
                return array('known' => true, 'value' => '');
            }
        }
        if (count($tokens) > $start && $this->isToken($tokens[$start], T_VARIABLE) && $end === $start + 1) {
            $name = substr($tokens[$start][1], 1);
            if (array_key_exists($name, $locals)) {
                return array('known' => true, 'value' => $locals[$name]);
            }
        }
        $static = $this->staticAccessAt($tokens, $start, $end, $files, $depth, $stack);
        if ($static !== null) {
            return $static;
        }
        $fallback = $this->literalFallback($tokens, $start, $end, $locals);
        if ($fallback['known']) {
            return $fallback;
        }
        return array('known' => false, 'value' => null);
    }

    /**
     * Resolve ClassName::CONST or ClassName::literalMethod() when the class
     * source is present in the ZIP (or companion files).
     *
     * @param array<int, mixed> $tokens
     * @param array<string, string> $files
     * @param array<string, bool> $stack
     * @return array{known:bool,value:mixed,partial?:bool}|null
     */
    private function staticAccessAt(array $tokens, $start, $end, array $files, $depth, array $stack)
    {
        $significant = array();
        for ($i = $start; $i < $end; $i++) {
            if ($this->isToken($tokens[$i], T_WHITESPACE)) {
                continue;
            }
            $significant[] = $tokens[$i];
        }
        if (count($significant) < 3) {
            return null;
        }
        if (!$this->isToken($significant[0], T_STRING)
            || !$this->isToken($significant[1], T_DOUBLE_COLON)
            || !$this->isToken($significant[2], T_STRING)
        ) {
            return null;
        }
        $classRef = (string) $significant[0][1];
        $member = (string) $significant[2][1];
        if (isset($significant[3]) && $significant[3] === '(') {
            $literal = $this->literalFromClassMethod($classRef, $member, $files);
            if (is_array($literal)) {
                return array('known' => true, 'value' => $literal);
            }
            $serviceSource = $this->classSourceByShortName($classRef, $files);
            if ($serviceSource !== '') {
                $shapes = $this->resultShapes($serviceSource, $member, $files, $depth + 1, array(), $stack);
                if (count($shapes) === 1 && is_array($shapes[0])) {
                    return array('known' => true, 'value' => $shapes[0], 'partial' => true);
                }
                $preferred = $this->preferredLiteralFromMethodBody(
                    $this->methodBody($serviceSource, $member)
                );
                if (is_array($preferred)) {
                    return array('known' => true, 'value' => $preferred, 'partial' => true);
                }
            }
            return null;
        }
        if (count($significant) !== 3) {
            return null;
        }
        $constant = $this->classConstantValue($files, $classRef, $member);
        if ($constant['known']) {
            return array('known' => true, 'value' => $constant['value']);
        }

        return null;
    }

    /**
     * @param array<string, string> $files
     * @return array{known:bool,value:mixed}
     */
    private function classConstantValue(array $files, $classRef, $constName)
    {
        $empty = array('known' => false, 'value' => null);
        $source = $this->classSourceByShortName($classRef, $files);
        if ($source === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', (string) $constName)) {
            return $empty;
        }
        $pattern = '/\bconst\s+' . preg_quote((string) $constName, '/')
            . '\s*=\s*([^;]+);/';
        if (!preg_match($pattern, $source, $hit)) {
            return $empty;
        }
        $expr = trim((string) $hit[1]);
        if ($expr !== '' && ($expr[0] === '\'' || $expr[0] === '"')) {
            $q = $expr[0];
            if (substr($expr, -1) === $q) {
                $inside = substr($expr, 1, -1);
                if ($q === '\'') {
                    return array(
                        'known' => true,
                        'value' => str_replace(array("\\'", '\\\\'), array("'", '\\'), $inside),
                    );
                }

                return array('known' => true, 'value' => stripcslashes($inside));
            }
        }
        if (preg_match('/^-?\d+$/', $expr)) {
            return array('known' => true, 'value' => (int) $expr);
        }
        $lower = strtolower($expr);
        if ($lower === 'true' || $lower === 'false' || $lower === 'null') {
            return array(
                'known' => true,
                'value' => $lower === 'null' ? null : ($lower === 'true'),
            );
        }

        return $empty;
    }

    /**
     * Extract a source-declared preferred/default options array from a helper
     * that later merges dynamic values (e.g. timeZoneOptions).
     *
     * @param string $methodBody
     * @return array|null
     */
    private function preferredLiteralFromMethodBody($methodBody)
    {
        $methodBody = (string) $methodBody;
        if ($methodBody === '') {
            return null;
        }
        if (!preg_match(
            '/\$(preferred|options|defaults|statuses|roles|types|metrics|states|tabs|items)\s*=\s*(\[|array\s*\()/i',
            $methodBody,
            $hit,
            PREG_OFFSET_CAPTURE
        )) {
            return null;
        }
        $start = (int) $hit[2][1];
        if (!isset($methodBody[$start])) {
            return null;
        }
        if ($methodBody[$start] === '[') {
            $literal = $this->balancedArray($methodBody, $start);
        } else {
            $literal = $this->balancedArrayCall($methodBody, $start);
        }
        if ($literal === '') {
            return null;
        }
        $value = $this->literalPhpArray($literal);

        return is_array($value) ? $value : null;
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @param array<string, bool> $stack
     * @return array{known: bool, value: mixed}
     */
    private function parseShapeArray(array $tokens, $start, array $locals, $classSource, array $files, $depth, array $stack)
    {
        $count = count($tokens);
        if ($this->isToken($tokens[$start], T_ARRAY)) {
            $open = $start + 1;
            $closer = ')';
        } elseif ($tokens[$start] === '[') {
            $open = $start;
            $closer = ']';
        } else {
            return array('known' => false, 'value' => null);
        }
        if (!isset($tokens[$open]) || ($tokens[$open] !== '(' && $tokens[$open] !== '[')) {
            return array('known' => false, 'value' => null);
        }
        $result = array();
        $dropped = false;
        $i = $open + 1;
        while ($i < $count && $tokens[$i] !== $closer) {
            if ($tokens[$i] === ',') {
                $i++;
                continue;
            }
            $partEnd = $this->expressionEnd($tokens, $i, $count);
            $arrow = $this->arrowAt($tokens, $i, $partEnd);
            if ($arrow >= 0) {
                $key = $this->literalKey($tokens, $i, $arrow);
                $value = $this->resolveExpr($tokens, $arrow + 1, $partEnd, $locals, $classSource, $files, $depth, $stack);
                if ($key['known'] && $value['known']) {
                    $result[$key['value']] = $value['value'];
                } elseif ($key['known']) {
                    // Keep source-proven keys even when the value is a service/DB
                    // call. Dropping them left filter-only shells (teamFilters,
                    // kbFilters, notificationTab) that looked like the full contract.
                    $result[$key['value']] = $this->placeholderForUnresolvedExpr(
                        $tokens,
                        $arrow + 1,
                        $partEnd,
                        is_string($key['value']) ? $key['value'] : null
                    );
                    $dropped = true;
                }
            } else {
                $value = $this->resolveExpr($tokens, $i, $partEnd, $locals, $classSource, $files, $depth, $stack);
                if ($value['known']) {
                    $result[] = $value['value'];
                } else {
                    $dropped = true;
                }
            }
            $i = $partEnd;
            if (isset($tokens[$i]) && $tokens[$i] === ',') {
                $i++;
            }
        }
        if ($dropped && $result === array()) {
            return array('known' => false, 'value' => null, 'partial' => true);
        }
        return array('known' => true, 'value' => $result, 'partial' => $dropped);
    }

    /**
     * Structural placeholder for an unresolved array value. Uses the expression
     * shape and optional source key name — does not invent record fields.
     *
     * @param array<int, mixed> $tokens
     * @param string|null $fieldKey source array key when known (e.g. slaReady)
     * @return mixed
     */
    private function placeholderForUnresolvedExpr(array $tokens, $start, $end, $fieldKey = null)
    {
        $keyHint = $this->placeholderFromFieldKey($fieldKey);
        if ($keyHint !== null) {
            return $keyHint;
        }

        $text = '';
        for ($i = $start; $i < $end; $i++) {
            if (is_array($tokens[$i]) && isset($tokens[$i][1])) {
                $text .= $tokens[$i][1];
            } elseif (is_string($tokens[$i])) {
                $text .= $tokens[$i];
            }
        }
        $text = strtolower($text);
        if ($this->expressionLooksBoolean($tokens, $start, $end)
            || preg_match('/\b(is|can|has|should)[a-z0-9_]*\s*\(/', $text)
            || strpos($text, '&&') !== false
            || strpos($text, '||') !== false
        ) {
            return true;
        }
        if ($this->expressionLooksString($tokens, $start, $end)) {
            return '';
        }
        if (preg_match('/\b(get|list|find|fetch|load|search|query|all|rows|items|messages|timeline|products|teams|members|notifications|articles|categories|sections|reports|policies|calendars|rules|metrics|statuses|types|options|customers|companies)\w*\s*\(/', $text)) {
            return array();
        }
        if (preg_match('/\b(count|id|message_id|unread|total|page|per_page)\w*\s*\(/', $text)
            || preg_match('/\[[\'\"]id[\'\"]\]|\[[\'\"]message_id[\'\"]\]/', $text)) {
            return null;
        }
        // Associative payloads / option bags → empty object when encoded as JSON {}.
        return new \stdClass();
    }

    /**
     * Infer a typed placeholder from a source-proven response field name.
     *
     * @param string|null $fieldKey
     * @return mixed|null
     */
    private function placeholderFromFieldKey($fieldKey)
    {
        $key = strtolower(trim((string) $fieldKey));
        if ($key === '') {
            return null;
        }
        if (substr($key, -5) === 'ready'
            || substr($key, -7) === 'enabled'
            || strpos($key, 'can_') === 0
            || preg_match('/can(manage|view|report|edit|delete|create|update|admin|read|write)/', $key)
            || preg_match('/(^|_)(is|has|should)_[a-z0-9]+$/', $key)
            || preg_match('/(^|_)(is|has|should)[a-z0-9]+$/', $key)
        ) {
            return true;
        }
        if (substr($key, -3) === 'tab' || $key === 'active_tab' || $key === 'current_tab') {
            return 'overview';
        }
        if (preg_match(
            '/(policies|calendars|rules|reports|products|teams|customers|companies|statuses|states|types|metrics|zones|labels|details|overview|filters|options|items|rows|list)$/',
            $key
        )) {
            return array();
        }

        return null;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return bool
     */
    private function expressionLooksBoolean(array $tokens, $start, $end)
    {
        $hasBoolOp = false;
        $hasBoolCall = false;
        $onlyLiteral = true;
        for ($i = $start; $i < $end; $i++) {
            if ($this->isToken($tokens[$i], T_WHITESPACE)) {
                continue;
            }
            if ($this->isToken($tokens[$i], T_BOOLEAN_AND)
                || $this->isToken($tokens[$i], T_BOOLEAN_OR)
                || $this->isToken($tokens[$i], T_LOGICAL_AND)
                || $this->isToken($tokens[$i], T_LOGICAL_OR)
                || (is_string($tokens[$i]) && $tokens[$i] === '!')
            ) {
                $hasBoolOp = true;
                $onlyLiteral = false;
                continue;
            }
            if ($this->isToken($tokens[$i], T_STRING)) {
                $name = strtolower((string) $tokens[$i][1]);
                if (in_array($name, array('true', 'false'), true)) {
                    continue;
                }
                $onlyLiteral = false;
                if (preg_match('/^(is|can|has|should)[a-z0-9_]*$/', $name)) {
                    $hasBoolCall = true;
                }
                continue;
            }
            if ($this->isToken($tokens[$i], T_VARIABLE)
                || $this->isToken($tokens[$i], T_OBJECT_OPERATOR)
                || $this->isToken($tokens[$i], T_DOUBLE_COLON)
                || $this->isToken($tokens[$i], T_CONSTANT_ENCAPSED_STRING)
                || $this->isToken($tokens[$i], T_LNUMBER)
                || $this->isToken($tokens[$i], T_DNUMBER)
                || is_string($tokens[$i])
            ) {
                $onlyLiteral = false;
            }
        }

        // Bare true/false are boolean; method args like listPolicies(false) are not.
        if ($onlyLiteral) {
            return false;
        }

        return $hasBoolOp || $hasBoolCall;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return bool
     */
    private function expressionLooksString(array $tokens, $start, $end)
    {
        // Do not treat quoted array keys ($board['calendars']) as string expressions.
        if ($this->expressionIsArrayAccess($tokens, $start, $end)) {
            return false;
        }
        for ($i = $start; $i < $end; $i++) {
            if ($this->isToken($tokens[$i], T_STRING_CAST)) {
                return true;
            }
            if ($this->isToken($tokens[$i], T_STRING)) {
                $name = strtolower((string) $tokens[$i][1]);
                if (in_array($name, array(
                    'trim', 'ltrim', 'rtrim', 'strtolower', 'strtoupper', 'strval',
                    'sprintf', 'vsprintf',
                ), true)) {
                    return true;
                }
                if (in_array($name, array('getget', 'getpost', 'getvar', 'getheaderline', 'getheader'), true)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return bool
     */
    private function expressionIsArrayAccess(array $tokens, $start, $end)
    {
        $significant = array();
        for ($i = $start; $i < $end; $i++) {
            if ($this->isToken($tokens[$i], T_WHITESPACE)) {
                continue;
            }
            $significant[] = $tokens[$i];
        }
        $count = count($significant);
        if ($count < 4) {
            return false;
        }
        // $var['key'] or $var["key"]
        if (!$this->isToken($significant[0], T_VARIABLE)) {
            return false;
        }
        if ($significant[1] !== '[') {
            return false;
        }
        if ($significant[$count - 1] !== ']') {
            return false;
        }

        return true;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array{known: bool, value: mixed}
     */
    private function literalFallback(array $tokens, $start, $end, array $locals)
    {
        if ($start < $end && $tokens[$start] === '(' && $tokens[$end - 1] === ')') {
            $inner = 0;
            $wraps = true;
            for ($i = $start; $i < $end; $i++) {
                if ($tokens[$i] === '(') {
                    $inner++;
                } elseif ($tokens[$i] === ')') {
                    $inner--;
                    if ($inner === 0 && $i !== $end - 1) {
                        $wraps = false;
                        break;
                    }
                }
            }
            if ($wraps) {
                return $this->literalFallback($tokens, $start + 1, $end - 1, $locals);
            }
        }
        $colon = -1;
        $paren = 0;
        $brack = 0;
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i] === '(') {
                $paren++;
            } elseif ($tokens[$i] === ')') {
                $paren--;
            } elseif ($tokens[$i] === '[') {
                $brack++;
            } elseif ($tokens[$i] === ']') {
                $brack--;
            } elseif ($tokens[$i] === ':' && $paren === 0 && $brack === 0) {
                $colon = $i;
            }
        }
        if ($colon >= 0) {
            $else = $this->literalFallback($tokens, $colon + 1, $end, $locals);
            if ($else['known']) {
                return $else;
            }
            $elseTokens = array();
            for ($i = $colon + 1; $i < $end; $i++) {
                if (!$this->isToken($tokens[$i], T_WHITESPACE)) {
                    $elseTokens[] = $tokens[$i];
                }
            }
            if (count($elseTokens) === 1 && $this->isToken($elseTokens[0], T_VARIABLE)) {
                return array('known' => true, 'value' => '');
            }
            return $else;
        }
        $significant = array();
        for ($i = $start; $i < $end; $i++) {
            if (!$this->isToken($tokens[$i], T_WHITESPACE)) {
                $significant[] = $tokens[$i];
            }
        }
        if (count($significant) === 1) {
            $token = $significant[0];
            if ($this->isToken($token, T_CONSTANT_ENCAPSED_STRING)) {
                return array('known' => true, 'value' => $this->decodedStringToken($token[1]));
            }
            if ($this->isToken($token, T_LNUMBER)) {
                return array('known' => true, 'value' => (int) $token[1]);
            }
            if ($this->isToken($token, T_DNUMBER)) {
                return array('known' => true, 'value' => (float) $token[1]);
            }
            if ($this->isToken($token, T_STRING)) {
                $lower = strtolower($token[1]);
                if ($lower === 'true' || $lower === 'false' || $lower === 'null') {
                    return array('known' => true, 'value' => $lower === 'null' ? null : $lower === 'true');
                }
            }
            if ($this->isToken($token, T_VARIABLE)) {
                $name = substr($token[1], 1);
                if (array_key_exists($name, $locals)) {
                    return array('known' => true, 'value' => $locals[$name]);
                }
            }
        }
        if ($significant && (
            $this->isToken($significant[0], T_INT_CAST)
            || $this->isToken($significant[0], T_DOUBLE_CAST)
            || $this->isToken($significant[0], T_BOOL_CAST)
            || $this->isToken($significant[0], T_STRING_CAST)
        )) {
            $cast = $significant[0];
            if ($this->isToken($cast, T_INT_CAST)) {
                return array('known' => true, 'value' => 0);
            }
            if ($this->isToken($cast, T_DOUBLE_CAST)) {
                return array('known' => true, 'value' => 0.0);
            }
            if ($this->isToken($cast, T_BOOL_CAST)) {
                return array('known' => true, 'value' => false);
            }
            return array('known' => true, 'value' => '');
        }
        if (
            $significant
            && $this->isToken($significant[0], T_STRING)
            && strtolower($significant[0][1]) === 'max'
        ) {
            $sawZero = false;
            $sawIntCast = false;
            foreach ($significant as $token) {
                if ($this->isToken($token, T_LNUMBER) && (string) $token[1] === '0') {
                    $sawZero = true;
                }
                if ($this->isToken($token, T_INT_CAST)) {
                    $sawIntCast = true;
                }
            }
            if ($sawZero && $sawIntCast) {
                return array('known' => true, 'value' => 0);
            }
            $bound = null;
            foreach ($significant as $token) {
                if ($this->isToken($token, T_LNUMBER)) {
                    if ($bound !== null) {
                        $bound = null;
                        break;
                    }
                    $bound = (int) $token[1];
                }
            }
            if ($bound !== null && $bound >= 0 && $sawIntCast) {
                return array('known' => true, 'value' => $bound);
            }
        }
        if (
            $significant
            && $this->isToken($significant[0], T_STRING)
            && strtolower($significant[0][1]) === 'trim'
        ) {
            foreach ($significant as $token) {
                if ($this->isToken($token, T_STRING_CAST)) {
                    return array('known' => true, 'value' => '');
                }
            }
        }
        return array('known' => false, 'value' => null);
    }

    /**
     * @param array<int, mixed> $tokens
     */
    private function controlBodyClose(array $tokens, $index)
    {
        if (!isset($tokens[$index + 1]) || $tokens[$index + 1] !== '(') {
            return -1;
        }
        $close = $this->matchingCloser($tokens, $index + 1, '(', ')');
        if ($close < 0 || !isset($tokens[$close + 1]) || $tokens[$close + 1] !== '{') {
            return -1;
        }
        return $this->matchingCloser($tokens, $close + 1, '{', '}');
    }

    /**
     * @param array<int, mixed> $tokens
     */
    private function conditionalChainEnd(array $tokens, $bodyClose)
    {
        $end = $bodyClose;
        while (isset($tokens[$end + 1]) && ($this->isToken($tokens[$end + 1], T_ELSEIF) || $this->isToken($tokens[$end + 1], T_ELSE))) {
            if ($this->isToken($tokens[$end + 1], T_ELSEIF)) {
                $nextBody = $this->controlBodyClose($tokens, $end + 1);
                if ($nextBody < 0) {
                    return $end;
                }
                $end = $nextBody;
                continue;
            }
            if (isset($tokens[$end + 2]) && $this->isToken($tokens[$end + 2], T_IF)) {
                $nextBody = $this->controlBodyClose($tokens, $end + 2);
                if ($nextBody < 0) {
                    return $end;
                }
                $end = $nextBody;
                continue;
            }
            if (isset($tokens[$end + 2]) && $tokens[$end + 2] === '{') {
                $nextBody = $this->matchingCloser($tokens, $end + 2, '{', '}');
                if ($nextBody < 0) {
                    return $end;
                }
                $end = $nextBody;
                continue;
            }
            return $end;
        }
        return $end;
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     */
    /**
     * @param array<int, mixed> $tokens
     */
    private function rangeHasReturn(array $tokens, $start, $end)
    {
        for ($i = $start; $i <= $end; $i++) {
            if ($this->isToken($tokens[$i], T_RETURN)) {
                return true;
            }
        }
        return false;
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     */
    private function unsetMutatedLocals(array $tokens, $start, $end, array &$locals)
    {
        for ($i = $start; $i <= $end; $i++) {
            if (!$this->isToken($tokens[$i], T_VARIABLE) || $tokens[$i][1] === '$this') {
                continue;
            }
            $name = substr($tokens[$i][1], 1);
            // Full reassignment invalidates the local.
            if (isset($tokens[$i + 1]) && $tokens[$i + 1] === '=') {
                unset($locals[$name]);
                continue;
            }
            // Key writes like $data['requester'] = … in a skipped branch must
            // not wipe an already-resolved response envelope ($data).
            if (isset($tokens[$i + 1]) && $tokens[$i + 1] === '[') {
                if (!array_key_exists($name, $locals) || !is_array($locals[$name]) || isset($locals[$name]['__constructed'])) {
                    unset($locals[$name]);
                }
            }
        }
    }

    /**
     * Inside foreach/for/while, capture `$list[] = array(...)` item shapes so
     * collection keys survive as a one-element structural example.
     *
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @param array<string, string> $files
     * @param array<string, bool> $stack
     * @return array<string, array>
     */
    private function foreachAppendShapes(
        array $tokens,
        $start,
        $end,
        array $locals,
        $classSource,
        array $files,
        $depth,
        array $stack
    ) {
        // Resolve simple loop-local assignments first so item shapes keep
        // fields like event/description sourced from $row['…'] ternaries.
        $loopLocals = $locals;
        for ($i = $start; $i <= $end; $i++) {
            if (!$this->isToken($tokens[$i], T_VARIABLE) || $tokens[$i][1] === '$this') {
                continue;
            }
            if (!isset($tokens[$i + 1]) || $tokens[$i + 1] !== '=') {
                continue;
            }
            if (isset($tokens[$i + 1], $tokens[$i + 2]) && $tokens[$i + 1] === '[' ) {
                continue;
            }
            $name = substr($tokens[$i][1], 1);
            $exprEnd = $this->expressionEnd($tokens, $i + 2, $end + 1);
            $parsed = $this->resolveExpr(
                $tokens,
                $i + 2,
                $exprEnd,
                $loopLocals,
                $classSource,
                $files,
                $depth,
                $stack
            );
            if ($parsed['known']) {
                $loopLocals[$name] = $parsed['value'];
            } else {
                // Unresolved row field → empty string (scalar timeline/message
                // fields), not an object placeholder that pollutes keys.
                $loopLocals[$name] = '';
            }
            $i = max($i, $exprEnd - 1);
        }

        $found = array();
        for ($i = $start; $i <= $end; $i++) {
            if (!$this->isToken($tokens[$i], T_VARIABLE) || $tokens[$i][1] === '$this') {
                continue;
            }
            if (!isset($tokens[$i + 1], $tokens[$i + 2], $tokens[$i + 3])) {
                continue;
            }
            if ($tokens[$i + 1] !== '[' || $tokens[$i + 2] !== ']' || $tokens[$i + 3] !== '=') {
                continue;
            }
            $name = substr($tokens[$i][1], 1);
            $exprEnd = $this->expressionEnd($tokens, $i + 4, $end + 1);
            $parsed = $this->resolveExpr(
                $tokens,
                $i + 4,
                $exprEnd,
                $loopLocals,
                $classSource,
                $files,
                $depth,
                $stack
            );
            if (!$parsed['known'] || !is_array($parsed['value']) || isset($parsed['value']['__constructed'])) {
                continue;
            }
            if ($this->shapeIsList($parsed['value'])) {
                continue;
            }
            // Prefer the richest associative item seen in the loop.
            if (!isset($found[$name]) || count($parsed['value']) >= count($found[$name])) {
                $found[$name] = $parsed['value'];
            }
            $i = max($i, $exprEnd - 1);
        }

        return $found;
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     * @return string
     */
    private function conditionTruth(array $tokens, $index, array $locals)
    {
        if (!isset($tokens[$index + 1]) || $tokens[$index + 1] !== '(') {
            return 'unknown';
        }
        $close = $this->matchingCloser($tokens, $index + 1, '(', ')');
        if ($close < 0) {
            return 'unknown';
        }
        $condition = array_slice($tokens, $index + 2, $close - ($index + 2));
        $negated = false;
        if ($condition && $condition[0] === '!') {
            $negated = true;
            array_shift($condition);
        }
        $membership = $this->inArrayTruth($condition, $locals);
        if ($membership !== 'unknown') {
            if (!$negated) {
                return $membership;
            }
            return $membership === 'true' ? 'false' : 'true';
        }
        if ($negated) {
            return 'unknown';
        }
        if (count($condition) === 1 && $this->isToken($condition[0], T_VARIABLE)) {
            $name = substr($condition[0][1], 1);
            if (!array_key_exists($name, $locals)) {
                return 'unknown';
            }
            $value = $locals[$name];
            if ($value === false || $value === null || $value === '' || $value === 0) {
                return 'false';
            }
            if ($value === true) {
                return 'true';
            }
            return 'unknown';
        }
        if (count($condition) === 3 && $this->isToken($condition[0], T_VARIABLE) &&
            ($this->isToken($condition[1], T_IS_IDENTICAL) || $this->isToken($condition[1], T_IS_NOT_IDENTICAL))) {
            $name = substr($condition[0][1], 1);
            if (!array_key_exists($name, $locals)) {
                return 'unknown';
            }
            $expected = $this->conditionLiteral($condition[2]);
            if ($expected === array()) {
                return 'unknown';
            }
            $same = $locals[$name] === $expected['value'];
            $result = $this->isToken($condition[1], T_IS_IDENTICAL) ? $same : !$same;
            return $result ? 'true' : 'false';
        }
        return 'unknown';
    }

    /**
     * @param mixed $token
     * @return array{value: mixed}|array
     */
    private function conditionLiteral($token)
    {
        if ($this->isToken($token, T_CONSTANT_ENCAPSED_STRING)) {
            return array('value' => $this->decodedStringToken($token[1]));
        }
        if ($this->isToken($token, T_LNUMBER)) {
            return array('value' => (int) $token[1]);
        }
        if ($this->isToken($token, T_STRING)) {
            $lower = strtolower($token[1]);
            if ($lower === 'null') {
                return array('value' => null);
            }
            if ($lower === 'true') {
                return array('value' => true);
            }
            if ($lower === 'false') {
                return array('value' => false);
            }
        }
        return array();
    }

    /**
     * @param array<int, mixed> $condition
     * @param array<string, mixed> $locals
     * @return string
     */
    private function inArrayTruth(array $condition, array $locals)
    {
        if (count($condition) < 6 || !$this->isToken($condition[0], T_STRING) || strtolower($condition[0][1]) !== 'in_array') {
            return 'unknown';
        }
        if ($condition[1] !== '(' || !$this->isToken($condition[2], T_VARIABLE) || $condition[3] !== ',' || !$this->isToken($condition[4], T_ARRAY) || $condition[5] !== '(') {
            return 'unknown';
        }
        $name = substr($condition[2][1], 1);
        if (!array_key_exists($name, $locals)) {
            return 'unknown';
        }
        $values = array();
        $index = 6;
        $count = count($condition);
        while ($index < $count && $condition[$index] !== ')') {
            if ($condition[$index] === ',') {
                $index++;
                continue;
            }
            $literal = $this->conditionLiteral($condition[$index]);
            if ($literal === array()) {
                return 'unknown';
            }
            $values[] = $literal['value'];
            $index++;
        }
        return in_array($locals[$name], $values, true) ? 'true' : 'false';
    }

    /**
     * @param array<int, mixed> $tokens
     * @param array<string, mixed> $locals
     */
    private function skipStaticallyFalseIf(array $tokens, $ifIndex, array $locals)
    {
        if (!isset($tokens[$ifIndex + 1]) || $tokens[$ifIndex + 1] !== '(') {
            return -1;
        }
        $close = $this->matchingCloser($tokens, $ifIndex + 1, '(', ')');
        if ($close < 0) {
            return -1;
        }
        $condition = array_slice($tokens, $ifIndex + 2, $close - ($ifIndex + 2));
        $false = false;
        if (count($condition) >= 1 && $this->isToken($condition[0], T_VARIABLE)) {
            $name = substr($condition[0][1], 1);
            if (array_key_exists($name, $locals) && $locals[$name] === false) {
                $false = count($condition) === 1 || (isset($condition[1]) && $this->isToken($condition[1], T_BOOLEAN_AND));
            }
        }
        if (!$false || !isset($tokens[$close + 1]) || $tokens[$close + 1] !== '{') {
            return -1;
        }
        $end = $this->matchingCloser($tokens, $close + 1, '{', '}');
        if ($end < 0) {
            return -1;
        }
        $next = $end + 1;
        if (isset($tokens[$next]) && $this->isToken($tokens[$next], T_ELSE)) {
            return $next;
        }
        return $end;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array{method: string, args: array<int, array>, width: int}|null
     */
    private function methodCallAt(array $tokens, $index)
    {
        if (!isset($tokens[$index]) || !$this->isToken($tokens[$index], T_VARIABLE) || $tokens[$index][1] !== '$this') {
            return null;
        }
        if (!isset($tokens[$index + 1], $tokens[$index + 2], $tokens[$index + 3])) {
            return null;
        }
        if (!$this->isObjectOperator($tokens[$index + 1]) || !$this->isToken($tokens[$index + 2], T_STRING) || $tokens[$index + 3] !== '(') {
            return null;
        }
        $args = $this->splitArguments($tokens, $index + 3);
        $close = $this->matchingCloser($tokens, $index + 3, '(', ')');
        return array(
            'method' => $tokens[$index + 2][1],
            'args' => $args,
            'width' => $close < 0 ? 4 : ($close - $index + 1),
        );
    }

    private function methodReturnsString($classSource, $method)
    {
        $body = $this->methodBody($classSource, $method);
        if ($body === '' || stripos($body, 'return') === false || preg_match('/\breturn\s+(?:array\s*\(|\[)/i', $body)) {
            return false;
        }
        return preg_match('/\breturn\b[\s\S]{0,180}\b(?:string\)|trim\s*\()/i', $body) === 1;
    }

    /**
     * Parameter text inside function name(...), including nested array().
     *
     * @return string|null
     */
    private function parameterSignature($source, $method)
    {
        if (!preg_match('/function\s+' . preg_quote($method, '/') . '\s*\(/i', $source, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }
        $open = (int) $match[0][1] + strlen($match[0][0]) - 1;
        $depth = 0;
        $quote = '';
        $length = strlen($source);
        for ($i = $open; $i < $length; $i++) {
            $c = $source[$i];
            if ($quote !== '') {
                if ($c === '\\') {
                    $i++;
                    continue;
                }
                if ($c === $quote) {
                    $quote = '';
                }
                continue;
            }
            if ($c === "'" || $c === '"') {
                $quote = $c;
                continue;
            }
            if ($c === '(') {
                $depth++;
            } elseif ($c === ')') {
                $depth--;
                if ($depth === 0) {
                    return substr($source, $open + 1, $i - $open - 1);
                }
            }
        }
        return null;
    }

    /**
     * @return array<int, array{name: string, has_default: bool, default: mixed}>
     */
    private function methodParameters($source, $method)
    {
        $list = $this->parameterSignature($source, $method);
        if ($list === null) {
            return array();
        }
        $parameters = array();
        foreach ($this->splitSignatureList($list) as $part) {
            if (!preg_match('/\$([A-Za-z_][A-Za-z0-9_]*)(?:\s*=\s*(.+))?$/', trim($part), $param)) {
                continue;
            }
            $row = array('name' => $param[1], 'has_default' => false, 'default' => null, 'is_array' => false);
            $partTrim = trim($part);
            if (preg_match('/(^|\W)array\s+\$' . preg_quote($param[1], '/') . '\b/', $partTrim)) {
                $row['is_array'] = true;
            }
            if (isset($param[2])) {
                $default = strtolower(trim($param[2]));
                if ($default === 'true' || $default === 'false' || $default === 'null') {
                    $row['has_default'] = true;
                    $row['default'] = $default === 'null' ? null : $default === 'true';
                } elseif (preg_match('/^-?[0-9]+$/', $default)) {
                    $row['has_default'] = true;
                    $row['default'] = (int) $default;
                } elseif (preg_match('/^([\'"])(.*)\1$/', trim($param[2]), $quoted)) {
                    $row['has_default'] = true;
                    $row['default'] = $quoted[2];
                } elseif (preg_match('/^array\s*\(\s*\)$/', $default) || $default === '[]') {
                    $row['has_default'] = true;
                    $row['default'] = array();
                    $row['is_array'] = true;
                }
            }
            $parameters[] = $row;
        }
        return $parameters;
    }

    /**
     * @return array<int, string>
     */
    private function splitSignatureList($list)
    {
        $parts = array();
        $current = '';
        $depth = 0;
        $length = strlen($list);
        for ($i = 0; $i < $length; $i++) {
            $c = $list[$i];
            if ($c === '(' || $c === '[') {
                $depth++;
            } elseif ($c === ')' || $c === ']') {
                $depth--;
            }
            if ($c === ',' && $depth === 0) {
                $parts[] = $current;
                $current = '';
                continue;
            }
            $current .= $c;
        }
        if (trim($current) !== '') {
            $parts[] = $current;
        }
        return $parts;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array<int, array<int, mixed>>
     */
    private function splitArguments(array $tokens, $openIndex)
    {
        $args = array();
        $current = array();
        $depth = 0;
        $count = count($tokens);
        for ($i = $openIndex; $i < $count; $i++) {
            $token = $tokens[$i];
            if ($token === '(' || $token === '[' || $token === '{') {
                if (!($token === '(' && $i === $openIndex && $depth === 0)) {
                    $current[] = $token;
                }
                $depth++;
                continue;
            }
            if ($token === ')' || $token === ']' || $token === '}') {
                $depth--;
                if ($depth === 0) {
                    if ($current) {
                        $args[] = $current;
                    }
                    break;
                }
                $current[] = $token;
                continue;
            }
            if ($token === ',' && $depth === 1) {
                $args[] = $current;
                $current = array();
                continue;
            }
            if ($depth >= 1) {
                $current[] = $token;
            }
        }
        return $args;
    }

    /**
     * @param array<int, mixed> $tokens
     */
    private function expressionEnd(array $tokens, $start, $limit)
    {
        $paren = 0;
        $brack = 0;
        $brace = 0;
        for ($i = $start; $i < $limit; $i++) {
            $token = $tokens[$i];
            if ($token === '(') {
                $paren++;
            } elseif ($token === ')') {
                if ($paren === 0 && $brack === 0 && $brace === 0) {
                    return $i;
                }
                $paren--;
            } elseif ($token === '[') {
                $brack++;
            } elseif ($token === ']') {
                if ($paren === 0 && $brack === 0 && $brace === 0) {
                    return $i;
                }
                $brack--;
            } elseif ($token === '{') {
                $brace++;
            } elseif ($token === '}') {
                if ($paren === 0 && $brack === 0 && $brace === 0) {
                    return $i;
                }
                $brace--;
            } elseif (($token === ',' || $token === ';') && $paren === 0 && $brack === 0 && $brace === 0) {
                return $i;
            }
        }
        return $limit;
    }

    /**
     * @param array<int, mixed> $tokens
     */
    private function arrowAt(array $tokens, $start, $end)
    {
        $paren = 0;
        $brack = 0;
        for ($i = $start; $i < $end; $i++) {
            if ($tokens[$i] === '(') {
                $paren++;
            } elseif ($tokens[$i] === ')') {
                $paren--;
            } elseif ($tokens[$i] === '[') {
                $brack++;
            } elseif ($tokens[$i] === ']') {
                $brack--;
            } elseif ($this->isToken($tokens[$i], T_DOUBLE_ARROW) && $paren === 0 && $brack === 0) {
                return $i;
            }
        }
        return -1;
    }

    /**
     * @param array<int, mixed> $tokens
     * @return array{known: bool, value: mixed}
     */
    private function literalKey(array $tokens, $start, $end)
    {
        for ($i = $start; $i < $end; $i++) {
            if ($this->isToken($tokens[$i], T_CONSTANT_ENCAPSED_STRING)) {
                return array('known' => true, 'value' => $this->decodedStringToken($tokens[$i][1]));
            }
            if ($this->isToken($tokens[$i], T_LNUMBER)) {
                return array('known' => true, 'value' => (int) $tokens[$i][1]);
            }
        }
        return array('known' => false, 'value' => null);
    }

    /**
     * @param array<int, mixed> $tokens
     */
    private function matchingCloser(array $tokens, $openIndex, $open, $close)
    {
        $depth = 0;
        $count = count($tokens);
        for ($i = $openIndex; $i < $count; $i++) {
            if ($tokens[$i] === $open) {
                $depth++;
            } elseif ($tokens[$i] === $close) {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }
        return -1;
    }

    private function decodedStringToken($raw)
    {
        $quote = substr($raw, 0, 1);
        $inside = substr($raw, 1, -1);
        if ($quote === '\'') {
            return str_replace(array("\\'", '\\\\'), array("'", '\\'), $inside);
        }
        return stripcslashes($inside);
    }

    /**
     * @return array<int, mixed>
     */
    private function shapeTokens($body)
    {
        $cacheKey = $this->cacheKey('tokens', $body);
        if (isset($this->parseCache[$cacheKey]) && is_array($this->parseCache[$cacheKey])) {
            return $this->parseCache[$cacheKey];
        }
        $tokens = token_get_all('<?php ' . $body);
        $clean = array();
        foreach ($tokens as $token) {
            if (is_array($token) && in_array($token[0], array(T_WHITESPACE, T_COMMENT, T_DOC_COMMENT, T_OPEN_TAG), true)) {
                continue;
            }
            $clean[] = $token;
        }
        return $this->rememberParse($cacheKey, $clean);
    }

    /**
     * @param mixed $token
     */
    private function isToken($token, $kind)
    {
        return is_array($token) && $token[0] === $kind;
    }

    /**
     * @param mixed $token
     */
    private function isObjectOperator($token)
    {
        return $token === '->' || (is_array($token) && defined('T_OBJECT_OPERATOR') && $token[0] === T_OBJECT_OPERATOR);
    }

    private function methodBody($source, $function)
    {
        $cacheKey = $this->cacheKey('body', $source, $function);
        if ($source !== '' && $function !== '' && isset($this->parseCache[$cacheKey]) && is_string($this->parseCache[$cacheKey])) {
            return $this->parseCache[$cacheKey];
        }
        $body = $this->readMethodBody($source, $function);
        if ($source !== '' && $function !== '') {
            $this->rememberParse($cacheKey, $body);
        }
        return $body;
    }

    private function readMethodBody($source, $function)
    {
        if ($source === '' || !preg_match('/\bfunction\s+' . preg_quote($function, '/') . '\s*\(/i', $source, $hit, PREG_OFFSET_CAPTURE)) {
            return '';
        }
        $offset = (int) $hit[0][1];
        $tokens = token_get_all('<?php ' . substr($source, $offset));
        $capturing = false;
        $depth = 0;
        $body = '';
        foreach ($tokens as $token) {
            if (is_array($token)) {
                if ($capturing) {
                    $body .= $token[1];
                }
                continue;
            }
            if ($token === '{') {
                $depth++;
                $capturing = true;
            } elseif ($capturing && $token === '}') {
                $depth--;
                if ($depth === 0) {
                    return $body;
                }
            }
            if ($capturing) {
                $body .= $token;
            }
        }
        return ''; // Incomplete methods are not eligible for publication.
    }
}
