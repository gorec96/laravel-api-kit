<?php

declare(strict_types=1);

namespace App\Features\Roles\Http\Requests;

use App\Features\Roles\Enums\Permission;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

#[FailOnUnknownFields]
final class UpdateUserRolesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(#[CurrentUser] User $user): Response
    {
        // Anyone else gets the same 404 as for an account that does not exist...
        return $user->checkPermissionTo(Permission::ManageRoles)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'roles' => ['present', 'array'],
            'roles.*' => ['required', 'string', 'distinct', Rule::exists(Role::class, 'name')],
        ];
    }
}
