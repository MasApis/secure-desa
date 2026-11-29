<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        ...$roles
    ): Response {
        $user = $request->user();

        /*
         * Validasi identitas/session.
         * Request harus berasal dari user yang sudah terautentikasi.
         */
        if (!$user) {
            return redirect()->route('login');
        }

        /*
         * Periksa apakah role user termasuk role
         * yang diizinkan oleh endpoint.
         */
        if (!in_array($user->role, $roles, true)) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'UNAUTHORIZED_ACCESS',
                'module' => 'AUTHORIZATION',
                'description' => 'Akses ditolak karena role tidak memiliki hak akses terhadap endpoint.',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            abort(403, 'Anda tidak memiliki hak akses untuk melakukan tindakan ini.');
        }

        return $next($request);
    }
}