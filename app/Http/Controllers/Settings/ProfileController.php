<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;

#[Group('Account', weight: 4)]
final class ProfileController extends Controller
{
    /**
     * Get the current user.
     *
     * Show the authenticated user.
     */
    public function show(#[CurrentUser] User $user): UserResource
    {
        return new UserResource($user);
    }

    /**
     * Update the profile.
     *
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request, #[CurrentUser] User $user): UserResource
    {
        $user->fill($request->validated());

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user->wasChanged('email')) {
            $user->sendEmailVerificationNotification();
        }

        return new UserResource($user);
    }

    /**
     * Delete the account.
     *
     * Delete the user's account and revoke all of their tokens.
     */
    public function destroy(ProfileDeleteRequest $request, #[CurrentUser] User $user): Response
    {
        $user->tokens()->delete();
        $user->delete();

        return response()->noContent();
    }
}
