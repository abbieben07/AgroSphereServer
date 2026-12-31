<?php

namespace Database\Seeders;

use App\Models\Cultivation;
use Illuminate\Database\Seeder;

class CultivationSeeder extends Seeder
{
    public function run(): void
    {
        Cultivation::factory()->createMany(40);
    }
}
