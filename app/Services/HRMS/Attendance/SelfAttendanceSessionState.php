<?php

declare(strict_types=1);
namespace App\Services\HRMS\Attendance;

/** Explicit self-service events, ordered by persisted ID (never device time). */
final class SelfAttendanceSessionState
{
    public static function analyze(array $events): array
    {
        $first = ''; $last = ''; $open = false; $count = 0; $previous = 0; $seconds = 0; $gaps = 0; $lastId = 0; $valid = true;
        $intervals = array(); $openAt = '';
        foreach ($events as $event) {
            $id = (int) ($event['id'] ?? 0);
            $at = (string) ($event['captured_at_server'] ?? '');
            $ts = strtotime($at);
            $action = (string) ($event['action'] ?? '');
            if (($event['proof_status'] ?? '') === 'rejected' || $ts === false || $id <= $lastId || $ts < $previous || !in_array($action, array('check_in','check_out'), true)
                || ($action === 'check_in' && $open) || ($action === 'check_out' && (!$open || $ts <= $previous))) {
                $valid = false; break;
            }
            if ($action === 'check_in') {
                if ($first === '') { $first = $at; }
                $open = true; $openAt = $at;
            } else {
                if ($last !== '') { $gaps += max(0, strtotime($openAt) - strtotime($last)); }
                $seconds += $ts - strtotime($openAt);
                $intervals[] = array('in' => $openAt, 'out' => $at);
                $last = $at; $count++; $open = false;
            }
            $lastId = $id; $previous = $ts;
        }
        return array('valid'=>$valid,'open'=>$open,'completed_sessions'=>$count,'last_event_id'=>$lastId,
            'first_in'=>$first,'last_out'=>$last,'open_at'=>$open ? $openAt : '', 'work_minutes'=>(int) floor($seconds/60),
            'break_minutes'=>(int) floor($gaps/60),'intervals'=>$intervals,
            'next_action'=>$valid ? ($open ? 'check_out' : 'check_in') : 'review');
    }

    public static function append(array $events, string $action, string $at, int $expected): array
    {
        $state = self::analyze($events);
        if (!$state['valid'] || $state['last_event_id'] !== $expected || $state['next_action'] !== $action) {
            throw new \RuntimeException('Attendance state changed or requires review. Refresh and try again.');
        }
        $events[] = array('id'=>$expected+1,'action'=>$action,'captured_at_server'=>$at);
        $next = self::analyze($events);
        if (!$next['valid']) { throw new \RuntimeException('Attendance times overlap or are invalid. Try again.'); }
        return $next;
    }
}
