<?php

namespace App\Services\finance;

/**
 * Pure accounting rule helpers (no database dependency) for tests and services.
 */
class FinanceAccountingRules
{
    public static function swapLinesForReversal(array $lines): array
    {
        $out = array();
        foreach ($lines as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 2);
            $credit = round((float) ($line['credit'] ?? 0), 2);
            $out[] = array_merge($line, array(
                'debit' => $credit,
                'credit' => $debit,
                'description' => trim((string) ($line['description'] ?? '')) !== ''
                    ? 'Reversal: ' . (string) $line['description']
                    : 'Reversal entry',
            ));
        }

        return $out;
    }

    public static function fiscalYearForDate(string $date, int $fyStartMonth = 4): string
    {
        $ts = strtotime(substr($date, 0, 10));
        $year = (int) date('Y', $ts);
        $month = (int) date('m', $ts);

        if ($month >= $fyStartMonth) {
            return $year . '-' . ($year + 1);
        }

        return ($year - 1) . '-' . $year;
    }

    public static function isValidGstinFormat(string $gstin): bool
    {
        return (bool) preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/', strtoupper(trim($gstin)));
    }
}
