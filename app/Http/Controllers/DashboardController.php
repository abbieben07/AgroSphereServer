<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboardService) {}

    public function dashboardPage(): Response
    {
        return inertia("admin/Dashboard", ["counters" => $this->dashboardService->counters()]);
    }
}
