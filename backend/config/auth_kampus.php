<?php

$domainsString = env('ALLOWED_EMAIL_DOMAINS', 'umk.ac.id,std.umk.ac.id');

// Pisahkan string berdasarkan koma, bersihkan whitespace, dan ubah ke huruf kecil
$allowedDomains = array_values(array_filter(array_map(
    fn ($domain) => strtolower(trim($domain)),
    explode(',', (string) $domainsString)
)));

return [
    /*
    |--------------------------------------------------------------------------
    | Daftar Domain Email Kampus yang Diizinkan (Whitelist)
    |--------------------------------------------------------------------------
    | Konfigurasi ini dibaca dari environment ALLOWED_EMAIL_DOMAINS.
    | Validasi pendaftaran akun mewajibkan email pengguna berakhiran tepat
    | dengan salah satu domain yang ada di dalam daftar ini.
    */
    'allowed_domains' => $allowedDomains,
];
