<?php

declare(strict_types=1);

namespace Genie\Authorization\Models;

use Genie\Authorization\Events\AuthorizationRelationChanged;
use Genie\Authorization\Support\AuthorizationCache;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use LogicException;

/**
 * @property-read string $name
 * @property-read string $slug
 * @property-read EloquentCollection<int, Permission> $permissions
 */
class Role extends Model
{
    protected static function booted(): void
    {
        static::saved(static function (): void {
            AuthorizationCache::invalidate();
        });

        static::deleted(static function (): void {
            AuthorizationCache::invalidate();
        });
    }

    public function getTable(): string
    {
        return (string) config('authorization.tables.roles', 'authorization_roles');
    }

    protected $fillable = [
        'name',
        'slug',
    ];

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(
            Permission::class,
            config('authorization.tables.role_permissions', 'authorization_role_permissions'),
            'role_id',
            'permission_id'
        );
    }

    /**
     * @return BelongsToMany<Model, $this>
     */
    public function users(): BelongsToMany
    {
        $userModel = config('authorization.user.model');

        if (! is_string($userModel) || $userModel === '') {
            throw new LogicException('The authorization.user.model configuration must contain the host application user model class.');
        }

        return $this->belongsToMany(
            $userModel,
            config('authorization.tables.user_roles', 'authorization_user_roles'),
            'role_id',
            'user_id',
            'id',
            config('authorization.user.primary_key', 'id')
        );
    }

    /**
     * Assign one or more existing permissions by model or slug.
     */
    public function assignPermissions(string|Permission ...$permissions): static
    {
        $changes = $this->permissions()->syncWithoutDetaching($this->resolvePermissionIds($permissions));
        $this->dispatchAuthorizationChange('permissions', $changes);

        return $this;
    }

    /**
     * Remove one or more permissions by model or slug.
     */
    public function removePermissions(string|Permission ...$permissions): static
    {
        $ids = $this->resolvePermissionIds($permissions, false);
        $detached = $this->permissions()->detach($ids);
        if ($detached > 0) {
            $this->dispatchAuthorizationChange('permissions', ['detached' => $ids]);
        }

        return $this;
    }

    /**
     * Replace all permissions assigned to this role.
     */
    public function syncPermissions(string|Permission ...$permissions): static
    {
        $changes = $this->permissions()->sync($this->resolvePermissionIds($permissions));
        $this->dispatchAuthorizationChange('permissions', $changes);

        return $this;
    }

    /**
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

}
