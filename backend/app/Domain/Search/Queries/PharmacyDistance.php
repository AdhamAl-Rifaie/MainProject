<?php

namespace App\Domain\Search\Queries;

use Illuminate\Database\Eloquent\Builder;
use PDO;

class PharmacyDistance
{
    private const EARTH_RADIUS_KM = 6371.0088;

    public function select(Builder $query, string $table, float $latitude, float $longitude): void
    {
        $connection = $query->getModel()->getConnection();
        $latitudeColumn = "$table.latitude";
        $longitudeColumn = "$table.longitude";

        if ($connection->getDriverName() === 'sqlite') {
            // The bundled SQLite library does not expose SQL trigonometry.
            $connection->getReadPdo()->sqliteCreateFunction(
                'pharmacy_distance_km',
                self::distanceInKilometers(...),
                4,
                PDO::SQLITE_DETERMINISTIC,
            );
            $query->selectRaw(
                "pharmacy_distance_km(?, ?, $latitudeColumn, $longitudeColumn) as distance_km",
                [$latitude, $longitude],
            );

            return;
        }

        // Clamp the haversine to account for rounding at antipodes.
        $query->selectRaw(
            "CASE WHEN $latitudeColumn IS NOT NULL AND $longitudeColumn IS NOT NULL THEN
                2 * CAST(? AS DOUBLE PRECISION) * ASIN(SQRT(LEAST(1.0,
                    POWER(SIN(RADIANS($latitudeColumn - CAST(? AS DOUBLE PRECISION)) / 2), 2)
                    + COS(RADIANS(CAST(? AS DOUBLE PRECISION))) * COS(RADIANS($latitudeColumn))
                    * POWER(SIN(RADIANS($longitudeColumn - CAST(? AS DOUBLE PRECISION)) / 2), 2)
                )))
            END as distance_km",
            [self::EARTH_RADIUS_KM, $latitude, $latitude, $longitude],
        );
    }

    private static function distanceInKilometers(
        float $latitude,
        float $longitude,
        ?float $pharmacyLatitude,
        ?float $pharmacyLongitude,
    ): ?float {
        if ($pharmacyLatitude === null || $pharmacyLongitude === null) {
            return null;
        }

        $haversine = sin(deg2rad($pharmacyLatitude - $latitude) / 2) ** 2
            + cos(deg2rad($latitude)) * cos(deg2rad($pharmacyLatitude))
            * sin(deg2rad($pharmacyLongitude - $longitude) / 2) ** 2;

        return 2 * self::EARTH_RADIUS_KM * asin(sqrt(min(1.0, $haversine)));
    }
}
