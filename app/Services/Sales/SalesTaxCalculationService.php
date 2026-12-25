<?php

namespace App\Services\Sales;

/**
 * Tax is taken from an explicit rate. There is no default GST percentage.
 * PHP 7.4 compatible.
 */
class SalesTaxCalculationService
{
    public function money($value)
    {
        return round((float) $value, 2, PHP_ROUND_HALF_UP);
    }

    /**
     * First explicit rate wins: line, then product, then customer, then jurisdiction.
     * A missing rate is 0, not 18.
     *
     * @param array<string,mixed> $sources
     */
    public function resolveRate(array $sources)
    {
        $keys = array('tax_rate', 'line_tax_rate', 'product_tax_rate', 'customer_tax_rate', 'jurisdiction_tax_rate');
        foreach ($keys as $key) {
            if (!array_key_exists($key, $sources)) {
                continue;
            }
            if ($sources[$key] === '' || $sources[$key] === null) {
                continue;
            }
            if (!is_numeric($sources[$key])) {
                throw new \InvalidArgumentException('Tax rate must be numeric.');
            }
            $rate = (float) $sources[$key];
            if ($rate < 0) {
                throw new \InvalidArgumentException('Tax rate cannot be negative.');
            }
            return $rate;
        }
        return 0.0;
    }

    public function taxAmount($taxable, $rate)
    {
        $taxable = (float) $taxable;
        $rate = (float) $rate;
        if ($rate < 0) {
            throw new \InvalidArgumentException('Tax rate cannot be negative.');
        }
        if ($taxable < 0) {
            $taxable = 0;
        }
        return $this->money($taxable * $rate / 100);
    }
}
