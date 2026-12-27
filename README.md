# Laravel Access

Standalone roles, permissions, and actions for Laravel 13.

A **permission** is a resource (`workshops`, `users`). An **action** is a verb (`view`, `create`, `update`, `delete`). A **role** receives permission + action pairs. Users receive roles only. Optional teams let the same user hold different roles in different workshops or organizations.

Coding agents should read [`AGENTS.md`](AGENTS.md). Laravel Boost loads the package guideline from `resources/boost/guidelines/core.blade.php` when a host app runs `php artisan boost:install`.

## Requirements

- PHP 8.3+
- Laravel 13

## Installation

```bash
composer require martinpavlinovnikolov/laravel-access
php artisan access:install
php artisan migrate
```

`access:install` publishes `config/access.php` and the package migrations. The service provider also loads the package migrations, so `php artisan migrate` works even if you skip publishing them.

Add the trait to your user model:

```php
use LaravelAccess\Concerns\HasAccess;

class User extends Authenticatable
{
    use HasAccess;
}
```

Assign the seeded super-admin role:

```bash
php artisan access:assign-super-admin admin@example.com
```

## Teams

Teams are enabled by default. Resolve the current team in a service provider:

```php
use LaravelAccess\Facades\Access;

Access::resolveTeamUsing(function () {
    return auth()->user()?->current_workshop_id;
});
```

Or set it per request:

```php
Access::setTeamId($workshop->id);
```

Route middleware can take the team from a route or request attribute:

```php
Route::middleware('access.team:workshop')->group(function () {
    //
});
```

Disable teams in `config/access.php` with `'teams' => false`.

A global assignment (`team_id = null`) applies in every team. A team assignment applies only in that team. Passing `false`, which is the default on `assignRole()`, `removeRole()`, and `syncRoles()`, uses the current team.

A team-scoped role can only be assigned inside that team.

## Checking access

```php
$user->canPerform('workshops', 'update');
$user->can('workshops.update');
$user->hasRole('manager');
$user->isSuperAdmin();
```

Route middleware:

```php
Route::put('/workshops/{workshop}', UpdateWorkshop::class)
    ->middleware('access:workshops.update');
```

Super-admin bypasses catalog checks. Record-level rules, such as "only my workshop", stay in Laravel policies. `$user->can('update', $model)` still reaches those policies when `update` is not a catalog pair.

## Managing access from PHP

```php
use LaravelAccess\Facades\Access;
use LaravelAccess\Models\Permission;

$permission = Access::createPermission([
    'slug' => 'workshops',
    'name' => 'Workshops',
]);

Access::createAction([
    'slug' => 'update',
    'name' => 'Update',
]);

Access::syncPermissionActions($permission, ['view', 'update']);

$role = Access::createRole([
    'slug' => 'manager',
    'name' => 'Manager',
    'team_id' => 1,
]);

Access::grant($role, 'workshops', 'update');
Access::syncGrants($role, [
    ['permission' => 'workshops', 'action' => 'view'],
    ['permission' => 'workshops', 'action' => 'update'],
]);

$user->assignRole('manager', 1);
$user->syncRoles(['manager', 'viewer'], 1);
```

Catalog slugs must match `/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/`.

The catalog is stored in the database. Super-admins and users with `access.manage` can create, rename, and delete permissions and actions without a deploy.

The system `access` permission, `manage` action, and `super-admin` role cannot be renamed or deleted. The last super-admin assignment cannot be removed.

Deleting a permission or action, or unlinking an action from a permission, also removes the related grants.

## Configuration

Publish the config with `php artisan vendor:publish --tag=access-config`.

| Key | Default | Purpose |
| --- | --- | --- |
| `teams` | `true` | Scope assignments to the current team |
| `tables.*` | `access_*` | Table names |
| `models.*` | package models | Swap permission, action, or role models |
| `super_admin_role` | `super-admin` | Role that bypasses checks |
| `manage.permission` / `manage.action` | `access` / `manage` | Ability required to manage the catalog |
| `cache.enabled` | `true` | Cache abilities per user and team |
| `cache.store` | `null` | Cache store, or the default store |
| `cache.expiration_time` | `1440` | Cache lifetime in minutes |
| `api.enabled` | `true` | Register the JSON API |
| `api.prefix` | `api/access` | API prefix |
| `api.middleware` | `api`, `auth` | Middleware before `access.manage` |

If you change grants or assignments by writing to the tables directly, flush the cache:

```php
Access::flushCache();
```

## JSON API

Default prefix: `/api/access`. Default middleware: `api`, `auth`, and `access.manage`. Disable it with `'api.enabled' => false`.

| Method | Path | Purpose |
| --- | --- | --- |
| GET/POST | `/permissions` | List or create permissions |
| GET/PUT/DELETE | `/permissions/{permission}` | Show, update, or delete a permission |
| PUT | `/permissions/{permission}/actions` | Sync actions available for a permission |
| GET/POST | `/actions` | List or create actions |
| GET/PUT/DELETE | `/actions/{action}` | Show, update, or delete an action |
| GET/POST | `/roles` | List or create roles |
| GET/PUT/DELETE | `/roles/{role}` | Show, update, or delete a role |
| PUT | `/roles/{role}/grants` | Sync the role matrix |
| GET/PUT | `/users/{user}/roles` | Show or sync a user's roles |

Example grant payload:

```json
{
  "grants": [
    { "permission": "workshops", "action": "view" },
    { "permission": "workshops", "action": "update" }
  ]
}
```

`GET /users/{user}/roles` accepts `team_id` as a query parameter. `PUT /users/{user}/roles` accepts `roles` and optional `team_id`.

## Artisan

```bash
php artisan access:install
php artisan access:assign-super-admin 1
php artisan access:doctor
```

`access:doctor` lists permissions, actions, and roles that are unused.

## Testing a host application

Migrate the package tables, create the catalog pair, set the current team, then assign a role:

```php
Access::setTeamId(1);

$permission = Access::createPermission(['slug' => 'workshops', 'name' => 'Workshops']);
Access::createAction(['slug' => 'update', 'name' => 'Update']);
Access::syncPermissionActions($permission, ['update']);

$role = Access::createRole([
    'slug' => 'manager',
    'name' => 'Manager',
    'team_id' => 1,
]);
Access::grant($role, 'workshops', 'update');

$user->assignRole($role, 1);

$this->assertTrue($user->canPerform('workshops', 'update'));
```

## Testing the package

```bash
composer install
vendor/bin/phpunit
vendor/bin/pint --test
```

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## Security

See [SECURITY.md](SECURITY.md). Report vulnerabilities privately.

## License

MIT
