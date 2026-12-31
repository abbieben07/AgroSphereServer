<?php

namespace App\Services;

use App\Custom\Datatable;
use App\Http\Resources\Admin\AdminResource;
use App\Models\Admin;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Fluent;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminService
{
    public function datatable(Request $request): JsonResponse
    {
        $query = Admin::query()->select(["id", "firstname", "lastname", "role", "email", "suspended_at"]);

        return Datatable::records($request, $query, ["firstname", "lastname", "email", "role"], AdminResource::class);
    }

    public function create(Admin &$admin, Fluent $data): void
    {
        $admin->password = $data->password;
        $this->update($admin, $data);
    }

    public function update(Admin &$admin, Fluent $data): void
    {
        $admin->firstname = $data->firstname;
        $admin->lastname  = $data->lastname;
        $admin->email     = $data->email;
        $admin->role      = $data->role;
        $admin->save();
    }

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
