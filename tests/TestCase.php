<?php

namespace LaravelAccess\Tests;

use LaravelAccess\AccessManager;
use LaravelAccess\AccessServiceProvider;
use LaravelAccess\Models\Action;
use LaravelAccess\Models\Permission;
use LaravelAccess\Models\Role;
use LaravelAccess\Tests\Fixtures\User;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [AccessServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('auth.providers.users.model', User::class);
        $app['config']->set('access.teams', true);
        $app['config']->set('access.api.middleware', ['api', 'auth']);
        $app['config']->set('access.cache.store', 'array');
    }

    protected function defineDatabaseMigrations(): void
    {
        $this->loadLaravelMigrations();
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function defineRoutes($router): void
    {
        $router->middleware(['auth', 'access:workshops.update'])
            ->get('/access-middleware-check', fn () => response('ok'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        app(AccessManager::class)->setTeamId(1);
    }

    protected function createUser(array $attributes = []): User
    {
        return User::query()->create(array_merge([
            'name' => 'Test User',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password',
        ], $attributes));
    }

    protected function createCatalogPair(string $permission = 'workshops', string $action = 'update'): array
    {
        $permissionModel = Permission::query()->firstOrCreate(
            ['slug' => $permission],
            ['name' => ucfirst($permission)],
        );

        $actionModel = Action::query()->firstOrCreate(
            ['slug' => $action],
            ['name' => ucfirst($action)],
        );

        $permissionModel->actions()->syncWithoutDetaching([$actionModel->id]);

        app(AccessManager::class)->flushCache();

        return [$permissionModel, $actionModel];
    }

    protected function createRole(string $slug, ?int $teamId = null): Role
    {
        return Role::query()->create([
            'slug' => $slug,
            'name' => ucfirst($slug),
            'team_id' => $teamId,
            'team_key' => $teamId === null ? '' : (string) $teamId,
        ]);
    }
}
