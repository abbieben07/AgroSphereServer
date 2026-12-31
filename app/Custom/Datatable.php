<?php

namespace App\Custom;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Datatable
{
    public static function records(Request $request, Builder $query, array $columns, string $resource): JsonResponse
    {
        $total  = $query->count();
        $search = $request->string("search.value")->trim();

        if ($search->isNotEmpty()) {
            foreach ($search->explode(" ")->filter(fn (string $term): bool => $term !== "") as $term) {
                $query->where(function (Builder $query) use ($columns, $term): void {
                    foreach ($columns as $column) {
                        $query->orWhereLike($column, "%{$term}%");
                    }
                });
            }
        }

        $filtered  = $search->isEmpty() ? $total : $query->count();
        $index     = $request->integer("order.0.column");
        $column    = $request->input("columns.{$index}.name");
        $direction = $request->input("order.0.dir") === "desc" ? "desc" : "asc";

        if (in_array($column, $columns, true)) {
            $query->orderBy($column, $direction);
        }

        $records = $query->orderBy("id", $direction)
            ->skip(max(0, $request->integer("start")))
            ->take(min(100, max(1, $request->integer("length", 10))))
            ->get();

        return response()->json([
            "draw"            => $request->integer("draw"),
            "recordsTotal"    => $total,
            "recordsFiltered" => $filtered,
            "data"            => $resource::collection($records),
        ]);
    }

    public static function toDatatable(Request $request, Builder $model, array $with): mixed
    {
        // $search    = data_get($request, "search.value");
        // $offset    = data_get($request, "start");
        // $number    = data_get($request, "length");
        // $orderable = data_get($request, "orderable");
        // $trashed   = data_get($request, "trash", "false") === "true";
        // $filters   = data_get($request, "searchBuilder");
        // $scope     = data_get($request, "scope");

        $search    = $request->input("search.value");
        $offset    = (int) ($request->input("start") ?? 0);
        $number    = (int) ($request->input("length") ?? 10);
        $orderable = $request->input("orderable");
        $trashed   = $request->input("trash", "false") === "true";
        $filters   = $request->input("searchBuilder");
        $scope     = $request->input("scope") ?? "all";

        $total = $model->count();

        $scopable   = $model->hasNamedScope("ofStatus") and $scope !== "all";
        $searchable = (bool) $search;
        $trashable  = (bool) $trashed;
        // $filterable = $scopable or $searchable or $trashable or !!$filters;

        $model->when($scopable,
            fn (Builder $query) => $query->ofStatus($scope)
        )
            ->when($searchable,
                function (Builder $query) use ($model, $search): void {
                    if (is_callable([$model->getModel(), "search"])) {
                        $query->whereIn("id", $model->search($search)->keys()->toArray());

                        return;
                    }

                    $query->whereKey($search);
                }
            )
            ->when($trashable,
                fn (Builder $query) => $query->onlyTrashed()
            )
            ->when($orderable,
                function (Builder $query) use ($model, $request) {
                    $orders = data_get($request, "order", []);
                    foreach ($orders as $order) {
                        $dir    = data_get($order, "dir");
                        $column = data_get($order, "column");
                        $name   = data_get($request, "columns.{$column}.name");
                        // $columnToCheck = Str::afterLast($name, ".");

                        if (in_array($name, $model->columns())) {
                            // Qualify the column with the model"s table to avoid ambiguity in joins
                            $qualifiedName = "{$model->getModel()->getTable()}.{$name}";
                            $query->orderby($qualifiedName, $dir);
                        }
                    }
                }
            )
            ->when($filters,
                function (Builder $query, $filters) {
                    foreach ($filters["criteria"] as $filter) {
                        switch ($filters["logic"]) {
                            case "AND":
                                $query->where($filter["origData"], $filter["condition"], $filter["value1"]);
                                break;
                            case "OR":
                                $query->orWhere($filter["origData"], $filter["condition"], $filter["value1"]);
                                break;
                        }
                    }
                }
            );

        $filtered = ($scopable or $searchable or $trashable or $orderable or $filters) ? $model->count() : $total;

        $attributes = collect(data_get($request, "columns.*.data"))
            ->filter(fn ($attribute): bool => is_string($attribute) && $attribute !== "")
            ->values();

        $relations = $attributes->filter(fn (string $attribute): bool => str_contains($attribute, "."))
            ->map(fn ($attribute) => self::resolveRelationPath($model, $attribute))
            ->filter()
            ->unique()
            ->values()
            ->filter(fn ($relation) => ! str_contains($relation, "*"))
            ->toArray();

        $attributes->push("id", "slug", "url", "model", "deleted_at");

        $data       = $model->with($relations)->take($number)->skip($offset)->get();
        $attributes = $attributes->diff($relations)->merge($with);
        $data->transform(fn (object $item) => self::pick($item, $attributes));

        $response = [
            "draw"            => $request->draw,
            "data"            => $data,
            "recordsFiltered" => $filtered,
            "recordsTotal"    => $total,
            // "categories"      => $categories
        ];

        return response()->json($response);
    }

    private static function pick(Model $model, Collection $attributes): Collection
    {
        return collect($attributes->reduce(function (array $carry, string $attr) use ($model): array {
            str_contains($attr, ".*")
                ? collect((array) data_get($model, $attr))->each(function ($v, $i) use ($attr, &$carry): void {
                    data_set($carry, str_replace("*", $i, $attr), $v);
                })
                : data_set($carry, $attr, data_get($model, $attr));

            return $carry;
        }, []));
    }

    public static function toEditor(Request $request, object $model, $action): ?JsonResponse
    {
        $result = [];
        if (data_get($request, "action") == "remove") {

            foreach (data_get($request, "data") as $key => $row) {
                self::delete($model, $key, $result);
            }

        } elseif (data_get($request, "action") == "edit") {

            foreach (data_get($request, "data") as $key => $row) {
                $object = $model->find($key);
                if (property_exists($object, $action)) {
                    foreach ($row as $index => $data) {
                        return $object->{$index}; // set value
                    }
                    $object->save();
                }
                $result[] = $object->id;
            }
        } elseif ($request->method() == "DELETE") {
            self::delete($model, $request->id, $result, $request->force == "true");
        } else {
            return null;
        }

        return response()->json($result);
    }

    public static function delete(object $model, int|string $key, array &$result, bool $force = false)
    {
        $object = $model->withTrashed()->find($key);
        if ($force) {
            $object->forceDelete();
            $result[] = $object->id;
        } else {
            if (! $object->trashed()) {
                $object->delete();
                if ($object->trashed()) {
                    $result[] = $object->id;
                }
            } else {
                $object->restore();
                if (! $object->trashed()) {
                    $result[] = $object->id;
                }
            }
        }
    }

    private static function resolveRelationPath(Builder $model, string $attribute): ?string
    {
        $candidates = [Str::before($attribute, ".")];

        foreach (array_unique($candidates) as $candidate) {
            if (self::validateRelationPath($model, $candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private static function validateRelationPath(Builder $model, string $relation): bool
    {
        $relatedModel = $model->getModel();

        foreach (explode(".", $relation) as $segment) {
            if (! method_exists($relatedModel, $segment) || ! is_callable([$relatedModel, $segment])) {
                return false;
            }

            $relationInstance = $relatedModel->{$segment}();
            if (! $relationInstance instanceof Relation) {
                return false;
            }

            $relatedModel = $relationInstance->getRelated();
        }

        return true;
    }
}
