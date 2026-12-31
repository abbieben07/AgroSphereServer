<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\Area;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Address> */
class AddressFactory extends Factory
{
    public function definition(): array
    {
        $owner = Organization::doesntHave("address")->inRandomOrder()->first()
            ?? User::doesntHave("address")->inRandomOrder()->first();

        return [
            "addressable_type" => $owner?->getMorphClass() ?? User::class,
            "addressable_id"   => $owner?->id ?? User::factory(),
            "street"           => fake()->streetAddress(),
            "city"             => fake()->city(),
            "area_id"          => Area::inRandomOrder()->value("id") ?? Area::factory(),
        ];
    }
}
