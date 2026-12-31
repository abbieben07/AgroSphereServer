<?php

namespace App\Services\Admin;

use App\Custom\Datatable;
use App\Http\Resources\Admin\FarmResource;
use App\Models\Farm;
use App\Models\Organization;
use App\Models\User;
use App\Services\AddressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;

class FarmService
{
    public function datatable(Request $request): JsonResponse
    {
        $query = Farm::query()->select(["id", "title", "slug", "area_id"])->with("area:id,label")->withCount("plots");

        return Datatable::records($request, $query, ["title"], FarmResource::class);
    }

    public function create(Farm &$farm, Fluent $data): void
    {
        $this->update($farm, $data);
    }

    public function update(Farm &$farm, Fluent $data): void
    {
        DB::transaction(function () use ($farm, $data): void {
            $farm->title    = $data->title;
            $farm->location = $data->location;
            $owner          = $data->owner_type === "user" ? User::query()->findOrFail($data->owner_id) : Organization::query()->findOrFail($data->owner_id);
            $farm->farmable()->associate($owner);
            $farm->area()->associate($data->area_id);
            $farm->save();

            if (filled($data->street)) {
                app(AddressService::class)->save($farm, $data->only(["street", "city", "area_id"]));
            } elseif ($data->has(["street", "city"])) {
                $farm->address()->delete();
            }
        });
    }
}
