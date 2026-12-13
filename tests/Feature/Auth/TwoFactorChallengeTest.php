<?php

declare(strict_types=1);

use App\Enums\SecurityEvent;
use App\Models\User;
use App\Notifications\SecurityAlert;
use App\Services\TwoFactorCodes;
use Illuminate\Support\Facades\Notification;
use PragmaRX\Google2FA\Google2FA;

beforeEach(function (): void {
    $this->freezeTime();

    $this->user = User::factory()->withTwoFactor()->create(['email' => 'taylor@laravel.com']);
    $this->code = fn (int $steps = 0): string => new Google2FA()->oathTotp($this->user->two_factor_secret, intdiv(now()->getTimestamp(), TwoFactorCodes::PERIOD) + $steps);
    $this->login = fn (array $body = [], string $ip = '127.0.0.1') => $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson('/api/v1/login', [
        'email' => 'taylor@laravel.com',
        'password' => 'password',
        'device_name' => 'CLI',
        ...$body,
    ]);
});

test('the password alone asks for the code, without a token', function (): void {
    ($this->login)()
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code' => 'The two-factor authentication code is required.'])
        ->assertJsonMissingPath('token');

    expect($this->user->tokens()->count())->toBe(0);
});

test('the password and a code from the app give a token', function (): void {
    Notification::fake();

    ($this->login)(['code' => ($this->code)()])->assertOk()->assertJsonStructure(['token']);

    expect($this->user->tokens()->sole()->name)->toBe('CLI');

    Notification::assertSentTo($this->user, SecurityAlert::class, fn (SecurityAlert $alert): bool => $alert->event === SecurityEvent::SignIn);
});

test('a wrong password answers the same whether or not two-factor authentication is on', function (): void {
    User::factory()->create(['email' => 'other@laravel.com']);

    $withTwoFactor = ($this->login)(['password' => 'wrong-password'])->assertUnprocessable();
    $withoutTwoFactor = ($this->login)(['email' => 'other@laravel.com', 'password' => 'wrong-password'], '127.0.0.2')->assertUnprocessable();

    expect($withTwoFactor->json())->toBe($withoutTwoFactor->json())
        ->and($withTwoFactor->json('errors'))->toHaveKey('email')->not->toHaveKey('code');
});

test('a wrong code gives no token and tells nobody', function (): void {
    Notification::fake();

    ($this->login)(['code' => '000000'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['code' => 'The two-factor authentication code is invalid.']);

    expect($this->user->tokens()->count())->toBe(0);

    Notification::assertNothingSent();
});

test('a code works only once', function (): void {
    $code = ($this->code)();

    ($this->login)(['code' => $code])->assertOk();
    ($this->login)(['code' => $code])->assertUnprocessable()->assertJsonValidationErrors('code');

    expect($this->user->tokens()->count())->toBe(1);
});

test('a code from a clock a little off is accepted, an older one is not', function (int $steps, bool $accepted): void {
    $response = ($this->login)(['code' => ($this->code)($steps)]);

    expect($response->status())->toBe($accepted ? 200 : 422);
})->with([
    'one step behind' => [-1, true],
    'one step ahead' => [1, true],
    'two steps behind' => [-2, false],
    'two steps ahead' => [2, false],
]);

test('a recovery code signs in once', function (): void {
    $this->user->recoveryCodes()->create(['hash' => hash('sha256', 'recovery-code')]);

    ($this->login)(['recovery_code' => 'recovery-code'])->assertOk()->assertJsonStructure(['token']);
    ($this->login)(['recovery_code' => 'recovery-code'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['recovery_code' => 'The recovery code is invalid.']);

    expect($this->user->recoveryCodes()->count())->toBe(0)
        ->and($this->user->tokens()->count())->toBe(1);
});

test('wrong codes are limited per account, from every address together', function (): void {
    foreach (range(1, 5) as $attempt) {
        ($this->login)(['code' => '000000'], "10.0.0.{$attempt}")->assertUnprocessable();
    }

    ($this->login)(['code' => ($this->code)()], '10.0.0.6')->assertTooManyRequests();

    expect($this->user->tokens()->count())->toBe(0);
});
