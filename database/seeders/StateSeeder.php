<?php

namespace Database\Seeders;

use App\Models\State;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class StateSeeder extends Seeder
{
    public function run(): void
    {
        $records = File::json(resource_path("json/areas.json"), JSON_THROW_ON_ERROR);

        foreach ($records as $title => $areas) {
            $state = State::firstOrCreate(["title" => $title]);

            foreach ($areas as $area) {
                $area = trim($area);
                $state->areas()->firstOrCreate(["title" => $area]);
            }
        }

        // State::factory()->create();
    }
}
