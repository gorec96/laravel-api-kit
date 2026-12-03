<?php

declare(strict_types=1);

namespace App\Features\Roles\Concerns;

use App\Features\Roles\Enums\Permission;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\Unique;
use Spatie\Permission\Models\Role;

trait RoleValidationRules
{
    /**
     * Get the validation rules used to validate roles, whose name stays
     * free for the role being updated.
     *
     * @return array<string, array<int, ValidationRule|Unique|Enum|array<mixed>|string>>
     */
    protected function roleRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique(Role::class)->ignore($this->route('role'))],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['required', 'string', 'distinct', Rule::enum(Permission::class)],
        ];
    }
}
