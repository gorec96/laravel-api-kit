<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Models\User;
use App\Services\TwoFactorCodes;
use Illuminate\Auth\Access\Response;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;
use LogicException;

#[FailOnUnknownFields]
final class CreateTwoFactorConfirmationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(#[CurrentUser] User $user): Response
    {
        return $user->hasTwoFactorEnabled()
            ? Response::deny('Two-factor authentication is already enabled.')
            : Response::allow();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'digits:6'],
        ];
    }

    /**
     * Get the checks that run once the rules pass: the code must come from the secret being set up.
     *
     * @return list<callable(Validator): void>
     */
    public function after(#[CurrentUser] User $user, TwoFactorCodes $twoFactorCodes): array
    {
        return [function (Validator $validator) use ($user, $twoFactorCodes): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $secret = $user->pendingTwoFactorSecret();

            if ($secret === null) {
                $validator->errors()->add('code', 'Two-factor authentication is not being set up, or the setup expired: start again.');
            } elseif (! $twoFactorCodes->verify($user, $secret, $this->string('code')->toString())) {
                $validator->errors()->add('code', 'The two-factor authentication code is invalid.');
            }
        }];
    }

    /**
     * Get the secret the code confirmed.
     */
    public function secret(User $user): string
    {
        return $user->pendingTwoFactorSecret() ?? throw new LogicException('The secret is confirmed before it is read.');
    }
}
