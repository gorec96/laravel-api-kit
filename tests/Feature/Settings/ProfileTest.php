<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Models\RecoveryCode;
use App\Models\User;
use App\Notifications\VerifyEmail;
use App\Notifications\VerifyNewEmail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

test('the user is returned as a json:api resource', function (): void {
    Sanctum::actingAs($user = User::factory()->create(), ['*']);

    $this->getJson('/api/v1/user')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.api+json')
        ->assertJsonPath('data.type', 'users')
        ->assertJsonPath('data.id', (string) $user->id)
        ->assertJsonPath('data.attributes.email', $user->email)
        ->assertJsonMissingPath('data.attributes.password');
});

test('the user is not returned to a token without the profile:read ability', function (): void {
    $token = User::factory()->create()->createToken('agent', ['unknown:ability'])->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/user')->assertForbidden()->assertJsonMissingPath('data');
});

test('the user is returned to a token with the profile:read ability', function (): void {
    $token = User::factory()->create()->createToken('reader', [TokenAbility::ReadProfile->value])->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/user')->assertOk();
});

test('sparse fieldsets are supported', function (): void {
    Sanctum::actingAs(User::factory()->create(), ['*']);

    $response = $this->getJson('/api/v1/user?fields[users]=name')->assertOk();

    expect(array_keys($response->json('data.attributes')))->toBe(['name']);
});

test('the profile can be updated', function (): void {
    Sanctum::actingAs($user = User::factory()->create(), ['*']);

    $this->patchJson('/api/v1/user', [
        'name' => 'Test User',
        'email' => $user->email,
    ])->assertOk()->assertJsonPath('data.attributes.name', 'Test User');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('the language of the emails can be changed', function (): void {
    Sanctum::actingAs($user = User::factory()->create(), ['*']);

    $this->patchJson('/api/v1/user', [
        'name' => $user->name,
        'email' => $user->email,
        'locale' => 'it',
    ])->assertOk()->assertJsonPath('data.attributes.locale', 'it');

    expect($user->fresh()->preferredLocale())->toBe('it');
});

test('asking for an email of another account answers like asking for a free one', function (): void {
    Notification::fake();
    $this->freezeTime();

    $other = User::factory()->create(['email' => 'taken@example.com']);
    Sanctum::actingAs($user = User::factory()->create(), ['*']);
    $original = $user->only('email', 'email_verified_at');

    $taken = $this->patchJson('/api/v1/user', ['name' => 'New Name', 'email' => 'taken@example.com'])->assertOk();

    Notification::assertNotSentTo($user, VerifyNewEmail::class);
    Notification::assertNothingSentTo($other);

    $free = $this->patchJson('/api/v1/user', ['name' => 'New Name', 'email' => 'new@example.com'])->assertOk();

    expect($taken->json())->toBe($free->json())
        ->and($free->json('data.attributes.name'))->toBe('New Name')
        ->and($free->json('data.attributes.email'))->toBe($original['email'])
        ->and($user->fresh()->only('email', 'email_verified_at'))->toEqual($original)
        ->and($other->fresh()->email)->toBe('taken@example.com');

    Notification::assertSentTo($user, VerifyNewEmail::class, fn (VerifyNewEmail $notification): bool => $user->routeNotificationFor('mail', $notification) === 'new@example.com');
    Notification::assertNotSentTo($user, VerifyEmail::class);
    Notification::assertNothingSentTo($other);
});

test('keeping the current email leaves a pending change in place', function (): void {
    Notification::fake();

    Sanctum::actingAs($user = User::factory()->create(), ['*']);

    $this->patchJson('/api/v1/user', ['name' => $user->name, 'email' => 'new@example.com'])->assertOk();
    $this->patchJson('/api/v1/user', ['name' => 'New Name', 'email' => $user->email])->assertOk();

    expect($user->pendingEmail())->toBe('new@example.com');
});

test('the account can be deleted with the correct password', function (): void {
    $user = User::factory()->create();
    $user->createToken('phone');

    Sanctum::actingAs($user, ['*']);

    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertNoContent();

    expect($user->fresh())->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

test('deleting the account forgets its pending email change', function (): void {
    Notification::fake();

    Sanctum::actingAs($user = User::factory()->create(), ['*']);

    $this->patchJson('/api/v1/user', ['name' => $user->name, 'email' => 'new@example.com'])->assertOk();
    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertNoContent();

    expect($user->pendingEmail())->toBeNull();
});

test('the account is not deleted with the wrong password', function (): void {
    Sanctum::actingAs($user = User::factory()->create(), ['*']);

    $this->deleteJson('/api/v1/user', ['password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    expect($user->fresh())->not->toBeNull();
});

test('the password to delete the account can be tried only five times a minute', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('current')->plainTextToken;

    foreach (range(1, 5) as $ignored) {
        $this->withToken($token)->deleteJson('/api/v1/user', ['password' => 'wrong-password'])->assertUnprocessable();
    }

    $this->withToken($token)->deleteJson('/api/v1/user', ['password' => 'wrong-password'])->assertTooManyRequests();

    expect($user->fresh())->not->toBeNull();
});

test('password changes and account deletion share the same attempts', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('current')->plainTextToken;

    foreach (range(1, 5) as $ignored) {
        $this->withToken($token)->putJson('/api/v1/user/password', ['current_password' => 'wrong-password'])->assertUnprocessable();
    }

    $this->withToken($token)->deleteJson('/api/v1/user', ['password' => 'password'])->assertTooManyRequests();

    expect($user->fresh())->not->toBeNull();
});

test('deleting the account erases its two-factor setup and recovery codes', function (): void {
    Sanctum::actingAs($user = User::factory()->create(), ['*']);
    RecoveryCode::factory()->for($user)->create();

    $this->postJson('/api/v1/user/two-factor', ['password' => 'password'])->assertCreated();
    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertNoContent();

    expect($user->pendingTwoFactorSecret())->toBeNull()
        ->and(RecoveryCode::query()->count())->toBe(0);
});
