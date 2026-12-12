<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migrasi pembuatan tabel class_schedules (jadwal kuliah reguler).
     */
    public function up(): void
    {
        Schema::create('class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            // Standar ISO-8601: 1 = Senin s.d. 5 = Jumat
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('course_name', 150)->nullable();
            $table->string('semester_label', 50)->nullable();
            // Bernilai null berarti jadwal berlaku terus tanpa batas tanggal
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->boolean('is_sample')->default(false);
            $table->timestamps();

            $table->index(
                ['room_id', 'day_of_week', 'start_time', 'end_time'],
                'class_schedules_room_day_time_idx'
            );
        });
    }

    /**
     * Batalkan migrasi (rollback).
     */
    public function down(): void
    {
        Schema::dropIfExists('class_schedules');
    }
};
