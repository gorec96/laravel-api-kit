<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Actions\CreatePasswordReset;
use App\Concerns\PasswordValidationRules;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

#[FailOnUnknownFields]
final class CreateNewPasswordRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => $this->passwordRules(),
        ];
    }

    /**
     * Reset the password if the token is valid, through the broker so failures take constant time.
     *
     * @throws ValidationException
     */
    public function resetPassword(CreatePasswordReset $action): void
    {
        $status = Password::reset(
            [...$this->only('password', 'password_confirmation', 'token'), 'email' => $this->string('email')->lower()->toString()],
            $action->handle(...),
        );

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages([
                'email' => [__(is_string($status) ? $status : Password::InvalidToken)],
            ]);
        }
    }
}
