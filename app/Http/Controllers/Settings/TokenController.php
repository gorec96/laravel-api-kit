<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Resources\TokenResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Tokens', weight: 5)]
final class TokenController extends Controller
{
    /**
     * List the tokens.
     *
     * List the API tokens issued to the user.
     */
    public function index(#[CurrentUser] User $user): AnonymousResourceCollection
    {
        return TokenResource::collection($user->tokens()->latest('id')->get());
    }

    /**
     * Revoke a token.
     *
     * Revoke one of the user's API tokens.
     */
    public function destroy(#[CurrentUser] User $user, string $token): Response
    {
        $user->tokens()->findOrFail($token)->delete();

        return response()->noContent();
    }
}
