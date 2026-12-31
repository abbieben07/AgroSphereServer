<?php

namespace Database\Seeders;

use App\Enums\Admin\Role;
use App\Models\Admin;
use Illuminate\Database\Seeder;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment("local", "testing")) {
            $email = "abbieben07@gmail.com";

            if (Admin::query()->where("email", $email)->doesntExist()) {
                Admin::factory()->create([
                    "email"     => $email,
                    "firstname" => "Abbie",
                    "lastname"  => "Ben",
                    "role"      => Role::ADMIN,
                    "password"  => "password",
                ]);
            }

            return;
        }

        $admin            = new Admin;
        $admin->role      = Role::ADMIN;
        $admin->firstname = text("First name", required: true);
        $admin->lastname  = text("Last name", required: true);
        $admin->email     = strtolower(text("Admin email", required: true, validate: ["email" => "email|unique:admins,email"]));
        $admin->password  = password("Admin password", required: true, validate: ["password" => "min:12"]);
        $admin->save();
    }
}
