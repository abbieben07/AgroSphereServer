<?php

namespace App\Enums\User;

use App\Traits\EnumTrait;

enum Role: string
{
    use EnumTrait;

    case ADMIN   = "admin";
    case MANAGER = "manager";
    case FARMER  = "farmer";
}
