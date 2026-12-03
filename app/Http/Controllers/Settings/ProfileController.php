<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Actions\DeleteUser;
use App\Actions\UpdateUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DeleteProfileRequest;
use App\Http\Requests\Settings\UpdateProfileRequest;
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
     * Update the user's profile information. A new email address takes effect
     * only once confirmed from the link sent to it.
     */
    public function update(UpdateProfileRequest $request, #[CurrentUser] User $user, UpdateUser $action): UserResource
    {
        $action->handle($user, $request->validated());

        return new UserResource($user);
    }

    /**
     * Delete the account.
     *
     * Delete the user's account and revoke all of their tokens.
     */
    public function destroy(DeleteProfileRequest $request, #[CurrentUser] User $user, DeleteUser $action): Response
    {
        $action->handle($user);

        return response()->noContent();
    }
}
