<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use App\Services\TwoFactorCodes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

final readonly class CreateTwoFactorSecret
{
    /**
     * How long the user has to confirm the secret, in minutes.
     */
    public const int TTL = 15;

    public function __construct(private TwoFactorCodes $twoFactorCodes)
    {
        //
    }

    /**
     * Start setting up two-factor authentication: a new secret waits, encrypted
     * in the cache, until a code from it confirms the user's app is set up.
     */
    public function handle(User $user): string
    {
        $secret = $this->twoFactorCodes->generateSecret();

        Cache::put($user->pendingTwoFactorSecretCacheKey(), Crypt::encryptString($secret), now()->addMinutes(self::TTL));

        return $secret;
    }
}
