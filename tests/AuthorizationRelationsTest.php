<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Tests\Fixtures\User;
use PHPUnit\Framework\Attributes\Test;

class AuthorizationRelationsTest extends TestCase
{
    #[Test]
    public function it_checks_roles_and_direct_and_inherited_permissions(): void
    {
        $user = User::query()->create(['name' => 'Test User']);

        $editor = Role::query()->create([
            'name' => 'Editor',
            'slug' => 'editor',
        ]);

        $publish = Permission::query()->create([
            'name' => 'Publish articles',
            'slug' => 'articles.publish',
        ]);

        $export = Permission::query()->create([
            'name' => 'Export reports',
            'slug' => 'reports.export',
        ]);

        $editor->permissions()->attach($publish);
        $user->assignRole('editor');
        $user->givePermissionTo('reports.export');

        self::assertTrue($user->hasRole('editor'));
        self::assertTrue($user->hasPermission('articles.publish'));
        self::assertTrue($user->hasPermission('reports.export'));
        self::assertFalse($user->hasPermission('users.delete'));
        self::assertEqualsCanonicalizing(
            ['articles.publish', 'reports.export'],
            $user->my_permissions
        );
    }

    #[Test]
    public function it_removes_roles_and_direct_permissions(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $permission = Permission::query()->create(['name' => 'Export', 'slug' => 'reports.export']);

        $user->assignRole($role)->givePermissionTo($permission);
        $user->removeRole('editor')->revokePermissionTo('reports.export');

        self::assertFalse($user->hasRole('editor'));
        self::assertFalse($user->hasPermission('reports.export'));
    }

    #[Test]
    public function it_syncs_user_roles_and_direct_permissions(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        $editor = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $admin = Role::query()->create(['name' => 'Admin', 'slug' => 'admin']);
        $publish = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);
        $export = Permission::query()->create(['name' => 'Export', 'slug' => 'reports.export']);

        $user->assignRole($editor, $admin)
            ->givePermissionTo($publish, $export);

        $user->syncRoles('admin')->syncPermissions('reports.export');

        self::assertSame(['admin'], $user->my_roles);
        self::assertSame(['reports.export'], $user->permissions()->pluck('slug')->all());
        self::assertFalse($user->hasRole('editor'));
        self::assertTrue($user->hasRole('admin'));
    }

    #[Test]
    public function it_exposes_direct_inherited_and_combined_permissions_without_duplicates(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $shared = Permission::query()->create(['name' => 'Read', 'slug' => 'articles.read']);
        $inherited = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);

        $role->syncPermissions($shared, $inherited);
        $user->assignRole($role)->givePermissionTo($shared);

        self::assertSame(['articles.read'], $user->directPermissions()->pluck('slug')->all());
        self::assertEqualsCanonicalizing(
            ['articles.read', 'articles.publish'],
            $user->permissionsViaRoles()->pluck('slug')->all()
        );
        self::assertEqualsCanonicalizing(
            ['articles.read', 'articles.publish'],
            $user->allPermissions()->pluck('slug')->all()
        );
        self::assertCount(2, $user->allPermissions());
    }

    #[Test]
    public function it_supports_symmetric_role_and_permission_assignment_methods(): void
    {
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $admin = Role::query()->create(['name' => 'Admin', 'slug' => 'admin']);
        $read = Permission::query()->create(['name' => 'Read', 'slug' => 'articles.read']);
        $publish = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);

        $role->assignPermissions($read, $publish)->removePermissions($read);
        self::assertSame(['articles.publish'], $role->permissions()->pluck('slug')->all());

        $role->syncPermissions($read, $publish);
        self::assertEqualsCanonicalizing(
            ['articles.read', 'articles.publish'],
            $role->permissions()->pluck('slug')->all()
        );

        $read->assignRoles($role, $admin)->removeRoles($admin);
        self::assertSame(['editor'], $read->roles()->pluck('slug')->all());

        $read->syncRoles($admin);
        self::assertSame(['admin'], $read->roles()->pluck('slug')->all());
    }

    #[Test]
    public function it_rejects_unknown_slugs_when_assigning_or_syncing(): void
    {
        $user = User::query()->create(['name' => 'Test User']);

        try {
            $user->assignRole('missing-role');
            self::fail('An unknown role slug should be rejected.');
        } catch (\InvalidArgumentException) {
            self::assertTrue(true);
        }

        try {
            $user->syncPermissions('missing.permission');
            self::fail('An unknown permission slug should be rejected.');
        } catch (\InvalidArgumentException) {
            self::assertTrue(true);
        }
    }

}
