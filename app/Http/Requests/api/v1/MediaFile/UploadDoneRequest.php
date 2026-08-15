<?php

namespace App\Http\Requests\api\v1\MediaFile;

use App\Models\MediaFile;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadDoneRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'uuid' => ['required', 'string',
                Rule::exists(MediaFile::class, 'uuid')
                    ->where(fn ($q) => $q
                        ->where('owner_type', $this->user()->getMorphClass())
                        ->where('owner_id', $this->user()->getKey())
                        ->where('upload_expires_at', '>=', now()),
                    ),
            ],
        ];
    }
}
