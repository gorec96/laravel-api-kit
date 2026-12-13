<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\CreateToken;
use App\Actions\CreateUser;
use App\Enums\Language;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateRegisteredUserRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Authentication', weight: 1)]
final class RegisteredUserController extends Controller
{
    /**
     * Register.
     *
     * Register a new user and issue them an API token.
     */
    public function store(CreateRegisteredUserRequest $request, CreateUser $createUser, CreateToken $createToken): JsonResponse
    {
        $user = $createUser->handle(
            $request->string('name')->toString(),
            $request->string('email')->toString(),
            $request->string('password')->toString(),
            $request->enum('locale', Language::class),
        );

        return response()->json([
            'token' => $createToken->handle($user, $request->string('device_name')->toString()),
        ], 201, ['Cache-Control' => 'no-store']);
    }
}
