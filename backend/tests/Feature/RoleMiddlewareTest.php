<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_bisa_mengakses_admin_ping(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('admin_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/admin/ping');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'scope' => 'admin_sarpras',
                ],
            ]);
    }

    public function test_admin_ditolak_mengakses_pemohon_ping(): void
    {
        $admin = User::factory()->admin()->create();
        $token = $admin->createToken('admin_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/pemohon/ping');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke sumber daya ini.',
            ]);
    }

    public function test_mahasiswa_bisa_mengakses_pemohon_ping(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $token = $mahasiswa->createToken('mhs_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/pemohon/ping');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'scope' => 'pemohon_ruangan',
                ],
            ]);
    }

    public function test_mahasiswa_ditolak_mengakses_admin_ping(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $token = $mahasiswa->createToken('mhs_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/admin/ping');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke sumber daya ini.',
            ]);
    }

    public function test_ormawa_bisa_mengakses_pemohon_ping(): void
    {
        $ormawa = User::factory()->ormawa()->create();
        $token = $ormawa->createToken('ormawa_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/pemohon/ping');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'scope' => 'pemohon_ruangan',
                ],
            ]);
    }

    public function test_ormawa_ditolak_mengakses_admin_ping(): void
    {
        $ormawa = User::factory()->ormawa()->create();
        $token = $ormawa->createToken('ormawa_token')->plainTextToken;

        $response = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/admin/ping');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke sumber daya ini.',
            ]);
    }

    public function test_tanpa_token_ditolak_mengakses_admin_ping_dengan_401(): void
    {
        $response = $this->getJson('/api/admin/ping');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Anda belum login atau token tidak valid.',
            ]);
    }

    public function test_tanpa_token_ditolak_mengakses_pemohon_ping_dengan_401(): void
    {
        $response = $this->getJson('/api/pemohon/ping');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'Anda belum login atau token tidak valid.',
            ]);
    }
}
