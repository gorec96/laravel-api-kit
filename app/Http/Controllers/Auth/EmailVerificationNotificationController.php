<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

#[Group('Email Verification', weight: 3)]
final class EmailVerificationNotificationController extends Controller
{
    /**
     * Resend the verification email.
     *
     * Send a new email verification notification.
     */
    public function store(#[CurrentUser] User $user): JsonResponse
    {
        if ($user->hasVerifiedEmail()) {
            return response()->json(['message' => __('Your email address is already verified.')]);
        }

        $user->sendEmailVerificationNotification();

        return response()->json(['message' => __('A new verification link has been sent.')], 202);
    }
}
