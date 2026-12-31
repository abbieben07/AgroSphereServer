<?php

namespace App\Services;

use App\Models\State;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class StateService extends Service
{
    public function select(): Builder
    {
        return State::query()->where("enabled", true)
            ->whereHas("areas", fn (Builder $query) => $query->where("enabled", true))
            ->orderBy("label")->orderBy("id");
    }

    public function group(bool $withAreas = false): Collection
    {
        $states = $this->select();

        if ($withAreas) {
            $states->with(["areas" => fn (HasMany $query) => $query->where("enabled", true)->orderBy("label")->select("id", "label", "state_code")]);
        }

        return $states->get(["id", "code", "label"]);
    }
}
