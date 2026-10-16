<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

/**
 * Get the signed API path the frontend receives in the verification link.
 */
function verificationPath(User $user): string
{
    $link = (new VerifyEmail)->toMail($user)->actionUrl;

    expect($link)->toStartWith(config('app.frontend_url').'/verify-email?url=');

    parse_str(parse_url($link, PHP_URL_QUERY), $query);

    return $query['url'];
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

    Sanctum::actingAs($user = User::factory()->unverified()->create());

    $this->postJson('/api/v1/email/verification-notification')->assertAccepted();

    Notification::assertSentTo($user, VerifyEmail::class);
});
