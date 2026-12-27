<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\AccessManager;
use LaravelAccess\Exceptions\AccessException;
use LaravelAccess\Models\Action;
use LaravelAccess\Models\Permission;
use LaravelAccess\Models\RoleGrant;
use LaravelAccess\Tests\TestCase;

class CatalogMutationTest extends TestCase
{
    public function test_deleting_a_permission_removes_its_grants(): void
    {
        [$permission] = $this->createCatalogPair();
        $role = $this->createRole('manager');
        app(AccessManager::class)->grant($role, 'workshops', 'update');

        $user = $this->createUser();
        $user->assignRole($role);

        $this->assertTrue($user->canPerform('workshops', 'update'));
        $this->assertSame(1, RoleGrant::query()->where('permission_id', $permission->id)->count());

        app(AccessManager::class)->deletePermission($permission);

        $this->assertSame(0, RoleGrant::query()->where('permission_id', $permission->id)->count());
        $this->assertFalse($user->canPerform('workshops', 'update'));
    }

    public function test_deleting_an_action_removes_its_grants(): void
    {
        [, $action] = $this->createCatalogPair();
        $role = $this->createRole('manager');
        app(AccessManager::class)->grant($role, 'workshops', 'update');

        $user = $this->createUser();
        $user->assignRole($role);

        $this->assertTrue($user->canPerform('workshops', 'update'));

        app(AccessManager::class)->deleteAction($action);

        $this->assertSame(0, RoleGrant::query()->where('action_id', $action->id)->count());
        $this->assertFalse($user->canPerform('workshops', 'update'));
    }

    public function test_unlinking_an_action_from_a_permission_removes_its_grants(): void
    {
        [$permission] = $this->createCatalogPair('workshops', 'update');
        $this->createCatalogPair('workshops', 'view');

        $role = $this->createRole('manager');
        app(AccessManager::class)->grant($role, 'workshops', 'update');
        app(AccessManager::class)->grant($role, 'workshops', 'view');

        $user = $this->createUser();
        $user->assignRole($role);

        $this->assertTrue($user->canPerform('workshops', 'update'));
        $this->assertTrue($user->canPerform('workshops', 'view'));

        app(AccessManager::class)->syncPermissionActions($permission, ['view']);

        $this->assertFalse($user->canPerform('workshops', 'update'));
        $this->assertTrue($user->canPerform('workshops', 'view'));
        $this->assertFalse(
            $permission->actions()->where('slug', 'update')->exists()
        );
    }

    public function test_system_permission_cannot_be_renamed_or_deleted(): void
    {
        $permission = Permission::findBySlug('access');

        try {
            app(AccessManager::class)->updatePermission($permission, ['slug' => 'acl', 'name' => 'ACL']);
            $this->fail('The system permission should not be updated.');
        } catch (AccessException $exception) {
            $this->assertSame('The system permission [access] cannot be changed.', $exception->getMessage());
        }

        $this->expectException(AccessException::class);
        $this->expectExceptionMessage('The system permission [access] cannot be changed.');

        app(AccessManager::class)->deletePermission($permission);
    }

    public function test_system_action_cannot_be_renamed_or_deleted(): void
    {
        $action = Action::findBySlug('manage');

        try {
            app(AccessManager::class)->updateAction($action, ['slug' => 'admin', 'name' => 'Admin']);
            $this->fail('The system action should not be updated.');
        } catch (AccessException $exception) {
            $this->assertSame('The system action [manage] cannot be changed.', $exception->getMessage());
        }

        $this->expectException(AccessException::class);
        $this->expectExceptionMessage('The system action [manage] cannot be changed.');

        app(AccessManager::class)->deleteAction($action);
    }

    public function test_sync_permission_actions_rejects_an_unknown_action(): void
    {
        [$permission] = $this->createCatalogPair();

        $this->expectException(AccessException::class);
        $this->expectExceptionMessage('Action [publish] does not exist.');

        app(AccessManager::class)->syncPermissionActions($permission, ['publish']);
    }
}
