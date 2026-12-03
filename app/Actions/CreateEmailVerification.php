<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Cache;

final readonly class CreateEmailVerification
{
    /**
     * Mark the user's email address as verified, first switching to the pending address the link confirmed.
     */
    public function handle(User $user, ?string $pendingEmail = null): void
    {
        if ($pendingEmail !== null) {
            $user->email = $pendingEmail;

            Cache::forget($user->pendingEmailCacheKey());
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }
    }
}
