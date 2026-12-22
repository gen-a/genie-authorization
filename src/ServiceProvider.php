<?php

declare(strict_types=1);

namespace Genie\Authorization;

use Genie\Authorization\Events\AuthorizationRelationChanged;
use Genie\Authorization\Http\Middleware\PermissionMiddleware;
use Genie\Authorization\Http\Middleware\RoleMiddleware;
use Genie\Authorization\Http\Middleware\RoleOrPermissionMiddleware;
use Genie\Authorization\Models\Permission;
use Genie\Authorization\Support\AuthorizationCache;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider as LaravelServiceProvider;

class ServiceProvider extends LaravelServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__ . '/../config/authorization.php',
            'authorization'
        );
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        $this->registerPermissionGates();
        $this->registerAuthorizationCacheInvalidation();
        $this->registerMiddlewareAliases();

        if (config('authorization.admin_api.enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        }

        if (config('authorization.user_api.enabled', false)) {
            $this->loadRoutesFrom(__DIR__ . '/../routes/user.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../config/authorization.php' => config_path('authorization.php'),
            ], 'authorization-config');

            $this->publishes([
                __DIR__ . '/../database/migrations' => database_path('migrations'),
            ], 'authorization-migrations');
        }
    }

    /**
     * Invalidate cached permissions whenever an authorization relationship changes.
     */
    protected function registerAuthorizationCacheInvalidation(): void
    {
        Event::listen(AuthorizationRelationChanged::class, static function (): void {
            // Invalidate even while caching is disabled so re-enabling it cannot
            // resurrect entries created before the disabled period.
            AuthorizationCache::invalidate();
        });
    }

    /**
     * Register the package middleware aliases with Laravel's router.
     */
    protected function registerMiddlewareAliases(): void
    {
        $router = $this->app->make(Router::class);

        $router->aliasMiddleware('role', RoleMiddleware::class);
        $router->aliasMiddleware('permission', PermissionMiddleware::class);
        $router->aliasMiddleware('role_or_permission', RoleOrPermissionMiddleware::class);
    }

    /**
     * Register database-backed permissions as fallback Gate abilities.
     *
     * Explicit Gate definitions and policies take precedence because this is
     * an after callback and only supplies a result when authorization is
     * otherwise undecided.
     */
    protected function registerPermissionGates(): void
    {
        Gate::after(static function ($user, string $ability): ?bool {
            if ($user === null || ! method_exists($user, 'hasPermission')) {
                return null;
            }

            if (! Permission::query()->where('slug', $ability)->exists()) {
                return null;
            }

            return $user->hasPermission($ability);
        });
    }
}
