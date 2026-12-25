<?php

declare(strict_types=1);

namespace App\Libraries\ERPTracking;

class GeofenceService
{
    protected DistanceCalculator $distance;

    public function __construct()
    {
        $this->distance = new DistanceCalculator();
    }

    public function checkCircle(float $lat, float $lng, float $centerLat, float $centerLng, float $radiusMeters): array
    {
        $distanceMeters = $this->distance->meters($lat, $lng, $centerLat, $centerLng);

        return array(
            'inside' => $distanceMeters <= $radiusMeters,
            'distance_meters' => round($distanceMeters, 2),
            'radius_meters' => $radiusMeters,
        );
    }
}
