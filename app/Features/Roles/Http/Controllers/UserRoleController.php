<?php

declare(strict_types=1);

namespace App\Features\Roles\Http\Controllers;

use App\Features\Roles\Http\Requests\ListUserRolesRequest;
use App\Features\Roles\Http\Requests\UpdateUserRolesRequest;
use App\Features\Roles\Http\Resources\RoleResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('Roles', weight: 6)]
final class UserRoleController extends Controller
{
    /**
     * List the roles of a user.
     *
     * List the roles of the user, which they may always do for themselves.
     */
    public function index(ListUserRolesRequest $request, User $user): AnonymousResourceCollection
    {
        return RoleResource::collection($user->roles()->orderBy('name')->get());
    }

    /**
     * Replace the roles of a user.
     *
     * Give the user exactly the given roles, by name.
     */
    public function update(UpdateUserRolesRequest $request, User $user): AnonymousResourceCollection
    {
        $user->syncRoles($request->array('roles'));

        return RoleResource::collection($user->roles()->orderBy('name')->get());
    }
}
