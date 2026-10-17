<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The abilities a user may grant to the API tokens they create for agents and
 * integrations. Tokens issued at login carry every ability ("*").
 */
enum TokenAbility: string
{
    case ReadProfile = 'profile:read';
}
