<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Resources\TokenResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class TokenController extends Controller
{
    /**
     * List the API tokens issued to the user.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return TokenResource::collection($request->user()->tokens()->latest('id')->get());
    }

    /**
     * Revoke one of the user's API tokens.
     */
    public function destroy(Request $request, string $token): Response
    {
        $request->user()->tokens()->findOrFail($token)->delete();

        return response()->noContent();
    }
}
