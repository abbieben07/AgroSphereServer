<?php

namespace App\Traits;

use App\Attributes\Model\Cached;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use ReflectionClass;
use Staudenmeir\EloquentHasManyDeep\HasRelationships;
use Znck\Eloquent\Traits\BelongsToThrough;

/**
 * SimpleModel
 *
 * @property ?int $id
 * @property ?Carbon $created_at
 * @property ?Carbon $updated_at
 */
trait SimpleModel
{
    use BelongsToThrough;
    use HasRelationships;

    private string $format = "%s/%s:%s";

    public function __get($key)
    {
        $reflection = new ReflectionClass($this);

        if ($reflection->hasProperty($key)) {
            $property   = $reflection->getProperty($key);
            $attributes = $property->getAttributes(Cached::class);

            if (!empty($attributes)) {
                $config = $attributes[0]->newInstance();

                $cacheKey = $config->key ?? sprintf($this->format, class_basename($this), $this->getKey(), $key);

                return Cache::remember($cacheKey, now()->addMinutes($config->minutes), fn () => parent::__get($key));
            }
        }

        return parent::__get($key);
    }

    protected static function bootSimpleModel()
    {
        static::retrieved(fn ($model) => $model->cacheAnnotatedProperties());

        static::updated(fn ($model) => $model->cacheUpdatedProperties());
    }

    protected function cacheAnnotatedProperties(): void
    {
        $reflection = new ReflectionClass($this);

        foreach ($reflection->getProperties() as $property) {
            $attributes = $property->getAttributes(Cached::class);

            if (empty($attributes)) {
                continue;
            }

            $config = $attributes[0]->newInstance();

            $propertyName = $property->getName();
            $cacheKey     = $config->key ?? sprintf($this->format, class_basename($this), $this->getKey(), $propertyName);

            // Evaluate the property and cache the result
            // Using the property hook getter
            Cache::remember($cacheKey, now()->addMinutes($config->minutes), fn () => $this->{$propertyName});
        }
    }

    protected function cacheUpdatedProperties(): void
    {
        $reflection = new ReflectionClass($this);

        foreach ($reflection->getProperties() as $property) {
            $attributes = $property->getAttributes(Cached::class);

            if (empty($attributes)) {
                continue;
            }

            $config = $attributes[0]->newInstance();

            $propertyName = $property->getName();
            $cacheKey     = $config->key ?? sprintf($this->format, class_basename($this), $this->getKey(), $propertyName);

            // Clear the cache for this property
            Cache::forget($cacheKey);
        }
    }
}
