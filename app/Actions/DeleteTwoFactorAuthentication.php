<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SecurityEvent;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final readonly class DeleteTwoFactorAuthentication
{
    /**
     * Turn two-factor authentication off, erasing the secret and the recovery codes.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->forceFill([
                'two_factor_secret' => null,
                'two_factor_confirmed_at' => null,
            ])->save();

            $user->recoveryCodes()->delete();
        });

        Cache::forget($user->pendingTwoFactorSecretCacheKey());

        $user->notify(new SecurityAlert(SecurityEvent::TwoFactorDisabled));
    }
}
