<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use App\Services\TwoFactorCodes;
use SensitiveParameter;

final readonly class DeleteRecoveryCode
{
    public function __construct(private TwoFactorCodes $twoFactorCodes)
    {
        //
    }

    /**
     * Use up one of the user's recovery codes, and report whether it was
     * theirs. Checking and using it are one delete, so two requests can never
     * both use the same code.
     */
    public function handle(User $user, #[SensitiveParameter] string $code): bool
    {
        return $user->recoveryCodes()->where('hash', $this->twoFactorCodes->hashRecoveryCode($code))->delete() === 1;
    }
}
