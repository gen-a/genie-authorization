<?php

declare(strict_types=1);

namespace Genie\Authorization\Models;

use Genie\Authorization\Events\AuthorizationRelationChanged;
use Genie\Authorization\Support\AuthorizationCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use LogicException;

/**
 * @property-read string $name
 * @property-read string $slug
 */
class Permission extends Model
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
        return (string) config('authorization.tables.permissions', 'authorization_permissions');
    }

    protected $fillable = [
        'name',
        'slug',
    ];

    /**
     * @return BelongsToMany<Role, $this>
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            config('authorization.tables.role_permissions', 'authorization_role_permissions'),
            'permission_id',
            'role_id'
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
            config('authorization.tables.user_permissions', 'authorization_user_permissions'),
            'permission_id',
            'user_id',
            'id',
            config('authorization.user.primary_key', 'id')
        );
    }

    /**
     * Assign one or more existing roles by model or slug.
     */
    public function assignRoles(string|Role ...$roles): static
    {
        $changes = $this->roles()->syncWithoutDetaching($this->resolveRoleIds($roles));
        $this->dispatchAuthorizationChange('roles', $changes);

        return $this;
    }

    /**
     * Remove one or more roles by model or slug.
     */
    public function removeRoles(string|Role ...$roles): static
    {
        $ids = $this->resolveRoleIds($roles, false);
        $detached = $this->roles()->detach($ids);
        if ($detached > 0) {
            $this->dispatchAuthorizationChange('roles', ['detached' => $ids]);
        }

        return $this;
    }

    /**
     * Replace all roles assigned to this permission.
     */
    public function syncRoles(string|Role ...$roles): static
    {
        $changes = $this->roles()->sync($this->resolveRoleIds($roles));
        $this->dispatchAuthorizationChange('roles', $changes);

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

}
