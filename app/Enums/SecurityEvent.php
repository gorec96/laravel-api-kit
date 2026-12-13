<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * What happened to an account that its owner is told about by email, so a
 * change they did not make is noticed while it can still be undone.
 */
enum SecurityEvent
{
    case SignIn;
    case TokenCreated;
    case PasswordChanged;
    case EmailChangeRequested;

    /**
     * Get the subject of the email, untranslated.
     */
    public function subject(): string
    {
        return match ($this) {
            self::SignIn => 'New sign-in to your account',
            self::TokenCreated => 'A new API token was created',
            self::PasswordChanged => 'Your password was changed',
            self::EmailChangeRequested => 'A change of your email address was requested',
        };
    }

    /**
     * Get what happened, as the email tells it, untranslated.
     */
    public function description(): string
    {
        return match ($this) {
            self::SignIn => 'Someone just signed in to your account.',
            self::TokenCreated => 'A new API token was just created for your account.',
            self::PasswordChanged => 'The password of your account was just changed.',
            self::EmailChangeRequested => 'Someone asked to change the email address of your account. It changes only once the new address is confirmed.',
        };
    }
}
