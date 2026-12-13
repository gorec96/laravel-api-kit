<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use App\Services\TwoFactorCodes;
use Illuminate\Support\Facades\DB;

final readonly class CreateRecoveryCodes
{
    /**
     * How many recovery codes a user has.
     */
    public const int COUNT = 8;

    public function __construct(private TwoFactorCodes $twoFactorCodes)
    {
        //
    }

    /**
     * Replace the user's recovery codes, keeping only their hashes, and return
     * the new codes: this is the only time they are shown.
     *
     * @return list<string>
     */
    public function handle(User $user): array
    {
        $codes = array_map($this->twoFactorCodes->generateRecoveryCode(...), range(1, self::COUNT));

        DB::transaction(function () use ($user, $codes): void {
            $user->recoveryCodes()->delete();
            $user->recoveryCodes()->createMany(array_map(fn (string $code): array => ['hash' => $this->twoFactorCodes->hashRecoveryCode($code)], $codes));
        });

        return $codes;
    }
}
