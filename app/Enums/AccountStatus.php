<?php

namespace App\Enums;

use App\Traits\EnumTrait;

enum AccountStatus: string
{
    use EnumTrait;

    case ACTIVE    = "active";
    case SUSPENDED = "suspended";
    case CLOSED    = "closed";
}
