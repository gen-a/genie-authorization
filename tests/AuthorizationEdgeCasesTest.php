<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Tests\Fixtures\User;
use PHPUnit\Framework\Attributes\Test;

class AuthorizationEdgeCasesTest extends TestCase
{
    #[Test]
    public function cached_permissions_are_isolated_between_users(): void
    {
        $first = User::query()->create(['name' => 'First user']);
        $second = User::query()->create(['name' => 'Second user']);
        $permission = Permission::query()->create([
            'name' => 'Publish articles',
            'slug' => 'articles.publish',
        ]);

        $first->givePermissionTo($permission);

        self::assertTrue($first->hasPermission('articles.publish'));
        self::assertFalse($second->hasPermission('articles.publish'));
        self::assertSame(['articles.publish'], $first->allPermissions()->pluck('slug')->all());
        self::assertSame([], $second->allPermissions()->pluck('slug')->all());
    }

    #[Test]
    public function bulk_sync_operations_invalidate_cached_permissions(): void
    {
        $user = User::query()->create(['name' => 'Cache user']);
        $first = Permission::query()->create(['name' => 'Read', 'slug' => 'articles.read']);
        $second = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);

        $user->syncPermissions($first);
        self::assertTrue($user->hasPermission('articles.read'));
        self::assertFalse($user->hasPermission('articles.publish'));

        $user->syncPermissions($second);
        self::assertFalse($user->hasPermission('articles.read'));
        self::assertTrue($user->hasPermission('articles.publish'));

        // Clear the user's direct permission before checking role-inherited
        // permissions: syncRoles() must not remove direct permissions.
        $user->syncPermissions();
        self::assertFalse($user->hasPermission('articles.publish'));

        $role->syncPermissions($first);
        $user->syncRoles($role);
        self::assertTrue($user->hasPermission('articles.read'));
        self::assertFalse($user->hasPermission('articles.publish'));
    }

    #[Test]
    public function deleting_a_role_invalidates_permissions_inherited_from_it(): void
    {
        $user = User::query()->create(['name' => 'Cache user']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $permission = Permission::query()->create([
            'name' => 'Publish articles',
            'slug' => 'articles.publish',
        ]);

        $role->assignPermissions($permission);
        $user->assignRole($role);
        self::assertTrue($user->hasPermission('articles.publish'));

        $role->delete();

        self::assertFalse($user->hasPermission('articles.publish'));
    }
}
