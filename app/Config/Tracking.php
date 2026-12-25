<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Tracking module configuration.
 *
 * This config is intentionally module-neutral. HRMS, Inventory, AMS,
 * Logistics, Project Management or any future ERP module can start a
 * tracking session by passing source_module + reference details.
 *
 * PHP 7.4 compatible.
 */
class Tracking extends BaseConfig
{
    /**
     * Keep true during the ERP bridge phase where module pages may pass
     * main_user_id/factor_user_id in the request. Once all tracking calls
     * are guaranteed to come from a normal authenticated ERP session, this
     * can be set false.
     */
    public bool $allowRequestUserBridge = true;

    /**
     * A module key is accepted when it matches ^[a-z][a-z0-9_]{0,59}$.
     * This list is no longer a gate. A new module does not need to be added here.
     *
     * @var string[]
     */
    public array $allowedSourceModules = array(
        'hrms',
        'inventory',
        'logistics',
        'ams',
        'asset_management',
        'project_management',
        'procurement',
        'finance',
        'workhive',
        'erp',
        'demo',
    );

    /**
     * A purpose is accepted when it matches ^[a-z][a-z0-9_]{0,79}$.
     * This list is no longer a gate.
     *
     * @var string[]
     */
    public array $allowedPurposes = array(
        'attendance',
        'field_work',
        'field_visit',
        'field_work_day',
        'dispatch_delivery',
        'delivery_trip',
        'service_visit',
        'maintenance_visit',
        'project_site_task',
        'work_session',
        'demo_tracking',
    );

    public int $defaultLocationIntervalSeconds = 30;
    public int $defaultHeartbeatIntervalSeconds = 60;
    public int $unreachableAfterMinutes = 5;
    public int $trackingInterruptedAfterMinutes = 15;

    public float $lowAccuracyThresholdMeters = 150.0;
    public float $maxReasonableSpeedKmph = 160.0;

    public int $maxBatchPoints = 500;
    public int $maxProofFileSizeMb = 8;

    /** @var string[] */
    public array $allowedProofExtensions = array('jpg', 'jpeg', 'png', 'webp', 'pdf');

    /** Relative to FCPATH. */
    public string $proofUploadDir = 'uploads/tracking';

    public string $defaultTimezone = 'Asia/Kolkata';

    public function acceptsSourceModule(string $value): bool
    {
        return (bool) preg_match('/^[a-z][a-z0-9_]{0,59}$/', strtolower(trim($value)));
    }

    public function acceptsPurpose(string $value): bool
    {
        return (bool) preg_match('/^[a-z][a-z0-9_]{0,79}$/', strtolower(trim($value)));
    }
}
