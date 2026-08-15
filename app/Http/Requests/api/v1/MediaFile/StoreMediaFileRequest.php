<?php

namespace App\Http\Requests\api\v1\MediaFile;

use Illuminate\Foundation\Http\FormRequest;

class StoreMediaFileRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxSize = config('custom.media-files.max_size');

        return [
            'file' => ['required', 'file', 'mimes:jpg,png,pdf,zip,rar,xlsx,doc,docx,xls', 'max:'.$maxSize],
        ];
    }
}
