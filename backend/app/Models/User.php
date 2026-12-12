<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

// Catatan: Kolom 'role' sengaja TIDAK dimasukkan ke Fillable untuk mencegah mass-assignment privilege escalation.
// Role hanya boleh diisi secara eksplisit melalui controller atau seeder.
#[Fillable(['name', 'email', 'password', 'nim_atau_identitas', 'nama_organisasi'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Helper untuk memeriksa apakah user adalah admin
     */
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    /**
     * Helper untuk memeriksa apakah user adalah pemohon (mahasiswa atau ormawa)
     */
    public function isPemohon(): bool
    {
        return in_array($this->role, ['mahasiswa', 'ormawa'], true);
    }
}
