<?php

declare(strict_types=1);

use Genie\Authorization\Http\Controllers\AuthenticatedUserController;
use Illuminate\Support\Facades\Route;

Route::prefix((string) config('authorization.user_api.prefix', 'auth'))
    ->middleware((array) config('authorization.user_api.middleware', ['api', 'auth']))
    ->name('authorization.user.')
    ->group(function (): void {
        Route::get('user', [AuthenticatedUserController::class, 'show'])->name('show');
    });
