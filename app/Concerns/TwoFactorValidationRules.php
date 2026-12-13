<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Models\User;
use App\Services\TwoFactorCodes;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

trait TwoFactorValidationRules
{
    /**
     * Get the validation rules for a code from the authenticator app, or a recovery code.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    protected function twoFactorCodeRules(): array
    {
        return [
            'code' => ['required_without:recovery_code', 'nullable', 'string', 'digits:6'],
            'recovery_code' => ['required_without:code', 'nullable', 'string'],
        ];
    }

    /**
     * Get the check that the code is the user's, run once the rules pass.
     * A recovery code is only checked, not used up: what follows replaces
     * or deletes every recovery code anyway.
     *
     * @return Closure(Validator): void
     */
    protected function twoFactorCodeCheck(User $user, TwoFactorCodes $twoFactorCodes): Closure
    {
        return function (Validator $validator) use ($user, $twoFactorCodes): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $code = $this->string('code')->toString();
            $recoveryCode = $this->string('recovery_code')->toString();
            $secret = $user->two_factor_secret;

            if ($code !== '' && (! is_string($secret) || ! $twoFactorCodes->verify($user, $secret, $code))) {
                $validator->errors()->add('code', 'The two-factor authentication code is invalid.');
            }

            if ($code === '' && $user->recoveryCodes()->where('hash', $twoFactorCodes->hashRecoveryCode($recoveryCode))->doesntExist()) {
                $validator->errors()->add('recovery_code', 'The recovery code is invalid.');
            }
        };
    }
}
