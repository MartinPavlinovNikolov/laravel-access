<?php

namespace LaravelAccess\Console;

use Illuminate\Console\Command;
use LaravelAccess\Models\Action;
use LaravelAccess\Models\Permission;
use LaravelAccess\Models\Role;
use LaravelAccess\Models\RoleGrant;

class DoctorCommand extends Command
{
    protected $signature = 'access:doctor';

    protected $description = 'Report unused permissions, actions, and roles';

    public function handle(): int
    {
        $permissionsWithoutActions = Permission::query()->doesntHave('actions')->pluck('slug');
        $actionsWithoutPermissions = Action::query()->doesntHave('permissions')->pluck('slug');
        $grantedPermissionIds = RoleGrant::query()->pluck('permission_id')->unique();
        $grantedActionIds = RoleGrant::query()->pluck('action_id')->unique();
        $permissionsWithoutGrants = Permission::query()->whereNotIn('id', $grantedPermissionIds)->pluck('slug');
        $actionsWithoutGrants = Action::query()->whereNotIn('id', $grantedActionIds)->pluck('slug');
        $rolesWithoutUsers = Role::query()->doesntHave('assignments')->pluck('slug');

        $this->report('Permissions without actions', $permissionsWithoutActions->all());
        $this->report('Actions not linked to a permission', $actionsWithoutPermissions->all());
        $this->report('Permissions without grants', $permissionsWithoutGrants->all());
        $this->report('Actions without grants', $actionsWithoutGrants->all());
        $this->report('Roles without users', $rolesWithoutUsers->all());

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $items
     */
    protected function report(string $title, array $items): void
    {
        $this->components->twoColumnDetail($title, (string) count($items));

        foreach ($items as $item) {
            $this->line('  - '.$item);
        }
    }
}
