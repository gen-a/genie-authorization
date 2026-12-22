<?php

declare(strict_types=1);

namespace Genie\Authorization\Concerns;

use Genie\Authorization\Events\AuthorizationRelationChanged;
use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Genie\Authorization\Support\AuthorizationCache;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use InvalidArgumentException;

/**
 * @phpstan-require-extends Model
 */
trait HasRolesAndPermissions
{
    /**
     * Determine whether this user is the owner returned by a resource relationship.
     *
     * The relationship must resolve to a single Eloquent model, typically a
     * belongsTo or morphTo relationship such as Article::user() or Project::owner().
     *
     * @param Model $resource The resource being authorized.
     * @param string $relationship The resource relationship that returns its owner.
     */
    public function owns(Model $resource, string $relationship): bool
    {
        if (! method_exists($resource, $relationship)) {
            throw new InvalidArgumentException(sprintf(
                'The [%s] relationship does not exist on [%s].',
                $relationship,
                $resource::class
            ));
        }

        $ownerRelation = $resource->{$relationship}();

        if (! $ownerRelation instanceof Relation) {
            throw new InvalidArgumentException(sprintf(
                'The [%s] method on [%s] must return an Eloquent relationship.',
                $relationship,
                $resource::class
            ));
        }

        $owner = $ownerRelation->getResults();

        return $owner instanceof Model && $owner->is($this);
    }

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            config('authorization.tables.user_roles', 'authorization_user_roles'),
            'user_id',
            'role_id',
            $this->getKeyName(),
            'id'
        );
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            config('authorization.tables.user_permissions', 'authorization_user_permissions'),
            'user_id',
            'permission_id',
            $this->getKeyName(),
            'id'
        );
    }

    /**
     * Check whether the user has at least one of the supplied roles.
     */
    public function hasRole(string|Role ...$roles): bool
    {
        $slugs = array_map(
            static fn (string|Role $role): string => $role instanceof Role ? $role->slug : $role,
            $roles
        );

        return $this->roles()->whereIn('slug', $slugs)->exists();
    }

    /**
     * Check direct permissions and permissions inherited through roles.
     */
    public function hasPermission(string|Permission $permission): bool
    {
        $slug = $permission instanceof Permission ? $permission->slug : $permission;

        return $this->allPermissions()->contains(
            static fn (Permission $candidate): bool => $candidate->slug === $slug
        );
    }

    /**
     * Assign one or more existing roles by model or slug.
     */
    public function assignRole(string|Role ...$roles): static
    {
        $changes = $this->roles()->syncWithoutDetaching($this->resolveRoleIds($roles));
        $this->dispatchAuthorizationChange('roles', $changes);

        return $this;
    }

    /**
     * Replace all assigned roles with the supplied roles.
     */
    public function syncRoles(string|Role ...$roles): static
    {
        $changes = $this->roles()->sync($this->resolveRoleIds($roles));
        $this->dispatchAuthorizationChange('roles', $changes);

        return $this;
    }

    /**
     * Remove one or more assigned roles by model or slug.
     */
    public function removeRole(string|Role ...$roles): static
    {
        $ids = $this->resolveRoleIds($roles, false);
        $detached = $this->roles()->detach($ids);
        if ($detached > 0) {
            $this->dispatchAuthorizationChange('roles', ['detached' => $ids]);
        }

        return $this;
    }

    /**
     * Grant one or more direct permissions by model or slug.
     */
    public function givePermissionTo(string|Permission ...$permissions): static
    {
        $changes = $this->permissions()->syncWithoutDetaching($this->resolvePermissionIds($permissions));
        $this->dispatchAuthorizationChange('permissions', $changes);

        return $this;
    }

    /**
     * Replace all direct permissions with the supplied permissions.
     */
    public function syncPermissions(string|Permission ...$permissions): static
    {
        $changes = $this->permissions()->sync($this->resolvePermissionIds($permissions));
        $this->dispatchAuthorizationChange('permissions', $changes);

        return $this;
    }

    /**
     * Revoke one or more direct permissions by model or slug.
     */
    public function revokePermissionTo(string|Permission ...$permissions): static
    {
        $ids = $this->resolvePermissionIds($permissions, false);
        $detached = $this->permissions()->detach($ids);
        if ($detached > 0) {
            $this->dispatchAuthorizationChange('permissions', ['detached' => $ids]);
        }

        return $this;
    }

    /**
     * Dispatch a domain event when an authorization relationship changes.
     *
     * @param array<string, array<int, int|string>> $changes
     */
    private function dispatchAuthorizationChange(string $relationship, array $changes): void
    {
        if ($changes === [] || (! ($changes['attached'] ?? []) && ! ($changes['detached'] ?? []) && ! ($changes['updated'] ?? []))) {
            return;
        }

        event(new AuthorizationRelationChanged($this, $relationship, $changes));
    }

    /**
     * Resolve role identifiers, rejecting unknown slugs when required.
     *
     * @param array<int, string|Role> $roles
     * @return array<int, int|string>
     */
    private function resolveRoleIds(array $roles, bool $requireExisting = true): array
    {
        $ids = [];

        foreach ($roles as $role) {
            $model = $role instanceof Role ? $role : Role::query()->where('slug', $role)->first();

            if ($model === null) {
                if ($requireExisting) {
                    throw new \InvalidArgumentException('One or more roles do not exist.');
                }

                continue;
            }

            $ids[] = $model->getKey();
        }

        return array_values(array_unique($ids, SORT_REGULAR));
    }

    /**
     * Resolve permission identifiers, rejecting unknown slugs when required.
     *
     * @param array<int, string|Permission> $permissions
     * @return array<int, int|string>
     */
    private function resolvePermissionIds(array $permissions, bool $requireExisting = true): array
    {
        $ids = [];

        foreach ($permissions as $permission) {
            $model = $permission instanceof Permission
                ? $permission
                : Permission::query()->where('slug', $permission)->first();

            if ($model === null) {
                if ($requireExisting) {
                    throw new \InvalidArgumentException('One or more permissions do not exist.');
                }

                continue;
            }

            $ids[] = $model->getKey();
        }

        return array_values(array_unique($ids, SORT_REGULAR));
    }

    /**
     * Return permissions assigned directly to the user.
     *
     * @return Collection<int, Permission>
     */
    public function directPermissions(): Collection
    {
        return $this->permissions()->get()->map(
            static fn (Permission $permission): Permission => $permission
        );
    }

    /**
     * Return permissions inherited through the user's assigned roles.
     *
     * @return Collection<int, Permission>
     */
    public function permissionsViaRoles(): Collection
    {
        /** @var Collection<int|string, Permission> $permissions */
        $permissions = new Collection();

        foreach ($this->roles()->with('permissions')->get() as $role) {
            foreach ($role->permissions as $permission) {
                $permissions->put($permission->getKey(), $permission);
            }
        }

        return $permissions->values();
    }

    /**
     * Resolve direct and role-inherited permissions from the database.
     *
     * @return Collection<int, Permission>
     */
    private function resolveAllPermissions(): Collection
    {
        /** @var Collection<int|string, Permission> $permissions */
        $permissions = new Collection();

        foreach ($this->directPermissions() as $permission) {
            $permissions->put($permission->getKey(), $permission);
        }

        foreach ($this->permissionsViaRoles() as $permission) {
            $permissions->put($permission->getKey(), $permission);
        }

        return $permissions->values();
    }

    /**
     * Return direct and role-inherited permissions, without duplicates.
     *
     * @return Collection<int, Permission>
     */
    public function allPermissions(): Collection
    {
        if (! AuthorizationCache::enabled() || ! $this->exists || $this->getKey() === null) {
            return $this->resolveAllPermissions();
        }

        $ttl = max(1, (int) config('authorization.cache.ttl', 3600));
        $key = AuthorizationCache::key(static::class, $this->getKey());

        /** @var Collection<int, Permission> $permissions */
        $permissions = cache()->remember(
            $key,
            now()->addSeconds($ttl),
            fn (): Collection => $this->resolveAllPermissions()
        );

        return $permissions;
    }

    public function getMyRolesAttribute(): array
    {
        return $this->roles()->pluck('slug')->all();
    }

    public function getMyPermissionsAttribute(): array
    {
        return $this->allPermissions()->pluck('slug')->unique()->values()->all();
    }
}
