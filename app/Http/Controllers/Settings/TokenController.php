<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Resources\TokenResource;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

#[Group('Tokens', weight: 5)]
class TokenController extends Controller
{
    /**
     * List the tokens.
     *
     * List the API tokens issued to the user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return TokenResource::collection($request->user()->tokens()->latest('id')->get());
    }

    /**
     * Revoke a token.
     *
     * Revoke one of the user's API tokens.
     */
    public function destroy(Request $request, string $token): Response
    {
        $request->user()->tokens()->findOrFail($token)->delete();

        return response()->noContent();
    }
}
