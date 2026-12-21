<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Http\Controllers\Auth\AccessTokenController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Settings\PasswordController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\RecoveryCodeController;
use App\Http\Controllers\Settings\TokenController;
use App\Http\Controllers\Settings\TwoFactorConfirmationController;
use App\Http\Controllers\Settings\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [RegisteredUserController::class, 'store'])
    ->middleware('throttle:endpoint')
    ->name('register');

Route::post('/login', [AccessTokenController::class, 'store'])
    ->middleware('throttle:login')
    ->name('login');

Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
    ->middleware('throttle:endpoint')
    ->name('password.email');

Route::post('/reset-password', [NewPasswordController::class, 'store'])
    ->middleware('throttle:endpoint')
    ->name('password.store');

Route::get('/email/verify/{id}/{hash}', EmailVerificationController::class)
    ->middleware(['signed:relative', 'throttle:endpoint'])
    ->name('verification.verify');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::delete('/logout', [AccessTokenController::class, 'destroy'])->name('logout');

    Route::get('/user', [ProfileController::class, 'show'])
        ->middleware('abilities:'.TokenAbility::ReadProfile->value)
        ->name('profile.show');

    // Changing the account or its credentials needs a full access token, never a limited one...
    Route::middleware('abilities:*')->group(function (): void {
        Route::patch('/user', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/user', [ProfileController::class, 'destroy'])
            ->middleware('throttle:current-password')
            ->name('profile.destroy');

        Route::post('/email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
            ->middleware('throttle:endpoint')
            ->name('verification.send');

        Route::put('/user/password', [PasswordController::class, 'update'])
            ->middleware('throttle:current-password')
            ->name('password.update');

        Route::get('/user/tokens', [TokenController::class, 'index'])->name('tokens.index');
        Route::post('/user/tokens', [TokenController::class, 'store'])
            ->middleware(['throttle:endpoint', 'verified'])
            ->name('tokens.store');
        Route::delete('/user/tokens/{token}', [TokenController::class, 'destroy'])->name('tokens.destroy');

        Route::post('/user/two-factor', [TwoFactorController::class, 'store'])
            ->middleware(['throttle:current-password', 'verified'])
            ->name('two-factor.store');
        Route::delete('/user/two-factor', [TwoFactorController::class, 'destroy'])
            ->middleware('throttle:current-password')
            ->name('two-factor.destroy');
        Route::post('/user/two-factor/confirmation', [TwoFactorConfirmationController::class, 'store'])
            ->middleware(['throttle:endpoint', 'verified'])
            ->name('two-factor.confirmation.store');
        Route::post('/user/two-factor/recovery-codes', [RecoveryCodeController::class, 'store'])
            ->middleware('throttle:current-password')
            ->name('two-factor.recovery-codes.store');
    });
});
