<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;

#[Group('Authentication', weight: 1)]
class RegisteredUserController extends Controller
{
    /**
     * Register.
     *
     * Register a new user and issue them an API token.
     */
    public function store(RegisterRequest $request): JsonResponse
    {
        $user = User::create($request->safe()->only(['name', 'email', 'password']));

        event(new Registered($user));

        return response()->json([
            'token' => $user->createToken($request->string('device_name'))->plainTextToken,
        ], 201);
    }
}
