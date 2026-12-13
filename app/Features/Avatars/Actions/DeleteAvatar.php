<?php

declare(strict_types=1);

namespace App\Features\Avatars\Actions;

use App\Features\Avatars\Models\Avatar;
use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final readonly class DeleteAvatar
{
    /**
     * Delete the user's avatar and its file, if they have one. Inside the
     * transaction that deletes the account, the file goes only once that
     * transaction commits, so a deletion rolled back keeps its avatar whole.
     */
    public function handle(User $user): void
    {
        $lock = Avatar::lockFor($user);

        try {
            // An upload running meanwhile could otherwise point the row at a new file that this would leave behind...
            $lock->block(5);
        } catch (LockTimeoutException) {
            // An upload holds the lock only for a moment: one that does not let go never stops the deletion...
        }

        $avatar = Avatar::query()->whereBelongsTo($user)->first();
        $avatar?->delete();

        DB::afterCommit(function () use ($avatar, $lock): void {
            if ($avatar instanceof Avatar) {
                Storage::disk(Avatar::DISK)->delete($avatar->path);
            }

            $lock->release();
        });

        DB::afterRollBack(fn (): bool => $lock->release());
    }
}
