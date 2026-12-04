<?php

namespace App\Rules;

use App\Support\Turnstile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PassesTurnstile implements ValidationRule
{
    public function __construct(private readonly ?string $ip) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! Turnstile::verify(is_string($value) ? $value : null, $this->ip)) {
            $fail('No pudimos verificar que sos una persona. Intentá de nuevo.');
        }
    }
}
