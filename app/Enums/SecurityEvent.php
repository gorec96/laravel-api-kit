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
    case TwoFactorEnabled;
    case TwoFactorDisabled;
    case RecoveryCodesCreated;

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
            self::TwoFactorEnabled => 'Two-factor authentication was turned on',
            self::TwoFactorDisabled => 'Two-factor authentication was turned off',
            self::RecoveryCodesCreated => 'New recovery codes were created',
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
            self::TwoFactorEnabled => 'Signing in to your account now needs a code from your authenticator app. Every other device was signed out.',
            self::TwoFactorDisabled => 'Signing in to your account no longer needs a code from your authenticator app.',
            self::RecoveryCodesCreated => 'New recovery codes were created for your account, and the old ones no longer work.',
        };
    }

    /**
     * Get what to do if the user did not do it, untranslated.
     */
    public function advice(): string
    {
        return match ($this) {
            self::TwoFactorEnabled => 'If it was not you, reset your password right away and contact us: signing in again will need our help.',
            self::TwoFactorDisabled => 'If it was not you, reset your password right away, then turn two-factor authentication on again.',
            self::RecoveryCodesCreated => 'If it was not you, reset your password right away, then create new recovery codes.',
            default => 'If it was not you, reset your password right away: it signs out every device.',
        };
    }
}
