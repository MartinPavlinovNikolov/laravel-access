<?php

namespace LaravelAccess\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LaravelAccess\AccessManager;
use LaravelAccess\Exceptions\AccessException;
use LaravelAccess\Http\Requests\SyncUserRolesRequest;
use LaravelAccess\Http\Resources\RoleResource;

class UserRoleController extends AccessController
{
    public function __construct(protected AccessManager $access) {}

    public function show(Request $request, int|string $user): JsonResponse
    {
        $model = $this->findUser($user);

        if (! $model) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        if ($request->filled('team_id')) {
            $this->access->setTeamId($request->integer('team_id'));
        }

        return response()->json([
            'data' => [
                'user_id' => $model->getKey(),
                'team_id' => $this->access->getTeamId(),
                'roles' => RoleResource::collection($model->accessRoles()),
                'abilities' => $model->accessAbilities(),
                'is_super_admin' => $model->isSuperAdmin(),
            ],
        ]);
    }

    public function update(SyncUserRolesRequest $request, int|string $user): JsonResponse
    {
        $model = $this->findUser($user);

        if (! $model || ! method_exists($model, 'syncRoles')) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        try {
            $model->syncRoles(
                $request->validated('roles'),
                $request->exists('team_id') ? $request->validated('team_id') : false,
            );
        } catch (AccessException $exception) {
            return $this->error($exception);
        }

        if ($request->exists('team_id')) {
            $this->access->setTeamId($request->validated('team_id'));
        }

        return response()->json([
            'data' => [
                'user_id' => $model->getKey(),
                'team_id' => $this->access->getTeamId(),
                'roles' => RoleResource::collection($model->accessRoles()),
            ],
        ]);
    }

    protected function findUser(int|string $id): mixed
    {
        $userModel = config('auth.providers.users.model');

        return $userModel::query()->find($id);
    }
}
