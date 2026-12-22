<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Tests\Fixtures\User;
use PHPUnit\Framework\Attributes\Test;

class AuthorizationCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'array']);
    }

    #[Test]
    public function it_invalidates_cached_permissions_when_user_roles_change(): void
    {
        $user = User::query()->create(['name' => 'Cache User']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $permission = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);
        $role->assignPermissions($permission);

        self::assertFalse($user->hasPermission('articles.publish'));

        $user->assignRole($role);

        self::assertTrue($user->hasPermission('articles.publish'));
    }

    #[Test]
    public function it_invalidates_cached_permissions_when_direct_permissions_change(): void
    {
        $user = User::query()->create(['name' => 'Cache User']);
        $permission = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);

        self::assertFalse($user->hasPermission('articles.publish'));

        $user->givePermissionTo($permission);

        self::assertTrue($user->hasPermission('articles.publish'));
    }

    #[Test]
    public function it_invalidates_cached_permissions_when_role_permissions_change(): void
    {
        $user = User::query()->create(['name' => 'Cache User']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $permission = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);
        $user->assignRole($role);

        self::assertFalse($user->hasPermission('articles.publish'));

        $role->assignPermissions($permission);

        self::assertTrue($user->hasPermission('articles.publish'));
    }

    #[Test]
    public function it_can_disable_the_authorization_cache(): void
    {
        config(['authorization.cache.enabled' => false]);

        $user = User::query()->create(['name' => 'Cache User']);
        $permission = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);

        self::assertFalse($user->hasPermission('articles.publish'));

        $user->givePermissionTo($permission);

        self::assertTrue($user->hasPermission('articles.publish'));
    }
    #[Test]
    public function it_invalidates_old_entries_when_caching_is_disabled_during_a_change(): void
    {
        $user = User::query()->create(['name' => 'Cache User']);
        $permission = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);

        self::assertFalse($user->hasPermission('articles.publish'));

        config(['authorization.cache.enabled' => false]);
        $user->givePermissionTo($permission);

        config(['authorization.cache.enabled' => true]);
        self::assertTrue($user->hasPermission('articles.publish'));
    }

}
