<?php

namespace App\Services\Crm;

/**
 * Safe whitelist condition evaluator for Assignment / Automation / SLA (Phase 7).
 * No SQL, eval, or arbitrary expressions.
 */
class CrmConditionEvaluator
{
    /** @var array<string,string[]> */
    protected $allowedFields = array(
        'lead' => array(
            'source', 'campaign', 'territory', 'product', 'product_interest', 'temperature',
            'score', 'lead_score', 'estimated_value', 'status', 'stage', 'owner_user_id',
            'qualification_status', 'campaign_id', 'origin_module',
        ),
        'opportunity' => array(
            'stage', 'status', 'expected_value', 'value', 'probability', 'territory', 'product',
            'source', 'campaign', 'owner_user_id', 'campaign_id',
        ),
        'crm_opportunity' => array(
            'stage', 'status', 'expected_value', 'value', 'probability', 'territory', 'product',
            'source', 'campaign', 'owner_user_id', 'campaign_id',
        ),
        'conversation' => array(
            'channel', 'status', 'priority', 'owner_user_id', 'unread_count', 'lead_id', 'account_id',
        ),
        'activity' => array(
            'type', 'status', 'priority', 'related_entity_type', 'owner_user_id',
        ),
        'handoff' => array(
            'status', 'crm_owner_user_id', 'sales_owner_user_id',
        ),
    );

    protected $operators = array(
        'equals', 'not_equals', 'contains', 'not_contains', 'in', 'not_in',
        'gt', 'lt', 'gte', 'lte', 'is_empty', 'is_not_empty',
        'before', 'after', 'within_last_days',
    );

    /**
     * @param array $conditions {logic?:AND|OR, items:[{field,op,value}|{logic,items}]}
     * @return array{matched:bool,details:array}
     */
    public function evaluate(string $entityType, array $record, array $conditions): array
    {
        if (!$conditions || (empty($conditions['items']) && empty($conditions['conditions']))) {
            return array('matched' => true, 'details' => array(array('note' => 'No conditions — always match')));
        }
        $items = $conditions['items'] ?? $conditions['conditions'] ?? array();
        $logic = strtoupper((string) ($conditions['logic'] ?? 'AND')) === 'OR' ? 'OR' : 'AND';
        return $this->evalGroup($entityType, $record, $items, $logic, 0);
    }

    protected function evalGroup(string $entityType, array $record, array $items, string $logic, int $depth): array
    {
        if ($depth > 1) {
            return array('matched' => false, 'details' => array(array('error' => 'Nested groups limited to one level')));
        }
        $details = array();
        $results = array();
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            if (!empty($item['items']) || !empty($item['conditions'])) {
                $nested = $this->evalGroup(
                    $entityType,
                    $record,
                    $item['items'] ?? $item['conditions'],
                    strtoupper((string) ($item['logic'] ?? 'AND')) === 'OR' ? 'OR' : 'AND',
                    $depth + 1
                );
                $results[] = $nested['matched'];
                $details = array_merge($details, $nested['details']);
                continue;
            }
            $r = $this->evalAtom($entityType, $record, $item);
            $results[] = $r['matched'];
            $details[] = $r;
        }
        if (!$results) {
            return array('matched' => true, 'details' => $details);
        }
        $matched = $logic === 'OR' ? in_array(true, $results, true) : !in_array(false, $results, true);
        return array('matched' => $matched, 'details' => $details, 'logic' => $logic);
    }

    protected function evalAtom(string $entityType, array $record, array $cond): array
    {
        $field = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($cond['field'] ?? '')));
        $op = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($cond['op'] ?? $cond['operator'] ?? 'equals')));
        $value = $cond['value'] ?? null;
        $allowed = $this->allowedFields[$entityType] ?? $this->allowedFields['lead'];
        if ($field === '' || !in_array($field, $allowed, true)) {
            return array('matched' => false, 'field' => $field, 'op' => $op, 'error' => 'Field not allowed');
        }
        if (!in_array($op, $this->operators, true)) {
            return array('matched' => false, 'field' => $field, 'op' => $op, 'error' => 'Operator not allowed');
        }
        $actual = $this->fieldValue($record, $field);
        $ok = $this->compare($actual, $op, $value);
        return array(
            'matched' => $ok,
            'field' => $field,
            'op' => $op,
            'expected' => $value,
            'actual' => $actual,
        );
    }

    protected function fieldValue(array $record, string $field)
    {
        if ($field === 'product') {
            return $record['product'] ?? $record['product_interest'] ?? null;
        }
        if ($field === 'lead_score' || $field === 'score') {
            return $record['score'] ?? $record['lead_score'] ?? 0;
        }
        if ($field === 'value') {
            return $record['value'] ?? $record['expected_value'] ?? 0;
        }
        if ($field === 'stage' && !isset($record['stage'])) {
            return $record['status'] ?? null;
        }
        return $record[$field] ?? null;
    }

    protected function compare($actual, string $op, $expected): bool
    {
        switch ($op) {
            case 'is_empty':
                return $actual === null || $actual === '' || $actual === array();
            case 'is_not_empty':
                return !($actual === null || $actual === '' || $actual === array());
            case 'equals':
                return $this->norm($actual) === $this->norm($expected);
            case 'not_equals':
                return $this->norm($actual) !== $this->norm($expected);
            case 'contains':
                return stripos((string) $actual, (string) $expected) !== false;
            case 'not_contains':
                return stripos((string) $actual, (string) $expected) === false;
            case 'in':
                $list = is_array($expected) ? $expected : preg_split('/\s*,\s*/', (string) $expected);
                $list = array_map(array($this, 'norm'), $list ?: array());
                return in_array($this->norm($actual), $list, true);
            case 'not_in':
                $list = is_array($expected) ? $expected : preg_split('/\s*,\s*/', (string) $expected);
                $list = array_map(array($this, 'norm'), $list ?: array());
                return !in_array($this->norm($actual), $list, true);
            case 'gt':
                return (float) $actual > (float) $expected;
            case 'lt':
                return (float) $actual < (float) $expected;
            case 'gte':
                return (float) $actual >= (float) $expected;
            case 'lte':
                return (float) $actual <= (float) $expected;
            case 'before':
                return strtotime((string) $actual) !== false && strtotime((string) $actual) < strtotime((string) $expected);
            case 'after':
                return strtotime((string) $actual) !== false && strtotime((string) $actual) > strtotime((string) $expected);
            case 'within_last_days':
                $ts = strtotime((string) $actual);
                if ($ts === false) {
                    return false;
                }
                $days = max(0, (int) $expected);
                return $ts >= strtotime('-' . $days . ' days');
            default:
                return false;
        }
    }

    protected function norm($v): string
    {
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        return strtolower(trim((string) $v));
    }
}
