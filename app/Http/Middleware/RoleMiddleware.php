<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Pembatasan akses berdasarkan 2 role resmi:
     * - admin      (Admin Data Admission: akses CRUD operasional penuh)
     * - manajemen  (Manajemen: khusus pemantauan read-only GET/HEAD)
     *
     * Pemakaian: ->middleware('role:admin') atau 'role:admin,manajemen'
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $roles, true)) {
            return $this->forbidden($request, 'Akses ditolak. Fitur ini hanya dapat diakses oleh Admin Data Admission.');
        }

        // Lapisan pengaman tambahan: role manajemen tidak pernah diizinkan melakukan method tulis (POST/PUT/PATCH/DELETE)
        if ($user->isManajemen() && ! in_array($request->method(), ['GET', 'HEAD'], true)) {
            return $this->forbidden($request, 'Akses ditolak. Akun Manajemen hanya memiliki izin pemantauan (read-only).');
        }

        return $next($request);
    }

    private function forbidden(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 403);
        }

        abort(403, $message);
    }
}
