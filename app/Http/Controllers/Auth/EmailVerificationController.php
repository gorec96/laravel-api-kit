<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\CreateEmailVerification;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\CreateEmailVerificationRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Email Verification', weight: 3)]
final class EmailVerificationController extends Controller
{
    /**
     * Verify the email address.
     *
     * Mark the user's email address as verified. A link sent to a new address
     * also switches the account to that address.
     *
     * The frontend calls this signed path from the link in the email, without
     * an API token. The signature proves it is genuine and hasn't expired.
     */
    public function __invoke(CreateEmailVerificationRequest $request, CreateEmailVerification $action): JsonResponse
    {
        $request->verifyEmail($action);

        return response()->json(['message' => __('Your email address has been verified.')]);
    }
}
