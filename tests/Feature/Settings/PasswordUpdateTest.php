<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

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
