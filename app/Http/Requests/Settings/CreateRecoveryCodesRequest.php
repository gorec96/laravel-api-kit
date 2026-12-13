<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Concerns\TwoFactorValidationRules;
use App\Models\User;
use App\Services\TwoFactorCodes;
use Illuminate\Auth\Access\Response;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

#[FailOnUnknownFields]
final class CreateRecoveryCodesRequest extends FormRequest
{
    use PasswordValidationRules;
    use TwoFactorValidationRules;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(#[CurrentUser] User $user): Response
    {
        return $user->hasTwoFactorEnabled()
            ? Response::allow()
            : Response::deny('Two-factor authentication is not enabled.');
    }

    /**
     * Get the validation rules that apply to the request: the password, and a
     * code from the app or a recovery code, so a stolen password and token
     * can not make codes that sign in without the app.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
            ...$this->twoFactorCodeRules(),
        ];
    }

    /**
     * Get the checks that run once the rules pass: the code must be the user's.
     *
     * @return list<callable(Validator): void>
     */
    public function after(#[CurrentUser] User $user, TwoFactorCodes $twoFactorCodes): array
    {
        return [$this->twoFactorCodeCheck($user, $twoFactorCodes)];
    }
}
