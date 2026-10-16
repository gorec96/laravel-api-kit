<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;

test('the email can be verified from the signed link, without a token', function () {
    Event::fake();

    $user = User::factory()->unverified()->create();

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1($user->email),
    ]);

    $this->getJson($url)->assertOk();

    Event::assertDispatched(Verified::class);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
});

test('the email is not verified with an invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
        'id' => $user->id,
        'hash' => sha1('wrong-email'),
    ]);

    $this->getJson($url)->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('the email is not verified with an unsigned link', function () {
    $user = User::factory()->unverified()->create();

    $this->getJson("/api/v1/email/verify/{$user->id}/".sha1($user->email))->assertForbidden();
});

test('a new verification link can be requested', function () {
    Notification::fake();

    Sanctum::actingAs($user = User::factory()->unverified()->create());

    $this->postJson('/api/v1/email/verification-notification')->assertAccepted();

    Notification::assertSentTo($user, VerifyEmail::class);
});
