<?php

declare(strict_types=1);

use App\Models\User;

test('the seeder creates the test user in the local environment', function (): void {
    app()->detectEnvironment(fn (): string => 'local');

    $this->seed();

    expect(User::query()->where('email', 'test@example.com')->exists())->toBeTrue();
});

test('the seeder creates no account outside the local environment, even when forced', function (): void {
    app()->detectEnvironment(fn (): string => 'production');

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(User::query()->count())->toBe(0);
});
