<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\TokenStoreRequest;
use App\Http\Resources\TokenResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Tokens', weight: 5)]
final class TokenController extends Controller
{
    /**
     * List the tokens.
     *
     * List the API tokens issued to the user, newest first.
     */
    public function index(#[CurrentUser] User $user): AnonymousResourceCollection
    {
        return TokenResource::collection($user->tokens()->latest('id')->paginate());
    }

    /**
     * Create a token.
     *
     * Issue a token limited to the given abilities, for an agent or an integration.
     */
    public function store(TokenStoreRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        return response()->json([
            'token' => $user->createToken($request->string('name')->toString(), $request->array('abilities'))->plainTextToken,
        ], 201);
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
