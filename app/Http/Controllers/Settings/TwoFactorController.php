<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\CreateTwoFactorSecret;
use App\Actions\DeleteTwoFactorAuthentication;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\CreateTwoFactorRequest;
use App\Http\Requests\Settings\DeleteTwoFactorRequest;
use App\Models\User;
use App\Services\TwoFactorCodes;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

#[Group('Two-Factor Authentication', weight: 5)]
final class TwoFactorController extends Controller
{
    /**
     * Start setting up two-factor authentication.
     *
     * Get a new secret for the authenticator app, as text and as an otpauth
     * URL to show as a QR code. It is shown only here, and two-factor
     * authentication turns on once a code from it is confirmed.
     */
    public function store(CreateTwoFactorRequest $request, #[CurrentUser] User $user, CreateTwoFactorSecret $action, TwoFactorCodes $twoFactorCodes): JsonResponse
    {
        $secret = $action->handle($user);

        return response()->json([
            'secret' => $secret,
            'otpauth_url' => $twoFactorCodes->url($user, $secret),
        ], 201, ['Cache-Control' => 'no-store']);
    }

    /**
     * Turn two-factor authentication off.
     *
     * Needs the password and a code from the authenticator app, or a recovery code.
     */
    public function destroy(DeleteTwoFactorRequest $request, #[CurrentUser] User $user, DeleteTwoFactorAuthentication $action): Response
    {
        $action->handle($user);

        return response()->noContent();
    }
}
