<?php

namespace App\Services\HRMS\Attendance;

/**
 * One calculation engine for attendance policies.
 *
 * Pure functions only: nothing here reads or writes the database. Real attendance
 * processing (HRMSAttendanceModel) and the Policy Simulator both call these methods,
 * so a simulated day and a processed day use the same thresholds, break handling,
 * punctuality and classification rules. PHP 7.4 compatible.
 */
final class AttendancePolicyEngine
{
    /** Supported attendance styles; informational labels only (behaviour comes from the options). */
    public const POLICY_TYPES = array(
        'standard' => 'Standard',
        'strict_shift' => 'Strict shift',
        'flexible' => 'Flexible',
        'field' => 'Field',
        'work_from_home' => 'Work from home',
        'shift_worker' => 'Shift worker',
        'part_time' => 'Part-time',
        'custom' => 'Custom',
    );

    /** Options whose behaviour is implemented below. Anything else cannot be activated. */
    private static $options = array(
        'threshold_basis' => 'fixed',
        'full_day_percent' => 100,
        'half_day_percent' => 50,
        'cap_to_scheduled' => 1,
        'punctuality_mode' => 'fixed',
        'flexible_window_minutes' => 0,
        'late_marks_status' => 1,
        'scheduled_break_deduction' => 'when_no_gap',
        'allow_multiple_sessions' => 1,
        'max_session_hours' => 16,
        'below_half_action' => 'absent',
    );

    /** Settings that are stored for a policy but are not requested options. */
    private static $known = array(
        'minimum_full_day_minutes', 'minimum_half_day_minutes', 'grace_minutes', 'early_exit_grace_minutes',
        'repeat_punch_seconds', 'paid_break_minutes', 'break_calculation', 'missing_punch_handling', 'auto_mark_absent',
        'policy_type', 'description',
    );

    /** Requested behaviours that have no calculation yet; a policy that enables them cannot be saved as usable. */
    private static $unsupported = array(
        'auto_checkout_minutes' => 'Automatic check-out',
        'auto_checkout' => 'Automatic check-out',
        'late_deduction' => 'Late deduction',
        'round_punches' => 'Punch rounding',
        'night_allowance' => 'Night allowance',
        'geo_fence_minutes' => 'Geo-fence timing',
    );

    /** @return array<string,mixed> */
    public static function optionDefaults(): array
    {
        return self::$options;
    }

    /**
     * Calculation options for a stored policy, with safe defaults for legacy policies.
     *
     * @param array<string,mixed> $config
     * @return array<string,mixed>
     */
    public static function options(array $config): array
    {
        $out = self::$options;
        foreach (self::$options as $key => $default) {
            if (array_key_exists($key, $config) && $config[$key] !== '' && $config[$key] !== null) {
                $out[$key] = is_int($default) ? (int) $config[$key] : (string) $config[$key];
            }
        }
        $out['threshold_basis'] = $out['threshold_basis'] === 'scheduled' ? 'scheduled' : 'fixed';
        $out['punctuality_mode'] = $out['punctuality_mode'] === 'flexible' ? 'flexible' : 'fixed';
        $out['scheduled_break_deduction'] = $out['scheduled_break_deduction'] === 'never' ? 'never' : 'when_no_gap';
        $out['below_half_action'] = $out['below_half_action'] === 'review' ? 'review' : 'absent';
        $out['full_day_percent'] = max(1, min(100, (int) $out['full_day_percent']));
        $out['half_day_percent'] = max(1, min(99, (int) $out['half_day_percent']));
        $out['flexible_window_minutes'] = max(0, min(720, (int) $out['flexible_window_minutes']));
        $out['max_session_hours'] = max(1, min(24, (int) $out['max_session_hours']));
        foreach (array('cap_to_scheduled', 'late_marks_status', 'allow_multiple_sessions') as $flag) {
            $out[$flag] = empty($out[$flag]) ? 0 : 1;
        }
        return $out;
    }

    /**
     * Validate a policy before it is stored or activated.
     *
     * @param array<string,mixed> $config
     * @return array<int,string> Human-readable problems; empty when the policy is valid.
     */
    public static function validate(array $config): array
    {
        $errors = array();
        $int = static function ($key, $min, $max, $label) use ($config, &$errors) {
            if (!array_key_exists($key, $config)) {
                return;
            }
            $v = $config[$key];
            if (!is_numeric($v) || (float) $v !== (float) (int) $v || (int) $v < $min || (int) $v > $max) {
                $errors[] = $label . ' must be a whole number from ' . $min . ' to ' . $max . '.';
            }
        };
        $int('minimum_full_day_minutes', 1, 1440, 'Full-day minimum');
        $int('minimum_half_day_minutes', 1, 1439, 'Half-day minimum');
        $int('grace_minutes', 0, 1440, 'Late grace');
        $int('early_exit_grace_minutes', 0, 1440, 'Early-exit grace');
        $int('repeat_punch_seconds', 0, 86400, 'Repeated-punch protection');
        $int('paid_break_minutes', 0, 1440, 'Paid break');
        $int('full_day_percent', 1, 100, 'Full-day percentage');
        $int('half_day_percent', 1, 99, 'Half-day percentage');
        $int('flexible_window_minutes', 0, 720, 'Flexible arrival window');
        $int('max_session_hours', 1, 24, 'Maximum session length');

        if (isset($config['minimum_full_day_minutes'], $config['minimum_half_day_minutes'])
            && (int) $config['minimum_half_day_minutes'] >= (int) $config['minimum_full_day_minutes']) {
            $errors[] = 'Half Day must be below the full-day minimum.';
        }
        if (isset($config['full_day_percent'], $config['half_day_percent'])
            && (int) $config['half_day_percent'] >= (int) $config['full_day_percent']) {
            $errors[] = 'Half-day percentage must be below the full-day percentage.';
        }
        $enum = static function ($key, array $allowed, $label) use ($config, &$errors) {
            if (array_key_exists($key, $config) && !in_array((string) $config[$key], $allowed, true)) {
                $errors[] = $label . ' has an unsupported value.';
            }
        };
        $enum('threshold_basis', array('fixed', 'scheduled'), 'Threshold basis');
        $enum('punctuality_mode', array('fixed', 'flexible'), 'Punctuality mode');
        $enum('scheduled_break_deduction', array('when_no_gap', 'never'), 'Scheduled break handling');
        $enum('below_half_action', array('absent', 'review'), 'Short-day handling');
        $enum('break_calculation', array('actual_gaps'), 'Break calculation');
        $enum('missing_punch_handling', array('review'), 'Missing punch handling');
        $enum('policy_type', array_keys(self::POLICY_TYPES), 'Policy type');
        foreach (self::$unsupported as $key => $label) {
            if (!empty($config[$key])) {
                $errors[] = $label . ' is not supported yet and cannot be enabled.';
            }
        }
        if (isset($config['description']) && mb_strlen((string) $config['description']) > 240) {
            $errors[] = 'Description must be 240 characters or fewer.';
        }
        return array_values(array_unique($errors));
    }

    /**
     * Contractual working time for the day: scheduled span less unpaid scheduled break.
     *
     * @param array<string,mixed> $shift start_time, end_time, break_minutes, is_overnight
     * @return array{span:int,break:int,net:int,start:int,end:int}
     */
    public static function scheduledMinutes(string $date, array $shift, int $paidBreakMinutes = 0): array
    {
        $startTime = (string) ($shift['start_time'] ?? '');
        $endTime = (string) ($shift['end_time'] ?? '');
        if ($startTime === '' || $endTime === '') {
            return array('span' => 0, 'break' => 0, 'net' => 0, 'start' => 0, 'end' => 0);
        }
        $start = strtotime($date . ' ' . $startTime);
        $end = strtotime($date . ' ' . $endTime);
        if ($start === false || $end === false) {
            return array('span' => 0, 'break' => 0, 'net' => 0, 'start' => 0, 'end' => 0);
        }
        if ($end <= $start) {
            $end = strtotime('+1 day', $end);
        }
        $span = max(0, (int) floor(($end - $start) / 60));
        $break = max(0, (int) ($shift['break_minutes'] ?? 0));
        $unpaid = max(0, $break - max(0, $paidBreakMinutes));
        return array('span' => $span, 'break' => $break, 'net' => max(0, $span - $unpaid), 'start' => $start, 'end' => $end);
    }

    /**
     * Effective full-day and half-day requirements for one employee-day.
     *
     * A shorter contractual schedule never has to meet a longer company threshold:
     * a full four-hour contract is a full day even when the policy default is eight hours.
     *
     * @param array<string,mixed> $policy raw policy config
     * @param array<string,mixed> $shift
     * @return array<string,mixed>
     */
    public static function thresholds(string $date, array $policy, array $shift, int $fullMinutes, int $halfMinutes): array
    {
        $opt = self::options($policy);
        $paid = max(0, (int) ($policy['paid_break_minutes'] ?? 0));
        $sched = self::scheduledMinutes($date, $shift, $paid);
        $full = max(2, $fullMinutes);
        $half = max(1, min($halfMinutes, $full - 1));
        $basis = 'fixed';
        $capped = false;
        if ($opt['threshold_basis'] === 'scheduled' && $sched['net'] > 1) {
            $basis = 'scheduled';
            $full = max(2, (int) ceil($sched['net'] * $opt['full_day_percent'] / 100));
            $half = max(1, min($full - 1, (int) floor($sched['net'] * $opt['half_day_percent'] / 100)));
        } elseif ($opt['cap_to_scheduled'] && $sched['net'] > 1 && $full > $sched['net']) {
            $ratio = $sched['net'] / $full;
            $half = max(1, (int) floor($half * $ratio));
            $full = $sched['net'];
            $half = min($half, $full - 1);
            $capped = true;
        }
        return array(
            'full' => $full,
            'half' => max(1, min($half, $full - 1)),
            'configured_full' => $fullMinutes,
            'configured_half' => $halfMinutes,
            'basis' => $basis,
            'capped' => $capped,
            'scheduled_minutes' => $sched['net'],
            'scheduled_span' => $sched['span'],
        );
    }

    /**
     * Minutes of the scheduled (unpaid) break to deduct. At most one unpaid break deduction is
     * ever applied: recorded gaps between sessions already sit outside worked time, so a
     * scheduled break is deducted only for a single continuous session with no recorded gap.
     *
     * @param array<string,mixed> $shift
     * @param array<string,mixed> $policy
     */
    public static function scheduledBreakDeduction(int $gapMinutes, int $completedSessions, int $netMinutes, array $shift, array $policy): int
    {
        $opt = self::options($policy);
        if ($opt['scheduled_break_deduction'] !== 'when_no_gap' || $gapMinutes > 0 || $completedSessions !== 1) {
            return 0;
        }
        $break = max(0, (int) ($shift['break_minutes'] ?? 0));
        $paid = max(0, (int) ($policy['paid_break_minutes'] ?? 0));
        return min(max(0, $netMinutes), max(0, $break - $paid));
    }

    /**
     * Net worked minutes for one in/out pair. A scheduled break is deducted only when no
     * actual break gap exists, and never in addition to a recorded gap.
     *
     * @param array<string,mixed> $shift
     * @param array<string,mixed> $policy
     */
    public static function pairWorkMinutes(?string $checkInAt, ?string $checkOutAt, array $shift, array $policy): int
    {
        if (!$checkInAt || !$checkOutAt) {
            return 0;
        }
        $in = strtotime($checkInAt);
        $out = strtotime($checkOutAt);
        if (!$in || !$out || $out <= $in) {
            return 0;
        }
        $gross = (int) floor(($out - $in) / 60);
        return max(0, $gross - self::scheduledBreakDeduction(0, 1, $gross, $shift, $policy));
    }

    /**
     * Late arrival, early departure and shortfall.
     *
     * @param array<string,mixed> $shift
     * @param array<string,mixed> $policy
     * @return array{late:int,early:int,shortfall:int}
     */
    public static function punctuality(string $date, ?string $checkInAt, ?string $checkOutAt, array $shift, array $policy, int $qualifying, int $fullRequired, bool $dayComplete = true): array
    {
        $opt = self::options($policy);
        $sched = self::scheduledMinutes($date, $shift, 0);
        $grace = max(0, (int) ($policy['grace_minutes'] ?? $shift['grace_minutes'] ?? 0));
        $earlyGrace = max(0, (int) ($policy['early_exit_grace_minutes'] ?? $shift['early_exit_grace_minutes'] ?? 0));
        $late = 0;
        $early = 0;
        if ($checkInAt && $sched['start'] > 0) {
            $allowed = $sched['start'] + ($grace * 60);
            if ($opt['punctuality_mode'] === 'flexible') {
                $allowed += $opt['flexible_window_minutes'] * 60;
            }
            $in = strtotime($checkInAt);
            if ($in && $in > $allowed) {
                $late = (int) floor(($in - $allowed) / 60);
            }
        }
        $shortfall = ($dayComplete && $checkInAt && $checkOutAt) ? max(0, $fullRequired - max(0, $qualifying)) : 0;
        if ($checkOutAt && $sched['end'] > 0) {
            $out = strtotime($checkOutAt);
            if ($opt['punctuality_mode'] === 'flexible') {
                // Hours-based: leaving early matters only when the required time was not completed.
                $early = max(0, $shortfall - $earlyGrace);
            } elseif ($out && $out < $sched['end']) {
                $early = max(0, (int) floor(($sched['end'] - $out) / 60) - $earlyGrace);
            }
        }
        return array('late' => $late, 'early' => $early, 'shortfall' => $shortfall);
    }

    /**
     * Classification from worked time. Returns present|late|half_day|absent|review.
     *
     * @param array<string,mixed> $policy
     */
    public static function classify(int $qualifying, int $full, int $half, int $lateMinutes, array $policy): string
    {
        $opt = self::options($policy);
        if ($qualifying < $half) {
            return $opt['below_half_action'] === 'review' ? 'review' : 'absent';
        }
        if ($qualifying < $full) {
            return 'half_day';
        }
        return ($lateMinutes > 0 && $opt['late_marks_status']) ? 'late' : 'present';
    }

    /**
     * Evaluate one attendance day from completed or open sessions.
     *
     * Input keys: date, policy (stored config), shift (start_time,end_time,break_minutes),
     * sessions [{in,out}], calendar_status (working_day|holiday|week_off), full_minutes/half_minutes
     * (resolved fixed thresholds; defaults 480/240), final (bool, default true).
     *
     * @param array<string,mixed> $input
     * @return array<string,mixed>
     */
    public static function evaluateDay(array $input): array
    {
        $date = (string) ($input['date'] ?? date('Y-m-d'));
        $policy = is_array($input['policy'] ?? null) ? $input['policy'] : array();
        $shift = is_array($input['shift'] ?? null) ? $input['shift'] : array();
        $calendar = (string) ($input['calendar_status'] ?? 'working_day');
        $opt = self::options($policy);
        $fullFixed = max(2, (int) ($input['full_minutes'] ?? $policy['minimum_full_day_minutes'] ?? 480));
        $halfFixed = max(1, (int) ($input['half_minutes'] ?? $policy['minimum_half_day_minutes'] ?? 240));
        $paidAllowance = max(0, (int) ($policy['paid_break_minutes'] ?? 0));
        $th = self::thresholds($date, $policy, $shift, $fullFixed, $halfFixed);

        $events = array();
        $id = 1;
        foreach ((array) ($input['sessions'] ?? array()) as $pair) {
            $in = trim((string) ($pair['in'] ?? ''));
            $out = trim((string) ($pair['out'] ?? ''));
            if ($in === '') {
                continue;
            }
            $events[] = array('id' => $id++, 'event_at' => $in, 'attendance_date' => $date, 'explicit' => 'check_in', 'source' => 'simulated');
            if ($out !== '') {
                $events[] = array('id' => $id++, 'event_at' => $out, 'attendance_date' => $date, 'explicit' => 'check_out', 'source' => 'simulated');
            }
        }
        $interpreted = (new AttendanceSessionInterpreter())->interpret($events, array(
            'repeat_seconds' => max(0, (int) ($policy['repeat_punch_seconds'] ?? 60)),
            'max_shift_hours' => $opt['max_session_hours'],
            'full_day_minutes' => $th['full'],
            'half_day_minutes' => $th['half'],
            'paid_break_minutes' => $paidAllowance,
        ));
        $completed = array();
        $open = false;
        $exceptions = array();
        foreach ($interpreted['sessions'] as $session) {
            if ((string) ($session['out'] ?? '') === '') {
                $open = true;
                continue;
            }
            if (empty($session['exception'])) {
                $completed[] = $session;
            } else {
                $exceptions[] = (string) $session['exception'];
            }
        }
        $day = array();
        foreach ($interpreted['by_date'] as $row) {
            $day = $row;
            break;
        }
        foreach ((array) ($day['exceptions'] ?? array()) as $code) {
            $exceptions[] = (string) $code;
        }
        if (!$opt['allow_multiple_sessions'] && count($completed) > 1) {
            $exceptions[] = 'multiple_sessions_not_allowed';
        }

        $net = (int) ($day['net_minutes'] ?? 0);
        $gaps = (int) ($day['break_minutes'] ?? 0);
        $paidApplied = (int) ($day['paid_break_minutes'] ?? 0);
        $first = (string) ($day['first_in'] ?? '');
        $last = (string) ($day['last_out'] ?? '');
        $gross = (int) ($day['gross_minutes'] ?? 0);

        // Break handling: one deduction only. Recorded gaps are already outside net time.
        $scheduledDeducted = self::scheduledBreakDeduction($gaps, count($completed), $net, $shift, $policy);
        $net -= $scheduledDeducted;
        $qualifying = $net + $paidApplied;

        $warnings = array();
        $labels = array(
            'missing_check_out' => 'A check-out is missing. The day stays in review; no check-out is invented.',
            'missing_check_in' => 'A check-out has no matching check-in.',
            'overlapping_check_in' => 'A check-in overlaps an open session.',
            'shift_window_exceeded' => 'A session ran longer than the maximum session length.',
            'multiple_sessions_not_allowed' => 'This policy does not allow more than one working session.',
            'overlapping_intervals_merged' => 'Overlapping sessions were merged and counted once.',
            'policy_inconsistent' => 'Policy thresholds are inconsistent.',
        );
        foreach (array_unique($exceptions) as $code) {
            $warnings[] = $labels[$code] ?? ucfirst(str_replace('_', ' ', $code));
        }
        if ($open && !in_array('missing_check_out', $exceptions, true)) {
            $warnings[] = $labels['missing_check_out'];
        }

        $blocking = $open || array_diff(array_unique($exceptions), array('overlapping_intervals_merged')) !== array();
        $dayComplete = !empty($completed) && !$open;
        $firstIn = $first !== '' ? $first : null;
        $lastOut = $last !== '' ? $last : null;
        $punct = self::punctuality($date, $firstIn, $lastOut, $shift, $policy, $qualifying, $th['full'], $dayComplete);

        $status = 'missed_punch';
        $reason = 'review';
        if (empty($events)) {
            if (in_array($calendar, array('holiday', 'week_off'), true)) {
                $status = $calendar;
                $reason = 'calendar';
            } else {
                $status = !empty($policy['auto_mark_absent']) || !array_key_exists('auto_mark_absent', $policy) ? 'absent' : 'missed_punch';
                $reason = 'no_punch';
                if ($status === 'missed_punch') {
                    $warnings[] = 'No punches were recorded. The policy leaves the day in review.';
                }
            }
        } elseif ($blocking || !$dayComplete) {
            $status = 'missed_punch';
            $reason = 'review';
        } elseif (in_array($calendar, array('holiday', 'week_off'), true)) {
            $status = $calendar;
            $reason = 'calendar_worked';
        } else {
            $class = self::classify($qualifying, $th['full'], $th['half'], $punct['late'], $policy);
            if ($class === 'review') {
                $status = 'missed_punch';
                $reason = 'below_half_day_review';
                $warnings[] = 'Worked time is below the half-day minimum. The policy sends this day for review.';
            } else {
                $status = $class;
                $reason = 'rules_applied';
            }
        }

        return array(
            'attendance_date' => $date,
            'status' => $status,
            'rule_reason' => $reason,
            'first_in' => $first,
            'last_out' => $last,
            'session_count' => count($completed),
            'gross_minutes' => $gross,
            'net_minutes' => max(0, $net),
            'break_minutes' => $gaps,
            'paid_break_minutes' => $paidApplied,
            'unpaid_break_minutes' => max(0, $gaps - $paidApplied),
            'scheduled_break_deducted' => $scheduledDeducted,
            'qualifying_minutes' => max(0, $qualifying),
            'full_day_minutes' => $th['full'],
            'half_day_minutes' => $th['half'],
            'configured_full_day_minutes' => $th['configured_full'],
            'threshold_basis' => $th['basis'],
            'threshold_capped' => $th['capped'],
            'scheduled_minutes' => $th['scheduled_minutes'],
            'late_minutes' => $punct['late'],
            'early_exit_minutes' => $punct['early'],
            'shortfall_minutes' => $punct['shortfall'],
            'exceptions' => array_values(array_unique($exceptions)),
            'warnings' => array_values(array_unique($warnings)),
            'open' => $open,
        );
    }
}
