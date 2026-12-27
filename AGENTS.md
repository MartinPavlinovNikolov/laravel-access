# Laravel Access

Instructions for coding agents working in this package or installing it into a Laravel application.

## What this package is

Laravel Access is a standalone RBAC package for Laravel 13.

- A **permission** is a resource: `workshops`, `users`, `access`.
- An **action** is a verb: `view`, `create`, `update`, `delete`, `manage`.
- A **role** receives permission + action pairs (grants).
- A **user** receives roles only. Never assign permissions or actions directly to a user.
- Record-level rules such as "only my workshop" stay in Laravel policies.

Do not copy Spatie Permission APIs. This package has no `givePermissionTo()`, `hasPermissionTo()`, or `assignPermission()`.

## Install into a host application

```bash
composer require martinpavlinovnikolov/laravel-access
php artisan access:install
php artisan migrate
php artisan access:assign-super-admin admin@example.com
```

Add the trait to the authenticatable user model:

```php
use LaravelAccess\Concerns\HasAccess;

class User extends Authenticatable
{
    use HasAccess;
}
```

The service provider and `Access` facade are auto-discovered.

## Teams

Teams are enabled by default. The host application must resolve the current team, or every check runs with a null team.

```php
use LaravelAccess\Facades\Access;

Access::resolveTeamUsing(function () {
    return auth()->user()?->current_workshop_id;
});
```

You may also call `Access::setTeamId($id)` or use middleware `access.team:workshop`.

- `team_id = null` is a global assignment and applies in every team.
- `team_id = false` means "use the current team". This is the default on `assignRole()`, `removeRole()`, and `syncRoles()`.
- A team-scoped role can only be assigned inside that team.
- Disable teams with `'teams' => false` in `config/access.php`.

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

Super-admin bypasses catalog checks. `$user->can('update', $model)` still goes through Laravel policies when the ability is not a catalog pair.

## Managing the catalog

```php
$permission = Access::createPermission(['slug' => 'workshops', 'name' => 'Workshops']);
$action = Access::createAction(['slug' => 'update', 'name' => 'Update']);
Access::syncPermissionActions($permission, ['view', 'update']);

$role = Access::createRole([
    'slug' => 'manager',
    'name' => 'Manager',
    'team_id' => 1,
]);

Access::syncGrants($role, [
    ['permission' => 'workshops', 'action' => 'view'],
    ['permission' => 'workshops', 'action' => 'update'],
]);

$user->assignRole('manager', 1);
$user->syncRoles(['manager', 'viewer'], 1);
```

Slugs must match `/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/`.

## Hard rules

- Do not delete or rename the system `super-admin` role.
- Do not delete or rename the `access` permission or the `manage` action.
- Do not remove the last super-admin assignment.
- Grant only actions that are linked to that permission.
- Keep host application code in `App\`. Do not copy package classes into the app.
- After changing grants or assignments in custom code, the package flushes its cache. If you write to the tables directly, call `Access::flushCache()`.

## JSON API

Default prefix: `/api/access`. Callers need `access.manage` or super-admin. Disable the API with `'api.enabled' => false`.

## Tests

```bash
composer install
vendor/bin/phpunit
vendor/bin/pint --test
```

When testing a host application, migrate the package tables, set the current team, then assign roles. Do not assert against package internals.
