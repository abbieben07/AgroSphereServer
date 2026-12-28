<?php

namespace App\Enums\User;

use App\Traits\EnumTrait;

enum Type: string
{
    use EnumTrait;

    case INDIVIDUAL     = "individual";
    case ORGANIZATIONAL = "organizational";
}
