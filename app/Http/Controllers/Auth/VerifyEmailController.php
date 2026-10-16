<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\JsonResponse;

#[Group('Email Verification', weight: 3)]
final class VerifyEmailController extends Controller
{
    /**
     * Verify the email address.
     *
     * Mark the user's email address as verified.
     *
     * The frontend calls this signed path from the link in the email, without
     * an API token. The signature proves it is genuine and hasn't expired.
     */
    public function __invoke(string $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);

        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403);

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return response()->json(['message' => __('Your email address has been verified.')]);
    }
}
