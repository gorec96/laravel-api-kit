<?php

declare(strict_types=1);

namespace App\Features\Roles\Http\Requests;

use App\Features\Roles\Enums\Permission;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

#[FailOnUnknownFields]
final class DeleteRoleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(#[CurrentUser] User $user): Response
    {
        // Anyone else gets the same 404 as for a role that does not exist...
        return $user->checkPermissionTo(Permission::ManageRoles)
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
