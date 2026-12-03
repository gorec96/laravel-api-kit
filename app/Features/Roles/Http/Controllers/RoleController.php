<?php

declare(strict_types=1);

namespace App\Features\Roles\Http\Controllers;

use App\Features\Roles\Actions\CreateRole;
use App\Features\Roles\Actions\UpdateRole;
use App\Features\Roles\Enums\Permission;
use App\Features\Roles\Http\Requests\CreateRoleRequest;
use App\Features\Roles\Http\Requests\DeleteRoleRequest;
use App\Features\Roles\Http\Requests\ListRolesRequest;
use App\Features\Roles\Http\Requests\UpdateRoleRequest;
use App\Features\Roles\Http\Resources\RoleResource;
use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Spatie\Permission\Models\Role;

#[Group('Roles', weight: 6)]
final class RoleController extends Controller
{
    /**
     * List the roles.
     *
     * List every role with the permissions it allows, by name.
     */
    public function index(ListRolesRequest $request): AnonymousResourceCollection
    {
        return RoleResource::collection(Role::query()->orderBy('name')->paginate());
    }

    /**
     * Create a role.
     *
     * Create a role that allows the given permissions.
     */
    public function store(CreateRoleRequest $request, CreateRole $action): JsonResponse
    {
        return new RoleResource($action->handle(
            $request->string('name')->toString(),
            $request->enums('permissions', Permission::class),
        ))->response()->setStatusCode(201);
    }

    /**
     * Update a role.
     *
     * Rename the role and replace the permissions it allows.
     */
    public function update(UpdateRoleRequest $request, Role $role, UpdateRole $action): RoleResource
    {
        return new RoleResource($action->handle(
            $role,
            $request->string('name')->toString(),
            $request->enums('permissions', Permission::class),
        ));
    }

    /**
     * Delete a role.
     *
     * Delete the role, taking it away from every user who has it.
     */
    public function destroy(DeleteRoleRequest $request, Role $role): Response
    {
        $role->delete();

        return response()->noContent();
    }
}
