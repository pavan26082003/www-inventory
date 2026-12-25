<?php

namespace App\Services\HRMS\Performance;

/**
 * Pure calculation service for Performance V1 objective achievement.
 *
 * Objective rows are expected to expose:
 * - employee_progress
 * - manager_verified_progress
 * - manager_verification_status
 * - weight
 * - status
 *
 * PHP 7.4 compatible.
 */
class PerformanceAchievementService
{
    /**
     * @param array<int,array<string,mixed>> $objectives
     * @return array<string,mixed>
     */
    public function summarize(array $objectives, string $weightingMode = 'equal'): array
    {
        $weightingMode = strtolower(trim($weightingMode));
        if (!in_array($weightingMode, array('equal', 'weighted'), true)) {
            $weightingMode = 'equal';
        }

        $active = array();
        $counts = array(
            'total' => 0,
            'not_started' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'cancelled' => 0,
            'verified' => 0,
            'adjusted' => 0,
            'pending_verification' => 0,
        );

        foreach ($objectives as $row) {
            $status = strtolower(trim((string) ($row['status'] ?? 'not_started')));
            if ($status === 'cancelled') {
                $counts['cancelled']++;
                continue;
            }

            if (!isset($counts[$status])) {
                $status = $this->statusFromProgress($row['employee_progress'] ?? 0);
            }

            $counts['total']++;
            $counts[$status]++;

            $verification = strtolower(trim((string) ($row['manager_verification_status'] ?? 'pending')));
            if ($verification === 'verified') {
                $counts['verified']++;
            } elseif ($verification === 'adjusted') {
                $counts['adjusted']++;
            } else {
                $counts['pending_verification']++;
            }

            $employeeProgress = $this->clampProgress($row['employee_progress'] ?? 0);
            $verifiedRaw = $row['manager_verified_progress'] ?? null;
            $hasVerified = $verifiedRaw !== null && $verifiedRaw !== '' && in_array($verification, array('verified', 'adjusted'), true);
            $effectiveProgress = $hasVerified ? $this->clampProgress($verifiedRaw) : $employeeProgress;
            $weightRaw = array_key_exists('weight', $row) ? $row['weight'] : null;
            $weight = $weightRaw === null || $weightRaw === '' ? null : round((float) $weightRaw, 2);

            $active[] = array(
                'status' => $status,
                'employee_progress' => $employeeProgress,
                'effective_progress' => $effectiveProgress,
                'weight' => $weight,
                'has_verified_progress' => $hasVerified ? 1 : 0,
                'manager_complete' => $status === 'completed' ? 1 : 0,
            );
        }

        $base = array(
            'weighting_mode' => $weightingMode,
            'calculation_ready' => true,
            'weight_configuration_valid' => true,
            'weight_total' => 0.0,
            'current_achievement' => null,
            'manager_adjusted_achievement' => null,
            'all_verified' => $counts['total'] > 0 && $counts['pending_verification'] === 0,
            'counts' => $counts,
        );

        if (empty($active)) {
            // No assigned KRA is not poor performance; it is not yet evaluated.
            $base['current_achievement'] = null;
            $base['manager_adjusted_achievement'] = null;
            return $base;
        }

        if ($weightingMode === 'weighted') {
            $weightTotal = 0.0;
            $allWeighted = true;
            foreach ($active as $row) {
                if ($row['weight'] === null) {
                    $allWeighted = false;
                    break;
                }
                $weightTotal += (float) $row['weight'];
            }
            $weightTotal = round($weightTotal, 2);
            $valid = $allWeighted && abs($weightTotal - 100.0) < 0.01;
            $base['weight_total'] = $weightTotal;
            $base['weight_configuration_valid'] = $valid;
            $base['calculation_ready'] = $valid;

            if (!$valid) {
                return $base;
            }

            $employeeScore = 0.0;
            $effectiveScore = 0.0;
            $completedWeight = 0.0;
            foreach ($active as $row) {
                $factor = ((float) $row['weight']) / 100.0;
                $employeeScore += ((float) $row['employee_progress']) * $factor;
                if (!empty($row['manager_complete'])) {
                    $effectiveScore += ((float) $row['effective_progress']) * $factor;
                    $completedWeight += (float) $row['weight'];
                }
            }
            $base['current_achievement'] = round($employeeScore, 2);
            // Official verified performance counts only manager-completed KRAs.
            $base['manager_adjusted_achievement'] = $completedWeight > 0 ? round($effectiveScore, 2) : null;
            return $base;
        }

        $employeeTotal = 0.0;
        $effectiveTotal = 0.0;
        $completedCount = 0;
        foreach ($active as $row) {
            $employeeTotal += (float) $row['employee_progress'];
            if (!empty($row['manager_complete'])) {
                $effectiveTotal += (float) $row['effective_progress'];
                $completedCount++;
            }
        }
        $count = count($active);
        $base['current_achievement'] = round($employeeTotal / $count, 2);
        $base['manager_adjusted_achievement'] = $completedCount > 0 ? round($effectiveTotal / $completedCount, 2) : null;
        return $base;
    }

    public function statusFromProgress($progress): string
    {
        $progress = $this->clampProgress($progress);
        if ($progress <= 0.0) {
            return 'not_started';
        }
        if ($progress >= 100.0) {
            return 'completed';
        }
        return 'in_progress';
    }

    public function clampProgress($progress): float
    {
        $value = is_numeric($progress) ? (float) $progress : 0.0;
        if ($value < 0.0) {
            $value = 0.0;
        }
        if ($value > 100.0) {
            $value = 100.0;
        }
        return round($value, 2);
    }
}
