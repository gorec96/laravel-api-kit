<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Models\User;
use App\Notifications\VerifyNewEmail;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->token = $this->user->createToken('laptop');
    $this->body = ['name' => 'agent', 'abilities' => [TokenAbility::ReadProfile->value]];
});

test('a retry with the same key gets the first response without running again', function (): void {
    Notification::fake();
    $body = ['name' => $this->user->name, 'email' => 'new@example.com'];

    $first = $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'new-email')
        ->patchJson('/api/v1/user', $body)
        ->assertOk()
        ->assertHeaderMissing('Idempotent-Replayed');

    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'new-email')
        ->patchJson('/api/v1/user', $body)
        ->assertOk()
        ->assertHeader('Idempotent-Replayed', 'true')
        ->assertExactJson($first->json());

    Notification::assertSentToTimes($this->user, VerifyNewEmail::class, 1);
});

test('a retry of a request whose response held a secret gets a 409, never the secret', function (): void {
    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', $this->body)
        ->assertCreated()
        ->assertHeaderMissing('Idempotent-Replayed');

    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', $this->body)
        ->assertConflict()
        ->assertHeader('Idempotent-Replayed', 'true')
        ->assertJsonMissingPath('token');

    $stored = Cache::get('idempotency:'.$this->token->accessToken->id.':'.hash('sha256', 'create-agent'));
    $kept = json_decode(new Encrypter(hash_hmac('sha256', $this->token->accessToken->token, config('app.key'), true), config('app.cipher'))->decryptString($stored), true);

    expect(array_keys($kept))->toBe(['fingerprint'])
        ->and($this->user->tokens()->where('name', 'agent')->count())->toBe(1);
});

test('browsers can tell a replayed response', function (): void {
    $exposed = $this->getJson('/api/v1/user', ['Origin' => 'http://localhost:3000'])->headers->get('Access-Control-Expose-Headers');

    expect(explode(', ', (string) $exposed))->toContain('Idempotent-Replayed');
});

test('a retried password change gets its success back, not a wrong current password', function (): void {
    $body = ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'];

    foreach (['missing', 'true'] as $replayed) {
        $response = $this->withToken($this->token->plainTextToken)
            ->withHeader('Idempotency-Key', 'new-password')
            ->putJson('/api/v1/user/password', $body)
            ->assertNoContent();

        expect($response->headers->get('Idempotent-Replayed') ?? 'missing')->toBe($replayed);
    }

    expect(Hash::check('new-password', $this->user->fresh()->password))->toBeTrue();
});

test('a retried revocation gets its success back, not a 404', function (): void {
    $agent = $this->user->createToken('agent')->accessToken;

    foreach ([1, 2] as $attempt) {
        $this->withToken($this->token->plainTextToken)
            ->withHeader('Idempotency-Key', 'revoke-agent')
            ->deleteJson("/api/v1/user/tokens/{$agent->id}")
            ->assertNoContent();
    }
});

test('reading requests are never replayed', function (): void {
    $this->withToken($this->token->plainTextToken)->withHeader('Idempotency-Key', 'read')->getJson('/api/v1/user')->assertOk();

    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'read')
        ->getJson('/api/v1/user')
        ->assertOk()
        ->assertHeaderMissing('Idempotent-Replayed');
});

test('requests without a key always run', function (): void {
    $this->withToken($this->token->plainTextToken)->postJson('/api/v1/user/tokens', $this->body)->assertCreated();
    $this->withToken($this->token->plainTextToken)->postJson('/api/v1/user/tokens', $this->body)->assertCreated();

    expect($this->user->tokens()->where('name', 'agent')->count())->toBe(2);
});

test('a key reused for a different request is refused', function (): void {
    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', $this->body)
        ->assertCreated();

    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', [...$this->body, 'name' => 'other agent'])
        ->assertUnprocessable();

    expect($this->user->tokens()->where('name', 'other agent')->exists())->toBeFalse();
});

test('a key belongs to the token that sent it', function (): void {
    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', $this->body)
        ->assertCreated();

    $this->app['auth']->forgetGuards();

    $this->withToken($this->user->createToken('phone')->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', $this->body)
        ->assertCreated()
        ->assertHeaderMissing('Idempotent-Replayed');

    expect($this->user->tokens()->where('name', 'agent')->count())->toBe(2);
});

test('a key still being processed answers 409', function (): void {
    $lock = Cache::lock('idempotency:'.$this->token->accessToken->id.':'.hash('sha256', 'create-agent').':lock', 60);
    $lock->get();

    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', $this->body)
        ->assertConflict();

    $lock->release();

    expect($this->user->tokens()->where('name', 'agent')->exists())->toBeFalse();
});

test('a failed request is not kept, so it can be retried for real', function (): void {
    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', ['name' => 'agent'])
        ->assertUnprocessable();

    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'create-agent')
        ->postJson('/api/v1/user/tokens', $this->body)
        ->assertCreated()
        ->assertHeaderMissing('Idempotent-Replayed');
});

test('the kept response is encrypted with a key only its token yields', function (): void {
    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'rename')
        ->patchJson('/api/v1/user', ['name' => 'Taylor Otwell', 'email' => $this->user->email])
        ->assertOk();

    $stored = Cache::get('idempotency:'.$this->token->accessToken->id.':'.hash('sha256', 'rename'));

    expect($stored)->toBeString()->not->toContain('Taylor Otwell')
        ->and(fn () => Crypt::decryptString($stored))->toThrow(DecryptException::class);
});

test('guest requests are never replayed', function (): void {
    foreach ([1, 2] as $attempt) {
        $this->withHeader('Idempotency-Key', 'login')->postJson('/api/v1/login', [
            'email' => $this->user->email,
            'password' => 'password',
            'device_name' => 'CLI',
        ])->assertOk()->assertHeaderMissing('Idempotent-Replayed');
    }

    expect($this->user->tokens()->where('name', 'CLI')->count())->toBe(2);
});

test('a sign-in sent with a token never keeps the new token for a retry', function (): void {
    $credentials = ['email' => $this->user->email, 'password' => 'password', 'device_name' => 'CLI'];

    $this->withToken($this->token->plainTextToken)->withHeader('Idempotency-Key', 'login')->postJson('/api/v1/login', $credentials)->assertOk();

    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', 'login')
        ->postJson('/api/v1/login', $credentials)
        ->assertConflict()
        ->assertJsonMissingPath('token');
});

test('a key longer than 255 characters is refused', function (): void {
    $this->withToken($this->token->plainTextToken)
        ->withHeader('Idempotency-Key', str_repeat('a', 256))
        ->postJson('/api/v1/user/tokens', $this->body)
        ->assertBadRequest();

    expect($this->user->tokens()->where('name', 'agent')->exists())->toBeFalse();
});
