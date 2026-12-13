<?php

declare(strict_types=1);

namespace App\Features\Avatars\Factories;

use App\Features\Avatars\Models\Avatar;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Avatar>
 */
#[UseModel(Avatar::class)]
final class AvatarFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'path' => 'avatars/'.Str::uuid().'.webp',
        ];
    }
}
