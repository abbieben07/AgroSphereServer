<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\Organization;
use App\Models\State;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class AddressService
{
    public function states(): Collection
    {
        return State::query()->where("enabled", true)
            ->whereHas("areas", fn (Builder $query) => $query->where("enabled", true))
            ->with(["areas" => fn (HasMany $query) => $query->where("enabled", true)->orderBy("label")->select("id", "label", "state_code")])
            ->orderBy("label")->get(["id", "code", "label"]);
    }

    /** @param array{street: string, city: string, area_id: string, state_id: string} $data */
    public function save(User|Organization|Farm $owner, array $data): void
    {
        $address           = $owner->address()->firstOrNew();
        $address->street   = $data["street"];
        $address->city     = $data["city"];
        $address->area_id  = $data["area_id"];
        $address->state_id = $data["state_id"];
        $owner->address()->save($address);
        $owner->setRelation("address", $address);
    }
}
