<?php

declare(strict_types=1);

use App\Enums\TokenAbility;
use App\Models\User;
use App\Notifications\VerifyEmail;
use App\Notifications\VerifyNewEmail;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail as BaseVerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

/**
 * Get the signed API path the frontend receives in the verification link.
 */
function verificationPath(User $user, BaseVerifyEmail $notification = new VerifyEmail): string
{
    $link = $notification->toMail($user)->actionUrl;

    expect($link)->toStartWith(config('app.frontend_url').'/verify-email?url=');

    parse_str(parse_url($link, PHP_URL_QUERY), $query);

    return $query['url'];
}

/**
 * Ask to change the user's email to a free address and get the signed API path sent there.
 */
function newEmailPath(User $user, string $email): string
{
    Sanctum::actingAs($user, ['*']);

    test()->patchJson('/api/v1/user', ['name' => $user->name, 'email' => $email])->assertOk();

    return verificationPath($user, Notification::sent($user, VerifyNewEmail::class)->last());
}

test('the email can be verified from the link, without a token', function (): void {
    Event::fake();

    $user = User::factory()->unverified()->create();

    $this->getJson(verificationPath($user))->assertOk();

    Event::assertDispatched(Verified::class);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('the email is not verified with an invalid hash', function (): void {
    $user = User::factory()->unverified()->create();

    $path = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1('wrong-email'),
    ], absolute: false);

    $this->getJson($path)->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the email is not verified with a tampered link', function (): void {
    $user = User::factory()->unverified()->create();
    $other = User::factory()->unverified()->create();

    $path = str_replace("/verify/{$user->id}/", "/verify/{$other->id}/", verificationPath($user));

    $this->getJson($path)->assertForbidden();

    expect($other->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the email is not verified with an expired link', function (): void {
    $user = User::factory()->unverified()->create();

    $path = verificationPath($user);

    $this->travel(61)->minutes();

    $this->getJson($path)->assertForbidden();
});

test('a new verification link can be requested', function (): void {
    Notification::fake();

    Sanctum::actingAs($user = User::factory()->unverified()->create(), ['*']);

    $this->postJson('/api/v1/email/verification-notification')->assertAccepted();

    Notification::assertSentTo($user, VerifyEmail::class);
});

test('a limited token can not request a new verification link', function (): void {
    Notification::fake();

    Sanctum::actingAs(User::factory()->unverified()->create(), [TokenAbility::ReadProfile->value]);

    $this->postJson('/api/v1/email/verification-notification')->assertForbidden();

    Notification::assertNothingSent();
});

test('a new email address is applied and verified from the link sent to it', function (): void {
    Notification::fake();
    Event::fake([Verified::class]);

    $user = User::factory()->unverified()->create();

    $this->getJson(newEmailPath($user, 'new@example.com'))->assertOk();

    Event::assertDispatched(Verified::class);

    expect($user->fresh())
        ->email->toBe('new@example.com')
        ->hasVerifiedEmail()->toBeTrue()
        ->and($user->pendingEmail())->toBeNull();
});

test('the link for the current address does not apply a pending change', function (): void {
    Notification::fake();

    $user = User::factory()->unverified()->create();
    newEmailPath($user, 'new@example.com');

    $this->getJson(verificationPath($user))->assertOk();

    expect($user->fresh())
        ->email->toBe($user->email)
        ->hasVerifiedEmail()->toBeTrue()
        ->and($user->pendingEmail())->toBe('new@example.com');
});

test('a new request withdraws the link of the previous one', function (string $secondEmail): void {
    Notification::fake();

    $user = User::factory()->create();
    $path = newEmailPath($user, 'first@example.com');

    $this->patchJson('/api/v1/user', ['name' => $user->name, 'email' => $secondEmail])->assertOk();

    $this->getJson($path)->assertForbidden();

    expect($user->fresh()->email)->toBe($user->email);
})->with([
    'a free address' => fn (): string => 'second@example.com',
    'an address in use' => fn (): string => User::factory()->create()->email,
]);

test('the link of a new email address fails once another account takes it', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $path = newEmailPath($user, 'new@example.com');

    User::factory()->create(['email' => 'new@example.com']);

    $this->getJson($path)->assertForbidden();

    expect($user->fresh()->email)->toBe($user->email);
});

test('the link of a new email address expires', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $path = newEmailPath($user, 'new@example.com');

    $this->travel(61)->minutes();

    $this->getJson($path)->assertForbidden();

    expect($user->fresh()->email)->toBe($user->email);
});

test('an address taken while its link is opened fails like an invalid link', function (): void {
    Notification::fake();

    $user = User::factory()->create();
    $path = newEmailPath($user, 'new@example.com');

    User::updating(function (): void {
        User::factory()->create(['email' => 'new@example.com']);
    });

    $this->getJson($path)->assertForbidden();

    expect($user->fresh()->email)->toBe($user->email);
});
