<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Boot the testing traits with strict pre-flight database guard.
     * Meng-override setUpTraits() agar pengaman database berjalan SEBELUM trait RefreshDatabase
     * melakukan query atau migrasi apapun ke database.
     *
     * @return array
     */
    protected function setUpTraits()
    {
        // 1. PENGAMAN DATABASE KETAT (PRE-FLIGHT GUARD):
        // Dijalankan di baris pertama SEBELUM parent::setUpTraits() dan RefreshDatabase berjalan.
        $this->ensureSafeDatabaseConnection();

        return parent::setUpTraits();
    }

    /**
     * Setup pengujian setelah seluruh trait dan container aplikasi siap.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // 2. Bersihkan seluruh cache in-memory dan rate limiter di setiap awal test
        // Menggunakan Cache::flush() menjamin seluruh hit counters (login/register) bersih
        // tanpa bergantung pada hashing SHA1 dari throttle key.
        Cache::flush();
        RateLimiter::clear('login');
        RateLimiter::clear('register');
    }

    /**
     * Memeriksa konfigurasi koneksi database pengujian secara ketat.
     * Hanya mengizinkan daftar putih (allowlist): SQLite :memory: atau roombook_umk_test.
     * Menolak keras jika mengarah ke database utama 'roombook_umk'.
     */
    protected function ensureSafeDatabaseConnection(): void
    {
        $connection = config('database.default');
        $databaseName = config("database.connections.{$connection}.database");

        // Larangan mutlak terhadap database utama roombook_umk
        if ($databaseName === 'roombook_umk') {
            throw new RuntimeException(
                "PENGAMAN DATABASE KETAT AKTIF (ABORT): Pengujian dihentikan secara otomatis! " .
                "Koneksi database terdeteksi mengarah ke database utama 'roombook_umk'. " .
                "Database utama TIDAK BOLEH disentuh oleh RefreshDatabase."
            );
        }

        // Daftar putih (Allowlist) yang diperbolehkan untuk pengujian
        $isSqliteMemory = ($connection === 'sqlite' && $databaseName === ':memory:');
        $isDedicatedTestDb = ($databaseName === 'roombook_umk_test');

        if (! $isSqliteMemory && ! $isDedicatedTestDb) {
            throw new RuntimeException(
                "PENGAMAN DATABASE KETAT AKTIF (ABORT): Koneksi database tidak diizinkan untuk pengujian! " .
                "Ditemukan koneksi: '{$connection}' dengan database: '{$databaseName}'. " .
                "Pengujian hanya diizinkan berjalan pada SQLite in-memory (:memory:) atau database khusus 'roombook_umk_test'."
            );
        }
    }
}
