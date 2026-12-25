<?php

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSAttendanceModel;
use App\Models\HRMS\HRMSBaseModel;

/**
 * Retired temporary HRMS demo attendance generator.
 *
 * Kept as a disabled stub so leftover references cannot create demo punches.
 * Real attendance must come from the production Attendance Filter API only.
 * Does NOT call or modify the external Attendance API.
 * PHP 7.4.33 compatible.
 */
class AttendanceDemoService extends HRMSBaseModel
{
    /** @var HRMSAttendanceModel|null */
    private $attendance;

    public function __construct(?HRMSAttendanceModel $attendance = null)
    {
        parent::__construct();
        $this->attendance = $attendance;
    }

    /**
     * @return array<string,mixed>
     */
    public function backfillForDate($brandId, string $date): array
    {
        return $this->disabledResult();
    }

    /**
     * @return array<string,mixed>
     */
    public function backfillForDateRange($brandId, string $dateFrom, string $dateTo): array
    {
        return $this->disabledResult();
    }

    /**
     * @return array<string,mixed>
     */
    private function disabledResult(): array
    {
        return array(
            'success' => false,
            'disabled' => true,
            'message' => 'HRMS demo attendance generation has been removed. Use the production Attendance Filter API sync.',
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
        );
    }
}
