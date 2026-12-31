<?php

namespace Database\Factories;

use App\Models\Crop;
use App\Models\Cultivation;
use App\Models\Farm;
use App\Models\Plot;
use App\Models\Season;
use App\Models\Variety;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cultivation> */
class CultivationFactory extends Factory
{
    public function definition(): array
    {
        return [
            "plot_id" => Plot::whereHas("farm")->inRandomOrder()->value("id") ?? Plot::factory(),
            "farm_id" => fn (array $attributes): int|FarmFactory => $attributes["plot_id"]
                ? Plot::findOrFail($attributes["plot_id"])->farm_id
                : Farm::inRandomOrder()->value("id") ?? Farm::factory(),
            "variety_id" => Variety::whereHas("crop")->inRandomOrder()->value("id") ?? Variety::factory(),
            "crop_id"    => fn (array $attributes): int|CropFactory => $attributes["variety_id"]
                ? Variety::findOrFail($attributes["variety_id"])->crop_id
                : Crop::inRandomOrder()->value("id") ?? Crop::factory(),
            "season_id" => Season::inRandomOrder()->value("id") ?? Season::factory(),
            "status"    => "planned",
        ];
    }
}
