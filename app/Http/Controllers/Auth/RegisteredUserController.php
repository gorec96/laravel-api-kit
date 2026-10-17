<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;

#[Group('Authentication', weight: 1)]
final class RegisteredUserController extends Controller
{
    /**
     * Register.
     *
     * Register a new user and issue them an API token.
     */
    public function store(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
            'locale' => $request->validated('locale'),
        ]);

        event(new Registered($user));

        return response()->json([
            'token' => $user->createToken($request->string('device_name')->toString())->plainTextToken,
        ], 201);
    }
}
