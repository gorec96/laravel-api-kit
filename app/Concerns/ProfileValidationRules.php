<?php

declare(strict_types=1);

namespace App\Concerns;

use App\Enums\Language;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

trait ProfileValidationRules
{
    /**
     * Get the validation rules used to validate user profiles.
     *
     * @return array<string, array<int, ValidationRule|Enum|array<mixed>|string>>
     */
    protected function profileRules(): array
    {
        return [
            'name' => $this->nameRules(),
            'email' => $this->emailRules(),
            'locale' => $this->localeRules(),
        ];
    }

    /**
     * Get the validation rules used to validate the language of the user's emails.
     *
     * @return array<int, ValidationRule|Enum|array<mixed>|string>
     */
    protected function localeRules(): array
    {
        return ['sometimes', 'string', Rule::enum(Language::class)];
    }

    /**
     * Get the validation rules used to validate user names.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function nameRules(): array
    {
        return ['required', 'string', 'max:255'];
    }

    /**
     * Get the validation rules used to validate the format of user emails, never whether another account uses them.
     *
     * @return array<int, ValidationRule|array<mixed>|string>
     */
    protected function emailRules(): array
    {
        return ['required', 'string', 'lowercase', 'email', 'max:255'];
    }
}
