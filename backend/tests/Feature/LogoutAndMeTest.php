<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutAndMeTest extends TestCase
{
    use RefreshDatabase;

    public function test_me_dengan_token_mengembalikan_data_profil_tanpa_password(): void
    {
        $user = User::factory()->mahasiswa()->create([
            'name' => 'Fulan Mahasiswa',
            'email' => 'fulan@std.umk.ac.id',
            'nim_atau_identitas' => '202351099',
        ]);

        $token = $user->createToken('auth_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/me');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Data profil berhasil diambil.',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => 'Fulan Mahasiswa',
                        'email' => 'fulan@std.umk.ac.id',
                        'role' => 'mahasiswa',
                        'nim_atau_identitas' => '202351099',
                        'nama_organisasi' => null,
                    ],
                ],
            ]);

        $this->assertArrayNotHasKey('password', $response->json('data.user'));
    }

    public function test_me_tanpa_token_menghasilkan_401(): void
    {
        $response = $this->getJson('/api/me');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Anda belum login atau token tidak valid.',
            ]);
    }

    public function test_logout_hanya_mencabut_token_yang_sedang_dipakai(): void
    {
        $user = User::factory()->mahasiswa()->create();

        // Pengguna memiliki 2 perangkat yang login (2 token berbeda)
        $token1 = $user->createToken('laptop_token')->plainTextToken;
        $token2 = $user->createToken('hp_token')->plainTextToken;

        $this->assertCount(2, $user->tokens);

        // Lakukan logout menggunakan token1
        $logoutResponse = $this->withHeader('Authorization', "Bearer {$token1}")
            ->postJson('/api/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Logout berhasil. Sesi token telah dicabut.',
            ]);

        // Reset auth guard cache Laravel di antara request pengujian
        app('auth')->forgetGuards();

        // 1. Token1 yang baru saja dicabut harus menghasilkan 401 saat dipakai lagi
        $meToken1 = $this->withHeader('Authorization', "Bearer {$token1}")
            ->getJson('/api/me');
        $meToken1->assertStatus(401);

        // Reset auth guard kembali
        app('auth')->forgetGuards();

        // 2. Token2 di perangkat lain HARUS TETAP AKTIF dan valid
        $meToken2 = $this->withHeader('Authorization', "Bearer {$token2}")
            ->getJson('/api/me');
        $meToken2->assertStatus(200);

        // Jumlah token di database tersisa 1
        $this->assertCount(1, $user->fresh()->tokens);
    }

    public function test_token_yang_dicabut_menghasilkan_401_saat_dipakai_lagi(): void
    {
        $user = User::factory()->mahasiswa()->create();
        $token = $user->createToken('test_token')->plainTextToken;

        // Logout
        $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout')
            ->assertStatus(200);

        // Reset auth guard
        app('auth')->forgetGuards();

        // Request kembali dengan token yang sama
        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/me');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Anda belum login atau token tidak valid.',
            ]);
    }
}
