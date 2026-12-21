<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;

test('the password can be updated, signing out the other devices', function (): void {
    $user = User::factory()->create();
    $current = $user->createToken('current');
    $user->createToken('other');

    $this->withToken($current->plainTextToken)->putJson('/api/v1/user/password', [
        'current_password' => 'password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertNoContent();

    expect(Hash::check('new-password', $user->fresh()->password))->toBeTrue()
        ->and($user->tokens()->pluck('id')->all())->toBe([$current->accessToken->id]);
});

test('the current password must be correct', function (): void {
    $user = User::factory()->create();

    $this->withToken($user->createToken('current')->plainTextToken)->putJson('/api/v1/user/password', [
        'current_password' => 'wrong-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
});

test('the current password can be tried only five times a minute', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('current')->plainTextToken;

    $attempt = fn (): TestResponse => $this->withToken($token)->putJson('/api/v1/user/password', [
        'current_password' => 'wrong-password',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    foreach (range(1, 5) as $ignored) {
        $attempt()->assertUnprocessable();
    }

    $attempt()->assertTooManyRequests();

    expect(Hash::check('password', $user->fresh()->password))->toBeTrue();
});

test('other throttled requests and limited tokens do not use up the current password attempts', function (): void {
    Notification::fake();

    $user = User::factory()->unverified()->create();
    $limitedToken = $user->createToken('reader', [TokenAbility::ReadProfile->value])->plainTextToken;

    foreach (range(1, 3) as $ignored) {
        $this->withToken($limitedToken)->putJson('/api/v1/user/password')->assertForbidden();
        $this->withToken($limitedToken)->deleteJson('/api/v1/user', ['password' => 'wrong-password'])->assertForbidden();
    }

    Sanctum::actingAs($user, ['*']);

    foreach (range(1, 5) as $ignored) {
        $this->postJson('/api/v1/user/tokens', ['name' => 'agent', 'abilities' => [TokenAbility::ReadProfile->value]])->assertForbidden();
    }

    $this->postJson('/api/v1/email/verification-notification')->assertAccepted();

    foreach (range(1, 5) as $ignored) {
        $this->putJson('/api/v1/user/password')->assertUnprocessable();
    }
});
