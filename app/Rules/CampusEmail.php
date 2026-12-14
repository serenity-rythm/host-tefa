<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Email harus berakhiran domain kampus (atau subdomainnya) sesuai config hosting.campus_email_domains.
 * Bila daftar domain kosong, aturan ini tidak membatasi apa pun.
 */
class CampusEmail implements ValidationRule
{
    public static function domains(): array
    {
        return (array) config('hosting.campus_email_domains', []);
    }

    public static function passes(string $email): bool
    {
        $domains = self::domains();
        if ($domains === []) {
            return true;
        }

        $host = strtolower(substr(strrchr($email, '@') ?: '', 1));

        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! self::passes($value)) {
            $fail('Gunakan email kampus (@'.implode(', @', self::domains()).').');
        }
    }
}
