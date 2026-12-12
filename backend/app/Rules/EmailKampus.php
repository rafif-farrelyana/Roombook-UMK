<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EmailKampus implements ValidationRule
{
    /**
     * Jalankan validasi domain email kampus secara tepat (exact match).
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // 1. Pastikan nilai adalah string dan memiliki format email dasar
        if (! is_string($value) || ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $fail('Format email tidak valid.');
            return;
        }

        // 2. Ambil domain setelah karakter '@' terakhir
        $parts = explode('@', $value);
        $domain = strtolower(trim(end($parts)));

        // 3. Baca daftar domain yang diizinkan dari konfigurasi config/auth_kampus.php
        $allowedDomains = config('auth_kampus.allowed_domains', ['umk.ac.id', 'std.umk.ac.id']);

        // 4. Periksa kecocokan persis (exact match).
        // Ini mencegah celah seperti 'user@evil-umk.ac.id' atau 'user@not-umk.ac.id' lolos.
        if (! in_array($domain, $allowedDomains, true)) {
            $allowedList = implode(', ', $allowedDomains);
            $fail("Domain email harus menggunakan domain resmi kampus UMK ($allowedList).");
        }
    }
}
