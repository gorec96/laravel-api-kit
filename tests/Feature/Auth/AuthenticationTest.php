<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('users can exchange their credentials for a token', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/v1/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'CLI',
    ])->assertOk()->assertJsonStructure(['token']);

    expect($user->tokens()->sole()->name)->toBe('CLI');
});

test('the email is matched regardless of case', function (): void {
    $user = User::factory()->create(['email' => 'taylor@laravel.com']);

    $this->postJson('/api/v1/login', [
        'email' => 'Taylor@Laravel.com',
        'password' => 'password',
        'device_name' => 'CLI',
    ])->assertOk();

    expect($user->tokens()->count())->toBe(1);
});

test('outdated password hashes are upgraded on login', function (): void {
    $user = User::factory()->create();

    // The hashed cast refuses a hash made with other options, so it is written straight to the table...
    User::whereKey($user->id)->update(['password' => Hash::make('password', ['rounds' => 5])]);

    $this->postJson('/api/v1/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'CLI',
    ])->assertOk();

    expect(Hash::needsRehash($user->fresh()->password))->toBeFalse();
});

test('users can not authenticate with an invalid password', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/v1/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
        'device_name' => 'CLI',
    ])->assertUnprocessable()->assertJsonValidationErrors('email');

    expect($user->tokens()->count())->toBe(0);
});

test('login attempts are rate limited', function (): void {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
            'device_name' => 'CLI',
        ])->assertUnprocessable();
    }

    $this->postJson('/api/v1/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'CLI',
    ])->assertTooManyRequests();
});

test('users can logout, which revokes the current token only', function (): void {
    $user = User::factory()->create();
    $current = $user->createToken('current');
    $other = $user->createToken('other');

    $this->withToken($current->plainTextToken)
        ->deleteJson('/api/v1/logout')
        ->assertNoContent();

    expect($user->tokens()->pluck('id')->all())->toBe([$other->accessToken->id]);
});

test('guests receive a json 401', function (): void {
    $this->get('/api/v1/user')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);
});
