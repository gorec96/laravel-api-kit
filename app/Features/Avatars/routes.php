<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Features\Avatars\Http\Controllers\AvatarController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user/avatar', [AvatarController::class, 'show'])
        ->middleware('abilities:'.TokenAbility::ReadProfile->value)
        ->name('avatar.show');

    // Changing the profile needs a full access token, never a limited one...
    Route::middleware('abilities:*')->group(function (): void {
        Route::post('/user/avatar', [AvatarController::class, 'store'])
            ->middleware('throttle:endpoint')
            ->name('avatar.store');
        Route::delete('/user/avatar', [AvatarController::class, 'destroy'])->name('avatar.destroy');
    });
});
