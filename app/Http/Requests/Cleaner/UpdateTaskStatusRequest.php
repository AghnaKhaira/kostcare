<?php

namespace App\Http\Requests\Cleaner;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTaskStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => ['required', 'in:dikerjakan,selesai'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
