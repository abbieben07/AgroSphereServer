<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Fluent;
use ReflectionClass;

/**
 * @property-read string $model
 */
trait HasRoutes
{
    public string $model {
        //return Attribute::make(
        get => strtolower((new ReflectionClass($this))->getShortName());
    //);
    }

    private function getUrl(): ?Fluent
    {
        if (is_null($this->id)) {
            return null;
        }

        $single  = route("{$this->model}.page.single", [ $this->model => $this->slug ?? $this->id ]);
        $update  = route("{$this->model}.page.update", [ $this->model => $this->slug ?? $this->id ]);
        $delete  = route("{$this->model}.ajax.delete", [ $this->model => $this->slug ?? $this->id ]);
        $destroy = route("{$this->model}.ajax.destroy", [ $this->model => $this->slug ?? $this->id ]);

        $url = new Fluent([ "single" => $single, "update" => $update, "delete" => $delete, "destroy" => $destroy ]);

        return $url;
    }

    public ?Fluent $url {
        get => $this->getUrl();
    }
}
