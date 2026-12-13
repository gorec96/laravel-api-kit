<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Resources\JsonApi\JsonApiResource;

final class UserResource extends JsonApiResource
{
    /**
     * The resource's attributes.
     *
     * @var array<int, string>
     */
    public $attributes = [
        'name',
        'email',
        'email_verified_at',
        'locale',
        'two_factor_confirmed_at',
        'created_at',
        'updated_at',
    ];
}
