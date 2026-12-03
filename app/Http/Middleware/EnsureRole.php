<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Pastikan akun aktif dan memiliki salah satu peran yang diizinkan.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi login tidak ditemukan atau telah berakhir.',
                ], 401);
            }

            return redirect()->route('login');
        }

        if ($user->is_active === false) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'code' => 'ACCOUNT_INACTIVE',
                    'message' => 'Akun Anda sedang dinonaktifkan oleh Admin Super.',
                ], 403);
            }

            abort(403, 'Akun Anda sedang dinonaktifkan oleh Admin Super.');
        }

        if (! empty($roles) && ! $user->hasRole(...$roles)) {
            $pesan = 'Akses ditolak. Peran "' . $user->roleLabel() . '" tidak memiliki hak untuk mengakses fitur ini.';

            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'code' => 'FORBIDDEN_ROLE',
                    'message' => $pesan,
                ], 403);
            }

            abort(403, $pesan);
        }

        return $next($request);
    }
}
