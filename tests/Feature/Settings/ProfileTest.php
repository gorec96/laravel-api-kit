<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

test('the user is returned as a json:api resource', function () {
    Sanctum::actingAs($user = User::factory()->create());

    $this->getJson('/api/v1/user')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/vnd.api+json')
        ->assertJsonPath('data.type', 'users')
        ->assertJsonPath('data.id', (string) $user->id)
        ->assertJsonPath('data.attributes.email', $user->email)
        ->assertJsonMissingPath('data.attributes.password');
});

test('sparse fieldsets are supported', function () {
    Sanctum::actingAs(User::factory()->create());

    $response = $this->getJson('/api/v1/user?fields[users]=name')->assertOk();

    expect(array_keys($response->json('data.attributes')))->toBe(['name']);
});

test('the profile can be updated', function () {
    Sanctum::actingAs($user = User::factory()->create());

    $this->patchJson('/api/v1/user', [
        'name' => 'Test User',
        'email' => $user->email,
    ])->assertOk()->assertJsonPath('data.attributes.name', 'Test User');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('changing the email requires verifying it again', function () {
    Notification::fake();

    Sanctum::actingAs($user = User::factory()->create());

    $this->patchJson('/api/v1/user', [
        'name' => $user->name,
        'email' => 'new@example.com',
    ])->assertOk();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('the account can be deleted with the correct password', function () {
    $user = User::factory()->create();
    $user->createToken('phone');

    Sanctum::actingAs($user);

    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertNoContent();

    expect($user->fresh())->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

test('the account is not deleted with the wrong password', function () {
    Sanctum::actingAs($user = User::factory()->create());

    $this->deleteJson('/api/v1/user', ['password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    expect($user->fresh())->not->toBeNull();
});
