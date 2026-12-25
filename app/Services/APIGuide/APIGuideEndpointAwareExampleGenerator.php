<?php

namespace App\Services\APIGuide;

/**
 * Shared endpoint-aware illustrative example JSON generator.
 *
 * Priority consumers should still prefer verified / OpenAPI / PHP-inferred
 * contracts. This class:
 * - hydrates known field names with realistic dummy values
 * - builds semantic illustrative payloads when structure is unknown
 *
 * Never reads business databases. Never claims illustrative values are verified.
 * PHP 7.4.33 compatible.
 */
class APIGuideEndpointAwareExampleGenerator
{
    const DISCLAIMER = 'Example response for demonstration. Actual response structure and values may differ.';

    /**
     * @param array<string, mixed> $context method, path, name, status_code, parameters, module_slug, existing_json
     * @return array{json:string,intent:string,resource:string,hydrated:bool,source:string}
     */
    public function generate(array $context)
    {
        $method = strtoupper(trim((string) ($context['method'] ?? 'GET')));
        $path = trim((string) ($context['path'] ?? ''));
        $name = trim((string) ($context['name'] ?? ''));
        $code = (int) ($context['status_code'] ?? 200);
        $existing = isset($context['existing_json']) ? $context['existing_json'] : null;
        $classification = $this->classify($method, $path, $name);
        $intent = $classification['intent'];
        $resource = $classification['resource'];

        $decoded = null;
        if (is_string($existing) && trim($existing) !== '') {
            $tmp = json_decode($existing, true);
            if (is_array($tmp)) {
                $decoded = $tmp;
            }
        } elseif (is_array($existing)) {
            $decoded = $existing;
        }

        if (is_array($decoded) && $this->hasUsefulShape($decoded)
            && !$this->shouldPreferSemantic($decoded, $intent, $resource)
        ) {
            $hydrated = $this->hydrateValue($decoded, $method, $path, $resource, $intent, 0);
            $json = $this->encode($hydrated);
            // If hydration still left a shallow generic template, fall through to semantic.
            if (!$this->isShallowTemplate(json_decode($json, true))) {
                return array(
                    'json' => $json,
                    'intent' => $intent,
                    'resource' => $resource,
                    'hydrated' => true,
                    'source' => APIGuideResponseContractBuilder::SOURCE_PHP,
                );
            }
        }

        if ($code >= 400) {
            $payload = array(
                'success' => false,
                'message' => 'Illustrative error for ' . $method . ' ' . $path,
                'errors' => array(
                    'field' => array('Example validation message.'),
                ),
            );
        } else {
            $payload = $this->semanticPayload($method, $path, $name, $intent, $resource, $code, $context);
        }

        return array(
            'json' => $this->encode($payload),
            'intent' => $intent,
            'resource' => $resource,
            'hydrated' => false,
            'source' => APIGuideResponseContractBuilder::SOURCE_ILLUSTRATIVE,
        );
    }

    /**
     * @param string $method
     * @param string $path
     * @param string $name
     * @return array{intent:string,resource:string,tokens:array}
     */
    public function classify($method, $path, $name)
    {
        $method = strtoupper(trim((string) $method));
        $path = strtolower(trim((string) $path));
        $name = strtolower(trim((string) $name));
        $hay = $path . ' ' . $name;
        $tokens = preg_split('#[^a-z0-9]+#', $path, -1, PREG_SPLIT_NO_EMPTY);
        if (!is_array($tokens)) {
            $tokens = array();
        }
        $resource = 'resource';
        foreach (array_reverse($tokens) as $token) {
            if ($token === '' || strpos($token, '{') !== false || ctype_digit($token)) {
                continue;
            }
            if (preg_match('#^v\d+$#', $token) || in_array($token, array('api', 'v1', 'v2', 'v3'), true)) {
                continue;
            }
            if (in_array($token, array(
                'create', 'update', 'delete', 'list', 'index', 'show', 'store', 'search',
                'export', 'import', 'editor', 'preview', 'summary', 'activity', 'conversation',
                'attachments', 'members', 'status', 'enable', 'disable', 'clone', 'test',
                'incoming', 'open', 'all',
            ), true)) {
                continue;
            }
            $resource = $token;
            break;
        }
        if (preg_match('#/([a-z0-9_\-]+)(?:/\{[^}]+\})?$#i', $path, $m)) {
            $last = strtolower($m[1]);
            if (!in_array($last, array(
                'create', 'editor', 'preview', 'summary', 'activity', 'conversation',
                'attachments', 'members', 'status', 'enable', 'disable', 'clone', 'test',
                'export', 'list', 'index', 'show', 'incoming',
            ), true)) {
                $resource = $last;
            }
        }
        // Prefer parent resource for .../employees/list style paths.
        if (preg_match('#/([a-z0-9_\-]+)/(list|index|show|editor|preview|summary)(?:/|$)#i', $path, $m)) {
            $resource = strtolower($m[1]);
        }

        $intent = 'generic';
        if ($method === 'DELETE' || strpos($hay, 'delete') !== false || strpos($hay, 'destroy') !== false) {
            $intent = 'delete';
        } elseif (strpos($hay, 'login') !== false || strpos($hay, 'auth') !== false || strpos($hay, 'token') !== false || strpos($hay, 'otp') !== false) {
            $intent = 'auth';
        } elseif (strpos($hay, 'upload') !== false || strpos($hay, 'attachment') !== false || strpos($hay, 'file') !== false || strpos($hay, 'media') !== false) {
            $intent = $method === 'GET' ? 'file_list' : 'upload';
        } elseif ($method === 'GET' && (strpos($hay, 'editor') !== false || strpos($hay, 'preview') !== false)) {
            $intent = 'editor';
        } elseif (strpos($hay, 'dashboard') !== false || strpos($hay, 'statistic') !== false || strpos($hay, 'analytics') !== false || strpos($hay, 'performance') !== false || strpos($hay, 'funnel') !== false || (strpos($hay, 'summary') !== false && $method === 'GET' && strpos($hay, 'ticket') === false)) {
            $intent = 'dashboard';
        } elseif (strpos($hay, 'report') !== false || strpos($hay, 'export') !== false) {
            $intent = 'report';
        } elseif (strpos($hay, 'setting') !== false || strpos($hay, 'config') !== false || strpos($hay, 'preference') !== false) {
            $intent = 'settings';
        } elseif (strpos($hay, 'metadata') !== false || strpos($hay, 'lookup') !== false || strpos($hay, 'option') !== false || strpos($hay, 'enum') !== false) {
            $intent = 'metadata';
        } elseif (strpos($hay, 'search') !== false || strpos($hay, 'filter') !== false || strpos($hay, 'query') !== false) {
            $intent = 'search';
        } elseif ($method === 'GET' && preg_match('#/\{[^}]+\}$#', $path)) {
            $intent = 'detail';
        } elseif ($method === 'GET') {
            $intent = 'list';
        } elseif ($method === 'POST' && (strpos($hay, 'create') !== false || !preg_match('#/\{[^}]+\}#', $path))) {
            $intent = (strpos($hay, 'clone') !== false || strpos($hay, 'enable') !== false || strpos($hay, 'disable') !== false || strpos($hay, 'test') !== false || strpos($hay, 'status') !== false || strpos($hay, 'assign') !== false || strpos($hay, 'reply') !== false || strpos($hay, 'note') !== false)
                ? 'action'
                : 'create';
        } elseif ($method === 'POST') {
            $intent = 'action';
        } elseif ($method === 'PUT' || $method === 'PATCH') {
            $intent = 'update';
        }

        // Ticket summary is detail-like statistics of one ticket.
        if (strpos($hay, 'ticket') !== false && strpos($hay, 'summary') !== false) {
            $intent = 'detail';
            $resource = 'ticket_summary';
        }
        if (strpos($hay, 'notif') !== false) {
            $resource = 'notifications';
            if ($method === 'GET') {
                $intent = 'list';
            }
        }
        if (strpos($hay, 'knowledge') !== false || strpos($hay, 'article') !== false) {
            $resource = strpos($hay, 'editor') !== false ? 'article_editor' : 'articles';
        }
        if (strpos($hay, 'email-template') !== false || strpos($hay, 'email_template') !== false) {
            $resource = strpos($hay, 'editor') !== false ? 'email_template_editor' : 'email_templates';
        }
        if (strpos($hay, 'internal-note') !== false || strpos($hay, 'internal_note') !== false) {
            $resource = 'internal_notes';
            $intent = $method === 'GET' ? 'list' : 'create';
        }
        if (strpos($hay, 'team') !== false) {
            $resource = strpos($hay, 'member') !== false ? 'team_members' : 'teams';
        }
        if (strpos($hay, 'product') !== false && strpos($hay, 'metadata') !== false) {
            $resource = 'products';
            $intent = 'metadata';
        }
        if (strpos($hay, 'categor') !== false && strpos($hay, 'metadata') !== false) {
            $resource = 'categories';
            $intent = 'metadata';
        }

        return array(
            'intent' => $intent,
            'resource' => $resource,
            'tokens' => $tokens,
        );
    }

    /**
     * True when JSON is missing, empty, generic, or mostly blank placeholders.
     *
     * @param string|null $json
     * @param string $description
     * @return bool
     */
    public function isLowInformation($json, $description = '')
    {
        $description = (string) $description;
        $json = trim((string) $json);
        if ($json === '' || $json === '{}' || $json === '[]' || $json === 'null') {
            return true;
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return true;
        }
        if ($this->isGenericEnvelope($decoded)) {
            return true;
        }
        if ($this->blankRatio($decoded) >= 0.55) {
            return true;
        }
        // Tiny payloads with no useful keys.
        $encoded = json_encode($decoded);
        if (is_string($encoded) && strlen($encoded) < 40 && !$this->hasUsefulShape($decoded)) {
            return true;
        }
        // Old shallow illustrative template.
        if (stripos($description, 'illustrative') !== false
            && isset($decoded['data']['name'])
            && is_string($decoded['data']['name'])
            && stripos($decoded['data']['name'], 'Example ') === 0
            && count((array) $decoded['data']) <= 2
        ) {
            return true;
        }
        if ($this->isShallowTemplate($decoded)) {
            return true;
        }
        // Mistyped Ready/Tab fields and thin illustrative collections are repaired
        // only during NEW ZIP import (refineResponseExample), never used here to
        // force re-illustration of previously stored catalogue examples on Send.

        return false;
    }

    /**
     * Detect prior generator fallback rows like {"id":1,"name":"Accounts 1","status":"active"}.
     *
     * @param mixed $decoded
     * @return bool
     */
    public function isShallowTemplate($decoded)
    {
        if (!is_array($decoded)) {
            return false;
        }
        $items = array();
        if ($this->isList($decoded)) {
            $items = $decoded;
        } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
            if ($this->isList($decoded['data'])) {
                $items = $decoded['data'];
            } elseif ($this->isShallowObject($decoded['data'])) {
                return true;
            }
        }
        if (!$items) {
            return false;
        }
        $shallow = 0;
        foreach ($items as $item) {
            if ($this->isShallowObject($item)) {
                $shallow++;
            }
        }

        return $shallow > 0 && $shallow === count($items);
    }

    /**
     * @param mixed $item
     * @return bool
     */
    protected function isShallowObject($item)
    {
        if (!is_array($item) || $this->isList($item)) {
            return false;
        }
        $keys = array_keys($item);
        sort($keys);
        if ($keys !== array('id', 'name', 'status') && $keys !== array('id', 'name')
            && $keys !== array('id', 'status') && $keys !== array('name', 'status')
        ) {
            // Also treat numbered generic names with only a few keys as shallow.
            if (count($keys) > 4) {
                return false;
            }
            if (!isset($item['name']) || !is_string($item['name'])) {
                return false;
            }
            if (!preg_match('/^.+\s+\d+$/', trim($item['name']))
                && stripos($item['name'], 'Example ') !== 0
            ) {
                return false;
            }
        }
        if (isset($item['name']) && is_string($item['name'])) {
            $name = trim($item['name']);
            if (preg_match('/^.+\s+\d+$/', $name) || stripos($name, 'Example ') === 0) {
                return true;
            }
            // Exact three-key generic objects with non-business names.
            if ($keys === array('id', 'name', 'status')
                && !preg_match('/(ticket|invoice|order|employee|customer|product|lead)/i', $name)
            ) {
                return true;
            }
        }

        return $keys === array('id', 'name', 'status')
            || $keys === array('id', 'name');
    }

    /**
     * Prefer a fresh semantic payload when the stored shape mismatches intent.
     *
     * @param array $decoded
     * @param string $intent
     * @param string $resource
     * @return bool
     */
    protected function shouldPreferSemantic(array $decoded, $intent, $resource)
    {
        if ($this->isShallowTemplate($decoded)) {
            return true;
        }
        $data = isset($decoded['data']) ? $decoded['data'] : $decoded;
        if (in_array($intent, array('editor', 'dashboard', 'metadata', 'auth', 'upload', 'delete', 'settings', 'report'), true)) {
            if (is_array($data) && $this->isList($data)) {
                return true;
            }
            if ($intent === 'editor' && is_array($data) && !isset($data['body_html']) && !isset($data['placeholders'])) {
                return true;
            }
            if ($intent === 'dashboard' && is_array($data) && !isset($data['open_count']) && !isset($data['by_priority']) && !isset($data['resolved_today'])) {
                return true;
            }
        }
        if (($resource === 'article_editor' || $resource === 'email_template_editor')
            && is_array($data) && $this->isList($data)
        ) {
            return true;
        }

        return false;
    }

    /**
     * Preserve verified / OpenAPI documented examples and informative non-empty bodies.
     *
     * @param string $description
     * @param string|null $json
     * @return bool
     */
    public function shouldPreserve($description, $json)
    {
        $description = (string) $description;
        $source = '';
        if (preg_match('/\[contract_source=([a-z_]+)\]/i', $description, $m)) {
            $source = strtolower($m[1]);
        }
        if (in_array($source, array('verified_example', 'openapi_example'), true)) {
            return true;
        }
        if (stripos($description, 'manual') !== false || stripos($description, 'verified') !== false) {
            if (!$this->isLowInformation($json, $description)) {
                return true;
            }
        }
        if ($source === 'openapi_schema' && !$this->isLowInformation($json, $description)) {
            return true;
        }
        // Keep informative php_inferred / curated bodies.
        if (!$this->isLowInformation($json, $description)) {
            return true;
        }

        return false;
    }

    /**
     * @param mixed $value
     * @return bool
     */
    protected function hasUsefulShape($value)
    {
        if (!is_array($value)) {
            return false;
        }
        if ($this->isList($value)) {
            return count($value) > 0 && $this->hasUsefulShape($value[0]);
        }
        foreach ($value as $k => $v) {
            if (is_string($k) && $k !== '' && !is_numeric($k)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array $decoded
     * @return bool
     */
    protected function isGenericEnvelope(array $decoded)
    {
        $keys = array_keys($decoded);
        sort($keys);
        if ($keys === array('data', 'success') || $keys === array('data', 'status')
            || $keys === array('message', 'status') || $keys === array('message', 'success')
        ) {
            $data = isset($decoded['data']) ? $decoded['data'] : null;
            if ($data === array() || $data === new \stdClass() || $data === null
                || (is_array($data) && !$this->isList($data) && count($data) === 0)
            ) {
                return true;
            }
            if (is_array($data) && !$this->isList($data) && count($data) <= 2
                && isset($data['id']) && isset($data['name'])
                && is_string($data['name']) && stripos($data['name'], 'Example ') === 0
            ) {
                return true;
            }
        }
        if ($decoded === array('success' => true) || $decoded === array('status' => true)
            || $decoded === array('success' => true, 'data' => array())
            || $decoded === array('status' => true, 'data' => array())
        ) {
            return true;
        }

        return false;
    }

    /**
     * @param mixed $value
     * @return float
     */
    protected function blankRatio($value)
    {
        $stats = array('blank' => 0, 'total' => 0);
        $this->countBlanks($value, $stats, 0);
        if ($stats['total'] <= 0) {
            return 1.0;
        }

        return $stats['blank'] / $stats['total'];
    }

    /**
     * @param mixed $value
     * @param array{blank:int,total:int} $stats
     * @param int $depth
     */
    protected function countBlanks($value, array &$stats, $depth)
    {
        if ($depth > 8) {
            return;
        }
        if (is_array($value)) {
            if ($value === array()) {
                $stats['total']++;
                $stats['blank']++;
                return;
            }
            foreach ($value as $v) {
                $this->countBlanks($v, $stats, $depth + 1);
            }
            return;
        }
        $stats['total']++;
        // 0 / false are valid API values; only null/blank strings count as unresolved.
        if ($value === null || $value === '') {
            $stats['blank']++;
        }
    }

    /**
     * @param mixed $value
     * @param string $method
     * @param string $path
     * @param string $resource
     * @param string $intent
     * @param int $depth
     * @param string|int|null $key
     * @return mixed
     */
    public function hydrateValue($value, $method, $path, $resource, $intent, $depth = 0, $key = null)
    {
        if ($depth > 10) {
            return $value;
        }

        // Coerce mis-typed placeholders (e.g. slaReady/slaTab wrongly stored as
        // generic record arrays) back to source-implied scalar types in memory.
        $coerced = $this->coerceScalarFieldByName($key, $value);
        if ($coerced['matched']) {
            return $coerced['value'];
        }

        if (is_array($value)) {
            if ($this->isList($value)) {
                if (count($value) === 0) {
                    $keyLower = strtolower((string) $key);
                    // Top-level or nested empty data[] for list/read endpoints.
                    if ($keyLower === 'data' && in_array($intent, array('list', 'read', 'search'), true)) {
                        return array(
                            $this->sampleItemForResource($resource, $intent, $path, $keyLower, 0),
                            $this->sampleItemForResource($resource, $intent, $path, $keyLower, 1),
                        );
                    }
                    if ($keyLower === 'statuses') {
                        return array(
                            'open' => 'Open',
                            'pending' => 'Pending',
                            'resolved' => 'Resolved',
                            'closed' => 'Closed',
                        );
                    }
                    if ($this->fieldNameImpliesBoolean($keyLower)
                        || in_array($keyLower, array('ready', 'catalog', 'portalcontext', 'can_manage', 'notificationcanadmin', 'persistence_ready'), true)
                        || strpos($keyLower, 'can_') === 0
                    ) {
                        return true;
                    }
                    if ($this->fieldNameImpliesTab($keyLower)) {
                        return 'overview';
                    }
                    $staticList = $this->sourceStaticListForField($keyLower, $path, $resource);
                    if ($staticList !== null) {
                        return $staticList;
                    }
                    $dynamicList = $this->sourceDynamicCollectionForField($keyLower, $path, $resource, $intent);
                    if ($dynamicList !== null) {
                        return $dynamicList;
                    }
                    if ($keyLower === 'filters' || $keyLower === 'teamfilters') {
                        return array(
                            'status' => 'active',
                            'q' => '',
                            'brand_id' => '',
                            'module' => '',
                            'scope' => 'all',
                        );
                    }
                    if ($keyLower === 'summary' || $keyLower === 'snapshot' || $keyLower === 'stats'
                        || $keyLower === 'planstats' || $keyLower === 'kpis' || $keyLower === 'live'
                        || $keyLower === 'analytics'
                    ) {
                        return $this->sampleItemForResource($keyLower === 'analytics' ? 'analytics' : 'stats', $intent, $path, $keyLower, 0);
                    }
                    if ($this->fieldNameImpliesCollection($keyLower)
                        || $this->resourceFromFieldKey($keyLower) !== ''
                    ) {
                        // Empty list with a known entity/collection field: fill
                        // illustrative objects (import-time only via refine/generate).
                        $filled = $this->sourceDynamicCollectionForField($keyLower, $path, $resource, $intent);
                        if (is_array($filled) && $filled !== array()) {
                            return $this->isList($filled) ? $filled : array($filled);
                        }
                        if ($this->fieldNameImpliesCollection($keyLower)) {
                            $res = $this->resourceFromFieldKey($keyLower);
                            if ($res === '') {
                                $res = $keyLower;
                            }
                            return array(
                                $this->sampleItemForResource($res, $intent, $path, $keyLower, 0),
                                $this->sampleItemForResource($res, $intent, $path, $keyLower, 1),
                            );
                        }
                    }
                    if (in_array($keyLower, array('priorities', 'sources', 'tags', 'placeholders', 'memberroles', 'memberstatuses'), true)
                        || substr($keyLower, -5) === 'roles'
                    ) {
                        if ($keyLower === 'priorities') {
                            return array('Critical', 'High', 'Medium', 'Low');
                        }
                        if ($keyLower === 'sources') {
                            return array('Internal', 'Portal', 'Email', 'Phone', 'Chat', 'API');
                        }
                        if ($keyLower === 'memberroles' || $keyLower === 'roles') {
                            return array('Support Agent', 'Support Specialist', 'Product Expert');
                        }
                        if ($keyLower === 'memberstatuses') {
                            return array('Available', 'Busy', 'Away', 'Offline');
                        }
                        return array();
                    }
                    if ($keyLower === 'team') {
                        return $this->sampleItemForResource('teams', $intent, $path, 'team', 0);
                    }
                    // Unknown empty lists: leave empty rather than invent Example rows.
                    return array();
                }
                // Preserve source-extracted scalar option lists in full.
                $allScalar = true;
                foreach ($value as $row) {
                    if (is_array($row) || is_object($row)) {
                        $allScalar = false;
                        break;
                    }
                }
                if ($allScalar) {
                    $out = array();
                    foreach ($value as $row) {
                        $out[] = $this->hydrateValue($row, $method, $path, $resource, $intent, $depth + 1, null);
                    }
                    return $out;
                }
                $out = array();
                foreach ($value as $i => $row) {
                    $out[] = $this->hydrateValue($row, $method, $path, $resource, $intent, $depth + 1, $key);
                    if ($i >= 1) {
                        // Keep object lists short for docs.
                        break;
                    }
                }
                // If template was a single empty-ish object, ensure second demo row.
                if (count($out) === 1 && is_array($out[0]) && !$this->isList($out[0])) {
                    $second = $this->hydrateValue($out[0], $method, $path, $resource, $intent, $depth + 1, $key);
                    if (isset($second['id'])) {
                        $second['id'] = is_numeric($second['id']) ? ((int) $second['id'] + 1) : ($second['id'] . '-2');
                    }
                    if (isset($second['ticket_number']) && is_string($second['ticket_number'])) {
                        $second['ticket_number'] = 'TKT-10043';
                    }
                    if (isset($second['name']) && is_string($second['name'])
                        && preg_match('/\bExample\s+\d+\b/i', $second['name'])
                    ) {
                        $second['name'] = preg_replace('/\bExample\s+\d+\b/i', 'Record', $second['name']);
                    }
                    $out[] = $second;
                }
                return $out;
            }
            $out = array();
            foreach ($value as $k => $v) {
                $out[$k] = $this->hydrateValue($v, $method, $path, $resource, $intent, $depth + 1, $k);
            }
            foreach ($out as $k => $v) {
                if (is_array($v) && $v === array()) {
                    $out[$k] = $this->hydrateValue(array(), $method, $path, $resource, $intent, $depth + 1, $k);
                } elseif (is_array($v) && !$this->isList($v) && count($v) === 0) {
                    $out[$k] = $this->hydrateValue(array(), $method, $path, $resource, $intent, $depth + 1, $k);
                }
            }
            return $out;
        }

        return $this->dummyForKey($key, $value, $resource, $intent, $path);
    }

    /**
     * In-memory repair of documented response JSON when boolean/string fields
     * were wrongly stored as generic record arrays (e.g. slaReady / slaTab).
     * Never writes to the database.
     *
     * @param string|null $json
     * @param array<string, mixed> $context method, path, name, module_slug
     * @return string
     */
    public function refineResponseExample($json, array $context = array())
    {
        $json = trim((string) $json);
        if ($json === '') {
            return $json;
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return $json;
        }
        if (!$this->hasMisTypedResponseFields($decoded)
            && !$this->hasGenericIllustrativeCollections($decoded)
            && !$this->hasEmptyEntityPlaceholders($decoded)
        ) {
            return $json;
        }

        $method = strtoupper(trim((string) ($context['method'] ?? 'GET')));
        $path = (string) ($context['path'] ?? '');
        $name = (string) ($context['name'] ?? '');
        $classification = $this->classify($method, $path, $name);
        $refined = $this->hydrateValue(
            $decoded,
            $method,
            $path,
            $classification['resource'],
            $classification['intent'],
            0
        );
        $encoded = $this->encode($refined);

        return $encoded !== '' ? $encoded : $json;
    }

    /**
     * Refine example_json on response rows in memory only.
     *
     * @param array<int, array> $responses
     * @param array<string, mixed> $context
     * @return array<int, array>
     */
    public function refineResponseRows(array $responses, array $context = array())
    {
        foreach ($responses as $i => $row) {
            if (!is_array($row)) {
                continue;
            }
            $example = isset($row['example_json']) ? $row['example_json'] : null;
            if (!is_string($example) || trim($example) === '') {
                continue;
            }
            $responses[$i]['example_json'] = $this->refineResponseExample($example, $context);
        }

        return $responses;
    }

    /**
     * @param mixed $decoded
     * @return bool
     */
    public function hasMisTypedResponseFields($decoded)
    {
        if (!is_array($decoded)) {
            return false;
        }
        $data = isset($decoded['data']) && is_array($decoded['data']) && !$this->isList($decoded['data'])
            ? $decoded['data']
            : $decoded;
        if (!is_array($data) || $this->isList($data)) {
            return false;
        }
        foreach ($data as $key => $value) {
            $keyLower = strtolower((string) $key);
            if ($this->fieldNameImpliesBoolean($keyLower) && !is_bool($value)) {
                return true;
            }
            if ($this->fieldNameImpliesTab($keyLower) && !is_string($value)) {
                return true;
            }
            if ($this->fieldNameImpliesCollection($keyLower) && !is_array($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param mixed $decoded
     * @return bool
     */
    protected function hasGenericIllustrativeCollections($decoded)
    {
        if (!is_array($decoded)) {
            return false;
        }
        $data = isset($decoded['data']) && is_array($decoded['data']) && !$this->isList($decoded['data'])
            ? $decoded['data']
            : $decoded;
        if (!is_array($data) || $this->isList($data)) {
            return false;
        }
        foreach ($data as $key => $value) {
            $keyLower = strtolower((string) $key);
            if (!$this->fieldNameImpliesCollection($keyLower)) {
                continue;
            }
            if (is_array($value) && $this->listLooksLikeGenericIllustrativeRecords($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Empty object/array placeholders for singular entity keys (team, policy…).
     *
     * @param mixed $decoded
     * @return bool
     */
    protected function hasEmptyEntityPlaceholders($decoded)
    {
        if (!is_array($decoded)) {
            return false;
        }
        $data = isset($decoded['data']) && is_array($decoded['data']) && !$this->isList($decoded['data'])
            ? $decoded['data']
            : $decoded;
        if (!is_array($data) || $this->isList($data)) {
            return false;
        }
        // Empty top-level data[] on list envelopes.
        if (isset($decoded['data']) && is_array($decoded['data']) && $decoded['data'] === array()) {
            return true;
        }
        foreach ($data as $key => $value) {
            $keyLower = strtolower((string) $key);
            if (!is_array($value) || $value !== array()) {
                if (in_array($keyLower, array(
                    'team', 'member', 'policy', 'customer', 'company', 'calendar',
                    'product', 'ticket', 'article', 'user', 'account', 'order',
                ), true) && ($value === null || $value === '')) {
                    return true;
                }
                continue;
            }
            // Empty array: refill when we have source-static or dynamic samples.
            if ($this->sourceStaticListForField($keyLower) !== null
                || $this->sourceDynamicCollectionForField($keyLower, '', '', 'list') !== null
                || $this->fieldNameImpliesCollection($keyLower)
                || in_array($keyLower, array(
                    'team', 'member', 'policy', 'customer', 'company', 'calendar',
                    'product', 'ticket', 'article', 'user', 'account', 'order',
                    'teamfilters', 'filters', 'days', 'message', 'search', 'status',
                ), true)
            ) {
                return true;
            }
        }
        // Mistyped envelope scalars (message/days left as []/{} by PHP analyzer).
        foreach ($data as $key => $value) {
            $keyLower = strtolower((string) $key);
            if (in_array($keyLower, array('message', 'msg', 'days', 'pagetitle', 'page_title', 'ccactivenav'), true)
                && is_array($value)
            ) {
                return true;
            }
            if ($this->fieldNameImpliesBoolean($keyLower) && !is_bool($value)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param mixed $list
     * @return bool
     */
    protected function listLooksLikeGenericIllustrativeRecords($list)
    {
        if (!is_array($list) || !$this->isList($list) || count($list) === 0) {
            return false;
        }
        foreach ($list as $item) {
            if (!is_array($item) || $this->isList($item)) {
                return false;
            }
            $name = isset($item['name']) ? (string) $item['name'] : '';
            $desc = isset($item['description']) ? (string) $item['description'] : '';
            $hasExampleName = (bool) preg_match('/\bExample\s+\d+\b/i', $name);
            $hasIllustrative = stripos($desc, 'Illustrative') !== false
                || stripos($desc, 'API Guide documentation') !== false;
            if (!$hasExampleName && !$hasIllustrative) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string|int|null $key
     * @param mixed $value
     * @return array{matched:bool,value:mixed}
     */
    protected function coerceScalarFieldByName($key, $value)
    {
        $keyLower = strtolower(trim((string) $key));
        if ($keyLower === '') {
            return array('matched' => false, 'value' => $value);
        }
        if ($this->fieldNameImpliesBoolean($keyLower)) {
            if (is_bool($value)) {
                return array('matched' => true, 'value' => $value);
            }
            return array('matched' => true, 'value' => true);
        }
        if ($this->fieldNameImpliesTab($keyLower)
            || $keyLower === 'ccactivenav' || $keyLower === 'active_nav' || $keyLower === 'activenav'
        ) {
            if (is_string($value) && trim($value) !== '') {
                return array('matched' => true, 'value' => $value);
            }
            return array('matched' => true, 'value' => 'overview');
        }
        // Envelope / filter scalars often left as []/{} when analyzer saw a variable.
        if (in_array($keyLower, array('message', 'msg', 'error', 'error_message', 'pagetitle', 'page_title'), true)) {
            if (is_string($value) && trim($value) !== '') {
                return array('matched' => true, 'value' => $value);
            }
            if ($keyLower === 'pagetitle' || $keyLower === 'page_title') {
                return array('matched' => true, 'value' => 'Control Center');
            }
            return array('matched' => true, 'value' => 'Request completed successfully.');
        }
        if (in_array($keyLower, array('days', 'day', 'limit', 'offset', 'page', 'per_page', 'perpage'), true)) {
            if (is_int($value) || is_float($value)) {
                return array('matched' => true, 'value' => (int) $value);
            }
            $default = ($keyLower === 'days' || $keyLower === 'day') ? 30 : (($keyLower === 'limit' || $keyLower === 'per_page' || $keyLower === 'perpage') ? 20 : 1);
            return array('matched' => true, 'value' => $default);
        }
        if (in_array($keyLower, array('search', 'q', 'query', 'status', 'module', 'scope', 'plan', 'integration_mode', 'expiring'), true)
            && (is_array($value) || $value === null || $value === '')
        ) {
            if ($keyLower === 'status') {
                return array('matched' => true, 'value' => 'active');
            }
            if ($keyLower === 'scope') {
                return array('matched' => true, 'value' => 'all');
            }
            return array('matched' => true, 'value' => '');
        }
        // Metric / page-payload bags are objects, not entity lists.
        if (in_array($keyLower, array(
            'analytics', 'summary', 'snapshot', 'stats', 'planstats', 'kpis', 'live', 'filters', 'teamfilters',
        ), true) && (is_array($value) && ($value === array() || $this->isList($value) && count($value) === 0)
            || !is_array($value) && ($value === null || $value === ''))
        ) {
            if ($keyLower === 'filters' || $keyLower === 'teamfilters') {
                return array('matched' => true, 'value' => array(
                    'status' => 'active',
                    'q' => '',
                    'brand_id' => '',
                    'module' => '',
                    'scope' => 'all',
                ));
            }
            return array(
                'matched' => true,
                'value' => $this->sampleItemForResource(
                    $keyLower === 'analytics' ? 'analytics' : 'stats',
                    'list',
                    '',
                    $keyLower,
                    0
                ),
            );
        }
        if ($this->fieldNameImpliesCollection($keyLower)) {
            // Do not coerce non-empty scalars — hydrate passes the parent key into
            // list items (e.g. each status string under slaTicketStatuses).
            if (!is_array($value)) {
                if ($value !== null && $value !== '') {
                    return array('matched' => false, 'value' => $value);
                }
                $static = $this->sourceStaticListForField($keyLower);
                if ($static !== null) {
                    return array('matched' => true, 'value' => $static);
                }
                $dynamic = $this->sourceDynamicCollectionForField($keyLower, '', '', 'list');
                if ($dynamic !== null) {
                    return array('matched' => true, 'value' => $dynamic);
                }
                return array('matched' => true, 'value' => array());
            }
            if ($this->listLooksLikeGenericIllustrativeRecords($value)) {
                $static = $this->sourceStaticListForField($keyLower);
                if ($static !== null) {
                    return array('matched' => true, 'value' => $static);
                }
                $dynamic = $this->sourceDynamicCollectionForField($keyLower, '', '', 'list');
                if ($dynamic !== null) {
                    return array('matched' => true, 'value' => $dynamic);
                }
                return array('matched' => true, 'value' => array());
            }
        }

        return array('matched' => false, 'value' => $value);
    }

    /**
     * @param string $keyLower
     * @return bool
     */
    protected function fieldNameImpliesBoolean($keyLower)
    {
        $keyLower = strtolower(trim((string) $keyLower));
        if ($keyLower === 'ready' || substr($keyLower, -5) === 'ready'
            || substr($keyLower, -7) === 'enabled'
            || strpos($keyLower, 'can_') === 0
            || preg_match('/can(manage|view|report|edit|delete|create|update|admin|read|write)/', $keyLower)
            || preg_match('/(^|_)(is|has|should)_[a-z0-9]+$/', $keyLower)
            || preg_match('/(^|_)(is|has|should)[a-z0-9]+$/', $keyLower)
            || substr($keyLower, -7) === 'isadmin'
            || $keyLower === 'ccisadmin'
        ) {
            return true;
        }

        return false;
    }

    /**
     * @param string $keyLower
     * @return bool
     */
    protected function fieldNameImpliesTab($keyLower)
    {
        $keyLower = strtolower(trim((string) $keyLower));

        return substr($keyLower, -3) === 'tab'
            || in_array($keyLower, array('active_tab', 'current_tab', 'selected_tab'), true);
    }

    /**
     * @param string $keyLower
     * @return bool
     */
    protected function fieldNameImpliesCollection($keyLower)
    {
        $keyLower = strtolower(trim((string) $keyLower));

        if (in_array($keyLower, array(
            'analytics', 'brands', 'branches', 'subscriptions', 'modules', 'stats',
            'planstats', 'live', 'snapshot', 'kpis', 'summary', 'allbrands', 'plans',
            'permissions', 'grants', 'users', 'roles', 'access', 'activity',
        ), true)) {
            return true;
        }

        return (bool) preg_match(
            '/(policies|calendars|rules|reports|products|teams|customers|companies|statuses|states|types|metrics|zones|labels|details|overview|filters|options|items|rows|list|members|scope.?labels|calendar.?details|pause.?rules|escalation.?rules|brands|branches|subscriptions|modules|analytics)$/',
            $keyLower
        );
    }

    /**
     * Generic option-list fill for common field-name suffixes when ZIP analysis
     * left an empty array. Prefer analyzer-extracted literals when present.
     * Not endpoint-specific.
     *
     * @param string $keyLower
     * @param string $path
     * @param string $resource
     * @return array|null
     */
    protected function sourceStaticListForField($keyLower, $path = '', $resource = '')
    {
        $keyLower = strtolower(trim((string) $keyLower));

        // Time zone option bags (any module).
        if (substr($keyLower, -9) === 'timezones' || $keyLower === 'time_zones' || $keyLower === 'timezones') {
            return array(
                'UTC',
                'America/New_York',
                'Europe/London',
                'Asia/Kolkata',
                'Asia/Singapore',
                'Australia/Sydney',
            );
        }
        if ($keyLower === 'memberroles' || $keyLower === 'roles'
            || substr($keyLower, -5) === 'roles'
        ) {
            return array('Support Agent', 'Support Specialist', 'Product Expert');
        }
        if ($keyLower === 'memberstatuses' || substr($keyLower, -8) === 'statuses') {
            // Ticket/lifecycle style labels used across CS and similar modules.
            if (strpos($keyLower, 'member') !== false) {
                return array('Available', 'Busy', 'Away', 'Offline');
            }
            return array('New', 'Open', 'In Progress', 'Pending Customer', 'Resolved', 'Closed');
        }
        if ($keyLower === 'priorities' || substr($keyLower, -10) === 'priorities') {
            return array('Critical', 'High', 'Medium', 'Low');
        }
        if ($keyLower === 'sources' || substr($keyLower, -7) === 'sources') {
            return array('Internal', 'Portal', 'Email', 'Phone', 'Chat', 'API');
        }
        if (substr($keyLower, -7) === 'metrics') {
            return array('first_response', 'next_response', 'resolution');
        }
        if (substr($keyLower, -10) === 'scopetypes' || substr($keyLower, -11) === 'scope_types') {
            return array('product', 'priority', 'team', 'customer', 'company');
        }
        if (substr($keyLower, -13) === 'triggerstates' || substr($keyLower, -14) === 'trigger_states') {
            return array('warning', 'breached');
        }
        if (substr($keyLower, -11) === 'actiontypes' || substr($keyLower, -12) === 'action_types') {
            return array('notify', 'reassign', 'escalate');
        }
        if (substr($keyLower, -6) === 'states' && strpos($keyLower, 'trigger') === false) {
            return array('running', 'paused', 'warning', 'breached', 'met');
        }
        if ($keyLower === 'skilloptions' || substr($keyLower, -12) === 'skilloptions') {
            return array(
                'types' => array(
                    'product' => 'Product',
                    'module' => 'Module',
                    'category' => 'Category',
                    'issue_type' => 'Issue Type',
                ),
                'levels' => array(
                    '1' => 'Foundation',
                    '2' => 'Working',
                    '3' => 'Proficient',
                    '4' => 'Advanced',
                ),
            );
        }

        return null;
    }

    /**
     * Generic entity-list samples from field name → resource mapping.
     * Uses sampleItemForResource (no "Example"/"Dummy" labels).
     *
     * @param string $keyLower
     * @param string $path
     * @param string $resource
     * @param string $intent
     * @return array|null
     */
    protected function sourceDynamicCollectionForField($keyLower, $path, $resource, $intent)
    {
        $keyLower = strtolower(trim((string) $keyLower));
        $mapped = $this->resourceFromFieldKey($keyLower);
        if ($mapped === '') {
            return null;
        }
        // Singular entity object fields (team, policy) → one object, not a list.
        $singular = array(
            'team' => 'teams',
            'policy' => 'policies',
            'calendar' => 'calendars',
            'member' => 'team_members',
            'customer' => 'customers',
            'company' => 'companies',
            'product' => 'products',
        );
        if (isset($singular[$keyLower])) {
            return $this->sampleItemForResource($singular[$keyLower], $intent, $path, $keyLower, 0);
        }

        return array(
            $this->sampleItemForResource($mapped, $intent, $path, $keyLower, 0),
            $this->sampleItemForResource($mapped, $intent, $path, $keyLower, 1),
        );
    }

    /**
     * Map response field names to sample resources (global, not per-endpoint).
     *
     * @param string $keyLower
     * @return string
     */
    protected function resourceFromFieldKey($keyLower)
    {
        $keyLower = strtolower(trim((string) $keyLower));
        $map = array(
            'teams' => 'teams',
            'slateams' => 'teams',
            'members' => 'team_members',
            'products' => 'products',
            'slaproducts' => 'products',
            'customers' => 'accounts',
            'slacustomers' => 'accounts',
            'companies' => 'accounts',
            'slacompanies' => 'accounts',
            'policies' => 'policies',
            'slapolicies' => 'policies',
            'calendars' => 'calendars',
            'slacalendars' => 'calendars',
            'pauserules' => 'policies',
            'slapauserules' => 'policies',
            'escalationrules' => 'policies',
            'slaescalationrules' => 'policies',
            'tickets' => 'tickets',
            'orders' => 'orders',
            'invoices' => 'invoices',
            'leads' => 'leads',
            'employees' => 'employees',
            'articles' => 'articles',
            'notifications' => 'notifications',
            'brands' => 'brands',
            'allbrands' => 'brands',
            'branches' => 'branches',
            'subscriptions' => 'subscriptions',
            'modules' => 'modules',
            'analytics' => 'analytics',
            'users' => 'users',
            'roles' => 'roles',
            'plans' => 'plans',
            'stats' => 'stats',
            'planstats' => 'stats',
            'kpis' => 'stats',
            'live' => 'stats',
            'summary' => 'stats',
            'snapshot' => 'stats',
        );
        if (isset($map[$keyLower])) {
            return $map[$keyLower];
        }
        // Strip common module prefixes (sla, crm, hrms…).
        if (preg_match('/^(sla|crm|hrms|fin|sales)([a-z0-9_]+)$/', $keyLower, $m)) {
            return $this->resourceFromFieldKey($m[2]);
        }
        if (preg_match('/(teams|members|products|customers|companies|policies|calendars|tickets|orders|invoices|leads|employees|articles|notifications|brands|branches|subscriptions|modules|analytics|users|roles|plans)$/', $keyLower, $m)) {
            return $this->resourceFromFieldKey($m[1]);
        }

        return '';
    }

    /**
     * @param string|int|null $key
     * @param mixed $current
     * @param string $resource
     * @param string $intent
     * @param string $path
     * @return mixed
     */
    protected function dummyForKey($key, $current, $resource, $intent, $path)
    {
        $key = strtolower(trim((string) $key));
        // Preserve intentional booleans. Preserve non-zero numbers. Replace
        // placeholder zero IDs only; keep zero counts/amounts as-is.
        if (is_bool($current)) {
            return $current;
        }
        if (is_int($current) || is_float($current)) {
            if ((float) $current != 0.0) {
                return $current;
            }
            if (!preg_match('/(^id$|_id$|message_id|internal_id|person_id)$/', $key) && $key !== 'id') {
                return $current;
            }
            // zero placeholder id → fall through to dummy id
        }
        if (is_string($current) && trim($current) !== '') {
            if (!preg_match('/^(unknown|n\/a|null|example\s)/i', $current)
                && $current !== 'Unmapped'
            ) {
                return $current;
            }
        }

        if ($key === 'success' || $key === 'status' && !is_string($current)) {
            return true;
        }
        if ($key === 'status' || $key === 'ticket_status') {
            return 'Open';
        }
        if (strpos($key, 'email') !== false) {
            return 'customer@example.com';
        }
        if (strpos($key, 'phone') !== false || strpos($key, 'mobile') !== false) {
            return '+1-555-0100';
        }
        if ($key === 'ticket_number' || $key === 'ticket_ref' || $key === 'ticketnumber') {
            return 'TKT-10042';
        }
        if ($key === 'subject') {
            return 'Unable to access billing portal';
        }
        if ($key === 'priority') {
            return 'High';
        }
        if ($key === 'source') {
            return 'Portal';
        }
        if ($key === 'message' || $key === 'description' || $key === 'note' || $key === 'body' || $key === 'content') {
            if ($intent === 'delete') {
                return 'Record deleted successfully.';
            }
            if ($intent === 'create') {
                return 'Record created successfully.';
            }
            if ($intent === 'update' || $intent === 'action') {
                return 'Action completed successfully.';
            }
            return 'Example support conversation message for demonstration.';
        }
        if ($key === 'product_name' || ($key === 'name' && strpos($resource, 'product') !== false)) {
            return 'E-Factor CRM';
        }
        if ($key === 'product_code' || $key === 'sku' || $key === 'code') {
            return 'CRM-STD';
        }
        if ($key === 'product_type' || $key === 'type') {
            return 'Software';
        }
        if ($key === 'category_name' || ($key === 'name' && strpos($resource, 'categor') !== false)) {
            return 'Billing';
        }
        if (strpos($key, 'invoice') !== false && strpos($key, 'number') !== false) {
            return 'INV-2026-0042';
        }
        if (strpos($key, 'order') !== false && strpos($key, 'number') !== false) {
            return 'SO-2026-0155';
        }
        if ($key === 'customer' || $key === 'customer_name' || $key === 'client_name' || $key === 'contact_name') {
            return 'Alex Customer';
        }
        if ($key === 'employee_name' || $key === 'agent_name' || $key === 'owner_name' || $key === 'assignee') {
            return 'Jordan Agent';
        }
        if ($key === 'department') {
            return 'Customer Success';
        }
        if (strpos($key, 'amount') !== false || strpos($key, 'total') !== false || strpos($key, 'price') !== false || strpos($key, 'salary') !== false) {
            return 1250.50;
        }
        if (strpos($key, 'count') !== false || strpos($key, 'qty') !== false || strpos($key, 'quantity') !== false || strpos($key, 'unread') !== false) {
            return 3;
        }
        if (strpos($key, '_at') !== false || strpos($key, 'date') !== false || $key === 'time' || $key === 'created' || $key === 'updated') {
            return '2026-10-28 14:30:00';
        }
        if ($key === 'sender_type') {
            return 'customer';
        }
        if ($key === 'file_name' || $key === 'filename' || $key === 'attachment_name') {
            return 'screenshot-login.png';
        }
        if ($key === 'language' || $key === 'locale') {
            return 'en';
        }
        if ($key === 'mode') {
            return 'library';
        }
        if ($key === 'event') {
            return 'status_changed';
        }
        if ($key === 'role' || $key === 'member_role') {
            return 'Support Agent';
        }
        if (strpos($key, 'can_') === 0 || strpos($key, 'is_') === 0 || strpos($key, 'has_') === 0 || $key === 'ready' || $key === 'persistence_ready') {
            return true;
        }
        if ($key === 'id' || substr($key, -3) === '_id' || $key === 'message_id' || $key === 'internal_id' || $key === 'person_id' || $key === 'brand_id' || $key === 'branch_id') {
            if (is_array($current)) {
                return 12;
            }
            return 42;
        }
        if (is_bool($current)) {
            return true;
        }
        if (is_int($current) || is_float($current) || $current === 0 || $current === 0.0) {
            return 42;
        }
        if ($current === null) {
            return 42;
        }

        return $this->titleFromResource($resource);
    }

    /**
     * @param string $resource
     * @param string $intent
     * @param string $path
     * @param string|int|null $key
     * @param int $index
     * @return array
     */
    protected function sampleItemForResource($resource, $intent, $path, $key = null, $index = 0)
    {
        $resource = strtolower((string) $resource);
        $key = strtolower((string) $key);
        $n = $index + 1;
        if ($resource === 'products' || $key === 'products') {
            return array(
                'id' => 10 + $n,
                'product_code' => $n === 1 ? 'CRM-STD' : 'HRMS-PRO',
                'product_name' => $n === 1 ? 'E-Factor CRM' : 'E-Factor HRMS',
                'product_type' => 'Software',
            );
        }
        if ($resource === 'categories' || $key === 'categories') {
            return array(
                'id' => 20 + $n,
                'name' => $n === 1 ? 'Billing' : 'Technical',
                'slug' => $n === 1 ? 'billing' : 'technical',
            );
        }
        if ($resource === 'notifications' || $key === 'notifications') {
            return array(
                'id' => 30 + $n,
                'title' => $n === 1 ? 'Ticket assigned to you' : 'Customer replied',
                'body' => 'TKT-10042 needs attention.',
                'is_read' => $n !== 1,
                'created_at' => '2026-10-28 14:30:00',
            );
        }
        if ($resource === 'teams' || $key === 'teams' || $key === 'team' || $key === 'slateams') {
            return array(
                'id' => 5 + $n,
                'name' => $n === 1 ? 'Billing Support' : 'Technical Support',
                'status' => 'active',
                'member_count' => 4 + $n,
            );
        }
        if ($resource === 'brands' || $key === 'brands' || $key === 'allbrands') {
            return array(
                'id' => 'BR' . (100 + $n),
                'code' => $n === 1 ? 'ACME' : 'NORTH',
                'name' => $n === 1 ? 'Acme Retail' : 'Northwind Traders',
                'status' => 'active',
                'branch_count' => 3 + $n,
                'owner_name' => $n === 1 ? 'Jordan Owner' : 'Sam Owner',
            );
        }
        if ($resource === 'branches' || $key === 'branches') {
            return array(
                'id' => 'BH' . (200 + $n),
                'code' => $n === 1 ? 'BH-MUM-01' : 'BH-DEL-01',
                'name' => $n === 1 ? 'Mumbai Branch' : 'Delhi Branch',
                'brand_id' => 'BR101',
                'status' => 'active',
            );
        }
        if ($resource === 'subscriptions' || $key === 'subscriptions') {
            return array(
                'id' => 300 + $n,
                'brand_id' => 'BR101',
                'module' => $n === 1 ? 'crm' : 'hrms',
                'plan' => $n === 1 ? 'standard' : 'pro',
                'status' => 'active',
                'starts_on' => '2026-01-01',
                'ends_on' => '2026-12-31',
            );
        }
        if ($resource === 'modules' || $key === 'modules') {
            return array(
                'key' => $n === 1 ? 'crm' : 'finance',
                'name' => $n === 1 ? 'CRM' : 'Finance',
                'status' => 'active',
                'enabled' => true,
            );
        }
        if ($resource === 'analytics' || $key === 'analytics') {
            return array(
                'brands_total' => 12,
                'branches_total' => 34,
                'active_subscriptions' => 28,
                'expiring_soon' => 3,
                'by_module' => array(
                    'crm' => 8,
                    'hrms' => 6,
                    'finance' => 7,
                ),
                'series' => array(
                    array('date' => '2026-10-01', 'activations' => 2),
                    array('date' => '2026-10-08', 'activations' => 5),
                ),
            );
        }
        if ($resource === 'stats' || $key === 'stats' || $key === 'summary' || $key === 'kpis'
            || $key === 'planstats' || $key === 'live' || $key === 'snapshot'
        ) {
            return array(
                'brands' => 12,
                'branches' => 34,
                'active_brands' => 10,
                'active_subscriptions' => 28,
                'users' => 156,
            );
        }
        if ($resource === 'users' || $key === 'users') {
            return array(
                'id' => 170 + $n,
                'name' => $n === 1 ? 'Jordan Agent' : 'Sam Specialist',
                'email' => $n === 1 ? 'jordan.agent@example.com' : 'sam.specialist@example.com',
                'status' => 'active',
            );
        }
        if ($resource === 'roles' || $key === 'roles') {
            return array(
                'id' => 10 + $n,
                'key' => $n === 1 ? 'admin' : 'operator',
                'name' => $n === 1 ? 'Administrator' : 'Operator',
            );
        }
        if ($resource === 'plans' || $key === 'plans') {
            return array(
                'key' => $n === 1 ? 'standard' : 'pro',
                'name' => $n === 1 ? 'Standard' : 'Pro',
                'price' => $n === 1 ? 49.00 : 99.00,
            );
        }
        if ($resource === 'policies' || $key === 'policies' || substr($key, -8) === 'policies'
            || strpos($key, 'pauserules') !== false || strpos($key, 'escalationrules') !== false
        ) {
            return array(
                'id' => 10 + $n,
                'name' => $n === 1 ? 'Standard Business Hours' : 'Critical Incident Response',
                'status' => 'active',
                'timing_mode' => $n === 1 ? 'business_hours' : 'calendar',
                'priority_order' => $n === 1 ? 10 : 5,
                'warning_minutes' => $n === 1 ? 30 : 10,
                'escalation_minutes' => $n === 1 ? 120 : 45,
            );
        }
        if ($resource === 'calendars' || $key === 'calendars' || substr($key, -9) === 'calendars') {
            return array(
                'id' => 2 + $n,
                'name' => $n === 1 ? 'India Business Calendar' : 'US East Calendar',
                'time_zone' => $n === 1 ? 'Asia/Kolkata' : 'America/New_York',
                'status' => 'active',
            );
        }
        if ($resource === 'team_members' || $key === 'members' || $key === 'people') {
            return array(
                'person_id' => 100 + $n,
                'name' => $n === 1 ? 'Jordan Agent' : 'Sam Specialist',
                'email' => $n === 1 ? 'jordan.agent@example.com' : 'sam.specialist@example.com',
                'role' => 'Support Agent',
                'status' => 'Available',
            );
        }
        if (strpos($resource, 'ticket') !== false || $key === 'tickets' || $key === 'items' || $key === 'portalTickets') {
            return array(
                'id' => 'TKT-1004' . $n,
                'ticket_number' => 'TKT-1004' . $n,
                'subject' => $n === 1 ? 'Unable to access billing portal' : 'Invoice PDF not downloading',
                'status' => $n === 1 ? 'Open' : 'Pending',
                'priority' => $n === 1 ? 'High' : 'Medium',
                'customer' => 'Alex Customer',
                'product' => 'E-Factor CRM',
                'created_at' => '2026-10-28 10:15:00',
            );
        }
        if (strpos($resource, 'employee') !== false || $key === 'employees') {
            return array(
                'id' => 40 + $n,
                'employee_code' => 'EMP-00' . (40 + $n),
                'name' => $n === 1 ? 'Jordan Agent' : 'Sam Specialist',
                'email' => $n === 1 ? 'jordan.agent@example.com' : 'sam.specialist@example.com',
                'department' => 'Customer Success',
                'status' => 'Active',
            );
        }
        if (strpos($resource, 'order') !== false || $key === 'orders') {
            return array(
                'id' => 50 + $n,
                'order_number' => 'SO-2026-015' . $n,
                'customer_name' => 'Alex Customer',
                'status' => $n === 1 ? 'Confirmed' : 'Draft',
                'total' => $n === 1 ? 2450.00 : 880.25,
                'order_date' => '2026-10-28',
            );
        }
        if (strpos($resource, 'invoice') !== false || $key === 'invoices') {
            return array(
                'id' => 60 + $n,
                'invoice_number' => 'INV-2026-004' . $n,
                'customer_name' => 'Alex Customer',
                'amount' => $n === 1 ? 1250.50 : 640.00,
                'currency' => 'USD',
                'status' => 'Posted',
                'invoice_date' => '2026-10-28',
            );
        }
        if (strpos($resource, 'lead') !== false || $key === 'leads') {
            return array(
                'id' => 70 + $n,
                'name' => $n === 1 ? 'Alex Customer' : 'Taylor Prospect',
                'email' => $n === 1 ? 'alex.customer@example.com' : 'taylor.prospect@example.com',
                'status' => 'New',
                'source' => 'Website',
                'owner_name' => 'Jordan Agent',
            );
        }
        if (strpos($resource, 'account') !== false || $key === 'accounts') {
            return array(
                'id' => 80 + $n,
                'account_code' => 'ACC-00' . (80 + $n),
                'name' => $n === 1 ? 'Acme Retail Ltd' : 'Northwind Traders',
                'email' => $n === 1 ? 'billing@acme.example.com' : 'orders@northwind.example.com',
                'status' => 'active',
                'owner_name' => 'Jordan Agent',
            );
        }
        if (strpos($resource, 'incoming') !== false || strpos($resource, 'procurement') !== false || $key === 'incoming') {
            return array(
                'id' => 90 + $n,
                'po_number' => 'PO-2026-01' . $n,
                'supplier_name' => $n === 1 ? 'Example Supplies Co' : 'Demo Components Ltd',
                'status' => $n === 1 ? 'In Transit' : 'Received',
                'expected_date' => '2026-10-30',
                'total' => $n === 1 ? 4820.00 : 1560.75,
            );
        }
        if ($resource === 'articles' || $key === 'articles' || $key === 'helprelated') {
            return array(
                'id' => 70 + $n,
                'title' => $n === 1 ? 'Resetting your portal password' : 'Downloading invoices',
                'slug' => $n === 1 ? 'reset-portal-password' : 'download-invoices',
                'status' => 'published',
            );
        }
        if ($key === 'templates' || $resource === 'email_templates') {
            return array(
                'id' => 80 + $n,
                'name' => $n === 1 ? 'Ticket Created' : 'Ticket Resolved',
                'category' => 'Notifications',
                'status' => 'active',
            );
        }
        if ($key === 'attachments') {
            return array(
                'id' => 90 + $n,
                'file_name' => $n === 1 ? 'screenshot-login.png' : 'error-log.txt',
            );
        }
        if ($key === 'statuses' || $resource === 'statuses') {
            return array(
                'open' => 'Open',
                'pending' => 'Pending',
                'resolved' => 'Resolved',
                'closed' => 'Closed',
            );
        }

        $title = $this->titleFromResource($resource);
        $codeBase = strtoupper(preg_replace('/[^A-Za-z0-9]+/', '', (string) $resource));
        if ($codeBase === '') {
            $codeBase = 'REC';
        }
        $codeBase = substr($codeBase, 0, 6);

        $labels = array('North', 'Central', 'South');
        $label = isset($labels[$index]) ? $labels[$index] : ('Item ' . $n);

        return array(
            'id' => 100 + $n,
            'code' => $codeBase . '-00' . $n,
            'name' => trim($title . ' ' . $label),
            'status' => 'active',
            'owner_name' => 'Jordan Agent',
            'email' => 'demo.' . strtolower($codeBase) . $n . '@acmeretail.com',
            'updated_at' => '2026-10-28 14:30:00',
        );
    }

    /**
     * @param string $method
     * @param string $path
     * @param string $name
     * @param string $intent
     * @param string $resource
     * @param int $code
     * @param array $context
     * @return array
     */
    protected function semanticPayload($method, $path, $name, $intent, $resource, $code, array $context)
    {
        $title = $this->titleFromResource($resource);
        switch ($intent) {
            case 'delete':
                return array(
                    'success' => true,
                    'message' => $title . ' deleted successfully.',
                    'data' => array(
                        'id' => 42,
                        'deleted' => true,
                    ),
                );
            case 'auth':
                return array(
                    'success' => true,
                    'message' => 'Authentication successful.',
                    'data' => array(
                        'access_token' => 'example-access-token',
                        'token_type' => 'Bearer',
                        'expires_in' => 3600,
                        'user' => array(
                            'id' => 42,
                            'name' => 'Demo User',
                            'email' => 'demo.user@example.com',
                        ),
                    ),
                );
            case 'upload':
                return array(
                    'success' => true,
                    'message' => 'File uploaded successfully.',
                    'data' => array(
                        'id' => 91,
                        'file_name' => 'screenshot-login.png',
                        'mime_type' => 'image/png',
                        'size_bytes' => 245760,
                        'ticket_number' => 'TKT-10042',
                    ),
                );
            case 'dashboard':
                return array(
                    'success' => true,
                    'message' => $title . ' dashboard statistics.',
                    'data' => array(
                        'open_count' => 18,
                        'pending_count' => 7,
                        'resolved_today' => 12,
                        'average_first_response_minutes' => 42,
                        'by_priority' => array(
                            'Critical' => 2,
                            'High' => 5,
                            'Medium' => 9,
                            'Low' => 9,
                        ),
                    ),
                );
            case 'report':
                return array(
                    'success' => true,
                    'message' => $title . ' report generated.',
                    'data' => array(
                        'report_id' => 'RPT-2026-0042',
                        'generated_at' => '2026-10-28 14:30:00',
                        'rows' => 128,
                        'download_url' => 'https://example.com/reports/RPT-2026-0042.csv',
                    ),
                );
            case 'settings':
                return array(
                    'success' => true,
                    'message' => 'Settings retrieved.',
                    'data' => array(
                        'timezone' => 'Asia/Kolkata',
                        'notifications_enabled' => true,
                        'default_priority' => 'Medium',
                        'auto_assign' => true,
                    ),
                );
            case 'metadata':
                return $this->metadataPayload($resource);
            case 'search':
                return array(
                    'success' => true,
                    'message' => 'Search results.',
                    'data' => array(
                        'query' => 'billing',
                        'total' => 2,
                        'items' => array(
                            $this->sampleItemForResource($resource, $intent, $path, $resource, 0),
                            $this->sampleItemForResource($resource, $intent, $path, $resource, 1),
                        ),
                    ),
                );
            case 'editor':
                return $this->editorPayload($resource);
            case 'detail':
                return array(
                    'success' => true,
                    'message' => $title . ' detail retrieved.',
                    'data' => $this->detailObject($resource, $path),
                );
            case 'create':
                return array(
                    'success' => true,
                    'message' => $title . ' created successfully.',
                    'data' => $this->detailObject($resource, $path),
                );
            case 'update':
            case 'action':
                return array(
                    'success' => true,
                    'message' => $title . ' updated successfully.',
                    'data' => $this->detailObject($resource, $path),
                );
            case 'file_list':
                return array(
                    'success' => true,
                    'message' => 'Attachments retrieved.',
                    'data' => array(
                        $this->sampleItemForResource('attachments', $intent, $path, 'attachments', 0),
                        $this->sampleItemForResource('attachments', $intent, $path, 'attachments', 1),
                    ),
                );
            case 'list':
            default:
                return array(
                    'success' => true,
                    'message' => $title . ' list retrieved.',
                    'data' => $this->listPayload($resource, $path, $intent),
                );
        }
    }

    /**
     * @param string $resource
     * @return array
     */
    protected function metadataPayload($resource)
    {
        if ($resource === 'products') {
            return array(
                'success' => true,
                'message' => 'Product metadata retrieved.',
                'data' => array(
                    $this->sampleItemForResource('products', 'metadata', '', 'products', 0),
                    $this->sampleItemForResource('products', 'metadata', '', 'products', 1),
                ),
            );
        }
        if ($resource === 'categories') {
            return array(
                'success' => true,
                'message' => 'Category metadata retrieved.',
                'data' => array(
                    $this->sampleItemForResource('categories', 'metadata', '', 'categories', 0),
                    $this->sampleItemForResource('categories', 'metadata', '', 'categories', 1),
                ),
            );
        }
        if ($resource === 'statuses' || strpos($resource, 'status') !== false) {
            return array(
                'success' => true,
                'data' => array(
                    'open' => 'Open',
                    'pending' => 'Pending',
                    'resolved' => 'Resolved',
                    'closed' => 'Closed',
                ),
            );
        }
        if (strpos($resource, 'priorit') !== false) {
            return array(
                'success' => true,
                'data' => array('Critical', 'High', 'Medium', 'Low'),
            );
        }

        return array(
            'success' => true,
            'message' => 'Metadata retrieved.',
            'data' => array(
                'priorities' => array('Critical', 'High', 'Medium', 'Low'),
                'statuses' => array(
                    'open' => 'Open',
                    'pending' => 'Pending',
                    'resolved' => 'Resolved',
                    'closed' => 'Closed',
                ),
                'products' => array(
                    $this->sampleItemForResource('products', 'metadata', '', 'products', 0),
                ),
                'sources' => array('Internal', 'Portal', 'Email', 'Phone', 'Chat', 'API'),
            ),
        );
    }

    /**
     * @param string $resource
     * @return array
     */
    protected function editorPayload($resource)
    {
        if ($resource === 'email_template_editor') {
            return array(
                'success' => true,
                'message' => 'Email template editor payload.',
                'data' => array(
                    'id' => 81,
                    'name' => 'Ticket Created',
                    'subject' => 'We received your request {{ticket_number}}',
                    'body_html' => '<p>Hello {{customer_name}}, we received ticket {{ticket_number}}.</p>',
                    'placeholders' => array('customer_name', 'ticket_number', 'status'),
                    'can_manage' => true,
                ),
            );
        }
        if ($resource === 'article_editor') {
            return array(
                'success' => true,
                'message' => 'Knowledge article editor payload.',
                'data' => array(
                    'id' => 71,
                    'title' => 'Resetting your portal password',
                    'slug' => 'reset-portal-password',
                    'body_html' => '<p>Use Forgot Password on the portal sign-in page.</p>',
                    'status' => 'draft',
                    'tags' => array('portal', 'password'),
                    'can_manage' => true,
                ),
            );
        }

        return array(
            'success' => true,
            'message' => 'Editor payload.',
            'data' => array(
                'id' => 1,
                'title' => $this->titleFromResource($resource),
                'body_html' => '<p>Sample letter content.</p>',
                'can_manage' => true,
            ),
        );
    }

    /**
     * @param string $resource
     * @param string $path
     * @return array
     */
    protected function detailObject($resource, $path)
    {
        $resource = strtolower($resource);
        if ($resource === 'ticket_summary') {
            return array(
                'ticket_number' => 'TKT-10042',
                'subject' => 'Unable to access billing portal',
                'status' => 'Open',
                'priority' => 'High',
                'customer' => 'Alex Customer',
                'assignee' => 'Jordan Agent',
                'product' => 'E-Factor CRM',
                'message_count' => 4,
                'attachment_count' => 1,
                'first_response_at' => '2026-10-28 10:40:00',
                'updated_at' => '2026-10-28 14:30:00',
            );
        }
        if (strpos($resource, 'ticket') !== false) {
            return array(
                'ticket_number' => 'TKT-10042',
                'subject' => 'Unable to access billing portal',
                'status' => 'Open',
                'priority' => 'High',
                'source' => 'Portal',
                'customer' => 'Alex Customer',
                'customer_email' => 'alex.customer@example.com',
                'assignee' => 'Jordan Agent',
                'product' => 'E-Factor CRM',
                'created_at' => '2026-10-28 10:15:00',
                'updated_at' => '2026-10-28 14:30:00',
            );
        }
        if ($resource === 'internal_notes') {
            return array(
                'ticket_number' => 'TKT-10042',
                'message_id' => 501,
                'note' => 'Customer confirmed screenshot attached.',
                'created_by' => 'Jordan Agent',
                'created_at' => '2026-10-28 14:30:00',
            );
        }
        if ($resource === 'notifications') {
            return $this->sampleItemForResource('notifications', 'detail', $path, 'notifications', 0);
        }
        if ($resource === 'teams') {
            return array(
                'id' => 6,
                'name' => 'Billing Support',
                'status' => 'active',
                'member_count' => 5,
                'products' => array('E-Factor CRM', 'E-Factor Finance'),
            );
        }
        if ($resource === 'team_members') {
            return array(
                'team' => array('id' => 6, 'name' => 'Billing Support'),
                'members' => array(
                    $this->sampleItemForResource('team_members', 'list', $path, 'members', 0),
                    $this->sampleItemForResource('team_members', 'list', $path, 'members', 1),
                ),
            );
        }
        if (strpos($resource, 'invoice') !== false) {
            return array(
                'id' => 42,
                'invoice_number' => 'INV-2026-0042',
                'customer_name' => 'Alex Customer',
                'amount' => 1250.50,
                'currency' => 'USD',
                'status' => 'Posted',
                'invoice_date' => '2026-10-28',
            );
        }
        if (strpos($resource, 'employee') !== false || $resource === 'employees') {
            return array(
                'id' => 42,
                'employee_code' => 'EMP-0042',
                'name' => 'Jordan Agent',
                'email' => 'jordan.agent@example.com',
                'department' => 'Customer Success',
                'status' => 'Active',
            );
        }
        if (strpos($resource, 'product') !== false) {
            return $this->sampleItemForResource('products', 'detail', $path, 'products', 0);
        }
        if (strpos($resource, 'lead') !== false) {
            return array(
                'id' => 42,
                'name' => 'Alex Customer',
                'email' => 'alex.customer@example.com',
                'status' => 'New',
                'source' => 'Website',
                'owner_name' => 'Jordan Agent',
            );
        }
        if (strpos($resource, 'order') !== false) {
            return array(
                'id' => 42,
                'order_number' => 'SO-2026-0155',
                'customer_name' => 'Alex Customer',
                'status' => 'Confirmed',
                'total' => 2450.00,
                'order_date' => '2026-10-28',
            );
        }
        if (strpos($resource, 'customer') !== false || strpos($resource, 'account') !== false) {
            return array(
                'id' => 42,
                'account_code' => 'ACC-0042',
                'name' => 'Acme Retail Ltd',
                'email' => 'billing@acme.example.com',
                'phone' => '+1-555-0100',
                'status' => 'active',
                'owner_name' => 'Jordan Agent',
                'open_tickets' => 3,
                'lifetime_value' => 18450.00,
                'updated_at' => '2026-10-28 14:30:00',
            );
        }

        return array(
            'id' => 42,
            'code' => 'REC-0042',
            'name' => $this->titleFromResource($resource),
            'status' => 'active',
            'owner_name' => 'Jordan Agent',
            'email' => 'demo.record@example.com',
            'created_at' => '2026-10-28 14:30:00',
            'updated_at' => '2026-10-28 14:30:00',
        );
    }

    /**
     * @param string $resource
     * @param string $path
     * @param string $intent
     * @return array
     */
    protected function listPayload($resource, $path, $intent)
    {
        $resource = strtolower($resource);
        if ($resource === 'notifications') {
            return array(
                'notificationTab' => 'all',
                'notificationQuery' => '',
                'notificationUnread' => 2,
                'notifications' => array(
                    $this->sampleItemForResource('notifications', $intent, $path, 'notifications', 0),
                    $this->sampleItemForResource('notifications', $intent, $path, 'notifications', 1),
                ),
                'notificationCanAdmin' => true,
            );
        }
        if ($resource === 'teams') {
            return array(
                'teams' => array(
                    $this->sampleItemForResource('teams', $intent, $path, 'teams', 0),
                    $this->sampleItemForResource('teams', $intent, $path, 'teams', 1),
                ),
                'teamFilters' => array(
                    'products' => array('E-Factor CRM', 'E-Factor Finance'),
                    'people' => array(
                        $this->sampleItemForResource('team_members', $intent, $path, 'people', 0),
                    ),
                ),
            );
        }
        if ($resource === 'team_members') {
            return array(
                'team' => array('id' => 6, 'name' => 'Billing Support'),
                'members' => array(
                    $this->sampleItemForResource('team_members', $intent, $path, 'members', 0),
                    $this->sampleItemForResource('team_members', $intent, $path, 'members', 1),
                ),
                'memberRoles' => array('Support Agent', 'Support Specialist', 'Product Expert'),
                'memberStatuses' => array('Available', 'Busy', 'Away'),
            );
        }
        if ($resource === 'email_templates') {
            return array(
                'templates' => array(
                    $this->sampleItemForResource('email_templates', $intent, $path, 'templates', 0),
                    $this->sampleItemForResource('email_templates', $intent, $path, 'templates', 1),
                ),
                'filters' => array('Notifications', 'Reminders'),
                'ready' => true,
                'can_manage' => true,
                'categories' => array('Notifications', 'Reminders'),
                'mode' => 'library',
            );
        }
        if (strpos($resource, 'ticket') !== false) {
            return array(
                $this->sampleItemForResource('tickets', $intent, $path, 'tickets', 0),
                $this->sampleItemForResource('tickets', $intent, $path, 'tickets', 1),
            );
        }

        return array(
            $this->sampleItemForResource($resource, $intent, $path, $resource, 0),
            $this->sampleItemForResource($resource, $intent, $path, $resource, 1),
        );
    }

    /**
     * @param string $resource
     * @return string
     */
    protected function titleFromResource($resource)
    {
        $resource = str_replace(array('-', '_'), ' ', (string) $resource);
        $resource = trim($resource);
        if ($resource === '') {
            return 'Record';
        }

        return ucwords($resource);
    }

    /**
     * @param array $arr
     * @return bool
     */
    protected function isList(array $arr)
    {
        if ($arr === array()) {
            return true;
        }

        return array_keys($arr) === range(0, count($arr) - 1);
    }

    /**
     * @param mixed $payload
     * @return string
     */
    protected function encode($payload)
    {
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return is_string($json) ? $json : '{}';
    }

    /**
     * True when a stored request example is a low-information placeholder.
     *
     * @param mixed $raw
     * @return bool
     */
    public function isGenericRequestExample($raw)
    {
        if ($raw === null) {
            return true;
        }
        if (is_array($raw)) {
            return $raw === array() || $raw === array('example');
        }
        $text = trim((string) $raw);
        if ($text === '') {
            return true;
        }
        $lower = strtolower($text);

        if (in_array($lower, array(
            'example',
            'string',
            'text',
            'sample',
            'dummy',
            'test',
            'test123',
            'placeholder',
            'null',
            'n/a',
            'undefined',
            '{}',
            '[]',
            'example value',
            'sample value',
            'please find the screenshot attached',
        ), true)) {
            return true;
        }

        // Bare placeholder tokens embedded as the whole value.
        if (preg_match('/^(example|sample|dummy|placeholder|test\d*)([_\-\s].*)?$/i', $text)) {
            return true;
        }

        return false;
    }

    /**
     * Whether a documented illustrative value should be replaced in-memory so the
     * request preview matches the endpoint's semantic action (note/reply/attach/create).
     * Does not mutate the database.
     *
     * @param string $name
     * @param array  $context
     * @param mixed  $raw
     * @return bool
     */
    protected function shouldRegenerateRequestField($name, array $context, $raw)
    {
        $key = strtolower(trim((string) $name));
        $messageFields = array(
            'message', 'body', 'note', 'notes', 'content', 'details', 'description',
            'subject', 'reply', 'comment', 'internal_note', 'remark', 'remarks',
        );
        if (!in_array($key, $messageFields, true)
            && $key !== 'file' && substr($key, -5) !== '_file'
            && $key !== 'attachment' && $key !== 'attachments' && $key !== 'upload'
        ) {
            return false;
        }

        $method = strtoupper(trim((string) ($context['method'] ?? 'POST')));
        $path = (string) ($context['path'] ?? '');
        $endpointName = (string) ($context['name'] ?? '');
        $action = $this->requestActionIntent($method, $path, $endpointName);

        if (!in_array($action, array(
            'internal_note', 'reply', 'attachment', 'create', 'comment', 'note', 'update', 'assign',
        ), true)) {
            return false;
        }

        // Always refresh message-like prose for action-aware endpoints so Internal
        // Note / Reply / Attachments / Create Ticket never share one stale string.
        if (in_array($key, $messageFields, true)) {
            return true;
        }

        // File names: refresh when still a generic token or shared screenshot label.
        if (is_scalar($raw)) {
            $lower = strtolower(trim((string) $raw));
            if ($this->isGenericRequestExample($raw)
                || $lower === 'screenshot-login.png'
                || $lower === 'file'
                || $lower === 'filename'
            ) {
                return true;
            }
        }

        return $action === 'attachment';
    }

    /**
     * Infer a tighter data_type from a parameter name when ZIP left everything as string.
     *
     * @param string $name
     * @param string $dataType
     * @return string
     */
    public function inferRequestDataType($name, $dataType = 'string')
    {
        $name = strtolower(trim((string) $name));
        $dataType = strtolower(trim((string) $dataType));
        if ($dataType !== '' && $dataType !== 'string') {
            return $dataType;
        }
        if (preg_match('/(^id$|_id$|Id$)/', $name) || substr($name, -3) === '_id') {
            return 'integer';
        }
        if (strpos($name, 'amount') !== false || strpos($name, 'total') !== false
            || strpos($name, 'price') !== false || strpos($name, 'qty') !== false
            || strpos($name, 'quantity') !== false
        ) {
            return 'number';
        }
        if (strpos($name, 'is_') === 0 || strpos($name, 'has_') === 0
            || strpos($name, 'can_') === 0 || substr($name, -8) === '_enabled'
            || $name === 'ready' || $name === 'verified'
        ) {
            return 'boolean';
        }
        if ($name === 'file' || substr($name, -5) === '_file' || strpos($name, 'attachment') !== false
            || $name === 'upload' || $name === 'document_file' || $name === 'document_files'
        ) {
            return 'file';
        }

        return $dataType !== '' ? $dataType : 'string';
    }

    /**
     * Semantic request action for message-like fields (note vs reply vs upload…).
     *
     * @param string $method
     * @param string $path
     * @param string $name
     * @return string
     */
    public function requestActionIntent($method, $path, $name = '')
    {
        $method = strtoupper(trim((string) $method));
        $hay = strtolower(trim((string) $path) . ' ' . trim((string) $name));

        if (strpos($hay, 'internal-note') !== false || strpos($hay, 'internal_note') !== false
            || strpos($hay, 'internal note') !== false
        ) {
            return 'internal_note';
        }
        if (strpos($hay, 'attachment') !== false || strpos($hay, 'upload') !== false
            || strpos($hay, '/files') !== false
        ) {
            return 'attachment';
        }
        if (strpos($hay, 'reply') !== false || strpos($hay, 'respond') !== false
            || strpos($hay, 'customer-message') !== false || strpos($hay, 'public-reply') !== false
        ) {
            return 'reply';
        }
        if (strpos($hay, 'comment') !== false) {
            return 'comment';
        }
        if (strpos($hay, 'assign') !== false) {
            return 'assign';
        }
        if (strpos($hay, 'note') !== false && strpos($hay, 'internal') === false) {
            return 'note';
        }
        if ($method === 'POST'
            && preg_match('#/(tickets|leads|orders|invoices|employees|accounts)(?:/)?$#i', $path)
        ) {
            return 'create';
        }
        if ($method === 'PUT' || $method === 'PATCH') {
            return 'update';
        }
        if ($method === 'DELETE') {
            return 'delete';
        }

        return 'generic';
    }

    /**
     * Natural prose for message / body / note / description fields by action.
     *
     * @param string $action
     * @param string $fieldKey
     * @param array  $context
     * @return string
     */
    protected function requestMessageForAction($action, $fieldKey, array $context = array())
    {
        $action = strtolower(trim((string) $action));
        $fieldKey = strtolower(trim((string) $fieldKey));
        $module = strtolower(trim((string) ($context['module_slug'] ?? '')));

        if ($action === 'internal_note') {
            if ($fieldKey === 'subject') {
                return 'Follow-up needed after billing check';
            }
            return 'Spoke with billing; customer confirmed the invoice PDF still fails to open. Escalating to product.';
        }
        if ($action === 'reply') {
            if ($fieldKey === 'subject') {
                return 'Update on your support request';
            }
            return 'Thanks for your patience. We restored dashboard access on your account—please sign in again and confirm.';
        }
        if ($action === 'attachment') {
            if ($fieldKey === 'subject') {
                return 'Screenshot for investigation';
            }
            return 'Attached is the login error screenshot from this morning.';
        }
        if ($action === 'comment') {
            return 'Customer confirmed the issue still occurs after clearing browser cache.';
        }
        if ($action === 'note') {
            return 'Logged call outcome and next follow-up time with the account owner.';
        }
        if ($action === 'create') {
            if ($fieldKey === 'subject') {
                if ($module === 'crm' || strpos((string) ($context['path'] ?? ''), 'lead') !== false) {
                    return 'Inbound demo request from Acme Retail';
                }
                if ($module === 'sales' || strpos((string) ($context['path'] ?? ''), 'order') !== false) {
                    return 'Rush order for Q4 renewal';
                }
                return 'Unable to access dashboard';
            }
            if ($fieldKey === 'description' || $fieldKey === 'details' || $fieldKey === 'content'
                || $fieldKey === 'body' || $fieldKey === 'message'
            ) {
                return 'Dashboard displays an access error after login. Started this morning after the password reset.';
            }
        }
        if ($action === 'update') {
            return 'Updated contact details and preferred callback window.';
        }
        if ($action === 'assign') {
            return 'Assigning this item to the on-duty specialist for triage.';
        }

        if ($fieldKey === 'subject') {
            return 'Unable to access dashboard';
        }
        if ($fieldKey === 'description' || $fieldKey === 'details') {
            return 'Dashboard displays an access error after login.';
        }

        return 'Please review and advise on the next step.';
    }

    /**
     * Realistic request example for one documented client-input field.
     * Returns a typed PHP value (int/float/bool/string/array). Never invents
     * fields that are not in the parameter list.
     *
     * @param string $name
     * @param string $dataType
     * @param string $location
     * @param array  $context method, path, name, module_slug
     * @return mixed
     */
    public function requestExampleValue($name, $dataType = 'string', $location = 'body', array $context = array())
    {
        $name = trim((string) $name);
        $key = strtolower($name);
        $location = strtolower(trim((string) $location));
        $dataType = $this->inferRequestDataType($name, $dataType);
        $path = strtolower((string) ($context['path'] ?? ''));
        $endpointName = strtolower((string) ($context['name'] ?? ''));
        $method = strtoupper(trim((string) ($context['method'] ?? 'POST')));
        $action = $this->requestActionIntent($method, $path, $endpointName);

        if ($location === 'header' && $key === 'authorization') {
            return 'Bearer eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9';
        }

        if ($dataType === 'file' || $key === 'file' || substr($key, -5) === '_file'
            || $key === 'attachment' || $key === 'attachments' || $key === 'upload'
        ) {
            return $action === 'attachment' ? 'dashboard-login-error.png' : 'supporting-document.pdf';
        }

        if ($key === 'ticket_number' || $key === 'ticketref' || $key === 'ticket_ref'
            || $key === 'ticketid' || $key === 'ticket_id'
        ) {
            return 'TKT-10042';
        }
        if ($key === 'subject') {
            return $this->requestMessageForAction($action, 'subject', $context);
        }
        if ($key === 'description' || $key === 'body' || $key === 'note' || $key === 'notes'
            || $key === 'content' || $key === 'details' || $key === 'message'
            || $key === 'reply' || $key === 'comment' || $key === 'internal_note'
        ) {
            return $this->requestMessageForAction($action, $key === 'subject' ? 'subject' : $key, $context);
        }
        if (strpos($key, 'email') !== false) {
            return 'rahul.sharma@acmeretail.com';
        }
        if ($key === 'priority') {
            return 'High';
        }
        if ($key === 'status' || $key === 'ticket_status') {
            return 'Open';
        }
        if ($key === 'source' || $key === 'source_module') {
            return strpos($key, 'module') !== false ? 'sales' : 'Portal';
        }
        if ($key === 'context') {
            return 'customer_portal';
        }
        if ($key === 'idempotency_key') {
            return 'idem-20261028-10042';
        }
        if ($key === 'requester_name' || $key === 'customer_name' || $key === 'contact_name'
            || $key === 'name' && strpos($path, 'ticket') !== false
        ) {
            return 'Rahul Sharma';
        }
        if ($key === 'requester_email') {
            return 'rahul.sharma@acmeretail.com';
        }
        if ($key === 'customer_branch_name' || $key === 'branch_name') {
            return 'Mumbai Branch';
        }
        if ($key === 'product' || $key === 'product_name') {
            return 'E-Factor CRM';
        }
        if ($key === 'product_code' || $key === 'sku' || $key === 'code') {
            return 'CRM-STD';
        }
        if ($key === 'record_type') {
            return 'order';
        }
        if ($key === 'record_reference') {
            return 'SO-2026-0155';
        }
        if ($key === 'deep_link') {
            return 'https://app.efactor.local/orders/SO-2026-0155';
        }
        if ($key === 'context_json') {
            return array('page' => 'orders', 'action' => 'view');
        }
        if ($key === 'role' || $key === 'member_role') {
            return 'Support Agent';
        }
        if ($key === 'param1' || $key === 'param2' || $key === 'param3') {
            if (strpos($path, 'brand') !== false || strpos($path, 'branch') !== false) {
                return $key === 'param2' ? 'crm' : 'BR101';
            }
            return $key === 'param1' ? 'REC-1001' : 'REC-1002';
        }
        if ($key === 'user_id' || $key === 'role_id' || $key === 'customer_id'
            || $key === 'product_id' || $key === 'branch_id' || $key === 'brand_id'
            || $key === 'factor_user_id' || $key === 'customer_factor_user_id'
            || $key === 'requester_factor_user_id' || $key === 'customer_company_id'
            || $key === 'factor_brand_id' || $key === 'customer_branch_id'
            || $key === 'record_id' || $key === 'hrms_verified_factor_brand_id'
            || preg_match('/_id$/', $key) || $key === 'id'
        ) {
            if ($key === 'user_id') {
                return 42;
            }
            if ($key === 'role_id') {
                return 3;
            }
            if ($key === 'product_id') {
                return 11;
            }
            if (strpos($key, 'branch') !== false) {
                return 7;
            }
            if (strpos($key, 'brand') !== false) {
                return 2;
            }
            return 42;
        }
        if (strpos($key, 'phone') !== false || strpos($key, 'mobile') !== false) {
            return '+91 98765 43210';
        }
        if (strpos($key, 'date') !== false || strpos($key, '_at') !== false
            || $key === 'created' || $key === 'updated'
        ) {
            return '2026-10-28';
        }
        if (strpos($key, 'amount') !== false || strpos($key, 'total') !== false
            || strpos($key, 'price') !== false
        ) {
            return 1250.50;
        }
        if (strpos($key, 'qty') !== false || strpos($key, 'quantity') !== false
            || $key === 'limit' || $key === 'per_page' || $key === 'page_size'
        ) {
            return $key === 'page' ? 1 : 20;
        }
        if ($key === 'page' || $key === 'page_no') {
            return 1;
        }
        if ($dataType === 'boolean' || $dataType === 'bool') {
            return true;
        }
        if ($dataType === 'integer' || $dataType === 'int') {
            return 42;
        }
        if (in_array($dataType, array('number', 'float', 'decimal', 'double'), true)) {
            return 1250.50;
        }
        if ($dataType === 'array' || $dataType === 'list') {
            return array();
        }
        if ($dataType === 'object' || $dataType === 'json') {
            return new \stdClass();
        }
        if (strpos($key, 'hrms_verified') === 0) {
            if (strpos($key, 'company') !== false) {
                return 'Acme Retail Ltd';
            }
            if (strpos($key, 'source') !== false) {
                return 'hrms';
            }
            return '1';
        }
        if ($key === 'verification_intent') {
            return 'onboarding';
        }

        // Prefer short natural labels over raw snake_case keys.
        $label = $this->titleFromResource(str_replace('_', ' ', $key));
        if (stripos($label, 'Example') !== false || stripos($label, 'Sample') !== false) {
            $label = trim(str_ireplace(array('Example', 'Sample'), '', $label));
        }

        return $label !== '' ? $label : 'Active';
    }

    /**
     * Enrich documented parameters in memory for request previews / NEW ZIP rows.
     * Does not invent undocumented fields. Does not write to the database.
     *
     * @param array $parameters
     * @param array $context
     * @return array
     */
    public function enrichRequestParameters(array $parameters, array $context = array())
    {
        $out = array();
        foreach ($parameters as $parameter) {
            if (!is_array($parameter)) {
                continue;
            }
            $name = trim((string) ($parameter['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $location = strtolower(trim((string) ($parameter['location'] ?? 'query')));
            $dataType = $this->inferRequestDataType(
                $name,
                (string) ($parameter['data_type'] ?? 'string')
            );
            $row = $parameter;
            $row['data_type'] = $dataType;

            $raw = $parameter['example_value'] ?? null;
            $default = $parameter['default_value'] ?? null;
            $useExisting = !$this->isGenericRequestExample($raw);
            $useDefault = !$useExisting && !$this->isGenericRequestExample($default);

            // "true"/"false" are valid for booleans; do not treat as generic then.
            if (!$useExisting && is_scalar($raw)
                && in_array(strtolower(trim((string) $raw)), array('true', 'false'), true)
                && in_array($dataType, array('boolean', 'bool'), true)
            ) {
                $useExisting = true;
            }

            // Message-like fields must follow endpoint action intent (Internal Note vs
            // Reply vs Attachments vs Create). Override stale shared DB illustrations
            // in memory only — never write back to ag_parameters.
            if ($useExisting && $this->shouldRegenerateRequestField($name, $context, $raw)) {
                $useExisting = false;
                $useDefault = false;
            }

            if ($useExisting) {
                $row['example_value'] = is_bool($raw) || is_int($raw) || is_float($raw) || is_array($raw)
                    ? $raw
                    : (string) $raw;
            } elseif ($useDefault) {
                $row['example_value'] = is_bool($default) || is_int($default) || is_float($default) || is_array($default)
                    ? $default
                    : (string) $default;
            } elseif (in_array($location, array('body', 'query', 'path'), true)) {
                $value = $this->requestExampleValue($name, $dataType, $location, $context);
                if (is_array($value) || $value instanceof \stdClass) {
                    $row['example_value'] = json_encode($value);
                } elseif (is_bool($value)) {
                    $row['example_value'] = $value ? 'true' : 'false';
                } elseif (is_int($value) || is_float($value)) {
                    $row['example_value'] = (string) $value;
                } else {
                    $row['example_value'] = (string) $value;
                }
            }

            $out[] = $row;
        }

        return $out;
    }

    /**
     * Detect endpoints that accept multipart file uploads.
     *
     * @param string $method
     * @param string $path
     * @param string $name
     * @param array  $parameters
     * @return bool
     */
    public function isMultipartUploadRequest($method, $path, $name = '', array $parameters = array())
    {
        $method = strtoupper(trim((string) $method));
        if (!in_array($method, array('POST', 'PUT', 'PATCH'), true)) {
            return false;
        }
        $hay = strtolower(trim((string) $path) . ' ' . trim((string) $name));
        foreach ($parameters as $parameter) {
            if (!is_array($parameter)) {
                continue;
            }
            $pname = strtolower(trim((string) ($parameter['name'] ?? '')));
            $ptype = strtolower(trim((string) ($parameter['data_type'] ?? '')));
            if ($ptype === 'file' || $ptype === 'binary'
                || $pname === 'file' || substr($pname, -5) === '_file'
                || $pname === 'attachment' || $pname === 'attachments'
                || $pname === 'upload' || $pname === 'document_files'
            ) {
                return true;
            }
        }
        if (strpos($hay, 'attachment') !== false || strpos($hay, 'upload') !== false
            || strpos($hay, '/files') !== false || strpos($hay, 'multipart') !== false
        ) {
            return true;
        }

        return false;
    }

    /**
     * Human-readable multipart/form-data request example (documentation only).
     *
     * @param array $parameters
     * @param array $context
     * @return string
     */
    public function buildMultipartRequestExample(array $parameters, array $context = array())
    {
        // Enrich generic placeholders only during NEW ZIP import persistence.
        $useParams = $parameters;
        if (!empty($context['for_zip_import'])) {
            $useParams = $this->enrichRequestParameters($parameters, $context);
        }
        $boundary = '----ApiGuideFormBoundary7MA4YWxkTrZu0gW';
        $parts = array();
        $hasFile = false;

        foreach ($useParams as $parameter) {
            if (!is_array($parameter)) {
                continue;
            }
            $location = strtolower(trim((string) ($parameter['location'] ?? '')));
            if ($location !== 'body' && $location !== 'query') {
                continue;
            }
            $name = trim((string) ($parameter['name'] ?? ''));
            if ($name === '' || strtolower($name) === 'authorization') {
                continue;
            }
            $dataType = strtolower((string) ($parameter['data_type'] ?? 'string'));
            $value = isset($parameter['example_value']) ? $parameter['example_value'] : '';
            if ($dataType === 'file' || strtolower($name) === 'file'
                || substr(strtolower($name), -5) === '_file'
                || strtolower($name) === 'attachments' || strtolower($name) === 'attachment'
            ) {
                $filename = is_scalar($value) && trim((string) $value) !== ''
                    ? (string) $value
                    : 'screenshot-login.png';
                $hasFile = true;
                $parts[] = '--' . $boundary . "\n"
                    . 'Content-Disposition: form-data; name="' . $name . '"; filename="' . $filename . "\"\n"
                    . "Content-Type: image/png\n\n"
                    . '(binary file bytes)';
                continue;
            }
            $parts[] = '--' . $boundary . "\n"
                . 'Content-Disposition: form-data; name="' . $name . "\"\n\n"
                . (is_scalar($value) ? (string) $value : json_encode($value));
        }

        if (!$hasFile) {
            $parts[] = '--' . $boundary . "\n"
                . "Content-Disposition: form-data; name=\"file\"; filename=\"screenshot-login.png\"\n"
                . "Content-Type: image/png\n\n"
                . '(binary file bytes)';
        }

        $parts[] = '--' . $boundary . '--';

        return "Content-Type: multipart/form-data; boundary=" . $boundary . "\n\n"
            . implode("\n", $parts);
    }
}
