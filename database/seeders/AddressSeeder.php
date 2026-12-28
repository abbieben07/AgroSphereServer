<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Area;
use App\Models\User;
use Illuminate\Database\Seeder;

class AddressSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->where("email", "test@example.com")->doesntHave("address")->first();
        $area = Area::query()->where("enabled", true)->whereHas("state", fn ($query) => $query->where("enabled", true))->first();

        if ($user && $area) {
            Address::factory()->for($user, "addressable")->create(["area_id" => $area->id]);
        }
    }
}
