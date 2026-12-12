<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Jalankan seeder database untuk akun pengujian Sprint 1.
     * Menggunakan updateOrCreate/firstOrNew agar bersifat idempotent (aman dijalankan berulang).
     */
    public function run(): void
    {
        // 1. Akun Admin Sarpras Fakultas
        $admin = User::firstOrNew(['email' => 'admin.sarpras@umk.ac.id']);
        $admin->name = 'Admin Sarpras Fakultas';
        $admin->password = Hash::make('Password123!');
        $admin->role = 'admin'; // Role admin hanya bisa dibuat melalui seeder/database langsung
        $admin->nim_atau_identitas = '198507202010121001';
        $admin->nama_organisasi = 'Bagian Sarana & Prasarana Fakultas';
        $admin->email_verified_at = now();
        $admin->save();

        // 2. Akun ORMAWA (Organisasi Mahasiswa Fakultas)
        $ormawa = User::firstOrNew(['email' => 'bem.ft@std.umk.ac.id']);
        $ormawa->name = 'BEM Fakultas Teknik';
        $ormawa->password = Hash::make('Password123!');
        $ormawa->role = 'ormawa';
        $ormawa->nim_atau_identitas = '202151025';
        $ormawa->nama_organisasi = 'Badan Eksekutif Mahasiswa Fakultas Teknik';
        $ormawa->email_verified_at = now();
        $ormawa->save();

        // 3. Akun Mahasiswa
        $mahasiswa = User::firstOrNew(['email' => 'ahmad.fauzi@std.umk.ac.id']);
        $mahasiswa->name = 'Ahmad Fauzi';
        $mahasiswa->password = Hash::make('Password123!');
        $mahasiswa->role = 'mahasiswa';
        $mahasiswa->nim_atau_identitas = '202351001';
        $mahasiswa->nama_organisasi = null;
        $mahasiswa->email_verified_at = now();
        $mahasiswa->save();

        // 4. Jalankan seeder data ruang Gedung J dan jadwal contoh Sprint 2
        $this->call([
            RoomSeeder::class,
            SampleScheduleSeeder::class,
        ]);
    }
}
