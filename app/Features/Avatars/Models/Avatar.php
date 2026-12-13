<?php

declare(strict_types=1);

namespace App\Features\Avatars\Models;

use App\Features\Avatars\Factories\AvatarFactory;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
     * Get the user the picture belongs to.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
