<?php

declare(strict_types=1);

use App\Features\Roles\Actions\CreateRole;
use App\Features\Roles\Enums\Permission;
use App\Models\User;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

beforeEach(function (): void {
    $this->admin = User::factory()->create()->assignRole(resolve(CreateRole::class)->handle('admin', Permission::cases()));

    // Like a concurrent request that read the permissions before a role changed and caches them once it is committed...
    $this->recacheStalePermissionsOnCommit = function (): void {
        $stale = Cache::get(config('permission.cache.key'));

        Event::listen(TransactionCommitted::class, fn (): bool => Cache::put(config('permission.cache.key'), $stale));
    };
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

test('roles can not be managed without the permission', function (string $method, string $uri, int $status): void {
    Sanctum::actingAs(User::factory()->create()->assignRole(resolve(CreateRole::class)->handle('editor', [])), ['*']);

    $this->json($method, $uri, ['name' => 'owner', 'permissions' => [Permission::ManageRoles->value]])
        ->assertStatus($status);

    expect(Role::query()->pluck('name')->all())->toBe(['admin', 'editor'])
        ->and(Role::query()->firstWhere('name', 'admin')->permissions->pluck('name')->all())->toBe([Permission::ManageRoles->value]);
})->with([
    'list' => ['GET', '/api/v1/roles', 403],
    'create' => ['POST', '/api/v1/roles', 403],
    'update' => ['PATCH', '/api/v1/roles/1', 404],
    'delete' => ['DELETE', '/api/v1/roles/1', 404],
]);

test('without the permission a role answers exactly like one that does not exist', function (string $method): void {
    config(['app.debug' => false]);
    Sanctum::actingAs(User::factory()->create(), ['*']);
    $role = Role::query()->sole();

    $existing = $this->json($method, "/api/v1/roles/{$role->id}", ['name' => 'owner', 'permissions' => []]);
    $missing = $this->json($method, '/api/v1/roles/0', ['name' => 'owner', 'permissions' => []]);

    expect($existing->status())->toBe(404)
        ->and($existing->status())->toBe($missing->status())
        ->and($existing->json())->toBe($missing->json());
})->with(['PATCH', 'DELETE']);

test('a permission taken from a role is refused from the next request, even if it was cached again meanwhile', function (): void {
    $editor = User::factory()->create()->assignRole($role = resolve(CreateRole::class)->handle('editor', [Permission::ManageRoles]));
    Sanctum::actingAs($editor, ['*']);
    $this->getJson('/api/v1/roles')->assertOk();
    ($this->recacheStalePermissionsOnCommit)();
    Sanctum::actingAs($this->admin, ['*']);

    $this->patchJson("/api/v1/roles/{$role->id}", ['name' => 'editor', 'permissions' => []])->assertOk();

    Sanctum::actingAs($editor, ['*']);
    $this->getJson('/api/v1/roles')->assertForbidden();
});

test('a role created with a permission grants it from the next request, even if permissions were cached again meanwhile', function (): void {
    Sanctum::actingAs($this->admin, ['*']);
    $this->getJson('/api/v1/roles')->assertOk();
    ($this->recacheStalePermissionsOnCommit)();

    $this->postJson('/api/v1/roles', ['name' => 'manager', 'permissions' => [Permission::ManageRoles->value]])->assertCreated();

    Sanctum::actingAs(User::factory()->create()->assignRole('manager'), ['*']);
    $this->getJson('/api/v1/roles')->assertOk();
});

test('cached permissions expire within five minutes', function (): void {
    resolve(PermissionRegistrar::class)->getPermissions();
    $key = config('permission.cache.key');

    $this->travel(5)->minutes();

    expect(Cache::has($key))->toBeFalse();
});

test('roles can not be managed with a limited token', function (): void {
    $this->withToken($this->admin->createToken('agent', ['profile:read'])->plainTextToken)
        ->postJson('/api/v1/roles', ['name' => 'owner', 'permissions' => []])
        ->assertForbidden();
});

test('guests can not see roles', function (): void {
    $this->getJson('/api/v1/roles')->assertUnauthorized();
});
