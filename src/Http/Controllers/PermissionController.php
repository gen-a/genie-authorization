<?php

declare(strict_types=1);

namespace Genie\Authorization\Http\Controllers;

use Genie\Authorization\Models\Permission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PermissionController
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => Permission::query()->with('roles')->orderBy('name')->paginate()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', Rule::unique((new Permission())->getTable(), 'slug')],
        ]);

        return response()->json(['data' => Permission::query()->create($data)], 201);
    }

    public function show(Permission $permission): JsonResponse
    {
        return response()->json(['data' => $permission->load('roles')]);
    }

    public function update(Request $request, Permission $permission): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'slug' => ['sometimes', 'required', 'string', 'max:255', Rule::unique($permission->getTable(), 'slug')->ignore($permission->getKey())],
        ]);

        $permission->fill($data)->save();

        return response()->json(['data' => $permission->fresh('roles')]);
    }

    public function destroy(Permission $permission): JsonResponse
    {
        $permission->delete();

        return response()->json(status: 204);
    }
}
