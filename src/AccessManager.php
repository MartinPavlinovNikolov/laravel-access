<?php

namespace LaravelAccess;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use LaravelAccess\Exceptions\AccessException;
use LaravelAccess\Models\Action;
use LaravelAccess\Models\Permission;
use LaravelAccess\Models\Role;
use LaravelAccess\Models\RoleGrant;
use LaravelAccess\Models\UserRole;
use LaravelAccess\Support\TeamKey;

class AccessManager
{
    protected int|string|null $teamId = null;

    protected bool $teamIdResolved = false;

    protected ?Closure $teamResolver = null;

    public function __construct(protected AccessCache $cache) {}

    public function teamsEnabled(): bool
    {
        return (bool) config('access.teams', true);
    }

    public function resolveTeamUsing(Closure $resolver): void
    {
        $this->teamResolver = $resolver;
        $this->teamIdResolved = false;
    }

    public function setTeamId(int|string|null $teamId): void
    {
        $this->teamId = $this->normalizeTeamId($teamId);
        $this->teamIdResolved = true;
    }

    public function getTeamId(): int|string|null
    {
        if (! $this->teamsEnabled()) {
            return null;
        }

        if ($this->teamIdResolved) {
            return $this->teamId;
        }

        $resolved = $this->teamResolver ? ($this->teamResolver)() : null;

        return $this->normalizeTeamId($resolved);
    }

    public function forgetCachedTeam(): void
    {
        $this->teamId = null;
        $this->teamIdResolved = false;
    }

    public function permissionClass(): string
    {
        return config('access.models.permission', Permission::class);
    }

    public function actionClass(): string
    {
        return config('access.models.action', Action::class);
    }

    public function roleClass(): string
    {
        return config('access.models.role', Role::class);
    }

    public function check(Model $user, string $permission, string $action): bool
    {
        if ($this->isSuperAdmin($user)) {
            return true;
        }

        return in_array($permission.'.'.$action, $this->abilitiesFor($user), true);
    }

    public function checkAbility(Model $user, string $ability): ?bool
    {
        if (! str_contains($ability, '.')) {
            return $this->isSuperAdmin($user) ? true : null;
        }

        [$permission, $action] = explode('.', $ability, 2);

        if (! $this->catalogPairExists($permission, $action)) {
            return $this->isSuperAdmin($user) ? true : null;
        }

        return $this->check($user, $permission, $action);
    }

    public function isSuperAdmin(Model $user): bool
    {
        return $this->cache->remember($this->userCacheKey($user).':super', function () use ($user) {
            return $this->rolesFor($user)->contains(fn (Role $role) => $role->is_super_admin);
        });
    }

    public function canManage(Model $user): bool
    {
        return $this->isSuperAdmin($user) || $this->check(
            $user,
            (string) config('access.manage.permission', 'access'),
            (string) config('access.manage.action', 'manage'),
        );
    }

    /**
     * @return list<string>
     */
    public function abilitiesFor(Model $user): array
    {
        return $this->cache->remember($this->userCacheKey($user).':abilities', function () use ($user) {
            $roleIds = $this->rolesFor($user)->pluck('id');

            if ($roleIds->isEmpty()) {
                return [];
            }

            return RoleGrant::query()
                ->with(['permission', 'action'])
                ->whereIn('role_id', $roleIds)
                ->get()
                ->map(fn (RoleGrant $grant) => $grant->permission->slug.'.'.$grant->action->slug)
                ->unique()
                ->values()
                ->all();
        });
    }

    /**
     * @return Collection<int, Role>
     */
    public function rolesFor(Model $user): Collection
    {
        $teamId = $this->getTeamId();

        $query = UserRole::query()
            ->with('role')
            ->where('model_type', $user->getMorphClass())
            ->where('model_id', $user->getKey());

        if ($this->teamsEnabled()) {
            $query->where(function ($inner) use ($teamId) {
                $inner->where('team_key', '');

                if ($teamId !== null) {
                    $inner->orWhere('team_key', TeamKey::from($teamId));
                }
            });
        } else {
            $query->where('team_key', '');
        }

        return $query->get()
            ->pluck('role')
            ->filter()
            ->unique('id')
            ->values();
    }

    public function assignRole(Model $user, Role|string $role, mixed $teamId = false): void
    {
        $role = $this->resolveRole($role, $teamId);
        $assignmentTeamId = $this->assignmentTeamId($teamId);

        $this->assertRoleAssignable($role, $assignmentTeamId);

        UserRole::query()->firstOrCreate([
            'model_type' => $user->getMorphClass(),
            'model_id' => $user->getKey(),
            'role_id' => $role->id,
            'team_key' => TeamKey::from($assignmentTeamId),
        ], [
            'team_id' => $assignmentTeamId,
        ]);

        $this->cache->flush();
    }

    public function removeRole(Model $user, Role|string $role, mixed $teamId = false): void
    {
        $role = $this->resolveRole($role, $teamId);
        $assignmentTeamId = $this->assignmentTeamId($teamId);

        if ($role->is_super_admin) {
            $this->assertNotLastSuperAdmin($user, $role, $assignmentTeamId);
        }

        UserRole::query()
            ->where('model_type', $user->getMorphClass())
            ->where('model_id', $user->getKey())
            ->where('role_id', $role->id)
            ->where('team_key', TeamKey::from($assignmentTeamId))
            ->delete();

        $this->cache->flush();
    }

    /**
     * @param  list<Role|string|int>  $roles
     */
    public function syncRoles(Model $user, array $roles, mixed $teamId = false): void
    {
        $assignmentTeamId = $this->assignmentTeamId($teamId);
        $resolved = collect($roles)->map(fn ($role) => $this->resolveRole($role, $teamId));

        foreach ($resolved as $role) {
            $this->assertRoleAssignable($role, $assignmentTeamId);
        }

        $current = UserRole::query()
            ->with('role')
            ->where('model_type', $user->getMorphClass())
            ->where('model_id', $user->getKey())
            ->where('team_key', TeamKey::from($assignmentTeamId))
            ->get();

        $keepingSuperAdmin = $resolved->contains(fn (Role $role) => $role->is_super_admin);
        $hadSuperAdmin = $current->contains(fn (UserRole $assignment) => $assignment->role?->is_super_admin);

        if ($hadSuperAdmin && ! $keepingSuperAdmin) {
            $this->assertNotLastSuperAdmin($user, $current->first(fn (UserRole $assignment) => $assignment->role?->is_super_admin)?->role, $assignmentTeamId);
        }

        DB::transaction(function () use ($user, $resolved, $assignmentTeamId) {
            UserRole::query()
                ->where('model_type', $user->getMorphClass())
                ->where('model_id', $user->getKey())
                ->where('team_key', TeamKey::from($assignmentTeamId))
                ->delete();

            foreach ($resolved as $role) {
                UserRole::query()->create([
                    'model_type' => $user->getMorphClass(),
                    'model_id' => $user->getKey(),
                    'role_id' => $role->id,
                    'team_id' => $assignmentTeamId,
                    'team_key' => TeamKey::from($assignmentTeamId),
                ]);
            }
        });

        $this->cache->flush();
    }

    public function grant(Role $role, string $permission, string $action): RoleGrant
    {
        [$permissionModel, $actionModel] = $this->linkedPair($permission, $action);

        $grant = RoleGrant::query()->firstOrCreate([
            'role_id' => $role->id,
            'permission_id' => $permissionModel->id,
            'action_id' => $actionModel->id,
        ]);

        $this->cache->flush();

        return $grant;
    }

    public function revoke(Role $role, string $permission, string $action): void
    {
        $permissionModel = $this->permissionClass()::findBySlug($permission);
        $actionModel = $this->actionClass()::findBySlug($action);

        if (! $permissionModel || ! $actionModel) {
            return;
        }

        RoleGrant::query()
            ->where('role_id', $role->id)
            ->where('permission_id', $permissionModel->id)
            ->where('action_id', $actionModel->id)
            ->delete();

        $this->cache->flush();
    }

    /**
     * @param  list<array{permission: string, action: string}|array{0: string, 1: string}>  $grants
     */
    public function syncGrants(Role $role, array $grants): void
    {
        $pairs = collect($grants)->map(function (array $grant) {
            $permission = $grant['permission'] ?? $grant[0] ?? null;
            $action = $grant['action'] ?? $grant[1] ?? null;

            if (! is_string($permission) || ! is_string($action)) {
                throw AccessException::message('Each grant must include a permission and an action.');
            }

            return $this->linkedPair($permission, $action);
        });

        DB::transaction(function () use ($role, $pairs) {
            RoleGrant::query()->where('role_id', $role->id)->delete();

            foreach ($pairs as [$permission, $action]) {
                RoleGrant::query()->create([
                    'role_id' => $role->id,
                    'permission_id' => $permission->id,
                    'action_id' => $action->id,
                ]);
            }
        });

        $this->cache->flush();
    }

    /**
     * @param  array{slug: string, name: string, description?: string|null}  $attributes
     */
    public function createPermission(array $attributes): Permission
    {
        $permission = $this->permissionClass()::query()->create($attributes);
        $this->cache->flush();

        return $permission;
    }

    /**
     * @param  array{slug?: string, name?: string, description?: string|null}  $attributes
     */
    public function updatePermission(Permission $permission, array $attributes): Permission
    {
        $this->assertCatalogMutable($permission->slug, 'permission');
        $permission->update($attributes);
        $this->cache->flush();

        return $permission->refresh();
    }

    public function deletePermission(Permission $permission): void
    {
        $this->assertCatalogMutable($permission->slug, 'permission');

        DB::transaction(function () use ($permission) {
            RoleGrant::query()->where('permission_id', $permission->id)->delete();
            $permission->actions()->detach();
            $permission->delete();
        });

        $this->cache->flush();
    }

    /**
     * @param  list<string>  $actionSlugs
     */
    public function syncPermissionActions(Permission $permission, array $actionSlugs): Permission
    {
        $actionIds = collect($actionSlugs)->map(function (string $slug) {
            $action = $this->actionClass()::findBySlug($slug);

            if (! $action) {
                throw AccessException::message("Action [{$slug}] does not exist.");
            }

            return $action->id;
        });

        $removedActionIds = $permission->actions()->get()->pluck('id')->diff($actionIds);

        DB::transaction(function () use ($permission, $actionIds, $removedActionIds) {
            $permission->actions()->sync($actionIds->all());

            if ($removedActionIds->isNotEmpty()) {
                RoleGrant::query()
                    ->where('permission_id', $permission->id)
                    ->whereIn('action_id', $removedActionIds)
                    ->delete();
            }
        });

        $this->cache->flush();

        return $permission->refresh()->load('actions');
    }

    /**
     * @param  array{slug: string, name: string, description?: string|null}  $attributes
     */
    public function createAction(array $attributes): Action
    {
        $action = $this->actionClass()::query()->create($attributes);
        $this->cache->flush();

        return $action;
    }

    /**
     * @param  array{slug?: string, name?: string, description?: string|null}  $attributes
     */
    public function updateAction(Action $action, array $attributes): Action
    {
        $this->assertCatalogMutable($action->slug, 'action');
        $action->update($attributes);
        $this->cache->flush();

        return $action->refresh();
    }

    public function deleteAction(Action $action): void
    {
        $this->assertCatalogMutable($action->slug, 'action');

        DB::transaction(function () use ($action) {
            RoleGrant::query()->where('action_id', $action->id)->delete();
            $action->permissions()->detach();
            $action->delete();
        });

        $this->cache->flush();
    }

    /**
     * @param  array{slug: string, name: string, description?: string|null, team_id?: int|string|null, is_super_admin?: bool}  $attributes
     */
    public function createRole(array $attributes): Role
    {
        $teamId = $this->teamsEnabled() ? $this->normalizeTeamId($attributes['team_id'] ?? $this->getTeamId()) : null;

        $role = $this->roleClass()::query()->create([
            'slug' => $attributes['slug'],
            'name' => $attributes['name'],
            'description' => $attributes['description'] ?? null,
            'team_id' => $teamId,
            'team_key' => TeamKey::from($teamId),
            'is_super_admin' => (bool) ($attributes['is_super_admin'] ?? false),
            'is_system' => false,
        ]);

        $this->cache->flush();

        return $role;
    }

    /**
     * @param  array{slug?: string, name?: string, description?: string|null}  $attributes
     */
    public function updateRole(Role $role, array $attributes): Role
    {
        if ($role->is_system) {
            throw AccessException::message('System roles cannot be updated.');
        }

        unset($attributes['is_system'], $attributes['is_super_admin'], $attributes['team_id'], $attributes['team_key']);

        $role->update($attributes);
        $this->cache->flush();

        return $role->refresh();
    }

    public function deleteRole(Role $role): void
    {
        if ($role->is_system) {
            throw AccessException::message('System roles cannot be deleted.');
        }

        $role->delete();
        $this->cache->flush();
    }

    public function flushCache(): void
    {
        $this->cache->flush();
    }

    public function catalogPairExists(string $permission, string $action): bool
    {
        return $this->cache->remember('pair:'.$permission.'.'.$action, function () use ($permission, $action) {
            $permissionModel = $this->permissionClass()::findBySlug($permission);
            $actionModel = $this->actionClass()::findBySlug($action);

            if (! $permissionModel || ! $actionModel) {
                return false;
            }

            return $permissionModel->actions()->whereKey($actionModel->id)->exists();
        });
    }

    protected function linkedPair(string $permission, string $action): array
    {
        $permissionModel = $this->permissionClass()::findBySlug($permission);
        $actionModel = $this->actionClass()::findBySlug($action);

        if (! $permissionModel) {
            throw AccessException::message("Permission [{$permission}] does not exist.");
        }

        if (! $actionModel) {
            throw AccessException::message("Action [{$action}] does not exist.");
        }

        if (! $permissionModel->actions()->whereKey($actionModel->id)->exists()) {
            throw AccessException::message("Action [{$action}] is not available for permission [{$permission}].");
        }

        return [$permissionModel, $actionModel];
    }

    protected function resolveRole(Role|string|int $role, mixed $teamId = false): Role
    {
        if ($role instanceof Role) {
            return $role;
        }

        if (is_int($role) || ctype_digit((string) $role)) {
            $found = $this->roleClass()::query()->find($role);

            if (! $found) {
                throw AccessException::message("Role [{$role}] does not exist.");
            }

            return $found;
        }

        $teamId = $this->teamsEnabled() ? $this->assignmentTeamId($teamId) : null;

        $found = $this->roleClass()::findBySlug((string) $role, $teamId)
            ?? $this->roleClass()::findBySlug((string) $role, null);

        if (! $found) {
            throw AccessException::message("Role [{$role}] does not exist.");
        }

        return $found;
    }

    protected function assignmentTeamId(mixed $teamId): int|string|null
    {
        if (! $this->teamsEnabled()) {
            return null;
        }

        if ($teamId === false) {
            return $this->getTeamId();
        }

        return $this->normalizeTeamId($teamId);
    }

    protected function assertRoleAssignable(Role $role, int|string|null $assignmentTeamId): void
    {
        if ($role->team_id !== null && (string) $role->team_id !== (string) $assignmentTeamId) {
            throw AccessException::message('This role can only be assigned inside its team.');
        }
    }

    protected function assertNotLastSuperAdmin(Model $user, ?Role $role, int|string|null $teamId): void
    {
        if (! $role?->is_super_admin) {
            return;
        }

        $remaining = UserRole::query()
            ->where('role_id', $role->id)
            ->where('team_key', TeamKey::from($teamId))
            ->where(function ($query) use ($user) {
                $query->where('model_type', '!=', $user->getMorphClass())
                    ->orWhere('model_id', '!=', $user->getKey());
            })
            ->count();

        $otherTeams = UserRole::query()
            ->where('role_id', $role->id)
            ->where('model_type', $user->getMorphClass())
            ->where('model_id', $user->getKey())
            ->where('team_key', '!=', TeamKey::from($teamId))
            ->exists();

        if ($remaining === 0 && ! $otherTeams) {
            throw AccessException::message('The last super-admin assignment cannot be removed.');
        }
    }

    protected function assertCatalogMutable(string $slug, string $type): void
    {
        $protected = $type === 'permission'
            ? config('access.manage.permission', 'access')
            : config('access.manage.action', 'manage');

        if ($slug === $protected) {
            throw AccessException::message("The system {$type} [{$slug}] cannot be changed.");
        }
    }

    protected function userCacheKey(Model $user): string
    {
        return 'user:'.$user->getMorphClass().':'.$user->getKey().':team:'.TeamKey::from($this->getTeamId());
    }

    protected function normalizeTeamId(int|string|null $teamId): int|string|null
    {
        if ($teamId === null || $teamId === '') {
            return null;
        }

        return is_numeric($teamId) ? (int) $teamId : $teamId;
    }
}
