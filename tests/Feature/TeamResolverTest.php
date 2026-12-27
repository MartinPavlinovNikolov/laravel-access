<?php

namespace LaravelAccess\Tests\Feature;

use LaravelAccess\AccessManager;
use LaravelAccess\Tests\TestCase;

class TeamResolverTest extends TestCase
{
    public function test_resolve_team_using_is_read_on_every_check_without_set_team_id(): void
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

        $currentTeam = 1;
        $access = app(AccessManager::class);
        $access->forgetCachedTeam();
        $access->resolveTeamUsing(function () use (&$currentTeam) {
            return $currentTeam;
        });

        $this->assertTrue($user->canPerform('workshops', 'update'));
        $this->assertFalse($user->canPerform('workshops', 'view'));

        $currentTeam = 2;

        $this->assertFalse($user->canPerform('workshops', 'update'));
        $this->assertTrue($user->canPerform('workshops', 'view'));
    }

    public function test_assignments_ignore_teams_when_teams_are_disabled(): void
    {
        config(['access.teams' => false]);

        $access = app(AccessManager::class);
        $access->forgetCachedTeam();
        $access->setTeamId(9);

        $this->createCatalogPair();
        $role = $this->createRole('manager');
        $access->grant($role, 'workshops', 'update');

        $user = $this->createUser();
        $user->assignRole($role);

        $this->assertNull($access->getTeamId());
        $this->assertTrue($user->hasRole('manager'));
        $this->assertTrue($user->canPerform('workshops', 'update'));
    }
}
