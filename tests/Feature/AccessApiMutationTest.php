<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\Models\Action;
use LaravelAccess\Models\Permission;
use LaravelAccess\Models\Role;
use LaravelAccess\Tests\Fixtures\User;
use LaravelAccess\Tests\TestCase;

class AccessApiMutationTest extends TestCase
{
    public function test_super_admin_can_show_update_and_delete_a_permission(): void
    {
        $admin = $this->createSuperAdmin();
        [$permission] = $this->createCatalogPair();

        $this->actingAs($admin)
            ->getJson('/api/access/permissions/'.$permission->id)
            ->assertOk()
            ->assertJsonPath('data.slug', 'workshops');

        $this->actingAs($admin)
            ->putJson('/api/access/permissions/'.$permission->id, [
                'name' => 'Workshop Catalog',
                'description' => 'Updated',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Workshop Catalog');

        $this->actingAs($admin)
            ->deleteJson('/api/access/permissions/'.$permission->id)
            ->assertNoContent();

        $this->assertNull(Permission::findBySlug('workshops'));
    }

    public function test_super_admin_can_show_update_and_delete_an_action(): void
    {
        $admin = $this->createSuperAdmin();
        [, $action] = $this->createCatalogPair();

        $this->actingAs($admin)
            ->getJson('/api/access/actions/'.$action->id)
            ->assertOk()
            ->assertJsonPath('data.slug', 'update');

        $this->actingAs($admin)
            ->putJson('/api/access/actions/'.$action->id, [
                'name' => 'Edit',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Edit');

        $this->actingAs($admin)
            ->deleteJson('/api/access/actions/'.$action->id)
            ->assertNoContent();

        $this->assertNull(Action::findBySlug('update'));
    }

    public function test_super_admin_can_show_update_and_delete_a_role(): void
    {
        $admin = $this->createSuperAdmin();
        $role = $this->createRole('manager', 1);

        $this->actingAs($admin)
            ->getJson('/api/access/roles/'.$role->id)
            ->assertOk()
            ->assertJsonPath('data.slug', 'manager');

        $this->actingAs($admin)
            ->putJson('/api/access/roles/'.$role->id, [
                'name' => 'Workshop Manager',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Workshop Manager');

        $this->actingAs($admin)
            ->deleteJson('/api/access/roles/'.$role->id)
            ->assertNoContent();

        $this->assertNull(Role::findBySlug('manager', 1));
    }

    public function test_system_catalog_entries_cannot_be_renamed_or_deleted_via_api(): void
    {
        $admin = $this->createSuperAdmin();
        $permission = Permission::findBySlug('access');
        $action = Action::findBySlug('manage');

        $this->actingAs($admin)
            ->putJson('/api/access/permissions/'.$permission->id, [
                'slug' => 'acl',
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson('/api/access/permissions/'.$permission->id)
            ->assertStatus(422);

        $this->actingAs($admin)
            ->putJson('/api/access/actions/'.$action->id, [
                'slug' => 'admin',
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->deleteJson('/api/access/actions/'.$action->id)
            ->assertStatus(422);
    }

    public function test_duplicate_and_invalid_slugs_are_rejected(): void
    {
        $admin = $this->createSuperAdmin();
        $this->createCatalogPair();

        $this->actingAs($admin)
            ->postJson('/api/access/permissions', [
                'slug' => 'workshops',
                'name' => 'Workshops',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);

        $this->actingAs($admin)
            ->postJson('/api/access/actions', [
                'slug' => 'Update_Now',
                'name' => 'Update Now',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_api_can_show_a_users_roles(): void
    {
        $admin = $this->createSuperAdmin();
        $role = $this->createRole('editor', 1);
        $member = $this->createUser();
        $member->assignRole($role, 1);

        $this->actingAs($admin)
            ->getJson('/api/access/users/'.$member->id.'/roles?team_id=1')
            ->assertOk()
            ->assertJsonPath('data.user_id', $member->id)
            ->assertJsonPath('data.roles.0.slug', 'editor');
    }

    protected function createSuperAdmin(): User
    {
        $admin = $this->createUser();
        $admin->assignRole('super-admin', null);

        return $admin;
    }
}
