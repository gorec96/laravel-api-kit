<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SecurityEvent;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class UpdateUserPassword
{
    /**
     * Update the user's password and revoke every token but the one given, since whoever knew the old password may hold one,
     * cancel any pending email change for the same reason, then tell the user, in case it was not them.
     */
    public function handle(User $user, string $password, ?PersonalAccessToken $currentToken = null): void
    {
        $user->update(['password' => $password]);

        $tokens = $user->tokens();

        if ($currentToken instanceof PersonalAccessToken) {
            $tokens->whereKeyNot($currentToken->getKey());
        }

        $tokens->delete();

        // A pending email change may come from whoever knew the old password, and its link needs no token...
        Cache::forget($user->pendingEmailCacheKey());

        $user->notify(new SecurityAlert(SecurityEvent::PasswordChanged));
    }
}
