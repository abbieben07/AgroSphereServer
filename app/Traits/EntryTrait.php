<?php

namespace App\Traits;

use Illuminate\Support\Facades\File;

trait EntryTrait
{
    public array $touches = [ "entry" ];

    public static function getDefaultFactors($value)
    {
        $path = resource_path("/json/factors.json");
        $file = File::get($path);
        $data = json_decode($file, true);

        return $data[$value];
    }
}
