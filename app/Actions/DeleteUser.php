<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final readonly class DeleteUser
{
    /**
     * Delete the user and everything stored about them.
     */
    public function handle(User $user): void
    {
        DB::transaction(function () use ($user): void {
            // personal_access_tokens is polymorphic, so nothing cascades...
            $user->tokens()->delete();
            $user->delete();
        });

        Cache::forget($user->pendingEmailCacheKey());
        Cache::forget($user->pendingTwoFactorSecretCacheKey());
    }
}
