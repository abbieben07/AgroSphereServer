<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\Organization;
use App\Models\User;

class AddressService
{
    /**
     * @param  array{street: string, city: string, area_id: string}  $data
     */
    public function save(User|Organization|Farm $owner, array $data): void
    {
        $address           = $owner->address()->firstOrNew();
        $address->street   = $data["street"];
        $address->city     = $data["city"];
        $address->area_id  = $data["area_id"];
        $owner->address()->save($address);
        $owner->setRelation("address", $address);
    }
}
