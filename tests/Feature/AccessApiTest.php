<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\AccessManager;
use LaravelAccess\Models\Permission;
use LaravelAccess\Models\Role;
use LaravelAccess\Tests\TestCase;

class AccessApiTest extends TestCase
{
    public function test_guest_cannot_manage_access(): void
    {
        $this->getJson('/api/access/permissions')->assertUnauthorized();
    }

    public function test_user_without_manage_permission_is_forbidden(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->getJson('/api/access/permissions')
            ->assertForbidden();
    }

    public function test_super_admin_can_create_catalog_entries_and_grant_them(): void
    {
        $admin = $this->createUser(['email' => 'admin@example.com']);
        $admin->assignRole('super-admin', null);

        $this->actingAs($admin)
            ->postJson('/api/access/permissions', [
                'slug' => 'workshops',
                'name' => 'Workshops',
            ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'workshops');

        $this->actingAs($admin)
            ->postJson('/api/access/actions', [
                'slug' => 'update',
                'name' => 'Update',
            ])
            ->assertCreated();

        $permission = Permission::findBySlug('workshops');

        $this->actingAs($admin)
            ->putJson('/api/access/permissions/'.$permission->id.'/actions', [
                'actions' => ['update'],
            ])
            ->assertOk()
            ->assertJsonPath('data.actions.0.slug', 'update');

        $this->actingAs($admin)
            ->postJson('/api/access/roles', [
                'slug' => 'manager',
                'name' => 'Manager',
                'team_id' => 1,
            ])
            ->assertCreated()
            ->assertJsonPath('data.slug', 'manager');

        $role = Role::findBySlug('manager', 1);

        $this->actingAs($admin)
            ->putJson('/api/access/roles/'.$role->id.'/grants', [
                'grants' => [
                    ['permission' => 'workshops', 'action' => 'update'],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.grants.0.permission', 'workshops');

        $member = $this->createUser();

        $this->actingAs($admin)
            ->putJson('/api/access/users/'.$member->id.'/roles', [
                'roles' => ['manager'],
                'team_id' => 1,
            ])
            ->assertOk();

        app(AccessManager::class)->setTeamId(1);
        $this->assertTrue($member->fresh()->canPerform('workshops', 'update'));
    }

    public function test_granting_an_unlinked_action_is_rejected(): void
    {
        $admin = $this->createUser();
        $admin->assignRole('super-admin', null);
        $this->createCatalogPair('workshops', 'view');
        $this->createCatalogPair('users', 'delete');
        $role = $this->createRole('manager', 1);

        $this->actingAs($admin)
            ->putJson('/api/access/roles/'.$role->id.'/grants', [
                'grants' => [
                    ['permission' => 'workshops', 'action' => 'delete'],
                ],
            ])
            ->assertStatus(422);
    }

    public function test_system_role_cannot_be_deleted(): void
    {
        $admin = $this->createUser();
        $admin->assignRole('super-admin', null);
        $role = Role::findBySlug('super-admin');

        $this->actingAs($admin)
            ->deleteJson('/api/access/roles/'.$role->id)
            ->assertStatus(422);
    }

    public function test_last_super_admin_cannot_be_removed(): void
    {
        $admin = $this->createUser();
        $admin->assignRole('super-admin', null);

        $this->actingAs($admin)
            ->putJson('/api/access/users/'.$admin->id.'/roles', [
                'roles' => [],
                'team_id' => null,
            ])
            ->assertStatus(422);
    }

    public function test_user_with_manage_permission_can_list_roles(): void
    {
        $role = $this->createRole('access-manager');
        app(AccessManager::class)->grant($role, 'access', 'manage');

        $user = $this->createUser();
        $user->assignRole($role);

        $this->actingAs($user)
            ->getJson('/api/access/roles')
            ->assertOk();
    }
}
