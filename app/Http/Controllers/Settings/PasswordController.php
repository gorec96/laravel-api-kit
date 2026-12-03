<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\UpdateUserPassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdatePasswordRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

#[Group('Account', weight: 4)]
final class PasswordController extends Controller
{
    /**
     * Change the password.
     *
     * Update the user's password and sign out every other device.
     */
    public function update(UpdatePasswordRequest $request, #[CurrentUser] User $user, UpdateUserPassword $action): Response
    {
        $action->handle($user, $request->string('password')->toString(), $user->currentAccessToken());

        return response()->noContent();
    }
}
