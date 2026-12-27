<?php

namespace LaravelAccess\Console;

use Illuminate\Console\Command;
use LaravelAccess\AccessManager;
use LaravelAccess\Models\Role;

class AssignSuperAdminCommand extends Command
{
    protected $signature = 'access:assign-super-admin {user : The user id or email} {--team= : Optional team id}';

    protected $description = 'Assign the system super-admin role to a user';

    public function handle(AccessManager $access): int
    {
        $userModel = config('auth.providers.users.model');
        $identifier = (string) $this->argument('user');

        $user = $userModel::query()
            ->whereKey($identifier)
            ->orWhere('email', $identifier)
            ->first();

        if (! $user) {
            $this->components->error('User not found.');

            return self::FAILURE;
        }

        if (! method_exists($user, 'assignRole')) {
            $this->components->error('The user model must use the HasAccess trait.');

            return self::FAILURE;
        }

        $role = Role::findBySlug((string) config('access.super_admin_role', 'super-admin'));

        if (! $role) {
            $this->components->error('The super-admin role is missing. Run migrations first.');

            return self::FAILURE;
        }

        $teamId = $this->option('team');
        $access->assignRole($user, $role, $teamId !== null && $teamId !== '' ? $teamId : null);

        $this->components->info("Assigned super-admin to {$user->email}.");

        return self::SUCCESS;
    }
}
