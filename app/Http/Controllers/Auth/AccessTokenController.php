<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\CreateToken;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateAccessTokenRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

#[Group('Authentication', weight: 1)]
final class AccessTokenController extends Controller
{
    /**
     * Log in.
     *
     * Exchange the user's credentials for a new API token.
     */
    public function store(CreateAccessTokenRequest $request, CreateToken $action): JsonResponse
    {
        $user = $request->authenticate();

        return response()->json([
            'token' => $action->handle($user, $request->string('device_name')->toString()),
        ]);
    }

    /**
     * Log out.
     *
     * Revoke the token used to authenticate the current request.
     */
    public function destroy(#[CurrentUser] User $user): Response
    {
        $user->currentAccessToken()->delete();

        return response()->noContent();
    }
}
