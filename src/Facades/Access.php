<?php

namespace LaravelAccess\Facades;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Facade;
use LaravelAccess\AccessManager;
use LaravelAccess\Models\Action;
use LaravelAccess\Models\Permission;
use LaravelAccess\Models\Role;
use LaravelAccess\Models\RoleGrant;

/**
 * @method static bool teamsEnabled()
 * @method static void resolveTeamUsing(Closure $resolver)
 * @method static void setTeamId(int|string|null $teamId)
 * @method static int|string|null getTeamId()
 * @method static void forgetCachedTeam()
 * @method static string permissionClass()
 * @method static string actionClass()
 * @method static string roleClass()
 * @method static bool check(Model $user, string $permission, string $action)
 * @method static bool|null checkAbility(Model $user, string $ability)
 * @method static bool isSuperAdmin(Model $user)
 * @method static bool canManage(Model $user)
 * @method static list<string> abilitiesFor(Model $user)
 * @method static Collection<int, Role> rolesFor(Model $user)
 * @method static void assignRole(Model $user, Role|string $role, mixed $teamId = false)
 * @method static void removeRole(Model $user, Role|string $role, mixed $teamId = false)
 * @method static void syncRoles(Model $user, array $roles, mixed $teamId = false)
 * @method static RoleGrant grant(Role $role, string $permission, string $action)
 * @method static void revoke(Role $role, string $permission, string $action)
 * @method static void syncGrants(Role $role, array $grants)
 * @method static Permission createPermission(array $attributes)
 * @method static Permission updatePermission(Permission $permission, array $attributes)
 * @method static void deletePermission(Permission $permission)
 * @method static Permission syncPermissionActions(Permission $permission, array $actionSlugs)
 * @method static Action createAction(array $attributes)
 * @method static Action updateAction(Action $action, array $attributes)
 * @method static void deleteAction(Action $action)
 * @method static Role createRole(array $attributes)
 * @method static Role updateRole(Role $role, array $attributes)
 * @method static void deleteRole(Role $role)
 * @method static void flushCache()
 * @method static bool catalogPairExists(string $permission, string $action)
 *
 * @see AccessManager
 */
class Access extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AccessManager::class;
    }
}
