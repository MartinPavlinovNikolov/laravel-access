## Laravel Access

This package provides roles, permissions, and actions for Laravel. A permission is a resource (`workshops`). An action is a verb (`update`). Roles receive permission + action grants. Users receive roles only.

### Conventions

- Add `LaravelAccess\Concerns\HasAccess` to the authenticatable user model.
- Check access with `$user->canPerform('workshops', 'update')` or `$user->can('workshops.update')`.
- Keep record-level rules in Laravel policies.
- Do not use Spatie Permission APIs such as `givePermissionTo()` or `hasPermissionTo()`.
- Do not assign permissions or actions directly to a user.

### Teams

Teams are enabled by default. Resolve the current team in a service provider.

@verbatim
<code-snippet name="Resolve the current access team" lang="php">
use LaravelAccess\Facades\Access;

Access::resolveTeamUsing(function () {
    return auth()->user()?->current_workshop_id;
});
</code-snippet>
@endverbatim

- `team_id = null` is a global assignment.
- `team_id = false` means the current team. This is the default for role assignment.
- A team-scoped role can only be assigned inside that team.

### Usage

@verbatim
<code-snippet name="Assign a role and check access" lang="php">
$user->assignRole('manager', 1);

$user->canPerform('workshops', 'update');
$user->can('workshops.update');
</code-snippet>
@endverbatim

Protect routes with `access:workshops.update`. Super-admin bypasses catalog checks. Do not delete or rename the system `super-admin` role or the `access.manage` catalog entries.
