<?php

declare(strict_types=1);

use App\Features\Roles\Http\Controllers\RoleController;
use App\Features\Roles\Http\Controllers\UserRoleController;
use Illuminate\Support\Facades\Route;

// Roles decide what everyone may do, so managing them needs a full access token, never a limited one...
Route::middleware(['auth:sanctum', 'abilities:*'])->group(function (): void {
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::patch('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

    Route::get('/users/{user}/roles', [UserRoleController::class, 'index'])->name('users.roles.index');
    Route::put('/users/{user}/roles', [UserRoleController::class, 'update'])->name('users.roles.update');
});
