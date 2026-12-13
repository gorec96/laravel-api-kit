<?php

declare(strict_types=1);

namespace App\Features\Avatars\Actions;

use App\Features\Avatars\Models\Avatar;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

final readonly class DeleteAvatar
{
    /**
     * Delete the user's avatar and its file, if they have one.
     */
    public function handle(User $user): void
    {
        $avatar = Avatar::query()->whereBelongsTo($user)->first();

        if ($avatar === null) {
            return;
        }

        $avatar->delete();

        Storage::delete($avatar->path);
    }
}
