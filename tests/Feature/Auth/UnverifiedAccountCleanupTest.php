<?php

declare(strict_types=1);

use App\Actions\DeleteUnverifiedUsers;
use App\Models\RecoveryCode;
use App\Models\User;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->freezeTime();
});

test('an unverified account past the waiting period is deleted with everything stored about it', function (): void {
    $user = User::factory()->unverified()->create(['created_at' => now()->subDays(8)]);
    $user->createToken('phone');
    RecoveryCode::factory()->for($user)->create();
    Cache::put($user->pendingEmailCacheKey(), Crypt::encryptString('new@example.com'));
    Cache::put($user->pendingTwoFactorSecretCacheKey(), Crypt::encryptString('secret'));

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($user->fresh())->toBeNull()
        ->and($user->tokens()->count())->toBe(0)
        ->and(RecoveryCode::query()->count())->toBe(0)
        ->and($user->pendingEmail())->toBeNull()
        ->and($user->pendingTwoFactorSecret())->toBeNull();
});

test('a verified account is kept whatever its age, even with a pending email change', function (): void {
    $user = User::factory()->create(['created_at' => now()->subYear()]);
    Cache::put($user->pendingEmailCacheKey(), Crypt::encryptString('new@example.com'));

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($user->fresh())->not->toBeNull()
        ->and($user->pendingEmail())->toBe('new@example.com');
});

test('an unverified account inside the waiting period is kept and can ask for a new link', function (): void {
    Notification::fake();
    $user = User::factory()->unverified()->create(['created_at' => now()->subDays(3)]);

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($user->fresh())->not->toBeNull();

    Sanctum::actingAs($user, ['*']);

    $this->postJson('/api/v1/email/verification-notification')->assertAccepted();
});

test('an account registered exactly at the end of the waiting period is kept until the next run', function (): void {
    $kept = User::factory()->unverified()->create(['created_at' => now()->subDays(7)]);
    $deleted = User::factory()->unverified()->create(['created_at' => now()->subDays(7)->subSecond()]);

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($kept->fresh())->not->toBeNull()
        ->and($deleted->fresh())->toBeNull();
});

test('the waiting period can be changed in days', function (): void {
    config(['auth.unverified_account_days' => '3']);
    $kept = User::factory()->unverified()->create(['created_at' => now()->subDays(3)]);
    $deleted = User::factory()->unverified()->create(['created_at' => now()->subDays(3)->subSecond()]);

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($kept->fresh())->not->toBeNull()
        ->and($deleted->fresh())->toBeNull();
});

test('a waiting period that is not a positive whole number of days falls back to 7', function (mixed $days): void {
    config(['auth.unverified_account_days' => $days]);
    $kept = User::factory()->unverified()->create(['created_at' => now()->subDays(7)]);
    $deleted = User::factory()->unverified()->create(['created_at' => now()->subDays(7)->subSecond()]);

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($kept->fresh())->not->toBeNull()
        ->and($deleted->fresh())->toBeNull();
})->with([
    'missing' => null,
    'zero' => '0',
    'negative' => '-1',
    'text' => 'seven',
    'not whole' => '2.5',
]);

test('the cleanup sends no email', function (): void {
    Notification::fake();
    User::factory()->unverified()->create(['created_at' => now()->subDays(8)]);

    resolve(DeleteUnverifiedUsers::class)->handle();

    Notification::assertNothingSent();
});

test('a run with nothing to delete logs a count of zero', function (): void {
    Log::spy();
    User::factory()->create(['created_at' => now()->subYear()]);

    resolve(DeleteUnverifiedUsers::class)->handle();

    Log::shouldHaveReceived('info')->once()->with('Deleted unverified accounts.', ['count' => 0]);
});

test('an account verified while the cleanup runs is kept', function (): void {
    [$first, $second] = User::factory()->unverified()->count(2)->create(['created_at' => now()->subDays(8)]);

    User::deleting(function (User $user) use ($first, $second): void {
        if ($user->is($first)) {
            $second->markEmailAsVerified();
        }
    });

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($first->fresh())->toBeNull()
        ->and($second->fresh())->not->toBeNull();
});

test('an account deleted elsewhere while the cleanup runs is skipped', function (): void {
    Log::spy();
    [$first, $second] = User::factory()->unverified()->count(2)->create(['created_at' => now()->subDays(8)]);

    User::deleting(function (User $user) use ($first, $second): void {
        if ($user->is($first)) {
            User::query()->whereKey($second->id)->delete();
        }
    });

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect(User::query()->count())->toBe(0);

    Log::shouldHaveReceived('info')->once()->with('Deleted unverified accounts.', ['count' => 1]);
    Log::shouldNotHaveReceived('error');
});

test('an account that fails to delete does not stop the others, and only its id is logged', function (): void {
    Log::spy();
    [$failing, $other] = User::factory()->unverified()->count(2)->create(['created_at' => now()->subDays(8)]);

    User::deleting(function (User $user) use ($failing): void {
        if ($user->is($failing)) {
            throw new RuntimeException("Could not delete {$user->email}.");
        }
    });

    resolve(DeleteUnverifiedUsers::class)->handle();

    expect($failing->fresh())->not->toBeNull()
        ->and($other->fresh())->toBeNull();

    Log::shouldHaveReceived('error')->once()->with('Could not delete an unverified account.', ['user_id' => $failing->id]);
    Log::shouldHaveReceived('info')->once()->with('Deleted unverified accounts.', ['count' => 1]);
});

test('the cleanup is scheduled daily on a single server', function (): void {
    resolve(Kernel::class)->bootstrap();

    $events = array_values(array_filter(
        resolve(Schedule::class)->events(),
        fn (Event $event): bool => $event->description === 'delete-unverified-users',
    ));

    expect($events)->toHaveCount(1)
        ->and($events[0]->expression)->toBe('0 0 * * *')
        ->and($events[0]->onOneServer)->toBeTrue();
});
