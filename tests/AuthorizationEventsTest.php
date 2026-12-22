<?php

declare(strict_types=1);

namespace Genie\Authorization\Tests;

use Genie\Authorization\Events\AuthorizationRelationChanged;
use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Tests\Fixtures\User;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;

class AuthorizationEventsTest extends TestCase
{
    #[Test]
    public function it_dispatches_events_when_user_roles_and_permissions_change(): void
    {
        Event::fake([AuthorizationRelationChanged::class]);

        $user = User::query()->create(['name' => 'Event User']);
        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $permission = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);

        $user->assignRole($role);
        $user->givePermissionTo($permission);

        Event::assertDispatched(
            AuthorizationRelationChanged::class,
            static fn (AuthorizationRelationChanged $event): bool =>
            $event->subject->is($user)
            && $event->relationship === 'roles'
            && $event->changes['attached'] === [$role->getKey()]
        );

        Event::assertDispatched(
            AuthorizationRelationChanged::class,
            static fn (AuthorizationRelationChanged $event): bool =>
            $event->subject->is($user)
            && $event->relationship === 'permissions'
            && $event->changes['attached'] === [$permission->getKey()]
        );
    }

    #[Test]
    public function it_dispatches_events_when_role_permissions_change(): void
    {
        Event::fake([AuthorizationRelationChanged::class]);

        $role = Role::query()->create(['name' => 'Editor', 'slug' => 'editor']);
        $permission = Permission::query()->create(['name' => 'Publish', 'slug' => 'articles.publish']);

        $role->assignPermissions($permission);

        Event::assertDispatched(
            AuthorizationRelationChanged::class,
            static fn (AuthorizationRelationChanged $event): bool =>
            $event->subject->is($role)
            && $event->relationship === 'permissions'
            && $event->changes['attached'] === [$permission->getKey()]
        );
    }
}
