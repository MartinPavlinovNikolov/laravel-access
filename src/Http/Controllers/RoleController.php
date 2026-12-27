<?php

namespace LaravelAccess\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use LaravelAccess\AccessManager;
use LaravelAccess\Exceptions\AccessException;
use LaravelAccess\Http\Requests\StoreRoleRequest;
use LaravelAccess\Http\Requests\SyncRoleGrantsRequest;
use LaravelAccess\Http\Requests\UpdateRoleRequest;
use LaravelAccess\Http\Resources\RoleResource;
use LaravelAccess\Models\Role;
use LaravelAccess\Support\TeamKey;

class RoleController extends AccessController
{
    public function __construct(protected AccessManager $access) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $roles = $this->access->roleClass()::query()
            ->with(['grants.permission', 'grants.action'])
            ->when($this->access->teamsEnabled(), function ($query) {
                $teamId = $this->access->getTeamId();

                $query->where(function ($inner) use ($teamId) {
                    $inner->where('team_key', '');

                    if ($teamId !== null) {
                        $inner->orWhere('team_key', TeamKey::from($teamId));
                    }
                });
            })
            ->orderBy('slug')
            ->get();

        return RoleResource::collection($roles);
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        $role = $this->access->createRole($request->validated());

        return (new RoleResource($role->load(['grants.permission', 'grants.action'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Role $role): RoleResource
    {
        return new RoleResource($role->load(['grants.permission', 'grants.action']));
    }

    public function update(UpdateRoleRequest $request, Role $role): RoleResource|JsonResponse
    {
        try {
            $role = $this->access->updateRole($role, $request->validated());
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        return new RoleResource($role->load(['grants.permission', 'grants.action']));
    }

    public function destroy(Role $role): JsonResponse
    {
        try {
            $this->access->deleteRole($role);
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        return response()->json(status: 204);
    }

    public function syncGrants(SyncRoleGrantsRequest $request, Role $role): RoleResource|JsonResponse
    {
        try {
            $this->access->syncGrants($role, $request->validated('grants'));
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        return new RoleResource($role->refresh()->load(['grants.permission', 'grants.action']));
    }
}
