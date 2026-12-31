<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Fluent;
use ReflectionClass;

/**
 * @property-read mixed $url
 * @property-read string $model
 */
trait HasRoutes
{
    public function model(): Attribute
    {
        return Attribute::make(
            get: fn () => strtolower((new ReflectionClass($this))->getShortName()),
        );
    }

    public function url(): Attribute
    {
        return Attribute::make(
            get: fn () => request()->is("api/*") ? $this->api() : $this->web(),
        );
    }

    public function web(): ?Fluent
    {
        if (is_null($this->id)) {
            return null;
        }

        $single = route("{$this->model}.page.single", [$this->model => $this->slug ?? $this->id]);
        $update = route("{$this->model}.page.update", [$this->model => $this->slug ?? $this->id]);

        return new Fluent(["single" => $single, "update" => $update]);
    }

    public function api(): ?Fluent
    {
        if (is_null($this->id)) {
            return null;
        }

        $id = $this->slug ?? $this->id;

        $single = api_route("/{$this->model}/{$id}");
        $update = api_route("/{$this->model}/{$id}/update");

        return new Fluent(["single" => $single, "update" => $update]);
    }
}
