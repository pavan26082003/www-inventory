<?php

namespace App\Services\Crm;

/**
 * Shared report date presets and whitelist filter normalization (Phase 5).
 * Metric definitions (do not diverge from Phase 4 / Dashboard):
 * - Pipeline Value = open CRM opportunity expected_value
 * - Expected Pipeline = value × probability
 * - CRM Won Value = won opportunity won_value/expected_value
 * - Sales Deal Value = linked sales_deals.amount via accepted handoff
 * - Confirmed Revenue = not fabricated when invoice/payment rollup unavailable
 * - Customer = linked_customer_id OR account_type=Customer (same as 360)
 */
class CrmReportFilterHelper
{
    /**
     * Normalize GET/POST filters into a canonical array.
     */
    public static function normalize(array $raw): array
    {
        $period = trim((string) ($raw['period'] ?? $raw['date_preset'] ?? ''));
        $from = trim((string) ($raw['from'] ?? $raw['date_from'] ?? ''));
        $to = trim((string) ($raw['to'] ?? $raw['date_to'] ?? ''));
        if ($period !== '' && ($from === '' || $to === '')) {
            $range = self::presetRange($period);
            $from = $from !== '' ? $from : $range['from'];
            $to = $to !== '' ? $to : $range['to'];
        }
        $page = max(1, (int) ($raw['page'] ?? 1));
        $per = (int) ($raw['per_page'] ?? $raw['limit'] ?? 50);
        if (!in_array($per, array(25, 50, 100), true)) {
            $per = 50;
        }
        $sort = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($raw['sort'] ?? '')));
        $dir = strtolower((string) ($raw['dir'] ?? 'desc')) === 'asc' ? 'asc' : 'desc';
        $groupBy = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($raw['group_by'] ?? $raw['groupBy'] ?? '')));

        return array(
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'date_by' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($raw['date_by'] ?? ''))),
            'owner_user_id' => (int) ($raw['owner_user_id'] ?? $raw['owner'] ?? 0) ?: null,
            'territory' => trim((string) ($raw['territory'] ?? '')),
            'source' => trim((string) ($raw['source'] ?? '')),
            'campaign_id' => (int) ($raw['campaign_id'] ?? 0) ?: null,
            'product' => trim((string) ($raw['product'] ?? $raw['product_group'] ?? '')),
            'status' => trim((string) ($raw['status'] ?? '')),
            'stage' => trim((string) ($raw['stage'] ?? '')),
            'q' => trim((string) ($raw['q'] ?? $raw['search'] ?? '')),
            'group_by' => $groupBy,
            'attribution_view' => strtolower(trim((string) ($raw['attribution_view'] ?? 'last_touch'))) === 'first_touch' ? 'first_touch' : 'last_touch',
            'page' => $page,
            'per_page' => $per,
            'sort' => $sort,
            'dir' => $dir,
        );
    }

    /**
     * @return array{from:string,to:string}
     */
    public static function presetRange(string $period): array
    {
        $today = strtotime('today');
        $period = strtolower(trim($period));
        switch ($period) {
            case 'today':
                return array('from' => date('Y-m-d', $today), 'to' => date('Y-m-d', $today));
            case 'yesterday':
                $y = strtotime('-1 day', $today);
                return array('from' => date('Y-m-d', $y), 'to' => date('Y-m-d', $y));
            case 'this_week':
            case 'this week':
                return array('from' => date('Y-m-d', strtotime('monday this week', $today)), 'to' => date('Y-m-d', $today));
            case 'last_week':
            case 'last week':
                return array(
                    'from' => date('Y-m-d', strtotime('monday last week', $today)),
                    'to' => date('Y-m-d', strtotime('sunday last week', $today)),
                );
            case 'this_month':
            case 'this month':
                return array('from' => date('Y-m-01', $today), 'to' => date('Y-m-d', $today));
            case 'last_month':
            case 'last month':
                $first = strtotime('first day of last month', $today);
                $last = strtotime('last day of last month', $today);
                return array('from' => date('Y-m-d', $first), 'to' => date('Y-m-d', $last));
            case 'this_quarter':
            case 'this quarter':
                $m = (int) date('n', $today);
                $qStart = (int) (floor(($m - 1) / 3) * 3 + 1);
                return array('from' => date('Y-' . sprintf('%02d', $qStart) . '-01', $today), 'to' => date('Y-m-d', $today));
            case 'last_quarter':
            case 'last quarter':
                $m = (int) date('n', $today);
                $qStart = (int) (floor(($m - 1) / 3) * 3 + 1) - 3;
                $y = (int) date('Y', $today);
                if ($qStart < 1) {
                    $qStart += 12;
                    $y--;
                }
                $from = sprintf('%04d-%02d-01', $y, $qStart);
                $to = date('Y-m-t', strtotime($from . ' +2 months'));
                return array('from' => $from, 'to' => $to);
            case 'this_year':
            case 'this year':
                return array('from' => date('Y-01-01', $today), 'to' => date('Y-m-d', $today));
            case 'last_year':
            case 'last year':
                $y = (int) date('Y', $today) - 1;
                return array('from' => $y . '-01-01', 'to' => $y . '-12-31');
            default:
                return array('from' => '', 'to' => '');
        }
    }

    public static function applyDateRange($builder, string $column, array $filters): void
    {
        if (!empty($filters['from'])) {
            $builder->where($column . ' >=', $filters['from'] . (strpos($column, '_at') !== false || strpos($column, 'created') !== false ? ' 00:00:00' : ''));
        }
        if (!empty($filters['to'])) {
            $suffix = (strpos($column, '_at') !== false || strpos($column, 'created') !== false) ? ' 23:59:59' : '';
            $builder->where($column . ' <=', $filters['to'] . $suffix);
        }
    }

    public static function rate(float $num, float $den): float
    {
        if ($den <= 0) {
            return 0.0;
        }
        return round(($num / $den) * 100, 2);
    }

    public static function agingBucket(int $days, array $buckets): string
    {
        foreach ($buckets as $label => $max) {
            if ($max === null || $days <= $max) {
                return $label;
            }
        }
        return 'other';
    }

    public static function paginate(array $rows, array $filters): array
    {
        $total = count($rows);
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per = max(1, (int) ($filters['per_page'] ?? 50));
        $slice = array_slice($rows, ($page - 1) * $per, $per);
        return array(
            'rows' => $slice,
            'pagination' => array(
                'page' => $page,
                'per_page' => $per,
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $per)),
            ),
        );
    }

    public static function sortRows(array $rows, string $sort, string $dir, array $allowed): array
    {
        if ($sort === '' || !in_array($sort, $allowed, true)) {
            return $rows;
        }
        usort($rows, function ($a, $b) use ($sort, $dir) {
            $va = $a[$sort] ?? null;
            $vb = $b[$sort] ?? null;
            if (is_numeric($va) && is_numeric($vb)) {
                $cmp = $va <=> $vb;
            } else {
                $cmp = strcmp((string) $va, (string) $vb);
            }
            return $dir === 'asc' ? $cmp : -$cmp;
        });
        return $rows;
    }
}
