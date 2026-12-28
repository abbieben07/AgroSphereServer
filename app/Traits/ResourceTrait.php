<?php

namespace App\Traits;

use Illuminate\Http\Request;

trait ResourceTrait
{
    public function toBaseArray(Request $request): array
    {
        return [
            "id" => $this->id,
            "url" => $this?->url,
            "slug" => $this?->slug,
            "model" => $this->model,
            "title" => $this?->title,
            "created_at" => $this->created_at,
            "updated_at" => $this->updated_at,
            "deleted_at" => $this->deleted_at,
        ];
    }
}
