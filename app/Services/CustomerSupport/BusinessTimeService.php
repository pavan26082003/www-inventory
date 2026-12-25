<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\BusinessCalendarModel;

/**
 * Build 13 Business Time engine.
 *
 * Single place where working-hours arithmetic happens. Controllers, views and
 * the SLA engine must never compute business time themselves.
 *
 * A calendar definition is the array returned by
 * BusinessCalendarModel::getCalendarDefinition():
 *
 *     time_zone  string   PHP time zone identifier, owned by the calendar
 *     hours      array    cs_business_hours rows (multiple windows per day)
 *     holidays   array    cs_business_holidays rows
 *     closures   array    cs_business_closures rows
 *
 * When no calendar is supplied the service degrades to plain 24x7 elapsed
 * time, which is exactly the pre-Build-13 behaviour.
 *
 * All timestamps crossing the service boundary are 'Y-m-d H:i:s' strings in
 * the application/database time zone. Conversion into the calendar time zone
 * happens internally, so daylight saving is handled by DateTimeZone.
 *
 * PHP 7.4.33 compatible.
 */
class BusinessTimeService
{
    /** Safety bound so a misconfigured calendar can never loop forever. */
    const MAX_SCAN_DAYS = 730;

    /** @var BusinessCalendarModel */
    protected $calendarModel;

    /** @var array */
    protected $definitionCache = array();

    public function __construct()
    {
        $this->calendarModel = new BusinessCalendarModel();
    }

    /**
     * Load and cache a calendar definition by id.
     *
     * The cache lives for one request. Long-running callers that edit a
     * calendar mid-run can pass $refresh to drop the cached definition.
     *
     * @param int $calendarId
     * @param bool $refresh
     * @return array|null
     */
    public function getCalendar($calendarId, $refresh = false)
    {
        $calendarId = (int) $calendarId;

        if ($calendarId <= 0) {
            return null;
        }

        if (!$refresh && array_key_exists($calendarId, $this->definitionCache)) {
            return $this->definitionCache[$calendarId];
        }

        $definition = null;

        try {
            $definition = $this->calendarModel->getCalendarDefinition($calendarId);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support Business Calendar load error ['
                . $calendarId . ']: ' . $e->getMessage()
            );
        }

        $this->definitionCache[$calendarId] = $definition;

        return $definition;
    }

    /**
     * Deadline for a working-minutes target.
     *
     * @param string $start
     * @param int $workingMinutes
     * @param array|null $calendar
     * @return string 'Y-m-d H:i:s'
     */
    public function calculateDeadline($start, $workingMinutes, $calendar = null)
    {
        $workingMinutes = max(0, (int) $workingMinutes);
        $startDate = $this->toDateTime($start);

        if (!$this->isUsableCalendar($calendar)) {
            $plain = clone $startDate;
            $plain->modify('+' . $workingMinutes . ' minutes');

            return $plain->format('Y-m-d H:i:s');
        }

        $timeZone = $this->calendarTimeZone($calendar);
        $cursor = clone $startDate;
        $cursor->setTimezone($timeZone);

        $remaining = $workingMinutes * 60;

        if ($remaining === 0) {
            $next = $this->advanceToWorkingTime($cursor, $calendar, $timeZone);

            return $this->toAppString($next);
        }

        $guard = 0;

        while ($remaining > 0 && $guard < self::MAX_SCAN_DAYS) {
            $intervals = $this->workingIntervalsForDay($cursor, $calendar, $timeZone);

            foreach ($intervals as $interval) {
                if ($interval['end'] <= $cursor) {
                    continue;
                }

                $segmentStart = $interval['start'] > $cursor
                    ? clone $interval['start']
                    : clone $cursor;

                $available = $interval['end']->getTimestamp() - $segmentStart->getTimestamp();

                if ($available <= 0) {
                    continue;
                }

                if ($available >= $remaining) {
                    $deadline = clone $segmentStart;
                    $deadline->modify('+' . $remaining . ' seconds');

                    return $this->toAppString($deadline);
                }

                $remaining -= $available;
                $cursor = clone $interval['end'];
            }

            $cursor = $this->startOfNextDay($cursor, $timeZone);
            $guard++;
        }

        /*
         * Unreachable for a sane calendar. Falling back to elapsed time keeps
         * the SLA deterministic instead of leaving a null deadline.
         */
        $fallback = clone $startDate;
        $fallback->modify('+' . $workingMinutes . ' minutes');

        return $fallback->format('Y-m-d H:i:s');
    }

    /**
     * Working minutes consumed between two timestamps.
     *
     * @param string $from
     * @param string $to
     * @param array|null $calendar
     * @return int
     */
    public function calculateWorkingMinutes($from, $to, $calendar = null)
    {
        $fromDate = $this->toDateTime($from);
        $toDate = $this->toDateTime($to);

        if ($toDate <= $fromDate) {
            return 0;
        }

        if (!$this->isUsableCalendar($calendar)) {
            return (int) floor(
                ($toDate->getTimestamp() - $fromDate->getTimestamp()) / 60
            );
        }

        $timeZone = $this->calendarTimeZone($calendar);
        $cursor = clone $fromDate;
        $cursor->setTimezone($timeZone);
        $limit = clone $toDate;
        $limit->setTimezone($timeZone);

        $seconds = 0;
        $guard = 0;

        while ($cursor < $limit && $guard < self::MAX_SCAN_DAYS) {
            $intervals = $this->workingIntervalsForDay($cursor, $calendar, $timeZone);

            foreach ($intervals as $interval) {
                $segmentStart = $interval['start'] > $cursor
                    ? $interval['start']
                    : $cursor;
                $segmentEnd = $interval['end'] < $limit
                    ? $interval['end']
                    : $limit;

                if ($segmentEnd > $segmentStart) {
                    $seconds += $segmentEnd->getTimestamp() - $segmentStart->getTimestamp();
                }
            }

            $cursor = $this->startOfNextDay($cursor, $timeZone);
            $guard++;
        }

        return (int) floor($seconds / 60);
    }

    /**
     * Is the given moment inside a working window?
     *
     * @param string $dateTime
     * @param array|null $calendar
     * @return bool
     */
    public function isWorkingTime($dateTime, $calendar = null)
    {
        if (!$this->isUsableCalendar($calendar)) {
            return true;
        }

        $timeZone = $this->calendarTimeZone($calendar);
        $moment = $this->toDateTime($dateTime);
        $moment->setTimezone($timeZone);

        foreach ($this->workingIntervalsForDay($moment, $calendar, $timeZone) as $interval) {
            if ($moment >= $interval['start'] && $moment < $interval['end']) {
                return true;
            }
        }

        return false;
    }

    /**
     * Next working moment at or after the given time.
     *
     * @param string $dateTime
     * @param array|null $calendar
     * @return string 'Y-m-d H:i:s'
     */
    public function nextWorkingTime($dateTime, $calendar = null)
    {
        $moment = $this->toDateTime($dateTime);

        if (!$this->isUsableCalendar($calendar)) {
            return $moment->format('Y-m-d H:i:s');
        }

        $timeZone = $this->calendarTimeZone($calendar);
        $moment->setTimezone($timeZone);

        return $this->toAppString(
            $this->advanceToWorkingTime($moment, $calendar, $timeZone)
        );
    }

    /**
     * Push a deadline out by an already-measured pause duration.
     *
     * @param string $deadline
     * @param int $pauseWorkingMinutes
     * @param array|null $calendar
     * @return string 'Y-m-d H:i:s'
     */
    public function extendDeadlineByPause($deadline, $pauseWorkingMinutes, $calendar = null)
    {
        $pauseWorkingMinutes = max(0, (int) $pauseWorkingMinutes);

        if ($pauseWorkingMinutes === 0) {
            return $this->toDateTime($deadline)->format('Y-m-d H:i:s');
        }

        return $this->calculateDeadline($deadline, $pauseWorkingMinutes, $calendar);
    }

    /**
     * Human readable calendar label for the SLA card.
     *
     * @param array|null $calendar
     * @return string
     */
    public function describeCalendar($calendar)
    {
        if (!is_array($calendar) || empty($calendar['name'])) {
            return '24x7';
        }

        return (string) $calendar['name']
            . ' (' . (isset($calendar['time_zone']) ? $calendar['time_zone'] : 'UTC') . ')';
    }

    /* ------------------------------------------------------------------
     | Internals
     |------------------------------------------------------------------ */

    protected function isUsableCalendar($calendar)
    {
        if (!is_array($calendar) || empty($calendar['hours'])) {
            return false;
        }

        foreach ($calendar['hours'] as $row) {
            if (!empty($row['is_working'])) {
                return true;
            }
        }

        return false;
    }

    protected function calendarTimeZone($calendar)
    {
        $identifier = isset($calendar['time_zone'])
            ? trim((string) $calendar['time_zone'])
            : '';

        if ($identifier === '') {
            $identifier = 'UTC';
        }

        try {
            return new \DateTimeZone($identifier);
        } catch (\Throwable $e) {
            return new \DateTimeZone('UTC');
        }
    }

    protected function toDateTime($value)
    {
        if ($value instanceof \DateTime) {
            return clone $value;
        }

        $value = trim((string) $value);

        if ($value === '') {
            return new \DateTime('now');
        }

        try {
            return new \DateTime($value);
        } catch (\Throwable $e) {
            return new \DateTime('now');
        }
    }

    protected function toAppString(\DateTime $moment)
    {
        $copy = clone $moment;
        $copy->setTimezone(new \DateTimeZone(date_default_timezone_get()));

        return $copy->format('Y-m-d H:i:s');
    }

    protected function startOfNextDay(\DateTime $moment, \DateTimeZone $timeZone)
    {
        $next = new \DateTime($moment->format('Y-m-d') . ' 00:00:00', $timeZone);
        $next->modify('+1 day');

        return $next;
    }

    protected function advanceToWorkingTime(\DateTime $moment, $calendar, \DateTimeZone $timeZone)
    {
        $cursor = clone $moment;
        $guard = 0;

        while ($guard < self::MAX_SCAN_DAYS) {
            foreach ($this->workingIntervalsForDay($cursor, $calendar, $timeZone) as $interval) {
                if ($cursor >= $interval['start'] && $cursor < $interval['end']) {
                    return $cursor;
                }

                if ($interval['start'] > $cursor) {
                    return clone $interval['start'];
                }
            }

            $cursor = $this->startOfNextDay($cursor, $timeZone);
            $guard++;
        }

        return clone $moment;
    }

    /**
     * Working intervals for the calendar day containing $moment, with holiday
     * and closure time removed. Returned intervals are ordered and disjoint.
     *
     * @return array list of array('start' => DateTime, 'end' => DateTime)
     */
    protected function workingIntervalsForDay(\DateTime $moment, $calendar, \DateTimeZone $timeZone)
    {
        $dayKey = $moment->format('Y-m-d');
        $dayOfWeek = (int) $moment->format('w');

        $intervals = array();

        foreach ($calendar['hours'] as $row) {
            if ((int) $row['day_of_week'] !== $dayOfWeek || empty($row['is_working'])) {
                continue;
            }

            $start = $this->dayTime($dayKey, $row['start_time'], $timeZone);
            $end = $this->dayTime($dayKey, $row['end_time'], $timeZone);

            if ($end <= $start) {
                continue;
            }

            $intervals[] = array('start' => $start, 'end' => $end);
        }

        if (empty($intervals)) {
            return array();
        }

        $blocks = $this->nonWorkingBlocksForDay($dayKey, $calendar, $timeZone);

        foreach ($blocks as $block) {
            $intervals = $this->subtractBlock($intervals, $block);

            if (empty($intervals)) {
                return array();
            }
        }

        usort($intervals, function ($left, $right) {
            if ($left['start'] == $right['start']) {
                return 0;
            }

            return $left['start'] < $right['start'] ? -1 : 1;
        });

        return $intervals;
    }

    /**
     * Holiday and closure blocks that overlap one calendar day.
     */
    protected function nonWorkingBlocksForDay($dayKey, $calendar, \DateTimeZone $timeZone)
    {
        $blocks = array();

        if (!empty($calendar['holidays'])) {
            foreach ($calendar['holidays'] as $holiday) {
                if ((string) $holiday['holiday_date'] !== $dayKey) {
                    continue;
                }

                if (
                    !empty($holiday['is_full_day'])
                    || empty($holiday['start_time'])
                    || empty($holiday['end_time'])
                ) {
                    $blocks[] = array(
                        'start' => $this->dayTime($dayKey, '00:00:00', $timeZone),
                        'end' => $this->dayTime($dayKey, '00:00:00', $timeZone)->modify('+1 day')
                    );

                    continue;
                }

                $blocks[] = array(
                    'start' => $this->dayTime($dayKey, $holiday['start_time'], $timeZone),
                    'end' => $this->dayTime($dayKey, $holiday['end_time'], $timeZone)
                );
            }
        }

        if (!empty($calendar['closures'])) {
            foreach ($calendar['closures'] as $closure) {
                if (
                    isset($closure['status'])
                    && (string) $closure['status'] !== 'Active'
                ) {
                    continue;
                }

                $start = $this->calendarDateTime($closure['starts_at'], $timeZone);
                $end = $this->calendarDateTime($closure['ends_at'], $timeZone);

                if (!$start || !$end || $end <= $start) {
                    continue;
                }

                $dayStart = $this->dayTime($dayKey, '00:00:00', $timeZone);
                $dayEnd = $this->dayTime($dayKey, '00:00:00', $timeZone)->modify('+1 day');

                if ($end <= $dayStart || $start >= $dayEnd) {
                    continue;
                }

                $blocks[] = array('start' => $start, 'end' => $end);
            }
        }

        return $blocks;
    }

    /**
     * Remove one non-working block from a set of intervals.
     */
    protected function subtractBlock(array $intervals, array $block)
    {
        $result = array();

        foreach ($intervals as $interval) {
            if ($block['end'] <= $interval['start'] || $block['start'] >= $interval['end']) {
                $result[] = $interval;

                continue;
            }

            if ($block['start'] > $interval['start']) {
                $result[] = array(
                    'start' => $interval['start'],
                    'end' => clone $block['start']
                );
            }

            if ($block['end'] < $interval['end']) {
                $result[] = array(
                    'start' => clone $block['end'],
                    'end' => $interval['end']
                );
            }
        }

        return $result;
    }

    protected function dayTime($dayKey, $time, \DateTimeZone $timeZone)
    {
        $time = trim((string) $time);

        if ($time === '') {
            $time = '00:00:00';
        }

        if (strlen($time) === 5) {
            $time .= ':00';
        }

        try {
            return new \DateTime($dayKey . ' ' . $time, $timeZone);
        } catch (\Throwable $e) {
            return new \DateTime($dayKey . ' 00:00:00', $timeZone);
        }
    }

    protected function calendarDateTime($value, \DateTimeZone $timeZone)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        try {
            return new \DateTime($value, $timeZone);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
