<?php

declare(strict_types=1);

namespace App\Services\finance;

/**
 * Shared finance period-to-date-range resolver.
 * Keeps dashboard, GL, banking, and reports aligned on the same window.
 * PHP 7.4.33 compatible.
 */
class FinancePeriodRangeService
{
    /**
     * @return array{from:string,to:string}
     */
    public static function resolve(array $filters): array
    {
        $period = strtolower(trim((string) ($filters['period'] ?? 'month')));
        $today = date('Y-m-d');

        if ($period === 'all') {
            return array('from' => '', 'to' => '');
        }

        if ($period === 'custom') {
            $from = self::safeDate((string) ($filters['custom_from'] ?? $filters['from_date'] ?? ''));
            $to = self::safeDate((string) ($filters['custom_to'] ?? $filters['to_date'] ?? ''));

            return array('from' => $from, 'to' => $to);
        }

        if ($period === 'today') {
            return array('from' => $today, 'to' => $today);
        }

        if ($period === 'week') {
            return array(
                'from' => date('Y-m-d', strtotime('monday this week')),
                'to' => date('Y-m-d', strtotime('sunday this week')),
            );
        }

        if ($period === 'year') {
            return array(
                'from' => date('Y-01-01'),
                'to' => date('Y-12-31'),
            );
        }

        return array(
            'from' => date('Y-m-01'),
            'to' => date('Y-m-t'),
        );
    }

    /**
     * @return array{from_date:string,to_date:string}
     */
    public static function toModuleDates(array $range): array
    {
        return array(
            'from_date' => (string) ($range['from'] ?? ''),
            'to_date' => (string) ($range['to'] ?? ''),
        );
    }

    public static function safeDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $time = strtotime($value);

        return $time === false ? '' : date('Y-m-d', $time);
    }
}
