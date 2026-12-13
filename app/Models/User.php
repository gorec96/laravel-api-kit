<?php

declare(strict_types=1);

namespace App\Models;

use App\Http\Resources\UserResource;
use App\Notifications\ResetPassword;
use App\Notifications\SecurityAlert;
use App\Notifications\VerifyEmail;
use App\Notifications\VerifyNewEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UseResource;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Laravel\Sanctum\HasApiTokens;
use SensitiveParameter;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'locale'])]
#[Hidden(['password', 'remember_token', 'two_factor_secret'])]
#[UseFactory(UserFactory::class)]
#[UseResource(UserResource::class)]
final class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles; // feature:Roles
    use Notifiable;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'locale' => null,
        'two_factor_secret' => null,
        'two_factor_confirmed_at' => null,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Get the single-use codes that sign the user in without their authenticator app.
     *
     * @return HasMany<RecoveryCode, $this>
     */
    public function recoveryCodes(): HasMany
    {
        return $this->hasMany(RecoveryCode::class);
    }

    /**
     * Determine if signing in needs a code from the authenticator app.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null && $this->two_factor_secret !== null;
    }

    /**
     * Get the TOTP secret the user is setting up, until it is confirmed or expires.
     */
    public function pendingTwoFactorSecret(): ?string
    {
        $encrypted = Cache::get($this->pendingTwoFactorSecretCacheKey());

        return is_string($encrypted) ? Crypt::decryptString($encrypted) : null;
    }

    /**
     * Get the cache key holding the encrypted TOTP secret the user is setting up.
     */
    public function pendingTwoFactorSecretCacheKey(): string
    {
        return "pending-two-factor-secret:{$this->id}";
    }

    /**
     * Get the language the user receives emails in, the application's when unset.
     */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    /**
     * Get the address the user asked to change their email to, until it is confirmed or expires.
     */
    public function pendingEmail(): ?string
    {
        $encrypted = Cache::get($this->pendingEmailCacheKey());

        return is_string($encrypted) ? Crypt::decryptString($encrypted) : null;
    }

    /**
     * Get the cache key holding the encrypted address the user asked to change their email to.
     */
    public function pendingEmailCacheKey(): string
    {
        return "pending-email:{$this->id}";
    }

    /**
     * Get the address mail notifications go to: the new one for its confirmation link,
     * and the one an alert was meant for, even if the address changed since.
     */
    public function routeNotificationForMail(?Notification $notification = null): string
    {
        return match (true) {
            $notification instanceof VerifyNewEmail => $notification->email,
            $notification instanceof SecurityAlert => $notification->email ?? $this->email,
            default => $this->email,
        };
    }

    /**
     * Send the email verification notification.
     */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }

    /**
     * Send the password reset notification.
     *
     * @param  string  $token
     */
    public function sendPasswordResetNotification(#[SensitiveParameter] mixed $token): void
    {
        $this->notify(new ResetPassword($token));
    }
}
