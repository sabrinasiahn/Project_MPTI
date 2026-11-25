<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PasswordKuat implements ValidationRule
{
    // Minimal 7 karakter, wajib huruf besar, huruf kecil, angka, dan simbol
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $v = (string) $value;
        if (mb_strlen($v) < 7
            || !preg_match('/[a-z]/', $v)
            || !preg_match('/[A-Z]/', $v)
            || !preg_match('/\d/', $v)
            || !preg_match('/[^A-Za-z0-9]/', $v)) {
            $fail('Password minimal 7 karakter dan wajib mengandung huruf besar, huruf kecil, angka, dan simbol.');
        }
    }
}
