<?php

namespace App\Services\APIGuide;

/**
 * Presentation helper for endpoint documentation shown in the API Guide UI.
 *
 * Internal catalogue rows may still contain controller-mapping / verification
 * / ZIP-import notes. Customer Owner and Customer Developer pages must not
 * show those. Admin and Developer catalogue review keeps the stored metadata.
 *
 * PHP 7.4.33 compatible. No database writes.
 */
class APIGuideVisibleDescription
{
    /**
     * Customer-facing Send / response label for every simulated result.
     */
    const CUSTOMER_SIMULATED_LABEL = 'Simulated Response';

    /**
     * @param array $endpoint
     * @return string
     */
    public function forEndpoint(array $endpoint)
    {
        return $this->forDisplay(
            isset($endpoint['description']) ? (string) $endpoint['description'] : '',
            isset($endpoint['name']) ? (string) $endpoint['name'] : ''
        );
    }

    /**
     * Apply visible description cleanup to one endpoint row.
     *
     * @param array $endpoint
     * @return array
     */
    public function applyToEndpoint(array $endpoint)
    {
        $endpoint['description'] = $this->forEndpoint($endpoint);

        return $endpoint;
    }

    /**
     * @param array $endpoints
     * @return array
     */
    public function applyToEndpoints(array $endpoints)
    {
        foreach ($endpoints as $index => $endpoint) {
            if (!is_array($endpoint)) {
                continue;
            }

            $endpoints[$index] = $this->applyToEndpoint($endpoint);
        }

        return $endpoints;
    }

    /**
     * Full customer-facing documentation payload: strip internal verification,
     * controller, ZIP-import and source-inferred notes from descriptions while
     * leaving titles, methods, paths, parameter names/types and JSON examples.
     *
     * Does not invent requirements, statuses or response structures.
     *
     * @param array $endpoint
     * @return array
     */
    public function applyCustomerFacingEndpoint(array $endpoint)
    {
        $endpoint = $this->applyToEndpoint($endpoint);

        if (isset($endpoint['parameters']) && is_array($endpoint['parameters'])) {
            foreach ($endpoint['parameters'] as $index => $parameter) {
                if (!is_array($parameter)) {
                    continue;
                }
                $parameter['description'] = $this->forFieldDescription(
                    isset($parameter['description']) ? (string) $parameter['description'] : ''
                );
                $endpoint['parameters'][$index] = $parameter;
            }
        }

        if (isset($endpoint['responses']) && is_array($endpoint['responses'])) {
            foreach ($endpoint['responses'] as $index => $response) {
                if (!is_array($response)) {
                    continue;
                }
                $response['description'] = $this->forFieldDescription(
                    isset($response['description']) ? (string) $response['description'] : ''
                );
                // Keep example_json as stored; never fabricate a body here.
                unset($response['contract_source']);
                $endpoint['responses'][$index] = $response;
            }
        }

        unset(
            $endpoint['controller'],
            $endpoint['controller_class'],
            $endpoint['controller_method'],
            $endpoint['controller_file'],
            $endpoint['source_file'],
            $endpoint['zip_source'],
            $endpoint['openapi_contract_source'],
            $endpoint['contract_source'],
            $endpoint['verification_status'],
            $endpoint['pending_verification']
        );

        return $endpoint;
    }

    /**
     * @param array $endpoints
     * @return array
     */
    public function applyCustomerFacingEndpoints(array $endpoints)
    {
        foreach ($endpoints as $index => $endpoint) {
            if (!is_array($endpoint)) {
                continue;
            }

            $endpoints[$index] = $this->applyCustomerFacingEndpoint($endpoint);
        }

        return $endpoints;
    }

    /**
     * Apply customer filtering to a module payload (including nested children).
     *
     * @param array $module
     * @return array
     */
    public function applyCustomerFacingModule(array $module)
    {
        if (isset($module['endpoints']) && is_array($module['endpoints'])) {
            $module['endpoints'] = $this->applyCustomerFacingEndpoints($module['endpoints']);
        }

        if (isset($module['children']) && is_array($module['children'])) {
            foreach ($module['children'] as $index => $child) {
                if (!is_array($child)) {
                    continue;
                }
                $module['children'][$index] = $this->applyCustomerFacingModule($child);
            }
        }

        return $module;
    }

    /**
     * Map internal simulator labels to the customer-facing Send label.
     *
     * @param string $label
     * @return string
     */
    public function customerResponseLabel($label = '')
    {
        unset($label);

        return self::CUSTOMER_SIMULATED_LABEL;
    }

    /**
     * Customer-safe simulation meta for documentation Send responses.
     *
     * @param array $simulation
     * @return array
     */
    public function applyCustomerFacingSimulation(array $simulation)
    {
        $simulation['response_label'] = self::CUSTOMER_SIMULATED_LABEL;
        $simulation['response_disclaimer'] = '';
        $simulation['contract_verified'] = false;
        unset(
            $simulation['response_source'],
            $simulation['contract_source'],
            $simulation['openapi_contract_source']
        );

        return $simulation;
    }

    /**
     * Visible description priority:
     * 1) clean/manual description
     * 2) non-technical salvage from mixed text
     * 3) title-based fallback
     *
     * @param string $description
     * @param string $title
     * @return string
     */
    public function forDisplay($description, $title = '')
    {
        $description = $this->stripContractSourceTag(trim((string) $description));
        $title = trim((string) $title);

        if ($description === '') {
            return $this->fallbackFromTitle($title);
        }

        if (!$this->isTechnicalDescription($description)) {
            return $description;
        }

        $salvaged = $this->salvageCleanLines($description);
        if ($salvaged !== '') {
            return $salvaged;
        }

        return $this->fallbackFromTitle($title);
    }

    /**
     * Parameter / response field notes: blank when only internal analysis text.
     *
     * @param string $description
     * @return string
     */
    public function forFieldDescription($description)
    {
        $description = $this->stripContractSourceTag(trim((string) $description));
        if ($description === '') {
            return '';
        }

        if (!$this->isTechnicalDescription($description)) {
            return $description;
        }

        return $this->salvageCleanLines($description);
    }

    /**
     * @param string $title
     * @return string
     */
    public function fallbackFromTitle($title)
    {
        $title = trim((string) $title);

        if ($title === '') {
            return '';
        }

        $title = rtrim($title, ". \t");

        if ($title === '') {
            return '';
        }

        if (function_exists('mb_substr') && function_exists('mb_strtolower')) {
            $first = mb_strtoupper(mb_substr($title, 0, 1));
            $rest = mb_strtolower(mb_substr($title, 1));
            $text = $first . $rest;
        } else {
            $text = strtoupper(substr($title, 0, 1)) . strtolower(substr($title, 1));
        }

        return $text . '.';
    }

    /**
     * @param string $text
     * @return bool
     */
    public function isTechnicalDescription($text)
    {
        $text = trim((string) $text);

        if ($text === '') {
            return false;
        }

        $lower = strtolower($text);

        $needles = array(
            'source-inferred',
            'source inferred',
            'not verified',
            'pending verification',
            'verification pending',
            'runtime verification',
            'runtime contract not verified',
            'verify type and requirement',
            'verify type',
            'code-verified',
            'controller mapping',
            'controller:',
            'controller method',
            'controller filename',
            'mapped to',
            'route-discovered',
            'source verification',
            'zip-import',
            'zip import',
            'contract_source',
            '[contract_source=',
            'illustrative; verify',
            'example is illustrative',
            'partial source-inferred',
            'unsupported controller method',
        );

        foreach ($needles as $needle) {
            if (strpos($lower, $needle) !== false) {
                return true;
            }
        }

        if (preg_match('/\b\w*controller\s*::\s*\w+\s*\(/i', $text)) {
            return true;
        }

        if (preg_match('/::\w+\s*\(\s*\)/', $text)) {
            return true;
        }

        if (preg_match('/\bcontroller\b/i', $text) && preg_match('/\.(php)\b/i', $text)) {
            return true;
        }

        return false;
    }

    /**
     * @param string $description
     * @return string
     */
    protected function stripContractSourceTag($description)
    {
        $description = preg_replace('/^\s*\[contract_source=[^\]]+\]\s*/i', '', (string) $description);
        if (!is_string($description)) {
            return '';
        }

        return trim($description);
    }

    /**
     * @param string $description
     * @return string
     */
    protected function salvageCleanLines($description)
    {
        $parts = preg_split('/\r\n|\r|\n|\.\s+/', (string) $description);
        if (!is_array($parts)) {
            return '';
        }

        $kept = array();

        foreach ($parts as $part) {
            $part = trim((string) $part);
            $part = $this->stripContractSourceTag($part);
            $part = rtrim($part, '.');
            $part = trim($part);

            if ($part === '' || $this->isTechnicalDescription($part)) {
                continue;
            }

            $kept[] = $part;
        }

        if (empty($kept)) {
            return '';
        }

        $text = implode('. ', $kept);
        $text = rtrim($text, '.');

        return $text . '.';
    }
}
