<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\Language;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use SensitiveParameter;

final readonly class CreateUser
{
    /**
     * Register a new user, which sends the email verification link.
     */
    public function handle(string $name, string $email, #[SensitiveParameter] string $password, ?Language $locale = null): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'locale' => $locale?->value,
        ]);

        event(new Registered($user));

        return $user;
    }
}
