<?php

declare(strict_types=1);

namespace App\Features\Avatars\Http\Controllers;

use App\Features\Avatars\Actions\CreateAvatar;
use App\Features\Avatars\Actions\DeleteAvatar;
use App\Features\Avatars\Http\Requests\CreateAvatarRequest;
use App\Features\Avatars\Models\Avatar;
use App\Http\Controllers\Controller;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Group('Account', weight: 4)]
final class AvatarController extends Controller
{
    /**
     * Get the avatar.
     *
     * Download the user's avatar, a square WebP picture.
     */
    public function show(#[CurrentUser] User $user): StreamedResponse
    {
        $avatar = Avatar::query()->whereBelongsTo($user)->firstOrFail();

        return Storage::disk(Avatar::DISK)->response($avatar->path, 'avatar.webp', [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Upload the avatar.
     *
     * Replace the user's avatar with a JPEG, PNG or WebP picture, sent as
     * multipart form data. It is stored re-encoded, cropped to a square,
     * without its metadata.
     */
    public function store(CreateAvatarRequest $request, #[CurrentUser] User $user, CreateAvatar $action): Response
    {
        $action->handle($user, $request->upload());

        return response()->noContent();
    }

    /**
     * Delete the avatar.
     */
    public function destroy(#[CurrentUser] User $user, DeleteAvatar $action): Response
    {
        $action->handle($user);

        return response()->noContent();
    }
}
