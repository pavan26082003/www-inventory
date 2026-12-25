<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

/**
 * Turns verified punches into working sessions.
 * A neutral punch opens a session when none is open and closes it when one is.
 * An explicit check_in or check_out keeps that meaning.
 */
final class AttendanceSessionInterpreter
{
    /**
     * @param array<int,array<string,mixed>> $events
     * @param array<string,mixed> $policy
     * @return array<string,mixed>
     */
    public function interpret(array $events, array $policy): array
    {
        $repeat = max(0, (int) ($policy['repeat_seconds'] ?? 60));
        $maxShift = max(1, (int) ($policy['max_shift_hours'] ?? 16)) * 3600;
        $full = max(1, (int) ($policy['full_day_minutes'] ?? 480));
        $half = max(0, (int) ($policy['half_day_minutes'] ?? 240));
        $paid = max(0, (int) ($policy['paid_break_minutes'] ?? 0));
        $policyOk = $half < $full;

        usort($events, function ($a, $b) {
            $cmp = strcmp((string) ($a['event_at'] ?? ''), (string) ($b['event_at'] ?? ''));
            if ($cmp !== 0) {
                return $cmp;
            }
            return ((int) ($a['id'] ?? 0)) <=> ((int) ($b['id'] ?? 0));
        });

        $open = null;
        $lastChangeAt = 0;
        $sessions = array();
        $assigned = array();
        foreach ($events as $event) {
            $id = (int) ($event['id'] ?? 0);
            $at = strtotime((string) ($event['event_at'] ?? ''));
            if ($id <= 0 || $at === false) {
                continue;
            }
            $eventDate = (string) ($event['attendance_date'] ?? substr((string) $event['event_at'], 0, 10));
            $explicit = strtolower(trim((string) ($event['explicit'] ?? '')));
            if (!in_array($explicit, array('check_in', 'check_out'), true)) {
                $explicit = '';
            }
            if ($open && ($at - strtotime((string) $open['in'])) > $maxShift) {
                $open['exception'] = 'shift_window_exceeded';
                $sessions[] = $open;
                $open = null;
            }
            if ($lastChangeAt > 0 && ($at - $lastChangeAt) >= 0 && ($at - $lastChangeAt) < max(1, $repeat)) {
                $assigned[$id] = array('direction' => 'repeated', 'attendance_date' => $open ? (string) $open['date'] : $eventDate, 'exception' => 'repeated_scan');
                continue;
            }
            if ($explicit === 'check_in') {
                if ($open) {
                    $assigned[$id] = array('direction' => 'check_in', 'attendance_date' => (string) $open['date'], 'exception' => 'overlapping_check_in');
                    continue;
                }
                $open = $this->start($id, (string) $event['event_at'], $eventDate);
                $assigned[$id] = array('direction' => 'check_in', 'attendance_date' => (string) $open['date'], 'exception' => '');
                $lastChangeAt = $at;
                continue;
            }
            if ($explicit === 'check_out') {
                if (!$open) {
                    $assigned[$id] = array('direction' => 'check_out', 'attendance_date' => $eventDate, 'exception' => 'missing_check_in');
                    continue;
                }
                $open['out'] = (string) $event['event_at'];
                $open['out_id'] = $id;
                $open['minutes'] = max(0, (int) floor(($at - strtotime((string) $open['in'])) / 60));
                $sessions[] = $open;
                $assigned[$id] = array('direction' => 'check_out', 'attendance_date' => (string) $open['date'], 'exception' => '');
                $open = null;
                $lastChangeAt = $at;
                continue;
            }
            if ($open) {
                $open['out'] = (string) $event['event_at'];
                $open['out_id'] = $id;
                $open['minutes'] = max(0, (int) floor(($at - strtotime((string) $open['in'])) / 60));
                $sessions[] = $open;
                $assigned[$id] = array('direction' => 'check_out', 'attendance_date' => (string) $open['date'], 'exception' => '');
                $open = null;
                $lastChangeAt = $at;
                continue;
            }
            $open = $this->start($id, (string) $event['event_at'], $eventDate);
            $assigned[$id] = array('direction' => 'check_in', 'attendance_date' => (string) $open['date'], 'exception' => '');
            $lastChangeAt = $at;
        }
        if ($open) {
            $open['exception'] = 'missing_check_out';
            $sessions[] = $open;
        }

        $byDate = array();
        foreach ($sessions as $session) {
            $date = (string) $session['date'];
            if (!isset($byDate[$date])) {
                $byDate[$date] = array('sessions' => array(), 'exceptions' => array());
            }
            $byDate[$date]['sessions'][] = $session;
            if (!empty($session['exception'])) {
                $byDate[$date]['exceptions'][] = (string) $session['exception'];
            }
        }
        foreach ($assigned as $row) {
            if (!empty($row['exception']) && $row['exception'] !== 'repeated_scan') {
                $date = (string) $row['attendance_date'];
                if (!isset($byDate[$date])) {
                    $byDate[$date] = array('sessions' => array(), 'exceptions' => array());
                }
                $byDate[$date]['exceptions'][] = (string) $row['exception'];
            }
        }
        foreach ($byDate as $date => $bucket) {
            $byDate[$date] = $this->summarize($date, $bucket['sessions'], $bucket['exceptions'], $full, $half, $paid, $policyOk);
        }

        return array(
            'assigned' => $assigned,
            'sessions' => $sessions,
            'by_date' => $byDate,
            'policy_consistent' => $policyOk,
        );
    }

    /** @return array<string,mixed> */
    private function start(int $id, string $eventAt, string $eventDate): array
    {
        return array(
            'in' => $eventAt,
            'in_id' => $id,
            'out' => '',
            'out_id' => 0,
            'minutes' => 0,
            'date' => $eventDate,
            'exception' => '',
        );
    }

    /**
     * @param array<int,array<string,mixed>> $sessions
     * @param array<int,string> $exceptions
     * @return array<string,mixed>
     */
    private function summarize(string $date, array $sessions, array $exceptions, int $full, int $half, int $paid, bool $policyOk): array
    {
        $completed = array();
        $open = false;
        foreach ($sessions as $session) {
            if ((string) ($session['out'] ?? '') !== '') {
                $completed[] = $session;
            } else {
                $open = true;
            }
        }
        $first = '';
        $last = '';
        foreach ($sessions as $session) {
            if ($first === '' || strcmp((string) $session['in'], $first) < 0) {
                $first = (string) $session['in'];
            }
        }
        foreach ($completed as $session) {
            if ($last === '' || strcmp((string) $session['out'], $last) > 0) {
                $last = (string) $session['out'];
            }
        }
        // Union overlapping completed intervals so hybrid device+self ranges are not double-counted.
        $unionIntervals = array();
        foreach ($completed as $session) {
            $unionIntervals[] = array(
                'in' => (string) $session['in'],
                'out' => (string) $session['out'],
                'source' => (string) ($session['source'] ?? 'session'),
                'authorized' => empty($session['exception']),
            );
        }
        $union = AttendanceIntervalUnion::reconcile($unionIntervals, $paid);
        $net = (int) ($union['net_minutes'] ?? 0);
        $break = (int) ($union['break_minutes'] ?? 0);
        $gross = 0;
        if ($first !== '' && $last !== '') {
            $gross = max(0, (int) floor((strtotime($last) - strtotime($first)) / 60));
        }
        $paidApplied = (int) ($union['paid_break_minutes'] ?? 0);
        $qualifying = (int) ($union['qualifying_minutes'] ?? ($net + $paidApplied));
        if (!empty($union['overlap_count'])) {
            $exceptions[] = 'overlapping_intervals_merged';
        }
        if (!$policyOk) {
            $exceptions[] = 'policy_inconsistent';
        }
        $exception = $open || !$policyOk || $exceptions !== array();
        $status = 'missed_punch';
        if (!$exception && $last !== '') {
            if ($qualifying >= $full) {
                $status = 'present';
            } elseif ($qualifying >= $half) {
                $status = 'half_day';
            } else {
                $status = 'absent';
            }
        }
        return array(
            'attendance_date' => $date,
            'first_in' => $first,
            'last_out' => $last,
            'gross_minutes' => $gross,
            'net_minutes' => $net,
            'break_minutes' => $break,
            'paid_break_minutes' => $paidApplied,
            'qualifying_minutes' => $qualifying,
            'open' => $open,
            'exception' => $exception,
            'exceptions' => array_values(array_unique($exceptions)),
            'status' => $status,
            'sessions' => $sessions,
            'full_day_minutes' => $full,
            'half_day_minutes' => $half,
        );
    }
}
