<?php

namespace LaravelAccess\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use LaravelAccess\AccessManager;
use LaravelAccess\Exceptions\AccessException;
use LaravelAccess\Http\Requests\StoreCatalogRequest;
use LaravelAccess\Http\Requests\SyncPermissionActionsRequest;
use LaravelAccess\Http\Requests\UpdateCatalogRequest;
use LaravelAccess\Http\Resources\PermissionResource;
use LaravelAccess\Models\Permission;

class PermissionController extends AccessController
{
    public function __construct(protected AccessManager $access) {}

    public function index(): AnonymousResourceCollection
    {
        $permissions = $this->access->permissionClass()::query()
            ->with('actions')
            ->orderBy('slug')
            ->get();

        return PermissionResource::collection($permissions);
    }

    public function store(StoreCatalogRequest $request): JsonResponse
    {
        $permission = $this->access->createPermission($request->validated());

        return (new PermissionResource($permission->load('actions')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Permission $permission): PermissionResource
    {
        return new PermissionResource($permission->load('actions'));
    }

    public function update(UpdateCatalogRequest $request, Permission $permission): PermissionResource|JsonResponse
    {
        try {
            $permission = $this->access->updatePermission($permission, $request->validated());
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        return new PermissionResource($permission->load('actions'));
    }

    public function destroy(Permission $permission): JsonResponse
    {
        try {
            $this->access->deletePermission($permission);
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        return response()->json(status: 204);
    }

    public function syncActions(SyncPermissionActionsRequest $request, Permission $permission): PermissionResource|JsonResponse
    {
        try {
            $permission = $this->access->syncPermissionActions($permission, $request->validated('actions'));
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        return new PermissionResource($permission);
    }
}
