<?php

namespace App\Services;

use App\Models\State;
use Illuminate\Support\Collection;

class AreaService extends Service
{
    public function group(State $state): Collection
    {
        abort_unless($state->enabled, 404);

        return $state->areas()->where("enabled", true)->orderBy("label")->get(["id", "label"]);
    }
}
