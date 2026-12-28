<?php

namespace App\Traits;

use App\Models\Activity;
use App\Services\ActivityService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\App;

trait HasActivities
{
    public static function bootHasActivities()
    {
        if (App::runningInConsole() || !auth()->check()) {
            return;
        }

        $service = new ActivityService(request()->user());

        static::created(fn (Model $model) => $service->created(new Activity(), $model));

        static::updated(fn (Model $model) => $service->updated(new Activity(), $model));

        static::deleted(fn (Model $model) => $service->deleted(new Activity(), $model));

        static::restored(fn (Model $model) => $service->restored(new Activity(), $model));
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, "activitable");
    }
}
