<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\NewPasswordRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

#[Group('Password Reset', weight: 2)]
final class NewPasswordController extends Controller
{
    /**
     * Reset the password.
     *
     * Reset the user's password using a password reset token.
     */
    public function store(NewPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            [...$request->only('password', 'password_confirmation', 'token'), 'email' => $request->string('email')->lower()->toString()],
            function (User $user, string $password): void {
                $user->forceFill(['password' => $password])->save();

                // Whoever knew the old password may still hold a token...
                $user->tokens()->delete();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages([
                'email' => [__(is_string($status) ? $status : Password::InvalidToken)],
            ]);
        }

        return response()->json(['message' => __(Password::PasswordReset)]);
    }
}
