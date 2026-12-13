<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

test('users can exchange their credentials for a token', function (): void {
    $user = User::factory()->create();

    $this->postJson('/api/v1/login', [
        'email' => $user->email,
        'password' => 'password',
        'device_name' => 'CLI',
    ])->assertOk()->assertJsonStructure(['token'])->assertHeader('Cache-Control', 'no-store, private');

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

test('a forged remember me cookie does not authenticate', function (): void {
    $user = User::factory()->create();

    $this->withCredentials()->withUnencryptedCookie(Auth::guard('web')->getRecallerName(), "{$user->id}|{$user->getRememberToken()}|{$user->getAuthPassword()}")
        ->getJson('/api/v1/user')
        ->assertUnauthorized();
});

test('a remember me cookie does not widen the abilities of a token', function (): void {
    $holder = User::factory()->create();
    $other = User::factory()->create();

    $this->withCredentials()->withUnencryptedCookie(Auth::guard('web')->getRecallerName(), "{$other->id}|{$other->getRememberToken()}|{$other->getAuthPassword()}")
        ->withToken($holder->createToken('agent', [TokenAbility::ReadProfile->value])->plainTextToken);

    $this->getJson('/api/v1/user')->assertOk()->assertJsonPath('data.id', (string) $holder->id);
    $this->getJson('/api/v1/user/tokens')->assertForbidden();
});

test('guests receive a json 401', function (): void {
    $this->get('/api/v1/user')
        ->assertUnauthorized()
        ->assertExactJson(['message' => 'Unauthenticated.']);
});

test('the csrf cookie route of cookie based auth is not registered', function (): void {
    $this->get('/sanctum/csrf-cookie')->assertNotFound();
});
