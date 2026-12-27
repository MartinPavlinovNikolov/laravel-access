<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\AccessManager;
use LaravelAccess\Tests\TestCase;

class TeamAccessTest extends TestCase
{
    public function test_roles_are_isolated_between_teams(): void
    {
        $this->createCatalogPair('workshops', 'update');
        $this->createCatalogPair('workshops', 'view');

        $manager = $this->createRole('manager');
        $viewer = $this->createRole('viewer');
        app(AccessManager::class)->grant($manager, 'workshops', 'update');
        app(AccessManager::class)->grant($viewer, 'workshops', 'view');

        $user = $this->createUser();
        $user->assignRole($manager, 1);
        $user->assignRole($viewer, 2);

        app(AccessManager::class)->setTeamId(1);
        $this->assertTrue($user->canPerform('workshops', 'update'));
        $this->assertFalse($user->canPerform('workshops', 'view'));

        app(AccessManager::class)->setTeamId(2);
        $this->assertFalse($user->canPerform('workshops', 'update'));
        $this->assertTrue($user->canPerform('workshops', 'view'));
    }

    public function test_global_assignment_applies_in_every_team(): void
    {
        $this->createCatalogPair();
        $role = $this->createRole('auditor');
        app(AccessManager::class)->grant($role, 'workshops', 'update');

        $user = $this->createUser();
        $user->assignRole($role, null);

        app(AccessManager::class)->setTeamId(1);
        $this->assertTrue($user->canPerform('workshops', 'update'));

        app(AccessManager::class)->setTeamId(9);
        $this->assertTrue($user->canPerform('workshops', 'update'));
    }
}
