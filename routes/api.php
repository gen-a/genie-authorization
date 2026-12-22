<?php

declare(strict_types=1);

use Genie\Authorization\Http\Controllers\PermissionController;
use Genie\Authorization\Http\Controllers\RoleController;
use Genie\Authorization\Http\Controllers\UserAccessController;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

Route::prefix((string) config('authorization.admin_api.prefix', 'authorization'))
    ->middleware(array_values(array_unique([
        ...(array) config('authorization.admin_api.middleware', ['api', 'auth', 'permission:authorization.manage']),
        // Keep implicit route-model binding available even when applications
        // replace the default api middleware group with a custom stack.
        SubstituteBindings::class,
    ])))
    ->name('authorization.admin.')
    ->group(function (): void {
        Route::apiResource('roles', RoleController::class);
        Route::put('roles/{role}/permissions', [RoleController::class, 'syncPermissions'])->name('roles.permissions.sync');

        Route::apiResource('permissions', PermissionController::class);

        Route::get('users/{user}/access', [UserAccessController::class, 'show'])->name('users.access.show');
        Route::put('users/{user}/roles', [UserAccessController::class, 'syncRoles'])->name('users.roles.sync');
        Route::put('users/{user}/permissions', [UserAccessController::class, 'syncPermissions'])->name('users.permissions.sync');
    });
