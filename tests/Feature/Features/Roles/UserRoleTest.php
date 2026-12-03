<?php

declare(strict_types=1);

use App\Features\Roles\Actions\CreateRole;
use App\Features\Roles\Enums\Permission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(resolve(CreateRole::class)->handle('admin', Permission::cases()));
});

test('the roles of a user can be replaced', function (): void {
    Sanctum::actingAs($this->admin, ['*']);
    resolve(CreateRole::class)->handle('editor', []);
    $user = User::factory()->create()->assignRole('admin');

    $this->putJson("/api/v1/users/{$user->id}/roles", ['roles' => ['editor']])
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.attributes.name', 'editor');

    expect($user->fresh()->getRoleNames()->all())->toBe(['editor']);
});

test('a user can only be given roles that exist', function (): void {
    Sanctum::actingAs($this->admin, ['*']);
    $user = User::factory()->create();

    $this->putJson("/api/v1/users/{$user->id}/roles", ['roles' => ['owner']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['roles.0']);

    expect($user->fresh()->roles)->toBeEmpty();
});

test('users see their own roles', function (): void {
    Sanctum::actingAs($user = User::factory()->create()->assignRole(resolve(CreateRole::class)->handle('editor', [])), ['*']);

    $this->getJson("/api/v1/users/{$user->id}/roles")
        ->assertOk()
        ->assertJsonPath('data.0.attributes.name', 'editor');
});

test('other users look like they do not exist without the permission', function (string $method): void {
    Sanctum::actingAs(User::factory()->create(), ['*']);

    $this->json($method, "/api/v1/users/{$this->admin->id}/roles", ['roles' => []])->assertNotFound();

    expect($this->admin->fresh()->getRoleNames()->all())->toBe(['admin']);
})->with(['GET', 'PUT']);

test('deleting the account erases its roles', function (): void {
    Sanctum::actingAs($this->admin, ['*']);

    $this->deleteJson('/api/v1/user', ['password' => 'password'])->assertNoContent();

    expect(DB::table('model_has_roles')->count())->toBe(0);
});

test('another user answers exactly like an account that does not exist', function (string $method, array $abilities): void {
    config(['app.debug' => false]);
    Sanctum::actingAs(User::factory()->create(), $abilities);

    $existing = $this->json($method, "/api/v1/users/{$this->admin->id}/roles", ['roles' => []]);
    $missing = $this->json($method, '/api/v1/users/0/roles', ['roles' => []]);

    expect($existing->status())->toBe($missing->status())
        ->and($existing->json())->toBe($missing->json());
})->with(['GET', 'PUT'])->with([
    'a full token' => [['*']],
    'a limited token' => [['profile:read']],
]);
