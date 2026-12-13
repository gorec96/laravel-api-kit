<?php

declare(strict_types=1);

namespace App\Features\Avatars\Actions;

use App\Features\Avatars\Models\Avatar;
use App\Features\Avatars\Services\AvatarImage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final readonly class CreateAvatar
{
    public function __construct(private AvatarImage $avatarImage)
    {
        //
    }

    /**
     * Store the re-encoded picture under a random name as the user's avatar,
     * then delete the one it replaces. The uploaded file itself is never kept,
     * and neither is the new one if it could not become the avatar.
     */
    public function handle(User $user, string $upload): void
    {
        $disk = Storage::disk(Avatar::DISK);
        $path = 'avatars/'.Str::uuid().'.webp';

        if ($disk->put($path, $this->avatarImage->encode($upload)) === false) {
            throw new RuntimeException('The avatar could not be stored.');
        }

        try {
            // Two uploads at once would both read the same previous file, and the loser's would never be deleted...
            $previous = Avatar::lockFor($user)->block(5, function () use ($user, $path): mixed {
                $previous = Avatar::query()->whereBelongsTo($user)->value('path');

                Avatar::query()->updateOrCreate(['user_id' => $user->id], ['path' => $path]);

                return $previous;
            });
        } catch (Throwable $throwable) {
            $disk->delete($path);

            throw $throwable;
        }

        if (is_string($previous)) {
            $disk->delete($previous);
        }
    }
}
