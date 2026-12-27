<?php

namespace LaravelAccess\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use LaravelAccess\AccessManager;
use LaravelAccess\Tests\TestCase;

class MiddlewareTest extends TestCase
{
    public function test_access_middleware_allows_a_granted_user(): void
    {
        $this->createCatalogPair();
        $role = $this->createRole('manager');
        app(AccessManager::class)->grant($role, 'workshops', 'update');

        $user = $this->createUser();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get('/access-middleware-check')
            ->assertOk()
            ->assertSee('ok');
    }

    public function test_access_middleware_forbids_a_user_without_the_grant(): void
    {
        $this->createCatalogPair();
        $user = $this->createUser();

        $this->actingAs($user)
            ->get('/access-middleware-check')
            ->assertForbidden();
    }

    public function test_gate_does_not_steal_non_catalog_abilities(): void
    {
        Gate::define('update', fn () => true);

        $user = $this->createUser();

        $this->assertTrue($user->can('update', $user));
        $this->assertFalse($user->can('workshops.update'));
    }

    public function test_remove_role_and_revoke_clear_cached_access(): void
    {
        $this->createCatalogPair();
        $role = $this->createRole('manager');
        app(AccessManager::class)->grant($role, 'workshops', 'update');

        $user = $this->createUser();
        $user->assignRole($role);

        $this->assertTrue($user->hasRole('manager'));
        $this->assertTrue($user->canPerform('workshops', 'update'));

        app(AccessManager::class)->revoke($role, 'workshops', 'update');
        $this->assertFalse($user->canPerform('workshops', 'update'));

        app(AccessManager::class)->grant($role, 'workshops', 'update');
        $this->assertTrue($user->canPerform('workshops', 'update'));

        $user->removeRole($role);
        $this->assertFalse($user->hasRole('manager'));
        $this->assertFalse($user->canPerform('workshops', 'update'));
    }
}
