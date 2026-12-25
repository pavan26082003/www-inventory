<?php

declare(strict_types=1);

namespace App\Services\HRMS\Attendance;

/**
 * Self-attendance evidence rules.
 * Face recognition + GPS are mandatory for every self punch.
 * Live photos remain stored as evidence alongside the verified face match.
 */
final class SelfAttendanceEvidencePolicy
{
    public static function enabled($value): bool
    {
        return in_array($value, array(true, 1, '1', 'true'), true);
    }

    public static function resolve(array $config): array
    {
        $accuracy = $config['v2_maximum_accuracy_meters'] ?? 150;
        $accuracy = is_numeric($accuracy) ? (float) $accuracy : 150.0;
        if (!is_finite($accuracy) || $accuracy < 20 || $accuracy > 1000) {
            $accuracy = 150.0;
        }

        // Product rule: self check-in/out always needs recognized face + current location.
        // Profile evidence toggles no longer weaken these requirements.
        return array(
            'location_required' => true,
            'face_required' => true,
            'live_photo_required' => true,
            'check_in_photo_required' => true,
            'check_out_photo_required' => true,
            'maximum_accuracy_meters' => $accuracy,
            'camera_capture_only' => true,
            'evidence_enforcement' => self::enabled($config['v2_evidence_enabled'] ?? false),
        );
    }
}
