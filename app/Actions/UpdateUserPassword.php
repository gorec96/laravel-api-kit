<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class UpdateUserPassword
{
    /**
     * Update the user's password and revoke every token but the one given, since whoever knew the old password may hold one.
     */
    public function handle(User $user, string $password, ?PersonalAccessToken $currentToken = null): void
    {
        $user->update(['password' => $password]);

        $tokens = $user->tokens();

        if ($currentToken instanceof PersonalAccessToken) {
            $tokens->whereKeyNot($currentToken->getKey());
        }

        $tokens->delete();
    }
}
