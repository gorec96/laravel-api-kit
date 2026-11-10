<?php

declare(strict_types=1);

namespace App\Features\Roles\Actions;

use App\Features\Roles\Enums\Permission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Guard;
use Spatie\Permission\Models\Permission as StoredPermission;
use Spatie\Permission\Models\Role;

final readonly class UpdateRole
{
    /**
     * Rename the role and replace what it allows.
     *
     * @param  array<Permission>  $permissions
     */
    public function handle(Role $role, string $name, array $permissions): Role
    {
        return DB::transaction(function () use ($role, $name, $permissions): Role {
            // Roles belong to the guard of the users, whichever guard authenticated this request...
            $guard = Guard::getDefaultName(User::class);

            $role->fill(['name' => $name, 'guard_name' => $guard])->save();

            // Permissions are defined in code, their rows are only created once a role needs them...
            return $role->syncPermissions(array_map(
                fn (Permission $permission): \Spatie\Permission\Contracts\Permission => StoredPermission::findOrCreate($permission->value, $guard),
                $permissions,
            ));
        });
    }
}
