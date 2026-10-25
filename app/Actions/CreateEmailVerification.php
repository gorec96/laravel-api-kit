<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\Verified;

final readonly class CreateEmailVerification
{
    /**
     * Mark the user's email address as verified.
     */
    public function handle(User $user): void
    {
        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }
    }
}
