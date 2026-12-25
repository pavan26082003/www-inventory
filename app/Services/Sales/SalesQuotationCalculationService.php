<?php

namespace App\Services\Sales;

/**
 * Authoritative commercial math for quotation lines and headers.
 * Discount type is explicit. A typed grand total cannot replace the calculated total
 * unless it is recorded as a manual override that still requires approval.
 * PHP 7.4 compatible.
 */
class SalesQuotationCalculationService
{
    /** @var SalesTaxCalculationService */
    protected $tax;

    public function __construct()
    {
        $this->tax = new SalesTaxCalculationService();
    }

    public function money($value)
    {
        return $this->tax->money($value);
    }

    public function moneyString($value)
    {
        return number_format($this->money($value), 2, '.', '');
    }

    /**
     * Selling price from a markup on cost.
     * Selling = Cost × (1 + Markup% / 100)
     */
    public function priceFromMarkup($cost, $markupPct)
    {
        $cost = (float) $cost;
        $markupPct = (float) $markupPct;
        if ($cost < 0) {
            throw new \InvalidArgumentException('Cost cannot be negative.');
        }
        if ($markupPct < 0) {
            throw new \InvalidArgumentException('Markup percent cannot be negative.');
        }
        return $this->money($cost * (1 + ($markupPct / 100)));
    }

    /**
     * Selling price from a target gross margin.
     * Selling = Cost / (1 - Margin% / 100)
     */
    public function priceFromMargin($cost, $marginPct)
    {
        $cost = (float) $cost;
        $marginPct = (float) $marginPct;
        if ($cost < 0) {
            throw new \InvalidArgumentException('Cost cannot be negative.');
        }
        if ($marginPct < 0) {
            throw new \InvalidArgumentException('Margin percent cannot be negative.');
        }
        if ($marginPct >= 100) {
            throw new \InvalidArgumentException('Margin percent must be below 100.');
        }
        return $this->money($cost / (1 - ($marginPct / 100)));
    }

    public function grossMarginPct($cost, $netSelling)
    {
        $netSelling = (float) $netSelling;
        if ($netSelling <= 0) {
            return null;
        }
        return round(((float) $netSelling - (float) $cost) / $netSelling * 100, 4, PHP_ROUND_HALF_UP);
    }

    /**
     * @param array<string,mixed> $item
     * @return array<string,mixed>
     */
    public function line(array $item)
    {
        $qty = (float) ($item['qty'] ?? $item['quantity'] ?? 1);
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Quantity must be greater than zero.');
        }
        $rate = (float) ($item['rate'] ?? $item['unit_price'] ?? $item['price'] ?? 0);
        if ($rate < 0) {
            throw new \InvalidArgumentException('Unit price cannot be negative.');
        }
        $gross = $this->money($qty * $rate);
        $discount = $this->discountOf($gross, $item, 'line');
        $taxable = $this->money(max(0, $gross - $discount['amount']));
        $hasRate = array_key_exists('tax_rate', $item) || array_key_exists('tax_pct', $item);
        if ($hasRate) {
            $taxRate = $this->tax->resolveRate(array(
                'tax_rate' => $item['tax_rate'] ?? $item['tax_pct'],
            ));
            $tax = $this->tax->taxAmount($taxable, $taxRate);
        } elseif (array_key_exists('tax_amount', $item) || array_key_exists('tax', $item)) {
            $taxRate = 0.0;
            $tax = $this->money($item['tax_amount'] ?? $item['tax']);
            if ($tax < 0) {
                throw new \InvalidArgumentException('Tax amount cannot be negative.');
            }
        } else {
            $taxRate = 0.0;
            $tax = 0.0;
        }
        $lineTotal = $this->money($taxable + $tax);
        return array(
            'product_id' => (int) ($item['product_id'] ?? $item['id'] ?? 0),
            'product_name' => trim((string) ($item['product_name'] ?? $item['product'] ?? $item['name'] ?? '')),
            'sku' => trim((string) ($item['sku'] ?? '')),
            'description' => trim((string) ($item['description'] ?? '')),
            'quantity' => $qty,
            'uom' => trim((string) ($item['uom'] ?? 'Nos')) ?: 'Nos',
            'unit_price' => $rate,
            'discount_type' => $discount['type'],
            'discount_pct' => $discount['percent'],
            'discount_amount' => $discount['amount'],
            'tax_rate' => $taxRate,
            'tax_amount' => $tax,
            'line_subtotal' => $gross,
            'line_taxable' => $taxable,
            'line_total' => $lineTotal,
            'delivery_days' => max(0, (int) ($item['delivery_days'] ?? $item['delivery'] ?? 0)),
        );
    }

    /**
     * @param array<int,array<string,mixed>> $lines normalized lines
     * @param array<string,mixed> $header
     * @return array<string,mixed>
     */
    public function document(array $lines, array $header = array())
    {
        $subtotal = 0.0;
        $lineDiscount = 0.0;
        $tax = 0.0;
        $weighted = 0.0;
        $taxableSum = 0.0;
        foreach ($lines as $line) {
            $subtotal += (float) ($line['line_subtotal'] ?? 0);
            $lineDiscount += (float) ($line['discount_amount'] ?? 0);
            $tax += (float) ($line['tax_amount'] ?? 0);
            $base = (float) ($line['line_taxable'] ?? 0);
            $taxableSum += $base;
            $weighted += $base * (float) ($line['tax_rate'] ?? 0);
        }
        $subtotal = $this->money($subtotal);
        $lineDiscount = $this->money($lineDiscount);
        $tax = $this->money($tax);
        $ship = $this->money($header['shipping_amount'] ?? $header['ship'] ?? 0);
        if ($ship < 0) {
            throw new \InvalidArgumentException('Shipping cannot be negative.');
        }
        $headerDiscount = array('type' => 'none', 'amount' => 0.0, 'percent' => 0.0);
        $hasHeader = $this->hasHeaderDiscount($header);
        $policy = strtolower(trim((string) ($header['discount_policy'] ?? 'replace')));
        if (!in_array($policy, array('replace', 'additional'), true)) {
            throw new \InvalidArgumentException('Discount policy must be replace or additional.');
        }
        if ($hasHeader) {
            $rate = $taxableSum > 0 ? ($weighted / $taxableSum) : 0.0;
            $discountBase = $subtotal;
            if ($policy === 'additional') {
                $discountBase = $this->money(max(0, $subtotal - $lineDiscount));
            }
            $headerDiscount = $this->discountOf($discountBase, array(
                'discount_type' => $header['discount_type'] ?? $header['header_discount_type'] ?? '',
                'discount_pct' => $header['discount_pct'] ?? $header['discount_percent'] ?? null,
                'discount' => $header['discount'] ?? $header['discount_amount'] ?? null,
            ), 'header');
            $discountAmount = $policy === 'additional'
                ? $this->money($lineDiscount + $headerDiscount['amount'])
                : $headerDiscount['amount'];
            if ($subtotal > 0 && $discountAmount > $subtotal) {
                $discountAmount = $subtotal;
            }
            $taxable = $this->money(max(0, $subtotal - $discountAmount));
            $tax = $this->tax->taxAmount($taxable, $rate);
            $discount = array(
                'type' => $policy === 'additional' ? 'amount' : $headerDiscount['type'],
                'amount' => $discountAmount,
                'percent' => $subtotal > 0 ? round($discountAmount / $subtotal * 100, 4, PHP_ROUND_HALF_UP) : 0.0,
            );
        } else {
            $discount = array(
                'type' => $lineDiscount > 0 ? 'amount' : 'none',
                'amount' => $lineDiscount,
                'percent' => $subtotal > 0 ? round($lineDiscount / $subtotal * 100, 4, PHP_ROUND_HALF_UP) : 0.0,
            );
        }
        $charges = $this->money($header['charges'] ?? $header['additional_charges'] ?? 0);
        if ($charges < 0) {
            throw new \InvalidArgumentException('Additional charges cannot be negative.');
        }
        $computed = $this->money(max(0, $subtotal - $discount['amount'] + $tax + $ship + $charges));
        $override = $this->manualTotal($computed, $header);
        return array(
            'subtotal' => $this->moneyString($subtotal),
            'discount_type' => $discount['type'],
            'discount_amount' => $this->moneyString($discount['amount']),
            'discount_pct' => round((float) $discount['percent'], 4, PHP_ROUND_HALF_UP),
            'tax_amount' => $this->moneyString($tax),
            'shipping_amount' => $this->moneyString($ship),
            'charges_amount' => $this->moneyString($charges),
            'total_amount' => $this->moneyString($computed),
            'calculated_total' => $computed,
            'manual_total_requested' => $override['requested'],
            'manual_total_ignored' => $override['ignored'],
            'needs_approval' => $override['needs_approval'],
            'override_reason' => $override['reason'],
            'pricing_message' => $override['message'],
            'steps' => array(
                array('label' => 'Subtotal', 'amount' => $subtotal),
                array('label' => 'Discount', 'amount' => $discount['amount'], 'type' => $discount['type']),
                array('label' => 'Tax', 'amount' => $tax),
                array('label' => 'Shipping', 'amount' => $ship),
                array('label' => 'Additional charges', 'amount' => $charges),
                array('label' => 'Total', 'amount' => $computed),
            ),
        );
    }

    /**
     * Reprice a stored quotation header. A numeric discount without discount_pct is an amount.
     *
     * @param array<string,mixed> $quote
     * @param array<string,mixed> $payload
     * @param array<int,array<string,mixed>> $lines
     * @return array<string,mixed>
     */
    public function headerAdjustment(array $quote, array $payload, array $lines = array())
    {
        $subtotal = (float) ($quote['subtotal'] ?? 0);
        $oldDiscount = (float) ($quote['discount_amount'] ?? 0);
        $oldTax = (float) ($quote['tax_amount'] ?? 0);
        $ship = array_key_exists('ship', $payload) || array_key_exists('shipping_amount', $payload)
            ? (float) ($payload['ship'] ?? $payload['shipping_amount'])
            : (float) ($quote['shipping_amount'] ?? 0);
        $hasPct = $this->present($payload, 'discount_pct') || $this->present($payload, 'discount_percent');
        $hasAmt = $this->present($payload, 'discount') || $this->present($payload, 'discount_amount');
        if ($hasPct && $hasAmt && !$this->present($payload, 'discount_type') && !$this->present($payload, 'header_discount_type')) {
            throw new \InvalidArgumentException('Enter either a discount percent or a discount amount.');
        }
        $header = array(
            'shipping_amount' => $ship,
            'charges' => $payload['charges'] ?? $payload['additional_charges'] ?? 0,
            'final_price' => $payload['final_price'] ?? ($payload['total'] ?? null),
            'permit_manual_total' => !empty($payload['permit_manual_total']) || !empty($payload['manual_override']),
            'override_reason' => $payload['override_reason'] ?? ($payload['manual_reason'] ?? ''),
            'discount_policy' => $payload['discount_policy'] ?? 'replace',
        );
        if ($hasPct || $hasAmt || $this->present($payload, 'discount_type')) {
            $header['discount_type'] = $payload['discount_type'] ?? $payload['header_discount_type'] ?? ($hasPct ? 'percent' : 'amount');
            if ($hasPct) {
                $header['discount_pct'] = $payload['discount_pct'] ?? $payload['discount_percent'];
            }
            if ($hasAmt && !$hasPct) {
                $header['discount'] = $payload['discount'] ?? $payload['discount_amount'];
                $header['discount_type'] = $payload['discount_type'] ?? 'amount';
            }
            if ($hasPct && $hasAmt && $this->present($payload, 'discount_type')) {
                $header['discount'] = $payload['discount'] ?? $payload['discount_amount'];
                $header['discount_pct'] = $payload['discount_pct'] ?? $payload['discount_percent'];
            }
        }
        if ($lines) {
            $normalized = array();
            foreach ($lines as $line) {
                if (!is_array($line)) {
                    continue;
                }
                if (!isset($line['line_subtotal'])) {
                    $normalized[] = $this->line($line);
                } else {
                    $normalized[] = $line;
                }
            }
            $lines = $normalized;
        }
        if (!$lines) {
            $rate = 0.0;
            $previousTaxable = max(0, $subtotal - $oldDiscount);
            if ($previousTaxable > 0 && $oldTax > 0) {
                $rate = ($oldTax / $previousTaxable) * 100;
            }
            $lines = array(array(
                'line_subtotal' => $subtotal,
                'discount_amount' => 0,
                'line_taxable' => $subtotal,
                'tax_rate' => $rate,
                'tax_amount' => $oldTax,
            ));
        }
        if (!isset($header['discount_type'])) {
            $header['discount_type'] = 'amount';
            $header['discount'] = $oldDiscount;
        }
        return $this->document($lines, $header);
    }

    /**
     * @param array<string,mixed> $row
     * @return array{total:float,changed:bool,computed:float}
     */
    /**
     * Classify a stored header without changing it.
     * gross: total = subtotal - discount + tax + shipping.
     * net_subtotal: total = subtotal + tax + shipping, and the discount was already removed from subtotal.
     * unreconciled: neither identity matches. The stored total stays as recorded.
     * Equality allows 0.02, which is one rounding step at 2 decimal places.
     *
     * @param array<string,mixed> $row
     * @return array{identity:string,stored_total:float,gross_total:float,net_subtotal_total:float}
     */
    public function reconcileCommercial(array $row)
    {
        $subtotal = (float) ($row['subtotal'] ?? 0);
        $discount = (float) ($row['discount_amount'] ?? 0);
        $tax = (float) ($row['tax_amount'] ?? 0);
        $ship = (float) ($row['shipping_amount'] ?? 0);
        $stored = $this->money($row['total_amount'] ?? 0);
        $gross = $this->money($subtotal - $discount + $tax + $ship);
        $net = $this->money($subtotal + $tax + $ship);
        $identity = 'unreconciled';
        if (abs($stored - $gross) <= 0.02) {
            $identity = 'gross';
        } elseif (abs($discount) > 0 && abs($stored - $net) <= 0.02) {
            $identity = 'net_subtotal';
        }
        return array(
            'identity' => $identity,
            'stored_total' => $stored,
            'gross_total' => $gross,
            'net_subtotal_total' => $net,
        );
    }

    /**
     * Sending a quotation does not replace the stored total.
     *
     * @param array<string,mixed> $row
     * @return array{total:float,changed:bool,computed:float,identity:string}
     */
    public function alignStoredTotal(array $row)
    {
        $check = $this->reconcileCommercial($row);
        $computed = $check['identity'] === 'net_subtotal' ? $check['net_subtotal_total'] : $check['gross_total'];
        return array(
            'total' => $check['stored_total'],
            'changed' => false,
            'computed' => $computed,
            'identity' => $check['identity'],
        );
    }

    /**
     * @param array<string,mixed> $source
     * @return array{type:string,amount:float,percent:float}
     */
    protected function discountOf($base, array $source, $scope)
    {
        $base = $this->money($base);
        $type = strtolower(trim((string) ($source['discount_type'] ?? '')));
        $pct = null;
        if (array_key_exists('discount_pct', $source) && $source['discount_pct'] !== null && $source['discount_pct'] !== '') {
            $pct = (float) $source['discount_pct'];
        } elseif (array_key_exists('discount_percent', $source) && $source['discount_percent'] !== null && $source['discount_percent'] !== '') {
            $pct = (float) $source['discount_percent'];
        }
        $hasAmt = false;
        $amt = null;
        if (array_key_exists('discount_amount', $source) && $source['discount_amount'] !== '' && $source['discount_amount'] !== null) {
            $hasAmt = true;
            $amt = (float) $source['discount_amount'];
        } elseif (array_key_exists('discount', $source) && $source['discount'] !== '' && $source['discount'] !== null) {
            $hasAmt = true;
            $amt = (float) $source['discount'];
        }
        if ($type === '') {
            if ($pct !== null && abs($pct) > 0.0000001) {
                $type = 'percent';
            } elseif ($hasAmt && abs((float) $amt) > 0.0000001) {
                $type = 'amount';
            } else {
                $type = 'none';
            }
        }
        if (!in_array($type, array('percent', 'amount', 'none'), true)) {
            throw new \InvalidArgumentException('Discount type must be percent or amount.');
        }
        if ($type === 'percent') {
            if ($pct === null) {
                throw new \InvalidArgumentException(ucfirst($scope) . ' discount percent is required.');
            }
            if ($pct < 0 || $pct > 100) {
                throw new \InvalidArgumentException(ucfirst($scope) . ' discount percent must be between 0 and 100.');
            }
            $amount = $this->money($base * $pct / 100);
            return array('type' => 'percent', 'amount' => $amount, 'percent' => (float) $pct);
        }
        if ($type === 'amount') {
            if ($amt === null) {
                throw new \InvalidArgumentException(ucfirst($scope) . ' discount amount is required.');
            }
            if ($amt < 0) {
                throw new \InvalidArgumentException(ucfirst($scope) . ' discount amount cannot be negative.');
            }
            $amount = $this->money($amt);
            if ($base > 0 && $amount > $base) {
                $amount = $base;
            }
            $percent = $base > 0 ? ($amount / $base) * 100 : 0.0;
            return array('type' => 'amount', 'amount' => $amount, 'percent' => $percent);
        }
        return array('type' => 'none', 'amount' => 0.0, 'percent' => 0.0);
    }

    /**
     * @param array<string,mixed> $header
     */
    protected function hasHeaderDiscount(array $header)
    {
        if ($this->present($header, 'discount_type') || $this->present($header, 'header_discount_type')) {
            return true;
        }
        if ($this->present($header, 'discount_pct') || $this->present($header, 'discount_percent')) {
            return true;
        }
        return $this->present($header, 'discount') || $this->present($header, 'discount_amount');
    }

    /**
     * @param array<string,mixed> $header
     * @return array{requested:?float,ignored:bool,needs_approval:bool,reason:string,message:string}
     */
    protected function manualTotal($computed, array $header)
    {
        $raw = $header['final_price'] ?? ($header['total'] ?? null);
        if ($raw === null || trim((string) $raw) === '') {
            return array(
                'requested' => null,
                'ignored' => false,
                'needs_approval' => false,
                'reason' => '',
                'message' => '',
            );
        }
        if (!is_numeric($raw)) {
            throw new \InvalidArgumentException('Final price must be numeric.');
        }
        $requested = $this->money($raw);
        if (abs($requested - $computed) <= 0.02) {
            return array(
                'requested' => $requested,
                'ignored' => false,
                'needs_approval' => false,
                'reason' => '',
                'message' => '',
            );
        }
        $reason = trim((string) ($header['override_reason'] ?? ''));
        if (empty($header['permit_manual_total'])) {
            return array(
                'requested' => $requested,
                'ignored' => true,
                'needs_approval' => false,
                'reason' => $reason,
                'message' => 'The calculated total is ' . number_format($computed, 2, '.', '') . '. A typed grand total was not applied.',
            );
        }
        if ($reason === '') {
            throw new \InvalidArgumentException('A manual price override requires a reason.');
        }
        return array(
            'requested' => $requested,
            'ignored' => true,
            'needs_approval' => true,
            'reason' => $reason,
            'message' => 'Manual total ' . number_format($requested, 2, '.', '') . ' is waiting for approval. The quotation total stays ' . number_format($computed, 2, '.', '') . ' until it is approved.',
        );
    }

    /**
     * @param array<string,mixed> $source
     */
    protected function present(array $source, $key)
    {
        if (!array_key_exists($key, $source) || $source[$key] === null) {
            return false;
        }
        return trim((string) $source[$key]) !== '';
    }
}
