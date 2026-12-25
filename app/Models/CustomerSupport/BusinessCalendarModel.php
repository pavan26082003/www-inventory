<?php

namespace App\Models\CustomerSupport;

use App\Services\CustomerSupport\BrandContext;

/**
 * Build 13 Business Calendar persistence.
 *
 * Owns cs_business_calendars, cs_business_hours, cs_business_holidays and
 * cs_business_closures. No existing table is touched.
 *
 * PHP 7.4.33 compatible.
 */
class BusinessCalendarModel extends CustomerSupportBaseModel
{
    protected $table = 'cs_business_calendars';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    public function __construct()
    {
        parent::__construct();
    }

    protected function brandId()
    {
        return (int) BrandContext::current()->getBrandId();
    }

    public function isReady()
    {
        foreach (array(
            'cs_business_calendars',
            'cs_business_hours',
            'cs_business_holidays',
            'cs_business_closures'
        ) as $table) {
            if (!$this->db->tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Calendars visible in the current brand plus global calendars.
     */
    public function listCalendars($activeOnly = false)
    {
        if (!$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_business_calendars')
            ->where('deleted_at IS NULL', null, false)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd();

        if ($activeOnly) {
            $builder->where('status', 'Active');
        }

        return $builder
            ->orderBy('is_default', 'DESC')
            ->orderBy('name', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getCalendar($calendarId)
    {
        $calendarId = (int) $calendarId;

        if ($calendarId <= 0 || !$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_business_calendars')
            ->where('id', $calendarId)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function getDefaultCalendar()
    {
        if (!$this->isReady()) {
            return null;
        }

        $row = $this->db->table('cs_business_calendars')
            ->where('deleted_at IS NULL', null, false)
            ->where('status', 'Active')
            ->where('is_default', 1)
            ->groupStart()
            ->where('workspace_id', $this->brandId())
            ->orWhere('workspace_id IS NULL', null, false)
            ->groupEnd()
            ->orderBy('DESC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    public function saveCalendar(array $data, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 13 business calendar tables are not installed.'
            );
        }

        $calendarId = isset($data['id']) ? (int) $data['id'] : 0;
        $name = trim((string) (isset($data['name']) ? $data['name'] : ''));

        if ($name === '') {
            throw new \InvalidArgumentException('Calendar name is required.');
        }

        $timeZone = trim((string) (isset($data['time_zone']) ? $data['time_zone'] : ''));

        if ($timeZone === '' || !in_array($timeZone, \DateTimeZone::listIdentifiers(), true)) {
            throw new \InvalidArgumentException('A valid PHP time zone is required.');
        }

        $status = isset($data['status']) && (string) $data['status'] === 'Inactive'
            ? 'Inactive'
            : 'Active';

        $now = date('Y-m-d H:i:s');

        $payload = array(
            'name' => $name,
            'description' => isset($data['description'])
                ? trim((string) $data['description'])
                : null,
            'time_zone' => $timeZone,
            'status' => $status,
            'is_default' => !empty($data['is_default']) ? 1 : 0,
            'updated_by_id' => $actorId !== null ? (string) $actorId : null,
            'updated_at' => $now
        );

        if ($calendarId > 0) {
            $this->db->table('cs_business_calendars')
                ->where('id', $calendarId)
                ->where('deleted_at IS NULL', null, false)
                ->update($payload);
        } else {
            $payload['workspace_id'] = $this->requireWorkspaceId();
            $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
            $payload['created_at'] = $now;

            $this->db->table('cs_business_calendars')->insert($payload);
            $calendarId = (int) $this->db->insertID();
        }

        if ($calendarId > 0 && !empty($data['is_default'])) {
            $this->db->table('cs_business_calendars')
                ->where('id !=', $calendarId)
                ->where('deleted_at IS NULL', null, false)
                ->groupStart()
                ->where('workspace_id', $this->brandId())
                ->orWhere('workspace_id IS NULL', null, false)
                ->groupEnd()
                ->update(array('is_default' => 0, 'updated_at' => $now));
        }

        if ($calendarId > 0 && isset($data['hours']) && is_array($data['hours'])) {
            $this->replaceHours($calendarId, $data['hours']);
        }

        return $calendarId;
    }

    public function softDeleteCalendar($calendarId, $actorId = null)
    {
        $calendarId = (int) $calendarId;

        if ($calendarId <= 0 || !$this->isReady()) {
            return false;
        }

        return (bool) $this->db->table('cs_business_calendars')
            ->where('id', $calendarId)
            ->update(array(
                'deleted_at' => date('Y-m-d H:i:s'),
                'updated_by_id' => $actorId !== null ? (string) $actorId : null,
                'updated_at' => date('Y-m-d H:i:s')
            ));
    }

    /**
     * Weekly windows. Each entry accepts day_of_week, is_working, start_time,
     * end_time and an optional second window (start_time_2 / end_time_2).
     */
    public function replaceHours($calendarId, array $hours)
    {
        $calendarId = (int) $calendarId;

        if ($calendarId <= 0 || !$this->isReady()) {
            return false;
        }

        $this->db->table('cs_business_hours')
            ->where('calendar_id', $calendarId)
            ->delete();

        $now = date('Y-m-d H:i:s');
        $rows = array();

        foreach ($hours as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $day = isset($entry['day_of_week']) ? (int) $entry['day_of_week'] : -1;

            if ($day < 0 || $day > 6) {
                continue;
            }

            $isWorking = !empty($entry['is_working']) ? 1 : 0;
            $windows = array();

            if ($isWorking) {
                $windows[] = array(
                    isset($entry['start_time']) ? $entry['start_time'] : '09:00',
                    isset($entry['end_time']) ? $entry['end_time'] : '18:00'
                );

                if (
                    !empty($entry['start_time_2'])
                    && !empty($entry['end_time_2'])
                ) {
                    $windows[] = array($entry['start_time_2'], $entry['end_time_2']);
                }
            } else {
                $windows[] = array('09:00', '18:00');
            }

            $order = 1;

            foreach ($windows as $window) {
                $start = $this->normalizeTime($window[0], '09:00:00');
                $end = $this->normalizeTime($window[1], '18:00:00');

                if ($isWorking && $end <= $start) {
                    continue;
                }

                $rows[] = array(
                    'calendar_id' => $calendarId,
                    'day_of_week' => $day,
                    'is_working' => $isWorking,
                    'start_time' => $start,
                    'end_time' => $end,
                    'window_order' => $order,
                    'created_at' => $now,
                    'updated_at' => $now
                );

                $order++;
            }
        }

        if (empty($rows)) {
            return true;
        }

        return (bool) $this->db->table('cs_business_hours')->insertBatch($rows);
    }

    public function getHours($calendarId)
    {
        $calendarId = (int) $calendarId;

        if ($calendarId <= 0 || !$this->isReady()) {
            return array();
        }

        return $this->db->table('cs_business_hours')
            ->where('calendar_id', $calendarId)
            ->orderBy('day_of_week', 'ASC')
            ->orderBy('window_order', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getHolidays($calendarId, $fromDate = null)
    {
        $calendarId = (int) $calendarId;

        if ($calendarId <= 0 || !$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_business_holidays')
            ->where('calendar_id', $calendarId);

        if ($fromDate !== null) {
            $builder->where('holiday_date >=', (string) $fromDate);
        }

        return $builder
            ->orderBy('holiday_date', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function saveHoliday(array $data, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 13 business calendar tables are not installed.'
            );
        }

        $calendarId = isset($data['calendar_id']) ? (int) $data['calendar_id'] : 0;
        $date = trim((string) (isset($data['holiday_date']) ? $data['holiday_date'] : ''));
        $name = trim((string) (isset($data['name']) ? $data['name'] : ''));

        if ($calendarId <= 0) {
            throw new \InvalidArgumentException('A business calendar is required.');
        }

        if ($name === '') {
            throw new \InvalidArgumentException('Holiday name is required.');
        }

        $parsed = date_create($date);

        if (!$parsed) {
            throw new \InvalidArgumentException('A valid holiday date is required.');
        }

        $isFullDay = !empty($data['is_full_day']) ? 1 : 0;
        $now = date('Y-m-d H:i:s');

        $payload = array(
            'calendar_id' => $calendarId,
            'holiday_date' => $parsed->format('Y-m-d'),
            'name' => $name,
            'is_full_day' => $isFullDay,
            'start_time' => $isFullDay
                ? null
                : $this->normalizeTime(
                    isset($data['start_time']) ? $data['start_time'] : '',
                    '09:00:00'
                ),
            'end_time' => $isFullDay
                ? null
                : $this->normalizeTime(
                    isset($data['end_time']) ? $data['end_time'] : '',
                    '18:00:00'
                ),
            'updated_at' => $now
        );

        $existing = $this->db->table('cs_business_holidays')
            ->where('calendar_id', $calendarId)
            ->where('holiday_date', $payload['holiday_date'])
            ->get()
            ->getRowArray();

        if ($existing) {
            $this->db->table('cs_business_holidays')
                ->where('id', (int) $existing['id'])
                ->update($payload);

            return (int) $existing['id'];
        }

        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_business_holidays')->insert($payload);

        return (int) $this->db->insertID();
    }

    public function deleteHoliday($holidayId)
    {
        $holidayId = (int) $holidayId;

        if ($holidayId <= 0 || !$this->isReady()) {
            return false;
        }

        return (bool) $this->db->table('cs_business_holidays')
            ->where('id', $holidayId)
            ->delete();
    }

    public function getClosures($calendarId, $activeOnly = true)
    {
        $calendarId = (int) $calendarId;

        if ($calendarId <= 0 || !$this->isReady()) {
            return array();
        }

        $builder = $this->db->table('cs_business_closures')
            ->where('calendar_id', $calendarId);

        if ($activeOnly) {
            $builder->where('status', 'Active');
        }

        return $builder
            ->orderBy('starts_at', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function saveClosure(array $data, $actorId = null)
    {
        if (!$this->isReady()) {
            throw new \RuntimeException(
                'Build 13 business calendar tables are not installed.'
            );
        }

        $calendarId = isset($data['calendar_id']) ? (int) $data['calendar_id'] : 0;
        $name = trim((string) (isset($data['name']) ? $data['name'] : ''));
        $startsAt = date_create((string) (isset($data['starts_at']) ? $data['starts_at'] : ''));
        $endsAt = date_create((string) (isset($data['ends_at']) ? $data['ends_at'] : ''));

        if ($calendarId <= 0) {
            throw new \InvalidArgumentException('A business calendar is required.');
        }

        if ($name === '') {
            throw new \InvalidArgumentException('Closure name is required.');
        }

        if (!$startsAt || !$endsAt || $endsAt <= $startsAt) {
            throw new \InvalidArgumentException(
                'Closure start and end are required and the end must be later.'
            );
        }

        $now = date('Y-m-d H:i:s');
        $closureId = isset($data['id']) ? (int) $data['id'] : 0;

        $payload = array(
            'calendar_id' => $calendarId,
            'name' => $name,
            'starts_at' => $startsAt->format('Y-m-d H:i:s'),
            'ends_at' => $endsAt->format('Y-m-d H:i:s'),
            'status' => isset($data['status']) && (string) $data['status'] === 'Inactive'
                ? 'Inactive'
                : 'Active',
            'updated_at' => $now
        );

        if ($closureId > 0) {
            $this->db->table('cs_business_closures')
                ->where('id', $closureId)
                ->update($payload);

            return $closureId;
        }

        $payload['created_by_id'] = $actorId !== null ? (string) $actorId : null;
        $payload['created_at'] = $now;

        $this->db->table('cs_business_closures')->insert($payload);

        return (int) $this->db->insertID();
    }

    public function deleteClosure($closureId)
    {
        $closureId = (int) $closureId;

        if ($closureId <= 0 || !$this->isReady()) {
            return false;
        }

        return (bool) $this->db->table('cs_business_closures')
            ->where('id', $closureId)
            ->delete();
    }

    /**
     * Full calendar definition consumed by BusinessTimeService.
     */
    public function getCalendarDefinition($calendarId)
    {
        $calendar = $this->getCalendar($calendarId);

        if (!$calendar) {
            return null;
        }

        $calendar['hours'] = $this->getHours($calendar['id']);
        $calendar['holidays'] = $this->getHolidays($calendar['id']);
        $calendar['closures'] = $this->getClosures($calendar['id'], true);

        return $calendar;
    }

    protected function normalizeTime($value, $fallback)
    {
        $value = trim((string) $value);

        if ($value === '') {
            return $fallback;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', $value, $matches)) {
            $hours = min(23, max(0, (int) $matches[1]));
            $minutes = min(59, max(0, (int) $matches[2]));
            $seconds = isset($matches[3]) ? min(59, max(0, (int) $matches[3])) : 0;

            return sprintf('%02d:%02d:%02d', $hours, $minutes, $seconds);
        }

        return $fallback;
    }
}
