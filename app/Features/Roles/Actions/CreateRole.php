<?php

declare(strict_types=1);

namespace App\Features\Roles\Actions;

use App\Features\Roles\Enums\Permission;
use Spatie\Permission\Models\Role;

final readonly class CreateRole
{
    public function __construct(private UpdateRole $updateRole)
    {
        //
    }

    /**
     * Create a role that allows the given permissions.
     *
     * @param  array<Permission>  $permissions
     */
    public function handle(string $name, array $permissions): Role
    {
        return $this->updateRole->handle(new Role, $name, $permissions);
    }
}
