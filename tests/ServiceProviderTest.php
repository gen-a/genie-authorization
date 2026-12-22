<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Http\Middleware\PermissionMiddleware;
use Genie\Authorization\Http\Middleware\RoleMiddleware;
use Genie\Authorization\Http\Middleware\RoleOrPermissionMiddleware;
use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Tests\Fixtures\User;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Test;

class ServiceProviderTest extends TestCase
{
    #[Test]
    public function it_merges_the_default_configuration(): void
    {
        self::assertSame('authorization_roles', config('authorization.tables.roles'));
        self::assertSame('users', config('authorization.user.table'));
        self::assertSame('bigint', config('authorization.user.key_type'));
    }

    #[Test]
    public function it_registers_the_package_middleware_aliases(): void
    {
        $aliases = $this->app->make(Router::class)->getMiddleware();

        self::assertSame(RoleMiddleware::class, $aliases['role'] ?? null);
        self::assertSame(PermissionMiddleware::class, $aliases['permission'] ?? null);
        self::assertSame(RoleOrPermissionMiddleware::class, $aliases['role_or_permission'] ?? null);
    }

    #[Test]
    public function it_authorizes_database_permissions_through_laravel_gate(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $permission = Permission::query()->create([
            'name' => 'Publish articles',
            'slug' => 'articles.publish',
        ]);

        $role->permissions()->attach($permission);
        $user->assignRole($role);

        self::assertTrue(Gate::forUser($user)->allows('articles.publish'));
        self::assertFalse(Gate::forUser($user)->allows('articles.delete'));
    }

    #[Test]
    public function it_does_not_override_explicit_gate_definitions(): void
    {
        Permission::query()->create([
            'name' => 'Publish articles',
            'slug' => 'articles.publish',
        ]);

        Gate::define('articles.publish', static fn (): bool => true);

        $user = User::query()->create(['name' => 'Test User']);

        self::assertTrue(Gate::forUser($user)->allows('articles.publish'));
    }
}
