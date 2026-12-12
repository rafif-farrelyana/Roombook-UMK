<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Operasional Ruangan RoomBook UMK
    |--------------------------------------------------------------------------
    | Aturan terpusat sesuai keputusan tim untuk Gedung J.
    */
    'building' => 'Gedung J',

    'timezone' => 'Asia/Jakarta',

    'operational_hours' => [
        'open' => '08:00',
        'close' => '17:00',
    ],

    // Hari operasional menggunakan standar ISO-8601 (1 = Senin .. 5 = Jumat; 6 & 7 tutup)
    'operational_days' => [1, 2, 3, 4, 5],

    // Durasi per baris slot pada tampilan tabel ketersediaan (menit)
    'slot_minutes' => 60,

    // Fasilitas seragam untuk seluruh ruangan Gedung J
    'default_facilities' => [
        'AC',
        'Proyektor',
        'Kursi',
        'Papan Tulis',
    ],
];
