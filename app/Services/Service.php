<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;

class Service
{
    public function __construct(#[CurrentUser] public ?User $user = null) {}
}
