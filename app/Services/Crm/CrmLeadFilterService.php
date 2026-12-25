<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

/**
 * Dynamic lead filter. Core columns via SQL; custom field values via join/post-filter.
 */
class CrmLeadFilterService
{
    /** @var SalesBaseModel */
    protected $dbModel;

    public function __construct()
    {
        $this->dbModel = new SalesBaseModel();
    }

    /**
     * @param array $group {op: AND|OR, conditions: [{field, op, value, value2?}], groups?: []}
     * @return array{items: array, total: int}
     */
    public function filterLeads(array $context, array $group, array $options = array()): array
    {
        if (!$this->dbModel->tableExists('sales_leads')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->dbModel->db()->table('sales_leads');
        $this->dbModel->applyTenant($builder, $context);
        if ($this->dbModel->db()->fieldExists('origin_module', 'sales_leads')) {
            $builder->where('origin_module', 'crm');
        }
        if ($this->dbModel->db()->fieldExists('deleted_at', 'sales_leads')) {
            $builder->where('deleted_at IS NULL', null, false);
        }

        $uid = $this->dbModel->userId($context);
        $this->applyGroup($builder, $group, $uid);

        $sort = is_array($options['sort'] ?? null) ? $options['sort'] : array();
        $sortField = $this->coreColumn((string) ($sort['field'] ?? 'id')) ?: 'id';
        $dir = strtolower((string) ($sort['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        $builder->orderBy($sortField, $dir);
        $limit = max(1, min(500, (int) ($options['limit'] ?? $options['page_size'] ?? 200)));
        $builder->limit($limit);
        $rows = $builder->get()->getResultArray();

        $customKeys = $this->customFieldKeys($group);
        if ($customKeys) {
            $rows = $this->postFilterCustom($context, $rows, $group, $uid);
        }

        $svc = new \App\Services\Sales\SalesLeadService();
        $items = array();
        foreach ($rows as $row) {
            $dto = $svc->toInquiry($row);
            $items[] = $svc->enrichCrmLeadDto($context, $dto, false);
        }
        return array('items' => $items, 'total' => count($items));
    }

    protected function applyGroup($builder, array $group, int $uid): void
    {
        $op = strtoupper((string) ($group['op'] ?? 'AND'));
        if ($op !== 'OR') {
            $op = 'AND';
        }
        $conditions = isset($group['conditions']) && is_array($group['conditions']) ? $group['conditions'] : array();
        $groups = isset($group['groups']) && is_array($group['groups']) ? $group['groups'] : array();
        if (!$conditions && !$groups) {
            return;
        }
        $self = $this;
        $builder->groupStart();
        $first = true;
        foreach ($conditions as $c) {
            if (!is_array($c) || empty($c['field'])) {
                continue;
            }
            $col = $this->coreColumn((string) $c['field']);
            if ($col === null) {
                continue;
            }
            if ($first) {
                $this->applyCondition($builder, $col, $c, $uid);
                $first = false;
            } elseif ($op === 'OR') {
                $builder->orGroupStart();
                $this->applyCondition($builder, $col, $c, $uid);
                $builder->groupEnd();
            } else {
                $this->applyCondition($builder, $col, $c, $uid);
            }
        }
        foreach ($groups as $g) {
            if (!is_array($g)) {
                continue;
            }
            if ($first) {
                $self->applyGroup($builder, $g, $uid);
                $first = false;
            } elseif ($op === 'OR') {
                $builder->orGroupStart();
                $self->applyGroup($builder, $g, $uid);
                $builder->groupEnd();
            } else {
                $self->applyGroup($builder, $g, $uid);
            }
        }
        $builder->groupEnd();
    }

    protected function applyCondition($builder, string $col, array $c, int $uid): void
    {
        $op = strtolower((string) ($c['op'] ?? 'equals'));
        $value = $c['value'] ?? null;
        if ($value === 'me' && in_array($col, array('owner_user_id', 'created_by'), true)) {
            $value = $uid;
        }
        switch ($op) {
            case 'contains':
                $builder->like($col, (string) $value);
                break;
            case 'starts_with':
            case 'starts with':
                $builder->like($col, (string) $value, 'after');
                break;
            case 'ends_with':
            case 'ends with':
                $builder->like($col, (string) $value, 'before');
                break;
            case 'is_empty':
            case 'is empty':
                $builder->groupStart()->where($col, null)->orWhere($col, '')->groupEnd();
                break;
            case 'is_not_empty':
            case 'is not empty':
                $builder->groupStart()->where($col . ' IS NOT NULL', null, false)->where($col . ' !=', '')->groupEnd();
                break;
            case '!=':
            case 'not_equals':
            case 'not equals':
                $builder->where($col . ' !=', $value);
                break;
            case '>':
                $builder->where($col . ' >', $value);
                break;
            case '>=':
                $builder->where($col . ' >=', $value);
                break;
            case '<':
                $builder->where($col . ' <', $value);
                break;
            case '<=':
                $builder->where($col . ' <=', $value);
                break;
            case 'between':
                $builder->where($col . ' >=', $value);
                $builder->where($col . ' <=', $c['value2'] ?? $value);
                break;
            case 'in':
                $vals = is_array($value) ? $value : array_filter(array_map('trim', explode(',', (string) $value)));
                if ($vals) {
                    $builder->whereIn($col, $vals);
                }
                break;
            case 'not_in':
            case 'not in':
                $vals = is_array($value) ? $value : array_filter(array_map('trim', explode(',', (string) $value)));
                if ($vals) {
                    $builder->whereNotIn($col, $vals);
                }
                break;
            case 'is_true':
            case 'is true':
                $builder->where($col, 1);
                break;
            case 'is_false':
            case 'is false':
                $builder->groupStart()->where($col, 0)->orWhere($col, null)->groupEnd();
                break;
            case 'today':
                $builder->where('DATE(' . $col . ') =', date('Y-m-d'), false);
                break;
            case 'yesterday':
                $builder->where('DATE(' . $col . ') =', date('Y-m-d', strtotime('-1 day')), false);
                break;
            case 'this_week':
            case 'this week':
                $builder->where($col . ' >=', date('Y-m-d', strtotime('monday this week')));
                break;
            case 'this_month':
            case 'this month':
                $builder->where($col . ' >=', date('Y-m-01'));
                break;
            case 'before':
                $builder->where($col . ' <', $value);
                break;
            case 'after':
                $builder->where($col . ' >', $value);
                break;
            case 'older_than_days':
                $days = max(1, (int) $value);
                $builder->where($col . ' <', date('Y-m-d H:i:s', strtotime('-' . $days . ' days')));
                break;
            case 'equals':
            case '=':
            default:
                $builder->where($col, $value);
                break;
        }
    }

    protected function coreColumn(string $field): ?string
    {
        $field = strtolower(trim($field));
        $aliases = array(
            'company' => 'company_name',
            'contact' => 'name',
            'budget' => 'estimated_value',
            'owner' => 'owner_user_id',
            'purchase' => 'expected_purchase_date',
            'created' => 'created_at',
            'lead_score' => 'score',
        );
        if (isset($aliases[$field])) {
            $field = $aliases[$field];
        }
        $allowed = array(
            'id', 'lead_no', 'name', 'company_name', 'phone', 'email', 'industry', 'source', 'status',
            'score', 'estimated_value', 'owner_user_id', 'expected_purchase_date', 'territory', 'gstin',
            'created_at', 'next_follow_up_at', 'last_activity_at', 'campaign', 'city', 'state',
            'qualification_status', 'temperature', 'website',
        );
        return in_array($field, $allowed, true) ? $field : null;
    }

    protected function customFieldKeys(array $group): array
    {
        $keys = array();
        foreach ((array) ($group['conditions'] ?? array()) as $c) {
            $f = (string) ($c['field'] ?? '');
            if ($f !== '' && $this->coreColumn($f) === null && strpos($f, 'qualification.') !== 0) {
                $keys[] = $f;
            }
        }
        foreach ((array) ($group['groups'] ?? array()) as $g) {
            $keys = array_merge($keys, $this->customFieldKeys(is_array($g) ? $g : array()));
        }
        return array_values(array_unique($keys));
    }

    protected function postFilterCustom(array $context, array $rows, array $group, int $uid): array
    {
        if (!$this->dbModel->tableExists('crm_lead_field_values') || !$rows) {
            return $rows;
        }
        $ids = array();
        foreach ($rows as $row) {
            $ids[] = (int) $row['id'];
        }
        $vb = $this->dbModel->db()->table('crm_lead_field_values');
        $this->dbModel->applyTenant($vb, $context);
        $vb->whereIn('lead_id', $ids);
        $values = array();
        foreach ($vb->get()->getResultArray() as $v) {
            $lid = (int) $v['lead_id'];
            if (!isset($values[$lid])) {
                $values[$lid] = array();
            }
            $values[$lid][(string) $v['field_key']] = $v['value_text'] !== null && $v['value_text'] !== ''
                ? $v['value_text']
                : ($v['value_number'] !== null ? $v['value_number'] : $v['value_date']);
        }
        $out = array();
        foreach ($rows as $row) {
            $bag = $values[(int) $row['id']] ?? array();
            if ($this->evalGroupOnBag($group, $row, $bag, $uid)) {
                $out[] = $row;
            }
        }
        return $out;
    }

    protected function evalGroupOnBag(array $group, array $row, array $bag, int $uid): bool
    {
        $op = strtoupper((string) ($group['op'] ?? 'AND'));
        $ok = $op !== 'OR';
        $any = false;
        foreach ((array) ($group['conditions'] ?? array()) as $c) {
            $any = true;
            $hit = $this->evalConditionOnBag($c, $row, $bag, $uid);
            if ($op === 'OR') {
                $ok = $ok || $hit;
            } else {
                $ok = $ok && $hit;
            }
        }
        foreach ((array) ($group['groups'] ?? array()) as $g) {
            $any = true;
            $hit = $this->evalGroupOnBag(is_array($g) ? $g : array(), $row, $bag, $uid);
            if ($op === 'OR') {
                $ok = $ok || $hit;
            } else {
                $ok = $ok && $hit;
            }
        }
        return $any ? $ok : true;
    }

    protected function evalConditionOnBag(array $c, array $row, array $bag, int $uid): bool
    {
        $field = (string) ($c['field'] ?? '');
        if ($this->coreColumn($field) !== null) {
            return true;
        }
        $actual = $bag[$field] ?? null;
        $op = strtolower((string) ($c['op'] ?? 'equals'));
        $value = $c['value'] ?? null;
        if ($op === 'is_empty') {
            return $actual === null || $actual === '';
        }
        if ($op === 'is_not_empty') {
            return $actual !== null && $actual !== '';
        }
        if ($op === 'contains') {
            return stripos((string) $actual, (string) $value) !== false;
        }
        if ($op === 'in') {
            $vals = is_array($value) ? $value : explode(',', (string) $value);
            return in_array((string) $actual, array_map('trim', $vals), true);
        }
        return (string) $actual === (string) $value;
    }
}
