<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\User\CreateRequest;
use App\Http\Requests\Admin\User\UpdateRequest;
use App\Http\Resources\Admin\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(private UserService $userService) {}

    public function groupPage(): Response
    {
        return inertia("user/Group");
    }

    public function singlePage(User $user): Response
    {
        return inertia("user/Single", [
            "user" => $user->loadCount(["organizations", "farms"])->toResource(UserResource::class),
        ]);
    }

    public function createPage(): Response
    {
        return inertia("user/Create");
    }

    public function updatePage(User $user): Response
    {
        return inertia("user/Update", [
            "user" => $user->loadCount(["organizations", "farms"])->toResource(UserResource::class),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        return $this->userService->datatable($request);
    }

    public function create(CreateRequest $request): JsonResponse
    {
        $user = new User;
        $this->userService->create($user, $request->fluentValidated());

        return response()->json(["user" => $user->toResource(UserResource::class)], 201);
    }

    public function update(UpdateRequest $request, User $user): JsonResponse
    {
        $this->userService->update($user, $request->fluentValidated());

        return response()->json(["user" => $user->toResource(UserResource::class)]);
    }
}
