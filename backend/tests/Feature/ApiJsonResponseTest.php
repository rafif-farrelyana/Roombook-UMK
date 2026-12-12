<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiJsonResponseTest extends TestCase
{
    use RefreshDatabase;

    public function test_route_api_tanpa_header_accept_json_tetap_membalas_json_saat_401(): void
    {
        // Request GET mentah tanpa header Accept: application/json
        $response = $this->get('/api/me');

        $response->assertStatus(401);
        $this->assertStringContainsString('application/json', $response->headers->get('content-type'));
        $response->assertJson([
            'success' => false,
            'message' => 'Anda belum login atau token tidak valid.',
        ]);
    }

    public function test_route_api_tidak_ditemukan_membalas_json_404(): void
    {
        // Akses route API acak yang tidak terdaftar
        $response = $this->get('/api/endpoint-ngawur-tidak-ada');

        $response->assertStatus(404);
        $this->assertStringContainsString('application/json', $response->headers->get('content-type'));
        $response->assertJson([
            'success' => false,
            'message' => 'Sumber daya atau endpoint tidak ditemukan.',
        ]);
    }

    public function test_route_api_validasi_gagal_tanpa_header_accept_membalas_json_422(): void
    {
        // Kirim request form invalid tanpa header Accept: application/json
        $response = $this->post('/api/register', []);

        $response->assertStatus(422);
        $this->assertStringContainsString('application/json', $response->headers->get('content-type'));
        $response->assertJsonStructure(['success', 'message', 'errors']);
    }
}
