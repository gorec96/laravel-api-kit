<?php

declare(strict_types=1);

use App\Enums\Language;
use App\Enums\SecurityEvent;
use App\Models\User;
use App\Notifications\ResetPassword;
use App\Notifications\SecurityAlert;
use App\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('users choose the language of their emails when they register', function (): void {
    Notification::fake();

    $this->postJson('/api/v1/register', [
        'name' => 'Taylor Otwell',
        'email' => 'taylor@laravel.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'device_name' => 'iPhone',
        'locale' => Language::Italian->value,
    ])->assertCreated();

    $user = User::firstWhere('email', 'taylor@laravel.com');

    expect($user->preferredLocale())->toBe('it');

    Notification::assertSentTo($user, VerifyEmail::class, fn (VerifyEmail $notification, array $channels, User $notifiable, ?string $locale): bool => $locale === 'it');
});

test('emails can only be sent in the supported languages', function (): void {
    $this->postJson('/api/v1/register', [
        'name' => 'Taylor Otwell',
        'email' => 'taylor@laravel.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'device_name' => 'iPhone',
        'locale' => 'fr',
    ])->assertUnprocessable()->assertJsonValidationErrors(['locale']);
});

test('every email is translated to italian', function (VerifyEmail|ResetPassword $notification, string $subject): void {
    app()->setLocale(Language::Italian->value);

    $mail = $notification->toMail(User::factory()->create());
    $html = (string) $mail->render();

    expect($mail->subject)->toBe($subject)
        ->and($html)->toContain('Ciao!', 'Saluti,', 'Tutti i diritti riservati.', 'copia e incolla')
        ->not->toContain('Hello!', 'Regards,');
})->with([
    'verification' => [fn (): VerifyEmail => new VerifyEmail, 'Verifica il tuo indirizzo email'],
    'password reset' => [fn (): ResetPassword => new ResetPassword('token'), 'Reimposta la tua password'],
]);

test('security alerts are translated to italian', function (SecurityEvent $event): void {
    app()->setLocale(Language::Italian->value);

    $mail = new SecurityAlert($event)->toMail();
    $html = (string) $mail->render();

    expect($mail->subject)->not->toBe($event->subject())
        ->and($html)->toContain('Ciao!', "Se non l'hai fatto tu", 'Tutti i diritti riservati.')
        ->not->toContain($event->description(), 'If it was not you');
})->with(SecurityEvent::cases());
