<?php

declare(strict_types=1);

use App\Models\User;
use App\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('new users can register and receive a token', function (): void {
    Notification::fake();

    $response = $this->postJson('/api/v1/register', [
        'name' => 'Taylor Otwell',
        'email' => 'taylor@laravel.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'device_name' => 'iPhone',
    ]);

    $response->assertCreated()->assertJsonStructure(['token'])->assertHeader('Cache-Control', 'no-store, private');

    $user = User::firstWhere('email', 'taylor@laravel.com');

    expect($user->tokens()->sole()->name)->toBe('iPhone');

    Notification::assertSentTo($user, VerifyEmail::class);

    $this->withToken($response->json('token'))
        ->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.attributes.email', 'taylor@laravel.com');
});

test('registration requires valid data', function (): void {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->postJson('/api/v1/register', [
        'email' => 'taken@example.com',
        'password' => 'password',
        'password_confirmation' => 'different',
    ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'email', 'password', 'device_name']);
});

test('emails must be lowercase, so one mailbox can not hold two accounts', function (): void {
    $this->postJson('/api/v1/register', [
        'name' => 'Taylor Otwell',
        'email' => 'Taylor@laravel.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'device_name' => 'iPhone',
    ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
});

test('registration rejects fields it does not know', function (): void {
    $this->postJson('/api/v1/register', [
        'name' => 'Taylor Otwell',
        'email' => 'taylor@laravel.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'device_name' => 'iPhone',
        'is_admin' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors(['is_admin']);

    expect(User::count())->toBe(0);
});
