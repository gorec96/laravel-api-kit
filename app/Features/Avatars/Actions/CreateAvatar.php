<?php

declare(strict_types=1);

namespace App\Features\Avatars\Actions;

use App\Features\Avatars\Models\Avatar;
use App\Features\Avatars\Services\AvatarImage;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final readonly class CreateAvatar
{
    public function __construct(private AvatarImage $avatarImage)
    {
        //
    }

    /**
     * Store the re-encoded picture under a random name as the user's avatar,
     * then delete the one it replaces. The uploaded file itself is never kept.
     */
    public function handle(User $user, string $upload): void
    {
        $path = 'avatars/'.Str::uuid().'.webp';

        if (! Storage::put($path, $this->avatarImage->encode($upload))) {
            throw new RuntimeException('The avatar could not be stored.');
        }

        $previous = Avatar::query()->whereBelongsTo($user)->value('path');

        Avatar::query()->updateOrCreate(['user_id' => $user->id], ['path' => $path]);

        if (is_string($previous)) {
            Storage::delete($previous);
        }
    }
}
