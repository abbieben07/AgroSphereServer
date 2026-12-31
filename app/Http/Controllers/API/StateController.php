<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\State;
use App\Services\StateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StateController extends Controller
{
    public function __construct(private StateService $stateService) {}

    public function group(Request $request): JsonResponse
    {
        return $this->stateService->select()->toSelect2($request, ["text" => "label"]);
    }

    public function areas(Request $request, State $state): JsonResponse
    {
        abort_unless($state->enabled, 404);

        return $state->areas()->where("enabled", true)->orderBy("label")->orderBy("id")->toSelect2($request, ["text" => "label"]);
    }
}
