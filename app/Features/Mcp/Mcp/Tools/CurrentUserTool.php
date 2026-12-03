<?php

declare(strict_types=1);

namespace App\Features\Mcp\Mcp\Tools;

use App\Enums\TokenAbility;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Description('Get the profile of the user the agent is acting for: name, email and whether the email is verified.')]
#[IsReadOnly]
#[IsIdempotent]
final class CurrentUserTool extends Tool
{
    /**
     * Only offer the tool to agents whose token may read the profile.
     */
    public function shouldRegister(#[CurrentUser] User $user): bool
    {
        return $user->tokenCan(TokenAbility::ReadProfile->value);
    }

    /**
     * Handle the tool request.
     */
    public function handle(#[CurrentUser] User $user): ResponseFactory
    {
        return Response::structured([
            'name' => $user->name,
            'email' => $user->email,
            'email_verified' => $user->hasVerifiedEmail(),
        ]);
    }
}
