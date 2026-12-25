<?php

namespace App\Services\Sales;

/**
 * Internal cost waterfall. Customer documents must use the customer view.
 * PHP 7.4 compatible.
 */
class SalesCostingService
{
    /** @var SalesQuotationCalculationService */
    protected $calc;

    public function __construct()
    {
        $this->calc = new SalesQuotationCalculationService();
    }

    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function waterfall(array $input)
    {
        $quantity = (float) ($input['quantity'] ?? 1);
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero.');
        }
        $purchasedWeight = $this->num($input, 'purchased_weight_kg');
        $finishedWeight = $this->num($input, 'finished_weight_kg');
        if ($purchasedWeight > 0 && !array_key_exists('material_rate', $input)) {
            throw new \InvalidArgumentException('Enter a material rate before purchased weight can be priced.');
        }
        if ($finishedWeight > $purchasedWeight && $purchasedWeight > 0) {
            throw new \InvalidArgumentException('Finished weight cannot exceed purchased weight.');
        }
        $materialRate = $this->num($input, 'material_rate');
        $scrapRate = $this->num($input, 'scrap_rate');
        $grossMaterial = $this->calc->money($purchasedWeight * $materialRate);
        $scrapWeight = $purchasedWeight > 0 ? ($purchasedWeight - $finishedWeight) : $this->num($input, 'scrap_weight_kg');
        if ($scrapWeight < 0) {
            $scrapWeight = 0;
        }
        $scrapValue = $this->calc->money($scrapWeight * $scrapRate);
        $netMaterial = $this->calc->money($grossMaterial - $scrapValue);
        $hardware = $this->calc->money($this->num($input, 'hardware_cost'));
        $labour = $this->calc->money($this->num($input, 'labour_cost'));
        $finishing = $this->calc->money($this->num($input, 'finishing_cost'));
        $packaging = $this->calc->money($this->num($input, 'packaging_cost'));
        $transport = $this->calc->money($this->num($input, 'transport_cost'));
        $direct = $this->calc->money($netMaterial + $hardware + $labour + $finishing + $packaging + $transport);
        $overheadPct = (float) ($input['overhead_pct'] ?? 0);
        if ($overheadPct < 0) {
            throw new \InvalidArgumentException('Overhead percent cannot be negative.');
        }
        $overhead = $this->calc->money($direct * $overheadPct / 100);
        $totalCost = $this->calc->money($direct + $overhead);
        $method = strtolower(trim((string) ($input['pricing_method'] ?? 'markup')));
        if ($method === '') {
            $method = 'markup';
        }
        if ($method === 'markup') {
            $rate = (float) ($input['markup_pct'] ?? 0);
            $selling = $this->calc->priceFromMarkup($totalCost, $rate);
            $pricingLabel = 'Markup ' . $rate . '%';
        } elseif ($method === 'margin') {
            $rate = (float) ($input['margin_pct'] ?? 0);
            $selling = $this->calc->priceFromMargin($totalCost, $rate);
            $pricingLabel = 'Target margin ' . $rate . '%';
        } elseif ($method === 'none') {
            $rate = 0;
            $selling = $totalCost;
            $pricingLabel = 'Cost only';
        } else {
            throw new \InvalidArgumentException('Pricing method must be markup or margin.');
        }
        $discountType = strtolower(trim((string) ($input['discount_type'] ?? 'none')));
        $discountValue = (float) ($input['discount_value'] ?? 0);
        $line = $this->calc->line(array(
            'quantity' => $quantity,
            'unit_price' => $selling,
            'discount_type' => $discountType === '' ? 'none' : $discountType,
            'discount_pct' => $discountType === 'percent' ? $discountValue : 0,
            'discount_amount' => $discountType === 'amount' ? $discountValue : 0,
            'tax_rate' => $input['tax_rate'] ?? 0,
        ));
        $ship = $this->calc->money($this->num($input, 'shipping_amount'));
        $document = $this->calc->document(array($line), array('shipping_amount' => $ship));
        $margin = $this->calc->grossMarginPct($totalCost * $quantity, (float) $line['line_taxable']);
        $wastagePct = ($purchasedWeight > 0 && $finishedWeight >= 0)
            ? round((1 - ($finishedWeight / $purchasedWeight)) * 100, 1, PHP_ROUND_HALF_UP)
            : null;
        $steps = array(
            array('label' => 'Purchased material', 'amount' => $grossMaterial, 'internal' => true),
            array('label' => 'Scrap recovery', 'amount' => -1 * $scrapValue, 'internal' => true),
            array('label' => 'Net material', 'amount' => $netMaterial, 'internal' => true),
            array('label' => 'Hardware', 'amount' => $hardware, 'internal' => true),
            array('label' => 'Labour', 'amount' => $labour, 'internal' => true),
            array('label' => 'Finishing', 'amount' => $finishing, 'internal' => true),
            array('label' => 'Packaging', 'amount' => $packaging, 'internal' => true),
            array('label' => 'Transport', 'amount' => $transport, 'internal' => true),
            array('label' => 'Overhead', 'amount' => $overhead, 'internal' => true),
            array('label' => 'Total cost', 'amount' => $totalCost, 'internal' => true),
            array('label' => $pricingLabel, 'amount' => $selling, 'internal' => true),
            array('label' => 'Discount', 'amount' => (float) $line['discount_amount'], 'internal' => false),
            array('label' => 'Tax', 'amount' => (float) $line['tax_amount'], 'internal' => false),
            array('label' => 'Final', 'amount' => (float) $document['calculated_total'], 'internal' => false),
        );
        return array(
            'quantity' => $quantity,
            'purchased_weight_kg' => $purchasedWeight,
            'finished_weight_kg' => $finishedWeight,
            'scrap_weight_kg' => $scrapWeight,
            'wastage_pct' => $wastagePct,
            'gross_material' => $grossMaterial,
            'scrap_recovery' => $scrapValue,
            'net_material' => $netMaterial,
            'hardware' => $hardware,
            'labour' => $labour,
            'finishing' => $finishing,
            'overhead' => $overhead,
            'total_cost' => $totalCost,
            'unit_selling_price' => $selling,
            'pricing_method' => $method,
            'margin_pct' => $margin,
            'discount_type' => $line['discount_type'],
            'discount_amount' => (float) $line['discount_amount'],
            'tax_rate' => (float) $line['tax_rate'],
            'tax_amount' => (float) $line['tax_amount'],
            'total_amount' => (float) $document['calculated_total'],
            'steps' => $steps,
            'customer' => $this->customerView(array('steps' => $steps, 'total_amount' => (float) $document['calculated_total'])),
        );
    }

    /**
     * @param array<string,mixed> $breakdown
     * @return array<string,mixed>
     */
    public function customerView(array $breakdown)
    {
        $steps = array();
        foreach ((array) ($breakdown['steps'] ?? array()) as $step) {
            if (!empty($step['internal'])) {
                continue;
            }
            $steps[] = array(
                'label' => (string) ($step['label'] ?? ''),
                'amount' => (float) ($step['amount'] ?? 0),
            );
        }
        return array(
            'steps' => $steps,
            'total_amount' => (float) ($breakdown['total_amount'] ?? 0),
        );
    }

    /**
     * @param array<string,mixed> $input
     */
    protected function num(array $input, $key)
    {
        if (!array_key_exists($key, $input) || $input[$key] === '' || $input[$key] === null) {
            return 0.0;
        }
        if (!is_numeric($input[$key])) {
            throw new \InvalidArgumentException($key . ' must be numeric.');
        }
        $value = (float) $input[$key];
        if ($value < 0) {
            throw new \InvalidArgumentException($key . ' cannot be negative.');
        }
        return $value;
    }
}
