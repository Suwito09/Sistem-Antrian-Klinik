<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, $roles, true)) {
            if ($roles === ['pasien']) {
                abort(403, 'Mengambil nomor antrian hanya untuk akun pasien. Gunakan akun pasien.');
            }
            abort(403, 'Anda tidak punya akses ke halaman ini.');
        }
        return $next($request);
    }
}
