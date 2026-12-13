<?php

declare(strict_types=1);

namespace App\Features\Avatars\Models;

use App\Features\Avatars\Factories\AvatarFactory;
use App\Models\User;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

/**
 * @property int $id
 * @property int $user_id
 * @property string $path
 */
#[Fillable(['user_id', 'path'])]
#[Hidden(['id', 'user_id', 'path'])]
#[UseFactory(AvatarFactory::class)]
#[WithoutTimestamps]
final class Avatar extends Model
{
    /** @use HasFactory<AvatarFactory> */
    use HasFactory;

    /**
     * The disk the pictures are kept on: a private one, whatever the default
     * disk is, since they are only ever served by an endpoint that checks who asks.
     */
    public const string DISK = 'local';

    /**
     * Get the lock that lets one request at a time change the user's avatar,
     * so that a replaced file is always deleted and never left behind.
     */
    public static function lockFor(User $user): Lock
    {
        return Cache::lock("avatar:{$user->id}", 10);
    }

    /**
     * Get the user the picture belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
