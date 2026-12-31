<?php

namespace App\Http\Controllers;

use App\Enums\Admin\Role;
use App\Http\Requests\Admin\Admin\CreateRequest;
use App\Http\Requests\Admin\Admin\UpdateRequest;
use App\Http\Resources\Admin\AdminResource;
use App\Models\Admin;
use App\Services\AdminService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Response;

class AdminController extends Controller
{
    public function __construct(private AdminService $adminService) {}

    public function groupPage(): Response
    {
        return inertia("admin/Group");
    }

    public function singlePage(Admin $admin): Response
    {
        return inertia("admin/Single", [
            "admin" => $admin->toResource(AdminResource::class),
        ]);
    }

    public function createPage(): Response
    {
        return inertia("admin/Create", [
            "roles" => Role::asSelectArray(),
        ]);
    }

    public function updatePage(Admin $admin): Response
    {
        return inertia("admin/Update", [
            "admin" => $admin->toResource(AdminResource::class),
            "roles" => Role::asSelectArray(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        return $this->adminService->datatable($request);
    }

    public function create(CreateRequest $request): JsonResponse
    {
        $admin = new Admin;
        $this->adminService->create($admin, $request->fluentValidated());

        return response()->json(["admin" => $admin->toResource(AdminResource::class)], 201);
    }

    public function update(UpdateRequest $request, Admin $admin): JsonResponse
    {
        $this->adminService->update($admin, $request->fluentValidated());

        return response()->json(["admin" => $admin->toResource(AdminResource::class)]);
    }
}
