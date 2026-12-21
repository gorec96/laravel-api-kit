<?php

declare(strict_types=1);

use App\Actions\CreateTwoFactorAuthentication;
use App\Enums\SecurityEvent;
use App\Enums\TokenAbility;
use App\Models\User;
use App\Notifications\SecurityAlert;
use App\Services\TwoFactorCodes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function (): void {
    $this->freezeTime();

    $this->code = fn (string $secret, int $steps = 0): string => new Google2FA()->oathTotp($secret, intdiv(now()->getTimestamp(), TwoFactorCodes::PERIOD) + $steps);
});

test('setting up two-factor authentication gives a secret for the app, without turning it on yet', function (): void {
    $user = User::factory()->create();

    $response = $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/two-factor', ['password' => 'password'])
        ->assertCreated()
        ->assertHeader('Cache-Control', 'no-store, private');

    $secret = $response->json('secret');

    expect($secret)->toMatch('/^[A-Z2-7]{32}$/')
        ->and($response->json('otpauth_url'))->toStartWith('otpauth://totp/')->toContain("secret={$secret}")
        ->and($user->fresh()->hasTwoFactorEnabled())->toBeFalse()
        ->and($user->fresh()->two_factor_secret)->toBeNull()
        ->and($user->pendingTwoFactorSecret())->toBe($secret);
});

test('setting up two-factor authentication needs the password', function (): void {
    $user = User::factory()->create();

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/two-factor', ['password' => 'wrong-password'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    expect($user->pendingTwoFactorSecret())->toBeNull();
});

test('a code from the app turns two-factor authentication on, signing out every other device', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $current = $user->createToken('laptop');
    $user->createToken('phone');
    $secret = $this->withToken($current->plainTextToken)->postJson('/api/v1/user/two-factor', ['password' => 'password'])->json('secret');

    $codes = $this->withToken($current->plainTextToken)
        ->postJson('/api/v1/user/two-factor/confirmation', ['code' => ($this->code)($secret)])
        ->assertCreated()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->json('recovery_codes');

    $user->refresh();

    expect($user->hasTwoFactorEnabled())->toBeTrue()
        ->and($user->two_factor_secret)->toBe($secret)
        ->and(DB::table('users')->value('two_factor_secret'))->not->toContain($secret)
        ->and($user->pendingTwoFactorSecret())->toBeNull()
        ->and($user->tokens()->pluck('id')->all())->toBe([$current->accessToken->id])
        ->and($codes)->toHaveCount(8)
        ->and($user->recoveryCodes()->pluck('hash')->all())->toEqualCanonicalizing(array_map(fn (string $code): string => hash('sha256', $code), $codes));

    Notification::assertSentTo($user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::TwoFactorEnabled);
});

test('turning two-factor authentication on cancels a pending email change', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $token = $user->createToken('laptop')->plainTextToken;
    $this->withToken($token)->patchJson('/api/v1/user', ['name' => $user->name, 'email' => 'attacker@example.com'])->assertOk();
    $secret = $this->withToken($token)->postJson('/api/v1/user/two-factor', ['password' => 'password'])->json('secret');

    $this->withToken($token)
        ->postJson('/api/v1/user/two-factor/confirmation', ['code' => ($this->code)($secret)])
        ->assertCreated();

    expect($user->pendingEmail())->toBeNull();
});

test('the secret saved is the one the code was checked against, even if a new setup starts meanwhile', function (): void {
    $user = User::factory()->create();
    $token = $user->createToken('laptop')->plainTextToken;
    $secret = $this->withToken($token)->postJson('/api/v1/user/two-factor', ['password' => 'password'])->json('secret');

    // Another tab starts a new setup between the check of the code and the save...
    $this->app->resolving(CreateTwoFactorAuthentication::class, function () use ($user): void {
        Cache::put($user->pendingTwoFactorSecretCacheKey(), Crypt::encryptString('JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP'));
    });

    $this->withToken($token)
        ->postJson('/api/v1/user/two-factor/confirmation', ['code' => ($this->code)($secret)])
        ->assertCreated();

    expect($user->fresh()->two_factor_secret)->toBe($secret);
});

test('two-factor authentication stays off without the right code', function (array $body): void {
    $user = User::factory()->create();
    $token = $user->createToken('laptop')->plainTextToken;
    $this->withToken($token)->postJson('/api/v1/user/two-factor', ['password' => 'password'])->assertCreated();

    $this->withToken($token)
        ->postJson('/api/v1/user/two-factor/confirmation', $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
})->with([
    'no code' => [[]],
    'a wrong code' => [['code' => '000000']],
    'not six digits' => [['code' => 'abcdef']],
]);

test('a setup that expired or never started can not be confirmed', function (bool $started): void {
    $user = User::factory()->create();
    $token = $user->createToken('laptop')->plainTextToken;
    $secret = $started ? $this->withToken($token)->postJson('/api/v1/user/two-factor', ['password' => 'password'])->json('secret') : new Google2FA()->generateSecretKey(32);

    $this->travel(16)->minutes();

    $this->withToken($token)
        ->postJson('/api/v1/user/two-factor/confirmation', ['code' => ($this->code)($secret)])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code' => 'start again']);

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
})->with(['expired' => true, 'never started' => false]);

test('two-factor authentication can not be set up twice', function (string $uri, array $body): void {
    $user = User::factory()->withTwoFactor()->create();
    $secret = $user->two_factor_secret;

    $this->withToken($user->createToken('laptop')->plainTextToken)->postJson($uri, $body)->assertForbidden();

    expect($user->fresh()->two_factor_secret)->toBe($secret);
})->with([
    'start' => ['/api/v1/user/two-factor', ['password' => 'password']],
    'confirm' => ['/api/v1/user/two-factor/confirmation', ['code' => '123456']],
]);

test('a limited token can not touch two-factor authentication', function (): void {
    $user = User::factory()->create();

    $this->withToken($user->createToken('agent', [TokenAbility::ReadProfile->value])->plainTextToken)
        ->postJson('/api/v1/user/two-factor', ['password' => 'password'])
        ->assertForbidden();

    expect($user->pendingTwoFactorSecret())->toBeNull();
});

test('an unverified account can not set up two-factor authentication', function (): void {
    $user = User::factory()->unverified()->create();

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/two-factor', ['password' => 'password'])
        ->assertForbidden()
        ->assertJsonPath('message', 'Your email address is not verified.');

    expect($user->pendingTwoFactorSecret())->toBeNull();
});

test('an unverified account can not turn two-factor authentication on, even with a setup waiting', function (): void {
    $user = User::factory()->unverified()->create();
    $secret = new Google2FA()->generateSecretKey(32);
    Cache::put($user->pendingTwoFactorSecretCacheKey(), Crypt::encryptString($secret));

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/two-factor/confirmation', ['code' => ($this->code)($secret)])
        ->assertForbidden()
        ->assertJsonPath('message', 'Your email address is not verified.');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse()
        ->and($user->fresh()->two_factor_secret)->toBeNull();
});

test('an unverified account with two-factor authentication on can still turn it off or replace the recovery codes', function (string $method, string $uri, int $status): void {
    Notification::fake();

    $user = User::factory()->withTwoFactor()->unverified()->create();

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->json($method, $uri, ['password' => 'password', 'code' => ($this->code)($user->two_factor_secret)])
        ->assertStatus($status);
})->with([
    'turn it off' => ['DELETE', '/api/v1/user/two-factor', 204],
    'replace the recovery codes' => ['POST', '/api/v1/user/two-factor/recovery-codes', 201],
]);

test('new recovery codes replace the old ones', function (): void {
    Notification::fake();

    $user = User::factory()->withTwoFactor()->create();
    $user->recoveryCodes()->create(['hash' => hash('sha256', 'old-code')]);

    $codes = $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/two-factor/recovery-codes', ['password' => 'password', 'code' => ($this->code)($user->two_factor_secret)])
        ->assertCreated()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->json('recovery_codes');

    expect($codes)->toHaveCount(8)
        ->and($user->recoveryCodes()->where('hash', hash('sha256', 'old-code'))->exists())->toBeFalse()
        ->and($user->recoveryCodes()->count())->toBe(8);

    Notification::assertSentTo($user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::RecoveryCodesCreated);
});

test('new recovery codes need two-factor authentication', function (): void {
    $user = User::factory()->create();

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/two-factor/recovery-codes', ['password' => 'password', 'code' => '123456'])
        ->assertForbidden();

    expect($user->recoveryCodes()->count())->toBe(0);
});

test('new recovery codes need the password and a right code, not the password alone', function (array $body, string $field): void {
    $user = User::factory()->withTwoFactor()->create();
    $user->recoveryCodes()->create(['hash' => hash('sha256', 'old-code')]);
    $body = array_map(fn (string $value): string => $value === 'CURRENT' ? ($this->code)($user->two_factor_secret) : $value, $body);

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->postJson('/api/v1/user/two-factor/recovery-codes', $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect($user->recoveryCodes()->pluck('hash')->all())->toBe([hash('sha256', 'old-code')]);
})->with([
    'the password alone' => [['password' => 'password'], 'code'],
    'a wrong code' => [['password' => 'password', 'code' => '000000'], 'code'],
    'a wrong password' => [['password' => 'wrong-password', 'code' => 'CURRENT'], 'password'],
]);

test('two-factor authentication can be turned off with the password and a code', function (string $field): void {
    Notification::fake();

    $user = User::factory()->withTwoFactor()->create();
    $user->recoveryCodes()->create(['hash' => hash('sha256', 'recovery-code')]);
    $value = $field === 'code' ? ($this->code)($user->two_factor_secret) : 'recovery-code';

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->deleteJson('/api/v1/user/two-factor', ['password' => 'password', $field => $value])
        ->assertNoContent();

    $user->refresh();

    expect($user->hasTwoFactorEnabled())->toBeFalse()
        ->and($user->two_factor_secret)->toBeNull()
        ->and($user->recoveryCodes()->count())->toBe(0);

    Notification::assertSentTo($user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::TwoFactorDisabled);
})->with(['a code from the app' => 'code', 'a recovery code' => 'recovery_code']);

test('turning two-factor authentication off needs the password and a right code', function (array $body, string $field): void {
    $user = User::factory()->withTwoFactor()->create();
    $body = array_map(fn (string $value): string => $value === 'CURRENT' ? ($this->code)($user->two_factor_secret) : $value, $body);

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->deleteJson('/api/v1/user/two-factor', $body)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();
})->with([
    'no code' => [['password' => 'password'], 'code'],
    'a wrong code' => [['password' => 'password', 'code' => '000000'], 'code'],
    'a wrong recovery code' => [['password' => 'password', 'recovery_code' => 'not-a-code'], 'recovery_code'],
    'a wrong password' => [['password' => 'wrong-password', 'code' => 'CURRENT'], 'password'],
]);

test('two-factor authentication that is off can not be turned off', function (): void {
    $user = User::factory()->create();

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->deleteJson('/api/v1/user/two-factor', ['password' => 'password', 'code' => '123456'])
        ->assertForbidden();
});

test('the user sees when two-factor authentication was turned on, never the secret', function (): void {
    $user = User::factory()->withTwoFactor()->create();

    $this->withToken($user->createToken('laptop')->plainTextToken)
        ->getJson('/api/v1/user')
        ->assertOk()
        ->assertJsonPath('data.attributes.two_factor_confirmed_at', now()->startOfSecond()->toJSON())
        ->assertJsonMissingPath('data.attributes.two_factor_secret');
});
