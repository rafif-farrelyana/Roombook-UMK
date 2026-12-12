<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_berhasil_mengembalikan_token_dan_data_user(): void
    {
        $user = User::factory()->mahasiswa()->create([
            'email' => 'login.sukses@std.umk.ac.id',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'login.sukses@std.umk.ac.id',
            'password' => 'Password123!',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Login berhasil.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => 'login.sukses@std.umk.ac.id',
                        'role' => 'mahasiswa',
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('data.token'));
        // Pastikan password tidak pernah dikembalikan dalam response
        $this->assertArrayNotHasKey('password', $response->json('data.user'));
    }

    public function test_login_gagal_karena_email_tidak_terdaftar_dan_password_salah_menghasilkan_status_dan_pesan_identik(): void
    {
        User::factory()->mahasiswa()->create([
            'email' => 'user.terdaftar@std.umk.ac.id',
            'password' => Hash::make('PasswordBenar123!'),
        ]);

        // Kasus 1: Password salah untuk email yang terdaftar
        $responsePasswordSalah = $this->postJson('/api/login', [
            'email' => 'user.terdaftar@std.umk.ac.id',
            'password' => 'PasswordSalahTotal!',
        ]);

        // Kasus 2: Email tidak terdaftar di database sama sekali
        $responseEmailTidakAda = $this->postJson('/api/login', [
            'email' => 'tidak.ada.di.db@std.umk.ac.id',
            'password' => 'PasswordSembarang123!',
        ]);

        // Keduanya harus mengembalikan status 401
        $responsePasswordSalah->assertStatus(401);
        $responseEmailTidakAda->assertStatus(401);

        // Keduanya harus mengembalikan pesan yang IDENTIK PERSIS (anti-enumerasi akun)
        $expectedMessage = 'Email atau kata sandi tidak sesuai.';
        $this->assertEquals($expectedMessage, $responsePasswordSalah->json('message'));
        $this->assertEquals($expectedMessage, $responseEmailTidakAda->json('message'));
        $this->assertEquals(
            $responsePasswordSalah->json(),
            $responseEmailTidakAda->json()
        );
    }

    public function test_login_tidak_mengecek_domain_kampus(): void
    {
        // Email non-kampus yang tidak ada di database tidak boleh memunculkan error domain 422
        $response = $this->postJson('/api/login', [
            'email' => 'orangluar@gmail.com',
            'password' => 'Password123!',
        ]);

        // Harus tetap berupa error kredensial 401 generik
        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Email atau kata sandi tidak sesuai.',
            ]);
    }

    public function test_login_rate_limiting_membatasi_setelah_5_kali_gagal(): void
    {
        $email = 'brute.force@std.umk.ac.id';

        // Lakukan 5 kali percobaan login gagal (masih diizinkan dengan status 401)
        for ($i = 1; $i <= 5; $i++) {
            $response = $this->postJson('/api/login', [
                'email' => $email,
                'password' => 'SalahTerus',
            ]);
            $response->assertStatus(401);
        }

        // Percobaan ke-6 harus ditolak oleh RateLimiter dengan status 429 Too Many Requests
        $responseThrottled = $this->postJson('/api/login', [
            'email' => $email,
            'password' => 'SalahTerus',
        ]);

        $responseThrottled->assertStatus(429);
        $this->assertFalse($responseThrottled->json('success'));
        $this->assertStringContainsString('Terlalu banyak percobaan', $responseThrottled->json('message'));
        $this->assertTrue($responseThrottled->headers->has('Retry-After'));
    }
}
