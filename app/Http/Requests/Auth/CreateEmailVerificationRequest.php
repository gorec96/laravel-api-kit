<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

#[FailOnUnknownFields]
final class CreateEmailVerificationRequest extends FormRequest
{
    /**
     * Determine if the link belongs to the user's current email address.
     */
    public function authorize(): bool
    {
        $hash = $this->route('hash');

        return is_string($hash) && hash_equals(sha1($this->emailOwner()->getEmailForVerification()), $hash);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * Get the user the verification link was sent to.
     */
    public function emailOwner(): User
    {
        return once(fn (): User => User::query()->whereKey($this->route('id'))->firstOrFail());
    }
}
