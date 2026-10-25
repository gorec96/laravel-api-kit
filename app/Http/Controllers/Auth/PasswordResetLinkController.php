<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreatePasswordResetLinkRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

#[Group('Password Reset', weight: 2)]
final class PasswordResetLinkController extends Controller
{
    /**
     * Send a password reset link.
     *
     * Send a password reset link to the given email address.
     */
    public function store(CreatePasswordResetLinkRequest $request): JsonResponse
    {
        Password::sendResetLink(['email' => $request->string('email')->lower()->toString()]);

        // Always the same answer, so the endpoint can't be used to discover accounts...
        return response()->json([
            'message' => __('A reset link will be sent if the account exists.'),
        ]);
    }
}
