<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PasswordUpdateRequest;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Response;

#[Group('Account', weight: 4)]
class PasswordController extends Controller
{
    /**
     * Change the password.
     *
     * Update the user's password and sign out every other device.
     */
    public function update(PasswordUpdateRequest $request): Response
    {
        $user = $request->user();

        $user->update(['password' => $request->validated('password')]);

        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();

        return response()->noContent();
    }
}
