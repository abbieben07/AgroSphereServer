<?php

namespace App\Enums\Crop;

use App\Traits\EnumTrait;

enum Lifecycle: string
{
    use EnumTrait;

    case ANNUAL    = "annual";
    case BIENNIAL  = "biennial";
    case PERENNIAL = "perennial";
}
