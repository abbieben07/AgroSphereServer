<?php

namespace App\Traits;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Laravel\Scout\Searchable as ScoutSearchable;

/**
 * Summary of Searchable
 *
 * @property ?User $user
 */
trait Searchable
{
    use ScoutSearchable;

    public function toSearchableBaseArray(): array
    {
        $this->load("user");

        return [
            "id" => (int) $this->id,
            "user.firstname" => $this->user?->firstname ?? "",
            "user.lastname" => $this->user?->lastname ?? "",
            "user.fullname" => $this->user?->fullname ?? "",
            "user.email" => $this->user?->email ?? "",
            "user.phone" => $this->user?->phone ?? "",
        ];
    }

    protected function makeAllSearchableUsing(Builder $query): Builder
    {
        return $query->with("user");
    }
}
