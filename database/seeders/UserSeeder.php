<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        self::user();

        User::factory()->count(20)->create();
    }

    public static function user()
    {
        $user = User::factory()->create([
            "email"    => "abbieben07@gmail.com",
            "password" => "password",
        ]);

        return $user;
    }
}
