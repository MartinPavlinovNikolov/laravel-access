<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\AccessManager;
use LaravelAccess\Tests\TestCase;

class AuthorizationTest extends TestCase
{
    public function test_user_without_roles_cannot_perform_an_action(): void
    {
        $this->createCatalogPair();
        $user = $this->createUser();

        $this->assertFalse($user->canPerform('workshops', 'update'));
        $this->assertFalse($user->can('workshops.update'));
    }

    public function test_role_grant_allows_the_paired_action(): void
    {
        $this->createCatalogPair();
        $role = $this->createRole('manager');
        app(AccessManager::class)->grant($role, 'workshops', 'update');

        $user = $this->createUser();
        $user->assignRole($role);

        $this->assertTrue($user->canPerform('workshops', 'update'));
        $this->assertTrue($user->can('workshops.update'));
        $this->assertFalse($user->canPerform('workshops', 'delete'));
    }

    public function test_multiple_roles_union_their_grants(): void
    {
        $this->createCatalogPair('workshops', 'update');
        $this->createCatalogPair('workshops', 'view');

        $editor = $this->createRole('editor');
        $viewer = $this->createRole('viewer');
        app(AccessManager::class)->grant($editor, 'workshops', 'update');
        app(AccessManager::class)->grant($viewer, 'workshops', 'view');

        $user = $this->createUser();
        $user->syncRoles([$editor, $viewer]);

        $this->assertTrue($user->canPerform('workshops', 'update'));
        $this->assertTrue($user->canPerform('workshops', 'view'));
    }

    public function test_super_admin_bypasses_checks(): void
    {
        $this->createCatalogPair();
        $user = $this->createUser();
        $user->assignRole('super-admin', null);

        $this->assertTrue($user->isSuperAdmin());
        $this->assertTrue($user->canPerform('workshops', 'update'));
        $this->assertTrue($user->can('workshops.update'));
    }

    public function test_cannot_grant_an_action_that_is_not_linked_to_the_permission(): void
    {
        $this->createCatalogPair('workshops', 'update');
        $this->createCatalogPair('users', 'delete');
        $role = $this->createRole('manager');

        $this->expectExceptionMessage('Action [delete] is not available for permission [workshops].');

        app(AccessManager::class)->grant($role, 'workshops', 'delete');
    }

    public function test_cache_is_invalidated_after_grants_change(): void
    {
        $this->createCatalogPair();
        $role = $this->createRole('manager');
        $user = $this->createUser();
        $user->assignRole($role);

        $this->assertFalse($user->canPerform('workshops', 'update'));

        app(AccessManager::class)->grant($role, 'workshops', 'update');

        $this->assertTrue($user->canPerform('workshops', 'update'));
    }
}
