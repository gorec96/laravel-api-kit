<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\RecoveryCodeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['hash'])]
#[Hidden(['id', 'user_id', 'hash'])]
#[UseFactory(RecoveryCodeFactory::class)]
#[WithoutTimestamps]
final class RecoveryCode extends Model
{
    /** @use HasFactory<RecoveryCodeFactory> */
    use HasFactory;

    /**
     * Get the user the code signs in.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
