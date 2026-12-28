<?php

namespace App\Custom;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Datatable
{
    public static function toDatatable(Request $request, Builder $model, $attribute, $where) : JsonResponse
    {
        //$order     = data_get($request, "order.0.dir");
        $search    = data_get($request, "search.value");
        $offset    = data_get($request, "start");
        $number    = data_get($request, "length");
        $orderable = data_get($request, "orderable");
        //$filter    = data_get($request, "filter");
        $trashed = data_get($request, "trash", "false") === "true";
        $type    = data_get($request, "type");
        $filters = data_get($request, "searchBuilder");
        $scope   = data_get($request, "scope");

        $total = $model->getModel()->count();

        $model->when($model->hasNamedScope("ofStatus"), fn () => $model->ofStatus($scope))
            ->when($search, fn () => $model->whereIn("id", $model->search($search)->keys()->toArray()))
            ->when($trashed, fn () => $model->onlyTrashed())
            ->when($orderable, function ($query, $orderable) use ($model, $request) {
                $orders = data_get($request, "order", []);
                foreach ($orders as $order) {
                    $dir    = data_get($order, "dir");
                    $column = data_get($order, "column");
                    $name   = data_get($request, "columns.{$column}.name");
                    if (in_array($name, $model->columns())) {
                        $model->orderby($name, $dir);
                    }
                }
            })
            ->when($filters, function ($query, $filters) use ($model) {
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
            });

        // $categories = [];
        // if ($type) {
        //     if (array_key_exists($type, $model->attributes())) {
        //         $categories = $model->get()
        //             ->map(fn ($item) => [ "title" => data_get($item->toArray(), $type), "id" => data_get($item->toArray(), $type) ])
        //             ->unique("id")
        //             ->values()
        //             ->toArray();
        //     } else {
        //         $categories = $model->get()
        //             ->load($type)
        //             ->map(fn ($item) => [ "title" => data_get($item->toArray(), "{$type}.label"), "id" => data_get($item->toArray(), "{$type}.id") ])
        //             ->unique("id")
        //             ->values()
        //             ->toArray();
        //     }
        // }
        // if (isset($filter["type"]) && isset($filter["value"])) {
        //     $model->whereHas(data_get($filter, "type"), fn (Model $query) => $query->whereId(data_get($filter, "value")));
        // }



        // if (! empty($where)) {
        //     foreach ($where as $column => $value) {
        //         $model->where($column, $value);
        //     }
        // }

        $filtered = $model->count();

        $attributes = data_get($request, "columns.*.data");
        array_push($attributes, "id", "model", "trashed_");

        $data = $model->take($number)->skip($offset)->get();

        if (isset($attributes)) {
            $objects = $data;
            $data    = [];

            foreach ($objects as $key => $object) {
                foreach ($attributes as $attribute) {
                    $info = "";
                    if (Str::endsWith($attribute, "_")) {
                        $method = Str::remove("_", $attribute);
                        $info   = $object->$method();
                    } else {
                        $info = data_get($object, $attribute);
                    }
                    data_set($data[$key], $attribute, $info);
                }
            }
        }

        $response = [
            "draw"            => $request->draw,
            "data"            => $data,
            "recordsFiltered" => $filtered,
            "recordsTotal"    => $total,
            //"categories"      => $categories
        ];

        return response()->json($response);
    }

    public static function toEditor(Request $request, object $model, $action) : ?JsonResponse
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
                        return $object->{$index}; //= $data;
                    }
                    $object->save();
                }
                $result[] = $object->id;
            }
        } else if ($request->method() == "DELETE") {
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

}
