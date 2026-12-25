<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Formula masters, cost rates, pricing rules and product configuration.
 * Quotation totals still go through SalesQuotationCalculationService.
 * PHP 7.4 compatible.
 */
class SalesCpqService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesFormulaEngineService */
    protected $formulas;
    /** @var SalesPricingRuleService */
    protected $rules;
    /** @var SalesCostingService */
    protected $costing;
    /** @var SalesQuotationCalculationService */
    protected $calc;

    public function __construct()
    {
        $this->model = null;
        $this->access = new SalesAccessService();
        $this->formulas = new SalesFormulaEngineService();
        $this->rules = new SalesPricingRuleService();
        $this->costing = new SalesCostingService();
        $this->calc = new SalesQuotationCalculationService();
    }

    /**
     * @return SalesBaseModel
     */
    protected function model()
    {
        if (!$this->model) {
            $this->model = new SalesBaseModel();
        }
        return $this->model;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function calculate(array $context, array $payload)
    {
        $this->assertReader($context);
        $bindings = array();
        if (isset($payload['bindings']) && is_array($payload['bindings']) && $payload['bindings']) {
            $bindings = $this->bindingsFrom($payload['bindings']);
            $payload['formula_codes'] = array();
            foreach ($bindings as $binding) {
                $payload['formula_codes'][] = $binding['code'];
            }
        }
        $inputs = $this->applyVariableMaps($bindings, $this->inputs($payload));
        $payload['units'] = $this->applyVariableMaps($bindings, (array) ($payload['units'] ?? array()));
        $formulaRows = $this->resolveFormulas($context, $payload);
        $run = array('outputs' => array(), 'steps' => array(), 'versions' => array(), 'units' => array());
        if ($formulaRows) {
            $run = $this->formulas->run($formulaRows, $inputs, (array) ($payload['units'] ?? array()));
            $names = array();
            foreach ($formulaRows as $formulaRow) {
                $names[(string) ($formulaRow['code'] ?? '')] = trim((string) ($formulaRow['name'] ?? ''));
            }
            foreach ($run['steps'] as $index => $step) {
                $name = isset($names[(string) ($step['code'] ?? '')]) ? $names[(string) $step['code']] : '';
                $run['steps'][$index]['label'] = $name !== '' ? $name : (string) ($step['output'] ?? 'Calculated value');
            }
            foreach ($run['outputs'] as $key => $value) {
                $inputs[$key] = $value;
            }
        }
        $ruleResult = $this->rules->apply($this->resolveRules($context, $payload), $inputs);
        if (!empty($ruleResult['blocked'])) {
            throw new \InvalidArgumentException(implode(' ', $ruleResult['messages']));
        }
        $inputs = $ruleResult['context'];
        $hasCost = !empty($payload['cost']) && is_array($payload['cost']);
        $inputs = $this->applyPriceBindings($bindings, $formulaRows, $run['outputs'], $inputs, $hasCost);
        $internal = null;
        $line = null;
        if ($hasCost) {
            $cost = array_merge($payload['cost'], $inputs);
            foreach (array('purchased_weight_kg', 'finished_weight_kg', 'material_rate', 'scrap_rate', 'hardware_cost', 'labour_cost', 'overhead_pct', 'markup_pct', 'margin_pct', 'tax_rate') as $key) {
                if (array_key_exists($key, $inputs) && !array_key_exists($key, $cost)) {
                    $cost[$key] = $inputs[$key];
                }
            }
            if (isset($inputs['discount_type'])) {
                $cost['discount_type'] = $inputs['discount_type'];
                $cost['discount_value'] = $inputs['discount_pct'] ?? $inputs['discount_amount'] ?? ($cost['discount_value'] ?? 0);
            }
            $this->assertCostRateUnits($cost, (array) ($payload['units'] ?? array()), (array) ($run['units'] ?? array()));
            $internal = $this->costing->waterfall($cost);
            $discountValue = (float) ($cost['discount_value'] ?? 0);
            $line = $this->calc->line(array(
                'quantity' => $internal['quantity'],
                'unit_price' => $internal['unit_selling_price'],
                'discount_type' => $internal['discount_type'],
                'discount_pct' => $internal['discount_type'] === 'percent' ? $discountValue : 0,
                'discount_amount' => $internal['discount_type'] === 'amount' ? $discountValue : 0,
                'tax_rate' => $internal['tax_rate'],
            ));
        } else {
            $unit = $inputs['selling_price'] ?? $inputs['unit_price'] ?? ($payload['unit_price'] ?? null);
            if ($unit !== null && $unit !== '') {
                $line = $this->calc->line(array(
                    'quantity' => $payload['quantity'] ?? ($inputs['quantity'] ?? 1),
                    'unit_price' => $unit,
                    'discount_type' => $inputs['discount_type'] ?? ($payload['discount_type'] ?? 'none'),
                    'discount_pct' => $inputs['discount_pct'] ?? ($payload['discount_pct'] ?? 0),
                    'discount_amount' => $inputs['discount_amount'] ?? ($payload['discount_amount'] ?? 0),
                    'tax_rate' => $inputs['tax_rate'] ?? ($payload['tax_rate'] ?? 0),
                ));
            }
        }
        if ($line && isset($inputs['pricing_adjustment'])) {
            $line = $this->calc->line(array(
                'quantity' => $line['quantity'],
                'unit_price' => (float) $line['unit_price'] + (float) $inputs['pricing_adjustment'],
                'discount_type' => $line['discount_type'],
                'discount_pct' => $line['discount_pct'],
                'discount_amount' => $line['discount_type'] === 'amount' ? $line['discount_amount'] : 0,
                'tax_rate' => $line['tax_rate'],
            ));
        }
        $document = $line ? $this->calc->document(array($line), array(
            'shipping_amount' => $payload['shipping_amount'] ?? ($payload['ship'] ?? 0),
        )) : null;
        $customerSteps = $internal ? $internal['customer'] : ($document ? array('steps' => $document['steps'], 'total_amount' => (float) $document['calculated_total']) : array('steps' => array(), 'total_amount' => 0));
        $result = array(
            'inputs' => $this->publicInputs($payload, $inputs),
            'formula_steps' => $run['steps'],
            'formula_versions' => $run['versions'],
            'rules' => $ruleResult['applied'],
            'needs_approval' => !empty($ruleResult['needs_approval']),
            'messages' => $ruleResult['messages'],
            'line' => $line,
            'document' => $document,
            'customer' => $customerSteps,
            'total_amount' => (float) ($document['calculated_total'] ?? ($customerSteps['total_amount'] ?? 0)),
        );
        if ($this->canMargin($context)) {
            $result['costing'] = $internal;
        }
        return $result;
    }

    /**
     * Quotation response. Snapshots keep the full service result, including formula codes.
     *
     * @param array<string,mixed> $result
     * @return array<string,mixed>
     */
    public function calculationForClient(array $context, array $result)
    {
        $manager = $this->canSetupCpq($context);
        $steps = array();
        foreach ((array) ($result['formula_steps'] ?? array()) as $step) {
            if (!is_array($step)) {
                continue;
            }
            unset($step['expression']);
            if (!$manager) {
                unset($step['code'], $step['version']);
            }
            $steps[] = $step;
        }
        $result['formula_steps'] = $steps;
        if (!$manager) {
            unset($result['formula_versions']);
        }
        return $result;
    }

    /**
     * Price one quotation line from stored formulas. Client expressions are ignored.
     *
     * @param array<string,mixed> $cpq
     * @param array<string,mixed> $line
     * @return array{line:array<string,mixed>,snapshot:array<string,mixed>}
     */
    public function applyLineConfiguration(array $context, array $cpq, array $line)
    {
        $cpq['formula_codes'] = $cpq['formula_codes'] ?? ($cpq['formulas'] ?? array());
        unset($cpq['inline_formulas']);
        if (empty($cpq['unit_price']) && isset($line['unit_price'])) {
            $cpq['unit_price'] = $line['unit_price'];
        }
        $productId = (int) ($line['product_id'] ?? 0);
        if ($productId > 0) {
            $this->assertProductInputs($context, $productId, isset($cpq['inputs']) && is_array($cpq['inputs']) ? $cpq['inputs'] : array());
            $cpq['units'] = $this->configurationUnits($context, $productId, isset($cpq['units']) && is_array($cpq['units']) ? $cpq['units'] : array());
        }
        $cpq['quantity'] = $line['quantity'] ?? 1;
        $cpq['tax_rate'] = $line['tax_rate'] ?? 0;
        $cpq['discount_type'] = $line['discount_type'] ?? 'percent';
        $cpq['discount_pct'] = $line['discount_pct'] ?? 0;
        $priced = $this->calculate($context, $cpq);
        if (!empty($priced['line']['unit_price'])) {
            $line['unit_price'] = $priced['line']['unit_price'];
            $rebuilt = $this->calc->line(array_merge($line, array(
                'unit_price' => $line['unit_price'],
                'discount_type' => $line['discount_type'],
                'discount_pct' => $line['discount_pct'],
                'tax_rate' => $line['tax_rate'],
            )));
            $line = array_merge($line, $rebuilt);
        }
        $specs = array();
        foreach ((array) ($priced['formula_steps'] ?? array()) as $step) {
            if (preg_match('/cost|margin|markup|overhead|scrap|profit/i', (string) ($step['code'] ?? ''))) {
                continue;
            }
            $specs[] = $step['output'] . ': ' . $step['value'] . ($step['unit'] !== '' ? (' ' . $step['unit']) : '');
        }
        if ($specs && trim((string) ($line['description'] ?? '')) === '') {
            $line['description'] = implode('; ', $specs);
        }
        return array(
            'line' => $line,
            'snapshot' => array(
                'product_id' => (int) ($line['product_id'] ?? 0),
                'inputs' => $priced['inputs'] ?? array(),
                'bindings' => isset($cpq['bindings']) && is_array($cpq['bindings']) ? $cpq['bindings'] : array(),
                'pricing_rule_codes' => isset($cpq['pricing_rule_codes']) && is_array($cpq['pricing_rule_codes']) ? array_values($cpq['pricing_rule_codes']) : array(),
                'formula_versions' => $priced['formula_versions'] ?? array(),
                'formula_steps' => $priced['formula_steps'] ?? array(),
                'rules' => $priced['rules'] ?? array(),
                'customer_steps' => $priced['customer']['steps'] ?? array(),
                'total_amount' => $priced['total_amount'] ?? 0,
                'costing' => $priced['costing'] ?? null,
                'needs_approval' => !empty($priced['needs_approval']),
            ),
        );
    }

    public function listFormulas(array $context)
    {
        $this->assertManager($context);
        return array('items' => $this->rows($context, 'sales_cpq_formulas'), 'installed' => $this->model()->tableExists('sales_cpq_formulas'));
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function saveFormula(array $context, array $payload)
    {
        $this->assertManager($context);
        $this->requireTable('sales_cpq_formulas');
        $code = $this->code($payload['code'] ?? '');
        $name = trim((string) ($payload['name'] ?? ''));
        $expression = trim((string) ($payload['expression'] ?? ''));
        $output = trim((string) ($payload['output'] ?? $payload['output_key'] ?? $code));
        if ($name === '' || $expression === '') {
            throw new \InvalidArgumentException('Formula name and expression are required.');
        }
        $sample = is_array($payload['sample'] ?? null) ? $payload['sample'] : array();
        $deps = $this->formulas->dependencies($expression);
        $trial = array();
        foreach ($deps as $dep) {
            $trial[$dep] = array_key_exists($dep, $sample) ? $sample[$dep] : 1;
        }
        $this->formulas->evaluate($expression, $trial);
        $version = $this->nextVersion($context, 'sales_cpq_formulas', $code);
        $now = date('Y-m-d H:i:s');
        $this->model()->db()->table('sales_cpq_formulas')
            ->where('company_id', $this->model()->companyId($context))
            ->where('brand_id', $this->model()->brandId($context))
            ->where('code', $code)
            ->where('is_active', 1)
            ->update(array('is_active' => 0, 'updated_at' => $now));
        $row = array(
            'company_id' => $this->model()->companyId($context),
            'brand_id' => $this->model()->brandId($context),
            'code' => $code,
            'name' => $name,
            'category' => trim((string) ($payload['category'] ?? 'general')) ?: 'general',
            'output_key' => $output,
            'output_unit' => trim((string) ($payload['unit'] ?? $payload['output_unit'] ?? '')),
            'expression' => $expression,
            'inputs_json' => json_encode($deps),
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'is_active' => 1,
            'effective_from' => $this->dateOrNull($payload['effective_from'] ?? null),
            'effective_to' => $this->dateOrNull($payload['effective_to'] ?? null),
            'version_no' => $version,
            'created_by' => $this->model()->userId($context),
            'updated_by' => $this->model()->userId($context),
            'created_at' => $now,
            'updated_at' => $now,
        );
        $this->model()->db()->table('sales_cpq_formulas')->insert($row);
        $row['id'] = (int) $this->model()->db()->insertID();
        return $this->formulaDto($row);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function testFormula(array $context, array $payload)
    {
        $this->assertManager($context);
        $expression = trim((string) ($payload['expression'] ?? ''));
        $inputs = is_array($payload['inputs'] ?? null) ? $payload['inputs'] : array();
        $units = is_array($payload['units'] ?? null) ? $payload['units'] : array();
        $result = $this->formulas->evaluateDetailed($expression, $inputs, $units);
        return array(
            'value' => $result['value'],
            'unit' => $result['unit'] ?: (string) ($payload['unit'] ?? ''),
            'dependencies' => $this->formulas->dependencies($expression),
        );
    }

    public function listRates(array $context)
    {
        $this->assertManager($context);
        return array('items' => $this->rows($context, 'sales_cpq_cost_rates'), 'installed' => $this->model()->tableExists('sales_cpq_cost_rates'));
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function saveRate(array $context, array $payload)
    {
        $this->assertManager($context);
        $this->requireTable('sales_cpq_cost_rates');
        $code = $this->code($payload['code'] ?? '');
        if (!is_numeric($payload['amount'] ?? null)) {
            throw new \InvalidArgumentException('Rate amount is required.');
        }
        $rateType = strtolower(trim((string) ($payload['rate_type'] ?? 'material'))) ?: 'material';
        $unit = $this->assertRateUnit($rateType, (string) ($payload['unit'] ?? ''));
        $now = date('Y-m-d H:i:s');
        $row = array(
            'company_id' => $this->model()->companyId($context),
            'brand_id' => $this->model()->brandId($context),
            'code' => $code,
            'name' => trim((string) ($payload['name'] ?? $code)),
            'rate_type' => $rateType,
            'amount' => number_format((float) $payload['amount'], 4, '.', ''),
            'unit' => $unit,
            'currency' => trim((string) ($payload['currency'] ?? 'INR')) ?: 'INR',
            'scope_json' => json_encode(is_array($payload['scope'] ?? null) ? $payload['scope'] : array()),
            'source_note' => trim((string) ($payload['source_note'] ?? '')),
            'effective_from' => $this->dateOrNull($payload['effective_from'] ?? null),
            'effective_to' => $this->dateOrNull($payload['effective_to'] ?? null),
            'is_active' => array_key_exists('is_active', $payload) ? (!empty($payload['is_active']) ? 1 : 0) : 1,
            'updated_by' => $this->model()->userId($context),
            'updated_at' => $now,
        );
        $existing = $this->findCode($context, 'sales_cpq_cost_rates', $code);
        if ($existing) {
            $this->model()->db()->table('sales_cpq_cost_rates')->where('id', (int) $existing['id'])->update($row);
            $row['id'] = (int) $existing['id'];
        } else {
            $row['created_by'] = $this->model()->userId($context);
            $row['created_at'] = $now;
            $this->model()->db()->table('sales_cpq_cost_rates')->insert($row);
            $row['id'] = (int) $this->model()->db()->insertID();
        }
        return $row;
    }

    public function listPricingRules(array $context)
    {
        $this->assertManager($context);
        return array('items' => $this->rows($context, 'sales_cpq_pricing_rules'), 'installed' => $this->model()->tableExists('sales_cpq_pricing_rules'));
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function savePricingRule(array $context, array $payload)
    {
        $this->assertManager($context);
        $this->requireTable('sales_cpq_pricing_rules');
        $code = $this->code($payload['code'] ?? '');
        $conditions = is_array($payload['conditions'] ?? null) ? $payload['conditions'] : array();
        $actions = is_array($payload['actions'] ?? null) ? $payload['actions'] : array();
        foreach ($actions as $action) {
            if (!is_array($action)) {
                throw new \InvalidArgumentException('Pricing action is invalid.');
            }
            $type = strtolower(trim((string) ($action['type'] ?? '')));
            if (!in_array($type, array('set_rate', 'set', 'discount_percent', 'discount_amount', 'require_approval', 'block'), true)) {
                throw new \InvalidArgumentException('Unknown pricing action: ' . $type);
            }
        }
        $this->rules->apply(array(array(
            'code' => $code,
            'name' => (string) ($payload['name'] ?? $code),
            'is_active' => 1,
            'conditions' => array(),
            'actions' => $actions,
        )), array('probe' => 1));
        $now = date('Y-m-d H:i:s');
        $row = array(
            'company_id' => $this->model()->companyId($context),
            'brand_id' => $this->model()->brandId($context),
            'code' => $code,
            'name' => trim((string) ($payload['name'] ?? $code)),
            'conditions_json' => json_encode($conditions),
            'actions_json' => json_encode($actions),
            'sort_order' => (int) ($payload['sort_order'] ?? 0),
            'is_active' => array_key_exists('is_active', $payload) ? (!empty($payload['is_active']) ? 1 : 0) : 1,
            'effective_from' => $this->dateOrNull($payload['effective_from'] ?? null),
            'effective_to' => $this->dateOrNull($payload['effective_to'] ?? null),
            'updated_by' => $this->model()->userId($context),
            'updated_at' => $now,
        );
        $existing = $this->findCode($context, 'sales_cpq_pricing_rules', $code);
        if ($existing) {
            $this->model()->db()->table('sales_cpq_pricing_rules')->where('id', (int) $existing['id'])->update($row);
            $row['id'] = (int) $existing['id'];
        } else {
            $row['created_by'] = $this->model()->userId($context);
            $row['created_at'] = $now;
            $this->model()->db()->table('sales_cpq_pricing_rules')->insert($row);
            $row['id'] = (int) $this->model()->db()->insertID();
        }
        return $row;
    }

    /**
     * Reject values that break the product's saved parameter rules.
     *
     * @param array<string,mixed> $inputs
     */
    public function assertProductInputs(array $context, $productId, array $inputs)
    {
        $config = $this->configuration($context, $productId);
        $fields = isset($config['item']['attributes']) && is_array($config['item']['attributes']) ? $config['item']['attributes'] : array();
        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }
            $type = (string) ($field['type'] ?? 'number');
            if (!in_array($type, array('number', 'decimal', 'boolean'), true)) {
                continue;
            }
            if (!$this->configuredFieldVisible($field, $inputs)) {
                continue;
            }
            $key = (string) ($field['key'] ?? '');
            $label = trim((string) ($field['label'] ?? '')) !== '' ? (string) $field['label'] : $key;
            $present = $key !== '' && array_key_exists($key, $inputs) && $inputs[$key] !== '' && $inputs[$key] !== null;
            if (!empty($field['required']) && !$present) {
                throw new \InvalidArgumentException($label . ' is required.');
            }
            if (!$present) {
                continue;
            }
            if (!is_numeric($inputs[$key])) {
                throw new \InvalidArgumentException($label . ' must be a number.');
            }
            $value = (float) $inputs[$key];
            if (isset($field['min']) && $field['min'] !== null && $field['min'] !== '' && $value < (float) $field['min']) {
                throw new \InvalidArgumentException($label . ' is below ' . $field['min'] . '.');
            }
            if (isset($field['max']) && $field['max'] !== null && $field['max'] !== '' && $value > (float) $field['max']) {
                throw new \InvalidArgumentException($label . ' is above ' . $field['max'] . '.');
            }
        }
    }

    /**
     * @param array<string,mixed> $field
     * @param array<string,mixed> $inputs
     */
    protected function configuredFieldVisible(array $field, array $inputs)
    {
        if (empty($field['show_when']) || !is_array($field['show_when'])) {
            return true;
        }
        $watch = (string) ($field['show_when']['field'] ?? '');
        if ($watch === '') {
            return true;
        }
        $current = array_key_exists($watch, $inputs) ? (string) $inputs[$watch] : '';
        $expected = (string) ($field['show_when']['value'] ?? '');
        if ((string) ($field['show_when']['op'] ?? 'eq') === 'neq') {
            return $current !== $expected;
        }
        return $current === $expected;
    }

    public function configuration(array $context, $productId)
    {
        $this->assertReader($context);
        $productId = (int) $productId;
        if ($productId <= 0 || !$this->model()->tableExists('sales_cpq_product_configs')) {
            return array('product_id' => $productId, 'installed' => $this->model()->tableExists('sales_cpq_product_configs'), 'item' => null);
        }
        $builder = $this->model()->db()->table('sales_cpq_product_configs')->where('product_id', $productId)->where('is_active', 1);
        $this->model()->applyTenant($builder, $context);
        $row = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
        $direct = $row ? $this->configDto($row) : null;
        if ($this->model()->tableExists('sales_cpq_assignments')) {
            $assignment = $this->assignmentFor($context, $productId);
            if ($assignment) {
                return array(
                    'product_id' => $productId,
                    'installed' => true,
                    'library' => true,
                    'item' => $this->resolveAssignment($context, $assignment, $direct),
                    'direct' => $direct,
                );
            }
        }
        return array('product_id' => $productId, 'installed' => true, 'item' => $direct);
    }

    /**
     * @param array<string,mixed> $bindings
     * @param array<string,mixed> $inputs
     * @return array<string,mixed>
     */
    protected function applyVariableMaps(array $bindings, array $inputs)
    {
        foreach ($bindings as $binding) {
            if (empty($binding['map']) || !is_array($binding['map'])) {
                continue;
            }
            foreach ($binding['map'] as $variable => $source) {
                if (!array_key_exists($variable, $inputs) && array_key_exists($source, $inputs)) {
                    $inputs[$variable] = $inputs[$source];
                }
            }
        }
        return $inputs;
    }

    /**
     * @param array<string,mixed>|null $direct
     * @return array<string,mixed>
     */
    protected function resolveAssignment(array $context, array $assignment, $direct)
    {
        $library = $this->libraryBundle($context);
        $product = array(
            'family_code' => (string) ($assignment['family_code'] ?? ''),
            'template_codes' => isset($assignment['template_codes']) && is_array($assignment['template_codes']) ? $assignment['template_codes'] : array(),
            'overrides' => isset($assignment['overrides']) && is_array($assignment['overrides']) ? $assignment['overrides'] : array(),
            'opt_out' => isset($assignment['opt_out']) && is_array($assignment['opt_out']) ? $assignment['opt_out'] : array(),
            'extra_formulas' => isset($assignment['extra_formulas']) && is_array($assignment['extra_formulas']) ? $assignment['extra_formulas'] : array(),
        );
        $merged = (new SalesCpqInheritanceService())->resolve($library, $product);
        $prepared = $this->prepareConfiguration($merged);
        $byKey = array();
        foreach ($merged['attributes'] as $field) {
            if (is_array($field) && !empty($field['key'])) {
                $byKey[(string) $field['key']] = (string) ($field['origin'] ?? '');
            }
        }
        foreach ($prepared['attributes'] as $index => $field) {
            $key = (string) ($field['key'] ?? '');
            $prepared['attributes'][$index]['origin'] = isset($byKey[$key]) ? $byKey[$key] : '';
        }
        $formulaNames = array();
        foreach ((array) ($library['formulas'] ?? array()) as $formula) {
            if (is_array($formula) && !empty($formula['code'])) {
                $formulaNames[(string) $formula['code']] = $formula;
            }
        }
        foreach ($prepared['formulas'] as $index => $binding) {
            $known = isset($formulaNames[(string) ($binding['code'] ?? '')]) ? $formulaNames[(string) $binding['code']] : array();
            if (!empty($known['name'])) {
                $prepared['formulas'][$index]['label'] = (string) $known['name'];
            }
            if (!empty($known['unit'])) {
                $prepared['formulas'][$index]['unit'] = (string) $known['unit'];
            }
        }
        $prepared['origins'] = $merged['origins'];
        $prepared['family_code'] = $merged['family_code'];
        $prepared['template_codes'] = $merged['template_codes'];
        $prepared['inherited'] = !empty($merged['inherited']);
        $prepared['direct_id'] = is_array($direct) ? (int) ($direct['id'] ?? 0) : 0;
        return $prepared;
    }

    /**
     * @return array<string,mixed>
     */
    protected function libraryBundle(array $context)
    {
        $formulas = array();
        foreach ($this->rows($context, 'sales_cpq_formulas') as $row) {
            if (isset($row['is_active']) && ((string) $row['is_active'] === '0' || $row['is_active'] === 0)) {
                continue;
            }
            $code = (string) ($row['code'] ?? '');
            if ($code === '' || isset($formulas[$code])) {
                continue;
            }
            $formulas[$code] = array(
                'code' => $code,
                'name' => (string) ($row['name'] ?? ''),
                'expression' => (string) ($row['expression'] ?? ''),
                'version' => (int) ($row['version_no'] ?? 1),
                'unit' => (string) ($row['output_unit'] ?? ''),
            );
        }
        return array(
            'parameters' => $this->parameterRows($context),
            'templates' => $this->templateRows($context),
            'families' => $this->familyRows($context),
            'formulas' => array_values($formulas),
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function assignmentFor(array $context, $productId)
    {
        $builder = $this->model()->db()->table('sales_cpq_assignments')->where('product_id', (int) $productId)->where('is_active', 1);
        $this->model()->applyTenant($builder, $context);
        $row = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
        if (!$row) {
            return null;
        }
        return array(
            'id' => (int) $row['id'],
            'product_id' => (int) $row['product_id'],
            'family_code' => (string) ($row['family_code'] ?? ''),
            'template_codes' => $this->jsonList($row['template_codes_json'] ?? '[]'),
            'overrides' => $this->jsonObject($row['overrides_json'] ?? '{}'),
            'opt_out' => $this->jsonList($row['opt_out_json'] ?? '[]'),
            'extra_formulas' => $this->jsonList($row['extra_formulas_json'] ?? '[]'),
        );
    }

    public function listParameters(array $context)
    {
        $this->assertManager($context);
        return array('items' => $this->parameterRows($context), 'installed' => $this->model()->tableExists('sales_cpq_parameters'));
    }

    public function saveParameter(array $context, array $payload)
    {
        $this->assertManager($context);
        $this->requireLibrary('sales_cpq_parameters');
        $code = $this->code($payload['code'] ?? '');
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Parameter name is required.');
        }
        $type = strtolower(trim((string) ($payload['type'] ?? $payload['data_type'] ?? 'number')));
        if (!in_array($type, array('number', 'decimal', 'text', 'select', 'boolean'), true)) {
            throw new \InvalidArgumentException('Parameter type is not supported.');
        }
        $now = date('Y-m-d H:i:s');
        $row = array(
            'name' => $name,
            'description' => trim((string) ($payload['description'] ?? '')),
            'data_type' => $type,
            'unit' => trim((string) ($payload['unit'] ?? '')),
            'options_json' => json_encode(isset($payload['options']) && is_array($payload['options']) ? $payload['options'] : array()),
            'min_value' => is_numeric($payload['min'] ?? null) ? $payload['min'] : null,
            'max_value' => is_numeric($payload['max'] ?? null) ? $payload['max'] : null,
            'is_active' => 1,
            'updated_by' => $this->model()->userId($context),
            'updated_at' => $now,
        );
        $existing = $this->findCode($context, 'sales_cpq_parameters', $code);
        if ($existing) {
            $this->model()->db()->table('sales_cpq_parameters')->where('id', (int) $existing['id'])->update($row);
            $row['id'] = (int) $existing['id'];
        } else {
            $row['company_id'] = $this->model()->companyId($context);
            $row['brand_id'] = $this->model()->brandId($context);
            $row['code'] = $code;
            $row['created_by'] = $this->model()->userId($context);
            $row['created_at'] = $now;
            $this->model()->db()->table('sales_cpq_parameters')->insert($row);
            $row['id'] = (int) $this->model()->db()->insertID();
        }
        $row['code'] = $code;
        return $this->parameterDto($row);
    }

    public function listTemplates(array $context)
    {
        $this->assertManager($context);
        return array('items' => $this->templateRows($context), 'installed' => $this->model()->tableExists('sales_cpq_templates'), 'starters' => (new SalesCpqInheritanceService())->starters());
    }

    public function saveTemplate(array $context, array $payload)
    {
        $this->assertManager($context);
        $this->requireLibrary('sales_cpq_templates');
        if (!empty($payload['starter'])) {
            $payload = $this->starterPayload((string) $payload['starter'], $payload);
        }
        $code = $this->code($payload['code'] ?? '');
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Template name is required.');
        }
        $parameters = isset($payload['parameters']) && is_array($payload['parameters']) ? array_values($payload['parameters']) : array();
        $formulas = isset($payload['formulas']) && is_array($payload['formulas']) ? array_values($payload['formulas']) : array();
        $rules = isset($payload['pricing_rule_codes']) && is_array($payload['pricing_rule_codes']) ? array_values($payload['pricing_rule_codes']) : array();
        $now = date('Y-m-d H:i:s');
        $existing = $this->findCode($context, 'sales_cpq_templates', $code);
        $row = array(
            'name' => $name,
            'description' => trim((string) ($payload['description'] ?? '')),
            'industry_label' => trim((string) ($payload['industry_label'] ?? '')),
            'pricing_model' => trim((string) ($payload['pricing_model'] ?? 'hybrid')) ?: 'hybrid',
            'parameters_json' => json_encode($parameters),
            'formulas_json' => json_encode($formulas),
            'pricing_rule_codes_json' => json_encode($rules),
            'version_no' => $existing ? ((int) ($existing['version_no'] ?? 1)) + 1 : 1,
            'is_active' => 1,
            'updated_by' => $this->model()->userId($context),
            'updated_at' => $now,
        );
        if ($existing) {
            $this->model()->db()->table('sales_cpq_templates')->where('id', (int) $existing['id'])->update($row);
            $row['id'] = (int) $existing['id'];
        } else {
            $row['company_id'] = $this->model()->companyId($context);
            $row['brand_id'] = $this->model()->brandId($context);
            $row['code'] = $code;
            $row['created_by'] = $this->model()->userId($context);
            $row['created_at'] = $now;
            $this->model()->db()->table('sales_cpq_templates')->insert($row);
            $row['id'] = (int) $this->model()->db()->insertID();
        }
        $row['code'] = $code;
        $row['parameters'] = $parameters;
        $row['formulas'] = $formulas;
        $row['pricing_rule_codes'] = $rules;
        return $row;
    }

    public function listFamilies(array $context)
    {
        $this->assertManager($context);
        return array('items' => $this->familyRows($context), 'installed' => $this->model()->tableExists('sales_cpq_families'));
    }

    public function saveFamily(array $context, array $payload)
    {
        $this->assertManager($context);
        $this->requireLibrary('sales_cpq_families');
        $code = $this->code($payload['code'] ?? '');
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Family name is required.');
        }
        $templates = array();
        foreach ((array) ($payload['template_codes'] ?? array()) as $templateCode) {
            $templateCode = trim((string) $templateCode);
            if ($templateCode !== '') {
                $templates[$templateCode] = $templateCode;
            }
        }
        $now = date('Y-m-d H:i:s');
        $existing = $this->findCode($context, 'sales_cpq_families', $code);
        $row = array(
            'name' => $name,
            'description' => trim((string) ($payload['description'] ?? '')),
            'template_codes_json' => json_encode(array_values($templates)),
            'is_active' => 1,
            'updated_by' => $this->model()->userId($context),
            'updated_at' => $now,
        );
        if ($existing) {
            $this->model()->db()->table('sales_cpq_families')->where('id', (int) $existing['id'])->update($row);
            $row['id'] = (int) $existing['id'];
        } else {
            $row['company_id'] = $this->model()->companyId($context);
            $row['brand_id'] = $this->model()->brandId($context);
            $row['code'] = $code;
            $row['created_by'] = $this->model()->userId($context);
            $row['created_at'] = $now;
            $this->model()->db()->table('sales_cpq_families')->insert($row);
            $row['id'] = (int) $this->model()->db()->insertID();
        }
        $row['code'] = $code;
        $row['template_codes'] = array_values($templates);
        return $row;
    }

    public function listAssignments(array $context)
    {
        $this->assertManager($context);
        if (!$this->model()->tableExists('sales_cpq_assignments')) {
            return array('items' => array(), 'installed' => false);
        }
        $builder = $this->model()->db()->table('sales_cpq_assignments')->where('is_active', 1);
        $this->model()->applyTenant($builder, $context);
        $rows = $builder->orderBy('id', 'ASC')->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $items[] = array(
                'product_id' => (int) ($row['product_id'] ?? 0),
                'family_code' => (string) ($row['family_code'] ?? ''),
                'template_codes' => $this->jsonList($row['template_codes_json'] ?? '[]'),
            );
        }
        return array('items' => $items, 'installed' => true);
    }

    /**
     * Assign products to a family. Dry run writes nothing and does not reprice quotations.
     *
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function bulkAssign(array $context, array $payload)
    {
        $this->assertManager($context);
        $this->requireLibrary('sales_cpq_assignments');
        $plan = (new SalesCpqInheritanceService())->bulkPlan($payload);
        if ($plan['family_code'] !== '' && !$plan['remove']) {
            $family = $this->findCode($context, 'sales_cpq_families', $this->code($plan['family_code']));
            if (!$family) {
                throw new \InvalidArgumentException('Product family was not found.');
            }
            $plan['family_code'] = (string) $family['code'];
        }
        if ($plan['dry_run']) {
            $plan['saved'] = 0;
            return $plan;
        }
        $now = date('Y-m-d H:i:s');
        foreach ($plan['product_ids'] as $productId) {
            $this->requireProduct($context, $productId);
            $existing = $this->assignmentFor($context, $productId);
            if ($plan['remove']) {
                if ($existing) {
                    $this->model()->db()->table('sales_cpq_assignments')->where('id', (int) $existing['id'])->update(array(
                        'is_active' => 0,
                        'updated_by' => $this->model()->userId($context),
                        'updated_at' => $now,
                    ));
                }
                continue;
            }
            $row = array(
                'family_code' => $plan['family_code'],
                'template_codes_json' => json_encode(array()),
                'is_active' => 1,
                'updated_by' => $this->model()->userId($context),
                'updated_at' => $now,
            );
            if ($existing) {
                $this->model()->db()->table('sales_cpq_assignments')->where('id', (int) $existing['id'])->update($row);
            } else {
                $row['company_id'] = $this->model()->companyId($context);
                $row['brand_id'] = $this->model()->brandId($context);
                $row['product_id'] = $productId;
                $row['overrides_json'] = '{}';
                $row['opt_out_json'] = '[]';
                $row['extra_formulas_json'] = '[]';
                $row['created_by'] = $this->model()->userId($context);
                $row['created_at'] = $now;
                $this->model()->db()->table('sales_cpq_assignments')->insert($row);
            }
        }
        $plan['saved'] = $plan['count'];
        return $plan;
    }

    /**
     * Product-level override. Does not change the shared family or other products.
     *
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function saveProductAssignment(array $context, $productId, array $payload)
    {
        $this->assertManager($context);
        $this->requireLibrary('sales_cpq_assignments');
        $productId = (int) $productId;
        if ($productId <= 0) {
            throw new \InvalidArgumentException('Product is required.');
        }
        $payload['product_ids'] = array($productId);
        $payload['dry_run'] = false;
        $this->bulkAssign($context, $payload);
        $now = date('Y-m-d H:i:s');
        $assignment = $this->assignmentFor($context, $productId);
        if (!$assignment) {
            throw new \InvalidArgumentException('Assignment was not saved.');
        }
        $this->model()->db()->table('sales_cpq_assignments')->where('id', (int) $assignment['id'])->update(array(
            'overrides_json' => json_encode(isset($payload['overrides']) && is_array($payload['overrides']) ? $payload['overrides'] : array()),
            'opt_out_json' => json_encode(isset($payload['opt_out']) && is_array($payload['opt_out']) ? array_values($payload['opt_out']) : array()),
            'extra_formulas_json' => json_encode(isset($payload['extra_formulas']) && is_array($payload['extra_formulas']) ? array_values($payload['extra_formulas']) : array()),
            'template_codes_json' => json_encode(isset($payload['template_codes']) && is_array($payload['template_codes']) ? array_values($payload['template_codes']) : array()),
            'updated_at' => $now,
        ));
        return $this->configuration($context, $productId);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    protected function parameterRows(array $context)
    {
        if (!$this->model()->tableExists('sales_cpq_parameters')) {
            return array();
        }
        $items = array();
        foreach ($this->rows($context, 'sales_cpq_parameters') as $row) {
            $items[] = $this->parameterDto($row);
        }
        return $items;
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    protected function parameterDto(array $row)
    {
        $options = json_decode((string) ($row['options_json'] ?? '[]'), true);
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'code' => (string) ($row['code'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'type' => (string) ($row['data_type'] ?? 'number'),
            'unit' => (string) ($row['unit'] ?? ''),
            'options' => is_array($options) ? $options : array(),
            'min' => $row['min_value'] ?? null,
            'max' => $row['max_value'] ?? null,
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    protected function templateRows(array $context)
    {
        if (!$this->model()->tableExists('sales_cpq_templates')) {
            return array();
        }
        $items = array();
        foreach ($this->rows($context, 'sales_cpq_templates') as $row) {
            $items[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'code' => (string) ($row['code'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'industry_label' => (string) ($row['industry_label'] ?? ''),
                'pricing_model' => (string) ($row['pricing_model'] ?? ''),
                'parameters' => $this->jsonList($row['parameters_json'] ?? '[]'),
                'formulas' => $this->jsonList($row['formulas_json'] ?? '[]'),
                'pricing_rule_codes' => $this->jsonList($row['pricing_rule_codes_json'] ?? '[]'),
                'version' => (int) ($row['version_no'] ?? 1),
            );
        }
        return $items;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    protected function familyRows(array $context)
    {
        if (!$this->model()->tableExists('sales_cpq_families')) {
            return array();
        }
        $items = array();
        foreach ($this->rows($context, 'sales_cpq_families') as $row) {
            $items[] = array(
                'id' => (int) ($row['id'] ?? 0),
                'code' => (string) ($row['code'] ?? ''),
                'name' => (string) ($row['name'] ?? ''),
                'description' => (string) ($row['description'] ?? ''),
                'template_codes' => $this->jsonList($row['template_codes_json'] ?? '[]'),
            );
        }
        return $items;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    protected function starterPayload($code, array $payload)
    {
        foreach ((new SalesCpqInheritanceService())->starters() as $starter) {
            if ((string) $starter['code'] === $code) {
                $starter['starter'] = null;
                return array_merge($starter, array('code' => $payload['code'] ?? $starter['code'], 'name' => $payload['name'] ?? $starter['name']));
            }
        }
        throw new \InvalidArgumentException('Starter template was not found.');
    }

    /**
     * @return array<int,mixed>
     */
    protected function jsonList($json)
    {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? array_values($decoded) : array();
    }

    /**
     * @return array<string,mixed>
     */
    protected function jsonObject($json)
    {
        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function requireProduct(array $context, $productId)
    {
        if (!$this->model()->tableExists('sales_products')) {
            throw new \InvalidArgumentException('Product master is not available.');
        }
        $builder = $this->model()->db()->table('sales_products')->where('id', (int) $productId);
        $this->model()->applyTenant($builder, $context);
        $row = $builder->get(1)->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Product ' . (int) $productId . ' was not found in this brand.');
        }
    }

    protected function requireLibrary($table)
    {
        if (!$this->model()->tableExists($table)) {
            throw new \InvalidArgumentException('CPQ library storage is not installed. Run database/sales_crm/13_cpq_library.sql.');
        }
    }

    /**
     * @param array<string,mixed> $payload
     */
    public function saveConfiguration(array $context, $productId, array $payload)
    {
        $this->assertManager($context);
        $this->requireTable('sales_cpq_product_configs');
        $productId = (int) $productId;
        if ($productId <= 0) {
            throw new \InvalidArgumentException('Product is required.');
        }
        $prepared = $this->prepareConfiguration($payload);
        $now = date('Y-m-d H:i:s');
        $row = array(
            'mode' => $prepared['mode'],
            'attributes_json' => json_encode($prepared['attributes']),
            'formulas_json' => json_encode($prepared['formulas']),
            'template_json' => json_encode(array('pricing_rule_codes' => $prepared['pricing_rule_codes'])),
            'is_active' => 1,
            'updated_by' => $this->model()->userId($context),
            'updated_at' => $now,
        );
        $current = $this->configuration($context, $productId);
        if (!empty($current['library'])) {
            throw new \InvalidArgumentException('This product inherits a family template. Save a product override instead of copying the template.');
        }
        if (!empty($current['item']['id'])) {
            $this->model()->db()->table('sales_cpq_product_configs')->where('id', (int) $current['item']['id'])->update($row);
            $row['id'] = (int) $current['item']['id'];
        } else {
            $row['company_id'] = $this->model()->companyId($context);
            $row['brand_id'] = $this->model()->brandId($context);
            $row['product_id'] = $productId;
            $row['created_by'] = $this->model()->userId($context);
            $row['created_at'] = $now;
            $this->model()->db()->table('sales_cpq_product_configs')->insert($row);
            $row['id'] = (int) $this->model()->db()->insertID();
        }
        $row['product_id'] = $productId;
        return $this->configDto($row);
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,float>
     */
    protected function inputs(array $payload)
    {
        $inputs = array();
        $source = is_array($payload['inputs'] ?? null) ? $payload['inputs'] : array();
        $hidden = array();
        foreach ((array) ($payload['fields'] ?? array()) as $field) {
            if (!is_array($field)) {
                continue;
            }
            $role = strtolower(trim((string) ($field['pricing_role'] ?? 'display')));
            $key = (string) ($field['key'] ?? $field['field_key'] ?? '');
            if ($key !== '' && $role === 'display') {
                $hidden[$key] = true;
            }
        }
        foreach ($source as $key => $value) {
            if (isset($hidden[$key])) {
                continue;
            }
            if ($value === '' || $value === null || is_array($value)) {
                continue;
            }
            if (!is_numeric($value)) {
                continue;
            }
            $inputs[(string) $key] = (float) $value;
        }
        return $inputs;
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<string,float> $inputs
     * @return array<string,float>
     */
    protected function publicInputs(array $payload, array $inputs)
    {
        if ($this->canMargin(array())) {
            return $inputs;
        }
        return $inputs;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<int,array<string,mixed>>
     */
    protected function resolveFormulas(array $context, array $payload)
    {
        $inline = $payload['inline_formulas'] ?? null;
        if (is_array($inline) && $inline) {
            $this->assertManager($context);
            return $inline;
        }
        $codes = $payload['formula_codes'] ?? array();
        if (is_string($codes)) {
            $codes = preg_split('/[\s,]+/', $codes);
        }
        if (!is_array($codes) || !$codes) {
            return array();
        }
        if (!$this->model()->tableExists('sales_cpq_formulas')) {
            throw new \InvalidArgumentException('Formula masters are not installed. Run database/sales_crm/12_cpq_schema.sql before using formula codes.');
        }
        $wanted = array();
        foreach ($codes as $code) {
            if (is_array($code)) {
                $code = $code['code'] ?? '';
            }
            $code = trim((string) $code);
            if ($code !== '') {
                $wanted[$code] = $code;
            }
        }
        $builder = $this->model()->db()->table('sales_cpq_formulas')->where('is_active', 1);
        $this->model()->applyTenant($builder, $context);
        $builder->whereIn('code', array_values($wanted));
        $rows = $builder->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            if (!$this->effective($row)) {
                continue;
            }
            $out[] = array(
                'code' => $row['code'],
                'name' => (string) ($row['name'] ?? ''),
                'output' => $row['output_key'] ?: $row['code'],
                'expression' => $row['expression'],
                'version' => (int) $row['version_no'],
                'unit' => (string) ($row['output_unit'] ?? ''),
            );
            unset($wanted[$row['code']]);
        }
        if ($wanted) {
            if ($this->access->can($context, 'settings.manage')) {
                throw new \InvalidArgumentException('Unknown formula: ' . implode(', ', array_values($wanted)));
            }
            throw new \InvalidArgumentException('This product cannot be calculated because a formula is not published. Ask an administrator to review the formula library.');
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<int,array<string,mixed>>
     */
    protected function resolveRules(array $context, array $payload)
    {
        if (isset($payload['pricing_rules']) && is_array($payload['pricing_rules'])) {
            return $payload['pricing_rules'];
        }
        $selected = null;
        if (array_key_exists('pricing_rule_codes', $payload)) {
            $selected = array();
            foreach ((array) $payload['pricing_rule_codes'] as $code) {
                if (is_array($code)) {
                    $code = $code['code'] ?? '';
                }
                $code = trim((string) $code);
                if ($code !== '') {
                    $selected[$code] = $code;
                }
            }
            if (!$selected) {
                return array();
            }
        } elseif (empty($payload['use_saved_rules'])) {
            return array();
        }
        if (!$this->model()->tableExists('sales_cpq_pricing_rules')) {
            return array();
        }
        $builder = $this->model()->db()->table('sales_cpq_pricing_rules')->where('is_active', 1);
        if ($selected) {
            $builder->whereIn('code', array_values($selected));
        }
        $this->model()->applyTenant($builder, $context);
        $out = array();
        foreach ($builder->orderBy('sort_order', 'ASC')->get()->getResultArray() as $row) {
            if (!$this->effective($row)) {
                continue;
            }
            $out[] = array(
                'code' => $row['code'],
                'name' => $row['name'],
                'is_active' => 1,
                'version' => 1,
                'conditions' => json_decode((string) ($row['conditions_json'] ?? '[]'), true) ?: array(),
                'actions' => json_decode((string) ($row['actions_json'] ?? '[]'), true) ?: array(),
            );
        }
        return $out;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    protected function rows(array $context, $table)
    {
        if (!$this->model()->tableExists($table)) {
            return array();
        }
        $builder = $this->model()->db()->table($table);
        $this->model()->applyTenant($builder, $context);
        if ($this->model()->db()->fieldExists('deleted_at', $table)) {
            $builder->where('deleted_at', null);
        }
        $builder->orderBy('id', 'DESC');
        return $builder->get()->getResultArray();
    }

    /**
     * @param array<string,mixed> $row
     */
    protected function effective(array $row)
    {
        $today = date('Y-m-d');
        $from = trim((string) ($row['effective_from'] ?? ''));
        $to = trim((string) ($row['effective_to'] ?? ''));
        if ($from !== '' && $from !== '0000-00-00' && $from > $today) {
            return false;
        }
        if ($to !== '' && $to !== '0000-00-00' && $to < $today) {
            return false;
        }
        return true;
    }

    protected function nextVersion(array $context, $table, $code)
    {
        $builder = $this->model()->db()->table($table)->selectMax('version_no', 'max_version');
        $this->model()->applyTenant($builder, $context);
        $builder->where('code', $code);
        $row = $builder->get()->getRowArray();
        return ((int) ($row['max_version'] ?? 0)) + 1;
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function findCode(array $context, $table, $code)
    {
        $builder = $this->model()->db()->table($table)->where('code', $code);
        $this->model()->applyTenant($builder, $context);
        $row = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
        return $row ?: null;
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    protected function formulaDto(array $row)
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'code' => (string) ($row['code'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'category' => (string) ($row['category'] ?? ''),
            'output' => (string) ($row['output_key'] ?? ''),
            'unit' => (string) ($row['output_unit'] ?? ''),
            'expression' => (string) ($row['expression'] ?? ''),
            'version' => (int) ($row['version_no'] ?? 1),
            'active' => !empty($row['is_active']),
        );
    }

    /**
     * @param array<string,mixed> $row
     * @return array<string,mixed>
     */
    /**
     * @return array<string,string>
     */
    public function outputRoles()
    {
        return array(
            'informational' => 'Informational calculation',
            'material_quantity' => 'Material quantity',
            'material_weight' => 'Material weight',
            'cost_component' => 'Cost component',
            'base_selling_price' => 'Base selling price',
            'pricing_adjustment' => 'Pricing adjustment',
        );
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function prepareConfiguration(array $payload)
    {
        $attributes = $this->normalizeAttributes($payload['attributes'] ?? array());
        $formulas = $this->bindingsFrom($payload['formulas'] ?? ($payload['formula_codes'] ?? array()));
        $rules = array();
        $source = $payload['pricing_rule_codes'] ?? array();
        if (!is_array($source) && is_array($payload['template'] ?? null)) {
            $source = $payload['template']['pricing_rule_codes'] ?? array();
        }
        foreach ((array) $source as $code) {
            if (is_array($code)) {
                $code = $code['code'] ?? '';
            }
            $code = trim((string) $code);
            if ($code === '') {
                continue;
            }
            $code = $this->code($code);
            $rules[$code] = $code;
        }
        $priceRoles = 0;
        foreach ($formulas as $formula) {
            if ($formula['role'] === 'base_selling_price' || $formula['role'] === 'cost_component' || $formula['role'] === 'material_weight') {
                $priceRoles++;
            }
        }
        if ($priceRoles > 1) {
            $hasPrice = false;
            $hasCost = false;
            foreach ($formulas as $formula) {
                if ($formula['role'] === 'base_selling_price') {
                    $hasPrice = true;
                }
                if ($formula['role'] === 'cost_component' || $formula['role'] === 'material_weight') {
                    $hasCost = true;
                }
            }
            if ($hasPrice && $hasCost) {
                throw new \InvalidArgumentException('Use either a base selling-price formula or a cost waterfall, so the price is not added twice.');
            }
        }
        return array(
            'mode' => (string) ($payload['mode'] ?? 'advanced') === 'simple' ? 'simple' : 'advanced',
            'attributes' => $attributes,
            'formulas' => $formulas,
            'pricing_rule_codes' => array_values($rules),
        );
    }

    /**
     * One selling-price source. Informational outputs do not become the price.
     *
     * @param array<int,array<string,mixed>> $bindings
     * @param array<int,array<string,mixed>> $formulaRows
     * @param array<string,mixed> $outputs
     * @param array<string,mixed> $inputs
     * @return array<string,mixed>
     */
    public function applyPriceBindings(array $bindings, array $formulaRows, array $outputs, array $inputs, $hasCost)
    {
        if (!$bindings) {
            return $inputs;
        }
        $byCode = array();
        foreach ($formulaRows as $row) {
            if (is_array($row) && !empty($row['code'])) {
                $byCode[(string) $row['code']] = $row;
            }
        }
        $priceOutput = null;
        $adjustOutput = null;
        foreach ($bindings as $binding) {
            $row = isset($byCode[$binding['code']]) ? $byCode[$binding['code']] : null;
            $output = $row ? (string) ($row['output'] ?: $binding['code']) : $binding['code'];
            if ($binding['role'] === 'base_selling_price') {
                $priceOutput = $output;
            }
            if ($binding['role'] === 'pricing_adjustment') {
                $adjustOutput = $output;
            }
        }
        if ($priceOutput !== null && $hasCost) {
            throw new \InvalidArgumentException('A selling-price formula and a cost waterfall would both set the price. Keep one.');
        }
        unset($inputs['selling_price'], $inputs['unit_price']);
        if ($priceOutput !== null) {
            if (!array_key_exists($priceOutput, $outputs)) {
                throw new \InvalidArgumentException('The selling-price formula did not produce a value.');
            }
            $inputs['selling_price'] = (float) $outputs[$priceOutput];
        }
        if ($adjustOutput !== null) {
            if (!array_key_exists($adjustOutput, $outputs)) {
                throw new \InvalidArgumentException('The pricing adjustment formula did not produce a value.');
            }
            if ($priceOutput === null && !$hasCost) {
                throw new \InvalidArgumentException('A pricing adjustment needs a base selling price or a cost waterfall.');
            }
            $inputs['pricing_adjustment'] = (float) $outputs[$adjustOutput];
        }
        return $inputs;
    }

    /**
     * @param array<int,mixed> $formulas
     * @return array<int,array<string,string>>
     */
    protected function bindingsFrom($formulas)
    {
        $roles = $this->outputRoles();
        $out = array();
        $prices = 0;
        $adjustments = 0;
        $seen = array();
        foreach ((array) $formulas as $item) {
            if (is_string($item)) {
                $code = $this->code($item);
                $role = 'informational';
            } elseif (is_array($item)) {
                $code = $this->code($item['code'] ?? '');
                $role = strtolower(trim((string) ($item['role'] ?? 'informational')));
                if ($role === '') {
                    $role = 'informational';
                }
            } else {
                continue;
            }
            if (!isset($roles[$role])) {
                throw new \InvalidArgumentException('Formula role is not supported.');
            }
            if (isset($seen[$code])) {
                throw new \InvalidArgumentException('Formula ' . $code . ' is assigned more than once.');
            }
            $seen[$code] = true;
            if ($role === 'base_selling_price') {
                $prices++;
            }
            if ($role === 'pricing_adjustment') {
                $adjustments++;
            }
            $map = array();
            if (is_array($item) && isset($item['map']) && is_array($item['map'])) {
                foreach ($item['map'] as $variable => $source) {
                    $map[$this->code($variable)] = $this->code($source);
                }
            }
            $out[] = array('code' => $code, 'role' => $role, 'map' => $map);
        }
        if ($prices > 1) {
            throw new \InvalidArgumentException('Only one formula can set the base selling price.');
        }
        if ($adjustments > 1) {
            throw new \InvalidArgumentException('Only one pricing adjustment formula can be assigned.');
        }
        return $out;
    }

    /**
     * @param array<int,mixed> $attributes
     * @return array<int,array<string,mixed>>
     */
    protected function normalizeAttributes($attributes)
    {
        $types = array('number' => true, 'decimal' => true, 'text' => true, 'select' => true, 'boolean' => true);
        $fieldRoles = array('input' => true, 'display' => true, 'price_parameter' => true, 'cost_component' => true, 'calculated' => true);
        $out = array();
        $keys = array();
        foreach ((array) $attributes as $field) {
            if (!is_array($field)) {
                continue;
            }
            $key = $this->code($field['key'] ?? '');
            if (isset($keys[$key])) {
                throw new \InvalidArgumentException('Parameter ' . $key . ' is listed more than once.');
            }
            $keys[$key] = true;
            $type = strtolower(trim((string) ($field['type'] ?? 'number')));
            if ($type === 'dropdown' || $type === 'selection') {
                $type = 'select';
            }
            if (!isset($types[$type])) {
                throw new \InvalidArgumentException('Parameter type is not supported.');
            }
            $options = array();
            foreach ((array) ($field['options'] ?? array()) as $opt) {
                if (is_array($opt)) {
                    $value = trim((string) ($opt['value'] ?? ''));
                    $label = trim((string) ($opt['label'] ?? $value));
                } else {
                    $value = trim((string) $opt);
                    $label = $value;
                }
                if ($value !== '') {
                    $options[] = array('value' => $value, 'label' => $label !== '' ? $label : $value);
                }
            }
            if ($type === 'select' && !$options) {
                throw new \InvalidArgumentException('Select parameter ' . $key . ' needs at least one option.');
            }
            $show = null;
            if (is_array($field['show_when'] ?? null) && trim((string) ($field['show_when']['field'] ?? '')) !== '') {
                $op = strtolower(trim((string) ($field['show_when']['op'] ?? 'eq')));
                if (!in_array($op, array('eq', 'neq'), true)) {
                    $op = 'eq';
                }
                $show = array(
                    'field' => $this->code($field['show_when']['field']),
                    'op' => $op,
                    'value' => (string) ($field['show_when']['value'] ?? ''),
                );
            }
            $role = strtolower(trim((string) ($field['role'] ?? 'input')));
            if (!isset($fieldRoles[$role])) {
                $role = 'input';
            }
            $min = $field['min'] ?? null;
            $max = $field['max'] ?? null;
            $out[] = array(
                'key' => $key,
                'label' => trim((string) ($field['label'] ?? '')) !== '' ? trim((string) $field['label']) : $key,
                'type' => $type,
                'unit' => trim((string) ($field['unit'] ?? '')),
                'default' => $field['default'] ?? '',
                'required' => !empty($field['required']),
                'min' => ($min === '' || $min === null || !is_numeric($min)) ? null : (float) $min,
                'max' => ($max === '' || $max === null || !is_numeric($max)) ? null : (float) $max,
                'options' => $options,
                'show_when' => $show,
                'role' => $role,
                'origin' => trim((string) ($field['origin'] ?? '')),
            );
        }
        foreach ($out as $field) {
            if ($field['show_when'] && !isset($keys[$field['show_when']['field']])) {
                throw new \InvalidArgumentException('Visibility for ' . $field['key'] . ' depends on a parameter that is not on this product.');
            }
        }
        return $out;
    }

    protected function configDto(array $row)
    {
        $attributes = json_decode((string) ($row['attributes_json'] ?? '[]'), true);
        $formulas = json_decode((string) ($row['formulas_json'] ?? '[]'), true);
        $template = json_decode((string) ($row['template_json'] ?? '[]'), true);
        if (!is_array($formulas)) {
            $formulas = array();
        }
        $codes = array();
        $bindings = array();
        foreach ($formulas as $formula) {
            if (is_string($formula)) {
                $codes[] = $formula;
                $bindings[] = array('code' => $formula, 'role' => 'informational');
            } elseif (is_array($formula) && !empty($formula['code'])) {
                $codes[] = (string) $formula['code'];
                $bindings[] = array(
                    'code' => (string) $formula['code'],
                    'role' => (string) ($formula['role'] ?? 'informational'),
                );
            }
        }
        $ruleCodes = array();
        if (is_array($template) && isset($template['pricing_rule_codes']) && is_array($template['pricing_rule_codes'])) {
            $ruleCodes = array_values($template['pricing_rule_codes']);
        }
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'product_id' => (int) ($row['product_id'] ?? 0),
            'mode' => (string) ($row['mode'] ?? 'simple'),
            'attributes' => is_array($attributes) ? $attributes : array(),
            'formulas' => $bindings,
            'formula_codes' => $codes,
            'pricing_rule_codes' => $ruleCodes,
        );
    }

    protected function requireTable($table)
    {
        if (!$this->model()->tableExists($table)) {
            throw new \RuntimeException('CPQ tables are not installed. Run database/sales_crm/12_cpq_schema.sql.');
        }
    }

    protected function code($code)
    {
        $code = strtolower(trim((string) $code));
        $code = preg_replace('/[^a-z0-9_]+/', '_', $code);
        $code = trim((string) $code, '_');
        if ($code === '') {
            throw new \InvalidArgumentException('A code is required.');
        }
        return substr($code, 0, 80);
    }

    protected function dateOrNull($value)
    {
        $value = trim((string) $value);
        if ($value === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        return $value;
    }

    /**
     * Compatible units for a new or edited rate. Existing rows are not rewritten.
     *
     * @return array<int,string>
     */
    public function rateUnitsFor($type)
    {
        $catalog = array(
            'material' => array('INR/kg', 'INR/g', 'INR/m2', 'INR/sqft', 'INR/piece'),
            'scrap' => array('INR/kg', 'INR/g'),
            'labour' => array('INR/hour'),
            'service' => array('INR/hour', 'INR/piece'),
            'machine' => array('INR/hour', 'INR/machine-hour', 'INR/piece'),
            'operation' => array('INR/hour', 'INR/machine-hour', 'INR/piece'),
            'finishing' => array('INR/m2', 'INR/sqft', 'INR/piece'),
            'overhead' => array('percent'),
            'packaging' => array('INR/piece', 'INR'),
            'transport' => array('INR', 'INR/piece', 'INR/km'),
        );
        $type = strtolower(trim((string) $type));
        return isset($catalog[$type]) ? $catalog[$type] : array();
    }

    /**
     * @return string
     */
    public function assertRateUnit($type, $unit)
    {
        $allowed = $this->rateUnitsFor($type);
        if (!$allowed) {
            throw new \InvalidArgumentException('Rate type is not supported.');
        }
        $canonical = $this->canonicalRateUnit($unit);
        if (!in_array($canonical, $allowed, true)) {
            throw new \InvalidArgumentException('Unit ' . trim((string) $unit) . ' does not match a ' . strtolower(trim((string) $type)) . ' rate. Use one of: ' . implode(', ', $allowed) . '.');
        }
        return $canonical;
    }

    /**
     * @return string
     */
    public function canonicalRateUnit($unit)
    {
        $text = strtolower(trim((string) $unit));
        $text = str_replace(array('₹', 'rs.', 'rs', 'inr', 'per', ' '), '', $text);
        $text = str_replace('²', '2', $text);
        $text = str_replace(array('sq.ft.', 'sq.ft', 'sq. ft.'), 'sqft', $text);
        $text = str_replace(array('sqm', 'sq.m'), 'm2', $text);
        $map = array(
            '/kg' => 'INR/kg',
            'kg' => 'INR/kg',
            '/g' => 'INR/g',
            'g' => 'INR/g',
            '/m2' => 'INR/m2',
            'm2' => 'INR/m2',
            '/sqft' => 'INR/sqft',
            'sqft' => 'INR/sqft',
            '/hour' => 'INR/hour',
            'hour' => 'INR/hour',
            '/hr' => 'INR/hour',
            'hr' => 'INR/hour',
            '/machine-hour' => 'INR/machine-hour',
            'machine-hour' => 'INR/machine-hour',
            'machinehour' => 'INR/machine-hour',
            '/piece' => 'INR/piece',
            'piece' => 'INR/piece',
            '/each' => 'INR/piece',
            'each' => 'INR/piece',
            '/km' => 'INR/km',
            'km' => 'INR/km',
            '%' => 'percent',
            'percent' => 'percent',
            'percentage' => 'percent',
            '' => 'INR',
            '/each-amount' => 'INR',
        );
        if ($text === '' || $text === '/') {
            return 'INR';
        }
        return isset($map[$text]) ? $map[$text] : trim((string) $unit);
    }

    protected function assertReader(array $context)
    {
        if ($this->access->can($context, 'quotations.view') || $this->access->can($context, 'quotations.create') || $this->access->can($context, 'quotations.edit') || $this->access->can($context, 'settings.manage')) {
            return;
        }
        $this->access->assertCan($context, 'quotations.view');
    }

    /**
     * CPQ setup is an explicit settings grant or an owner/admin flag.
     * sales.* alone does not open formula, rate, template or family editing.
     */
    public function canSetupCpq(array $context)
    {
        if (!empty($context['is_admin'])) {
            return !empty($context['can_access']) || !empty($context['is_admin']);
        }
        $level = strtolower(trim((string) ($context['access_level'] ?? '')));
        if ($level === 'admin' || $level === 'owner') {
            return !empty($context['can_access']) || $level === 'admin' || $level === 'owner';
        }
        $perms = $context['permissions'] ?? array();
        if (!is_array($perms)) {
            return false;
        }
        foreach ($perms as $perm) {
            $perm = strtolower(trim((string) $perm));
            if ($perm === 'settings.manage' || $perm === 'sales.settings.manage') {
                return !empty($context['can_access']);
            }
        }
        return false;
    }

    protected function assertManager(array $context)
    {
        if ($this->canSetupCpq($context)) {
            return;
        }
        throw new \RuntimeException('Not allowed: settings.manage', 403);
    }

    /**
     * @param array<string,string> $units
     * @return array<string,string>
     */
    protected function configurationUnits(array $context, $productId, array $units)
    {
        $config = $this->configuration($context, $productId);
        $fields = isset($config['item']['attributes']) && is_array($config['item']['attributes']) ? $config['item']['attributes'] : array();
        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }
            $key = trim((string) ($field['key'] ?? ''));
            $unit = trim((string) ($field['unit'] ?? ''));
            if ($key !== '' && $unit !== '' && !isset($units[$key])) {
                $units[$key] = $unit;
            }
        }
        return $units;
    }

    /**
     * @param array<string,mixed> $cost
     * @param array<string,string> $inputUnits
     * @param array<string,string> $outputUnits
     */
    protected function assertCostRateUnits(array $cost, array $inputUnits, array $outputUnits)
    {
        $materialUnit = $this->firstUnit($inputUnits, array('material_rate', 'p5v_material_rate'));
        $weightUnit = isset($outputUnits['purchased_weight_kg']) ? (string) $outputUnits['purchased_weight_kg'] : $this->firstUnit($inputUnits, array('purchased_weight_kg'));
        if ($materialUnit !== '' && $weightUnit !== '' && (float) ($cost['purchased_weight_kg'] ?? 0) > 0) {
            $this->formulas->assertCompatibleRate($materialUnit, $weightUnit);
        }
        $scrapUnit = $this->firstUnit($inputUnits, array('scrap_rate'));
        $scrapWeight = isset($outputUnits['scrap_weight_kg']) ? (string) $outputUnits['scrap_weight_kg'] : 'kg';
        if ($scrapUnit !== '' && (float) ($cost['scrap_rate'] ?? 0) > 0) {
            $this->formulas->assertCompatibleRate($scrapUnit, $scrapWeight);
        }
        foreach (array('labour_cost', 'hardware_cost', 'finishing_cost') as $moneyKey) {
            $unit = $this->firstUnit($inputUnits, array($moneyKey));
            if ($unit === '' && isset($outputUnits[$moneyKey])) {
                $unit = (string) $outputUnits[$moneyKey];
            }
            if ($unit !== '' && strpos($unit, '/') !== false) {
                throw new \InvalidArgumentException($moneyKey . ' must be an amount. ' . $unit . ' is a rate and no conversion is applied.');
            }
        }
    }

    /**
     * @param array<string,string> $units
     * @param array<int,string> $keys
     */
    protected function firstUnit(array $units, array $keys)
    {
        foreach ($keys as $key) {
            if (isset($units[$key]) && trim((string) $units[$key]) !== '') {
                return trim((string) $units[$key]);
            }
        }
        return '';
    }

    protected function canMargin(array $context)
    {
        if (!$context) {
            return false;
        }
        return $this->access->can($context, 'pricing.view_margin') || $this->access->can($context, 'sales.*') || $this->access->can($context, 'settings.manage');
    }
}
