<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\State;
use App\Services\AreaService;
use Illuminate\Http\JsonResponse;

class AreaController extends Controller
{
    public function __construct(private AreaService $areaService) {}

    public function group(State $state): JsonResponse
    {
        return response()->json(["areas" => $this->areaService->group($state)]);
    }
}
