<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Role pengguna: mahasiswa, ormawa, atau admin (default: mahasiswa)
            $table->enum('role', ['mahasiswa', 'ormawa', 'admin'])
                ->default('mahasiswa')
                ->after('email');

            // Nomor Induk Mahasiswa atau NIP/Identitas (opsional / nullable)
            $table->string('nim_atau_identitas')->nullable()->after('role');

            // Nama ORMAWA / Organisasi Mahasiswa Fakultas (khusus role ormawa, nullable)
            $table->string('nama_organisasi')->nullable()->after('nim_atau_identitas');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['nama_organisasi', 'nim_atau_identitas', 'role']);
        });
    }
};
