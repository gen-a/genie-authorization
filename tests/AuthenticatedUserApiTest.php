<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Tests\Fixtures\User;

class AuthenticatedUserApiTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('authorization.user_api.enabled', true);
        $app['config']->set('authorization.user_api.middleware', []);
    }

    public function test_it_returns_the_authenticated_user_roles_and_effective_permissions(): void
    {
        $user = User::query()->create(['name' => 'Test user']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $inherited = Permission::query()->create([
            'name' => 'Publish articles',
            'slug' => 'articles.publish',
        ]);
        $direct = Permission::query()->create([
            'name' => 'Export reports',
            'slug' => 'reports.export',
        ]);

        $role->assignPermissions($inherited);
        $user->assignRole($role);
        $user->givePermissionTo($direct);

        $this->actingAs($user)
            ->getJson('/auth/user')
            ->assertOk()
            ->assertJsonPath('data.user.id', $user->getKey())
            ->assertJsonFragment(['slug' => 'editor'])
            ->assertJsonFragment(['slug' => 'articles.publish'])
            ->assertJsonFragment(['slug' => 'reports.export'])
            ->assertJsonCount(2, 'data.permissions')
            ->assertJsonCount(1, 'data.direct_permissions')
            ->assertJsonCount(1, 'data.roles');
    }

    public function test_it_rejects_unauthenticated_requests(): void
    {
        $this->getJson('/auth/user')->assertUnauthorized();
    }
}
