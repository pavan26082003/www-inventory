<?php

namespace App\Services\Sales;

/**
 * Merges shared parameters, templates and families into one product configuration.
 * Formulas stay referenced by code. This class does not price a quotation.
 * PHP 7.4 compatible.
 */
class SalesCpqInheritanceService
{
    /**
     * @param array<string,mixed> $library
     * @param array<string,mixed> $product
     * @return array<string,mixed>
     */
    public function resolve(array $library, array $product)
    {
        $parameters = $this->index($library['parameters'] ?? array(), 'code');
        $templates = $this->index($library['templates'] ?? array(), 'code');
        $families = $this->index($library['families'] ?? array(), 'code');
        $formulas = $this->index($library['formulas'] ?? array(), 'code');
        $templateCodes = array();
        $familyCode = trim((string) ($product['family_code'] ?? ''));
        if ($familyCode !== '') {
            if (!isset($families[$familyCode])) {
                throw new \InvalidArgumentException('Product family ' . $familyCode . ' was not found.');
            }
            foreach ((array) ($families[$familyCode]['template_codes'] ?? array()) as $code) {
                $code = trim((string) $code);
                if ($code !== '') {
                    $templateCodes[$code] = 'family:' . $familyCode;
                }
            }
        }
        foreach ((array) ($product['template_codes'] ?? array()) as $code) {
            $code = trim((string) $code);
            if ($code !== '' && !isset($templateCodes[$code])) {
                $templateCodes[$code] = 'template:' . $code;
            }
        }
        $attributes = array();
        $bindings = array();
        $rules = array();
        $origins = array();
        foreach ($templateCodes as $code => $origin) {
            if (!isset($templates[$code])) {
                throw new \InvalidArgumentException('Configuration template ' . $code . ' was not found.');
            }
            $template = $templates[$code];
            foreach ((array) ($template['parameters'] ?? array()) as $field) {
                if (!is_array($field)) {
                    $field = array('code' => (string) $field);
                }
                $key = trim((string) ($field['code'] ?? $field['key'] ?? ''));
                if ($key === '' || !isset($parameters[$key])) {
                    throw new \InvalidArgumentException('Template ' . $code . ' uses a parameter that is not in the library.');
                }
                $base = $parameters[$key];
                $nextDefault = array_key_exists('default', $field) ? $field['default'] : ($base['default'] ?? '');
                $nextRequired = !empty($field['required']);
                if (isset($attributes[$key])) {
                    $sameDefault = $this->sameValue($attributes[$key]['default'], $nextDefault);
                    if (!$sameDefault || $nextRequired !== !empty($attributes[$key]['required'])) {
                        throw new \InvalidArgumentException('Parameter ' . $key . ' is defined differently by more than one template.');
                    }
                    continue;
                }
                $attributes[$key] = array(
                    'key' => $key,
                    'label' => (string) ($base['name'] ?? $base['label'] ?? $key),
                    'type' => (string) ($base['type'] ?? $base['data_type'] ?? 'number'),
                    'unit' => (string) ($base['unit'] ?? ''),
                    'default' => $nextDefault,
                    'required' => $nextRequired,
                    'min' => $base['min'] ?? ($base['min_value'] ?? null),
                    'max' => $base['max'] ?? ($base['max_value'] ?? null),
                    'options' => isset($base['options']) && is_array($base['options']) ? $base['options'] : array(),
                    'role' => (string) ($field['role'] ?? 'input'),
                    'origin' => 'template:' . $code,
                );
                $origins['parameter:' . $key] = 'template:' . $code;
            }
            foreach ((array) ($template['formulas'] ?? array()) as $binding) {
                if (!is_array($binding)) {
                    $binding = array('code' => (string) $binding, 'role' => 'informational');
                }
                $formulaCode = trim((string) ($binding['code'] ?? ''));
                if ($formulaCode === '') {
                    continue;
                }
                if (isset($bindings[$formulaCode])) {
                    if (($bindings[$formulaCode]['role'] ?? '') !== (string) ($binding['role'] ?? 'informational')) {
                        throw new \InvalidArgumentException('Formula ' . $formulaCode . ' is assigned two different purposes.');
                    }
                    continue;
                }
                $bindings[$formulaCode] = array(
                    'code' => $formulaCode,
                    'role' => (string) ($binding['role'] ?? 'informational'),
                    'map' => isset($binding['map']) && is_array($binding['map']) ? $binding['map'] : array(),
                );
                $origins['formula:' . $formulaCode] = 'template:' . $code;
            }
            foreach ((array) ($template['pricing_rule_codes'] ?? array()) as $ruleCode) {
                $ruleCode = trim((string) $ruleCode);
                if ($ruleCode !== '') {
                    $rules[$ruleCode] = $ruleCode;
                }
            }
        }
        foreach ((array) ($product['overrides'] ?? array()) as $key => $value) {
            $key = trim((string) $key);
            if ($key === '' || !isset($attributes[$key])) {
                continue;
            }
            $attributes[$key]['default'] = $value;
            $attributes[$key]['origin'] = 'product';
            $origins['parameter:' . $key] = 'product';
        }
        $optOut = array();
        foreach ((array) ($product['opt_out'] ?? array()) as $code) {
            $code = trim((string) $code);
            if ($code !== '') {
                $optOut[$code] = $code;
            }
        }
        foreach ($optOut as $code) {
            unset($bindings[$code]);
            $origins['formula:' . $code] = 'opt_out';
        }
        foreach ((array) ($product['extra_formulas'] ?? array()) as $binding) {
            if (!is_array($binding)) {
                continue;
            }
            $formulaCode = trim((string) ($binding['code'] ?? ''));
            if ($formulaCode === '' || isset($optOut[$formulaCode])) {
                continue;
            }
            $bindings[$formulaCode] = array(
                'code' => $formulaCode,
                'role' => (string) ($binding['role'] ?? 'informational'),
                'map' => isset($binding['map']) && is_array($binding['map']) ? $binding['map'] : array(),
            );
            $origins['formula:' . $formulaCode] = 'product';
        }
        if (!$templateCodes && !empty($product['attributes'])) {
            foreach ((array) $product['attributes'] as $field) {
                if (!is_array($field) || empty($field['key'])) {
                    continue;
                }
                $field['origin'] = 'product';
                $attributes[(string) $field['key']] = $field;
                $origins['parameter:' . $field['key']] = 'product';
            }
            foreach ((array) ($product['formulas'] ?? array()) as $binding) {
                if (!is_array($binding) || empty($binding['code'])) {
                    continue;
                }
                $bindings[(string) $binding['code']] = $binding;
                $origins['formula:' . $binding['code']] = 'product';
            }
        }
        foreach ($bindings as $binding) {
            $code = (string) $binding['code'];
            if ($formulas && !isset($formulas[$code])) {
                throw new \InvalidArgumentException('Formula ' . $code . ' is not in the formula library.');
            }
            if (!isset($formulas[$code]['expression'])) {
                continue;
            }
            foreach ($this->identifiers((string) $formulas[$code]['expression']) as $token) {
                if (isset($optOut[$token])) {
                    throw new \InvalidArgumentException('Formula ' . $code . ' still depends on ' . $token . ', which was opted out.');
                }
            }
        }
        return array(
            'mode' => $attributes || $bindings ? 'advanced' : 'simple',
            'attributes' => array_values($attributes),
            'formulas' => array_values($bindings),
            'pricing_rule_codes' => array_values($rules),
            'origins' => $origins,
            'family_code' => $familyCode,
            'template_codes' => array_keys($templateCodes),
            'inherited' => $templateCodes ? true : false,
        );
    }

    /**
     * @param mixed $left
     * @param mixed $right
     */
    protected function sameValue($left, $right)
    {
        if (is_numeric($left) && is_numeric($right)) {
            return abs((float) $left - (float) $right) < 0.0001;
        }
        return (string) $left === (string) $right;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function bulkPlan(array $payload)
    {
        $ids = array();
        foreach ((array) ($payload['product_ids'] ?? array()) as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        if (!$ids && trim((string) ($payload['csv'] ?? '')) !== '') {
            foreach ($this->parseAssignmentCsv((string) $payload['csv']) as $row) {
                if ($row['product_id'] > 0) {
                    $ids[$row['product_id']] = $row['product_id'];
                }
            }
        }
        if (!$ids) {
            throw new \InvalidArgumentException('Select at least one product.');
        }
        $family = trim((string) ($payload['family_code'] ?? ''));
        if ($family === '' && empty($payload['remove'])) {
            throw new \InvalidArgumentException('Choose a product family.');
        }
        return array(
            'product_ids' => array_values($ids),
            'count' => count($ids),
            'family_code' => $family,
            'dry_run' => !empty($payload['dry_run']),
            'remove' => !empty($payload['remove']),
        );
    }

    /**
     * @return array<int,array<string,int|string>>
     */
    public function parseAssignmentCsv($csv)
    {
        $rows = array();
        foreach (preg_split('/\r\n|\n|\r/', trim((string) $csv)) as $line) {
            $line = trim((string) $line);
            if ($line === '' || stripos($line, 'product_id') === 0) {
                continue;
            }
            $bits = str_getcsv($line);
            $rows[] = array(
                'product_id' => (int) ($bits[0] ?? 0),
                'family_code' => trim((string) ($bits[1] ?? '')),
            );
        }
        return $rows;
    }

    /**
     * Example templates. Nothing here is written until an administrator copies one.
     *
     * @return array<int,array<string,mixed>>
     */
    public function starters()
    {
        $common = array(
            array('code' => 'length', 'default' => '', 'required' => true),
            array('code' => 'width', 'default' => '', 'required' => true),
            array('code' => 'thickness', 'default' => '', 'required' => true),
            array('code' => 'quantity', 'default' => 1, 'required' => true),
        );
        return array(
            array('code' => 'steel_fabrication', 'name' => 'Steel fabrication', 'industry_label' => 'Example', 'pricing_model' => 'cost_plus_markup', 'parameters' => array_merge($common, array(array('code' => 'density', 'default' => '', 'required' => true))), 'formulas' => array(array('code' => 'weight_from_volume', 'role' => 'material_weight'), array('code' => 'material_cost_by_weight', 'role' => 'cost_component')), 'pricing_rule_codes' => array()),
            array('code' => 'sheet_metal', 'name' => 'Sheet metal', 'industry_label' => 'Example', 'pricing_model' => 'weight', 'parameters' => $common, 'formulas' => array(array('code' => 'area_rectangle', 'role' => 'informational'), array('code' => 'weight_from_volume', 'role' => 'material_weight')), 'pricing_rule_codes' => array()),
            array('code' => 'wooden_furniture', 'name' => 'Wooden furniture', 'industry_label' => 'Example', 'pricing_model' => 'area', 'parameters' => $common, 'formulas' => array(array('code' => 'area_rectangle', 'role' => 'material_quantity'), array('code' => 'labour_hours_cost', 'role' => 'cost_component')), 'pricing_rule_codes' => array()),
            array('code' => 'plywood_boards', 'name' => 'Plywood and boards', 'industry_label' => 'Example', 'pricing_model' => 'area', 'parameters' => $common, 'formulas' => array(array('code' => 'area_rectangle', 'role' => 'material_quantity'), array('code' => 'material_cost_by_area', 'role' => 'cost_component')), 'pricing_rule_codes' => array()),
            array('code' => 'plastic_moulding', 'name' => 'Plastic moulding', 'industry_label' => 'Example', 'pricing_model' => 'hybrid', 'parameters' => array_merge($common, array(array('code' => 'cavity_count', 'default' => 1, 'required' => true), array('code' => 'machine_hours', 'default' => '', 'required' => true))), 'formulas' => array(array('code' => 'weight_from_volume', 'role' => 'material_weight'), array('code' => 'machine_time_cost', 'role' => 'cost_component')), 'pricing_rule_codes' => array()),
            array('code' => 'electrical_assembly', 'name' => 'Electrical assembly', 'industry_label' => 'Example', 'pricing_model' => 'component', 'parameters' => array(array('code' => 'quantity', 'default' => 1, 'required' => true), array('code' => 'labour_hours', 'default' => '', 'required' => true)), 'formulas' => array(array('code' => 'labour_hours_cost', 'role' => 'cost_component')), 'pricing_rule_codes' => array()),
            array('code' => 'machining', 'name' => 'Machining', 'industry_label' => 'Example', 'pricing_model' => 'machine_time', 'parameters' => array(array('code' => 'quantity', 'default' => 1, 'required' => true), array('code' => 'machine_hours', 'default' => '', 'required' => true)), 'formulas' => array(array('code' => 'machine_time_cost', 'role' => 'cost_component')), 'pricing_rule_codes' => array()),
            array('code' => 'service_hours', 'name' => 'Service by hours', 'industry_label' => 'Example', 'pricing_model' => 'hours', 'parameters' => array(array('code' => 'labour_hours', 'default' => 1, 'required' => true)), 'formulas' => array(array('code' => 'labour_hours_cost', 'role' => 'base_selling_price')), 'pricing_rule_codes' => array()),
            array('code' => 'trading_resale', 'name' => 'Trading resale', 'industry_label' => 'Example', 'pricing_model' => 'quantity_rate', 'parameters' => array(array('code' => 'quantity', 'default' => 1, 'required' => true)), 'formulas' => array(), 'pricing_rule_codes' => array()),
        );
    }

    /**
     * @param array<int,mixed> $rows
     * @return array<string,array<string,mixed>>
     */
    protected function index($rows, $key)
    {
        $out = array();
        foreach ((array) $rows as $row) {
            if (!is_array($row) || !isset($row[$key])) {
                continue;
            }
            $out[(string) $row[$key]] = $row;
        }
        return $out;
    }

    /**
     * @return array<int,string>
     */
    protected function identifiers($expression)
    {
        preg_match_all('/[A-Za-z_][A-Za-z0-9_]*/', (string) $expression, $matches);
        $skip = array('abs' => true, 'min' => true, 'max' => true, 'round' => true, 'ceil' => true, 'floor' => true, 'sqrt' => true);
        $out = array();
        foreach ($matches[0] as $token) {
            $token = strtolower($token);
            if (!isset($skip[$token])) {
                $out[$token] = $token;
            }
        }
        return array_values($out);
    }
}
