<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;

final readonly class CreateToken
{
    /**
     * Issue a new API token and return its plain text value, shown only once.
     *
     * @param  array<mixed>  $abilities
     */
    public function handle(User $user, string $name, array $abilities = ['*']): string
    {
        return $user->createToken($name, $abilities)->plainTextToken;
    }
}
