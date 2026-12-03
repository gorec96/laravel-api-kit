<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;

final readonly class CreatePasswordReset
{
    public function __construct(private UpdateUserPassword $updateUserPassword)
    {
        //
    }

    /**
     * Reset the user's password, signing out every device.
     */
    public function handle(User $user, string $password): void
    {
        $this->updateUserPassword->handle($user, $password);

        event(new PasswordReset($user));
    }
}
