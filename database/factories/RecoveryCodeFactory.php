<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\RecoveryCode;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Attributes\UseModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<RecoveryCode>
 */
#[UseModel(RecoveryCode::class)]
final class RecoveryCodeFactory extends Factory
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
            'hash' => hash('sha256', Str::random(10).'-'.Str::random(10)),
        ];
    }
}
