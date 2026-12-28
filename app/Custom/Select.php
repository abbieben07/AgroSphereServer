<?php

namespace App\Custom;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class Select
{
    public static function toSelect2(Request $request, object $model, $attribute = [], $where = []) : JsonResponse
    {
        $offset = data_get($request, "offset");
        $number = data_get($request, "number", 10);
        $search = data_get($request, "search");

        $more = $model->count() > ($offset + $number);

        if (! empty($search)) {
            $model->search($search);
        }

        if (! empty($where)) {
            foreach ($where as $field => $condition) {
                if (is_array($condition)) {
                    $model->whereIn($field, $condition);
                } else {
                    $model->where($field, $condition);
                }
            }
        }

        $objects = $model->take($number)->skip($offset)->get();
        $data    = [];
        if (! empty($attributes)) {
            $data = [];

            foreach ($objects as $key => $object) {
                foreach ($attributes as $index => $attribute) {
                    if (is_string($index) && method_exists($object, $index)) {
                        $data[$key][$index] = $object->$index($attribute);
                    } elseif (method_exists($object, $attribute)) {
                        $data[$key][$attribute] = $object->$attribute();
                    } else {
                        data_set($data[$key], $attribute, data_get($object, $attribute));
                    }
                }
            }
        } else {
            $data = $objects;
        }

        $collection = collect($data->toArray())->transform(fn ($item) => $item["id"] = $item["slug"]);

        $response = [
            "results"    => $collection,
            "pagination" => [
                "more" => $more
            ]
        ];

        return response()->json($response);
    }
}
