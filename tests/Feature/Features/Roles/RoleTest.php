<?php

declare(strict_types=1);

use App\Features\Roles\Actions\CreateRole;
use App\Features\Roles\Enums\Permission;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(resolve(CreateRole::class)->handle('admin', Permission::cases()));
});

test('roles are listed by name with their permissions', function (): void {
    Sanctum::actingAs($this->admin, ['*']);
    resolve(CreateRole::class)->handle('editor', []);

    $this->getJson('/api/v1/roles?page=1')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.type', 'roles')
        ->assertJsonPath('data.0.attributes.name', 'admin')
        ->assertJsonPath('data.0.attributes.permissions', [Permission::ManageRoles->value])
        ->assertJsonPath('data.1.attributes.permissions', [])
        ->assertJsonPath('meta.total', 2);
});

test('a role can be created with permissions', function (): void {
    Sanctum::actingAs($this->admin, ['*']);

    $this->postJson('/api/v1/roles', ['name' => 'editor', 'permissions' => [Permission::ManageRoles->value]])
        ->assertCreated()
        ->assertJsonPath('data.attributes.name', 'editor')
        ->assertJsonPath('data.attributes.permissions', [Permission::ManageRoles->value]);

    expect(Role::query()->firstWhere('name', 'editor')->permissions->pluck('name')->all())->toBe([Permission::ManageRoles->value]);
});

test('a role needs a unique name and known permissions', function (): void {
    Sanctum::actingAs($this->admin, ['*']);

    $this->postJson('/api/v1/roles', ['name' => 'admin', 'permissions' => ['everything']])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'permissions.0']);

    expect(Role::query()->count())->toBe(1);
});

test('a role can be renamed and its permissions replaced', function (): void {
    Sanctum::actingAs($this->admin, ['*']);
    $role = resolve(CreateRole::class)->handle('editor', [Permission::ManageRoles]);

    $this->patchJson("/api/v1/roles/{$role->id}", ['name' => 'writer', 'permissions' => []])
        ->assertOk()
        ->assertJsonPath('data.attributes.name', 'writer')
        ->assertJsonPath('data.attributes.permissions', []);

    expect($role->fresh()->name)->toBe('writer')
        ->and($role->fresh()->permissions)->toBeEmpty();
});

test('a role keeps its own name when updated', function (): void {
    Sanctum::actingAs($this->admin, ['*']);
    $role = Role::query()->sole();

    $this->patchJson("/api/v1/roles/{$role->id}", ['name' => 'admin', 'permissions' => [Permission::ManageRoles->value]])
        ->assertOk();
});

test('deleting a role takes it away from its users', function (): void {
    Sanctum::actingAs($this->admin, ['*']);
    $editor = User::factory()->create()->assignRole($role = resolve(CreateRole::class)->handle('editor', []));

    $this->deleteJson("/api/v1/roles/{$role->id}")->assertNoContent();

    expect($role->fresh())->toBeNull()
        ->and($editor->fresh()->roles)->toBeEmpty();
});

test('roles can not be managed without the permission', function (string $method, string $uri): void {
    Sanctum::actingAs(User::factory()->create()->assignRole(resolve(CreateRole::class)->handle('editor', [])), ['*']);

    $this->json($method, $uri, ['name' => 'owner', 'permissions' => [Permission::ManageRoles->value]])
        ->assertForbidden();

    expect(Role::query()->pluck('name')->all())->toBe(['admin', 'editor']);
})->with([
    'list' => ['GET', '/api/v1/roles'],
    'create' => ['POST', '/api/v1/roles'],
    'update' => ['PATCH', '/api/v1/roles/1'],
    'delete' => ['DELETE', '/api/v1/roles/1'],
]);

test('roles can not be managed with a limited token', function (): void {
    $this->withToken($this->admin->createToken('agent', ['profile:read'])->plainTextToken)
        ->postJson('/api/v1/roles', ['name' => 'owner', 'permissions' => []])
        ->assertForbidden();
});

test('guests can not see roles', function (): void {
    $this->getJson('/api/v1/roles')->assertUnauthorized();
});
