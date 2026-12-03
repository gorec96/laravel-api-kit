<?php

declare(strict_types=1);

use App\Features\Roles\Enums\Permission;
use App\Models\User;
use Spatie\Permission\Models\Role;

test('the seeder makes the first user an admin in the local environment', function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    $first = User::factory()->create();

    $this->seed();

    expect($first->fresh()->hasRole('admin'))->toBeTrue()
        ->and(Role::findByName('admin')->permissions->pluck('name')->all())->toBe(array_column(Permission::cases(), 'value'));
});

test('the seeder creates and assigns no role outside the local environment, even when forced', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    User::factory()->create();

    $this->artisan('db:seed', ['--force' => true])->assertSuccessful();

    expect(Role::query()->count())->toBe(0);
});
