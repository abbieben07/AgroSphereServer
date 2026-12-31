<?php

namespace App\Policies;

use App\Models\Farm;
use App\Models\User;

class FarmPolicy
{
    public function viewAny(User $user): bool
    {
        $user->loadMissing("organizations");

        return ! $user->isSuspended() && $user->email_verified_at && $user->phone_verified_at && $user->farmer_type;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function view(User $user, Farm $farm): bool
    {
        return $this->viewAny($user) && ($this->update($user, $farm) || $farm->users()->whereKey($user->id)->exists());
    }

    public function update(User $user, Farm $farm): bool
    {
        return $this->viewAny($user) && ($farm->user_id === $user->id
            || ($farm->organization_id && $user->organizations->contains($farm->organization_id)));
    }
}
