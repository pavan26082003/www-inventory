<?php

namespace App\Services\APIGuide;

/**
 * Shared request JSON / multipart builder for endpoint docs and Send preview.
 *
 * Source of truth: documented ag_parameters only (example_value → default_value).
 * Name-aware enrichment of generic placeholders runs only when context includes
 * for_zip_import (NEW ZIP import save path). Catalogue views and Send use
 * stored values unchanged. Never invents undocumented fields. Never writes DB.
 *
 * PHP 7.4.33 compatible.
 */
class APIGuideRequestBodyBuilder
{
    /** @var APIGuideEndpointAwareExampleGenerator */
    protected $generator;

    public function __construct(APIGuideEndpointAwareExampleGenerator $generator = null)
    {
        $this->generator = $generator ?: new APIGuideEndpointAwareExampleGenerator();
    }

    /**
     * Body parameters only (for POST/PUT/PATCH request JSON).
     *
     * @param array $parameters
     * @param array $context optional method/path/name/module_slug
     * @return array
     */
    public function buildBodyPayload(array $parameters, array $context = array())
    {
        return $this->buildPayload($parameters, 'body', $context);
    }

    /**
     * Prefer body values; if none, use query values (Edit API preview).
     *
     * @param array $parameters
     * @param array $context
     * @return array
     */
    public function buildPreviewPayload(array $parameters, array $context = array())
    {
        $body = $this->buildPayload($parameters, 'body', $context);
        if (!empty($body)) {
            return $body;
        }

        return $this->buildPayload($parameters, 'query', $context);
    }

    /**
     * Full endpoint request preview for docs/Send.
     *
     * @param array $context method, path, name, module_slug, parameters
     * @return array{content_type:string,body:string,is_multipart:bool,payload:array}
     */
    public function buildEndpointRequestPreview(array $context)
    {
        $method = strtoupper(trim((string) ($context['method'] ?? 'GET')));
        $path = (string) ($context['path'] ?? '');
        $name = (string) ($context['name'] ?? '');
        $parameters = isset($context['parameters']) && is_array($context['parameters'])
            ? $context['parameters']
            : array();

        if (!in_array($method, array('POST', 'PUT', 'PATCH', 'DELETE'), true)) {
            return array(
                'content_type' => '',
                'body' => '',
                'is_multipart' => false,
                'payload' => array(),
            );
        }

        if ($this->generator->isMultipartUploadRequest($method, $path, $name, $parameters)) {
            return array(
                'content_type' => 'multipart/form-data',
                'body' => $this->generator->buildMultipartRequestExample($parameters, $context),
                'is_multipart' => true,
                'payload' => array(),
            );
        }

        $payload = $this->buildBodyPayload($parameters, $context);
        if (empty($payload) && $method === 'DELETE') {
            return array(
                'content_type' => '',
                'body' => '',
                'is_multipart' => false,
                'payload' => array(),
            );
        }

        return array(
            'content_type' => 'application/json',
            'body' => $this->encodeJson($payload),
            'is_multipart' => false,
            'payload' => $payload,
        );
    }

    /**
     * @param array  $parameters
     * @param string $locationFilter empty = all of body+query
     * @param array  $context
     * @return array
     */
    public function buildPayload(array $parameters, $locationFilter = '', array $context = array())
    {
        $locationFilter = strtolower(trim((string) $locationFilter));
        // Name-aware request enrichment is ZIP-import only. Catalogue views and
        // Send must show stored parameter example_value values unchanged.
        $useParams = $parameters;
        if (!empty($context['for_zip_import'])) {
            $useParams = $this->generator->enrichRequestParameters($parameters, $context);
        }
        $payload = array();

        foreach ($useParams as $parameter) {
            if (!is_array($parameter)) {
                continue;
            }

            $name = trim((string) ($parameter['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $location = strtolower(trim((string) ($parameter['location'] ?? 'query')));
            if ($locationFilter !== '' && $location !== $locationFilter) {
                continue;
            }

            if ($location !== 'body' && $location !== 'query') {
                continue;
            }

            // Files belong in multipart previews, not JSON bodies.
            $dataType = strtolower(trim((string) ($parameter['data_type'] ?? 'string')));
            if ($dataType === 'file' || $dataType === 'binary') {
                continue;
            }

            $raw = $parameter['example_value'] ?? null;
            if ($raw === null || (is_scalar($raw) && trim((string) $raw) === '')) {
                $raw = $parameter['default_value'] ?? null;
            }
            if ($raw === null || (is_scalar($raw) && trim((string) $raw) === '')) {
                continue;
            }

            $payload[$name] = $this->scalarValue($parameter, $raw);
        }

        return $payload;
    }

    /**
     * @param array $parameters
     * @param array $context
     * @return string
     */
    public function toPreviewJson(array $parameters, array $context = array())
    {
        return $this->encodeJson($this->buildPreviewPayload($parameters, $context));
    }

    /**
     * @param array $parameters
     * @param array $context
     * @return string
     */
    public function toBodyJson(array $parameters, array $context = array())
    {
        $payload = $this->buildBodyPayload($parameters, $context);

        if (empty($payload)) {
            return '';
        }

        return $this->encodeJson($payload);
    }

    /**
     * @param array $payload
     * @return string
     */
    public function encodeJson(array $payload)
    {
        if (empty($payload)) {
            return '{}';
        }

        $json = json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return is_string($json) ? $json : '{}';
    }

    /**
     * @param array $parameter
     * @param mixed $raw
     * @return mixed
     */
    protected function scalarValue(array $parameter, $raw)
    {
        if (is_array($raw) || is_bool($raw) || is_int($raw) || is_float($raw)) {
            return $raw;
        }
        if ($raw instanceof \stdClass) {
            return $raw;
        }

        $type = strtolower(trim((string) ($parameter['data_type'] ?? 'string')));
        $name = (string) ($parameter['name'] ?? '');
        if ($type === 'string' || $type === '') {
            $type = $this->generator->inferRequestDataType($name, $type);
        }
        $text = trim((string) $raw);
        $first = isset($text[0]) ? $text[0] : '';

        if ($first === '{' || $first === '[') {
            $decoded = json_decode($text, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        if (in_array($type, array('integer', 'int'), true) && preg_match('/^-?\d+$/', $text)) {
            return (int) $text;
        }

        if (
            in_array($type, array('number', 'float', 'decimal', 'double'), true)
            && is_numeric($text)
        ) {
            return (float) $text;
        }

        if (in_array($type, array('boolean', 'bool'), true)) {
            return in_array(strtolower($text), array('1', 'true', 'yes', 'on'), true);
        }

        // Name-based integer casting when ZIP left *_id as string "42".
        if (preg_match('/(^id$|_id$)/i', $name) && preg_match('/^-?\d+$/', $text)) {
            return (int) $text;
        }

        return $text;
    }
}
