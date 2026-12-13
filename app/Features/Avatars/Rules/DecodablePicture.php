<?php

declare(strict_types=1);

namespace App\Features\Avatars\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

final readonly class DecodablePicture implements ValidationRule
{
    /**
     * Run the validation rule: a picture whose header is fine may still be
     * broken further on, which only decoding it reveals.
     *
     * @param  Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $contents = $value instanceof UploadedFile ? $value->get() : false;

        // GD reports a broken picture with a warning as well as by returning false...
        if (! is_string($contents) || @imagecreatefromstring($contents) === false) {
            $fail('The :attribute is not a valid picture.');
        }
    }
}
