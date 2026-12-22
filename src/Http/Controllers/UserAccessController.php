<?php

declare(strict_types=1);

namespace Genie\Authorization\Http\Controllers;

use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use LogicException;

class UserAccessController
{
    public function show(string $user): JsonResponse
    {
        $model = $this->findUser($user);

        return response()->json([
            'data' => [
                'user' => $model,
                'roles' => call_user_func([$model, 'roles'])->with('permissions')->get(),
                'direct_permissions' => call_user_func([$model, 'directPermissions']),
                'permissions' => call_user_func([$model, 'allPermissions']),
            ],
        ]);
    }

    public function syncRoles(Request $request, string $user): JsonResponse
    {
        $model = $this->findUser($user);
        $data = $request->validate([
            'roles' => ['present', 'array'],
            'roles.*' => ['required', 'string', 'distinct', Rule::exists((new Role())->getTable(), 'slug')],
        ]);

        $roles = Role::query()->whereIn('slug', $data['roles'])->get();
        call_user_func([$model, 'syncRoles'], ...$roles->all());

        return $this->show($user);
    }

    public function syncPermissions(Request $request, string $user): JsonResponse
    {
        $model = $this->findUser($user);
        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::exists((new Permission())->getTable(), 'slug')],
        ]);

        $permissions = Permission::query()->whereIn('slug', $data['permissions'])->get();
        call_user_func([$model, 'syncPermissions'], ...$permissions->all());

        return $this->show($user);
    }

    private function findUser(string $key): Model
    {
        $class = config('authorization.user.model');

        if (! is_string($class) || ! is_subclass_of($class, Model::class)) {
            throw new LogicException('The authorization.user.model configuration must contain a valid Eloquent model class.');
        }

        /** @var class-string<Model> $class */
        $query = new $class();

        return $query->newQuery()->where(config('authorization.user.primary_key', 'id'), $key)->firstOrFail();
    }
}
