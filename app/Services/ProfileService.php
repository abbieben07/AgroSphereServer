<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;

class ProfileService extends Service
{
    public function updateProfile(Fluent $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user            = $this->user;
            $user->firstname = $data->firstname;
            $user->lastname  = $data->lastname;

            if ($user->phone !== $data->phone) {
                $user->phone             = $data->phone;
                $user->phone_verified_at = null;
            }

            $user->save();
            $addresses = app(AddressService::class);

            if ($data->address !== null) {
                $addresses->save($user, $data->address);
            }

            if ($data->organization !== null) {
                $organization = $user->organizations()->whereKey($data->organization["id"])->lockForUpdate()->firstOrFail();
                $addresses->save($organization, $data->organization["address"]);
            }

            return $user;
        });
    }
}
