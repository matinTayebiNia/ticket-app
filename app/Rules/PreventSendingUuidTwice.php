<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Arr;
use Illuminate\Translation\PotentiallyTranslatedString;

class PreventSendingUuidTwice implements ValidationRule
{
    public function __construct(
        protected array $collections,
    ) {}

    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->hasUniqueUuid()) {
            $fail('validation.unique')->translate();
        }
    }

    public function hasUniqueUuid(): bool
    {
        return
            count(Arr::whereNotNull(array_unique(request($this->collections)))) ==
            count(Arr::whereNotNull(request($this->collections)));
    }
}
