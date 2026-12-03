<?php

declare(strict_types=1);

namespace App\Features\Roles\Enums;

/**
 * The permissions a role may allow.
 */
enum Permission: string
{
    case ManageRoles = 'roles:manage';
}
