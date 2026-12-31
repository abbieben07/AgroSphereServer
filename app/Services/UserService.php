<?php

namespace App\Services;

use App\Custom\Datatable;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Fluent;

class UserService
{
    public function datatable(Request $request): JsonResponse
    {
        $query = User::query()->select(["id", "firstname", "lastname", "email"])->withCount(["organizations", "farms"]);

        return Datatable::records($request, $query, ["firstname", "lastname", "email", "phone"], UserResource::class);
    }

    public function create(User &$user, Fluent $data): void
    {
        $user->password = $data->password;
        $this->update($user, $data);
    }

    public function update(User &$user, Fluent $data): void
    {
        $user->firstname = $data->firstname;
        $user->lastname  = $data->lastname;
        $user->email     = $data->email;
        $user->phone     = $data->phone;
        if ($user->isDirty("email")) {
            $user->email_verified_at = null;
        }
        if ($user->isDirty("phone")) {
            $user->phone_verified_at = null;
        }
        $user->save();
    }
}
