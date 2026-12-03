<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Actions\CreateEmailVerification;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;

#[FailOnUnknownFields]
final class CreateEmailVerificationRequest extends FormRequest
{
    /**
     * Determine if the link belongs to the user's current email address, or to the pending one while no other account uses it.
     */
    public function authorize(): bool
    {
        return $this->linkIsFor($this->emailOwner()->getEmailForVerification()) || $this->pendingEmail() !== null;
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

    /**
     * Get the pending address the link confirms, while no other account uses it.
     */
    public function pendingEmail(): ?string
    {
        return once(function (): ?string {
            $email = $this->emailOwner()->pendingEmail();

            return $email !== null && $this->linkIsFor($email) && User::query()->where('email', $email)->doesntExist() ? $email : null;
        });
    }

    /**
     * Verify the email address the link is for, failing like an invalid link when another account takes it meanwhile.
     *
     * @throws AuthorizationException
     */
    public function verifyEmail(CreateEmailVerification $action): void
    {
        try {
            $action->handle($this->emailOwner(), $this->pendingEmail());
        } catch (UniqueConstraintViolationException) {
            $this->failedAuthorization();
        }
    }

    /**
     * Determine if the link carries the hash of the given address.
     */
    private function linkIsFor(string $email): bool
    {
        $hash = $this->route('hash');

        return is_string($hash) && hash_equals(sha1($email), $hash);
    }
}
