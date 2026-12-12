<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Password default untuk keperluan pengujian.
     */
    protected static ?string $password;

    /**
     * Definisi default model User.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->userName() . '@std.umk.ac.id',
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('Password123!'),
            'role' => 'mahasiswa', // Default peran
            'nim_atau_identitas' => fake()->numerify('2023######'),
            'nama_organisasi' => null,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * State untuk peran Mahasiswa
     */
    public function mahasiswa(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'mahasiswa',
            'nama_organisasi' => null,
        ]);
    }

    /**
     * State untuk peran ORMAWA (Organisasi Mahasiswa)
     */
    public function ormawa(?string $namaOrganisasi = 'BEM Fakultas Teknik'): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'ormawa',
            'nama_organisasi' => $namaOrganisasi,
        ]);
    }

    /**
     * State untuk peran Admin Sarpras Fakultas
     */
    public function admin(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'email' => fake()->unique()->userName() . '@umk.ac.id',
            'nama_organisasi' => 'Bagian Sarana & Prasarana Fakultas',
        ]);
    }

    /**
     * State untuk email belum terverifikasi
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
