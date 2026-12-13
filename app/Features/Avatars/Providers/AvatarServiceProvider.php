<?php

declare(strict_types=1);

namespace App\Features\Avatars\Providers;

use App\Features\Avatars\Actions\DeleteAvatar;
use App\Models\User;
use Illuminate\Support\ServiceProvider;

final class AvatarServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the feature's services.
     */
    public function boot(): void
    {
        // The row cascades with the account, but its file would be left behind...
        User::deleting(function (User $user): void {
            resolve(DeleteAvatar::class)->handle($user);
        });
    }
}
