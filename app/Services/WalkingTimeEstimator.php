<?php

namespace App\Services;

class WalkingTimeEstimator
{
    private const float WALKING_FACTOR = 1.3;

    private const float WALKING_METERS_PER_MINUTE = 80.0;

    private const float METERS_PER_LATITUDE_DEGREE = 111195.0;

    public function estimateWalkingMinutes(
        float $fromLatitude,
        float $fromLongitude,
        float $toLatitude,
        float $toLongitude,
    ): int {
        $latitudeMeters = ($toLatitude - $fromLatitude) * self::METERS_PER_LATITUDE_DEGREE;
        $longitudeMeters = ($toLongitude - $fromLongitude)
            * self::METERS_PER_LATITUDE_DEGREE
            * cos(deg2rad($fromLatitude));
        $straightLineMeters = sqrt($latitudeMeters ** 2 + $longitudeMeters ** 2);

        return $this->minutesForMeters($straightLineMeters * self::WALKING_FACTOR);
    }

    public function minutesForMeters(float $meters): int
    {
        return (int) ceil($meters / self::WALKING_METERS_PER_MINUTE);
    }

    public function metersForMinutes(int $minutes): float
    {
        return $minutes * self::WALKING_METERS_PER_MINUTE;
    }

    /**
     * Squared walking meters: the real route when it is known, otherwise the estimate.
     * Needs the walking_routes table joined to the query.
     *
     * @return array{sql: string, bindings: list<float>}
     */
    public function sqlWalkingMetersSquared(float $referenceLatitude, float $referenceLongitude): array
    {
        $latitudeDelta = '((listings.latitude - ?) * '.self::METERS_PER_LATITUDE_DEGREE.')';
        $longitudeDelta = '((listings.longitude - ?) * ? * '.self::METERS_PER_LATITUDE_DEGREE.')';
        $longitudeScale = cos(deg2rad($referenceLatitude));

        return [
            'sql' => "COALESCE(walking_routes.meters * walking_routes.meters, (({$latitudeDelta} * {$latitudeDelta}) + ({$longitudeDelta} * {$longitudeDelta})) * ".self::WALKING_FACTOR ** 2 .')',
            'bindings' => [
                $referenceLatitude,
                $referenceLatitude,
                $referenceLongitude,
                $longitudeScale,
                $referenceLongitude,
                $longitudeScale,
            ],
        ];
    }
}
