<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Features\Roles\Actions\CreateRole;
use App\Features\Roles\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

final class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with a known account, in the local environment only.
     */
    public function run(): void
    {
        if (! app()->isLocal()) {
            return;
        }

        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
        User::query()->oldest('id')->firstOrFail()->assignRole(resolve(CreateRole::class)->handle('admin', Permission::cases())); // feature:Roles
    }
}
