<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Group('Authentication', weight: 1)]
class AccessTokenController extends Controller
{
    /**
     * Log in.
     *
     * Exchange the user's credentials for a new API token.
     */
    public function store(LoginRequest $request): JsonResponse
    {
        $user = $request->authenticate();

        return response()->json([
            'token' => $user->createToken($request->string('device_name'))->plainTextToken,
        ]);
    }

    /**
     * Log out.
     *
     * Revoke the token used to authenticate the current request.
     */
    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }
}
