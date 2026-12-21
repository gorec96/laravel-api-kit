<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

test('the user can list their tokens', function (): void {
    $user = User::factory()->create();
    $current = $user->createToken('laptop');
    $user->createToken('phone');
    User::factory()->create()->createToken('someone else');

    $this->withToken($current->plainTextToken)
        ->getJson('/api/v1/user/tokens')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.type', 'tokens')
        ->assertJsonPath('data.0.meta.current', false)
        ->assertJsonPath('data.1.attributes.name', 'laptop')
        ->assertJsonPath('data.1.meta.current', true)
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('links.next', null);
});

test('the user can create a token limited to some abilities', function (): void {
    $user = User::factory()->create();

    $token = $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/tokens', [
            'name' => 'agent',
            'abilities' => [TokenAbility::ReadProfile->value],
        ])
        ->assertCreated()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->json('token');

    expect($user->tokens()->firstWhere('name', 'agent')->abilities)->toBe([TokenAbility::ReadProfile->value]);

    $this->withToken($token)->getJson('/api/v1/user')->assertOk();
});

test('tokens can only be granted known abilities', function (): void {
    $this->withToken(User::factory()->create()->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/tokens', [
            'name' => 'agent',
            'abilities' => ['*'],
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['abilities.0']);
});

test('limited tokens can not manage the account', function (string $method, string $uri): void {
    $user = User::factory()->create();

    $this->withToken($user->createToken('agent', [TokenAbility::ReadProfile->value])->plainTextToken)
        ->json($method, $uri, ['name' => 'escalated', 'abilities' => [TokenAbility::ReadProfile->value]])
        ->assertForbidden();

    expect($user->tokens()->count())->toBe(1);
})->with([
    'create a token' => ['POST', '/api/v1/user/tokens'],
    'change the password' => ['PUT', '/api/v1/user/password'],
    'update the profile' => ['PATCH', '/api/v1/user'],
    'delete the account' => ['DELETE', '/api/v1/user'],
    'list the tokens' => ['GET', '/api/v1/user/tokens'],
]);

test('an unverified account can not create a token', function (): void {
    Notification::fake();

    $user = User::factory()->unverified()->create();

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/tokens', ['name' => 'agent', 'abilities' => [TokenAbility::ReadProfile->value]])
        ->assertForbidden()
        ->assertJsonPath('message', 'Your email address is not verified.');

    expect($user->tokens()->count())->toBe(1);

    Notification::assertNothingSent();
});

test('a limited token of an unverified account is refused for what it may not do first', function (): void {
    $user = User::factory()->unverified()->create();

    $this->withToken($user->createToken('agent', [TokenAbility::ReadProfile->value])->plainTextToken)
        ->postJson('/api/v1/user/tokens', ['name' => 'escalated', 'abilities' => [TokenAbility::ReadProfile->value]])
        ->assertForbidden()
        ->assertJsonPath('message', 'Invalid ability provided.');

    expect($user->tokens()->count())->toBe(1);
});

test('limited tokens can not revoke tokens', function (): void {
    $user = User::factory()->create();
    $limited = $user->createToken('agent', [TokenAbility::ReadProfile->value]);

    $this->withToken($limited->plainTextToken)
        ->deleteJson("/api/v1/user/tokens/{$limited->accessToken->id}")
        ->assertForbidden();

    expect($limited->accessToken->fresh())->not->toBeNull();
});

test('the user can revoke one of their tokens', function (): void {
    $user = User::factory()->create();
    $current = $user->createToken('laptop');
    $phone = $user->createToken('phone');

    $this->withToken($current->plainTextToken)
        ->deleteJson("/api/v1/user/tokens/{$phone->accessToken->id}")
        ->assertNoContent();

    expect($user->tokens()->pluck('id')->all())->toBe([$current->accessToken->id]);
});

test('the user can not revoke tokens of other users', function (): void {
    $user = User::factory()->create();
    $foreign = User::factory()->create()->createToken('foreign');

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->deleteJson("/api/v1/user/tokens/{$foreign->accessToken->id}")
        ->assertNotFound();

    expect($foreign->accessToken->fresh())->not->toBeNull();
});
