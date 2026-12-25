<?php

namespace App\Services\Sales;

/**
 * Area-based sheet estimate. This is not an optimized cutting plan.
 * PHP 7.4 compatible.
 */
class SalesSheetNestingService
{
    /**
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public function estimate(array $input)
    {
        $sheetWidth = (float) ($input['sheet_width_mm'] ?? 0);
        $sheetLength = (float) ($input['sheet_length_mm'] ?? 0);
        $partArea = (float) ($input['part_area_mm2'] ?? 0);
        $utilization = (float) ($input['assumed_utilization'] ?? 1);
        if ($sheetWidth <= 0 || $sheetLength <= 0) {
            throw new \InvalidArgumentException('Sheet width and length are required for a sheet estimate.');
        }
        if ($partArea < 0) {
            throw new \InvalidArgumentException('Part area cannot be negative.');
        }
        if ($utilization <= 0 || $utilization > 1) {
            throw new \InvalidArgumentException('Assumed utilization must be greater than 0 and at most 1.');
        }
        $sheetArea = $sheetWidth * $sheetLength;
        $usable = $sheetArea * $utilization;
        $sheets = $partArea <= 0 ? 0 : (int) ceil($partArea / $usable);
        return array(
            'method' => 'area_estimate',
            'optimized' => false,
            'label' => 'Area estimate, not an optimized cutting plan',
            'sheet_area_mm2' => $sheetArea,
            'part_area_mm2' => $partArea,
            'assumed_utilization' => $utilization,
            'estimated_sheets' => $sheets,
        );
    }
}
