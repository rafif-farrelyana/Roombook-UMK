<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi pembuatan tabel rooms (Gedung J).
     */
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('building', 50)->default('Gedung J');
            $table->unsignedTinyInteger('floor');
            // Jenis ruang hanya dua: ruang_kelas dan seminar (tidak ada aula)
            $table->enum('type', ['ruang_kelas', 'seminar']);
            $table->json('facilities');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['floor', 'type'], 'rooms_floor_type_idx');
        });
    }

    /**
     * Batalkan migrasi (rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
