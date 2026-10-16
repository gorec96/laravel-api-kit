<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

#[Group('Password Reset', weight: 2)]
class PasswordResetLinkController extends Controller
{
    /**
     * Send a password reset link.
     *
     * Send a password reset link to the given email address.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink($request->only('email'));

        // Always the same answer, so the endpoint can't be used to discover accounts...
        return response()->json([
            'message' => __('A reset link will be sent if the account exists.'),
        ]);
    }
}
