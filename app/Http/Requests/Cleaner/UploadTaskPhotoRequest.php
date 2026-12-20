<?php

namespace App\Http\Requests\Cleaner;

use Illuminate\Foundation\Http\FormRequest;

class UploadTaskPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'photo_type' => ['required', 'in:before,after'],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
