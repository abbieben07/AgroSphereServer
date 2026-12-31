<?php

namespace Database\Factories;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Organization> */
class OrganizationFactory extends Factory
{
    public function configure(): static
    {
        return $this->afterCreating(function (Organization $organization): void {
            if ($organization->users()->doesntExist()) {
                $user = User::doesntHave("organizations")->inRandomOrder()->first() ?? User::factory()->create();
                $organization->users()->attach($user);
            }
        });
    }

    public function definition(): array
    {
        return [
            "title"   => fake()->company(),
            "cac"     => fake()->unique()->numerify("RC#######"),
            "email"   => fake()->unique()->safeEmail(),
            "phone"   => fake()->unique()->numerify("+23480########"),
            "website" => fake()->url(),
        ];
    }
}
