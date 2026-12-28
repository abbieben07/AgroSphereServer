<?php

namespace App\Faker;

use Faker\Provider\Base;

class GeoProvider extends Base
{
    /**
     * Generate a random closed WKT polygon around a center point.
     */
    public function polygon(?float $latitude = null, ?float $longitude = null, float $radius = 0.05, int $points = 120): string
    {
        $radius          = mt_rand(0.001 * 10000, $radius * 10000) / 10000;
        $centerLatitude  = $latitude ?? $this->generator->latitude();
        $centerLongitude = $longitude ?? $this->generator->longitude();
        $points          = rand(3, $points);

        $vertices  = [];
        $angleStep = 2 * M_PI / $points;

        for ($i = 0; $i < $points; $i++) {
            $angle       = $i * $angleStep;
            $jitter      = $radius * $this->generator->randomFloat(4, 0.6, 1);
            $vertices[]  = [
                $centerLongitude + ($jitter * cos($angle)),
                $centerLatitude + ($jitter * sin($angle)),
            ];
        }

        // Close the ring by repeating the first vertex.
        $vertices[] = $vertices[0];

        $ring = implode(", ", array_map(fn (array $vertex): string => "{$vertex[0]} {$vertex[1]}", $vertices));

        return "POLYGON(({$ring}))";
    }
}
