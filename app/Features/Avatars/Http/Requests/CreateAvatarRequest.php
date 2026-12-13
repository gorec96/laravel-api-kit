<?php

declare(strict_types=1);

namespace App\Features\Avatars\Http\Requests;

use App\Features\Avatars\Rules\DecodablePicture;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\Attributes\FailOnUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use LogicException;

#[FailOnUnknownFields]
final class CreateAvatarRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * The type is read from the content, and the size and dimensions are
     * checked before the picture is ever decoded, which comes last.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'avatar' => ['bail', 'required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4096,max_height=4096', new DecodablePicture],
        ];
    }

    /**
     * Get the path of the uploaded picture.
     */
    public function upload(): string
    {
        $file = $this->file('avatar');

        if (! $file instanceof UploadedFile) {
            throw new LogicException('The avatar is validated before it is read.');
        }

        return $file->getPathname();
    }
}
