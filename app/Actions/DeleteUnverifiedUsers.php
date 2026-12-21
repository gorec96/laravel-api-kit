<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final readonly class DeleteUnverifiedUsers
{
    public function __construct(private DeleteUser $deleteUser)
    {
        //
    }

    /**
     * Delete the accounts that never verified their email within the waiting period.
     */
    public function handle(): void
    {
        $registeredBefore = now()->subDays($this->waitingDays());
        $deleted = 0;

        foreach (User::query()->select('id')->whereNull('email_verified_at')->where('created_at', '<', $registeredBefore)->lazyById() as $candidate) {
            try {
                $deleted += $this->deleteIfStillUnverified($candidate->id, $registeredBefore) ? 1 : 0;
            } catch (Throwable) {
                // The message may hold personal data, so only the id is logged...
                Log::error('Could not delete an unverified account.', ['user_id' => $candidate->id]);
            }
        }

        Log::info('Deleted unverified accounts.', ['count' => $deleted]);
    }

    /**
     * Delete the account if, read again under a lock, it is still unverified and past the waiting period.
     */
    private function deleteIfStillUnverified(int $id, CarbonImmutable $registeredBefore): bool
    {
        return DB::transaction(function () use ($id, $registeredBefore): bool {
            $user = User::query()
                ->whereKey($id)
                ->whereNull('email_verified_at')
                ->where('created_at', '<', $registeredBefore)
                ->lockForUpdate()
                ->first();

            if ($user === null) {
                return false;
            }

            $this->deleteUser->handle($user);

            return true;
        });
    }

    /**
     * Get the days an unverified account is kept, 7 unless configured as a positive whole number.
     */
    private function waitingDays(): int
    {
        $days = filter_var(config('auth.unverified_account_days'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $days === false ? 7 : $days;
    }
}
