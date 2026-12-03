<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use App\Notifications\VerifyNewEmail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

final readonly class UpdateUser
{
    /**
     * Update the user's profile. A new email address replaces any pending one and
     * takes effect only once confirmed from the link sent to it, which is sent
     * only when no other account uses it.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function handle(User $user, array $attributes): void
    {
        $email = $attributes['email'] ?? null;
        unset($attributes['email']);

        $user->fill($attributes)->save();

        if (! is_string($email) || $email === $user->email) {
            return;
        }

        Cache::forget($user->pendingEmailCacheKey());

        if (User::query()->where('email', $email)->exists()) {
            return;
        }

        Cache::put($user->pendingEmailCacheKey(), Crypt::encryptString($email), now()->addMinutes(config()->integer('auth.verification.expire', 60)));

        $user->notify(new VerifyNewEmail($email));
    }
}
