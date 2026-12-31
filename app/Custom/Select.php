<?php

namespace App\Custom;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class Select
{
    public static function toSelect2(Request $request, Builder $model, ?array $attributes = [], ?array $where = []): JsonResponse
    {
        $offset = max(0, $request->integer("offset"));
        $number = min(100, max(1, $request->integer("number", 10)));
        $search = $request->string("search")->trim();
        $text   = $attributes["text"] ?? "title";

        foreach ($where ?? [] as $field => $condition) {
            if (is_array($condition)) {
                $model->whereIn($field, $condition);
            } else {
                $model->where($field, $condition);
            }
        }

        if ($search->isNotEmpty()) {
            $model->whereLike($text, "%{$search}%");
        }

        $objects = $model->skip($offset)->take($number + 1)->get();

        return response()->json([
            "results" => $objects->take($number)->map(fn ($item) => [
                "id"   => $item->slug ?? $item->id,
                "text" => $item->{$text},
            ]),
            "pagination" => ["more" => $objects->count() > $number],
        ]);
    }
}
