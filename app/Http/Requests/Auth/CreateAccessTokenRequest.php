<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Actions\DeleteRecoveryCode;
use App\Models\User;
use App\Services\TwoFactorCodes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

#[FailOnUnknownFields]
final class CreateAccessTokenRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'digits:6'],
            'recovery_code' => ['nullable', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials, and the code from the
     * authenticator app or a recovery code when two-factor authentication is on.
     *
     * @throws ValidationException
     * @throws ThrottleRequestsException
     */
    public function authenticate(): User
    {
        $user = User::where('email', $this->string('email')->lower()->toString())->first();
        $password = $this->string('password')->toString();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        // Only once the password is right, so a wrong one answers the same whether or not two-factor authentication is on...
        if ($user->hasTwoFactorEnabled()) {
            $this->passTwoFactorChallenge($user);
        }

        if (Hash::needsRehash($user->password)) {
            $user->update(['password' => $password]);
        }

        return $user;
    }

    /**
     * Check the code from the authenticator app, or use up a recovery code.
     * Failed codes are counted per account, from every address together, so
     * whoever has the password can not guess codes from many addresses.
     *
     * @throws ValidationException
     * @throws ThrottleRequestsException
     */
    private function passTwoFactorChallenge(User $user): void
    {
        $code = $this->string('code')->toString();
        $recoveryCode = $this->string('recovery_code')->toString();
        $throttleKey = "two-factor:{$user->id}";

        if ($code === '' && $recoveryCode === '') {
            throw ValidationException::withMessages([
                'code' => 'The two-factor authentication code is required.',
            ]);
        }

        // Counted before checking, so requests racing from many addresses can not all slip under the limit...
        if (RateLimiter::hit($throttleKey) > 5) {
            throw new ThrottleRequestsException('Too Many Attempts.', headers: [
                'Retry-After' => RateLimiter::availableIn($throttleKey),
            ]);
        }

        $secret = $user->two_factor_secret;
        $passed = $code !== ''
            ? is_string($secret) && resolve(TwoFactorCodes::class)->verify($user, $secret, $code)
            : resolve(DeleteRecoveryCode::class)->handle($user, $recoveryCode);

        if (! $passed) {
            throw ValidationException::withMessages($code !== ''
                ? ['code' => 'The two-factor authentication code is invalid.']
                : ['recovery_code' => 'The recovery code is invalid.']);
        }

        RateLimiter::clear($throttleKey);
    }
}
