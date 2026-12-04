<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(
        Request $request,
        Closure $next,
        string $role
    ): Response {

        // Pengguna harus sudah login.
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        // Pastikan peran pengguna sesuai dengan halaman.
        if (auth()->user()->role !== $role) {
            abort(403, 'Kamu tidak memiliki akses ke halaman ini.');
        }

        // Akun yang belum aktif tidak boleh mengakses fitur.
        if (auth()->user()->status !== 'active') {
            abort(403, 'Akun belum aktif.');
        }

        return $next($request);
    }
}
