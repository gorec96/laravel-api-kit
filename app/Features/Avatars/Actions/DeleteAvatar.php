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
        // An upload running meanwhile could otherwise point the row at a new file that this would leave behind...
        $path = Avatar::lockFor($user)->block(5, function () use ($user): ?string {
            $avatar = Avatar::query()->whereBelongsTo($user)->first();

            $avatar?->delete();

            return $avatar?->path;
        });

        if (is_string($path)) {
            Storage::disk(Avatar::DISK)->delete($path);
        }
    }
}
