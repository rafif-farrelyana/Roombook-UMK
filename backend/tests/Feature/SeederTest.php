<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_menghasilkan_tiga_akun_resmi_dengan_benar(): void
    {
        // Jalankan Seeder pada database pengujian terisolasi
        $this->seed(DatabaseSeeder::class);

        // 1. Verifikasi Akun Admin Sarpras Fakultas
        $admin = User::where('email', 'admin.sarpras@umk.ac.id')->first();
        $this->assertNotNull($admin, 'Akun admin seeder harus terdaftar di database.');
        $this->assertEquals('Admin Sarpras Fakultas', $admin->name);
        $this->assertEquals('admin', $admin->role);
        $this->assertTrue(Hash::check('Password123!', $admin->password));
        $this->assertStringStartsWith('$2y$', $admin->password);

        // 2. Verifikasi Akun ORMAWA
        $ormawa = User::where('email', 'bem.ft@std.umk.ac.id')->first();
        $this->assertNotNull($ormawa, 'Akun ormawa seeder harus terdaftar di database.');
        $this->assertEquals('BEM Fakultas Teknik', $ormawa->name);
        $this->assertEquals('ormawa', $ormawa->role);
        $this->assertEquals('Badan Eksekutif Mahasiswa Fakultas Teknik', $ormawa->nama_organisasi);
        $this->assertTrue(Hash::check('Password123!', $ormawa->password));

        // 3. Verifikasi Akun Mahasiswa
        $mahasiswa = User::where('email', 'ahmad.fauzi@std.umk.ac.id')->first();
        $this->assertNotNull($mahasiswa, 'Akun mahasiswa seeder harus terdaftar di database.');
        $this->assertEquals('Ahmad Fauzi', $mahasiswa->name);
        $this->assertEquals('mahasiswa', $mahasiswa->role);
        $this->assertTrue(Hash::check('Password123!', $mahasiswa->password));

        // Memastikan total user seeder terdaftar
        $this->assertGreaterThanOrEqual(3, User::count());
    }
}
