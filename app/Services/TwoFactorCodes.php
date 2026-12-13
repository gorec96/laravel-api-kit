<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use SensitiveParameter;

final readonly class TwoFactorCodes
{
    /**
     * How long each code lasts, in seconds.
     */
    public const int PERIOD = 30;

    public function __construct(private Google2FA $google2fa)
    {
        //
    }

    /**
     * Generate a TOTP secret of 160 bits, in base32.
     */
    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /**
     * Get the otpauth:// URL an authenticator app reads the secret from, usually as a QR code.
     */
    public function url(User $user, #[SensitiveParameter] string $secret): string
    {
        return $this->google2fa->getQRCodeUrl(config()->string('app.name'), $user->email, $secret);
    }

    /**
     * Determine if the code is the one the authenticator app shows now, or one
     * step before or after for a clock a little off. Checking a code uses it
     * up: its time step is claimed for the user, so it never works twice.
     */
    public function verify(User $user, #[SensitiveParameter] string $secret, #[SensitiveParameter] string $code): bool
    {
        // The current step comes from the application's clock, which tests can move, and an old step of 0 makes the matching one come back...
        $step = $this->google2fa->verifyKey($secret, $code, null, $this->currentStep(), 0);

        return is_int($step) && Cache::add("two-factor-used:{$user->id}:{$step}", true, now()->addSeconds(self::PERIOD * 4));
    }

    /**
     * Generate a recovery code, random enough that a hash without salt keeps it safe.
     */
    public function generateRecoveryCode(): string
    {
        return Str::random(10).'-'.Str::random(10);
    }

    /**
     * Hash a recovery code the way it is stored.
     */
    public function hashRecoveryCode(#[SensitiveParameter] string $code): string
    {
        return hash('sha256', $code);
    }

    /**
     * Get the time step the application's clock is in.
     */
    private function currentStep(): int
    {
        return intdiv(now()->getTimestamp(), self::PERIOD);
    }
}
