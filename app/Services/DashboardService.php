<?php

namespace App\Services;

use App\Models\Farm;
use App\Models\Organization;
use App\Models\User;

class DashboardService
{
    public function counters(): array
    {
        return [
            "farmers"       => User::query()->count(),
            "organizations" => Organization::query()->count(),
            "farms"         => Farm::query()->count(),
        ];
    }
}
