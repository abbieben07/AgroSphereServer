<?php

namespace App\Services;

use App\Models\Admin;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminService
{
    public function login(string $email, #[\SensitiveParameter] string $password): ?Admin
    {
        $admin = Admin::query()->whereNull("suspended_at")->where("email", strtolower($email))->first();

        return $admin && Hash::check($password, $admin->password) ? $admin : null;
    }

    public function recoverPassword(Fluent $data): void
    {
        Password::broker("admins")->sendResetLink(["email" => strtolower($data->email), "suspended_at" => null]);
    }

    public function resetPassword(#[\SensitiveParameter] Fluent $data): void
    {
        $status = Password::broker("admins")->reset($data->all() + ["suspended_at" => null], function (Admin $admin, string $password): void {
            $admin->password = $password;
            $admin->setRememberToken(Str::random(60));
            $admin->save();
            event(new PasswordReset($admin));
        });

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(["token" => "This reset link is invalid or has expired. Request a new link."]);
        }
    }
}
