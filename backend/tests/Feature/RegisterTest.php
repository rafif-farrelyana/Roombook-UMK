<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_mahasiswa_berhasil(): void
    {
        $payload = [
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@std.umk.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'mahasiswa',
            'nim_atau_identitas' => '202351005',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Registrasi berhasil.',
                'data' => [
                    'user' => [
                        'name' => 'Budi Santoso',
                        'email' => 'budi.santoso@std.umk.ac.id',
                        'role' => 'mahasiswa',
                        'nim_atau_identitas' => '202351005',
                        'nama_organisasi' => null,
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseHas('users', [
            'email' => 'budi.santoso@std.umk.ac.id',
            'role' => 'mahasiswa',
        ]);
    }

    public function test_register_ormawa_berhasil(): void
    {
        $payload = [
            'name' => 'Ketua BEM FT',
            'email' => 'bem.teknik@std.umk.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'ormawa',
            'nim_atau_identitas' => 'ORMAWA-FT-002',
            'nama_organisasi' => 'BEM Fakultas Teknik UMK',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'Registrasi berhasil.',
                'data' => [
                    'user' => [
                        'name' => 'Ketua BEM FT',
                        'email' => 'bem.teknik@std.umk.ac.id',
                        'role' => 'ormawa',
                        'nim_atau_identitas' => 'ORMAWA-FT-002',
                        'nama_organisasi' => 'BEM Fakultas Teknik UMK',
                    ],
                ],
            ]);

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertDatabaseHas('users', [
            'email' => 'bem.teknik@std.umk.ac.id',
            'role' => 'ormawa',
            'nama_organisasi' => 'BEM Fakultas Teknik UMK',
        ]);
    }

    public function test_password_tersimpan_sebagai_hash_bcrypt(): void
    {
        $rawPassword = 'PasswordRahasia123!';

        $payload = [
            'name' => 'Ahmad Riza',
            'email' => 'ahmad.riza@std.umk.ac.id',
            'password' => $rawPassword,
            'password_confirmation' => $rawPassword,
            'role' => 'mahasiswa',
        ];

        $response = $this->postJson('/api/register', $payload);
        $response->assertStatus(201);

        $user = User::where('email', 'ahmad.riza@std.umk.ac.id')->firstOrFail();

        // 1. Password di database tidak boleh sama dengan teks asli
        $this->assertNotEquals($rawPassword, $user->password);

        // 2. Format hash harus Bcrypt (dimulai dengan prefix $2y$)
        $this->assertStringStartsWith('$2y$', $user->password);

        // 3. Verifikasi Hash::check harus bernilai true
        $this->assertTrue(Hash::check($rawPassword, $user->password));
    }

    public function test_register_ditolak_jika_domain_bukan_kampus(): void
    {
        $payload = [
            'name' => 'Pengguna Luar',
            'email' => 'pengguna@gmail.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'mahasiswa',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(422)
            ->assertJsonStructure(['success', 'message', 'errors' => ['email']]);

        $this->assertDatabaseMissing('users', ['email' => 'pengguna@gmail.com']);
    }

    public function test_register_ditolak_jika_domain_pengecoh(): void
    {
        $deceptiveEmails = [
            'user@evil-umk.ac.id',
            'user@umk.ac.id.evil.com',
            'user@fake-std.umk.ac.id',
        ];

        foreach ($deceptiveEmails as $email) {
            $response = $this->postJson('/api/register', [
                'name' => 'Penyerang',
                'email' => $email,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
                'role' => 'mahasiswa',
            ]);

            $response->assertStatus(422)
                ->assertJsonStructure(['success', 'message', 'errors' => ['email']]);

            $this->assertDatabaseMissing('users', ['email' => $email]);
        }
    }

    public function test_register_menerima_domain_resmi_dengan_variasi_huruf_besar_kecil(): void
    {
        $payload = [
            'name' => 'Mahasiswa UMK',
            'email' => 'MAHASISWA.BARU@STD.UMK.AC.ID',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'mahasiswa',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(201);
        $this->assertDatabaseHas('users', [
            'email' => 'mahasiswa.baru@std.umk.ac.id',
        ]);
    }

    public function test_register_ditolak_jika_password_kurang_dari_8_karakter(): void
    {
        $payload = [
            'name' => 'User Pendek',
            'email' => 'pendek@std.umk.ac.id',
            'password' => '1234567',
            'password_confirmation' => '1234567',
            'role' => 'mahasiswa',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_ditolak_jika_konfirmasi_password_tidak_cocok(): void
    {
        $payload = [
            'name' => 'User Beda',
            'email' => 'beda@std.umk.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'PasswordBeda456!',
            'role' => 'mahasiswa',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_register_ditolak_jika_email_duplikat(): void
    {
        User::factory()->mahasiswa()->create([
            'email' => 'kembar@std.umk.ac.id',
        ]);

        $payload = [
            'name' => 'User Duplikat',
            'email' => 'kembar@std.umk.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'mahasiswa',
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_register_ditolak_jika_mencoba_mendaftar_sebagai_admin(): void
    {
        $payload = [
            'name' => 'Penyusup Admin',
            'email' => 'penyusup@umk.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'admin', // DILARANG KERAS
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);

        $this->assertDatabaseMissing('users', ['email' => 'penyusup@umk.ac.id']);
    }

    public function test_register_ditolak_jika_role_kosong_atau_tidak_valid(): void
    {
        $payload = [
            'name' => 'User Tanpa Role',
            'email' => 'norole@std.umk.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'superadmin', // Role tidak dikenal
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['role']);
    }

    public function test_register_ditolak_jika_ormawa_tanpa_nama_organisasi(): void
    {
        $payload = [
            'name' => 'Ormawa Anonim',
            'email' => 'ormawa.anonim@std.umk.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'ormawa',
            'nama_organisasi' => '', // Wajib diisi untuk ormawa
        ];

        $response = $this->postJson('/api/register', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['nama_organisasi']);
    }

    public function test_percobaan_mass_assignment_role_admin_tidak_berhasil(): void
    {
        // Penyerang mencoba menyisipkan 'role' => 'admin' lewat payload
        $payload = [
            'name' => 'Attacker',
            'email' => 'attacker@std.umk.ac.id',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'mahasiswa',
            'is_admin' => true,
            'role_override' => 'admin',
        ];

        $response = $this->postJson('/api/register', $payload);
        $response->assertStatus(201);

        $user = User::where('email', 'attacker@std.umk.ac.id')->firstOrFail();
        $this->assertEquals('mahasiswa', $user->role);
        $this->assertFalse($user->isAdmin());
    }
}
