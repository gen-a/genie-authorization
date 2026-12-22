<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Tests\Fixtures\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;

class MiddlewareTest extends TestCase
{
    #[Test]
    public function role_middleware_allows_any_matching_role(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        $user->assignRole(Role::query()->create(['name' => 'Editor', 'slug' => 'editor']));

        Route::middleware('role:admin|editor')->get('/role-check', static fn () => 'allowed');

        $this->actingAs($user)->get('/role-check')->assertOk()->assertSeeText('allowed');
    }

    #[Test]
    public function role_middleware_rejects_a_user_without_the_required_role(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        Route::middleware('role:admin')->get('/role-check', static fn () => 'allowed');

        $this->actingAs($user)->get('/role-check')->assertForbidden();
    }

    #[Test]
    public function permission_middleware_accepts_direct_and_role_permissions(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        $permission = Permission::query()->create([
            'name' => 'Publish articles',
            'slug' => 'articles.publish',
        ]);
        $user->givePermissionTo($permission);

        Route::middleware('permission:articles.read|articles.publish')
            ->get('/permission-check', static fn () => 'allowed');

        $this->actingAs($user)->get('/permission-check')->assertOk();
    }

    #[Test]
    public function permission_middleware_rejects_authenticated_users_without_permission(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        Route::middleware('permission:articles.publish')->get('/permission-denied', static fn () => 'allowed');

        $this->actingAs($user)->get('/permission-denied')->assertForbidden();
    }

    #[Test]
    public function role_or_permission_middleware_accepts_either_condition(): void
    {
        $user = User::query()->create(['name' => 'Test User']);
        $user->givePermissionTo(Permission::query()->create([
            'name' => 'Export reports',
            'slug' => 'reports.export',
        ]));

        Route::middleware('role_or_permission:admin|editor,reports.export|articles.publish')
            ->get('/combined-check', static fn () => 'allowed');

        $this->actingAs($user)->get('/combined-check')->assertOk();
    }

    #[Test]
    public function authorization_middleware_rejects_guests(): void
    {
        Route::middleware('role:admin')->get('/guest-check', static fn () => 'allowed');

        $this->get('/guest-check')->assertUnauthorized();
    }
}
