<?php

declare(strict_types=1);

namespace Genie\Authorization\Http\Controllers;

use Genie\Authorization\Models\Permission;
use Genie\Authorization\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use LogicException;

class AuthenticatedUserController
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        abort_unless($user !== null, 401);

        foreach (['roles', 'directPermissions', 'allPermissions'] as $method) {
            if (! method_exists($user, $method)) {
                throw new LogicException(sprintf(
                    'The authenticated user model must use HasRolesAndPermissions; [%s] is missing.',
                    $method
                ));
            }
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, Role> $roles */
        $roles = call_user_func([$user, 'roles'])->get();

        /** @var \Illuminate\Database\Eloquent\Collection<int, Permission> $directPermissions */
        $directPermissions = call_user_func([$user, 'directPermissions']);

        /** @var \Illuminate\Database\Eloquent\Collection<int, Permission> $permissions */
        $permissions = call_user_func([$user, 'allPermissions']);

        $roleData = [];
        foreach ($roles as $role) {
            $roleData[] = [
                'id' => $role->getKey(),
                'name' => $role->name,
                'slug' => $role->slug,
            ];
        }

        $directPermissionData = [];
        foreach ($directPermissions as $permission) {
            $directPermissionData[] = [
                'id' => $permission->getKey(),
                'name' => $permission->name,
                'slug' => $permission->slug,
            ];
        }

        $permissionData = [];
        foreach ($permissions as $permission) {
            $permissionData[] = [
                'id' => $permission->getKey(),
                'name' => $permission->name,
                'slug' => $permission->slug,
            ];
        }

        return response()->json([
            'data' => [
                'user' => $user,
                'roles' => $roleData,
                'direct_permissions' => $directPermissionData,
                'permissions' => $permissionData,
            ],
        ]);
    }
}
