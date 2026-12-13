<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\CreateTwoFactorAuthentication;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\CreateTwoFactorConfirmationRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

#[Group('Two-Factor Authentication', weight: 5)]
final class TwoFactorConfirmationController extends Controller
{
    /**
     * Turn two-factor authentication on.
     *
     * Confirm the new secret with a code from the authenticator app. Every
     * other token is revoked, and the recovery codes are shown only here.
     */
    public function store(CreateTwoFactorConfirmationRequest $request, #[CurrentUser] User $user, CreateTwoFactorAuthentication $action): JsonResponse
    {
        return response()->json([
            'recovery_codes' => $action->handle($user, $request->secret(), $user->currentAccessToken()),
        ], 201, ['Cache-Control' => 'no-store']);
    }
}
