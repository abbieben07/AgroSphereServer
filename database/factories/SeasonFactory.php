<?php

namespace Database\Factories;

use App\Models\Season;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Season> */
class SeasonFactory extends Factory
{
    public function definition(): array
    {
        return [
            "name"      => "Wet season",
            "year"      => now()->year,
            "type"      => "wet",
            "starts_at" => now()->startOfYear()->addMonths(3),
            "ends_at"   => now()->startOfYear()->addMonths(10)->subDay(),
        ];
    }
}
