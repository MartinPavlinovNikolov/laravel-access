<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\AccessManager;
use LaravelAccess\Exceptions\AccessException;
use LaravelAccess\Models\Role;
use LaravelAccess\Tests\TestCase;

class RoleAssignmentTest extends TestCase
{
    public function test_has_role_tracks_assign_and_remove(): void
    {
        $role = $this->createRole('editor');
        $user = $this->createUser();

        $this->assertFalse($user->hasRole('editor'));

        $user->assignRole($role);
        $this->assertTrue($user->hasRole('editor'));
        $this->assertTrue($user->hasRole($role));

        $user->removeRole('editor');
        $this->assertFalse($user->hasRole('editor'));
    }

    public function test_team_scoped_role_cannot_be_assigned_in_another_team(): void
    {
        $role = $this->createRole('local-manager', 1);
        $user = $this->createUser();

        $this->expectException(AccessException::class);
        $this->expectExceptionMessage('This role can only be assigned inside its team.');

        $user->assignRole($role, 2);
    }

    public function test_team_scoped_super_admin_only_applies_in_its_team(): void
    {
        $this->createCatalogPair();

        $role = Role::query()->create([
            'slug' => 'team-admin',
            'name' => 'Team Admin',
            'team_id' => 1,
            'team_key' => '1',
            'is_super_admin' => true,
            'is_system' => false,
        ]);

        $user = $this->createUser();
        $user->assignRole($role, 1);

        app(AccessManager::class)->setTeamId(1);
        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->canPerform('workshops', 'update'));

        app(AccessManager::class)->setTeamId(2);
        $this->assertFalse($user->isSuperAdmin());
        $this->assertFalse($user->canPerform('workshops', 'update'));
    }

    public function test_last_super_admin_cannot_be_removed_via_php_api(): void
    {
        $user = $this->createUser();
        $user->assignRole('super-admin', null);

        $this->expectException(AccessException::class);
        $this->expectExceptionMessage('The last super-admin assignment cannot be removed.');

        $user->removeRole('super-admin', null);
    }
}
