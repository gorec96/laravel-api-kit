<?php

declare(strict_types=1);

use App\Enums\SecurityEvent;
use App\Enums\TokenAbility;
use App\Models\User;
use App\Notifications\ResetPassword;
use App\Notifications\SecurityAlert;
use App\Notifications\VerifyNewEmail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    Notification::fake();

    $this->user = User::factory()->create(['email' => 'taylor@laravel.com']);
});

test('the user is told about every sign-in', function (): void {
    $this->postJson('/api/v1/login', [
        'email' => 'taylor@laravel.com',
        'password' => 'password',
        'device_name' => 'CLI',
    ])->assertOk();

    Notification::assertSentTo($this->user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::SignIn);
});

test('an address that was never verified gets no alerts', function (): void {
    $user = User::factory()->unverified()->create(['email' => 'someone-else@example.com']);

    $this->postJson('/api/v1/login', [
        'email' => 'someone-else@example.com',
        'password' => 'password',
        'device_name' => 'CLI',
    ])->assertOk();

    Notification::assertNotSentTo($user, SecurityAlert::class);
});

test('a failed sign-in tells nobody', function (): void {
    $this->postJson('/api/v1/login', [
        'email' => 'taylor@laravel.com',
        'password' => 'wrong-password',
        'device_name' => 'CLI',
    ])->assertUnprocessable();

    Notification::assertNothingSent();
});

test('the user is told about a new api token', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->postJson('/api/v1/user/tokens', ['name' => 'agent', 'abilities' => [TokenAbility::ReadProfile->value]])->assertCreated();

    Notification::assertSentTo($this->user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::TokenCreated);
});

test('the user is told when the password changes', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->putJson('/api/v1/user/password', [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertNoContent();

    Notification::assertSentTo($this->user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::PasswordChanged);
});

test('the user is told when the password is reset', function (): void {
    $this->postJson('/api/v1/forgot-password', ['email' => 'taylor@laravel.com']);

    Notification::assertSentTo($this->user, ResetPassword::class, function (ResetPassword $notification): true {
        $this->postJson('/api/v1/reset-password', [
            'token' => $notification->token,
            'email' => 'taylor@laravel.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        return true;
    });

    Notification::assertSentTo($this->user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::PasswordChanged);
});

test('the current address is told about an email change, even once the change went through', function (string $email): void {
    User::factory()->create(['email' => 'taken@example.com']);
    Sanctum::actingAs($this->user, ['*']);

    $this->patchJson('/api/v1/user', ['name' => $this->user->name, 'email' => $email])->assertOk();

    // By the time the queued alert is sent, the account may already have switched to the new address...
    $this->user->email = $email;

    Notification::assertSentTo($this->user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::EmailChangeRequested
        && $this->user->routeNotificationFor('mail', $alert) === 'taylor@laravel.com');
})->with(['a free address' => 'new@example.com', 'an address another account uses' => 'taken@example.com']);

test('resetting the password, as the alert advises, cancels a pending email change', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->patchJson('/api/v1/user', ['name' => $this->user->name, 'email' => 'attacker@example.com'])->assertOk();

    Notification::assertSentTo($this->user, VerifyNewEmail::class, function (VerifyNewEmail $notification): true {
        $link = $notification->toMail($this->user)->actionUrl;
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

        $this->postJson('/api/v1/forgot-password', ['email' => 'taylor@laravel.com']);

        Notification::assertSentTo($this->user, ResetPassword::class, fn (ResetPassword $reset): bool => $this->postJson('/api/v1/reset-password', [
            'token' => $reset->token,
            'email' => 'taylor@laravel.com',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->isOk());

        $this->getJson($query['url'])->assertForbidden();

        return true;
    });

    expect($this->user->fresh()->email)->toBe('taylor@laravel.com');
});

test('keeping the same email tells nobody', function (): void {
    Sanctum::actingAs($this->user, ['*']);

    $this->patchJson('/api/v1/user', ['name' => 'New Name', 'email' => 'taylor@laravel.com'])->assertOk();

    Notification::assertNothingSent();
});

test('every alert says what happened and how to react', function (SecurityEvent $event): void {
    $mail = new SecurityAlert($event)->toMail();

    expect($mail->subject)->toBe($event->subject())
        ->and($mail->introLines)->toBe([
            $event->description(),
            'If this was you, no further action is required.',
            $event->advice(),
        ]);
})->with(SecurityEvent::cases());
