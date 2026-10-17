<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

test('a reset link pointing at the frontend can be requested', function (): void {
    Notification::fake();

    $user = User::factory()->create();

    $this->postJson('/api/v1/forgot-password', ['email' => $user->email])->assertOk();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
        $url = $notification->toMail($user)->actionUrl;

        return str_starts_with($url, config('app.frontend_url').'/reset-password?token=');
    });
});

test('a reset link can be requested regardless of the email case', function (): void {
    Notification::fake();

    $user = User::factory()->create(['email' => 'taylor@laravel.com']);

    $this->postJson('/api/v1/forgot-password', ['email' => 'Taylor@Laravel.com'])->assertOk();

    Notification::assertSentTo($user, ResetPassword::class);
});

test('unknown emails get the same answer', function (): void {
    Notification::fake();

    $this->postJson('/api/v1/forgot-password', ['email' => 'nobody@example.com'])->assertOk();

    Notification::assertNothingSent();
});

test('the password can be reset with a valid token, revoking every token', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $user->createToken('stolen');

    $this->postJson('/api/v1/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): true {
        $this->postJson('/api/v1/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        return true;
    });

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->count())->toBe(0);
});

test('the password can not be reset with an invalid token', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/v1/reset-password', [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');
});
