<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\SecurityEvent;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use SensitiveParameter;

final readonly class CreateTwoFactorAuthentication
{
    public function __construct(private CreateRecoveryCodes $createRecoveryCodes)
    {
        //
    }

    /**
     * Turn two-factor authentication on with the confirmed secret, revoke every
     * token but the one given and cancel a pending email change, since either
     * may come from a stolen password alone, and return the new recovery codes.
     *
     * @return list<string>
     */
    public function handle(User $user, #[SensitiveParameter] string $secret, ?PersonalAccessToken $currentToken = null): array
    {
        $codes = DB::transaction(function () use ($user, $secret, $currentToken): array {
            $user->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_confirmed_at' => now(),
            ])->save();

            $tokens = $user->tokens();

            if ($currentToken instanceof PersonalAccessToken) {
                $tokens->whereKeyNot($currentToken->getKey());
            }

            $tokens->delete();

            return $this->createRecoveryCodes->handle($user);
        });

        Cache::forget($user->pendingTwoFactorSecretCacheKey());

        // Its confirmation link needs no token, so it would outlive the revoked ones...
        Cache::forget($user->pendingEmailCacheKey());

        $user->notify(new SecurityAlert(SecurityEvent::TwoFactorEnabled));

        return $codes;
    }
}
