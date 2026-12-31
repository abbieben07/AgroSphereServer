<?php

namespace App\Services;

use App\Http\Resources\FarmResource;
use App\Models\Area;
use App\Models\Farm;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;
use Illuminate\Validation\ValidationException;

class FarmService extends Service
{
    private function farms(User $user): Builder
    {
        return Farm::query()
            ->select(["id", "code", "user_id", "organization_id", "name", "status", "type_code", "state_code", "area_code", "declared_area_ha", "lat", "lon"])
            ->where(function (Builder $query) use ($user): void {
                $query->whereBelongsTo($user)
                    ->orWhereIn("organization_id", $user->organizations->modelKeys())
                    ->orWhereAttachedTo($user);
            })
            ->withSize()
            ->with(["state", "area", "organization"]);
    }

    public function group(): LengthAwarePaginator
    {
        return $this->farms($this->user)->orderBy("name")->orderBy("id")->paginate(15);
    }

    // public function table(Request $request): array
    // {
    //     $farms  = $this->farms($request->user());
    //     $total  = $farms->count();
    //     $search = $request->string("search.value")->trim();

    //     if ($search->isNotEmpty()) {
    //         $farms->whereLike("name", "%{$search}%");
    //     }

    //     $filtered = $search->isEmpty() ? $total : $farms->count();
    //     $index    = $request->integer("order.0.column");
    //     $column   = $request->input("columns.{$index}.name");
    //     $order    = $request->input("order.0.dir") === "desc" ? "desc" : "asc";

    //     $farms->orderBy(in_array($column, ["name", "declared_area_ha", "status"], true) ? $column : "name", $order)->orderBy("id");
    //     $farms->skip(max(0, $request->integer("start")))->take(min(100, max(1, $request->integer("length", 10))));

    //     return [
    //         "draw"            => $request->integer("draw"),
    //         "recordsTotal"    => $total,
    //         "recordsFiltered" => $filtered,
    //         "data"            => FarmResource::collection($farms->get()),
    //     ];
    // }

    // public function single(Farm $farm): Farm
    // {
    //     return Farm::query()
    //         ->select("farms.*")
    //         ->selectRaw("ST_Area(location::geography) / 10000 AS mapped_area_ha")
    //         ->withSize()
    //         ->with(["state", "area", "organization", "address.state", "address.area"])
    //         ->findOrFail($farm->id);
    // }

    public function create(Farm &$farm, Fluent $data): void
    {
        $owner   = $this->user->inOrganization ? $this->user->organization : $this->user;

        $farm->title = $data->title;
        $farm->area()->associate($data->area);
        $farm->farmable()->associate($owner);
        $farm->save();

        app(AddressService::class)->save($farm, $data->address);
    }

    public function update(Farm &$farm, Fluent $data): void
    {
        DB::transaction(function () use ($farm, $data): void {
            $area = Area::query()->findOrFail($data->address["area_id"]);

            $farm->name             = $data->name;
            $farm->type_code        = $data->type_code;
            $farm->state_code       = $area->state_code;
            $farm->area_code        = $area->code;
            $farm->declared_area_ha = $data->declared_area_ha;

            if (isset($data->location["geometry"])) {
                $location = DB::selectOne("
                    WITH boundary AS (SELECT ST_SetSRID(ST_GeomFromGeoJSON(?), 4326) AS polygon)
                    SELECT polygon AS location, ST_X(ST_PointOnSurface(polygon)) AS lon, ST_Y(ST_PointOnSurface(polygon)) AS lat
                    FROM boundary
                    WHERE ST_IsValid(polygon) AND NOT ST_IsEmpty(polygon) AND ST_Area(polygon) > 0
                ", [json_encode($data->location["geometry"], JSON_THROW_ON_ERROR)]);

                if (! $location) {
                    throw ValidationException::withMessages(["location" => "Map one valid farm polygon without crossing edges."]);
                }

                $farm->location   = $location->location;
                $farm->lat        = $location->lat;
                $farm->lon        = $location->lon;
            } else {
                $farm->latitude  = $data->location["latitude"];
                $farm->longitude = $data->location["longitude"];
            }

            $farm->accuracy_m = null;

            if ($farm->exists) {
                $farm->status = $data->status;
                $farm->version++;
            }

            $farm->save();

            app(AddressService::class)->save($farm, $data->address);
        });
    }
}
