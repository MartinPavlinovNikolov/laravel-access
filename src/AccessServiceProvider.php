<?php

namespace LaravelAccess;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use LaravelAccess\Console\AssignSuperAdminCommand;
use LaravelAccess\Console\DoctorCommand;
use LaravelAccess\Console\InstallCommand;
use LaravelAccess\Http\Middleware\CheckAccess;
use LaravelAccess\Http\Middleware\EnsureCanManageAccess;
use LaravelAccess\Http\Middleware\SetAccessTeam;

class AccessServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/access.php', 'access');

        $this->app->singleton(AccessCache::class);
        $this->app->singleton(AccessManager::class);
    }

    public function boot(): void
    {
        $this->registerPublishing();
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->registerMiddleware();
        $this->registerGate();
        $this->registerRoutes();
        $this->registerCommands();
    }

    protected function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/access.php' => config_path('access.php'),
        ], 'access-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path('migrations'),
        ], 'access-migrations');
    }

    protected function registerMiddleware(): void
    {
        $router = $this->app['router'];

        $router->aliasMiddleware('access', CheckAccess::class);
        $router->aliasMiddleware('access.manage', EnsureCanManageAccess::class);
        $router->aliasMiddleware('access.team', SetAccessTeam::class);
    }

    protected function registerGate(): void
    {
        Gate::before(function ($user, string $ability) {
            if (! is_object($user) || ! method_exists($user, 'canPerform')) {
                return null;
            }

            return app(AccessManager::class)->checkAbility($user, $ability);
        });
    }

    protected function registerRoutes(): void
    {
        if (! config('access.api.enabled', true)) {
            return;
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/api.php');
    }

    protected function registerCommands(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->commands([
            InstallCommand::class,
            DoctorCommand::class,
            AssignSuperAdminCommand::class,
        ]);
    }
}
