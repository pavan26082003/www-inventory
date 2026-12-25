<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

/**
 * Non-overlapping union of authorized completed attendance intervals.
 * Used for hybrid device + self reconciliation; does not mutate source rows.
 */
final class AttendanceIntervalUnion
{
    /**
     * @param array<int,array{in?:string,out?:string,source?:string,authorized?:bool}> $intervals
     * @return array<string,mixed>
     */
    public static function reconcile(array $intervals, int $paidBreakMinutes = 0): array
    {
        $authorized = array();
        $rejected = array();
        foreach ($intervals as $row) {
            $in = (string) ($row['in'] ?? '');
            $out = (string) ($row['out'] ?? '');
            $inTs = strtotime($in);
            $outTs = strtotime($out);
            if ($in === '' || $out === '' || $inTs === false || $outTs === false || $outTs <= $inTs) {
                $rejected[] = array_merge($row, array('reason' => 'incomplete_or_invalid'));
                continue;
            }
            if (array_key_exists('authorized', $row) && empty($row['authorized'])) {
                $rejected[] = array_merge($row, array('reason' => 'unauthorized'));
                continue;
            }
            $authorized[] = array(
                'in' => date('Y-m-d H:i:s', $inTs),
                'out' => date('Y-m-d H:i:s', $outTs),
                'source' => (string) ($row['source'] ?? 'unknown'),
                'in_ts' => $inTs,
                'out_ts' => $outTs,
            );
        }

        usort($authorized, static function (array $a, array $b): int {
            if ($a['in_ts'] === $b['in_ts']) {
                return $a['out_ts'] <=> $b['out_ts'];
            }
            return $a['in_ts'] <=> $b['in_ts'];
        });

        $merged = array();
        $overlapCount = 0;
        foreach ($authorized as $interval) {
            if ($merged === array()) {
                $merged[] = $interval;
                continue;
            }
            $lastIndex = count($merged) - 1;
            $last = $merged[$lastIndex];
            if ($interval['in_ts'] < $last['out_ts']) {
                $overlapCount++;
                if ($interval['out_ts'] > $last['out_ts']) {
                    $last['out'] = $interval['out'];
                    $last['out_ts'] = $interval['out_ts'];
                }
                $sources = array_values(array_unique(array_filter(array(
                    (string) ($last['source'] ?? ''),
                    (string) ($interval['source'] ?? ''),
                ))));
                $last['source'] = implode('+', $sources);
                $last['overlapped'] = true;
                $merged[$lastIndex] = $last;
                continue;
            }
            $merged[] = $interval;
        }

        $netSeconds = 0;
        $breakSeconds = 0;
        $previousOut = 0;
        $sources = array();
        foreach ($merged as $interval) {
            $netSeconds += max(0, $interval['out_ts'] - $interval['in_ts']);
            if ($previousOut > 0 && $interval['in_ts'] > $previousOut) {
                $breakSeconds += ($interval['in_ts'] - $previousOut);
            }
            $previousOut = $interval['out_ts'];
            foreach (explode('+', (string) $interval['source']) as $source) {
                $source = trim($source);
                if ($source !== '') {
                    $sources[$source] = true;
                }
            }
        }

        $netMinutes = (int) floor($netSeconds / 60);
        $breakMinutes = (int) floor($breakSeconds / 60);
        $paidApplied = $breakMinutes > 0 ? min(max(0, $paidBreakMinutes), $breakMinutes) : 0;

        return array(
            'intervals' => $merged,
            'rejected' => $rejected,
            'overlap_count' => $overlapCount,
            'net_minutes' => $netMinutes,
            'break_minutes' => $breakMinutes,
            'paid_break_minutes' => $paidApplied,
            'qualifying_minutes' => $netMinutes + $paidApplied,
            'sources' => array_keys($sources),
            'ambiguous' => $overlapCount > 0 && count($rejected) > 0,
        );
    }
}
