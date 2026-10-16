<?php

declare(strict_types=1);

use App\Models\User;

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
        ->assertJsonPath('data.1.meta.current', true);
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
