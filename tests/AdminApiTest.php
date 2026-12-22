<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Tests\Fixtures\User;

class AdminApiTest extends TestCase
{
    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);
        $app['config']->set('authorization.admin_api.enabled', true);
        $app['config']->set('authorization.admin_api.middleware', []);
    }

    public function test_it_creates_and_lists_roles(): void
    {
        $response = $this->postJson('/authorization/roles', [
            'name' => 'Editor',
            'slug' => 'editor',
        ]);

        $response->assertCreated()->assertJsonPath('data.slug', 'editor');
        $this->getJson('/authorization/roles')->assertOk()->assertJsonFragment(['slug' => 'editor']);
    }

    public function test_it_creates_and_updates_permissions(): void
    {
        $permission = Permission::query()->create(['name' => 'Publish articles', 'slug' => 'articles.publish']);

        $this->patchJson('/authorization/permissions/' . $permission->getKey(), [
            'name' => 'Publish content',
        ])->assertOk()->assertJsonPath('data.name', 'Publish content');
    }

    public function test_it_syncs_permissions_to_a_role(): void
    {
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);

        $this->putJson('/authorization/roles/' . $role->getKey() . '/permissions', [
            'permissions' => ['articles.publish'],
        ])->assertOk()->assertJsonFragment(['slug' => 'articles.publish']);

        $this->assertTrue($role->fresh()->permissions()->where('slug', 'articles.publish')->exists());
    }

    public function test_it_syncs_roles_and_direct_permissions_to_a_user(): void
    {
        $user = User::query()->create(['name' => 'Test user']);
        Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        Permission::query()->create(['name' => 'Export', 'slug' => 'reports.export']);

        $this->putJson('/authorization/users/' . $user->getKey() . '/roles', [
            'roles' => ['editor'],
        ])->assertOk()->assertJsonFragment(['slug' => 'editor']);

        $this->putJson('/authorization/users/' . $user->getKey() . '/permissions', [
            'permissions' => ['reports.export'],
        ])->assertOk()->assertJsonFragment(['slug' => 'reports.export']);

        $this->assertTrue($user->fresh()->hasRole('editor'));
        $this->assertTrue($user->fresh()->hasPermission('reports.export'));
    }
}
