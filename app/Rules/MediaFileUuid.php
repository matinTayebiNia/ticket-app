<?php

namespace App\Rules;

use App\Contracts\OwnsMediaFiles;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class MediaFileUuid implements ValidationRule
{
    public function __construct(protected OwnsMediaFiles $user, protected bool $optional = false) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($this->optional && ! $value) {
            return;
        }

        $collectionName = strtok($attribute, '.');

        if ($this->user->ownedMediaFiles()->whereUuid($value)->where('collection_name', '!=', $collectionName)->exists()) {
            $fail('validation.unique')->translate();
        }

        if (! $this->user->ownedMediaFiles()->whereUuid($value)->exists()) {
            $fail('response-messages.error.file_not_found')->translate();
        }
    }
}
