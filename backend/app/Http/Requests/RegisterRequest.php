<?php

namespace App\Http\Requests;

use App\Rules\EmailKampus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class RegisterRequest extends FormRequest
{
    /**
     * Tentukan apakah user memiliki izin untuk melakukan request ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi input registrasi.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                'unique:users,email',
                new EmailKampus(), // Validasi domain kampus tepat (exact match)
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            // Role hanya boleh 'mahasiswa' atau 'ormawa'. Pembuatan akun 'admin' via registrasi dilarang keras!
            'role' => ['required', 'string', 'in:mahasiswa,ormawa'],
            'nim_atau_identitas' => ['nullable', 'string', 'max:50'],
            'nama_organisasi' => ['required_if:role,ormawa', 'nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Pesan error validasi berbahasa Indonesia per field.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.string' => 'Nama lengkap harus berupa teks.',
            'name.max' => 'Nama lengkap maksimal 255 karakter.',

            'email.required' => 'Email kampus wajib diisi.',
            'email.string' => 'Email harus berupa teks.',
            'email.email' => 'Format email tidak valid.',
            'email.max' => 'Email maksimal 255 karakter.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.',

            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',

            'role.required' => 'Peran akun (role) wajib dipilih.',
            'role.string' => 'Peran akun harus berupa teks.',
            'role.in' => 'Pendaftaran hanya diizinkan untuk peran mahasiswa atau ormawa.',

            'nim_atau_identitas.string' => 'NIM atau nomor identitas harus berupa teks.',
            'nim_atau_identitas.max' => 'NIM atau nomor identitas maksimal 50 karakter.',

            'nama_organisasi.required_if' => 'Nama organisasi wajib diisi jika mendaftar sebagai ORMAWA.',
            'nama_organisasi.string' => 'Nama organisasi harus berupa teks.',
            'nama_organisasi.max' => 'Nama organisasi maksimal 255 karakter.',
        ];
    }

    /**
     * Format respons JSON seragam saat validasi form request gagal.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'Validasi data gagal. Silakan periksa kembali formulir Anda.',
            'errors' => $validator->errors(),
        ], 422));
    }
}
