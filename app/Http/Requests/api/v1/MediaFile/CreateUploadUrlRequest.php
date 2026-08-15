<?php

namespace App\Http\Requests\api\v1\MediaFile;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateUploadUrlRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'file_name' => ['required', 'string', 'max:255', 'regex:/^[^\/\\\\\*]+\.[a-zA-Z0-9_\-]+$/'],
        ];
    }
}
