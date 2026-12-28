<?php

namespace App\Traits;

use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @property int|string $value
 */
trait EnumTrait
{
    public static function values(): array
    {
        return self::collection()->map->value->toArray();
    }

    public static function collection(): Collection
    {
        return collect(self::cases());
    }

    public static function asSelectArray(): array
    {
        return self::collection()
            ->map(
                fn ($item) => [
                    "name" => $item->label(),
                    "value" => $item,
                ])
            ->toArray();
    }

    public function label(): string
    {
        return Str::of($this->value)->replace("_", " ")->title();
    }

    // public static function title($item) : string
    // {
    //     return method_exists($item, "label") ? $item->label() : Str::of($item)->replace("_", " ")->title();
    // }
}
