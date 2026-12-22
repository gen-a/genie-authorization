<?php

declare(strict_types=1);

namespace Genie\Authorization\Http\Controllers;

use Genie\Authorization\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleController
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Role::query()->with('permissions')->orderBy('name')->paginate()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique((new Role())->getTable(), 'slug')],
        ]);

        $role = Role::query()->create($data);

        return response()->json(['data' => $role], 201);
    }

    public function show(Role $role): JsonResponse
    {
        return response()->json(['data' => $role->load('permissions')]);
    }

    public function update(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique($role->getTable(), 'slug')->ignore($role->getKey())],
        ]);

        $role->fill($data)->save();

        return response()->json(['data' => $role->fresh('permissions')]);
    }

    public function destroy(Role $role): JsonResponse
    {
        $role->delete();

        return response()->json(status: 204);
    }

    public function syncPermissions(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::exists((new \Genie\Authorization\Models\Permission())->getTable(), 'slug')],
        ]);

        // Permission slugs have already been validated and syncPermissions()
        // resolves them to model IDs. Passing slugs also keeps the variadic
        // argument types explicit for static analysis.
        $role->syncPermissions(...$data['permissions']);

        return response()->json(['data' => $role->load('permissions')]);
    }
}
