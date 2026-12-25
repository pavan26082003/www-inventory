<?php

namespace App\Services\Sales;

/**
 * Condition and action rules for CPQ pricing.
 * Conditions are comparisons. They are not executable code.
 * PHP 7.4 compatible.
 */
class SalesPricingRuleService
{
    /**
     * @param array<int,array<string,mixed>> $rules
     * @param array<string,mixed> $context
     * @return array{context:array<string,mixed>,applied:array<int,array<string,mixed>>,needs_approval:bool,blocked:bool,messages:array<int,string>}
     */
    public function apply(array $rules, array $context)
    {
        $applied = array();
        $messages = array();
        $needsApproval = false;
        $blocked = false;
        foreach ($rules as $rule) {
            if (!is_array($rule)) {
                continue;
            }
            if (array_key_exists('is_active', $rule) && empty($rule['is_active'])) {
                continue;
            }
            if (!$this->matches($rule, $context)) {
                continue;
            }
            $actions = $rule['actions'] ?? array();
            if (is_string($actions)) {
                $decoded = json_decode($actions, true);
                $actions = is_array($decoded) ? $decoded : array();
            }
            if (!is_array($actions)) {
                continue;
            }
            foreach ($actions as $action) {
                if (!is_array($action)) {
                    continue;
                }
                $type = strtolower(trim((string) ($action['type'] ?? '')));
                if ($type === 'set_rate' || $type === 'set') {
                    $field = trim((string) ($action['field'] ?? ''));
                    if ($field === '' || !array_key_exists('value', $action) || !is_numeric($action['value'])) {
                        throw new \InvalidArgumentException('Pricing rule set_rate needs a field and a numeric value.');
                    }
                    $context[$field] = (float) $action['value'];
                } elseif ($type === 'discount_percent') {
                    $pct = (float) ($action['value'] ?? 0);
                    if ($pct < 0 || $pct > 100) {
                        throw new \InvalidArgumentException('Pricing rule discount percent must be between 0 and 100.');
                    }
                    $context['discount_type'] = 'percent';
                    $context['discount_pct'] = $pct;
                } elseif ($type === 'discount_amount') {
                    $amount = (float) ($action['value'] ?? 0);
                    if ($amount < 0) {
                        throw new \InvalidArgumentException('Pricing rule discount amount cannot be negative.');
                    }
                    $context['discount_type'] = 'amount';
                    $context['discount_amount'] = $amount;
                } elseif ($type === 'require_approval') {
                    $needsApproval = true;
                    $messages[] = (string) ($action['message'] ?? ($rule['name'] ?? 'Pricing approval is required.'));
                } elseif ($type === 'block') {
                    $blocked = true;
                    $messages[] = (string) ($action['message'] ?? ($rule['name'] ?? 'This price is blocked by policy.'));
                } else {
                    throw new \InvalidArgumentException('Unknown pricing action: ' . $type);
                }
            }
            $applied[] = array(
                'code' => (string) ($rule['code'] ?? ''),
                'name' => (string) ($rule['name'] ?? ''),
                'version' => (int) ($rule['version_no'] ?? $rule['version'] ?? 1),
            );
            if ($blocked) {
                break;
            }
        }
        return array(
            'context' => $context,
            'applied' => $applied,
            'needs_approval' => $needsApproval,
            'blocked' => $blocked,
            'messages' => $messages,
        );
    }

    /**
     * @param array<string,mixed> $rule
     * @param array<string,mixed> $context
     */
    public function matches(array $rule, array $context)
    {
        $conditions = $rule['conditions'] ?? array();
        if (is_string($conditions)) {
            $decoded = json_decode($conditions, true);
            $conditions = is_array($decoded) ? $decoded : array();
        }
        if (!$conditions) {
            return true;
        }
        foreach ($conditions as $condition) {
            if (!is_array($condition)) {
                return false;
            }
            if (!$this->compare($context, $condition)) {
                return false;
            }
        }
        return true;
    }

    /**
     * @param array<string,mixed> $context
     * @param array<string,mixed> $condition
     */
    protected function compare(array $context, array $condition)
    {
        $field = (string) ($condition['field'] ?? '');
        $op = strtolower(trim((string) ($condition['op'] ?? 'eq')));
        $expected = $condition['value'] ?? null;
        $actual = $context[$field] ?? null;
        if ($op === 'in') {
            $list = is_array($expected) ? $expected : array($expected);
            foreach ($list as $item) {
                if ((string) $actual === (string) $item) {
                    return true;
                }
            }
            return false;
        }
        if (is_numeric($actual) && is_numeric($expected)) {
            $actualNum = (float) $actual;
            $expectedNum = (float) $expected;
            if ($op === 'eq') {
                return abs($actualNum - $expectedNum) < 0.0000001;
            }
            if ($op === 'neq') {
                return abs($actualNum - $expectedNum) >= 0.0000001;
            }
            if ($op === 'gt') {
                return $actualNum > $expectedNum;
            }
            if ($op === 'gte') {
                return $actualNum >= $expectedNum;
            }
            if ($op === 'lt') {
                return $actualNum < $expectedNum;
            }
            if ($op === 'lte') {
                return $actualNum <= $expectedNum;
            }
        }
        if ($op === 'eq') {
            return (string) $actual === (string) $expected;
        }
        if ($op === 'neq') {
            return (string) $actual !== (string) $expected;
        }
        throw new \InvalidArgumentException('Unsupported pricing condition.');
    }
}
