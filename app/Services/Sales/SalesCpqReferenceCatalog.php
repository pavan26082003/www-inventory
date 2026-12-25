<?php

namespace App\Services\Sales;

/**
 * Documented reference cases for the CPQ engine.
 * These formulas are not hardcoded into quotation save.
 * PHP 7.4 compatible.
 */
class SalesCpqReferenceCatalog
{
    /**
     * Steel almirah reference.
     * Sheet count and finished weight are inputs because the engine does not claim an optimized nest.
     * Money uses 2 decimal half-up rounding, so the result is not forced to the screenshot's nearest rupee.
     *
     * @return array<string,mixed>
     */
    public function almirah()
    {
        $engine = new SalesFormulaEngineService();
        $costing = new SalesCostingService();
        $nesting = new SalesSheetNestingService();
        $inputs = array(
            'height_mm' => 1800,
            'width_mm' => 900,
            'depth_mm' => 480,
            'doors' => 2,
            'shelves' => 3,
            'body_thickness_mm' => 0.8,
            'door_thickness_mm' => 0.8,
            'vertical_partition' => 1,
            'sheet_width_mm' => 1250,
            'sheet_length_mm' => 2500,
            'sheet_rate' => 75,
            'scrap_rate' => 35,
            'finished_weight_kg' => 52.9,
            'required_sheets' => 4,
            'density_kg_m3' => 7850,
            'hardware_cost' => 650,
            'labour_cost' => 900,
            'overhead_pct' => 8,
            'markup_pct' => 20,
            'tax_rate' => 18,
        );
        $formulas = array(
            array(
                'code' => 'sheet_weight_kg',
                'output' => 'sheet_weight_kg',
                'version' => 1,
                'unit' => 'kg',
                'expression' => 'sheet_width_mm * sheet_length_mm * body_thickness_mm * density_kg_m3 / 1000000000',
            ),
            array(
                'code' => 'purchased_weight_kg',
                'output' => 'purchased_weight_kg',
                'version' => 1,
                'unit' => 'kg',
                'expression' => 'required_sheets * sheet_weight_kg',
            ),
        );
        $run = $engine->run($formulas, $inputs);
        $purchased = (float) $run['outputs']['purchased_weight_kg'];
        $finished = (float) $inputs['finished_weight_kg'];
        $waterfall = $costing->waterfall(array(
            'quantity' => 1,
            'purchased_weight_kg' => $purchased,
            'finished_weight_kg' => $finished,
            'material_rate' => $inputs['sheet_rate'],
            'scrap_rate' => $inputs['scrap_rate'],
            'hardware_cost' => $inputs['hardware_cost'],
            'labour_cost' => $inputs['labour_cost'],
            'overhead_pct' => $inputs['overhead_pct'],
            'pricing_method' => 'markup',
            'markup_pct' => $inputs['markup_pct'],
            'discount_type' => 'none',
            'tax_rate' => $inputs['tax_rate'],
        ));
        $nest = $nesting->estimate(array(
            'sheet_width_mm' => $inputs['sheet_width_mm'],
            'sheet_length_mm' => $inputs['sheet_length_mm'],
            'part_area_mm2' => 0,
            'assumed_utilization' => 1,
        ));
        return array(
            'name' => 'Steel almirah reference',
            'configuration' => $this->almirahConfiguration(),
            'inputs' => $inputs,
            'outputs' => $run['outputs'],
            'formula_steps' => $run['steps'],
            'formula_versions' => $run['versions'],
            'nesting' => $nest,
            'waterfall' => $waterfall,
            'customer' => $waterfall['customer'],
            'screenshot' => array(
                'finished_weight_kg' => 52.9,
                'required_sheets' => 4,
                'wastage_pct' => 32.6,
                'net_material_display_inr' => 4992,
                'final_display_inr' => 10005,
                'note' => 'The screenshot rounds intermediate rupees. This engine keeps 2 decimal places, so net material is 4991.50 and the tax-inclusive total is 10003.78. Finished weight and sheet count are supplied inputs, not a cutting-plan result.',
            ),
        );
    }

    /**
     * Field and formula assignment for the almirah fixture.
     * This is not saved to a product unless an administrator saves it.
     *
     * @return array<string,mixed>
     */
    public function almirahConfiguration()
    {
        $fields = array(
            array('key' => 'height_mm', 'label' => 'Height', 'unit' => 'mm', 'default' => 1800, 'role' => 'price_parameter'),
            array('key' => 'width_mm', 'label' => 'Width', 'unit' => 'mm', 'default' => 900, 'role' => 'price_parameter'),
            array('key' => 'depth_mm', 'label' => 'Depth', 'unit' => 'mm', 'default' => 480, 'role' => 'price_parameter'),
            array('key' => 'doors', 'label' => 'Doors', 'default' => 2, 'role' => 'input'),
            array('key' => 'shelves', 'label' => 'Shelves', 'default' => 3, 'role' => 'input'),
            array('key' => 'body_thickness_mm', 'label' => 'Body thickness', 'unit' => 'mm', 'default' => 0.8, 'role' => 'price_parameter'),
            array('key' => 'door_thickness_mm', 'label' => 'Door thickness', 'unit' => 'mm', 'default' => 0.8, 'role' => 'price_parameter'),
            array('key' => 'sheet_width_mm', 'label' => 'Sheet width', 'unit' => 'mm', 'default' => 1250, 'role' => 'price_parameter'),
            array('key' => 'sheet_length_mm', 'label' => 'Sheet length', 'unit' => 'mm', 'default' => 2500, 'role' => 'price_parameter'),
            array('key' => 'material_rate', 'label' => 'Sheet rate', 'unit' => 'INR/kg', 'default' => 75, 'role' => 'cost_component'),
            array('key' => 'scrap_rate', 'label' => 'Scrap recovery rate', 'unit' => 'INR/kg', 'default' => 35, 'role' => 'cost_component'),
            array('key' => 'finished_weight_kg', 'label' => 'Finished weight', 'unit' => 'kg', 'default' => 52.9, 'role' => 'input'),
            array('key' => 'required_sheets', 'label' => 'Required sheets (area estimate, not an optimized cutting plan)', 'default' => 4, 'role' => 'input'),
            array('key' => 'density_kg_m3', 'label' => 'Density', 'unit' => 'kg/m3', 'default' => 7850, 'role' => 'price_parameter'),
            array('key' => 'hardware_cost', 'label' => 'Hardware', 'unit' => 'INR', 'default' => 650, 'role' => 'cost_component'),
            array('key' => 'labour_cost', 'label' => 'Labour and coating', 'unit' => 'INR', 'default' => 900, 'role' => 'cost_component'),
            array('key' => 'overhead_pct', 'label' => 'Overhead', 'unit' => '%', 'default' => 8, 'role' => 'cost_component'),
            array('key' => 'markup_pct', 'label' => 'Profit markup', 'unit' => '%', 'default' => 20, 'role' => 'price_parameter'),
            array('key' => 'tax_rate', 'label' => 'GST', 'unit' => '%', 'default' => 18, 'role' => 'price_parameter'),
        );
        $attributes = array();
        foreach ($fields as $field) {
            $field['type'] = 'number';
            $field['required'] = true;
            $attributes[] = $field;
        }
        return array(
            'mode' => 'advanced',
            'attributes' => $attributes,
            'formulas' => array(
                array('code' => 'sheet_weight_kg', 'role' => 'material_weight'),
                array('code' => 'purchased_weight_kg', 'role' => 'material_weight'),
            ),
            'pricing_rule_codes' => array(),
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function trading()
    {
        $calc = new SalesQuotationCalculationService();
        $line = $calc->line(array(
            'product_name' => 'Trading item',
            'quantity' => 2,
            'unit_price' => 100,
            'discount_type' => 'percent',
            'discount_pct' => 10,
            'tax_rate' => 5,
        ));
        $document = $calc->document(array($line), array('shipping_amount' => 20));
        return array(
            'name' => 'Trading quotation',
            'line' => $line,
            'document' => $document,
        );
    }

    /**
     * @return array<string,mixed>
     */
    public function service()
    {
        $engine = new SalesFormulaEngineService();
        $run = $engine->run(array(
            array(
                'code' => 'service_amount',
                'output' => 'service_amount',
                'version' => 1,
                'expression' => 'hours * hourly_rate',
            ),
        ), array('hours' => 3, 'hourly_rate' => 800));
        $calc = new SalesQuotationCalculationService();
        $line = $calc->line(array(
            'product_name' => 'Service visit',
            'quantity' => 1,
            'unit_price' => $run['outputs']['service_amount'],
            'discount_type' => 'amount',
            'discount_amount' => 100,
            'tax_rate' => 18,
        ));
        return array(
            'name' => 'Service quotation',
            'formula' => $run,
            'line' => $line,
        );
    }
}
