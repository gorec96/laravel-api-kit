<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\JsonApi\JsonApiResource;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * @mixin PersonalAccessToken
 */
final class TokenResource extends JsonApiResource
{
    /**
     * The resource's attributes.
     *
     * @var array<int, string>
     */
    public $attributes = [
        'name',
        'abilities',
        'last_used_at',
        'expires_at',
        'created_at',
    ];

    /**
     * Get the resource's meta information.
     *
     * @return array<string, mixed>
     */
    public function toMeta(Request $request): array
    {
        return [
            'current' => $this->is($request->user()?->currentAccessToken()),
        ];
    }
}
