<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle request yang masuk dan periksa kecocokan peran pengguna.
     * Menerima satu atau beberapa peran (misal: role:admin atau role:mahasiswa,ormawa).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // 1. Periksa apakah pengguna telah terautentikasi
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Anda belum login atau token tidak valid.',
            ], 401);
        }

        // 2. Periksa apakah peran pengguna ada di dalam daftar peran yang diperbolehkan
        if (! in_array($user->role, $roles, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses ke sumber daya ini.',
            ], 403);
        }

        return $next($request);
    }
}
