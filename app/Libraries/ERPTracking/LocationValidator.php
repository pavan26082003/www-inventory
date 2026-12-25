<?php

declare(strict_types=1);

namespace App\Libraries\ERPTracking;

use Config\Tracking;

class LocationValidator
{
    protected Tracking $config;
    protected DistanceCalculator $distance;

    public function __construct(?Tracking $config = null)
    {
        $this->config = $config ?: new Tracking();
        $this->distance = new DistanceCalculator();
    }

    public function validate(array $point, array $previousPoint = array()): array
    {
        $errors = array();
        $warnings = array();
        $status = 'valid';

        $lat = isset($point['latitude']) ? (float) $point['latitude'] : 0.0;
        $lng = isset($point['longitude']) ? (float) $point['longitude'] : 0.0;
        $accuracy = isset($point['accuracy_meters']) ? (float) $point['accuracy_meters'] : null;

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180 || ($lat == 0.0 && $lng == 0.0)) {
            $errors[] = 'Invalid latitude/longitude.';
            $status = 'invalid';
        }

        if ($accuracy !== null && $accuracy > $this->config->lowAccuracyThresholdMeters) {
            $warnings[] = 'Low GPS accuracy.';
            if ($status === 'valid') {
                $status = 'low_accuracy';
            }
        }

        if (!empty($point['is_mock_location'])) {
            $warnings[] = 'Mock location flag was reported by client.';
            if ($status === 'valid') {
                $status = 'mock_reported';
            }
        }

        if (!empty($previousPoint['latitude']) && !empty($previousPoint['longitude']) && !empty($previousPoint['captured_at_device']) && !empty($point['captured_at_device'])) {
            $distanceMeters = $this->distance->meters((float) $previousPoint['latitude'], (float) $previousPoint['longitude'], $lat, $lng);
            $seconds = max(1, strtotime((string) $point['captured_at_device']) - strtotime((string) $previousPoint['captured_at_device']));
            $speedKmph = ($distanceMeters / $seconds) * 3.6;

            if ($speedKmph > $this->config->maxReasonableSpeedKmph) {
                $warnings[] = 'Suspicious location jump.';
                if ($status === 'valid') {
                    $status = 'suspicious_jump';
                }
            }
        }

        return array(
            'ok' => empty($errors),
            'status' => $status,
            'errors' => $errors,
            'warnings' => $warnings,
        );
    }
}
