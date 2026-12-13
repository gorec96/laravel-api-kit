<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\CreateRecoveryCodes;
use App\Enums\SecurityEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\CreateRecoveryCodesRequest;
use App\Models\User;
use App\Notifications\SecurityAlert;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

#[Group('Two-Factor Authentication', weight: 5)]
final class RecoveryCodeController extends Controller
{
    /**
     * Replace the recovery codes.
     *
     * The old codes stop working, and the new ones are shown only here.
     */
    public function store(CreateRecoveryCodesRequest $request, #[CurrentUser] User $user, CreateRecoveryCodes $action): JsonResponse
    {
        $codes = $action->handle($user);

        $user->notify(new SecurityAlert(SecurityEvent::RecoveryCodesCreated));

        return response()->json(['recovery_codes' => $codes], 201, ['Cache-Control' => 'no-store']);
    }
}
