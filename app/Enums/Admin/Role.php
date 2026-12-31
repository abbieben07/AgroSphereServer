<?php

namespace App\Enums\Admin;

use App\Traits\EnumTrait;

enum Role: string
{
    use EnumTrait;

    case ADMIN   = "admin";
    case MANAGER = "manager";
}
