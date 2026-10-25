<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\CreatePasswordReset;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateNewPasswordRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

#[Group('Password Reset', weight: 2)]
final class NewPasswordController extends Controller
{
    /**
     * Reset the password.
     *
     * Reset the user's password using a password reset token.
     */
    public function store(CreateNewPasswordRequest $request, CreatePasswordReset $action): JsonResponse
    {
        $request->resetPassword($action);

        return response()->json(['message' => __(Password::PasswordReset)]);
    }
}
