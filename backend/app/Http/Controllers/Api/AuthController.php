<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Endpoint Registrasi Akun Mahasiswa & ORMAWA.
     * Role Admin dilarang keras dibuat melalui endpoint ini.
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Membuat instance user baru
        $user = new User();
        $user->name = $validated['name'];
        $user->email = strtolower(trim($validated['email']));
        $user->password = Hash::make($validated['password']); // Hashing password menggunakan Bcrypt bawaan Laravel

        // PENTING: Kolom role diatur SECARA EKSPLISIT di sini karena sengaja tidak ada di $fillable
        $user->role = $validated['role'];
        $user->nim_atau_identitas = $validated['nim_atau_identitas'] ?? null;
        $user->nama_organisasi = ($validated['role'] === 'ormawa') ? ($validated['nama_organisasi'] ?? null) : null;
        $user->save();

        // Terbitkan token Sanctum (Personal Access Token)
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Registrasi berhasil.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'nim_atau_identitas' => $user->nim_atau_identitas,
                    'nama_organisasi' => $user->nama_organisasi,
                ],
                'token' => $token,
            ],
        ], 201);
    }

    /**
     * Endpoint Login Pengguna.
     * Mengembalikan token Sanctum dan data profil ringkas.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->first();

        // Pesan generik agar tidak membocorkan apakah email terdaftar atau tidak (keamanan enumerasi akun)
        if (! $user || ! Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Email atau kata sandi tidak sesuai.',
            ], 401);
        }

        // Terbitkan Bearer token baru untuk sesi saat ini
        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'nim_atau_identitas' => $user->nim_atau_identitas,
                    'nama_organisasi' => $user->nama_organisasi,
                ],
                'token' => $token,
            ],
        ], 200);
    }

    /**
     * Endpoint Logout.
     * Mencabut HANYA token yang sedang digunakan untuk request ini.
     */
    public function logout(Request $request): JsonResponse
    {
        // Hapus token aktif saat ini dari database personal_access_tokens
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil. Sesi token telah dicabut.',
        ], 200);
    }

    /**
     * Endpoint Mendapatkan Data Pengguna Aktif.
     * Tidak pernah menyertakan hash password dalam payload balasan.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'success' => true,
            'message' => 'Data profil berhasil diambil.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'nim_atau_identitas' => $user->nim_atau_identitas,
                    'nama_organisasi' => $user->nama_organisasi,
                ],
            ],
        ], 200);
    }
}
